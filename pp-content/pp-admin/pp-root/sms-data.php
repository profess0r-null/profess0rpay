<?php

if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; }
$smsPermissions = json_decode($global_response_permission['response'][0]['permission'], true);
$smsRole = $global_user_response['response'][0]['role'];
if (!canAccessPage($smsPermissions, 'sms_data', $smsRole)) {
    http_response_code(403); exit('You do not have access to SMS data.');
}
$smsAccess = [];
foreach (['create', 'edit', 'delete'] as $operation) {
    $smsAccess[$operation] = hasPermission($smsPermissions, 'sms_data', $operation, $smsRole);
}
$smsProviders = senderWhitelist();
// Device dropdowns (filter + editor) only offer devices owned by the active
// brand, via device.brand_id or the companion pairing link for legacy rows.
$smsDevices = [];
$smsActiveBrandId = trim((string)($global_response_brand['response'][0]['brand_id'] ?? ''));
if ($smsActiveBrandId !== '' && $smsActiveBrandId !== '--') {
    try {
        $smsDevicePdo = connectDatabase();
        $smsHasDeviceBrand = (bool) $smsDevicePdo->query("SHOW COLUMNS FROM `{$db_prefix}device` LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
        $smsLinkCheck = $smsDevicePdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
        $smsLinkCheck->execute([$db_prefix . 'companion_review_devices']);
        $smsHasLinkTable = (bool) $smsLinkCheck->fetchColumn();
        $smsOwnership = [];
        $smsDeviceParams = [':status' => 'used'];
        if ($smsHasDeviceBrand) {
            $smsOwnership[] = 'd.brand_id = :device_brand_id';
            $smsDeviceParams[':device_brand_id'] = $smsActiveBrandId;
        }
        if ($smsHasLinkTable) {
            $smsOwnership[] = "EXISTS (SELECT 1 FROM `{$db_prefix}companion_review_devices` link WHERE link.device_row = d.id AND link.brand_id = :link_brand_id)";
            $smsDeviceParams[':link_brand_id'] = $smsActiveBrandId;
        }
        if ($smsOwnership) {
            $smsDeviceStmt = $smsDevicePdo->prepare(
                "SELECT d.device_id, d.name FROM `{$db_prefix}device` d
                 WHERE d.status = :status AND (" . implode(' OR ', $smsOwnership) . ") ORDER BY d.id DESC"
            );
            $smsDeviceStmt->execute($smsDeviceParams);
            $smsDevices = $smsDeviceStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $smsDeviceError) {
        error_log('SMS Data device list: ' . $smsDeviceError->getMessage());
        $smsDevices = [];
    }
}
$smsEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$smsLabels = ['all'=>'All', 'approved'=>'Approved', 'awaiting-review'=>'Awaiting review', 'used'=>'Used', 'error'=>'Error', 'deleted'=>'Recycle Bin'];
$smsConfig = ['url'=>$site_url.$path_admin.'/dashboard', 'access'=>$smsAccess,
    'providers'=>$smsProviders, 'timezone'=>$global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka'];
?>
<style><?php readfile(__DIR__.'/sms-data/style.css'); ?></style>
<?php require __DIR__.'/sms-data/view.php'; ?>
<script data-cfasync="false">
(() => {
    const config = <?= json_encode($smsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    <?php readfile(__DIR__.'/sms-data/controller.js'); ?>
})();
</script>
