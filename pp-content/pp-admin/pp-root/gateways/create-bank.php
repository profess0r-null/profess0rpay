<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$cbPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$cbRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($cbPerm, 'gateways', $cbRole) || !hasPermission($cbPerm, 'gateways', 'create', $cbRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$brandId = $global_response_brand['response'][0]['brand_id'];
$brandCur = $global_response_brand['response'][0]['currency_code'] ?? 'BDT';
$currenciesRes = json_decode(getData($db_prefix . 'currency', 'WHERE brand_id ="' . $brandId . '" ORDER BY 1 DESC'), true);
$currencies = (!empty($currenciesRes['status']) && !empty($currenciesRes['response'])) ? $currenciesRes['response'] : [];

$fields = [
    ['name' => 'bank_name',           'label' => 'Bank Name',           'type' => 'text', 'required' => true,  'placeholder' => 'e.g. Dutch-Bangla Bank'],
    ['name' => 'account_holder_name', 'label' => 'Account Holder Name', 'type' => 'text', 'required' => true,  'placeholder' => 'Enter account holder name'],
    ['name' => 'account_number',      'label' => 'Account Number',      'type' => 'text', 'required' => true,  'placeholder' => 'Enter account number'],
    ['name' => 'branch_name',         'label' => 'Branch Name',         'type' => 'text', 'required' => true,  'placeholder' => 'Enter branch name'],
    ['name' => 'routing_number',      'label' => 'Routing Number',      'type' => 'text', 'required' => true,  'placeholder' => 'Enter routing number'],
    ['name' => 'swift_code',          'label' => 'SWIFT / BIC Code',    'type' => 'text', 'required' => false, 'placeholder' => 'Optional SWIFT/BIC code'],
];
?>
<style>
.gcb-head{padding:0 12px}
.gcb-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.gcb-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.gcb-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.gcb-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.gcb-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#gcb-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#gcb-workspace>.container-xl{max-width:none;padding-inline:0}
#gcb-workspace .gcb-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#gcb-workspace .gcb-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0}
#gcb-workspace .gcb-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#gcb-workspace .gcb-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#gcb-workspace .gcb-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0}
#gcb-workspace .gcb-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#gcb-workspace .gcb-card-body{padding:22px}

#gcb-workspace .gcb-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px}
#gcb-workspace .gcb-label .req{color:#dc2626;margin-left:2px}
#gcb-workspace .form-control,#gcb-workspace .form-select,#gcb-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#gcb-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 10px}
#gcb-workspace .choices{margin-bottom:0;width:100%}
#gcb-workspace .choices__list--dropdown,#gcb-workspace .choices__list[aria-expanded]{z-index:50}
#gcb-workspace .form-control:focus,#gcb-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#gcb-workspace .input-group-text{background:#fafafa;border:1px solid #e4e4e7;color:#52525b;font-size:13px;font-weight:600}

#gcb-workspace .gcb-dropzone{display:flex;align-items:center;gap:16px;padding:14px 16px;border:1.5px dashed #d4d4d8;border-radius:10px;background:#fafafa;cursor:pointer;transition:border-color .15s,background .15s}
#gcb-workspace .gcb-dropzone:hover,#gcb-workspace .gcb-dropzone.is-drag{border-color:#2563eb;background:#eff6ff}
#gcb-workspace .gcb-dz-preview{width:96px;height:56px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;flex:none;color:#71717a}
#gcb-workspace .gcb-dz-preview img{max-width:100%;max-height:100%;object-fit:contain}
#gcb-workspace .gcb-file-hidden{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}

#gcb-workspace .gcb-color-wrap{display:flex;align-items:center;gap:10px}
#gcb-workspace input[type="color"].form-control{width:54px;height:40px;padding:4px;cursor:pointer;flex:none}
#gcb-workspace .gcb-color-hex{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13.5px;color:#52525b}

#gcb-workspace .gcb-save-bar{display:flex;align-items:center;justify-content:flex-end;gap:10px}
#gcb-workspace .gcb-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 22px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28)}
#gcb-workspace .gcb-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#gcb-workspace .gcb-btn-save:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .gcb-title,[data-bs-theme="dark"] #gcb-workspace .gcb-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #gcb-workspace .gcb-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gcb-workspace .gcb-card-head{border-color:#27272a}
[data-bs-theme="dark"] #gcb-workspace .gcb-label{color:#e4e4e7}
[data-bs-theme="dark"] #gcb-workspace .input-group-text{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #gcb-workspace .gcb-dropzone{background:#111114;border-color:#3f3f46}
[data-bs-theme="dark"] #gcb-workspace .gcb-dz-preview{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gcb-workspace .gcb-color-hex{color:#a1a1aa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl gcb-head" style="max-width:none;">
        <div class="gcb-crumb">
            <a href="javascript:void(0)" onclick="load_content('Gateways','<?php echo $site_url.$path_admin ?>/gateways','nav-item-gateways')">Gateways</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>Create Bank Gateway</span>
        </div>
        <h2 class="gcb-title">Create Bank Gateway</h2>
    </div>
</div>

<div class="page-body" id="gcb-workspace">
    <div class="container-xl">
        <form class="form-submit" enctype="multipart/form-data">
            <input type="hidden" name="action" value="gateway-setting-create">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="gcb-card">
                <div class="gcb-card-head">
                    <span class="gcb-head-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M3 10h18"/><path d="M5 6l7-3 7 3"/><path d="M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg></span>
                    <div>
                        <h3 class="gcb-card-title">Gateway Information &amp; Limits</h3>
                        <p class="gcb-card-sub">Set display naming, transaction bounds, fees, and currency.</p>
                    </div>
                </div>
                <div class="gcb-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="gcb-label">Gateway Name<span class="req">*</span></label>
                            <input type="text" class="form-control" name="gateway_name" placeholder="e.g. City Bank Transfer" required>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Display Name<span class="req">*</span></label>
                            <input type="text" class="form-control" name="display_name" placeholder="Name shown to customers at checkout" required>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Min Amount<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text gt-currency"><?= htmlspecialchars($brandCur, ENT_QUOTES, 'UTF-8') ?></span>
                                <input type="text" class="form-control" name="min_amount" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Max Amount<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text gt-currency"><?= htmlspecialchars($brandCur, ENT_QUOTES, 'UTF-8') ?></span>
                                <input type="text" class="form-control" name="max_amount" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Fixed Charge<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text gt-currency"><?= htmlspecialchars($brandCur, ENT_QUOTES, 'UTF-8') ?></span>
                                <input type="text" class="form-control" name="fixed_charge" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Percentage Charge<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">%</span>
                                <input type="text" class="form-control" name="percentage_charge" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Fixed Discount<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text gt-currency"><?= htmlspecialchars($brandCur, ENT_QUOTES, 'UTF-8') ?></span>
                                <input type="text" class="form-control" name="fixed_discount" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label">Percentage Discount<span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">%</span>
                                <input type="text" class="form-control" name="percentage_discount" value="0" placeholder="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label" for="currency">Currency<span class="req">*</span></label>
                            <select class="js-select" id="currency" name="currency" data-search="true" data-remove="true" data-placeholder="Select currency" required onchange="FNcurrency()">
                                <?php foreach ($currencies as $row): ?>
                                    <option value="<?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?>" <?= ($row['code'] === $brandCur) ? 'selected' : '' ?>><?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="gcb-label" for="status">Status<span class="req">*</span></label>
                            <select class="js-select" id="status" name="status" data-search="true" data-remove="true" data-placeholder="Select status" required>
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="gcb-card">
                <div class="gcb-card-head">
                    <span class="gcb-head-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg></span>
                    <div>
                        <h3 class="gcb-card-title">Gateway Logo</h3>
                        <p class="gcb-card-sub">JPG or PNG · Recommended 500×250px · Max 2 MB.</p>
                    </div>
                </div>
                <div class="gcb-card-body">
                    <label class="gcb-dropzone" for="gateway_logo">
                        <div class="gcb-dz-preview" id="gcb-preview-box">
                            <img src="" alt="" id="preview2" style="display:none;">
                            <svg id="gcb-preview-placeholder" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                        </div>
                        <div>
                            <div style="font-size:13.5px;"><strong style="color:#2563eb;">Click to upload</strong> gateway logo</div>
                            <div style="font-size:12px;color:#71717a;margin-top:2px;" id="gcb-file-name">JPG or PNG · Max 2 MB</div>
                        </div>
                        <input type="file" class="gcb-file-hidden img-input" id="gateway_logo" name="gateway_logo" data-preview="preview2" accept="image/jpeg,image/png">
                    </label>
                </div>
            </div>

            <div class="gcb-card">
                <div class="gcb-card-head">
                    <span class="gcb-head-icon"><svg viewBox="0 0 24 24"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg></span>
                    <div>
                        <h3 class="gcb-card-title">Checkout Colors</h3>
                        <p class="gcb-card-sub">Customize accent and button colors for this bank gateway on checkout.</p>
                    </div>
                </div>
                <div class="gcb-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-3">
                            <label class="gcb-label">Primary Color<span class="req">*</span></label>
                            <div class="gcb-color-wrap">
                                <input type="color" class="form-control gcb-color-inp" name="primary_color" value="#2563eb" required>
                                <span class="gcb-color-hex">#2563eb</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label class="gcb-label">Text Color<span class="req">*</span></label>
                            <div class="gcb-color-wrap">
                                <input type="color" class="form-control gcb-color-inp" name="text_color" value="#ffffff" required>
                                <span class="gcb-color-hex">#ffffff</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label class="gcb-label">Button Color<span class="req">*</span></label>
                            <div class="gcb-color-wrap">
                                <input type="color" class="form-control gcb-color-inp" name="btn_color" value="#1d4ed8" required>
                                <span class="gcb-color-hex">#1d4ed8</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <label class="gcb-label">Button Text Color<span class="req">*</span></label>
                            <div class="gcb-color-wrap">
                                <input type="color" class="form-control gcb-color-inp" name="btn_text_color" value="#ffffff" required>
                                <span class="gcb-color-hex">#ffffff</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="gcb-card">
                <div class="gcb-card-head">
                    <span class="gcb-head-icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
                    <div>
                        <h3 class="gcb-card-title">Bank Account Configuration</h3>
                        <p class="gcb-card-sub">Account details displayed to customers for manual bank transfers.</p>
                    </div>
                </div>
                <div class="gcb-card-body">
                    <div class="row g-3">
                        <?php foreach ($fields as $field): ?>
                        <div class="col-md-6">
                            <label class="gcb-label"><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?><?php if (!empty($field['required'])): ?><span class="req">*</span><?php endif; ?></label>
                            <input type="text" class="form-control" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars($field['placeholder'], ENT_QUOTES, 'UTF-8') ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="gcb-save-bar">
                <button class="gcb-btn-save btn-saveChanges" type="submit">Create Bank Gateway</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT  = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var EDIT_BASE = <?= json_encode(rtrim($site_url, '/') . '/' . $path_admin . '/gateways/edit?ref=', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var LIST_URL  = <?= json_encode($site_url . $path_admin . '/gateways', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.gcbPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Created' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    window.FNcurrency = function () {
        var el = document.querySelector('#gcb-workspace #currency');
        if (!el) return;
        document.querySelectorAll('#gcb-workspace .gt-currency').forEach(function (c) { c.textContent = el.value; });
    };

    $(document).on('input.gcbPage', '#gcb-workspace .gcb-color-inp', function () {
        var hex = this.parentElement.querySelector('.gcb-color-hex');
        if (hex) hex.textContent = this.value;
    });

    $(document).on('change.gcbPage', '#gcb-workspace .img-input', function () {
        var file = this.files && this.files[0];
        var preview = document.getElementById('preview2');
        var ph = document.getElementById('gcb-preview-placeholder');
        if (!file || !preview) return;
        if (['image/jpeg', 'image/png'].indexOf(file.type) === -1) {
            toast('error', 'Action required!', 'The selected file is not a supported image format.');
            this.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            toast('error', 'Action required!', 'Image size exceeds the maximum allowed limit (Max: 2 MB).');
            this.value = '';
            return;
        }
        document.getElementById('gcb-file-name').textContent = file.name;
        var reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (ph) ph.style.display = 'none';
        };
        reader.readAsDataURL(file);
    });

    $(document).on('submit.gcbPage', '#gcb-workspace .form-submit', function (e) {
        e.preventDefault();
        var invalid = false;
        $(this).find('input[type="file"]').each(function () {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            if (!file.type.startsWith('image/')) { toast('error', 'Action required!', 'Unsupported image format.'); invalid = true; return false; }
            if (file.size > 2 * 1024 * 1024) { toast('error', 'Action required!', 'Image exceeds 2 MB limit.'); invalid = true; return false; }
        });
        if (invalid) return;

        var $btn = $(this).find('.btn-saveChanges');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Creating...');

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: new FormData(this),
            contentType: false, processData: false, dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    if (typeof load_content === 'function') {
                        if (res.gateway_id) load_content('Edit Gateway', EDIT_BASE + encodeURIComponent(res.gateway_id), 'nav-item-gateways');
                        else load_content('Gateways', LIST_URL, 'nav-item-gateways');
                    }
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { $btn.prop('disabled', false).html(origHtml); }
        });
    });
})(jQuery);
</script>
