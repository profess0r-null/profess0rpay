<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

define('Profess0rPay_INIT', true);
date_default_timezone_set('UTC');
require dirname(__DIR__, 2) . '/pp-config.php';
require __DIR__ . '/pp-functions.php';
require_once __DIR__ . '/pp-security.php';
require __DIR__ . '/pp-companion-payments.php';
require __DIR__ . '/pp-payment-push-outbox.php';
require __DIR__ . '/pp-payment-firebase.php';

try {
    $mode = $argv[1] ?? '--once';
    if (!in_array($mode, ['--once', '--watch', '--migrate', '--check'], true)) {
        throw new InvalidArgumentException('Use --once, --watch, --migrate, or --check.');
    }
    $db = connectDatabase();
    if ($mode === '--migrate') {
        ppInstallPaymentPushOutbox($db, $db_prefix);
        fwrite(STDOUT, "Payment push outbox initialized.\n");
        exit;
    }
    $sender = new PaymentFirebaseSender(getenv('GOOGLE_APPLICATION_CREDENTIALS') ?: '', getenv('PP_FIREBASE_PROJECT') ?: '');
    $sender->verifyCredentials();
    if ($mode === '--check') {
        fwrite(STDOUT, 'Firebase confirmed server authentication.' . PHP_EOL);
        exit;
    }
    do {
        ppDispatchPaymentPush($db, $db_prefix, [$sender, 'send']);
        if ($mode === '--watch') sleep(3);
    } while ($mode === '--watch');
} catch (Throwable $error) {
    fwrite(STDERR, 'Payment push worker failed (' . get_class($error) . ', ' . $error->getCode()
        . '). Verify Firebase credentials and the outbox migration.' . PHP_EOL);
    exit(1);
}
