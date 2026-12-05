<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$plePerm = json_decode($global_response_permission['response'][0]['permission'], true);
$pleRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($plePerm, 'payment_link', $pleRole) || !hasPermission($plePerm, 'payment_link', 'edit', $pleRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$ref = getParam($params, 'p_id');
if ($ref === null) {
    http_response_code(403);
    exit('Invalid payment link id');
}

$ref = escape_string($ref);
$brandId = $global_response_brand['response'][0]['brand_id'];
$response_paymentLink = json_decode(getData($db_prefix . 'payment_link', 'WHERE ref = "' . $ref . '" AND brand_id = "' . $brandId . '"'), true);
if (empty($response_paymentLink['status']) || empty($response_paymentLink['response'][0])) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$plRow = $response_paymentLink['response'][0];
$productInfo = json_decode($plRow['product_info'], true) ?: [];
$is_temp_mode = (isset($params['type']) && $params['type'] == 'temp') || (!empty($productInfo['is_temporary']) && $productInfo['is_temporary'] == 1);
$allowDelete = hasPermission($plePerm, 'payment_link', 'delete', $pleRole);
$is_unlimited = ($plRow['quantity'] == -1);
$shareUrl = $site_url . $path_payment_link . '/' . $ref;

$currenciesRes = json_decode(getData($db_prefix . 'currency', 'WHERE brand_id ="' . $brandId . '" ORDER BY 1 DESC'), true);
$currencies = (!empty($currenciesRes['status']) && !empty($currenciesRes['response'])) ? $currenciesRes['response'] : [];

$gateways = [];
$saved_gateways = [];
if ($is_temp_mode) {
    $saved_gateways = isset($productInfo['allowed_gateways']) && is_array($productInfo['allowed_gateways']) ? $productInfo['allowed_gateways'] : [];
    $gwRes = json_decode(getData($db_prefix . 'gateways', 'WHERE brand_id ="' . $brandId . '" AND status="active" ORDER BY 1 DESC'), true);
    $gateways = (!empty($gwRes['status']) && !empty($gwRes['response'])) ? $gwRes['response'] : [];
}

$fieldsRes = json_decode(getData($db_prefix . 'payment_link_field', 'WHERE paymentLinkID ="' . $ref . '"'), true);
$existingFields = (!empty($fieldsRes['status']) && !empty($fieldsRes['response'])) ? $fieldsRes['response'] : [];
?>
<style>
.plf-head{padding:0 12px}
.plf-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.plf-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.plf-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.plf-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.plf-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}
.plf-btn-copy{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#ffffff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
.plf-btn-copy:hover{background:#f4f4f5;border-color:#d4d4d8;color:#09090b}
.plf-btn-del{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #dc2626;background:#dc2626;color:#ffffff;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(220,38,38,.22);transition:background .15s,border-color .15s}
.plf-btn-del:hover{background:#b91c1c;border-color:#b91c1c;color:#ffffff}
.plf-btn-copy svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.plf-btn-del svg{width:15px;height:15px;fill:currentColor;stroke:none}

#plf-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#plf-workspace>.container-xl{max-width:none;padding-inline:0}
#plf-workspace .plf-split{display:grid;grid-template-columns:minmax(0,1.85fr) minmax(280px,1fr);gap:20px;align-items:start}
@media (max-width: 991px){#plf-workspace .plf-split{grid-template-columns:1fr}}
#plf-workspace .plf-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#plf-workspace .plf-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0}
#plf-workspace .plf-head-left{display:flex;align-items:center;gap:12px}
#plf-workspace .plf-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#plf-workspace .plf-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#plf-workspace .plf-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0;line-height:1.3}
#plf-workspace .plf-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#plf-workspace .plf-card-body{padding:22px}

#plf-workspace .plf-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px;line-height:1.4}
#plf-workspace .plf-label .req{color:#dc2626;margin-left:1px;font-size:12px;vertical-align:super;line-height:0}
#plf-workspace .form-control,#plf-workspace .form-select,#plf-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line-strong,#d4d4d8);border-radius:10px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(15,23,42,.05);transition:border-color .15s,box-shadow .15s}
#plf-workspace textarea.form-control{height:auto;min-height:96px;padding:10px 13px;line-height:1.5}
#plf-workspace .form-control{padding:8px 13px}
#plf-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 12px;flex-wrap:wrap}
#plf-workspace .choices{margin-bottom:0;width:100%}
#plf-workspace .choices.is-focused .choices__inner,#plf-workspace .choices.is-open .choices__inner{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14),0 1px 2px rgba(15,23,42,.05)}
#plf-workspace .choices[data-type*=select-one]::after{content:"";border:0;width:16px;height:16px;right:12px;top:50%;margin-top:-8px;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2371717a' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 7.5L10 12.5L15 7.5'/%3E%3C/svg%3E") center/contain no-repeat;transition:transform .16s ease}
#plf-workspace .choices[data-type*=select-one].is-open::after{margin-top:-8px;transform:rotate(180deg)}
#plf-workspace .choices[data-type*=select-one] .choices__inner{padding-right:36px}
#plf-workspace .choices__list--single{padding:2px 24px 2px 0}
#plf-workspace .choices[data-type*=select-one] .choices__button{right:32px;top:50%;margin-top:-8px;width:16px;height:16px;border:0;opacity:.65;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2371717a' stroke-width='1.8' stroke-linecap='round'%3E%3Cpath d='M6 6l8 8M14 6l-8 8'/%3E%3C/svg%3E") center/14px no-repeat;transition:opacity .14s}
#plf-workspace .choices[data-type*=select-one] .choices__button:hover{opacity:1}
#plf-workspace .choices__list--dropdown,#plf-workspace .choices__list[aria-expanded]{z-index:50;border:1px solid var(--pp-dark-line-strong,#d4d4d8);border-radius:10px;margin-top:4px;box-shadow:0 10px 25px -5px rgba(15,23,42,.12),0 4px 10px -4px rgba(15,23,42,.06);overflow:hidden}
#plf-workspace .form-control:focus,#plf-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14),0 1px 2px rgba(15,23,42,.05)}
#plf-workspace .input-group{border-radius:10px;box-shadow:0 1px 2px rgba(15,23,42,.05)}
#plf-workspace .input-group .form-control{box-shadow:none;border-top-left-radius:0;border-bottom-left-radius:0}
#plf-workspace .input-group-text{background:#fafafa;border:1px solid var(--pp-dark-line-strong,#d4d4d8);border-right:0;border-radius:10px 0 0 10px;color:#52525b;font-size:13px;font-weight:600;padding:0 12px}

#plf-workspace .plf-dropzone{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:12px;min-height:140px;padding:20px 16px;border:1.5px dashed #d4d4d8;border-radius:10px;background:#fafafa;cursor:pointer;transition:border-color .15s,background .15s}
#plf-workspace .plf-dropzone:hover,#plf-workspace .plf-dropzone.is-drag{border-color:#2563eb;background:#eff6ff}
#plf-workspace .plf-dz-preview{width:88px;height:88px;border-radius:10px;border:1px solid #e4e4e7;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;flex:none;color:#71717a}
#plf-workspace .plf-dz-preview img{width:100%;height:100%;object-fit:cover}
#plf-workspace .plf-dz-text{font-size:13.5px;color:#3f3f46;line-height:1.45}
#plf-workspace .plf-dz-text strong{color:#2563eb}
#plf-workspace .plf-dz-hint{font-size:12.5px;color:#71717a;margin-top:8px}
#plf-workspace .plf-file-hidden{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}

#plf-workspace .plf-qty-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
#plf-workspace .plf-qty-toggle{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:500;color:#52525b;cursor:pointer;margin:0}
#plf-workspace .plf-qty-toggle input{accent-color:#2563eb;cursor:pointer}

#plf-workspace .plf-add-field-wrap{display:flex;justify-content:center;padding:8px 0 2px}
#plf-workspace .plf-btn-add-field{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-ink,#18181b);font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
#plf-workspace .plf-btn-add-field:hover{background:var(--pp-dark-soft,#f4f4f5);border-color:#d4d4d8;color:var(--pp-dark-ink,#09090b)}
#plf-workspace .plf-sub-item{border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:10px;background:var(--pp-dark-soft,#fafafa);padding:16px 18px;margin-bottom:14px}
#plf-workspace .plf-sub-item-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
#plf-workspace .plf-sub-item-title{font-size:13.5px;font-weight:600;color:var(--pp-dark-ink,#18181b);margin:0}
#plf-workspace .plf-remove-field{width:30px;height:30px;border-radius:7px;border:0;background:transparent;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
#plf-workspace .plf-remove-field:hover{background:#fee2e2}
#plf-workspace .plf-remove-field svg{width:16px;height:16px;fill:currentColor;stroke:none}

#plf-workspace .plf-save-bar{display:flex;align-items:center;justify-content:flex-start;gap:10px;margin-top:6px}
#plf-workspace .plf-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 18px;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(37,99,235,.25)}
#plf-workspace .plf-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#plf-workspace .plf-btn-save:disabled{opacity:.65;cursor:not-allowed}
#plf-workspace .plf-btn-back{display:inline-flex;align-items:center;justify-content:center;height:38px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-ink,#18181b);font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
#plf-workspace .plf-btn-back:hover{background:var(--pp-dark-soft,#f4f4f5);border-color:#d4d4d8}

.plf-dialog{border:1px solid #e4e4e7;border-radius:14px;padding:0;width:min(440px,calc(100vw - 28px));background:#fff;color:#09090b;box-shadow:0 20px 50px rgba(0,0,0,.18)}
.plf-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
.plf-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.plf-dialog-title{font-size:16px;font-weight:700;margin:0}
.plf-dialog-close{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.plf-dialog-body{padding:18px 20px;font-size:14px;color:#52525b;line-height:1.55}
.plf-dialog-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#fafafa;border-radius:0 0 14px 14px}
.plf-btn-sec{display:inline-flex;align-items:center;height:36px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer}
.plf-btn-danger{display:inline-flex;align-items:center;height:36px;padding:0 16px;border-radius:8px;border:1px solid #dc2626;background:#dc2626;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer}

[data-bs-theme="dark"] .plf-title,[data-bs-theme="dark"] #plf-workspace .plf-card-title{color:#f4f4f5}
[data-bs-theme="dark"] .plf-btn-copy{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .plf-btn-copy:hover{background:#27272a;border-color:#3f3f46}
[data-bs-theme="dark"] .plf-btn-del{background:#dc2626;border-color:#dc2626;color:#ffffff}
[data-bs-theme="dark"] .plf-btn-del:hover{background:#b91c1c;border-color:#b91c1c}
[data-bs-theme="dark"] #plf-workspace .plf-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #plf-workspace .plf-card-head{border-color:#27272a}
[data-bs-theme="dark"] #plf-workspace .plf-label{color:#e4e4e7}
[data-bs-theme="dark"] #plf-workspace .input-group-text{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #plf-workspace .plf-dropzone{background:#111114;border-color:#3f3f46}
[data-bs-theme="dark"] #plf-workspace .plf-dz-preview{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #plf-workspace .plf-dz-text{color:#d4d4d8}
[data-bs-theme="dark"] #plf-workspace .plf-btn-add-field,[data-bs-theme="dark"] #plf-workspace .plf-btn-back{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #plf-workspace .plf-btn-add-field:hover,[data-bs-theme="dark"] #plf-workspace .plf-btn-back:hover{background:#27272a;border-color:#3f3f46}
[data-bs-theme="dark"] #plf-workspace .plf-sub-item{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .plf-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .plf-dialog-head,[data-bs-theme="dark"] .plf-dialog-foot{border-color:#27272a}
[data-bs-theme="dark"] .plf-dialog-foot{background:#111114}
[data-bs-theme="dark"] .plf-dialog-body{color:#a1a1aa}
[data-bs-theme="dark"] .plf-btn-sec{background:#18181b;border-color:#27272a;color:#f4f4f5}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl plf-head" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="plf-crumb">
                    <a href="javascript:void(0)" onclick="load_content('Payment Link','<?php echo $site_url.$path_admin ?>/payment-link','nav-item-payment-link')">Payment Links</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span><?= $is_temp_mode ? 'Edit Temp Link' : 'Edit Payment Link' ?></span>
                </div>
                <h2 class="plf-title"><?= $is_temp_mode ? 'Edit Temporary Link' : 'Edit Payment Link' ?></h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="plf-btn-copy" onclick="copyContent('<?= htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') ?>', 'Copied!', 'Payment Link copied successfully.')">
                        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                        Copy
                    </button>
                    <?php if ($allowDelete): ?>
                    <button type="button" class="plf-btn-del" id="plf-open-delete">
                        <svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                        Delete
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="plf-workspace">
    <div class="container-xl">
        <form class="form-paymentLink-edit" enctype="multipart/form-data">
            <input type="hidden" name="action" value="paymentLink-edit">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="paymentLinkID" value="<?= htmlspecialchars($plRow['ref'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="deleted_items" id="deleted_items" value="">
            <?php if ($is_temp_mode): ?><input type="hidden" name="is_temporary" value="1"><?php endif; ?>

            <div class="plf-split">
                <div class="plf-card">
                    <div class="plf-card-head">
                        <div>
                            <h3 class="plf-card-title">Product Information</h3>
                            <p class="plf-card-sub">What the customer is paying for</p>
                        </div>
                    </div>
                    <div class="plf-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="plf-label" for="plf-title">Product name<span class="req">*</span></label>
                                <input type="text" class="form-control" id="plf-title" name="title" placeholder="Product Title" required value="<?= htmlspecialchars($productInfo['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="col-md-6">
                                <div class="plf-qty-head">
                                    <label class="plf-label m-0" for="quantityInput">Quantity</label>
                                    <label class="plf-qty-toggle">
                                        <input type="checkbox" id="limitQuantity" onchange="toggleQuantityInput(this)" <?= !$is_unlimited ? 'checked' : '' ?>>
                                        <span>Limit Quantity</span>
                                    </label>
                                </div>
                                <input type="number" class="form-control" name="quantity" id="quantityInput" placeholder="Unlimited" <?= $is_unlimited ? 'disabled' : 'required' ?> value="<?= !$is_unlimited ? htmlspecialchars((string)$plRow['quantity'], ENT_QUOTES, 'UTF-8') : '' ?>">
                            </div>

                            <div class="col-12">
                                <label class="plf-label" for="plf-desc">Product description</label>
                                <textarea name="description" id="plf-desc" class="form-control"><?= htmlspecialchars($productInfo['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="plf-label">Currency<span class="req">*</span></label>
                                <select class="js-select in-currency" name="currency" data-search="true" data-remove="true" data-placeholder="Select currency" required onchange="FNcurrency()">
                                    <?php foreach ($currencies as $row): ?>
                                        <option value="<?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?>" <?= ($plRow['currency'] == $row['code']) ? 'selected' : '' ?>><?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="plf-label">Amount<span class="req">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text currency-code"><?= htmlspecialchars($plRow['currency'] ?? 'BDT', ENT_QUOTES, 'UTF-8') ?></span>
                                    <input type="text" class="form-control invoice-amount" name="amount" value="<?= htmlspecialchars((string)money_round($plRow['amount']), ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="plf-label">Expire Date</label>
                                <input type="date" class="form-control" name="expiry_date" value="<?= ($plRow['expired_date'] === '--') ? '' : htmlspecialchars((string)$plRow['expired_date'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="plf-label">Status<span class="req">*</span></label>
                                <select class="js-select" name="status" data-search="true" data-remove="true" data-placeholder="Select a status" required>
                                    <option value="active" <?= ($plRow['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= ($plRow['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="plf-label" for="return_url">Redirect URL <span style="color:#71717a;font-weight:400;">(Optional)</span></label>
                                <input type="text" id="return_url" name="return_url" class="form-control" placeholder="https://yourwebsite.com/success" value="<?= htmlspecialchars($plRow['return_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <?php if ($is_temp_mode): ?>
                            <div class="col-12">
                                <label class="plf-label">Allowed Payment Gateways <span style="color:#71717a;font-weight:400;">(Optional)</span></label>
                                <select class="js-select" name="allowed_gateways[]" multiple data-search="true" data-remove="true" data-placeholder="Select gateways (leave empty for all)">
                                    <?php foreach ($gateways as $gw): ?>
                                        <option value="<?= htmlspecialchars($gw['gateway_id'], ENT_QUOTES, 'UTF-8') ?>" <?= in_array($gw['gateway_id'], $saved_gateways) ? 'selected' : '' ?>><?= htmlspecialchars($gw['display'] ?? $gw['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="plf-card">
                    <div class="plf-card-head">
                        <div>
                            <h3 class="plf-card-title">Product Image</h3>
                            <p class="plf-card-sub">Shown beside the product on the payment page</p>
                        </div>
                    </div>
                    <div class="plf-card-body">
                        <label class="plf-label">Image</label>
                        <label class="plf-dropzone" id="plf-dropzone" for="plf-image-input">
                            <div class="plf-dz-preview" id="plf-img-preview">
                                <?php if (!empty($productInfo['image'])): ?>
                                    <img src="<?= htmlspecialchars($productInfo['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Product Image">
                                <?php else: ?>
                                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                <?php endif; ?>
                            </div>
                            <div class="plf-dz-text">Drag &amp; Drop your files or <strong>Browse</strong></div>
                            <input type="file" id="plf-image-input" name="image" class="plf-file-hidden" accept="image/*">
                        </label>
                        <div class="plf-dz-hint" id="plf-img-name">Image should be in JPG, JPEG, PNG or WEBP format.</div>
                    </div>
                </div>
            </div>

            <div class="plf-card">
                <div class="plf-card-head">
                    <div>
                        <h3 class="plf-card-title">User input fields</h3>
                        <p class="plf-card-sub">Configure additional fields the customer fills in during payment</p>
                    </div>
                </div>
                <div class="plf-card-body">
                    <div class="item-list">
                        <?php foreach ($existingFields as $row):
                            $uniqueID = uniqid();
                            $cardId = 'item-card-' . $uniqueID;
                            $selectedValues = array_map('trim', explode(',', (string)($row['value'] ?? '')));
                            $showOpts = in_array($row['formType'], ['select', 'checkbox', 'radio'], true);
                        ?>
                        <div class="plf-sub-item" id="<?= $cardId ?>">
                            <input type="hidden" name="items[<?= $cardId ?>][fieldID]" value="<?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="plf-sub-item-head">
                                <h4 class="plf-sub-item-title">Input Field</h4>
                                <button type="button" class="plf-remove-field" onclick="delete_item('<?= $cardId ?>', '<?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?>')" title="Remove field">
                                    <svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <label class="plf-label">Form Type<span class="req">*</span></label>
                                    <select class="js-select plf-field-type" name="items[<?= $cardId ?>][formType]" data-search="true" data-remove="true" onchange="formTypeF('<?= $cardId ?>')" required>
                                        <option value="text" <?= ($row['formType'] === 'text') ? 'selected' : '' ?>>Text</option>
                                        <option value="textarea" <?= ($row['formType'] === 'textarea') ? 'selected' : '' ?>>Textarea</option>
                                        <option value="select" <?= ($row['formType'] === 'select') ? 'selected' : '' ?>>Select</option>
                                        <option value="file" <?= ($row['formType'] === 'file') ? 'selected' : '' ?>>File</option>
                                        <option value="checkbox" <?= ($row['formType'] === 'checkbox') ? 'selected' : '' ?>>Checkbox</option>
                                        <option value="radio" <?= ($row['formType'] === 'radio') ? 'selected' : '' ?>>Radio</option>
                                    </select>
                                </div>
                                <div class="col-lg-6">
                                    <label class="plf-label">Field Name<span class="req">*</span></label>
                                    <input type="text" class="form-control" name="items[<?= $cardId ?>][fieldName]" placeholder="Enter field name" value="<?= htmlspecialchars($row['fieldName'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="col-lg-6">
                                    <label class="plf-label">Required<span class="req">*</span></label>
                                    <select class="js-select" name="items[<?= $cardId ?>][required]" data-search="true" data-remove="true" required>
                                        <option value="true" <?= ($row['required'] === 'true') ? 'selected' : '' ?>>Yes</option>
                                        <option value="false" <?= ($row['required'] === 'false') ? 'selected' : '' ?>>No</option>
                                    </select>
                                </div>
                                <div class="col-lg-6 formType-File <?= ($row['formType'] === 'file') ? '' : 'd-none' ?>">
                                    <label class="plf-label">File Extensions<span class="req">*</span></label>
                                    <select class="js-select" name="items[<?= $cardId ?>][fileExtensions][]" multiple data-search="true" data-remove="true" data-placeholder="Select extensions">
                                        <?php foreach (['jpg','jpeg','png','gif','webp','bmp','svg','ico','tiff'] as $ext): ?>
                                            <option value="<?= $ext ?>" <?= in_array($ext, $selectedValues) ? 'selected' : '' ?>><?= strtoupper($ext) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-lg-6 formType-Select <?= $showOpts ? '' : 'd-none' ?>">
                                    <label class="plf-label">Add Options<span class="req">*</span></label>
                                    <input type="text" class="js-tags form-control" id="items[<?= $cardId ?>][addOptions][]" value="<?= htmlspecialchars($row['value'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Type and press Enter">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="plf-add-field-wrap">
                        <button type="button" class="plf-btn-add-field" onclick="add_new_item()">Add new field</button>
                    </div>
                </div>
            </div>

            <div class="plf-save-bar">
                <button class="plf-btn-save btn-paymentLink-edit" type="submit">Save changes</button>
                <button type="button" class="plf-btn-back" onclick="load_content('Payment Link','<?php echo $site_url.$path_admin ?>/payment-link','nav-item-payment-link')">Back</button>
            </div>
        </form>
    </div>
</div>

<dialog id="plf-delete-dialog" class="plf-dialog" aria-labelledby="plf-delete-title">
    <div class="plf-dialog-head">
        <h3 class="plf-dialog-title" id="plf-delete-title">Delete Payment Link</h3>
        <button type="button" class="plf-dialog-close" id="plf-del-close" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="plf-dialog-body">Are you sure you want to permanently delete this payment link? Customers using this link will no longer be able to pay.</div>
    <div class="plf-dialog-foot">
        <button type="button" class="plf-btn-sec" id="plf-del-cancel">Cancel</button>
        <button type="button" class="plf-btn-danger" id="plf-del-confirm">Delete</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var LIST_URL = <?= json_encode($site_url . $path_admin . '/payment-link', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var LINK_REF = <?= json_encode($ref, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.plEdit');

    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]') || document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }
    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    window.toggleQuantityInput = function (checkbox) {
        var input = document.getElementById('quantityInput');
        if (!input) return;
        if (checkbox.checked) { input.disabled = false; input.required = true; input.focus(); }
        else { input.disabled = true; input.required = false; input.value = ''; }
    };

    window.FNcurrency = function () {
        var el = document.querySelector('#plf-workspace .in-currency');
        if (!el) return;
        document.querySelectorAll('#plf-workspace .currency-code').forEach(function (c) { c.textContent = el.value; });
    };
    window.FNcurrency();

    function previewFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        document.getElementById('plf-img-name').textContent = file.name;
        var reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('plf-img-preview').innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
        };
        reader.readAsDataURL(file);
    }
    $(document).on('change.plEdit', '#plf-image-input', function () {
        if (this.files && this.files[0]) previewFile(this.files[0]);
    });
    var dz = document.getElementById('plf-dropzone');
    if (dz) {
        ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('is-drag'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('is-drag'); }); });
        dz.addEventListener('drop', function (e) {
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length) { var inp = document.getElementById('plf-image-input'); inp.files = files; previewFile(files[0]); }
        });
    }

    window.formTypeF = function (itemID) {
        var item = document.getElementById(itemID);
        if (!item) return;
        var formType = item.querySelector('.plf-field-type').value;
        var fFile = item.querySelector('.formType-File');
        var fSel  = item.querySelector('.formType-Select');
        if (formType === 'file') { fFile.classList.remove('d-none'); fSel.classList.add('d-none'); }
        else if (formType === 'select' || formType === 'checkbox' || formType === 'radio') { fFile.classList.add('d-none'); fSel.classList.remove('d-none'); }
        else { fFile.classList.add('d-none'); fSel.classList.add('d-none'); }
    };

    window.delete_item = function (divID, id) {
        var item = document.getElementById(divID);
        if (item) item.remove();
        var deletedInput = document.getElementById('deleted_items');
        if (deletedInput && id) {
            var cur = deletedInput.value ? deletedInput.value.split(',') : [];
            if (cur.indexOf(String(id)) === -1) cur.push(String(id));
            deletedInput.value = cur.join(',');
        }
    };

    window.add_new_item = function () {
        var itemList = document.querySelector('#plf-workspace .item-list');
        var uniqueId = 'item-card-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
        var card = document.createElement('div');
        card.className = 'plf-sub-item';
        card.id = uniqueId;
        card.innerHTML =
            '<input type="hidden" name="items[' + uniqueId + '][fieldID]" value="">' +
            '<div class="plf-sub-item-head">' +
                '<h4 class="plf-sub-item-title">Input Field</h4>' +
                '<button type="button" class="plf-remove-field remove-item" title="Remove field"><svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></button>' +
            '</div>' +
            '<div class="row g-3">' +
                '<div class="col-lg-6"><label class="plf-label">Form Type<span class="req">*</span></label>' +
                    '<select class="js-select plf-field-type" name="items[' + uniqueId + '][formType]" data-search="true" data-remove="true" onchange="formTypeF(\'' + uniqueId + '\')" required>' +
                        '<option value="text" selected>Text</option><option value="textarea">Textarea</option><option value="select">Select</option><option value="file">File</option><option value="checkbox">Checkbox</option><option value="radio">Radio</option>' +
                    '</select></div>' +
                '<div class="col-lg-6"><label class="plf-label">Field Name<span class="req">*</span></label>' +
                    '<input type="text" class="form-control" name="items[' + uniqueId + '][fieldName]" placeholder="e.g. Delivery Address" required></div>' +
                '<div class="col-lg-6"><label class="plf-label">Required<span class="req">*</span></label>' +
                    '<select class="js-select" name="items[' + uniqueId + '][required]" data-search="true" data-remove="true" required><option value="true" selected>Yes</option><option value="false">No</option></select></div>' +
                '<div class="col-lg-6 formType-File d-none"><label class="plf-label">File Extensions<span class="req">*</span></label>' +
                    '<select class="js-select" name="items[' + uniqueId + '][fileExtensions][]" multiple data-search="true" data-remove="true" data-placeholder="Select extensions">' +
                        '<option value="jpg">JPG</option><option value="jpeg">JPEG</option><option value="png">PNG</option><option value="gif">GIF</option><option value="webp">WEBP</option><option value="bmp">BMP</option><option value="svg">SVG</option><option value="ico">ICO</option><option value="tiff">TIFF</option>' +
                    '</select></div>' +
                '<div class="col-lg-6 formType-Select d-none"><label class="plf-label">Add Options<span class="req">*</span></label>' +
                    '<input type="text" class="js-tags form-control" id="items[' + uniqueId + '][addOptions][]" placeholder="Type and press Enter"></div>' +
            '</div>';

        itemList.appendChild(card);
        if (typeof initChoices === 'function') initChoices('.js-select');
        if (typeof initTags === 'function') initTags();
        card.querySelector('.remove-item').addEventListener('click', function () { card.remove(); });
    };

    // Delete payment link
    $(document).on('click.plEdit', '#plf-open-delete', function () {
        var dlg = document.getElementById('plf-delete-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('click.plEdit', '#plf-del-close, #plf-del-cancel', function () {
        var dlg = document.getElementById('plf-delete-dialog');
        if (dlg && dlg.open) dlg.close();
    });
    $(document).on('click.plEdit', '#plf-del-confirm', function () {
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Deleting...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'paymentLink-delete', csrf_token: getCsrf(), ItemID: LINK_REF },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                var dlg = document.getElementById('plf-delete-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    if (typeof load_content === 'function') load_content('Payment Link', LIST_URL, 'nav-item-payment-link');
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    // Save changes
    $(document).on('submit.plEdit', '#plf-workspace .form-paymentLink-edit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('.btn-paymentLink-edit');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: new FormData(this),
            contentType: false, processData: false, dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') toast('success', res.title, res.message);
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { $btn.prop('disabled', false).html(origHtml); }
        });
    });
})(jQuery);
</script>
