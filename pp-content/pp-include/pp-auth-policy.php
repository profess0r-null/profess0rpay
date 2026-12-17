<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppAuthTable(PDO $db, string $prefix): string
{
    if (!preg_match('/\A[a-zA-Z0-9_]*\z/', $prefix)) throw new RuntimeException('Invalid database prefix.');
    $table = "`{$prefix}auth_state`";
    static $ready = [];
    if (!isset($ready[$table])) {
        try {
            $db->query("SELECT 1 FROM $table LIMIT 0");
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1146 || $db->inTransaction()) throw $error;
            $db->exec("CREATE TABLE IF NOT EXISTS $table (
                state_key CHAR(64) CHARACTER SET ascii PRIMARY KEY,
                expires_at BIGINT UNSIGNED NOT NULL,
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                secret_hash VARCHAR(255) CHARACTER SET ascii NULL,
                KEY expires_at (expires_at)
            ) ENGINE=InnoDB");
        }
        $ready[$table] = true;
    }
    return $table;
}

function ppAuthThrottle(string $scope, string $identity, int $limit, int $seconds): bool
{
    global $db_prefix;
    $db = connectDatabase();
    $table = ppAuthTable($db, $db_prefix);
    $key = hash('sha256', $scope."\0".strtolower($identity));
    $now = time();
    $update = $db->prepare("INSERT INTO $table (state_key, expires_at, attempts) VALUES (?, ?, 1)
        ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= ?, 1, LEAST(attempts + 1, ?)),
        expires_at = IF(expires_at <= ?, VALUES(expires_at), expires_at)");
    $update->execute([$key, $now + $seconds, $now, $limit + 1, $now]);
    $read = $db->prepare("SELECT attempts FROM $table WHERE state_key = ?");
    $read->execute([$key]);
    if (random_int(1, 100) === 1) {
        $delete = $db->prepare("DELETE FROM $table WHERE expires_at <= ? LIMIT 1000");
        $delete->execute([$now]);
    }
    return (int) $read->fetchColumn() <= $limit;
}

function ppIssueTemporaryLogin(string $account): string
{
    global $db_prefix;
    $db = connectDatabase();
    $table = ppAuthTable($db, $db_prefix);
    $token = bin2hex(random_bytes(16));
    $statement = $db->prepare("INSERT INTO $table (state_key, expires_at, secret_hash) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at), secret_hash = VALUES(secret_hash)");
    $statement->execute([hash('sha256', 'reset|'.$account), time() + 900, hash('sha256', $token)]);
    return $token;
}

function ppConsumeTemporaryLogin(string $account, string $token): bool
{
    global $db_prefix;
    if (!preg_match('/\A[a-f0-9]{32}\z/', $token)) return false;
    $db = connectDatabase();
    $table = ppAuthTable($db, $db_prefix);
    $statement = $db->prepare("DELETE FROM $table WHERE state_key = ? AND secret_hash = ? AND expires_at > ?");
    $statement->execute([hash('sha256', 'reset|'.$account), hash('sha256', $token), time()]);
    return $statement->rowCount() === 1;
}

/**
 * Brand SMTP as a last-resort recovery transport.
 *
 * Threat model: brand staff holding brand_settings.edit can point brand
 * SMTP at a server they control and intercept another account's sign-in
 * token. So brand SMTP is only used when NO other non-owner account can
 * edit that brand's settings — i.e. nobody except owner-equivalent
 * admins (who already have full access) and the recovering account
 * itself could have configured the SMTP server. This keeps recovery
 * working on small single-owner hosting where mail() is disabled and
 * no Env SMTP is set, without reopening the interception path.
 *
 * Returns SMTP settings array or null when no safe brand SMTP exists.
 */
function ppRecoveryBrandSmtp(array $account): ?array
{
    if (!function_exists('getData') || !function_exists('get_env')) return null;
    global $db_prefix;
    $aId = (string) ($account['a_id'] ?? '');
    if ($aId === '') return null;

    $permRes = json_decode((string) getData($db_prefix . 'permission',
        'WHERE a_id = :a_id AND status = :status', '* FROM',
        [':a_id' => $aId, ':status' => 'active']), true);
    if (empty($permRes['response'])) return null;

    foreach ($permRes['response'] as $row) {
        $brandId = (string) ($row['brand_id'] ?? '');
        if ($brandId === '') continue;
        if (get_env('smtp_status', $brandId) !== 'enabled') continue;
        $host = trim((string) get_env('smtp_host', $brandId));
        if ($host === '') continue;

        // Every other account that can edit this brand's settings must be
        // owner-equivalent; a staff editor could intercept the token.
        $editorsRes = json_decode((string) getData($db_prefix . 'permission',
            'WHERE brand_id = :brand_id AND status = :status', '* FROM',
            [':brand_id' => $brandId, ':status' => 'active']), true);
        $safe = true;
        foreach (($editorsRes['response'] ?? []) as $editorRow) {
            $editorId = (string) ($editorRow['a_id'] ?? '');
            if ($editorId === '' || $editorId === $aId) continue;
            $perms = json_decode((string) ($editorRow['permission'] ?? ''), true);
            if (empty($perms['resources']['brand_settings']['edit'])) continue;
            $editorRes = json_decode((string) getData($db_prefix . 'admin',
                'WHERE a_id = :a_id', '* FROM', [':a_id' => $editorId]), true);
            if (($editorRes['response'][0]['role'] ?? '') !== 'admin') { $safe = false; break; }
        }
        if (!$safe) continue;

        return [
            'host' => $host,
            'port' => (int) (get_env('smtp_port', $brandId) ?: 587),
            'enc'  => strtolower(trim((string) get_env('smtp_encryption', $brandId, 'tls'))),
            'user' => trim((string) get_env('smtp_username', $brandId)),
            'pass' => (string) get_env('smtp_password', $brandId),
        ];
    }
    return null;
}

function ppDeliverTemporaryLogin(array $account, string $token): void
{
    if (function_exists('do_action') && (!function_exists('has_action') || has_action('forgot.password'))) {
        do_action('forgot.password', ['full_name' => $account['full_name'], 'new_password' => $token, 'email' => $account['email']]);
        return;
    }
    $recipient = $account['email'] ?? '';
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('No valid recovery recipient email is configured.');
    }

    $brandName = 'Profess0rPay';
    $brandSender = '';
    $smtpHost = (string) (getenv('PP_RECOVERY_SMTP_HOST') ?: '');
    $smtpUser = (string) (getenv('PP_RECOVERY_SMTP_USER') ?: '');
    $smtpPass = (string) (getenv('PP_RECOVERY_SMTP_PASSWORD') ?: '');
    $smtpPort = (int) (getenv('PP_RECOVERY_SMTP_PORT') ?: 587);
    $smtpEnc  = $smtpPort === 465 ? 'ssl' : 'tls';

    // Recovery mail preference: Env SMTP, then local mail(), then brand
    // SMTP only when ppRecoveryBrandSmtp() proves no staff editor could
    // intercept the token (see its threat-model comment).
    if (function_exists('getData')) {
        global $db_prefix;
        $brandRes = json_decode((string) getData($db_prefix . 'brands', 'ORDER BY id ASC LIMIT 1'), true);
        if (!empty($brandRes['response'][0])) {
            $b = $brandRes['response'][0];
            $rawBName = trim((string) ($b['name'] ?? ''));
            if ($rawBName !== '' && $rawBName !== '--') $brandName = $rawBName;
            elseif (!empty($b['identify_name']) && $b['identify_name'] !== '--') $brandName = (string) $b['identify_name'];
            if (!empty($b['support_email_address']) && filter_var($b['support_email_address'], FILTER_VALIDATE_EMAIL)) {
                $brandSender = (string) $b['support_email_address'];
            }
        }
    }

    $sender = getenv('PP_RECOVERY_MAIL_FROM') ?: $brandSender ?: ini_get('sendmail_from');
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        $hostName = preg_replace('/^www\./i', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
        $hostName = preg_replace('/:\d+$/', '', $hostName);
        if ($hostName !== '' && strpos($hostName, '.') !== false && filter_var('noreply@' . $hostName, FILTER_VALIDATE_EMAIL)) {
            $sender = 'noreply@' . $hostName;
        }
    }
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('No trusted recovery mail sender is configured. Enable SMTP in Brand Settings or set PP_RECOVERY_MAIL_FROM.');
    }

    $message = "Use this single-use code in the password field on the {$brandName} sign-in page:\n\n" . $token
        . "\n\nThe code expires in 15 minutes. If you did not request it, ignore this message.";

    if ($smtpHost === '') {
        if (@mail($recipient, $brandName . ' sign-in code', $message, ['From' => $sender, 'Content-Type' => 'text/plain; charset=UTF-8'])) {
            return;
        }
        // mail() disabled/unavailable (common on shared hosting): fall
        // back to brand SMTP only when it is provably staff-safe.
        $brandSmtp = ppRecoveryBrandSmtp($account);
        if ($brandSmtp === null) {
            throw new RuntimeException('The recovery email could not be delivered. Configure Env SMTP (PP_RECOVERY_SMTP_*) or enable local mail().');
        }
        $smtpHost = $brandSmtp['host'];
        $smtpPort = $brandSmtp['port'];
        $smtpEnc  = $brandSmtp['enc'] === 'ssl' ? 'ssl' : 'tls';
        $smtpUser = $brandSmtp['user'];
        $smtpPass = $brandSmtp['pass'];
    }

    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $smtpHost;
    $mailer->Username = $smtpUser;
    $mailer->Password = $smtpPass;
    $mailer->SMTPAuth = $smtpUser !== '';
    $mailer->Port = $smtpPort;
    $mailer->SMTPSecure = $smtpEnc === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Timeout = 10;
    $mailer->setFrom($sender, $brandName);
    $mailer->addAddress($recipient);
    $mailer->CharSet = 'UTF-8';
    $mailer->Subject = $brandName . ' sign-in code';
    $mailer->Body = $message;
    $mailer->send();
}
