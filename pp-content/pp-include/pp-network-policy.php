<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppIsLocalDevServer(): bool
{
    if (defined('PP_LOCAL_DEV_MODE') && PP_LOCAL_DEV_MODE === true) {
        return true;
    }
    $serverAddr = (string) ($_SERVER['SERVER_ADDR'] ?? '');
    $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $loopback = ['127.0.0.1', '::1'];
    return in_array($serverAddr, $loopback, true) && in_array($remoteAddr, $loopback, true);
}

function ppPublicHost(string $host): bool
{
    if (ppIsLocalDevServer() && in_array(strtolower($host), ['localhost', '127.0.0.1'], true)) {
        return true;
    }
    return (bool) preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/i', $host);
}

function ppOutboundUrl(mixed $url, bool $httpsOnly = true): ?array
{
    if (!is_string($url) || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    $isLocalTarget = ppIsLocalDevServer() && in_array($host, ['localhost', '127.0.0.1'], true);
    $port = $isLocalTarget ? (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)) : ($scheme === 'https' ? 443 : 80);
    $allowedSchemes = ($httpsOnly && !$isLocalTarget) ? ['https'] : ['http', 'https'];
    if (!in_array($scheme, $allowedSchemes, true) || !ppPublicHost($host)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
        || (!$isLocalTarget && ($parts['port'] ?? $port) !== $port)) {
        return null;
    }
    return [$host, $port];
}

function ppPublicCurlOptions(string $url, bool $httpsOnly = true): ?array
{
    $destination = ppOutboundUrl($url, $httpsOnly);
    if ($destination === null) return null;
    [$host, $port] = $destination;
    if (ppIsLocalDevServer() && in_array($host, ['localhost', '127.0.0.1'], true)) {
        return [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ];
    }
    $answers = @dns_get_record($host, DNS_A | DNS_AAAA);
    $ips = [];
    foreach ($answers ?: [] as $answer) {
        $ip = $answer['ip'] ?? $answer['ipv6'] ?? null;
        if ($ip === null) continue;
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) || str_starts_with(strtolower($ip), '::ffff:')) return null;
        $ips[] = str_contains($ip, ':') ? '['.$ip.']' : $ip;
    }
    if (!$ips) return null;

    return [
        CURLOPT_RESOLVE => [$host.':'.$port.':'.implode(',', array_unique($ips))],
        CURLOPT_PROTOCOLS => $httpsOnly ? CURLPROTO_HTTPS : CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => '',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
}

function ppBrandDomainTable(PDO $db, string $prefix): string
{
    if (!preg_match('/\A[a-zA-Z0-9_]*\z/', $prefix)) throw new RuntimeException('Invalid database prefix.');
    $table = $prefix.'brand_domain';
    static $ready = [];
    if (!isset($ready[$table])) {
        try {
            $db->query("SELECT 1 FROM `$table` LIMIT 0");
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1146 || $db->inTransaction()) throw $error;
            $db->exec("CREATE TABLE IF NOT EXISTS `$table` (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                brand_id VARCHAR(15) NOT NULL,
                domain VARCHAR(253) CHARACTER SET ascii NOT NULL,
                status ENUM('active','inactive') NOT NULL,
                created_date DATETIME NOT NULL,
                updated_date DATETIME NOT NULL,
                UNIQUE KEY brand_host (brand_id, domain)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $ready[$table] = true;
    }
    return $table;
}

function ppBrandDomain(PDO $db, string $prefix, string $brand, string $host): ?array
{
    if ($brand === '' || !ppPublicHost($host)) return null;
    $table = ppBrandDomainTable($db, $prefix);
    $query = $db->prepare("SELECT id, domain, status FROM `$table` WHERE brand_id = ? AND domain = ?");
    $query->execute([$brand, $host]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function ppPrepareWebhook(string $url, array $payload): CurlHandle|int
{
    global $db_prefix;
    $ref = $payload['pp_id'] ?? null;
    if (!is_string($ref) || !preg_match('/\A[A-Za-z0-9_-]{1,50}\z/', $ref)) return 0;
    try {
        $db = connectDatabase();
        $query = $db->prepare("SELECT * FROM `{$db_prefix}transaction` WHERE ref = ? AND webhook_url = ? LIMIT 2");
        $query->execute([$ref, $url]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 1 || !hash_equals((string) $rows[0]['webhook_url'], $url)) return 0;
        $transaction = $rows[0];
        if ($transaction['source'] === 'invoice') return ppSyncInvoicePayment($transaction) ? 200 : 500;
        $destination = ppOutboundUrl($url);
        if ($destination === null) {
            $parsed = @parse_url($url);
            $safeTarget = is_array($parsed) ? (($parsed['scheme'] ?? 'invalid') . '://' . ($parsed['host'] ?? 'unknown')) : 'malformed';
            error_log('Webhook blocked (invalid or non-HTTPS URL): ' . $safeTarget);
            return 0;
        }
        if ((ppBrandDomain($db, $db_prefix, (string) $transaction['brand_id'], $destination[0])['status'] ?? '') !== 'active') {
            error_log('Webhook blocked (domain not active in Brand Domains): ' . $destination[0]);
            return 0;
        }
        $options = ppPublicCurlOptions($url);
        if ($options === null) {
            error_log('Webhook blocked (DNS or non-public IP range): ' . $destination[0]);
            return 0;
        }
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $headers = ['Content-Type: application/json'];
        $brandIdStr = (string) $transaction['brand_id'];
        $signingSecret = '';
        if (function_exists('get_env') && function_exists('set_env')) {
            $signingSecret = trim((string) get_env('webhook-signing-secret', $brandIdStr));
            if ($signingSecret === '' || $signingSecret === '--') {
                $signingSecret = bin2hex(random_bytes(32));
                set_env('webhook-signing-secret', $signingSecret, $brandIdStr);
            }
        }
        if ($signingSecret !== '') {
            $ts = (string) time();
            $sig = hash_hmac('sha256', $ts . '.' . $body, $signingSecret);
            $headers[] = 'X-PP-Timestamp: ' . $ts;
            $headers[] = 'X-PP-Signature: sha256=' . $sig;
        }
        $handle = curl_init($url);
        if ($handle === false) return 0;
        curl_setopt_array($handle, $options + [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_WRITEFUNCTION => static fn($handle, $data) => strlen($data),
        ]);
        return $handle;
    } catch (Throwable $error) {
        error_log('Webhook preparation failed.');
        return 0;
    }
}

function ppSyncInvoicePayment(array $transaction): bool
{
    global $db_prefix;
    if (($transaction['source'] ?? '') !== 'invoice') return false;
    $metadata_decode = json_decode($transaction['metadata'], true);

    $invoiceIDD  = trim((string) ($metadata_decode['invoice_id'] ?? ''));
    if ($invoiceIDD === '') {
        return false;
    }

    $params = [ ':ref' => $invoiceIDD, ':brand_id' => $transaction['brand_id'] ];

    $response_invoice = json_decode(getData($db_prefix.'invoice','WHERE ref = :ref AND brand_id = :brand_id', '* FROM', $params),true);
    if (empty($response_invoice['status']) || empty($response_invoice['response'][0])) {
        return false;
    }
    if($response_invoice['status'] == true){
        $nextInvoiceStatus = match ($transaction['status']) {
            'completed' => 'paid',
            'refunded' => 'refunded',
            default => null,
        };
        if (!$nextInvoiceStatus) {
            return true;
        }
        $invoiceStatus = connectDatabase()->prepare("UPDATE `{$db_prefix}invoice`
            SET gateway_id=?, status=?, updated_date=?
            WHERE id=? AND status<>? AND (status<>'refunded' OR ?<>'paid')");
        try {
            $invoiceStatus->execute([
                $transaction['gateway_id'],
                $nextInvoiceStatus,
                getCurrentDatetime('Y-m-d H:i:s'),
                $response_invoice['response'][0]['id'],
                $nextInvoiceStatus,
                $nextInvoiceStatus,
            ]);
        } catch (PDOException $error) {
            error_log('Invoice status update failed.');
                return false;
        }
        if ($invoiceStatus->rowCount() === 0) {
            return true;
        }

        $params = [ ':ref' => $invoiceIDD, ':brand_id' => $transaction['brand_id'] ];

        $response_invoice = json_decode(getData($db_prefix.'invoice','WHERE ref = :ref AND brand_id = :brand_id', '* FROM', $params),true);

        $params = [ ':brand_id' => $response_invoice['response'][0]['brand_id'] ];
        $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);

        $invoice_items_array = [];

        $response_items = json_decode(getData($db_prefix.'invoice_items','WHERE brand_id ="'.$response_invoice['response'][0]['brand_id'].'" AND invoice_id ="'.$response_invoice['response'][0]['ref'].'"'),true);
        foreach (($response_items['response'] ?? []) as $rowItem) {
            $invoice_items_array[] = [
                'description' => $rowItem['description'],
                'amount'      => money_round($rowItem['amount']),
                'quantity'    => money_round($rowItem['quantity']),
                'discount'    => money_round($rowItem['discount']),
                'vat'         => money_round($rowItem['vat'])
            ];
        }

        $all_invoices= [
            'customer_info'  => $response_invoice['response'][0]['customer_info'],
            'invoice_info'   => [
                'invoice_id'   => $response_invoice['response'][0]['ref'],
                'brand_id'     => $response_invoice['response'][0]['brand_id'],
                'currency'     => $response_invoice['response'][0]['currency'],
                'due_date'     => $response_invoice['response'][0]['due_date'],
                'shipping'     => money_round($response_invoice['response'][0]['shipping']),
                'status'       => $response_invoice['response'][0]['status'],
                'note'         => $response_invoice['response'][0]['note'],
                'private_note' => $response_invoice['response'][0]['private_note'],
                'created_date' => convertUTCtoUserTZ($response_invoice['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                'updated_date' => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s'), ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
            ],
            'invoice_items'  => $invoice_items_array
        ];
        if (!empty($all_invoices) && function_exists('do_action')) {
            try { do_action('invoices.updated.status', $all_invoices); }
            catch (Throwable $error) { error_log('Invoice status hook failed.'); }
        }
    }
    return true;
}
