<?php

if (!defined('Profess0rPay_INIT') || !isset($action, $new_csrf_token)) { http_response_code(403); exit; }

$smsReply = static function (bool $success, array $data = []) use ($new_csrf_token): void {
    echo ppAdminAuditJson(array_merge(['status'=>$success?'true':'false', 'csrf_token'=>$new_csrf_token], $data));
};
$smsInput = static function (string $key, string $default = ''): string {
    if (!isset($_POST[$key])) return $default;
    if (!is_scalar($_POST[$key])) throw new InvalidArgumentException('Invalid field: '.$key);
    return trim((string)$_POST[$key]);
};
$smsClean = static fn($value): string => $value === null || $value === '--' ? '' : (string)$value;
$smsActiveStatuses = ['approved','awaiting-review','used','error'];
$smsStatuses = ['approved','awaiting-review','used','error','deleted'];
$smsPdo = null;

try {

    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        throw new InvalidArgumentException('Your session token changed. Refresh the page and try again.');
    }
    $permissions = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
    $role = $global_user_response['response'][0]['role'] ?? '';
    if ($global_user_login != true || !canAccessPage($permissions, 'sms_data', $role)) {
        throw new InvalidArgumentException('You do not have access to SMS data.');
    }
    $operation = match ($action) {
        'sms-data-create'=>'create', 'sms-data-edit'=>'edit', 'sms-data-delete'=>'delete',
        'sms-data-bulk-action'=>in_array($smsInput('actionID'), ['deleted', 'permanent_delete'], true)?'delete':'edit', default=>null
    };
    if ($operation && !hasPermission($permissions, 'sms_data', $operation, $role)) {
        throw new InvalidArgumentException('You do not have permission to '.$operation.' SMS data.');
    }
    $smsPdo = connectDatabase();
    $table = '`'.$db_prefix.'sms_data`';
    $deviceTable = '`'.$db_prefix.'device`';
    // Auto-migrate status ENUM (deleted) and type ENUM (Bank) on existing installations
    try {
        $colInfo = $smsPdo->query("SHOW COLUMNS FROM $table LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        if ($colInfo && stripos((string)($colInfo['Type'] ?? ''), "'deleted'") === false) {
            $smsPdo->exec("ALTER TABLE $table MODIFY `status` ENUM('approved','awaiting-review','used','error','deleted') NOT NULL DEFAULT 'approved'");
        }
        $typeInfo = $smsPdo->query("SHOW COLUMNS FROM $table LIKE 'type'")->fetch(PDO::FETCH_ASSOC);
        if ($typeInfo && stripos((string)($typeInfo['Type'] ?? ''), "'Bank'") === false) {
            $smsPdo->exec("ALTER TABLE $table MODIFY `type` ENUM('Personal','Agent','Merchant','Bank') NOT NULL DEFAULT 'Personal'");
        }
        $brandCol = $smsPdo->query("SHOW COLUMNS FROM $table LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
        if (!$brandCol) {
            $smsPdo->exec("ALTER TABLE $table ADD COLUMN `brand_id` VARCHAR(20) NOT NULL DEFAULT '--' AFTER `id`, ADD KEY `brand_id` (`brand_id`)");
        }
        $devBrandCol = $smsPdo->query("SHOW COLUMNS FROM $deviceTable LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
        if (!$devBrandCol) {
            $smsPdo->exec("ALTER TABLE $deviceTable ADD COLUMN `brand_id` VARCHAR(20) NOT NULL DEFAULT '--' AFTER `id`, ADD KEY `brand_id` (`brand_id`)");
        }
    } catch (Throwable $ignore) {}
    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
    $isOwnerAdmin = ($role === 'admin');
    $brandScopeSql = $isOwnerAdmin
        ? "(s.brand_id = :scope_brand_id OR s.brand_id = '--' OR s.brand_id = '')"
        : "s.brand_id = :scope_brand_id";
    $brandScopeSqlPlain = $isOwnerAdmin
        ? "(brand_id = :scope_brand_id OR brand_id = '--' OR brand_id = '')"
        : "brand_id = :scope_brand_id";
    $query = static function (string $sql, array $params = []) use ($smsPdo): PDOStatement {
        $statement = $smsPdo->prepare($sql);
        foreach ($params as $key=>$value) $statement->bindValue($key, $value, is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);
        $statement->execute();
        return $statement;
    };
    $requireId = static function (string $id): int {
        if (!ctype_digit($id) || (int)$id < 1 || (int)$id > 2147483647) throw new InvalidArgumentException('Invalid SMS record.');
        return (int)$id;
    };
    $find = static function (int $id, bool $lock = false) use ($query, $table, $brandScopeSqlPlain, $activeBrandId): array {
        $record = $query(
            "SELECT * FROM $table WHERE id = :id AND device_id != '00' AND $brandScopeSqlPlain" . ($lock ? ' FOR UPDATE' : ''),
            [':id' => $id, ':scope_brand_id' => $activeBrandId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$record) throw new InvalidArgumentException('This SMS record no longer exists or is unavailable.');
        return $record;
    };
    $providers = senderWhitelist();
    $timezone = $global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka';
    try { $zone = new DateTimeZone($timezone); } catch (Exception $e) { $timezone='Asia/Dhaka'; $zone=new DateTimeZone($timezone); }

    if ($action === 'sms-data-list') {
        $tab = $smsInput('tabType','all');
        if (!in_array($tab,array_merge(['all'],$smsStatuses),true)) throw new InvalidArgumentException('Invalid status filter.');
        $limit = max(1,min(100,(int)$smsInput('show_limit','10')));
        $page = max(1,(int)$smsInput('page','1'));
        $where = ["s.device_id != '00'", $brandScopeSql];
        $params = [':scope_brand_id' => $activeBrandId];
        foreach (['filter_method'=>'sender_key','filter_device'=>'device_id'] as $input=>$column) {
            $value=$smsInput($input);
            if ($value!=='') { $where[]="s.$column = :$column"; $params[':'.$column]=$value; }
        }
        $start=$smsInput('filter_start'); $end=$smsInput('filter_end');
        foreach ([$start,$end] as $date) {
            if ($date==='') continue;
            $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$zone);
            if (!$parsed || $parsed->format('Y-m-d')!==$date) throw new InvalidArgumentException('Choose a valid date range.');
        }
        if ($start!=='' && $end!=='' && $start>$end) throw new InvalidArgumentException('From date must be before Until date.');
        $utc=new DateTimeZone('UTC');
        if ($start!=='') { $where[]='s.created_date >= :start'; $params[':start']=(new DateTimeImmutable($start.' 00:00:00',$zone))->setTimezone($utc)->format('Y-m-d H:i:s'); }
        if ($end!=='') { $where[]='s.created_date < :end'; $params[':end']=(new DateTimeImmutable($end.' 00:00:00',$zone))->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'); }
        $search=mb_substr($smsInput('search_input'),0,150);
        if ($search!=='') {
            $parts=[];
            foreach (['sender_key','sender','number','trx_id','message','reason','amount','currency'] as $i=>$column) {
                $parts[]="s.$column LIKE :search$i"; $params[':search'.$i]='%'.$search.'%';
            }
            $where[]='('.implode(' OR ',$parts).')';
        }
        $base=' WHERE '.implode(' AND ',$where);
        $counts=array_fill_keys(array_merge(['all'],$smsStatuses),0);
        foreach ($query("SELECT s.status, COUNT(*) AS total FROM $table s $base GROUP BY s.status",$params)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['status']]=(int)$row['total'];
            if ($row['status'] !== 'deleted') $counts['all']+=(int)$row['total'];
        }
        $total=$counts[$tab]; $page=min($page,max(1,(int)ceil($total/$limit))); $offset=($page-1)*$limit;
        if ($tab==='all') { $base.=" AND s.status != 'deleted'"; }
        else { $base.=' AND s.status = :status'; $params[':status']=$tab; }

        $rows=$query("SELECT s.*, (SELECT d.name FROM $deviceTable d WHERE d.device_id=s.device_id LIMIT 1) AS device_name FROM $table s $base ORDER BY s.id DESC LIMIT $offset, $limit",$params)->fetchAll(PDO::FETCH_ASSOC);
        $items=[];
        foreach ($rows as $row) {
            $currency=$smsClean($row['currency']);
            $amount=money_round($row['amount'],2);
            $items[]=[
                'id'=>$row['id'], 'device'=>$smsClean($row['device_name']), 'device_id'=>$row['device_id'],
                'payment_method'=>$providers[$row['sender_key']]['name'] ?? $smsClean($row['sender_key']),
                'sender'=>$smsClean($row['sender']), 'sender_key'=>$row['sender_key'], 'type'=>$smsClean($row['type']),
                'mobileNumber'=>$smsClean($row['number']), 'transaction_id'=>$smsClean($row['trx_id']),
                'currency'=>$currency, 'amount_value'=>$amount, 'amount'=>trim($currency.' '.$amount),
                'balance'=>$smsClean($row['balance'])===''?'':trim($currency.' '.money_round($row['balance'],2)),
                'status'=>$row['status'], 'message'=>$smsClean($row['message']), 'reason'=>$smsClean($row['reason']),
                'sim'=>$smsClean($row['simslot']), 'source'=>$row['source'], 'entry_type'=>$row['entry_type'],
                'created_date'=>$smsClean($row['created_date'])===''?'':convertUTCtoUserTZ($row['created_date'],$timezone,'M d, Y h:i A'),
                'updated_date'=>$smsClean($row['updated_date'])===''?'':convertUTCtoUserTZ($row['updated_date'],$timezone,'M d, Y h:i A')
            ];
        }
        $smsReply(true,['response'=>$items,'counts'=>$counts,'total_records'=>$total,'page'=>$page]);
    } elseif ($action === 'sms-data-info-byID') {
        $row=$find($requireId($smsInput('ItemID')));
        $row['istatus']=$row['status']; unset($row['status']);
        $smsReply(true,$row);
    } elseif ($action === 'sms-data-delete' || $action === 'sms-data-bulk-action') {
        $status=$action==='sms-data-delete'?'deleted':$smsInput('actionID');
        if (!in_array($status,array_merge($smsStatuses,['permanent_delete']),true)) throw new InvalidArgumentException('Choose a valid action.');
        $ids=$action==='sms-data-delete'?[$smsInput('ItemID')]:json_decode($smsInput('selected_ids','[]'),true);
        if (!is_array($ids) || count($ids)<1 || count($ids)>100) throw new InvalidArgumentException('Select between 1 and 100 messages.');
        foreach ($ids as &$id) { if (!is_scalar($id)) throw new InvalidArgumentException('Invalid record selection.'); $id=$requireId((string)$id); } unset($id);
        $ids=array_values(array_unique($ids)); sort($ids);
        $smsPdo->beginTransaction();
        foreach ($ids as $id) $find($id,true);
        $params=[]; $keys=[];
        foreach ($ids as $i=>$id) { $keys[]=':id'.$i; $params[':id'.$i]=$id; }
        $in=implode(',',$keys);
        if ($status==='permanent_delete') {
            $query("DELETE FROM $table WHERE id IN ($in)",$params);
            $msg = 'Selected SMS permanently deleted.';
        } else {
            $params[':status']=$status; $params[':updated']=getCurrentDatetime('Y-m-d H:i:s');
            $query("UPDATE $table SET status=:status, updated_date=:updated WHERE id IN ($in)",$params);
            $msg = $status==='deleted' ? 'Moved to Recycle Bin.' : 'Selected SMS data updated.';
        }
        $smsPdo->commit();
        $smsReply(true,['message'=>$msg,'affected'=>count($ids)]);
    } elseif ($action === 'sms-data-create' || $action === 'sms-data-edit') {
        $editing=$action==='sms-data-edit';
        $id=$editing?$requireId($smsInput('itemid')):0;
        $smsPdo->beginTransaction();
        $old=$editing?$find($id,true):null;
        $entry=$editing?$old['entry_type']:$smsInput('entry_type');
        $provider=$smsInput('sender_key'); $status=$smsInput('status'); $device=$smsInput('device');
        if (!in_array($entry,['automatic','manual'],true)) throw new InvalidArgumentException('Choose an entry method.');
        if (!isset($providers[$provider])) throw new InvalidArgumentException('Choose a supported payment method.');
        if (!in_array($status,$smsActiveStatuses,true)) throw new InvalidArgumentException('Choose a valid status.');
        if ($device==='--') $device='';
        if ($device!=='' && (!$editing || $device!==$old['device_id'])) {
            if (!$query("SELECT id FROM $deviceTable WHERE device_id=:device AND status='used' LIMIT 1",[':device'=>$device])->fetchColumn()) throw new InvalidArgumentException('Choose an available device.');
        }
        $message=$entry==='automatic'?$smsInput('message'):($old['message'] ?? '--');
        if ($entry==='automatic') {
            if ($message==='' || strlen($message)>64000) throw new InvalidArgumentException('Paste a complete payment SMS (maximum 16,000 characters).');
            $parsed=MFSMessageVerified($provider,$message);
            if (!$parsed) throw new InvalidArgumentException('This message could not be parsed for the selected payment method.');
            $type=(string)($parsed['type'] ?? ''); $amount=str_replace(',', '', (string)($parsed['amount'] ?? ''));
            $number=(string)($parsed['sender'] ?? ''); $trx=(string)($parsed['trxid'] ?? ''); $balance=money_sanitize(str_replace(',', '', (string)($parsed['balance'] ?? '0')));
        } else {
            $type=$smsInput('type'); $amount=$smsInput('amount'); $number=$smsInput('phone_number'); $trx=$smsInput('transaction_id');
            $balance=$old['balance'] ?? '0';
        }
        if (!in_array($type,['Personal','Merchant','Agent'],true)) throw new InvalidArgumentException('Choose a valid account type.');
        if (!preg_match('/^\d{1,12}(?:\.\d{1,8})?$/D',$amount) || (float)$amount<=0) throw new InvalidArgumentException('Enter a positive amount with up to 8 decimal places.');
        if ($number==='' || strlen($number)>20 || $trx==='' || strlen($trx)>100) throw new InvalidArgumentException('Enter a valid sender number and transaction ID.');
        $duplicate=$query("SELECT id FROM $table WHERE sender_key=:provider AND trx_id=:trx AND id != :id AND status != 'deleted' LIMIT 1 FOR UPDATE",[':provider'=>$provider,':trx'=>$trx,':id'=>$id])->fetchColumn();
        if ($duplicate) throw new InvalidArgumentException('This payment method already has a record with that transaction ID.');
        $now=getCurrentDatetime('Y-m-d H:i:s');
        $values=['device_id'=>$device===''?'--':$device,'sender_key'=>$provider,'number'=>$number,'amount'=>money_sanitize($amount),
            'currency'=>$providers[$provider]['currency'],'trx_id'=>$trx,'balance'=>$balance,'message'=>$message,'type'=>$type,
            'entry_type'=>$entry,'status'=>$status,'updated_date'=>$now];
        if (!$editing) { $values['brand_id']=$activeBrandId !== '' ? $activeBrandId : '--'; $values['source']='web'; $values['created_date']=$now; }
        $params=[]; foreach ($values as $key=>$value) $params[':'.$key]=$value;
        if ($editing) {
            $sets=implode(',',array_map(static fn($key)=>"`$key`=:$key",array_keys($values)));
            $params[':id']=$id; $query("UPDATE $table SET $sets WHERE id=:id",$params);
        } else {
            $columns='`'.implode('`,`',array_keys($values)).'`'; $placeholders=implode(',',array_keys($params));
            $query("INSERT INTO $table ($columns) VALUES ($placeholders)",$params);
        }
        $smsPdo->commit();
        $smsReply(true,['message'=>$editing?'SMS data updated.':'SMS data created.']);
    }
} catch (InvalidArgumentException $error) {
    if ($smsPdo && $smsPdo->inTransaction()) $smsPdo->rollBack();
    $smsReply(false,['title'=>'Check SMS data','message'=>$error->getMessage()]);
} catch (Throwable $error) {
    if ($smsPdo && $smsPdo->inTransaction()) $smsPdo->rollBack();
    error_log('SMS Data API: '.$error->getMessage());
    $smsReply(false,['title'=>'Could not complete request','message'=>'The operation failed. Refresh the messages before trying again.']);
}
