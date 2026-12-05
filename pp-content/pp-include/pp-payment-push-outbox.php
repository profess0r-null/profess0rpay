<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppInstallPaymentPushOutbox(PDO $db, string $prefix): void
{
    if (!preg_match('/\A[a-zA-Z0-9_]{1,32}\z/', $prefix)) {
        throw new InvalidArgumentException('Invalid payment table prefix.');
    }

    $events = "`{$prefix}payment_push_events`";
    $db->exec("CREATE TABLE IF NOT EXISTS $events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        payment_id INT NOT NULL,
        brand_id VARCHAR(15) NOT NULL,
        payment_ref VARCHAR(30) NOT NULL,
        payment_status ENUM('pending','completed') NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY payment_event (payment_id, payment_status),
        KEY brand_events (brand_id, id),
        KEY event_time (created_at)
    ) ENGINE=InnoDB");

    $db->exec("CREATE TABLE IF NOT EXISTS `{$prefix}payment_push_devices` (
        device_row INT NOT NULL PRIMARY KEY,
        token VARBINARY(4096) NOT NULL,
        token_hash CHAR(64) CHARACTER SET ascii NOT NULL,
        show_amount BOOLEAN NOT NULL DEFAULT FALSE,
        registered_at DATETIME NOT NULL,
        UNIQUE KEY registered_token (token_hash)
    ) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS `{$prefix}payment_push_deliveries` (
        event_id BIGINT UNSIGNED NOT NULL,
        device_row INT NOT NULL,
        state ENUM('ready','sending','sent','skipped','failed') NOT NULL DEFAULT 'ready',
        attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        next_attempt DATETIME NOT NULL,
        lease_id CHAR(32) CHARACTER SET ascii NULL,
        lease_until DATETIME NULL,
        PRIMARY KEY (event_id, device_row),
        KEY ready_delivery (state, next_attempt),
        KEY expired_lease (state, lease_until)
    ) ENGINE=InnoDB");

    $transactions = "`{$prefix}transaction`";
    $insert = "INSERT IGNORE INTO $events (payment_id, brand_id, payment_ref, payment_status, created_at)
        VALUES (NEW.id, NEW.brand_id, NEW.ref, NEW.status, UTC_TIMESTAMP())";
    foreach (['INSERT' => '', 'UPDATE' => ' AND NOT (NEW.status <=> OLD.status)'] as $operation => $changed) {
        $trigger = '`' . $prefix . 'payment_push_' . strtolower($operation) . '`';
        $db->exec("CREATE TRIGGER IF NOT EXISTS $trigger AFTER $operation ON $transactions
            FOR EACH ROW BEGIN
                IF NEW.status IN ('pending','completed')$changed THEN
                    $insert;
                END IF;
            END");
    }
}
