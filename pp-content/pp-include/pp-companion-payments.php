<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppDeviceCanReviewPayments(string $deviceId): bool
{
    $clean = trim($deviceId);
    if ($clean === '' || $clean === '--') return false;
    $val = get_env('device-payment-review-' . $clean, 'both');
    if ($val === '0' || $val === 'false' || $val === 'off') return false;
    return true;
}

function ppSetDevicePaymentReview(string $deviceId, bool $allowed): void
{
    $clean = trim($deviceId);
    if ($clean === '' || $clean === '--') return;
    set_env('device-payment-review-' . $clean, $allowed ? '1' : '0', 'both');
}

function ppCompanionBrandTable(PDO $db, string $prefix): string
{
    $table = "`{$prefix}companion_review_devices`";
    try {
        $db->query("SELECT 1 FROM $table LIMIT 0");
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1146 || $db->inTransaction()) throw $error;
        $db->exec("CREATE TABLE IF NOT EXISTS $table (
            device_row INT NOT NULL PRIMARY KEY, brand_id VARCHAR(15) NOT NULL
        ) ENGINE=InnoDB");
    }
    return $table;
}

/**
 * Ensure the device table can carry its owning brand. Legacy installs may
 * predate the column; DDL must run before any transaction starts because it
 * would implicitly commit. Returns false when the column is unavailable, in
 * which case the companion_review_devices link remains the only brand record.
 */
function ppEnsureDeviceBrandColumn(PDO $db, string $prefix): bool
{
    try {
        $exists = $db->query("SHOW COLUMNS FROM `{$prefix}device` LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
        if (!$exists) {
            $db->exec("ALTER TABLE `{$prefix}device` ADD COLUMN `brand_id` VARCHAR(20) NOT NULL DEFAULT '--' AFTER `id`, ADD KEY `brand_id` (`brand_id`)");
        }
        return true;
    } catch (Throwable $error) {
        error_log('Companion pairing could not ensure device.brand_id column.');
        return false;
    }
}

function ppCreateCompanionPairing(PDO $db, string $prefix, string $cookie, string $brand): string
{
    if ($brand === '' || $brand === '--' || $cookie === '') throw new RuntimeException('Pairing requires a brand.');
    $table = ppCompanionBrandTable($db, $prefix);
    $hasBrandColumn = ppEnsureDeviceBrandColumn($db, $prefix);
    $otp = (string) random_int(1000000000, 9999999999);
    $now = getCurrentDatetime();
    $db->beginTransaction();
    try {
        $find = $db->prepare("SELECT id FROM `{$prefix}device` WHERE d_id = ? AND status = 'processing' ORDER BY id DESC LIMIT 1 FOR UPDATE");
        $find->execute([$cookie]);
        $id = $find->fetchColumn();
        if ($id === false) {
            if ($hasBrandColumn) {
                $insert = $db->prepare("INSERT INTO `{$prefix}device` (brand_id, d_id, device_id, otp, status, created_date, updated_date)
                    VALUES (?, ?, ?, ?, 'processing', ?, ?)");
                $insert->execute([$brand, $cookie, generateItemID(), $otp, $now, $now]);
            } else {
                $insert = $db->prepare("INSERT INTO `{$prefix}device` (d_id, device_id, otp, status, created_date, updated_date)
                    VALUES (?, ?, ?, 'processing', ?, ?)");
                $insert->execute([$cookie, generateItemID(), $otp, $now, $now]);
            }
            $id = $db->lastInsertId();
        } elseif ($hasBrandColumn) {
            $update = $db->prepare("UPDATE `{$prefix}device` SET otp = ?, brand_id = ?, updated_date = ? WHERE id = ? AND status = 'processing'");
            $update->execute([$otp, $brand, $now, $id]);
        } else {
            $update = $db->prepare("UPDATE `{$prefix}device` SET otp = ?, updated_date = ? WHERE id = ? AND status = 'processing'");
            $update->execute([$otp, $now, $id]);
        }
        $scope = $db->prepare("INSERT INTO $table (device_row, brand_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE brand_id = VALUES(brand_id)");
        $scope->execute([$id, $brand]);
        $db->commit();
        return $otp;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function ppRedeemCompanionPairing(PDO $db, string $prefix, string $otp, array $details): array
{
    $table = ppSecurityTable($db, $prefix);
    // Both helpers may run DDL, so they must finish before the transaction.
    $brandTable = ppCompanionBrandTable($db, $prefix);
    $hasBrandColumn = ppEnsureDeviceBrandColumn($db, $prefix);
    $db->beginTransaction();
    try {
        $query = $db->prepare("SELECT d.* FROM `{$prefix}device` d
            INNER JOIN `{$prefix}browser_log` b ON b.cookie = d.d_id AND b.status = 'active'
            INNER JOIN `{$prefix}admin` a ON a.a_id = b.a_id AND a.status = 'active'
            WHERE d.otp = ? AND d.status = 'processing' AND d.updated_date BETWEEN ? AND ?
            LIMIT 2 FOR UPDATE");
        $query->execute([$otp, gmdate('Y-m-d H:i:s', time() - 600), gmdate('Y-m-d H:i:s')]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 1) throw new RuntimeException('Pairing code unavailable.');
        $device = $rows[0];
        $token = bin2hex(random_bytes(32));
        $selector = substr($token, 0, 15);
        if (!ppClaimSecurityRequest($db, $table, 'device', hash('sha256', $selector), hash('sha256', $token))) {
            throw new RuntimeException('Could not allocate device token.');
        }
        // The brand chosen when the pairing code was created lives in the
        // link table; stamp it onto the device row so SMS receipts inherit it.
        $link = $db->prepare("SELECT brand_id FROM $brandTable WHERE device_row = ? LIMIT 1");
        $link->execute([$device['id']]);
        $linkBrand = trim((string) ($link->fetchColumn() ?: ''));
        if ($linkBrand === '--') $linkBrand = '';
        $brandSet = $hasBrandColumn && $linkBrand !== '' ? ', brand_id = ?' : '';
        $update = $db->prepare("UPDATE `{$prefix}device` SET otp = ?, name = ?, model = ?, android_level = ?, app_version = ?, status = 'used', updated_date = ?$brandSet
            WHERE id = ? AND status = 'processing'");
        $params = [$selector, $details['name'], $details['model'], $details['android_level'], $details['app_version'], getCurrentDatetime()];
        if ($brandSet !== '') $params[] = $linkBrand;
        $params[] = $device['id'];
        $update->execute($params);
        if ($update->rowCount() !== 1) throw new RuntimeException('Device pairing conflict.');
        if ($linkBrand !== '') $device['brand_id'] = $linkBrand;
        $db->commit();
        return [$token, $device];
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function ppCompanionReviewContext(PDO $db, string $prefix, string $selector): array
{
    $table = ppCompanionBrandTable($db, $prefix);
    $identity = $db->prepare("SELECT d.id, d.device_id, d.name, s.a_id, link.brand_id
        FROM `{$prefix}device` d
        JOIN `{$prefix}browser_log` s ON s.cookie = d.d_id
        LEFT JOIN $table link ON link.device_row = d.id
        WHERE d.otp = ? AND d.status = 'used' LIMIT 2");
    $identity->execute([$selector]);
    $rows = $identity->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) !== 1 || empty($rows[0]['brand_id'])) return ['code' => 'PAIR_REQUIRED'];
    $device = $rows[0];

    $actor = $db->prepare("SELECT * FROM `{$prefix}admin` WHERE a_id = ? AND status = 'active' LIMIT 1");
    $actor->execute([$device['a_id']]);
    $user = $actor->fetch(PDO::FETCH_ASSOC);
    $access = $db->prepare("SELECT permission FROM `{$prefix}permission`
        WHERE a_id = ? AND brand_id = ? AND status = 'active' LIMIT 1");
    $access->execute([$device['a_id'], $device['brand_id']]);
    $grant = $access->fetchColumn();
    $permissions = is_string($grant) ? json_decode($grant, true) : null;
    if (!$user || $grant === false || !canAccessPage($permissions, 'transaction', $user['role'])) {
        return ['code' => 'FORBIDDEN'];
    }
    $scope = $db->prepare("SELECT * FROM `{$prefix}brands` WHERE brand_id = ? LIMIT 1");
    $scope->execute([$device['brand_id']]);
    $brand = $scope->fetch(PDO::FETCH_ASSOC);
    if (!$brand) return ['code' => 'FORBIDDEN'];

    return ['user' => $user, 'brand' => $brand, 'permissions' => $permissions, 'device' => $device];
}

function ppCompanionPendingPayments(PDO $db, string $prefix, array $context, int $page, bool $countOnly,
    string $filter = 'pending', string $search = '', bool $includeDetails = true): array
{
    $brand = $context['brand'];
    $brandId = $brand['brand_id'];
    $table = "`{$prefix}transaction`";
    $pending = $db->prepare("SELECT COUNT(*) FROM $table WHERE brand_id = ? AND status = 'pending'");
    $pending->execute([$brandId]);
    $pendingCount = (int) $pending->fetchColumn();
    $result = ['status' => 'true', 'pending' => $pendingCount, 'brand' => $brand['name'] ?? ''];
    if ($countOnly) return $result;
    $filter = in_array($filter, ['pending', 'completed', 'canceled'], true) ? $filter : 'pending';
    $params = [$brandId, $filter];
    $where = "t.brand_id = ? AND t.status = ?";
    $search = trim(substr($search, 0, 100));
    if ($search !== '') {
        $literal = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where .= " AND (t.trx_id LIKE ? ESCAPE '!' OR t.ref LIKE ? ESCAPE '!')";
        array_push($params, $literal, $literal);
    }
    $count = $pendingCount;
    if ($filter !== 'pending' || $search !== '') {
        $counter = $db->prepare("SELECT COUNT(*) FROM $table t WHERE $where");
        $counter->execute($params);
        $count = (int) $counter->fetchColumn();
    }
    $pageSize = 25;
    $pages = max(1, (int) ceil($count / $pageSize));
    $page = max(1, min($pages, $page));
    $offset = ($page - 1) * $pageSize;
    $rows = $db->prepare(ppCompanionPaymentSelect($prefix) . " WHERE $where ORDER BY t.id DESC LIMIT $pageSize OFFSET $offset");
    $rows->execute($params);
    $payments = [];
    foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $payments[] = ppCompanionFormatPayment($db, $prefix, $context, $row, $includeDetails);
    }
    $role = $context['user']['role'];
    $permissions = $context['permissions'];
    $deviceAllowed = ppDeviceCanReviewPayments((string) ($context['device']['device_id'] ?? ''));
    return $result + [
        'count' => $count, 'page' => $page, 'pages' => $pages, 'payments' => $payments,
        'can_approve' => $filter === 'pending' && $deviceAllowed && hasPermission($permissions, 'transaction', 'approve', $role),
        'can_reject' => $filter === 'pending' && $deviceAllowed && hasPermission($permissions, 'transaction', 'cancel', $role),
    ];
}

function ppCompanionPaymentSelect(string $prefix): string
{
    return "SELECT t.ref,t.status,t.local_net_amount,t.local_currency,t.sender,t.trx_id,t.sender_key,t.sender_type,t.created_date,t.customer_info,t.source,
         (SELECT COALESCE(NULLIF(NULLIF(g.display,''),'--'),g.name) FROM `{$prefix}gateways` g
          WHERE g.brand_id = t.brand_id AND g.gateway_id = t.gateway_id ORDER BY g.id LIMIT 1) AS gateway
         FROM `{$prefix}transaction` t";
}

function ppCompanionFormatPayment(PDO $db, string $prefix, array $context, array $row, bool $details): array
{
    $present = static fn ($value) => $value !== null && $value !== '' && $value !== '--';
    $timezone = $context['brand']['timezone'] ?? '';
    $timezone = $present($timezone) ? $timezone : 'Asia/Dhaka';
    $sms = '';
    if ($details && $present($row['gateway']) && $present($row['sender_key']) && $present($row['trx_id'])
        && canAccessPage($context['permissions'], 'sms_data', $context['user']['role'])) {
        $query = $db->prepare("SELECT message FROM `{$prefix}sms_data`
            WHERE sender_key = ? AND type = ? AND trx_id = ? AND amount = ?
              AND status IN ('approved','used') AND message IS NOT NULL ORDER BY id DESC LIMIT 1");
        $query->execute([$row['sender_key'], $row['sender_type'], $row['trx_id'], $row['local_net_amount']]);
        $sms = (string) $query->fetchColumn();
    }

    $custInfo = json_decode((string) ($row['customer_info'] ?? ''), true);
    if (!is_array($custInfo)) {
        $custInfo = [];
    }
    $custName = '';
    foreach (['name', 'full_name', 'customer_name'] as $k) {
        if (isset($custInfo[$k]) && $present(trim((string) $custInfo[$k]))) {
            $custName = trim((string) $custInfo[$k]);
            break;
        }
    }
    $custEmail = '';
    if (isset($custInfo['email']) && $present(trim((string) $custInfo['email']))) {
        $custEmail = trim((string) $custInfo['email']);
    }
    $custPhone = '';
    foreach (['mobile', 'phone', 'customer_phone'] as $k) {
        if (isset($custInfo[$k]) && $present(trim((string) $custInfo[$k]))) {
            $custPhone = trim((string) $custInfo[$k]);
            break;
        }
    }
    if (isset($custInfo['email_mobile']) && $present(trim((string) $custInfo['email_mobile']))) {
        $em = trim((string) $custInfo['email_mobile']);
        if (strpos($em, '@') !== false && $custEmail === '') {
            $custEmail = $em;
        } elseif (strpos($em, '@') === false && $custPhone === '') {
            $custPhone = $em;
        }
    }
    $rawSource = trim((string) ($row['source'] ?? ''));
    $sourceLabel = $present($rawSource) ? ucwords(str_replace(['-', '_'], ' ', $rawSource)) : '';

    return [
        'ref' => $row['ref'], 'payment_status' => $row['status'],
        'amount' => trim(number_format((float) $row['local_net_amount'], 2) . ' ' . $row['local_currency']),
        'gateway' => $present($row['gateway']) ? $row['gateway'] : '—',
        'sender' => $present($row['sender']) ? $row['sender'] : '—',
        'trx_id' => $present($row['trx_id']) ? $row['trx_id'] : '—',
        'date' => $present($row['created_date']) ? convertUTCtoUserTZ($row['created_date'], $timezone, 'M d, Y h:i A') : '—',
        'sms' => $sms,
        'customer_name' => $custName,
        'customer_email' => $custEmail,
        'customer_phone' => $custPhone,
        'source' => $sourceLabel,
    ];
}

function ppCompanionPaymentDetail(PDO $db, string $prefix, array $context, string $ref): array
{
    if (!preg_match('/\A[A-Za-z0-9_-]{1,30}\z/', $ref)) {
        return ['status' => 'false', 'message' => 'This payment is unavailable.'];
    }
    $query = $db->prepare(ppCompanionPaymentSelect($prefix) . ' WHERE t.brand_id = ? AND t.ref = ? LIMIT 2');
    $query->execute([$context['brand']['brand_id'], $ref]);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) !== 1) return ['status' => 'false', 'message' => 'This payment is unavailable.'];
    $row = $rows[0];
    $pending = $row['status'] === 'pending';
    $role = $context['user']['role'];
    $permissions = $context['permissions'];
    $deviceAllowed = ppDeviceCanReviewPayments((string) ($context['device']['device_id'] ?? ''));
    return [
        'status' => 'true', 'payment' => ppCompanionFormatPayment($db, $prefix, $context, $row, true),
        'can_approve' => $pending && $deviceAllowed && hasPermission($permissions, 'transaction', 'approve', $role),
        'can_reject' => $pending && $deviceAllowed && hasPermission($permissions, 'transaction', 'cancel', $role),
    ];
}

function ppCompanionPaymentSummary(PDO $db, string $prefix, array $context): array
{
    $result = ppCompanionPendingPayments($db, $prefix, $context, 1, true);
    try {
        $timezone = new DateTimeZone($context['brand']['timezone'] ?? 'Asia/Dhaka');
    } catch (Exception $error) {
        $timezone = new DateTimeZone('Asia/Dhaka');
    }
    $utc = new DateTimeZone('UTC');
    $day = new DateTimeImmutable('today', $timezone);
    $start = $day->setTimezone($utc)->format('Y-m-d H:i:s');
    $end = $day->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    $rows = [];
    $currExpr = "COALESCE(NULLIF(NULLIF(t.local_currency,''),'--'), NULLIF(NULLIF(t.currency,''),'--'), '')";
    $amtExpr = "CASE WHEN t.local_net_amount > 0 THEN t.local_net_amount ELSE t.amount END";
    $query = $db->prepare("SELECT $currExpr AS currency, SUM($amtExpr) AS received
        FROM `{$prefix}transaction` t
        WHERE t.brand_id = ? AND t.status = 'completed' AND t.created_date >= ? AND t.created_date < ?
        GROUP BY currency ORDER BY currency");
    $query->execute([$context['brand']['brand_id'], $start, $end]);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    return $result + ['today' => array_map(static fn ($row) => trim(number_format((float) $row['received'], 2) . ' ' . $row['currency']), $rows)];
}
