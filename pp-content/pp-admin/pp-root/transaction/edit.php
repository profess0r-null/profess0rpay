<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$txPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$txRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($txPerm, 'transaction', $txRole) || !hasPermission($txPerm, 'transaction', 'edit', $txRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$ref = getParam($params, 't_id');
if ($ref === null) {
    http_response_code(403);
    exit('Invalid transaction id');
}

$ref = escape_string($ref);
$brandId = $global_response_brand['response'][0]['brand_id'];
$txRes = json_decode(getData($db_prefix . 'transaction', 'WHERE ref = "' . $ref . '" AND brand_id = "' . $brandId . '" AND status NOT IN ("initiated")'), true);
if (empty($txRes['status']) || empty($txRes['response'][0])) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$tx = $txRes['response'][0];
$gwRes = json_decode(getData($db_prefix . 'gateways', ' WHERE brand_id ="' . $brandId . '" AND gateway_id = "' . $tx['gateway_id'] . '"'), true);
$gateway_name = $gwRes['response'][0]['name'] ?? 'Unknown';
$customer_info = json_decode($tx['customer_info'] ?? '', true) ?: [];
$metadata = json_decode($tx['metadata'] ?? '', true) ?: [];
$source_info = json_decode($tx['source_info'] ?? '', true) ?: [];

$tz = ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'];
$formattedDate = convertUTCtoUserTZ($tx['created_date'], $tz, 'M d, Y h:i A');
$status = strtolower($tx['status'] ?? '');
$statusClass = 'other';
if ($status === 'completed') $statusClass = 'completed';
elseif ($status === 'pending' || $status === 'refunded') $statusClass = 'pending';
elseif ($status === 'canceled') $statusClass = 'canceled';

$allowEdit    = hasPermission($txPerm, 'transaction', 'edit', $txRole);
$allowApprove = hasPermission($txPerm, 'transaction', 'approve', $txRole);
$allowCancel  = hasPermission($txPerm, 'transaction', 'cancel', $txRole);
$allowRefund  = hasPermission($txPerm, 'transaction', 'refund', $txRole);
$allowIpn     = hasPermission($txPerm, 'transaction', 'send_ipn', $txRole);
$allowDelete  = hasPermission($txPerm, 'transaction', 'delete', $txRole);

$netAmount = ($tx['amount'] ?? 0) + ($tx['processing_fee'] ?? 0) - ($tx['discount_amount'] ?? 0);
$returnUrl = ($tx['return_url'] == '--' || $tx['return_url'] == '') ? '' : $tx['return_url'];
$webhookUrl = ($tx['webhook_url'] == '--' || $tx['webhook_url'] == '') ? '' : $tx['webhook_url'];
?>
<style>
.txe-head{padding:0 12px}
.txe-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.txe-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.txe-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.txe-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.txe-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

.txe-btn-primary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer}
.txe-btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8}
.txe-btn-ipn{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #bbf7d0;background:#ecfdf5;color:#047857;font-size:13.5px;font-weight:600;cursor:pointer}
.txe-btn-ipn:hover{background:#d1fae5;border-color:#6ee7b7}
.txe-btn-del{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #fecdd3;background:#fff1f2;color:#dc2626;font-size:13.5px;font-weight:600;cursor:pointer}
.txe-btn-del:hover{background:#ffe4e6;border-color:#fda4af}
.txe-btn-sec{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer}
.txe-btn-sec:hover{background:#f4f4f5}
.txe-btn-danger-solid{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 16px;border-radius:8px;border:1px solid #dc2626;background:#dc2626;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer}
.txe-btn-primary svg,.txe-btn-ipn svg,.txe-btn-del svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

#txe-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#txe-workspace>.container-xl{max-width:none;padding-inline:0}

#txe-workspace .txe-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;background:#fff;border:1px solid #e4e4e7;border-radius:12px;padding:18px 22px;margin-bottom:20px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
#txe-workspace .txe-sum-item{min-width:0}
#txe-workspace .txe-sum-label{font-size:12.5px;font-weight:500;color:#71717a;margin-bottom:4px}
#txe-workspace .txe-sum-val{font-size:15px;font-weight:600;color:#09090b;font-variant-numeric:tabular-nums;word-break:break-word;display:flex;align-items:center;gap:6px}
#txe-workspace .txe-copy-mini{border:0;background:transparent;color:#71717a;padding:2px;cursor:pointer;display:inline-flex;border-radius:5px}
#txe-workspace .txe-copy-mini:hover{color:#2563eb;background:#eff6ff}
#txe-workspace .txe-status{display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:9999px;font-size:12.5px;font-weight:600;border:1px solid transparent}
#txe-workspace .txe-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#txe-workspace .txe-status.completed{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#txe-workspace .txe-status.pending{background:#fffbeb;border-color:#fde68a;color:#b45309}
#txe-workspace .txe-status.canceled{background:#fff1f2;border-color:#fecdd3;color:#be123c}
#txe-workspace .txe-status.other{background:#f4f4f5;border-color:#e4e4e7;color:#52525b}

#txe-workspace .txe-tabs-wrap{display:flex;justify-content:center;margin-bottom:18px}
#txe-workspace .txe-tabs{display:inline-flex;align-items:center;gap:4px;padding:5px;background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);flex-wrap:wrap}
#txe-workspace .txe-tab{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 14px;border:0;border-radius:8px;background:transparent;color:#52525b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,color .15s}
#txe-workspace .txe-tab:hover{color:#09090b;background:#f4f4f5}
#txe-workspace .txe-tab.active{background:#eff6ff;color:#2563eb}
#txe-workspace .txe-tab svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}

#txe-workspace .txe-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:hidden}
#txe-workspace .txe-card-head{display:flex;align-items:center;gap:12px;padding:15px 22px;border-bottom:1px solid #f1f5f9}
#txe-workspace .txe-head-icon{width:34px;height:34px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none}
#txe-workspace .txe-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#txe-workspace .txe-card-title{font-size:15px;font-weight:600;color:#09090b;margin:0}
#txe-workspace .txe-card-body{padding:20px 22px}
#txe-workspace .txe-kv-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px 22px}
#txe-workspace .txe-kv-label{font-size:12.5px;font-weight:500;color:#71717a;margin-bottom:4px}
#txe-workspace .txe-kv-val{font-size:14.5px;font-weight:600;color:#09090b;font-variant-numeric:tabular-nums;word-break:break-word}
#txe-workspace .txe-kv-val a{color:#2563eb;text-decoration:none}
#txe-workspace .txe-kv-val a:hover{text-decoration:underline}
#txe-workspace .txe-pane{display:none}
#txe-workspace .txe-pane.active{display:block}

.txe-dialog{border:1px solid #e4e4e7;border-radius:14px;padding:0;width:min(440px,calc(100vw - 28px));background:#fff;color:#09090b;box-shadow:0 20px 50px rgba(0,0,0,.18)}
.txe-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
.txe-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.txe-dialog-title{font-size:16px;font-weight:700;margin:0}
.txe-dialog-close{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.txe-dialog-body{padding:18px 20px;font-size:14px;color:#52525b;line-height:1.55}
.txe-dialog-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#fafafa;border-radius:0 0 14px 14px}
.txe-dialog .form-select{height:40px;border:1px solid #e4e4e7;border-radius:8px;font-size:14px;box-shadow:none}
.txe-dialog .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}

[data-bs-theme="dark"] .txe-title,[data-bs-theme="dark"] #txe-workspace .txe-sum-val,[data-bs-theme="dark"] #txe-workspace .txe-card-title,[data-bs-theme="dark"] #txe-workspace .txe-kv-val{color:#f4f4f5}
[data-bs-theme="dark"] #txe-workspace .txe-summary,[data-bs-theme="dark"] #txe-workspace .txe-tabs,[data-bs-theme="dark"] #txe-workspace .txe-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #txe-workspace .txe-card-head{border-color:#27272a}
[data-bs-theme="dark"] #txe-workspace .txe-tab.active{background:rgba(37,99,235,.18);color:#60a5fa}
[data-bs-theme="dark"] #txe-workspace .txe-head-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] .txe-btn-ipn{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] .txe-btn-del{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
[data-bs-theme="dark"] .txe-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .txe-dialog-head,[data-bs-theme="dark"] .txe-dialog-foot{border-color:#27272a}
[data-bs-theme="dark"] .txe-dialog-foot{background:#111114}
[data-bs-theme="dark"] .txe-dialog-body{color:#a1a1aa}
[data-bs-theme="dark"] .txe-dialog .form-select{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .txe-btn-sec{background:#18181b;border-color:#27272a;color:#f4f4f5}
@media (max-width: 900px){
    #txe-workspace .txe-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
    #txe-workspace .txe-kv-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 576px){
    #txe-workspace .txe-summary,#txe-workspace .txe-kv-grid{grid-template-columns:1fr}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl txe-head" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="txe-crumb">
                    <a href="javascript:void(0)" onclick="load_content('Transaction','<?php echo $site_url.$path_admin ?>/transaction','nav-item-transaction')">Transactions</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span><?= htmlspecialchars($tx['ref'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h2 class="txe-title">Transaction Details</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($allowEdit): ?>
                    <button type="button" class="txe-btn-primary" id="txe-open-status">
                        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Update Status
                    </button>
                    <?php endif; ?>
                    <?php if ($allowIpn): ?>
                    <button type="button" class="txe-btn-ipn" id="txe-open-ipn">
                        <svg viewBox="0 0 24 24"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7z"/></svg>
                        Send IPN
                    </button>
                    <?php endif; ?>
                    <?php if ($allowDelete): ?>
                    <button type="button" class="txe-btn-del" id="txe-open-delete">
                        <svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                        Delete
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="txe-workspace">
    <div class="container-xl">

        <div class="txe-summary">
            <div class="txe-sum-item">
                <div class="txe-sum-label">Payment ID</div>
                <div class="txe-sum-val">
                    <span><?= htmlspecialchars($tx['ref'], ENT_QUOTES, 'UTF-8') ?></span>
                    <button type="button" class="txe-copy-mini" title="Copy Payment ID" onclick="copyContent('<?= htmlspecialchars($tx['ref'], ENT_QUOTES, 'UTF-8') ?>','Copied!','Payment ID copied.')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                    </button>
                </div>
            </div>
            <div class="txe-sum-item">
                <div class="txe-sum-label">Date &amp; Time</div>
                <div class="txe-sum-val"><?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="txe-sum-item">
                <div class="txe-sum-label">Net Amount</div>
                <div class="txe-sum-val"><?= htmlspecialchars(($tx['currency'] ?? '') . ' ' . money_round($netAmount, 2), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="txe-sum-item">
                <div class="txe-sum-label">Status</div>
                <div class="txe-sum-val"><span class="txe-status <?= $statusClass ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></span></div>
            </div>
        </div>

        <div class="txe-tabs-wrap">
            <div class="txe-tabs" role="tablist">
                <button type="button" class="txe-tab active" data-tab="details" role="tab">
                    <svg viewBox="0 0 24 24"><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16l-3-2-2 2-2-2-2 2-2-2-3 2"/><path d="M9 7h6M9 11h6M13 15h2"/></svg>
                    Transaction Details
                </button>
                <button type="button" class="txe-tab" data-tab="customer" role="tab">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg>
                    Customer
                </button>
                <?php if (!empty($source_info)): ?>
                <button type="button" class="txe-tab" data-tab="more" role="tab">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    More Info
                </button>
                <?php endif; ?>
                <?php if (!empty($metadata)): ?>
                <button type="button" class="txe-tab" data-tab="metadata" role="tab">
                    <svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
                    Metadata
                </button>
                <?php endif; ?>
                <button type="button" class="txe-tab" data-tab="endpoint" role="tab">
                    <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    Endpoints
                </button>
            </div>
        </div>

        <div class="txe-pane active" data-pane="details">
            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
                    <h3 class="txe-card-title">Gateway Information</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid">
                        <div>
                            <div class="txe-kv-label">Gateway</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($gateway_name, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Local Currency</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($tx['local_currency'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Sender</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($tx['sender'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Transaction ID</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($tx['trx_id'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                    <?php
                        $slipUrl = trim((string)($tx['trx_slip'] ?? ''));
                        if ($slipUrl !== '' && $slipUrl !== '--'):
                            $slipExt = strtolower(pathinfo((string)parse_url($slipUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
                            $isSlipImg = in_array($slipExt, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);
                    ?>
                    <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--pp-dark-line,#e4e4e7);">
                        <div class="txe-kv-label" style="margin-bottom:8px;">Uploaded Payment Slip / Screenshot</div>
                        <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap;">
                            <?php if ($isSlipImg): ?>
                            <a href="<?= htmlspecialchars($slipUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" style="display:inline-block;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:10px;overflow:hidden;background:var(--pp-dark-soft,#f8fafc);max-width:260px;">
                                <img src="<?= htmlspecialchars($slipUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Payment Slip" style="display:block;max-width:100%;max-height:220px;object-fit:contain;">
                            </a>
                            <?php endif; ?>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                <a href="<?= htmlspecialchars($slipUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary" style="display:inline-flex;align-items:center;gap:6px;background:#2563eb;border-color:#2563eb;">
                                    View Full Slip &rarr;
                                </a>
                                <a href="<?= htmlspecialchars($slipUrl, ENT_QUOTES, 'UTF-8') ?>" download class="btn btn-sm btn-light" style="display:inline-flex;align-items:center;gap:6px;">
                                    Download File
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
                    <h3 class="txe-card-title">Amount Breakdown</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid">
                        <div>
                            <div class="txe-kv-label">Currency</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($tx['currency'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Amount</div>
                            <div class="txe-kv-val"><?= htmlspecialchars(($tx['currency'] ?? '') . ' ' . money_round($tx['amount'], 2), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Processing Fee</div>
                            <div class="txe-kv-val"><?= htmlspecialchars(($tx['currency'] ?? '') . ' ' . money_round($tx['processing_fee'], 2), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Discount Amount</div>
                            <div class="txe-kv-val"><?= htmlspecialchars(($tx['currency'] ?? '') . ' ' . money_round($tx['discount_amount'], 2), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Net Amount</div>
                            <div class="txe-kv-val"><?= htmlspecialchars(($tx['currency'] ?? '') . ' ' . money_round($netAmount, 2), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Net Local Amount</div>
                            <div class="txe-kv-val"><?= htmlspecialchars(($tx['local_currency'] ?? '') . ' ' . money_round($tx['local_net_amount'], 2), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="txe-pane" data-pane="customer">
            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/></svg></span>
                    <h3 class="txe-card-title">Customer Information</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid">
                        <div>
                            <div class="txe-kv-label">Full Name</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($customer_info['name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Email Address</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($customer_info['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Mobile Number</div>
                            <div class="txe-kv-val"><?= htmlspecialchars($customer_info['mobile'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($source_info)): ?>
        <div class="txe-pane" data-pane="more">
            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></span>
                    <h3 class="txe-card-title">Additional Submitted Information</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid">
                        <?php foreach ($source_info as $item):
                            $title = $item['label'] ?? '';
                            $desc = $item['value'] ?? '';
                        ?>
                        <div>
                            <div class="txe-kv-label"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="txe-kv-val">
                                <?php if (filter_var($desc, FILTER_VALIDATE_URL)): ?>
                                    <a href="<?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">View Attachment &rarr;</a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string)$desc, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($metadata)): ?>
        <div class="txe-pane" data-pane="metadata">
            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg></span>
                    <h3 class="txe-card-title">Metadata</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid">
                        <?php foreach ($metadata as $k => $v): ?>
                        <div>
                            <div class="txe-kv-label"><?= htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="txe-kv-val"><?= htmlspecialchars(is_scalar($v) ? (string)$v : json_encode($v), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="txe-pane" data-pane="endpoint">
            <div class="txe-card">
                <div class="txe-card-head">
                    <span class="txe-head-icon"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></span>
                    <h3 class="txe-card-title">Callback &amp; Webhook Endpoints</h3>
                </div>
                <div class="txe-card-body">
                    <div class="txe-kv-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));">
                        <div>
                            <div class="txe-kv-label">Return URL</div>
                            <div class="txe-kv-val"><?= $returnUrl ? htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') : '<span style="color:#71717a;font-weight:400;">Not set</span>' ?></div>
                        </div>
                        <div>
                            <div class="txe-kv-label">Webhook URL</div>
                            <div class="txe-kv-val"><?= $webhookUrl ? htmlspecialchars($webhookUrl, ENT_QUOTES, 'UTF-8') : '<span style="color:#71717a;font-weight:400;">Not set</span>' ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<dialog id="txe-status-dialog" class="txe-dialog" aria-labelledby="txe-status-title">
    <div class="txe-dialog-head">
        <h3 class="txe-dialog-title" id="txe-status-title">Update Transaction Status</h3>
        <button type="button" class="txe-dialog-close" data-close-dialog="txe-status-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="txe-dialog-body">
        <label for="txe-status-select" style="display:block;font-size:13.5px;font-weight:600;margin-bottom:6px;">Select Action <span style="color:#dc2626;">*</span></label>
        <select class="form-select" id="txe-status-select">
            <option value="">Choose an action...</option>
            <?php if ($allowApprove): ?><option value="approved">Approve Transaction</option><?php endif; ?>
            <?php if ($allowCancel): ?><option value="canceled">Cancel Transaction</option><?php endif; ?>
            <?php if ($allowRefund): ?><option value="refunded">Refund Transaction</option><?php endif; ?>
        </select>
    </div>
    <div class="txe-dialog-foot">
        <button type="button" class="txe-btn-sec" data-close-dialog="txe-status-dialog">Cancel</button>
        <button type="button" class="txe-btn-primary" id="txe-status-confirm">Confirm</button>
    </div>
</dialog>

<dialog id="txe-ipn-dialog" class="txe-dialog" aria-labelledby="txe-ipn-title">
    <div class="txe-dialog-head">
        <h3 class="txe-dialog-title" id="txe-ipn-title">Send Transaction IPN</h3>
        <button type="button" class="txe-dialog-close" data-close-dialog="txe-ipn-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="txe-dialog-body">Re-send the webhook / IPN notification for transaction <strong><?= htmlspecialchars($tx['ref'], ENT_QUOTES, 'UTF-8') ?></strong> to the configured webhook URL?</div>
    <div class="txe-dialog-foot">
        <button type="button" class="txe-btn-sec" data-close-dialog="txe-ipn-dialog">Cancel</button>
        <button type="button" class="txe-btn-primary" id="txe-ipn-confirm">Send IPN</button>
    </div>
</dialog>

<dialog id="txe-delete-dialog" class="txe-dialog" aria-labelledby="txe-delete-title">
    <div class="txe-dialog-head">
        <h3 class="txe-dialog-title" id="txe-delete-title">Delete Transaction</h3>
        <button type="button" class="txe-dialog-close" data-close-dialog="txe-delete-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="txe-dialog-body">Are you sure you want to permanently delete transaction <strong><?= htmlspecialchars($tx['ref'], ENT_QUOTES, 'UTF-8') ?></strong>? This action cannot be undone.</div>
    <div class="txe-dialog-foot">
        <button type="button" class="txe-btn-sec" data-close-dialog="txe-delete-dialog">Cancel</button>
        <button type="button" class="txe-btn-danger-solid" id="txe-delete-confirm">Delete</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var SELF_URL = <?= json_encode($site_url . $path_admin . '/transaction/edit?t_id=' . $ref, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var LIST_URL = <?= json_encode($site_url . $path_admin . '/transaction', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var TX_REF   = <?= json_encode($ref, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.txePage');

    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]') || document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }
    function syncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = token; });
    }
    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Success' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    // Tabs
    $(document).on('click.txePage', '#txe-workspace .txe-tab', function () {
        var t = this.getAttribute('data-tab');
        $('#txe-workspace .txe-tab').removeClass('active');
        $(this).addClass('active');
        $('#txe-workspace .txe-pane').removeClass('active');
        $('#txe-workspace .txe-pane[data-pane="' + t + '"]').addClass('active');
    });

    // Close dialogs
    $(document).on('click.txePage', '[data-close-dialog]', function () {
        var dlg = document.getElementById(this.getAttribute('data-close-dialog'));
        if (dlg && dlg.open) dlg.close();
    });

    // Open dialogs
    $(document).on('click.txePage', '#txe-open-status', function () {
        document.getElementById('txe-status-select').selectedIndex = 0;
        var dlg = document.getElementById('txe-status-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('click.txePage', '#txe-open-ipn', function () {
        var dlg = document.getElementById('txe-ipn-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('click.txePage', '#txe-open-delete', function () {
        var dlg = document.getElementById('txe-delete-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });

    // Confirm Status Update
    $(document).on('click.txePage', '#txe-status-confirm', function () {
        var actionID = document.getElementById('txe-status-select').value;
        if (!actionID) { toast('error', 'Action Required', 'Please select an action to proceed.'); return; }
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Updating...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'transaction-bulk-action', csrf_token: getCsrf(), actionID: actionID, selected_ids: JSON.stringify([TX_REF]) },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('txe-status-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    if (typeof load_content === 'function') load_content('Edit Transaction', SELF_URL, 'nav-item-transaction');
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    // Confirm IPN
    $(document).on('click.txePage', '#txe-ipn-confirm', function () {
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sending...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'transaction-ipn', csrf_token: getCsrf(), ItemID: TX_REF },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('txe-ipn-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') toast('success', res.title, res.message);
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    // Confirm Delete
    $(document).on('click.txePage', '#txe-delete-confirm', function () {
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Deleting...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'transaction-delete', csrf_token: getCsrf(), ItemID: TX_REF },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('txe-delete-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    if (typeof load_content === 'function') load_content('Transaction', LIST_URL, 'nav-item-transaction');
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });
})(jQuery);
</script>
