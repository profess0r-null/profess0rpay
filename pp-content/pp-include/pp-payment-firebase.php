<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

final class PaymentFirebaseSender
{
    private array $credential;
    private string $accessToken = '';
    private int $refreshAt = 0;

    public function __construct(string $path, string $expectedProject)
    {
        $key = realpath($path);
        $webRoot = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 2));
        if (!$key || !$webRoot || !is_file($key)) throw new RuntimeException('Firebase credential path is invalid.');
        $pathKey = strtolower(str_replace('\\', '/', $key));
        $web = strtolower(rtrim(str_replace('\\', '/', $webRoot), '/'));
        if (str_starts_with($pathKey, $web . '/')) throw new RuntimeException('Keep Firebase credentials outside the web root.');
        $this->credential = json_decode(file_get_contents($key), true, 32, JSON_THROW_ON_ERROR);
        if (($this->credential['type'] ?? '') !== 'service_account'
            || ($this->credential['project_id'] ?? '') !== $expectedProject
            || !preg_match('/\A[a-z][a-z0-9-]{4,62}\z/', $expectedProject)
            || !filter_var($this->credential['client_email'] ?? '', FILTER_VALIDATE_EMAIL)
            || !is_string($this->credential['private_key'] ?? null)) {
            throw new RuntimeException('Firebase service account does not match the configured project.');
        }
    }

    public function verifyCredentials(): void
    {
        $this->authenticate();
    }

    public function send(string $registration, string $eventId, string $status, string $binding): string
    {
        $project = $this->credential['project_id'];
        $message = ['message' => [
            'token' => $registration,
            'data' => ['type' => 'payment_alert', 'event_id' => $eventId, 'payment_status' => $status, 'binding' => $binding],
            'android' => ['priority' => 'HIGH', 'ttl' => '3600s',
                'restricted_package_name' => 'com.profess0rpay.companion'],
        ]];
        $url = 'https://fcm.googleapis.com/v1/projects/' . $project . '/messages:send';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $token = $this->authenticate();
            [$code, $json] = $this->post($url, json_encode($message, JSON_THROW_ON_ERROR), [
                'Content-Type: application/json', 'Authorization: Bearer ' . $token,
            ]);
            if ($code === 401 && $attempt === 0) {
                $this->refreshAt = 0;
                continue;
            }
            if ($code === 200 && !empty($json['name'])) return 'sent';
            foreach ($json['error']['details'] ?? [] as $detail) {
                if (($detail['errorCode'] ?? '') === 'UNREGISTERED') return 'unregistered';
            }
            if ($code === 0 || $code === 429 || $code >= 500) return 'retry';
            error_log('Payment push was rejected by Firebase (HTTP ' . $code . ').');
            return 'failed';
        }
        return 'retry';
    }

    private function authenticate(): string
    {
        if ($this->refreshAt > time()) return $this->accessToken;
        $encode = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $url = 'https://oauth2.googleapis.com/token';
        $now = time();
        $claims = $encode('{"alg":"RS256","typ":"JWT"}') . '.' . $encode(json_encode([
            'iss' => $this->credential['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $url, 'iat' => $now, 'exp' => $now + 3600,
        ], JSON_THROW_ON_ERROR));
        if (!openssl_sign($claims, $signature, $this->credential['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign a Firebase credential.');
        }
        [$code, $response] = $this->post($url, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $claims . '.' . $encode($signature),
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        if ($code !== 200 || !is_string($response['access_token'] ?? null)) {
            throw new RuntimeException('Firebase authorization is unavailable (HTTP ' . $code . ').');
        }
        $this->accessToken = $response['access_token'];
        $this->refreshAt = $now + max(30, (int) ($response['expires_in'] ?? 3600) - 120);
        return $this->accessToken;
    }

    private function post(string $url, string $body, array $headers): array
    {
        $curl = curl_init($url);
        try {
            curl_setopt_array($curl, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            ]);
            $result = curl_exec($curl);
            return [(int) curl_getinfo($curl, CURLINFO_HTTP_CODE), is_string($result) ? (json_decode($result, true) ?: []) : []];
        } finally {
            curl_close($curl);
        }
    }
}

function ppDispatchPaymentPush(PDO $db, string $prefix, callable $send, int $limit = 30): int
{
    if (!preg_match('/\A[a-zA-Z0-9_]{1,32}\z/', $prefix)) throw new InvalidArgumentException('Invalid payment table prefix.');
    $delivery = "`{$prefix}payment_push_deliveries`";
    $event = "`{$prefix}payment_push_events`";
    $registration = "`{$prefix}payment_push_devices`";
    $device = "`{$prefix}device`";
    $brand = "`{$prefix}companion_review_devices`";
    $payments = "`{$prefix}transaction`";
    $db->exec("INSERT IGNORE INTO $delivery (event_id,device_row,next_attempt)
        SELECT e.id,r.device_row,UTC_TIMESTAMP() FROM $event e
        JOIN $brand b ON b.brand_id = e.brand_id
        JOIN $device d ON d.id = b.device_row AND d.status = 'used'
        JOIN $registration r ON r.device_row = d.id AND e.created_at >= r.registered_at
        WHERE e.created_at >= UTC_TIMESTAMP() - INTERVAL 1 HOUR");
    $db->exec("UPDATE $delivery d JOIN $event e ON e.id=d.event_id SET
        d.state='skipped', d.lease_id=NULL, d.lease_until=NULL
        WHERE d.state IN ('ready','sending') AND e.created_at < UTC_TIMESTAMP() - INTERVAL 1 HOUR");
    $limit = max(1, min(100, $limit));
    $candidates = $db->query("SELECT d.event_id,d.device_row FROM $delivery d
        WHERE (d.state='ready' AND d.next_attempt <= UTC_TIMESTAMP())
           OR (d.state='sending' AND d.lease_until <= UTC_TIMESTAMP())
        ORDER BY d.next_attempt,d.event_id LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
    $claim = $db->prepare("UPDATE $delivery SET state='sending', attempts=attempts+1,
        lease_id=?, lease_until=UTC_TIMESTAMP()+INTERVAL 90 SECOND
        WHERE event_id=? AND device_row=? AND ((state='ready' AND next_attempt <= UTC_TIMESTAMP())
            OR (state='sending' AND lease_until <= UTC_TIMESTAMP()))");
    $tokens = ppSecurityTable($db, $prefix);
    $load = $db->prepare("SELECT e.brand_id,e.payment_status,p.status AS current_status,d.otp,r.token,ship.attempts,
            credential.request_hash AS token_hash
        FROM $delivery ship JOIN $event e ON e.id=ship.event_id
        LEFT JOIN $payments p ON p.id=e.payment_id AND p.brand_id=e.brand_id
        LEFT JOIN $device d ON d.id=ship.device_row AND d.status='used'
        LEFT JOIN $tokens credential ON credential.scope='device'
            AND credential.request_key=CONVERT(SHA2(d.otp,256) USING ascii)
        LEFT JOIN $registration r ON r.device_row=ship.device_row AND r.registered_at <= e.created_at
        WHERE ship.event_id=? AND ship.device_row=? AND ship.lease_id=CONVERT(? USING ascii)");
    $complete = $db->prepare("UPDATE $delivery SET state=?, next_attempt=UTC_TIMESTAMP()+INTERVAL ? SECOND,
        lease_id=NULL,lease_until=NULL WHERE event_id=? AND device_row=? AND lease_id=CONVERT(? USING ascii)");
    $remove = $db->prepare("DELETE FROM $registration WHERE device_row=? AND token=?");
    $processed = 0;
    foreach ($candidates as $candidate) {
        $eventId = (string) $candidate['event_id'];
        $deviceId = (int) $candidate['device_row'];
        $lease = bin2hex(random_bytes(16));
        $claim->execute([$lease,$eventId,$deviceId]);
        if ($claim->rowCount() !== 1) continue;
        $load->execute([$eventId,$deviceId,$lease]);
        $row = $load->fetch(PDO::FETCH_ASSOC);
        $status = 'skipped';
        $delay = 0;
        if ($row && $row['token'] && $row['otp'] && $row['token_hash']
            && ($row['payment_status'] === 'completed' || $row['current_status'] === 'pending')
            && $row['current_status'] !== null) {
            $context = ppCompanionReviewContext($db, $prefix, $row['otp']);
            if (($context['brand']['brand_id'] ?? null) === $row['brand_id']) {
                try {
                    $status = $send($row['token'], $eventId, $row['payment_status'],
                        hash('sha256', 'payment-alert|' . $row['token_hash']));
                } catch (Throwable $error) {
                    $status = 'retry';
                    error_log('Payment push transport temporarily unavailable.');
                }
                if ($status === 'unregistered') {
                    $remove->execute([$deviceId,$row['token']]);
                    $status = 'skipped';
                } elseif ($status === 'retry') {
                    $attempt = (int) $row['attempts'];
                    $status = $attempt < 6 ? 'ready' : 'failed';
                    $delay = min(900, 15 * (2 ** min($attempt, 6)));
                }
            }
        }
        $complete->execute([$status,$delay,$eventId,$deviceId,$lease]);
        $processed++;
    }
    return $processed;
}
