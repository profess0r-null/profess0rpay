<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppLoginSessionStore(): PDO
{
    global $db_prefix;
    static $ready = false;
    $db = connectDatabase();
    if (!$ready) {
        $exists = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $exists->execute([$db_prefix.'login_session_meta']);
        if (!(int)$exists->fetchColumn()) {
            $db->exec("CREATE TABLE IF NOT EXISTS {$db_prefix}login_session_meta (
                session_id INT NOT NULL PRIMARY KEY,
                pending TINYINT NOT NULL DEFAULT 0,
                last_seen_at DATETIME NULL,
                device_hash CHAR(64) NULL,
                os VARCHAR(20) NOT NULL DEFAULT '',
                ip_address VARCHAR(45) NOT NULL DEFAULT '',
                KEY known_browser (device_hash, pending),
                FOREIGN KEY (session_id) REFERENCES {$db_prefix}browser_log(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $ready = true;
    }
    return $db;
}

function ppLoginBrowserHash(): string
{
    $browserId = getCookie('pp_login_device');
    if (!is_string($browserId) || !preg_match('/^[a-f0-9]{64}$/D', $browserId)) {
        $browserId = bin2hex(random_bytes(32));
        setsCookie('pp_login_device', $browserId);
        $_COOKIE['pp_login_device'] = $browserId;
    }
    return hash('sha256', $browserId);
}

function ppLoginClientInfo(): array
{
    $info = getUserDeviceInfo();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('/\b(?:Edg|EdgA|EdgiOS|Edge)\//i', $userAgent)) {
        $info['browser'] = 'Edge';
    } elseif (preg_match('/\b(?:OPR|Opera)\//i', $userAgent)) {
        $info['browser'] = 'Opera';
    }
    if (stripos($userAgent, 'Android') !== false) {
        $info['os'] = 'Android';
    } elseif (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
        $info['os'] = 'iOS';
    }
    $info['browser'] = strlen($info['browser']) <= 10 ? $info['browser'] : 'Unknown';
    $info['ip_address'] = filter_var($info['ip_address'], FILTER_VALIDATE_IP) ? $info['ip_address'] : '';
    return $info;
}

function ppLoginSessionMeta(int $id): array
{
    global $db_prefix;
    $query = ppLoginSessionStore()->prepare("SELECT pending, last_seen_at, device_hash, os, ip_address
        FROM {$db_prefix}login_session_meta WHERE session_id = ?");
    $query->execute([$id]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: [];
}

function ppIsKnownLoginBrowser(PDO $db, string $account, string $hash, int $excludeId = 0): bool
{
    global $db_prefix;
    $query = $db->prepare("SELECT 1 FROM {$db_prefix}login_session_meta m
        JOIN {$db_prefix}browser_log b ON b.id = m.session_id
        WHERE m.device_hash = ? AND m.pending = 0 AND b.a_id = ? AND b.id <> ? LIMIT 1");
    $query->execute([$hash, $account, $excludeId]);
    return (bool)$query->fetchColumn();
}

function ppNotifyLoginBrowser(string $account, string $browser, string $device, string $os, string $ip, bool $known, string $hash): void
{
    try {
        if ($known) {
            addNotification('Security Alert', 'Signed in from IP address: '.($ip ?: 'Unavailable'), 'info', ['recipient' => $account]);
            return;
        }
        $message = "Your account signed in using $browser on a $device".($os ? " ($os)" : '').'. Review your login sessions if this was unexpected.';
        addNotification('New browser login', $message, 'warning', ['recipient' => $account, 'event_key' => 'login-browser:'.$hash]);
    } catch (Throwable $error) {
        error_log('Could not send login notification: '.$error->getMessage());
    }
}

function ppRegisterLoginSession(string $account, string $cookie, bool $pending): void
{
    global $db_prefix;
    $db = ppLoginSessionStore();
    $info = ppLoginClientInfo();
    $hash = ppLoginBrowserHash();
    $timestamp = gmdate('Y-m-d H:i:s');
    $legacyIp = strlen($info['ip_address']) <= 15 ? $info['ip_address'] : '';
    $db->beginTransaction();
    try {
        $known = !$pending && ppIsKnownLoginBrowser($db, $account, $hash);
        $insert = $db->prepare("INSERT INTO {$db_prefix}browser_log (a_id, cookie, browser, device, ip, created_date, updated_date)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$account, $cookie, $info['browser'], $info['device'], $legacyIp, $timestamp, $timestamp]);
        $id = (int)$db->lastInsertId();
        $meta = $db->prepare("INSERT INTO {$db_prefix}login_session_meta (session_id, pending, last_seen_at, device_hash, os, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)");
        $meta->execute([$id, (int)$pending, $pending ? null : $timestamp, $hash, $info['os'], $info['ip_address']]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
    if (!$pending) {
        if (function_exists('ppRecordAdminAuditIdentity')) ppRecordAdminAuditIdentity($account, 'account-login');
        ppNotifyLoginBrowser($account, $info['browser'], $info['device'], $info['os'], $info['ip_address'], $known, $hash);
    }
}

function ppCompleteLoginSession(array $row): bool
{
    global $db_prefix;
    $db = ppLoginSessionStore();
    $id = (int)$row['id'];
    $meta = ppLoginSessionMeta($id);
    if (!$meta) {

        ppMarkLoginSessionSeen($row, []);
        if (function_exists('ppRecordAdminAuditIdentity')) ppRecordAdminAuditIdentity((string)$row['a_id'], 'account-login');
        return true;
    }
    $account = (string)$row['a_id'];
    $hash = (string)$meta['device_hash'];
    $known = ppIsKnownLoginBrowser($db, $account, $hash, $id);
    $update = $db->prepare("UPDATE {$db_prefix}login_session_meta m
        JOIN {$db_prefix}browser_log b ON b.id = m.session_id
        SET m.pending = 0, m.last_seen_at = UTC_TIMESTAMP()
        WHERE b.id = ? AND b.status = 'active' AND m.pending = 1");
    $update->execute([$id]);
    if ($update->rowCount() !== 1) return false;
    if (function_exists('ppRecordAdminAuditIdentity')) ppRecordAdminAuditIdentity($account, 'account-login');

    ppNotifyLoginBrowser($account, (string)$row['browser'], (string)$row['device'],
        (string)$meta['os'], (string)$meta['ip_address'], $known, $hash);
    return true;
}

function ppMarkLoginSessionSeen(array $row, array $meta): void
{
    global $db_prefix;
    $lastSeen = $meta['last_seen_at'] ?? '';
    if ($lastSeen && $lastSeen >= gmdate('Y-m-d H:i:s', time() - 300)) return;

    $db = ppLoginSessionStore();
    if (!$meta) {
        $info = ppLoginClientInfo();
        $insert = $db->prepare("INSERT IGNORE INTO {$db_prefix}login_session_meta (session_id, pending, last_seen_at, device_hash, os, ip_address)
            SELECT id, 0, UTC_TIMESTAMP(), ?, ?, ? FROM {$db_prefix}browser_log WHERE id = ? AND status = 'active'");
        $originalIp = filter_var($row['ip'] ?? '', FILTER_VALIDATE_IP) ?: '';
        $insert->execute([ppLoginBrowserHash(), $info['os'], $originalIp, $row['id']]);
        return;
    }
    $update = $db->prepare("UPDATE {$db_prefix}login_session_meta m
        JOIN {$db_prefix}browser_log b ON b.id = m.session_id
        SET m.last_seen_at = UTC_TIMESTAMP()
        WHERE m.session_id = ? AND b.status = 'active' AND m.pending = 0
        AND (m.last_seen_at IS NULL OR m.last_seen_at < UTC_TIMESTAMP() - INTERVAL 5 MINUTE)");
    $update->execute([$row['id']]);
}

function ppEndOtherLoginSessions(string $account, string $currentCookie, ?int $id = null): int
{
    global $db_prefix;
    $scope = $id === null ? '' : ' AND id = ?';
    $update = connectDatabase()->prepare("UPDATE {$db_prefix}browser_log SET status = 'expired', updated_date = UTC_TIMESTAMP()
        WHERE a_id = ? AND cookie <> ? AND status = 'active'".$scope);
    $args = [$account, $currentCookie];
    if ($id !== null) $args[] = $id;
    $update->execute($args);
    return $update->rowCount();
}

function ppEndCurrentLoginSession(string $cookie): void
{
    global $db_prefix;
    if ($cookie === '') return;
    $update = connectDatabase()->prepare("UPDATE {$db_prefix}browser_log SET status = 'expired', updated_date = UTC_TIMESTAMP()
        WHERE cookie = ? AND status = 'active'");
    $update->execute([$cookie]);
    if ($update->rowCount() && function_exists('ppRecordAdminAuditIdentity')) {
        $owner = connectDatabase()->prepare("SELECT a_id FROM {$db_prefix}browser_log WHERE cookie = ? LIMIT 1");
        $owner->execute([$cookie]);
        $account = $owner->fetchColumn();
        if ($account) ppRecordAdminAuditIdentity((string)$account, 'account-logout');
    }
}

function ppListLoginSessions(string $account, string $currentCookie, array $input, string $timezone): array
{
    global $db_prefix;
    $db = ppLoginSessionStore();
    $where = ['b.a_id = ?'];
    $args = [$account];
    $status = $input['session_status'] ?? '';
    if ($status === 'signed-in') {
        $where[] = "b.status = 'active' AND COALESCE(m.pending, 0) = 0";
    } elseif ($status === 'pending') {
        $where[] = "b.status = 'active' AND m.pending = 1";
    } elseif ($status === 'ended') {
        $where[] = "b.status = 'expired'";
    }

    try { $zone = new DateTimeZone($timezone); } catch (Exception $error) { $zone = new DateTimeZone('Asia/Dhaka'); }
    $bounds = [];
    foreach (['start' => '>=', 'end' => '<'] as $inputKey => $operator) {
        $value = $input[$inputKey] ?? '';
        if ($value === '') continue;
        if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            throw new InvalidArgumentException('Enter a valid date range.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Enter a valid date range.');
        $bounds[$inputKey] = $date;
        if ($inputKey === 'end') $date = $date->modify('+1 day');
        $where[] = "b.created_date $operator ?";
        $args[] = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    if (isset($bounds['start'], $bounds['end']) && $bounds['start'] > $bounds['end']) {
        throw new InvalidArgumentException('The end date must be on or after the start date.');
    }

    $search = $input['search'] ?? '';
    if (is_string($search) && trim($search) !== '') {
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], substr(trim($search), 0, 120)).'%';
        $where[] = "(b.browser LIKE ? ESCAPE '!' OR b.device LIKE ? ESCAPE '!' OR COALESCE(NULLIF(m.ip_address, ''), b.ip) LIKE ? ESCAPE '!' OR m.os LIKE ? ESCAPE '!')";
        array_push($args, $term, $term, $term, $term);
    }
    $from = " FROM {$db_prefix}browser_log b LEFT JOIN {$db_prefix}login_session_meta m ON m.session_id = b.id WHERE ".implode(' AND ', $where);
    $count = $db->prepare('SELECT COUNT(*)'.$from);
    $count->execute($args);
    $total = (int)$count->fetchColumn();
    $limit = (int)($input['limit'] ?? 10);
    if (!in_array($limit, [10, 25, 50], true)) $limit = 10;
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($pages, max(1, (int)($input['page'] ?? 1)));
    $offset = ($page - 1) * $limit;

    $select = $db->prepare("SELECT b.id, b.browser, b.device, b.cookie, b.status, b.created_date,
        m.last_seen_at, m.pending, m.os, COALESCE(NULLIF(m.ip_address, ''), b.ip) AS ip".$from."
        ORDER BY (b.cookie = ?) DESC, b.id DESC LIMIT $offset, $limit");
    $select->execute([...$args, $currentCookie]);
    $format = static function (?string $value) use ($zone): ?string {
        if (!$value || $value === '--') return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        return $date ? $date->setTimezone($zone)->format('M d, Y h:i A') : null;
    };
    $results = [];
    foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $status = $row['status'] === 'expired' ? 'ended' : ((int)$row['pending'] === 1 ? 'pending' : 'signed-in');
        $results[] = [
            'id' => (int)$row['id'], 'browser' => $row['browser'], 'device' => $row['device'], 'os' => $row['os'],
            'ip' => $row['ip'], 'local' => $row['ip'] === '::1' || str_starts_with($row['ip'], '127.'),
            'current' => hash_equals($currentCookie, (string)$row['cookie']), 'status' => $status,
            'signed_in' => $format($row['created_date']), 'last_active' => $format($row['last_seen_at']),
        ];
    }

    $summary = $db->prepare("SELECT
        COALESCE(SUM(b.status = 'active' AND COALESCE(m.pending, 0) = 0), 0) AS signed_in,
        COALESCE(SUM(b.status = 'active' AND b.cookie <> ?), 0) AS others
        FROM {$db_prefix}browser_log b LEFT JOIN {$db_prefix}login_session_meta m ON m.session_id = b.id
        WHERE b.a_id = ?");
    $summary->execute([$currentCookie, $account]);
    $counts = $summary->fetch(PDO::FETCH_ASSOC);
    return ['sessions' => $results, 'page' => $page, 'pages' => $pages, 'total' => $total,
        'active' => (int)$counts['signed_in'], 'others' => (int)$counts['others'], 'timezone' => $zone->getName()];
}
