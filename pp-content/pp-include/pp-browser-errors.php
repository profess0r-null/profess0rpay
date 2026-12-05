<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

const PP_BROWSER_ERROR_LEVEL = 'Browser error';
const PP_BROWSER_ERROR_PAGES = [
    'admin' => 'Admin panel',
    'checkout' => 'Checkout',
    'checkout-status' => 'Payment status',
    'gateway' => 'Payment gateway',
    'invoice' => 'Public invoice',
    'payment-link' => 'Payment link',
];
const PP_BROWSER_ERROR_TYPES = [
    'ReferenceError' => 'A variable or function was referenced before it was available.',
    'TypeError' => 'Code tried to use a value in a way its type does not support.',
    'SyntaxError' => 'The browser could not parse JavaScript or data processed by it.',
    'RangeError' => 'A JavaScript value was outside the supported range.',
    'URIError' => 'JavaScript could not encode or decode a URI.',
    'Error' => 'JavaScript reported an error without a more specific supported type.',
];

function pp_browser_error_script(string $page): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset(PP_BROWSER_ERROR_PAGES[$page])) {
        return;
    }
    $_SESSION['pp_browser_error_tokens'][$page] ??= bin2hex(random_bytes(24));
    $base = pp_application_base_path($_SERVER);
    $attribute = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    echo '<script src="'.$attribute($base.'assets/js/pp-browser-errors.js?v=2').'" referrerpolicy="no-referrer"'
        .' data-endpoint="'.$attribute($base.'index.php?page=browser-error-report').'"'
        .' data-page="'.$attribute($page).'"'
        .' data-token="'.$attribute($_SESSION['pp_browser_error_tokens'][$page]).'"></script>';
}

function pp_browser_error_payload(string $body): ?array
{
    if (strlen($body) > 2048) {
        return null;
    }
    $data = json_decode($body, true, 8);
    if (!is_array($data)) {
        return null;
    }
    foreach (['token', 'page', 'kind', 'type', 'source'] as $key) {
        if (!isset($data[$key]) || !is_string($data[$key])) {
            return null;
        }
    }
    if (!preg_match('/^[a-f0-9]{48}$/D', $data['token'])
        || !isset(PP_BROWSER_ERROR_PAGES[$data['page']], PP_BROWSER_ERROR_TYPES[$data['type']])
        || !in_array($data['kind'], ['exception', 'rejection'], true)) {
        return null;
    }
    $source = $data['source'];
    if ($source !== 'Inline script') {
        if (strlen($source) > 160 || strpos($source, '..') !== false
            || !preg_match('~^(?:assets/js|pp-content/pp-admin)/(?:[a-z0-9_-]+/)*[a-z0-9._-]+\.js$~iD', $source)
            || !is_file(__DIR__.'/../../'.$source)) {
            return null;
        }
    }
    foreach (['line', 'column'] as $key) {
        if (!isset($data[$key]) || !is_int($data[$key]) || $data[$key] < 0 || $data[$key] > 1000000) {
            return null;
        }
    }

    return array_intersect_key($data, array_flip(['token', 'page', 'kind', 'type', 'source', 'line', 'column']));
}

function pp_store_browser_error(PDO $database, string $prefix, array $report): void
{
    $fingerprint = hash('sha256', implode('|', [
        $report['page'], $report['kind'], $report['type'], $report['source'], $report['line'], $report['column']
    ]));
    $lockName = 'pp-js-'.substr(hash('sha256', $prefix.$fingerprint), 0, 48);
    $lock = $database->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) {
        return;
    }
    $lock->closeCursor();

    try {
        $now = gmdate('Y-m-d H:i:s');
        $cutoff = gmdate('Y-m-d H:i:s', time() - 86400);
        $recent = $database->prepare("SELECT id, message
            FROM (SELECT id, error_level, message, created_at FROM {$prefix}system_logs ORDER BY id DESC LIMIT 500) AS recent_logs
            WHERE error_level = ? AND created_at >= ? AND LOCATE(?, message) > 0
            ORDER BY id DESC LIMIT 1");
        $recent->execute([PP_BROWSER_ERROR_LEVEL, $cutoff, '"fingerprint":"'.$fingerprint.'"']);
        $existing = $recent->fetch(PDO::FETCH_ASSOC);
        $recent->closeCursor();

        $record = [
            'fingerprint' => $fingerprint,
            'message' => ($report['kind'] === 'rejection' ? 'Unhandled promise rejection' : 'Uncaught JavaScript error').': '.$report['type'],
            'type' => $report['type'],
            'browser_page' => PP_BROWSER_ERROR_PAGES[$report['page']],
            'browser_kind' => $report['kind'],
            'column' => $report['column'],
            'cause' => PP_BROWSER_ERROR_TYPES[$report['type']],
            'occurrences' => 1,
            'last_seen' => $now,
        ];

        if ($existing) {
            $previous = json_decode(substr($existing['message'], strlen('PPLOG1:')), true);
            $record['occurrences'] = max(1, (int)($previous['occurrences'] ?? 1)) + 1;
            $update = $database->prepare("UPDATE {$prefix}system_logs SET message = ? WHERE id = ?");
            $update->execute(['PPLOG1:'.json_encode($record, JSON_THROW_ON_ERROR), $existing['id']]);
            return;
        }

        $insert = $database->prepare("INSERT INTO {$prefix}system_logs
            (error_level, message, file_name, line_number, url, ip_address, created_at) VALUES (?, ?, ?, ?, NULL, NULL, ?)");
        $insert->execute([
            PP_BROWSER_ERROR_LEVEL, 'PPLOG1:'.json_encode($record, JSON_THROW_ON_ERROR), $report['source'], $report['line'], $now
        ]);
    } finally {
        $release = $database->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
        $release->closeCursor();
    }
}

function pp_receive_browser_error(string $configFile): void
{
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        return;
    }
    if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin') {
        http_response_code(403);
        return;
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0])) !== 'application/json') {
        http_response_code(415);
        return;
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 2048) {
        http_response_code(413);
        return;
    }
    $report = pp_browser_error_payload((string)file_get_contents('php://input', false, null, 0, 2049));
    if ($report === null) {
        http_response_code(400);
        return;
    }

    $sessionCookie = $_COOKIE[session_name()] ?? null;
    if (!is_string($sessionCookie) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/D', $sessionCookie)
        || !@session_start(['use_strict_mode' => true])) {
        http_response_code(403);
        return;
    }
    $token = $_SESSION['pp_browser_error_tokens'][$report['page']] ?? '';
    if (!hash_equals($token, $report['token'])) {
        session_write_close();
        http_response_code(403);
        return;
    }
    $minute = intdiv(time(), 60);
    $limit = $_SESSION['pp_browser_error_limit'] ?? [];
    $count = ($limit['minute'] ?? null) === $minute ? $limit['count'] : 0;
    if ($count >= 12) {
        session_write_close();
        http_response_code(429);
        return;
    }
    $_SESSION['pp_browser_error_limit'] = ['minute' => $minute, 'count' => $count + 1];
    session_write_close();
    unset($report['token']);

    try {
        require $configFile;
        $dsn = 'mysql:host='.$db_host.';port='.($db_port ?? 3306).';dbname='.$db_name.';charset=utf8mb4';
        $database = new PDO($dsn, $db_user, $db_pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        pp_store_browser_error($database, $db_prefix, $report);
        http_response_code(204);
    } catch (Throwable $error) {
        http_response_code(503);
    }
}
