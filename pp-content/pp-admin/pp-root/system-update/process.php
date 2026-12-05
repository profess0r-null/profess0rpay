<?php
if (!defined('Profess0rPay_INIT') || !$global_user_login) {
    http_response_code(403);
    exit;
}
header('Content-Type: application/json');
$submitted = $_POST['csrf_token'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($submitted) || !hash_equals($_SESSION['csrf_token'] ?? '', $submitted) || $submitted === '') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid update request.']);
    exit;
}
require_once __DIR__.'/../../../pp-include/class-updater.php';
$permission = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true) ?: [];
echo json_encode(ppRunSystemUpdate($global_user_response['response'][0] ?? [], $permission));
exit;
