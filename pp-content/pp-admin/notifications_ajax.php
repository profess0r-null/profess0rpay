<?php
if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($global_user_login != true) { http_response_code(401); exit(json_encode(['status'=>false,'message'=>'Please sign in again.'])); }
require_once __DIR__.'/../pp-include/pp-notifications.php';
try {
    $db=notificationStore();
    $user=(string)($global_user_response['response'][0]['a_id'] ?? '');
    if ($user==='') throw new RuntimeException('Account unavailable.');
    $role=$global_user_response['response'][0]['role'] ?? '';
    $admin=in_array($role,['','admin'],true);
    $brand=(string)($global_response_permission['response'][0]['brand_id'] ?? '');
    $permissions=json_decode($global_response_permission['response'][0]['permission'] ?? '{}',true) ?: [];
    $categories=['payments'=>'transaction','devices'=>'device','security'=>'activities','system'=>'system_settings'];
    $allowed=[];
    foreach ($categories as $category=>$page) if ($admin || canAccessPage($permissions,$page,$role)) $allowed[]=$category;
    $action=is_string(($_POST['nc_action'] ?? $_GET['action'] ?? null)) ? ($_POST['nc_action'] ?? $_GET['action']) : '';
    if (!in_array($action,['get_unread','history'],true)) {
        $token=$_POST['notification_token'] ?? null;
        if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_string($token) || empty($_SESSION['notification_token']) || !hash_equals($_SESSION['notification_token'],$token)) {
            http_response_code(403); throw new RuntimeException('Refresh the page before trying again.');
        }
    }
    session_write_close();
    if ($action==='maintenance') {
        if ($admin) require __DIR__.'/notification-maintenance.php';
        echo json_encode(['status'=>true]); exit;
    }
    $params=[$user];
    $scope='1=0';
    if ($admin) { $scope="(m.recipient='' OR m.recipient IS NULL OR m.recipient=?)"; $params[]=$user; }
    elseif ($allowed) {
        $scope="m.notification_id IS NOT NULL AND (m.recipient=? OR (m.recipient='' AND m.brand_id=? AND m.brand_id<>'')) AND m.category IN (".implode(',',array_fill(0,count($allowed),'?')).")";
        array_push($params,$user,$brand,...$allowed);
    }
    $from=" FROM `{$db_prefix}notifications` n LEFT JOIN `{$db_prefix}notification_meta` m ON m.notification_id=n.id LEFT JOIN `{$db_prefix}notification_state` s ON s.notification_id=n.id AND s.user_id=? WHERE ($scope)";
    $query=function($sql,$args) use($db) { $q=$db->prepare($sql); $q->execute($args); return $q; };
    if (in_array($action,['mark_read','mark_unread','clear_all','dismiss','restore_all'],true)) {
        $where=''; $args=$params;
        if (in_array($action,['mark_read','mark_unread','dismiss'],true) && ($_POST['id'] ?? '')!=='all') {
            $id=filter_var($_POST['id'] ?? '',FILTER_VALIDATE_INT);
            if (!$id || $id<1) throw new RuntimeException('Invalid notification.');
            $where=' AND n.id=?'; $args[]=$id;
        }
        $read=$action==='mark_unread'?0:1;
        $dismiss=$action==='clear_all'||$action==='dismiss'?1:0;
        $update=($action==='restore_all')?'dismissed=0':(($action==='clear_all'||$action==='dismiss')?'dismissed=1':'is_read=VALUES(is_read)');
        $sql="INSERT INTO `{$db_prefix}notification_state` (notification_id,user_id,is_read,dismissed) SELECT n.id,?, $read, $dismiss".$from.$where." ON DUPLICATE KEY UPDATE $update";
        $query($sql,array_merge([$user],$args));
        echo json_encode(['status'=>true]); exit;
    }
    if (!in_array($action,['get_unread','history'],true)) throw new RuntimeException('Unknown action.');
    $visible=' AND COALESCE(s.dismissed,0)=0';
    $count=(int)$query('SELECT COUNT(*)'.$from.$visible.' AND COALESCE(s.is_read,n.is_read)=0',$params)->fetchColumn();
    $filter=$_GET['filter'] ?? 'all';
    if ($filter==='unread') $visible.=' AND COALESCE(s.is_read,n.is_read)=0';
    $category=$_GET['category'] ?? '';
    if (in_array($category,array_keys($categories),true)) { $visible.=" AND COALESCE(m.category, CASE WHEN n.title REGEXP 'security|login|password|auth' THEN 'security' WHEN n.title LIKE '%device%' THEN 'devices' WHEN n.title REGEXP 'payment|webhook|order' THEN 'payments' ELSE 'system' END)=?"; $params[]=$category; }
    $search=trim(is_string($_GET['search'] ?? null)?$_GET['search']:'');
    if ($search!=='') { $visible.=' AND (n.title LIKE ? OR n.message LIKE ?)'; $params[]='%'.substr($search,0,150).'%'; $params[]='%'.substr($search,0,150).'%'; }
    $total=(int)$query('SELECT COUNT(*)'.$from.$visible,$params)->fetchColumn();
    $page=max(1,(int)($_GET['notification_page'] ?? 1)); $limit=20; $offset=($page-1)*$limit;
    $rows=$query('SELECT n.*,COALESCE(s.is_read,n.is_read) AS is_read,m.category,m.target'.$from.$visible." ORDER BY n.id DESC LIMIT $limit OFFSET $offset",$params)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        [$kind,$target]=notificationKind($row['title']);
        $row['category']=$row['category'] ?: $kind;
        $row['target']=$row['target'] ?? $target;
        $row['created_iso']=str_replace(' ','T',$row['created_at']).'Z';
    } unset($row);
    $system=null;
    if ($admin || in_array('devices',$allowed,true)) {
        if ($admin) {
            $q=$db->query("SELECT updated_date FROM `{$db_prefix}device` WHERE status='used' AND (android_level IS NULL OR android_level <> 'iOS')");
            $devices=$q->fetchAll(PDO::FETCH_COLUMN);
        } else {
            // Staff see only the current brand's devices (device.brand_id, or
            // the companion pairing link for legacy rows); fail closed.
            $devices=[];
            if ($brand!=='' && $brand!=='--') {
                $ownership=[]; $deviceParams=[];
                if ($db->query("SHOW COLUMNS FROM `{$db_prefix}device` LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC)) {
                    $ownership[]='d.brand_id=?'; $deviceParams[]=$brand;
                }
                $linkCheck=$db->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1");
                $linkCheck->execute([$db_prefix.'companion_review_devices']);
                if ($linkCheck->fetchColumn()) {
                    $ownership[]="EXISTS (SELECT 1 FROM `{$db_prefix}companion_review_devices` link WHERE link.device_row=d.id AND link.brand_id=?)";
                    $deviceParams[]=$brand;
                }
                if ($ownership) {
                    $q=$db->prepare("SELECT d.updated_date FROM `{$db_prefix}device` d WHERE d.status='used' AND (d.android_level IS NULL OR d.android_level <> 'iOS') AND (".implode(' OR ',$ownership).")");
                    $q->execute($deviceParams);
                    $devices=$q->fetchAll(PDO::FETCH_COLUMN);
                }
            }
        }
        $online=0;
        foreach($devices as $date) { $time=strtotime($date.' UTC'); if ($time && time()-$time<=3600) $online++; }
        $system=['devices_total'=>count($devices),'devices_online'=>$online,'devices_offline'=>count($devices)-$online];
    }
    echo json_encode(['status'=>true,'data'=>$rows,'count'=>$count,'total'=>$total,'page'=>$page,'has_more'=>$offset+count($rows)<$total,'system_status'=>$system]);
} catch (Throwable $e) {
    error_log('Notification API: '.$e->getMessage());
    if (http_response_code()<400) http_response_code(500);
    echo json_encode(['status'=>false,'message'=>http_response_code()===403?$e->getMessage():'Notifications could not be loaded. Please retry.']);
}
exit;
