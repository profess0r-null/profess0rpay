<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppApiSanitizeUrl(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') return '';
    $parts = @parse_url($raw);
    if (!is_array($parts) || empty($parts['host'])) {
        return substr(preg_replace('/[\r\n\t]+/', ' ', $raw), 0, 120);
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? 'http'));
    $host = strtolower((string) $parts['host']);
    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    $path = (string) ($parts['path'] ?? '');
    return $scheme . '://' . $host . $port . substr($path, 0, 80);
}

function ppApiIsLocalOrPrivateHost(string $url): bool
{
    $host = strtolower((string) (@parse_url(trim($url), PHP_URL_HOST) ?? ''));
    if ($host === '') return false;
    if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) return true;
    if (str_ends_with($host, '.local') || str_ends_with($host, '.test') || str_ends_with($host, '.localhost')) return true;
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    return false;
}

function ppRegisterApiFailureMonitor(string $endpoint): void
{
    static $registered = false;
    if ($registered) return;
    $registered = true;

    $endpointClean = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $endpoint) ?: 'unknown';
    ob_start();

    register_shutdown_function(static function () use ($endpointClean): void {
        $body = '';
        if (ob_get_level() > 0) {
            $body = (string) ob_get_contents();
        }
        $httpCode = (int) http_response_code();
        if ($httpCode < 400) {
            return;
        }
        if (!class_exists('Profess0rPayLogger')) {
            return;
        }

        $resJson = json_decode($body, true);
        $errCode = is_array($resJson) ? (string) ($resJson['error']['code'] ?? $resJson['code'] ?? 'API_FAILED') : 'HTTP_' . $httpCode;
        $errMsg = is_array($resJson) ? (string) ($resJson['error']['message'] ?? $resJson['message'] ?? '') : '';

        $rawIn = (string) @file_get_contents('php://input');
        $inJson = json_decode($rawIn, true);
        $reqData = is_array($inJson) ? $inJson : $_POST;

        $returnUrl = is_string($reqData['return_url'] ?? null) ? $reqData['return_url'] : '';
        $webhookUrl = is_string($reqData['webhook_url'] ?? null) ? $reqData['webhook_url'] : '';
        $cancelUrl = is_string($reqData['cancel_url'] ?? null) ? $reqData['cancel_url'] : '';
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 90);

        $localUrls = [];
        $httpOnlyWebhooks = [];
        foreach (['return_url' => $returnUrl, 'webhook_url' => $webhookUrl, 'cancel_url' => $cancelUrl] as $k => $u) {
            if ($u === '' || $u === '--') continue;
            if (ppApiIsLocalOrPrivateHost($u)) {
                $localUrls[] = $k . '=' . ppApiSanitizeUrl($u);
            }
            if ($k === 'webhook_url' && stripos(trim($u), 'http://') === 0) {
                $httpOnlyWebhooks[] = ppApiSanitizeUrl($u);
            }
        }

        // Build crystal-clear diagnostic message
        $reasonTag = $errCode;
        $humanNote = $errMsg !== '' ? $errMsg : ('API request failed with HTTP ' . $httpCode);
        if ($errCode === 'INVALID_URL' && !empty($localUrls)) {
            $reasonTag = 'LOCALHOST_NOT_ALLOWED';
            $humanNote = 'External site sent a localhost/private URL (' . implode(', ', $localUrls) . '). Live server cannot connect to localhost — merchant must host on a public HTTPS domain first.';
        } elseif ($errCode === 'INVALID_URL' && !empty($httpOnlyWebhooks)) {
            $reasonTag = 'WEBHOOK_HTTPS_REQUIRED';
            $humanNote = 'External site sent an http:// webhook URL (' . implode(', ', $httpOnlyWebhooks) . '). Live webhooks require https://.';
        } elseif ($rawIn !== '' && !is_array($inJson) && stripos($contentType, 'application/json') !== false) {
            $reasonTag = 'MALFORMED_JSON';
            $humanNote = 'External site sent malformed JSON payload. ' . $humanNote;
        }

        $trace = [
            ['file' => 'Endpoint', 'line' => $httpCode, 'call' => ($_SERVER['REQUEST_METHOD'] ?? 'POST') . ' /api/' . $endpointClean],
            ['file' => 'Error Code', 'line' => 0, 'call' => $reasonTag],
            ['file' => 'User-Agent', 'line' => 0, 'call' => $userAgent],
        ];
        if ($origin !== '') {
            $trace[] = ['file' => 'Origin / Referer', 'line' => 0, 'call' => ppApiSanitizeUrl($origin)];
        }
        if ($contentType !== '') {
            $trace[] = ['file' => 'Content-Type', 'line' => 0, 'call' => substr($contentType, 0, 80)];
        }
        if ($returnUrl !== '') {
            $trace[] = ['file' => 'return_url', 'line' => 0, 'call' => ppApiSanitizeUrl($returnUrl)];
        }
        if ($webhookUrl !== '') {
            $trace[] = ['file' => 'webhook_url', 'line' => 0, 'call' => ppApiSanitizeUrl($webhookUrl)];
        }
        if ($cancelUrl !== '') {
            $trace[] = ['file' => 'cancel_url', 'line' => 0, 'call' => ppApiSanitizeUrl($cancelUrl)];
        }
        if (isset($reqData['amount']) || isset($reqData['currency'])) {
            $trace[] = ['file' => 'Payload', 'line' => 0, 'call' => 'amount=' . substr((string) ($reqData['amount'] ?? ''), 0, 24)
                . ', currency=' . substr((string) ($reqData['currency'] ?? ''), 0, 12)];
        }

        Profess0rPayLogger::log(
            'API Error',
            '[' . $reasonTag . '] ' . $humanNote,
            'api/' . $endpointClean,
            $httpCode,
            [
                'type' => $reasonTag,
                'code' => 'HTTP ' . $httpCode,
                'trace' => $trace,
            ]
        );
    });
}

function ppLogWebhookFailure(string $url, int $httpStatus): void
{
    if ($httpStatus >= 200 && $httpStatus < 300) {
        return;
    }
    if (!class_exists('Profess0rPayLogger')) {
        return;
    }

    $cleanUrl = ppApiSanitizeUrl($url);
    $isLocal = ppApiIsLocalOrPrivateHost($url);
    if ($isLocal) {
        $tag = 'WEBHOOK_LOCALHOST_UNREACHABLE';
        $msg = 'Webhook delivery failed to localhost/private URL (' . $cleanUrl . '). Live server cannot reach a merchant\'s local machine.';
    } elseif ($httpStatus === 0) {
        $tag = 'WEBHOOK_UNREACHABLE';
        $msg = 'Webhook delivery failed (HTTP 0 / timeout or SSL error) to ' . $cleanUrl . '.';
    } elseif ($httpStatus === 404) {
        $tag = 'WEBHOOK_NOT_FOUND';
        $msg = 'Merchant webhook endpoint returned HTTP 404 Not Found at ' . $cleanUrl . '.';
    } elseif ($httpStatus === 401 || $httpStatus === 403) {
        $tag = 'WEBHOOK_REJECTED';
        $msg = 'Merchant webhook rejected the request (HTTP ' . $httpStatus . ' — check API key/signature check or firewall) at ' . $cleanUrl . '.';
    } else {
        $tag = 'WEBHOOK_HTTP_' . $httpStatus;
        $msg = 'Merchant webhook returned HTTP ' . $httpStatus . ' at ' . $cleanUrl . '.';
    }

    Profess0rPayLogger::log(
        'Webhook Error',
        '[' . $tag . '] ' . $msg,
        'webhook-delivery',
        $httpStatus,
        [
            'type' => $tag,
            'code' => 'HTTP ' . $httpStatus,
            'trace' => [
                ['file' => 'Destination', 'line' => $httpStatus, 'call' => $cleanUrl],
            ],
        ]
    );
}
