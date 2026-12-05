<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppPaymentPushApi(PDO $db, string $prefix, array $context, string $action, array $input): array
{
    $device = (int) $context['device']['id'];
    $brand = (string) $context['brand']['brand_id'];
    $registrations = "`{$prefix}payment_push_devices`";
    $ok = ['status' => 'true'];

    if ($action === 'payment-push-settings') {
        $sql = $db->prepare("SELECT show_amount FROM $registrations WHERE device_row = ?");
        $sql->execute([$device]);
        $flag = $sql->fetchColumn();
        return $ok + ['enabled' => $flag !== false, 'show_amount' => $flag !== false && (bool) $flag];
    }

    if ($action === 'payment-push-disable') {
        $sql = $db->prepare("DELETE FROM $registrations WHERE device_row = ?");
        $sql->execute([$device]);
        return $ok;
    }

    if ($action === 'payment-push-enable') {
        $token = $input['registration'] ?? null;
        if (!is_string($token) || !preg_match('/\A[A-Za-z0-9:_.-]{20,4096}\z/', $token)) {
            return ['status' => 'false', 'message' => 'This phone did not provide a valid notification registration.'];
        }
        $showAmount = (int) (($input['show_amount'] ?? '') === '1');
        $tokenHash = hash('sha256', $token);
        $db->beginTransaction();
        try {

            $move = $db->prepare("DELETE FROM $registrations WHERE token_hash = ? AND device_row <> ?");
            $move->execute([$tokenHash, $device]);
            $save = $db->prepare("INSERT INTO $registrations (device_row, token, token_hash, show_amount, registered_at)
                VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
                ON DUPLICATE KEY UPDATE token = VALUES(token), token_hash = VALUES(token_hash), show_amount = VALUES(show_amount)");
            $save->execute([$device, $token, $tokenHash, $showAmount]);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
        return $ok;
    }

    $event = $input['event_id'] ?? null;
    if (!is_string($event) || !preg_match('/\A[1-9][0-9]{0,18}\z/', $event)) {
        return ['status' => 'false', 'message' => 'This payment alert is unavailable.'];
    }

    $read = $db->prepare("SELECT p.ref, p.status, p.local_net_amount, p.local_currency, p.sender, p.trx_id,
            p.created_date, g.display, g.name, push.show_amount
        FROM `{$prefix}payment_push_events` e
        JOIN `{$prefix}payment_push_deliveries` delivery ON delivery.event_id = e.id AND delivery.device_row = ?
        JOIN `{$prefix}transaction` p ON p.id = e.payment_id AND p.brand_id = e.brand_id
        LEFT JOIN `{$prefix}gateways` g ON g.gateway_id = p.gateway_id AND g.brand_id = p.brand_id
        LEFT JOIN $registrations push ON push.device_row = delivery.device_row
        WHERE e.id = ? AND e.brand_id = ? AND delivery.state IN ('sending','sent')
        LIMIT 1");
    $read->execute([$device, $event, $brand]);
    $payment = $read->fetch(PDO::FETCH_ASSOC);
    if (!$payment) return ['status' => 'false', 'message' => 'This payment is unavailable.'];

    $amount = number_format((float) $payment['local_net_amount'], 2) . ' ' . $payment['local_currency'];
    if ($action === 'payment-push-summary') {
        return (bool) $payment['show_amount'] ? $ok + ['amount' => trim($amount)] : $ok;
    }

    return ppCompanionPaymentDetail($db, $prefix, $context, (string) $payment['ref']);
}
