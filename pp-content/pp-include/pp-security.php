<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppSecurityTable(PDO $db, string $prefix): string
{
    if (!preg_match('/\A[a-zA-Z0-9_]*\z/', $prefix)) {
        throw new RuntimeException('Invalid database table prefix.');
    }

    $table = "`{$prefix}security_requests`";
    static $ready = [];
    if (!isset($ready[$table])) {
        try {
            $db->query("SELECT 1 FROM $table LIMIT 0");
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1146 || $db->inTransaction()) {
                throw $error;
            }
            $db->exec("CREATE TABLE IF NOT EXISTS $table (
                scope VARCHAR(24) CHARACTER SET ascii NOT NULL,
                request_key CHAR(64) CHARACTER SET ascii NOT NULL,
                request_hash CHAR(64) CHARACTER SET ascii NOT NULL,
                PRIMARY KEY (scope, request_key)
            ) ENGINE=InnoDB");
        }
        $ready[$table] = true;
    }
    return $table;
}

function ppClaimSecurityRequest(PDO $db, string $table, string $scope, string $key, string $hash): bool
{
    try {
        $insert = $db->prepare("INSERT INTO $table (scope, request_key, request_hash) VALUES (?, ?, ?)");
        $insert->execute([$scope, $key, $hash]);
        return true;
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
            throw $error;
        }
    }

    $read = $db->prepare("SELECT request_hash FROM $table WHERE scope = ? AND request_key = ? FOR UPDATE");
    $read->execute([$scope, $key]);
    $recorded = $read->fetchColumn();
    if (!is_string($recorded) || !hash_equals($recorded, $hash)) {
        throw new InvalidArgumentException('This request was already submitted with different details. Reload the form to start a new request.');
    }
    return false;
}

function ppDeviceTokenSelector(PDO $db, string $prefix, mixed $token): string
{
    if (!is_string($token) || !preg_match('/\A(?:[a-f0-9]{48}|[a-f0-9]{64})\z/', $token)) {
        return '';
    }
    $selector = substr($token, 0, 15);
    $table = ppSecurityTable($db, $prefix);
    $query = $db->prepare("SELECT request_hash FROM $table WHERE scope = 'device' AND request_key = ?");
    $query->execute([hash('sha256', $selector)]);
    $expected = $query->fetchColumn();
    return is_string($expected) && hash_equals($expected, hash('sha256', $token)) ? $selector : '';
}

function ppUpdateExchangeRate(PDO $db, string $prefix, string $brand, mixed $code, string $rate, string $updatedAt): void
{
    if (!is_string($code) || !preg_match('/\A[a-z0-9]{3,12}\z/i', $code) || !preg_match('/\A[a-zA-Z0-9_]*\z/', $prefix)) {
        return;
    }
    $update = $db->prepare("UPDATE `{$prefix}currency` SET rate = ?, updated_date = ? WHERE brand_id = ? AND code = ?");
    $update->execute([$rate, $updatedAt, $brand, $code]);
}

final class PaymentRefundException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message, int $httpStatus)
    {
        parent::__construct($message, $httpStatus);
    }
}

function ppRefundPayment(PDO $db, string $prefix, string $brand, array $transaction, string $reason): array
{
    if (($transaction['brand_id'] ?? '') !== $brand || ($transaction['status'] ?? '') !== 'completed') {
        throw new PaymentRefundException('INVALID_STATUS', 'Only completed transactions for this brand can be refunded.', 409);
    }
    $table = ppSecurityTable($db, $prefix);
    $gateway = $db->prepare("SELECT slug FROM `{$prefix}gateways` WHERE gateway_id = ? AND brand_id = ?");
    $gateway->execute([$transaction['gateway_id'], $brand]);
    if ($gateway->fetchColumn() !== 'bkash-api-tokenized') {
        throw new PaymentRefundException('REFUND_UNSUPPORTED', 'This gateway does not support automated refunds.', 422);
    }

    $key = hash('sha256', $brand."\0".$transaction['ref']);
    if (!ppClaimSecurityRequest($db, $table, 'refund', $key, $key)) {
        throw new PaymentRefundException('REFUND_ALREADY_REQUESTED', 'A refund was already requested for this payment. Check its status.', 409);
    }

    $result = pp_bkash_tokenized_refund($transaction, [
        'amount' => money_round($transaction['local_net_amount']),
        'sku' => $transaction['ref'],
        'reason' => $reason,
    ]);
    if (empty($result['status'])) {
        throw new PaymentRefundException('REFUND_REVIEW_REQUIRED', 'Confirm refund status with the gateway before retrying.', 502);
    }

    $sourceInfo = json_decode($transaction['source_info'] ?? '', true);
    $sourceInfo = is_array($sourceInfo) ? $sourceInfo : [];
    foreach (['refundTrxId' => 'Refund TrxID', 'refundAmount' => 'Refund Amount', 'completedTime' => 'Refund Time'] as $field => $label) {
        if (!empty($result['data'][$field])) {
            $sourceInfo[] = ['label' => $label, 'value' => $result['data'][$field]];
        }
    }
    $sourceInfoJson = json_encode($sourceInfo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $update = $db->prepare("UPDATE `{$prefix}transaction` SET status = 'refunded', updated_date = ?, source_info = ? WHERE id = ? AND brand_id = ? AND status = 'completed'");
    $update->execute([getCurrentDatetime('Y-m-d H:i:s'), $sourceInfoJson, $transaction['id'], $brand]);
    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Gateway confirmed refund but the transaction requires reconciliation.');
    }
    if (function_exists('ppAdminAuditWriteResult')) {
        ppAdminAuditWriteResult($update->rowCount(), false);
    }
    $transaction['source_info'] = $sourceInfoJson;
    $transaction['status'] = 'refunded';
    if (($transaction['source'] ?? '') === 'invoice') {
        try {
            if (!ppSyncInvoicePayment($transaction)) {
                $url = $transaction['webhook_url'] ?? '';
                if ($url === '' || $url === '--') throw new RuntimeException('Missing invoice synchronization route.');
                $retry = $db->prepare("INSERT INTO `{$prefix}webhook_log` (ref, brand_id, url, payload, created_date, updated_date) VALUES (?, ?, ?, ?, ?, ?)");
                $retry->execute([generateItemID(), $brand, $url, json_encode(['pp_id' => $transaction['ref']], JSON_THROW_ON_ERROR), getCurrentDatetime(), getCurrentDatetime()]);
            }
        } catch (Throwable $error) {
            error_log('Invoice refund synchronization requires reconciliation.');
        }
    }
    return $transaction;
}

function ppSafeInvoiceNote(mixed $value): string
{
    if (!is_string($value) || $value === '') {
        return '';
    }
    if (strlen($value) > 65535) {
        throw new InvalidArgumentException('The invoice note is too long.');
    }

    $document = new DOMDocument();
    $document->loadHTML('<meta charset="utf-8"><body>'.$value, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body) {
        return '';
    }

    $clean = static function (DOMNode $node) use (&$clean): string {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'], true)) {
            return '';
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= $clean($child);
        }
        if (in_array($tag, ['p', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'h2', 'h3', 'h4', 'table', 'thead', 'tbody', 'tr', 'th', 'td'], true)) {
            return "<$tag>$children</$tag>";
        }
        return $children;
    };

    return $clean($body);
}

function ppSafeInvoiceBackground(mixed $url): string
{
    if (!is_string($url) || !preg_match('~\A(?:https://[^/]+/|/(?!/))[^\s<>"\'\\\\();]+\z~i', $url)
        || strpbrk($url, "\"'\\();<>") !== false) {
        return '';
    }
    return $url;
}

function ppPrivateUpdateDirectory(): string
{
    $directory = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'profess0rpay-'.bin2hex(random_bytes(16));
    if (!mkdir($directory, 0700) || !is_dir($directory)) {
        throw new RuntimeException('Could not create a private update directory.');
    }
    return $directory;
}

function ppExtractSignedUpdate(string $archive, string $destination, string $applicationRoot): void
{
    $publicKey = getenv('PP_UPDATE_PUBLIC_KEY');
    if (!is_string($publicKey) || $publicKey === '') {
        throw new RuntimeException('A trusted update signing key is required.');
    }
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
        throw new RuntimeException('The update archive could not be opened.');
    }

    try {
        $manifestName = 'pp-update-manifest.json';
        $signatureName = 'pp-update-signature.txt';
        $manifest = $zip->getFromName($manifestName, 1024 * 1024);
        $signatureText = $zip->getFromName($signatureName, 8192);
        $signature = is_string($signatureText) ? base64_decode(trim($signatureText), true) : false;
        if (!is_string($manifest) || $signature === false || openssl_verify($manifest, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('The update signature is missing or invalid.');
        }
        $files = json_decode($manifest, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($files) || $files === [] || $zip->numFiles > 20000) {
            throw new RuntimeException('Invalid update file manifest.');
        }

        $seen = [];
        $extracted = [];
        $totalBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            $name = $entry['name'];
            $canonicalName = strtolower(rtrim($name, '/'));
            if (isset($seen[$canonicalName])) {
                throw new RuntimeException('The update contains duplicate paths.');
            }
            $seen[$canonicalName] = true;
            if ($name === $manifestName || $name === $signatureName) {
                continue;
            }

            $target = rtrim($applicationRoot, '/\\');
            foreach (explode('/', rtrim($name, '/')) as $segment) {
                if (!preg_match('/\A[a-zA-Z0-9_][a-zA-Z0-9_.-]*\z/', $segment)
                    || str_ends_with($segment, '.')
                    || preg_match('/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])(?:\.|\z)/i', $segment)) {
                    throw new RuntimeException('The update contains an invalid file path.');
                }
                $target .= DIRECTORY_SEPARATOR.$segment;
                if (is_link($target)) {
                    throw new RuntimeException('The update target contains a symbolic link.');
                }
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            $expected = $files[$name] ?? null;
            $totalBytes += $entry['size'];
            if (!is_string($expected) || !preg_match('/\A[a-f0-9]{64}\z/', $expected) || $totalBytes > 512 * 1024 * 1024) {
                throw new RuntimeException('The update contains an unsigned or oversized file.');
            }

            $output = $destination.'/'.$name;
            $parent = dirname($output);
            if (!is_dir($parent) && !mkdir($parent, 0700, true)) {
                throw new RuntimeException('Could not prepare update extraction.');
            }
            $input = $zip->getStream($name);
            if (!is_resource($input)) {
                throw new RuntimeException('Could not read an update file.');
            }
            try {
                $written = file_put_contents($output, $input, LOCK_EX);
            } finally {
                fclose($input);
            }
            if ($written !== $entry['size'] || !hash_equals($expected, hash_file('sha256', $output) ?: '')) {
                throw new RuntimeException('An update file failed integrity verification.');
            }
            $extracted[$name] = true;
        }
        if (count($extracted) !== count($files)) {
            throw new RuntimeException('One or more signed update files are missing.');
        }
    } finally {
        $zip->close();
    }
}
