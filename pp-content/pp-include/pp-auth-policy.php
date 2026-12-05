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

    // Fall back to the Admin Panel's configured Brand SMTP settings when env vars are not set
    if ($smtpHost === '' && function_exists('getData') && function_exists('get_env')) {
        global $db_prefix;
        $brandRes = json_decode((string) getData($db_prefix . 'brands', 'ORDER BY id ASC LIMIT 1'), true);
        if (!empty($brandRes['status']) && !empty($brandRes['response'][0])) {
            $b = $brandRes['response'][0];
            $bId = $b['brand_id'] ?? '';
            $rawBName = trim((string) ($b['name'] ?? ''));
            if ($rawBName !== '' && $rawBName !== '--') {
                $brandName = $rawBName;
            } elseif (!empty($b['identify_name']) && $b['identify_name'] !== '--') {
                $brandName = (string) $b['identify_name'];
            }
            if (!empty($b['support_email_address']) && filter_var($b['support_email_address'], FILTER_VALIDATE_EMAIL)) {
                $brandSender = (string) $b['support_email_address'];
            }
            if ($bId !== '' && get_env('smtp_status', $bId) === 'enabled') {
                $cfgHost = trim((string) get_env('smtp_host', $bId));
                if ($cfgHost !== '') {
                    $smtpHost = $cfgHost;
                    $smtpUser = (string) get_env('smtp_username', $bId);
                    $smtpPass = (string) get_env('smtp_password', $bId);
                    $smtpPort = (int) (get_env('smtp_port', $bId) ?: 587);
                    $smtpEnc  = strtolower((string) get_env('smtp_encryption', $bId)) === 'ssl' ? 'ssl' : 'tls';
                    if ($brandSender === '' && filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
                        $brandSender = $smtpUser;
                    }
                }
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
        if (!@mail($recipient, $brandName . ' sign-in code', $message, ['From' => $sender, 'Content-Type' => 'text/plain; charset=UTF-8'])) {
            throw new RuntimeException('The recovery email could not be delivered. Configure SMTP in Brand Settings.');
        }
        return;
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
