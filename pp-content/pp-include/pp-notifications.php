<?php
if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; }

function notificationStore() {
    global $db_prefix;
    static $ready = false;
    $db = connectDatabase();
    if (!$ready) {
        $exists=$db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN (?,?)");
        $exists->execute([$db_prefix.'notification_meta',$db_prefix.'notification_state']);
        if ((int)$exists->fetchColumn()===2) { $ready=true; return $db; }
        if ($db->inTransaction()) throw new RuntimeException('Notification schema must be installed before processing transactions.');
        $db->exec("CREATE TABLE IF NOT EXISTS `{$db_prefix}notification_meta` (notification_id INT NOT NULL PRIMARY KEY, brand_id VARCHAR(40) NOT NULL DEFAULT '', recipient VARCHAR(40) NOT NULL DEFAULT '', category VARCHAR(20) NOT NULL, target VARCHAR(100) NOT NULL DEFAULT '', dedup_key CHAR(64) NULL UNIQUE, INDEX audience (brand_id,recipient,category)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS `{$db_prefix}notification_state` (notification_id INT NOT NULL, user_id VARCHAR(40) NOT NULL, is_read TINYINT NOT NULL DEFAULT 0, dismissed TINYINT NOT NULL DEFAULT 0, PRIMARY KEY(user_id,notification_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $ready = true;
    }
    return $db;
}
function notificationKind($title) {
    if (preg_match('/security|login|password|auth/i', $title)) return ['security','activities?view=sessions'];
    if (preg_match('/device/i', $title)) return ['devices','devices'];
    if (preg_match('/update/i', $title)) return ['system','system-settings/update'];
    if (preg_match('/payment|refund|webhook|order/i', $title)) return ['payments', strpos($title,'Pending Review') !== false ? 'transaction?status=pending' : 'transaction'];
    return ['system',''];
}
function storeNotification($title, $message, $type = 'info', $context = []) {
    global $db_prefix, $global_response_brand;
    try {
        
        if (is_string($message) && strpos($message, '|') !== false && strpos($message, "\n") === false) {
            $parts = array_values(array_filter(array_map('trim', explode('|', $message)), function ($p) {
                return $p !== '' && $p !== '--' && $p !== 'N/A';
            }));
            $message = implode(' · ', $parts);
        }
        $db = notificationStore();
        [$category,$target] = notificationKind($title);
        if (!empty($context['category']) && in_array($context['category'], ['payments','devices','security','system'], true)) {
            $category = $context['category'];
        }
        if (isset($context['target']) && is_string($context['target'])) {
            $customTarget = trim($context['target']);
            if ($customTarget === '' || preg_match('#^(https://|[a-z0-9_/?=&.-]+)$#i', $customTarget)) {
                $target = substr($customTarget, 0, 100);
            }
        }
        
        $brand = (string)($context['brand_id'] ?? '');
        $recipient = (string)($context['recipient'] ?? '');
        $type = in_array($type,['info','success','warning','error'],true) ? $type : 'info';
        $key = hash('sha256', json_encode([$title,$message,$type,$brand,$recipient,$context['event_key'] ?? ($category==='payments' ? bin2hex(random_bytes(8)) : floor(time()/60))]));
        
        $lock = 'ppn:'.substr($key,0,55);
        $q=$db->prepare('SELECT GET_LOCK(?,2)'); $q->execute([$lock]);
        if (!$q->fetchColumn()) return false;
        try {
            $q=$db->prepare("SELECT notification_id FROM `{$db_prefix}notification_meta` WHERE dedup_key=?"); $q->execute([$key]);
            if ($q->fetchColumn()) return true;
            $ownsTransaction=!$db->inTransaction();
            if ($ownsTransaction) $db->beginTransaction(); else $db->exec('SAVEPOINT pp_notification');
            try {
            $q=$db->prepare("INSERT INTO `{$db_prefix}notifications` (title,message,type,created_at) VALUES (?,?,?,?)");
            $q->execute([substr($title,0,255),$message,$type,getCurrentDatetime('Y-m-d H:i:s')]);
            $id=$db->lastInsertId();
            $q=$db->prepare("INSERT INTO `{$db_prefix}notification_meta` (notification_id,brand_id,recipient,category,target,dedup_key) VALUES (?,?,?,?,?,?)");
            $q->execute([$id,$brand,$recipient,$category,$target,$key]);
            if ($ownsTransaction) $db->commit(); else $db->exec('RELEASE SAVEPOINT pp_notification');
            } catch (Throwable $error) {
                if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
                elseif (!$ownsTransaction && $db->inTransaction()) $db->exec('ROLLBACK TO SAVEPOINT pp_notification');
                throw $error;
            }
        } finally { $q=$db->prepare('SELECT RELEASE_LOCK(?)'); $q->execute([$lock]); }
        return true;
    } catch (Throwable $e) { error_log('Notification delivery failed: '.$e->getMessage()); return false; }
}
