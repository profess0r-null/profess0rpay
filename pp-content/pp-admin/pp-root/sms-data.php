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
$smsDevices = json_decode(getData($db_prefix.'device', ' WHERE status = :status ORDER BY id DESC', '* FROM', [':status'=>'used']), true)['response'] ?? [];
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
