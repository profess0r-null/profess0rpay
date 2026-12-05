<?php
if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; }
function ppDeviceInfoStore() {
    global $db_prefix;
    static $ready=false;
    $db=connectDatabase();
    if (!$ready) {
        $q=$db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
        $q->execute([$db_prefix.'device_details']);
        if (!$q->fetchColumn()) {
            if ($db->inTransaction()) throw new RuntimeException('Device information schema is not initialized.');
            $db->exec("CREATE TABLE IF NOT EXISTS `{$db_prefix}device_details` (device_id INT NOT NULL PRIMARY KEY, details TEXT NOT NULL, updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $ready=true;
    }
    return $db;
}

function ppSaveDeviceInfo(array $device, $raw) {
    global $db_prefix;
    if (!is_string($raw) || strlen($raw)>4096) return;
    $input=json_decode($raw,true);
    if (!is_array($input)) return;
    $info=[];
    foreach (['name','manufacturer','brand','model','codename','product','android_release','security_patch','app_version'] as $key) {
        $value=$input[$key] ?? '';
        if (!is_string($value)) continue;
        $value=trim(preg_replace('/[\x00-\x1F\x7F]/u','',$value) ?? '');
        if ($value!=='' && !in_array(strtolower($value),['unknown','--'],true)) $info[$key]=mb_substr($value,0,120);
    }
    $sdk=filter_var($input['sdk_int'] ?? null,FILTER_VALIDATE_INT);
    if ($sdk && $sdk>=1 && $sdk<=200) $info['sdk_int']=$sdk;
    if (!$info) return;
    try {
        $db=ppDeviceInfoStore();
        $q=$db->prepare("SELECT details FROM `{$db_prefix}device_details` WHERE device_id=?");$q->execute([$device['id']]);
        $previous=json_decode($q->fetchColumn() ?: '{}',true) ?: [];
        $info=array_merge($previous,$info);
        $q=$db->prepare("INSERT INTO `{$db_prefix}device_details` (device_id,details,updated_at) VALUES (?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE details=VALUES(details),updated_at=VALUES(updated_at)");
        $q->execute([$device['id'],json_encode($info,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)]);
        
        $name=(string)($device['name'] ?? '');
        $replaceName=in_array(strtolower(trim($name)),array_map('strtolower',['','--','unknown',(string)($device['model'] ?? ''),(string)($info['codename'] ?? '')]),true);
        $fields=[];$args=[];
        foreach (['model'=>'model','android_level'=>'sdk_int','app_version'=>'app_version'] as $column=>$key) {
            if (isset($info[$key])) { $fields[]="`$column`=?";$args[]=(string)$info[$key]; }
        }
        if ($replaceName && !empty($info['name'])) { $fields[]='name=?';$args[]=$info['name']; }
        if ($fields) { $args[]=$device['id'];$q=$db->prepare("UPDATE `{$db_prefix}device` SET ".implode(',',$fields).' WHERE id=?');$q->execute($args); }
    } catch(Throwable $e) { error_log('Device metadata: '.$e->getMessage()); }
}
function ppGetDeviceInfo(array $device) {
    global $db_prefix;
    $info=[];
    try {
        $q=ppDeviceInfoStore()->prepare("SELECT details FROM `{$db_prefix}device_details` WHERE device_id=?");$q->execute([$device['id']]);
        $info=json_decode($q->fetchColumn() ?: '{}',true) ?: [];
    } catch(Throwable $e) { error_log('Read device metadata: '.$e->getMessage()); }
    $sdk=(int)($info['sdk_int'] ?? $device['android_level'] ?? 0);
    $versions=[16=>'4.1',17=>'4.2',18=>'4.3',19=>'4.4',20=>'4.4W',21=>'5.0',22=>'5.1',23=>'6.0',24=>'7.0',25=>'7.1',26=>'8.0',27=>'8.1',28=>'9',29=>'10',30=>'11',31=>'12',32=>'12L',33=>'13',34=>'14',35=>'15',36=>'16'];
    $info['sdk_int']=$sdk;
    $info['android_release']=$info['android_release'] ?? ($versions[$sdk] ?? '');
    $info['model']=$info['model'] ?? (string)($device['model'] ?? '');
    $info['app_version']=$info['app_version'] ?? (string)($device['app_version'] ?? '');
    return $info;
}

function ppEnsureBalanceVerificationSchema(PDO $db): void {
    global $db_prefix;
    static $ready = false;
    if ($ready) return;
    $ready = true;
    try {
        $col = $db->query("SHOW COLUMNS FROM `{$db_prefix}balance_verification` LIKE 'type'")->fetch(PDO::FETCH_ASSOC);
        if ($col && stripos((string)($col['Type'] ?? ''), "'Bank'") === false) {
            $db->exec("ALTER TABLE `{$db_prefix}balance_verification` MODIFY COLUMN `sender_key` VARCHAR(32) NOT NULL, MODIFY COLUMN `type` ENUM('Personal','Agent','Merchant','Bank') NOT NULL DEFAULT 'Personal'");
        }
    } catch (Throwable $e) {
        error_log('BV schema sync: ' . $e->getMessage());
    }
}

function ppResolveGatewayBalanceMethods(string $brandId): array {
    global $db_prefix;
    $methods = [];
    if ($brandId === '') return $methods;
    try {
        $db = ppDeviceInfoStore();
        $q = $db->prepare("SELECT slug, name, tab, currency FROM `{$db_prefix}gateways` WHERE brand_id = ? ORDER BY id ASC");
        $q->execute([$brandId]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $slug = trim((string)($row['slug'] ?? ''));
            $name = trim((string)($row['name'] ?? ''));
            $tab = strtolower(trim((string)($row['tab'] ?? '')));
            $currency = trim((string)($row['currency'] ?? '')) ?: 'BDT';

            if ($tab === 'bank' && $name !== '') {
                $key = strtolower(substr(preg_replace('/[^a-z0-9]/i', '', $name), 0, 32));
                if ($key === '') continue;
                $combo = $key . '|Bank';
                if (!isset($methods[$combo])) {
                    $methods[$combo] = [
                        'sender_key' => $key,
                        'type' => 'Bank',
                        'name' => $name,
                        'badge' => strtoupper($key),
                        'currency' => $currency,
                    ];
                }
                continue;
            }

            if (preg_match('/^([a-z0-9]+)-(personal|agent|merchant)$/i', $slug, $m)) {
                $providerKey = strtolower($m[1]);
                $provider = senderWhitelist(null, $providerKey);
                if ($provider && ($provider['balance_verify'] ?? '') === 'true') {
                    $type = ucfirst(strtolower($m[2]));
                    $combo = $providerKey . '|' . $type;
                    if (!isset($methods[$combo])) {
                        $methods[$combo] = [
                            'sender_key' => $providerKey,
                            'type' => $type,
                            'name' => $provider['name'],
                            'badge' => strtoupper($provider['name']),
                            'currency' => $provider['currency'] ?: $currency,
                        ];
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Gateway BV detect: ' . $e->getMessage());
    }
    return $methods;
}

function ppAutoSyncDeviceBalanceVerifications(string $brandId, string $dId): void {
    global $db_prefix;
    if ($brandId === '' || $dId === '') return;
    try {
        $db = ppDeviceInfoStore();
        ppEnsureBalanceVerificationSchema($db);

        $devStmt = $db->prepare("SELECT id FROM `{$db_prefix}device` WHERE device_id = ? AND status = 'used' LIMIT 1");
        $devStmt->execute([$dId]);
        $devRowId = (int)$devStmt->fetchColumn();
        if ($devRowId <= 0) return;

        $methods = ppResolveGatewayBalanceMethods($brandId);
        if (!$methods) return;

        $detStmt = $db->prepare("SELECT details FROM `{$db_prefix}device_details` WHERE device_id = ?");
        $detStmt->execute([$devRowId]);
        $details = json_decode($detStmt->fetchColumn() ?: '{}', true) ?: [];
        $syncedKeys = is_array($details['bv_synced_keys'] ?? null) ? $details['bv_synced_keys'] : [];

        
        $checkStmt = $db->prepare("SELECT id FROM `{$db_prefix}balance_verification` WHERE device_id = ? AND sender_key = ? AND type = ? LIMIT 1");
        $insStmt = $db->prepare("INSERT INTO `{$db_prefix}balance_verification` (`device_id`, `sender_key`, `type`, `current_balance`, `simslot`, `status`, `created_date`, `updated_date`) VALUES (?, ?, ?, '0.00000000', 'Any', 'inactive', ?, ?)");
        $now = getCurrentDatetime('Y-m-d H:i:s');
        $changed = false;

        foreach ($methods as $combo => $meta) {
            if (in_array($combo, $syncedKeys, true)) continue;
            $checkStmt->execute([$dId, $meta['sender_key'], $meta['type']]);
            if (!$checkStmt->fetchColumn()) {
                $insStmt->execute([$dId, $meta['sender_key'], $meta['type'], $now, $now]);
            }
            $syncedKeys[] = $combo;
            $changed = true;
        }

        if ($changed) {
            $details['bv_synced_keys'] = array_values(array_unique($syncedKeys));
            $upDet = $db->prepare("INSERT INTO `{$db_prefix}device_details` (device_id, details, updated_at) VALUES (?, ?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE details = VALUES(details), updated_at = VALUES(updated_at)");
            $upDet->execute([$devRowId, json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
        }
    } catch (Throwable $e) {
        error_log('Auto sync BV: ' . $e->getMessage());
    }
}

function ppResolveBalanceMethodLabel(string $brandId, string $senderKey, string $type = ''): array {
    $provider = senderWhitelist(null, $senderKey);
    if ($provider) {
        return ['name' => $provider['name'], 'badge' => strtoupper($provider['name']), 'currency' => $provider['currency'] ?? 'BDT', 'is_bank' => false];
    }
    foreach (ppResolveGatewayBalanceMethods($brandId) as $meta) {
        if (strcasecmp($meta['sender_key'], $senderKey) === 0) {
            return ['name' => $meta['name'], 'badge' => $meta['badge'], 'currency' => $meta['currency'], 'is_bank' => ($meta['type'] === 'Bank')];
        }
    }
    return ['name' => strtoupper($senderKey), 'badge' => strtoupper($senderKey), 'currency' => 'BDT', 'is_bank' => (strcasecmp($type, 'Bank') === 0)];
}
