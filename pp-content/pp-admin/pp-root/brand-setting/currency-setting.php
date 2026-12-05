<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$curPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$curRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($curPerm, 'brand_settings', $curRole) || !hasPermission($curPerm, 'currency_settings', 'view', $curRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$allowSync   = hasPermission($curPerm, 'currency_settings', 'sync_rate', $curRole);
$allowImport = hasPermission($curPerm, 'currency_settings', 'import', $curRole);
$allowEdit   = hasPermission($curPerm, 'currency_settings', 'edit', $curRole);
?>
<style>
<?php
$curStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#cur-workspace', '#cur-summary', '#cur-pagination', '#cur-filter-count'],
    $curStyles
);
?>
.cur-head{padding:0 12px}
.cur-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.cur-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.cur-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.cur-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.cur-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}
.cur-btn-primary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(37,99,235,.22);transition:background .15s,border-color .15s}
.cur-btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.cur-btn-secondary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
.cur-btn-secondary:hover{background:#f4f4f5;border-color:#d4d4d8;color:#09090b}
.cur-btn-primary svg,.cur-btn-secondary svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

#cur-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#cur-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#cur-workspace .sms-panel{width:100%;flex:1 1 auto}
#cur-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#cur-workspace .cur-toolbar-left{display:flex;align-items:center;gap:10px;font-size:13.5px;color:#71717a}
#cur-workspace .cur-toolbar-right{display:flex;align-items:center;gap:12px;margin-left:auto}
#cur-workspace .sms-search input{box-shadow:none}
#cur-workspace table{width:100%;margin:0;min-width:0}
#cur-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 16px}
#cur-workspace table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:14px 16px}
#cur-workspace table tbody tr{height:auto}
#cur-workspace table tbody tr.cur-default-row td{background:#eff6ff}
#cur-workspace table tbody tr.cur-default-row td:first-child{box-shadow:inset 3px 0 0 #2563eb}
#cur-workspace .cur-code-wrap{display:inline-flex;align-items:center;gap:8px}
#cur-workspace .cur-code{font-weight:700;color:#09090b;font-variant-numeric:tabular-nums;letter-spacing:.02em}
#cur-workspace .cur-default-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:9999px;background:#dbeafe;border:1px solid #bfdbfe;color:#1d4ed8;font-size:11.5px;font-weight:600}
#cur-workspace .cur-symbol{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:28px;padding:0 8px;border-radius:7px;background:#f4f4f5;border:1px solid #e4e4e7;color:#18181b;font-weight:600;font-size:13.5px}
#cur-workspace .cur-rate{font-family:inherit;font-size:14px;font-weight:600;color:#18181b;font-variant-numeric:tabular-nums}
#cur-workspace .cur-date{font-size:13.5px;color:#71717a;font-variant-numeric:tabular-nums;white-space:nowrap}
#cur-workspace .sms-action-cell{padding-right:20px!important;text-align:right}
#cur-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:14px;white-space:nowrap}
#cur-workspace .sms-inline-actions .sms-link{font-size:13.5px;display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#cur-workspace .sms-inline-actions .sms-link:hover{color:#1d4ed8}
#cur-workspace .sms-inline-actions .sms-link svg{width:17px;height:17px;fill:currentColor;stroke:none}
#cur-workspace .cur-locked{font-size:12.5px;color:#71717a;font-weight:500}
#cur-workspace .sms-columns-menu{z-index:1060}
#cur-workspace .sms-footer{border-radius:0 0 12px 12px}
#cur-workspace #cur-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#cur-workspace #cur-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#cur-workspace #cur-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#cur-workspace #cur-pagination .disabled{opacity:.55;pointer-events:none}

#cur-workspace.cur-hide-symbol [data-column="symbol"],
#cur-workspace.cur-hide-rate [data-column="rate"],
#cur-workspace.cur-hide-sync [data-column="sync"]{display:none}

/* Native Cobalt Dialogs */
.cur-dialog{border:1px solid #e4e4e7;border-radius:14px;padding:0;width:min(480px,calc(100vw - 28px));background:#fff;color:#09090b;box-shadow:0 20px 50px rgba(0,0,0,.18)}
.cur-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
.cur-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.cur-dialog-title{font-size:16px;font-weight:700;margin:0;color:#09090b}
.cur-dialog-close{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.cur-dialog-close:hover{background:#f4f4f5;color:#09090b}
.cur-dialog-body{padding:18px 20px}
.cur-dialog-body p{margin:0;font-size:14px;color:#52525b;line-height:1.55}
.cur-dialog-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#fafafa;border-radius:0 0 14px 14px}
.cur-field-label{display:block;font-size:13.5px;font-weight:600;color:#18181b;margin-bottom:6px}
.cur-field-label .req{color:#dc2626;margin-left:2px}
.cur-dialog .form-control{height:40px;border:1px solid #e4e4e7;border-radius:8px;font-size:14px;box-shadow:none}
.cur-dialog .form-control:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.cur-dialog .input-group-text{background:#fafafa;border:1px solid #e4e4e7;color:#52525b;font-size:13px;font-weight:600}

[data-bs-theme="dark"] .cur-title{color:#f4f4f5}
[data-bs-theme="dark"] .cur-btn-secondary{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cur-btn-secondary:hover{background:#27272a;border-color:#3f3f46}
[data-bs-theme="dark"] #cur-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #cur-workspace table tbody tr.cur-default-row td{background:rgba(37,99,235,.12)}
[data-bs-theme="dark"] #cur-workspace .cur-code,[data-bs-theme="dark"] #cur-workspace .cur-rate{color:#f4f4f5}
[data-bs-theme="dark"] #cur-workspace .cur-default-badge{background:rgba(37,99,235,.22);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #cur-workspace .cur-symbol{background:#111114;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .cur-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cur-dialog-head,[data-bs-theme="dark"] .cur-dialog-foot{border-color:#27272a}
[data-bs-theme="dark"] .cur-dialog-foot{background:#111114}
[data-bs-theme="dark"] .cur-dialog-title,[data-bs-theme="dark"] .cur-field-label{color:#f4f4f5}
[data-bs-theme="dark"] .cur-dialog-body p{color:#a1a1aa}
[data-bs-theme="dark"] .cur-dialog .form-control{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cur-dialog .input-group-text{background:#111114;border-color:#27272a;color:#a1a1aa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl cur-head" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="cur-crumb">
                    <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span>Currency Settings</span>
                </div>
                <h2 class="cur-title">Currency Settings</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="d-flex align-items-center gap-2">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowImport): ?>
                    <button type="button" class="cur-btn-secondary" id="cur-btn-bulk-import">
                        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span>Load Default 7</span>
                    </button>
                    <?php endif; ?>
                    <?php if ($allowEdit): ?>
                    <button type="button" class="cur-btn-primary" id="cur-btn-add">
                        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Add Currency</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="cur-workspace">
    <div class="container-xl">
        <div class="sms-panel">
            <div class="sms-toolbar">
                <div class="cur-toolbar-left">
                    <span>Base Currency: <strong style="color:var(--pp-dark-ink,#09090b);"><?= htmlspecialchars($global_brand_currency_code ?? 'BDT', ENT_QUOTES, 'UTF-8') ?></strong> &middot; Manual rates</span>
                </div>
                <div class="cur-toolbar-right">
                    <label class="sms-search">
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                        <input type="search" class="search_input" id="cur-search" placeholder="Search currency..." autocomplete="off">
                    </label>
                    <div class="sms-tools">
                        <button type="button" class="sms-column-icon" id="cur-columns-toggle" aria-expanded="false" aria-controls="cur-columns-menu" aria-label="Toggle columns" title="Columns">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive sms-table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th data-column="symbol">Symbol</th>
                            <th data-column="rate">Manual Rate</th>
                            <th data-column="sync">Last Updated</th>
                            <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="table-data-list" id="cur-tbody"></tbody>
                </table>
            </div>

            <div class="sms-footer">
                <p class="m-0 table-data-list-entries" id="cur-summary" aria-live="polite"></p>
                <label class="sms-per-page">Per page <select class="show_limit" id="cur-per-page"><option value="15" selected>15</option><option value="25">25</option><option value="50">50</option></select></label>
                <div class="table-data-list-pagination" id="cur-pagination"></div>
            </div>
        </div>
    </div>

    <div id="cur-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="cur-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="symbol" checked> Symbol</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="rate" checked> Rate</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="sync" checked> Last Sync</label>
        </div>
    </div>
</div>

<dialog id="cur-add-dialog" class="cur-dialog" aria-labelledby="cur-add-title">
    <div class="cur-dialog-head">
        <h3 class="cur-dialog-title" id="cur-add-title">Add Custom Currency</h3>
        <button type="button" class="cur-dialog-close" data-close-dialog="cur-add-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="cur-dialog-body">
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="cur-field-label">Code <span class="req">*</span></label>
                <input type="text" class="form-control" id="cur-add-code" placeholder="e.g. USDT" maxlength="12" style="text-transform:uppercase;">
            </div>
            <div class="col-sm-6">
                <label class="cur-field-label">Symbol <span class="req">*</span></label>
                <input type="text" class="form-control" id="cur-add-symbol" placeholder="e.g. ₮ or $">
            </div>
            <div class="col-12">
                <label class="cur-field-label">Exchange Rate <span class="req">*</span></label>
                <div class="input-group">
                    <span class="input-group-text" id="cur-add-prefix">1 UNIT =</span>
                    <input type="text" class="form-control" id="cur-add-rate" placeholder="e.g. 122.50">
                    <span class="input-group-text"><?= htmlspecialchars($global_brand_currency_code ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="cur-dialog-foot">
        <button type="button" class="cur-btn-secondary" data-close-dialog="cur-add-dialog">Cancel</button>
        <button type="button" class="cur-btn-primary" id="cur-add-save">Add Currency</button>
    </div>
</dialog>

<dialog id="cur-edit-dialog" class="cur-dialog" aria-labelledby="cur-edit-title">
    <div class="cur-dialog-head">
        <h3 class="cur-dialog-title" id="cur-edit-title">Edit Currency</h3>
        <button type="button" class="cur-dialog-close" data-close-dialog="cur-edit-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="cur-dialog-body">
        <input type="hidden" id="cur-edit-id">
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="cur-field-label">Code <span class="req">*</span></label>
                <input type="text" class="form-control" id="cur-edit-code" readonly>
            </div>
            <div class="col-sm-6">
                <label class="cur-field-label">Symbol <span class="req">*</span></label>
                <input type="text" class="form-control" id="cur-edit-symbol" placeholder="e.g. $">
            </div>
            <div class="col-12">
                <label class="cur-field-label">Exchange Rate <span class="req">*</span></label>
                <div class="input-group">
                    <span class="input-group-text" id="cur-edit-prefix">1 USD =</span>
                    <input type="text" class="form-control" id="cur-edit-rate" placeholder="Enter rate">
                    <span class="input-group-text"><?= htmlspecialchars($global_brand_currency_code ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="cur-dialog-foot">
        <button type="button" class="cur-btn-secondary" data-close-dialog="cur-edit-dialog">Cancel</button>
        <button type="button" class="cur-btn-primary" id="cur-edit-save">Save Changes</button>
    </div>
</dialog>

<dialog id="cur-confirm-dialog" class="cur-dialog" aria-labelledby="cur-confirm-title">
    <div class="cur-dialog-head">
        <h3 class="cur-dialog-title" id="cur-confirm-title">Confirm Action</h3>
        <button type="button" class="cur-dialog-close" data-close-dialog="cur-confirm-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="cur-dialog-body">
        <p id="cur-confirm-msg">Are you sure you want to continue?</p>
    </div>
    <div class="cur-dialog-foot">
        <button type="button" class="cur-btn-secondary" data-close-dialog="cur-confirm-dialog">Cancel</button>
        <button type="button" class="cur-btn-primary" id="cur-confirm-ok">Confirm</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var ALLOW_SYNC = <?= $allowSync ? 'true' : 'false' ?>;
    var ALLOW_EDIT = <?= $allowEdit ? 'true' : 'false' ?>;
    var currentPage = 1;
    var searchTimer = null;
    var pendingConfirm = null;

    $(document).off('.curPage');

    function syncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = token; });
    }
    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]') || document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }
    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Success' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    function openConfirm(title, msg, onConfirm) {
        var dlg = document.getElementById('cur-confirm-dialog');
        document.getElementById('cur-confirm-title').textContent = title;
        document.getElementById('cur-confirm-msg').textContent = msg;
        pendingConfirm = onConfirm;
        if (dlg && dlg.showModal) dlg.showModal();
    }

    function positionMenu(btn, menu) {
        var rect = btn.getBoundingClientRect();
        menu.style.top = Math.min(rect.bottom + 8, window.innerHeight - 200) + 'px';
        menu.style.left = Math.max(12, Math.min(rect.right - 236, window.innerWidth - 248)) + 'px';
    }

    function loadList(page) {
        currentPage = page || 1;
        var tbody = document.getElementById('cur-tbody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted" style="padding:44px 16px;"><div class="spinner-border text-primary" role="status"></div></td></tr>';

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: {
                action: 'currency-list',
                csrf_token: getCsrf(),
                search_input: $('#cur-search').val() || '',
                show_limit: $('#cur-per-page').val() || '8',
                page: currentPage
            },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    var html = '';
                    res.response.forEach(function (item) {
                        var isDef = String(item.default) === 'true';
                        var actions = '';
                        if (isDef) {
                            actions = '<span class="cur-locked">Base currency</span>';
                        } else {
                            if (ALLOW_EDIT) {
                                actions += '<button type="button" class="sms-link cur-edit-one" data-id="' + esc(item.id) + '">' +
                                    '<svg viewBox="0 0 20 20"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>' +
                                    'Edit</button>';
                                actions += '<button type="button" class="sms-link cur-del-one" style="color:#dc2626;" data-id="' + esc(item.id) + '" data-code="' + esc(item.code) + '">' +
                                    '<svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>' +
                                    'Delete</button>';
                            }
                        }
                        html += '<tr class="' + (isDef ? 'cur-default-row' : '') + '" data-id="' + esc(item.id) + '">' +
                            '<td><div class="cur-code-wrap"><span class="cur-code">' + esc(item.code) + '</span>' + (isDef ? '<span class="cur-default-badge">Default</span>' : '') + '</div></td>' +
                            '<td data-column="symbol"><span class="cur-symbol">' + esc(item.symbol) + '</span></td>' +
                            '<td data-column="rate"><span class="cur-rate">' + esc(item.rate) + '</span></td>' +
                            '<td data-column="sync"><span class="cur-date">' + esc(item.updated_date) + '</span></td>' +
                            '<td class="sms-action-cell"><div class="sms-inline-actions">' + actions + '</div></td>' +
                        '</tr>';
                    });
                    tbody.innerHTML = html;
                    $('#cur-summary').html(res.datatableInfo || '');
                    $('#cur-pagination').html(res.pagination || '');
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" class="sms-empty"><strong>' + esc((res && res.title) || 'Nothing Here Yet') + '</strong><p>' + esc((res && res.message) || 'No data is available at the moment.') + '</p></td></tr>';
                    $('#cur-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    $('#cur-pagination').html('');
                }
            },
            error: function () { toast('error'); }
        });
    }

    function runAction(payload, btn) {
        var orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Working...'; }
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: Object.assign({ csrf_token: getCsrf() }, payload),
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('cur-confirm-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(currentPage); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { if (btn) { btn.disabled = false; btn.innerHTML = orig; } }
        });
    }

    $(document).on('click.curPage', '[data-close-dialog]', function () {
        var dlg = document.getElementById(this.getAttribute('data-close-dialog'));
        if (dlg && dlg.open) dlg.close();
    });
    $(document).on('click.curPage', '#cur-confirm-ok', function () {
        if (typeof pendingConfirm === 'function') pendingConfirm(this);
    });
    $(document).on('click.curPage', '#cur-btn-add', function () {
        document.getElementById('cur-add-code').value = '';
        document.getElementById('cur-add-symbol').value = '';
        document.getElementById('cur-add-rate').value = '';
        document.getElementById('cur-add-prefix').textContent = '1 UNIT =';
        var dlg = document.getElementById('cur-add-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('input.curPage', '#cur-add-code', function () {
        var c = (this.value || '').trim().toUpperCase();
        document.getElementById('cur-add-prefix').textContent = '1 ' + (c || 'UNIT') + ' =';
    });
    $(document).on('click.curPage', '#cur-add-save', function () {
        var code = document.getElementById('cur-add-code').value.trim().toUpperCase();
        var symbol = document.getElementById('cur-add-symbol').value.trim();
        var rate = document.getElementById('cur-add-rate').value.trim();
        if (!code || !symbol || !rate) { toast('error', 'Incomplete Information', 'Please fill in code, symbol, and exchange rate.'); return; }
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Adding...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'currency-add', csrf_token: getCsrf(), currency_code: code, currency_symbol: symbol, currency_rate: rate },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true') {
                    var dlg = document.getElementById('cur-add-dialog');
                    if (dlg && dlg.open) dlg.close();
                    toast('success', res.title, res.message);
                    loadList(1);
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });
    $(document).on('click.curPage', '#cur-workspace .cur-del-one', function () {
        var id = this.getAttribute('data-id');
        var code = this.getAttribute('data-code');
        openConfirm('Delete ' + code, 'Remove ' + code + ' from this brand? You can always re-add or import it later.', function (btn) {
            runAction({ action: 'currency-delete', ItemID: id }, btn);
        });
    });
    $(document).on('click.curPage', '#cur-btn-bulk-sync', function () {
        openConfirm('Sync Exchange Rates', 'Fetch the latest exchange rates for all currencies? This will overwrite manually edited rates.', function (btn) {
            runAction({ action: 'currency-bulk-rateSync' }, btn);
        });
    });
    $(document).on('click.curPage', '#cur-btn-bulk-import', function () {
        openConfirm('Load Default Currencies', 'Add any missing essential currencies (BDT, USD, USDT, EUR, GBP, INR, AED) with manual starter rates? Existing rates will not be changed.', function (btn) {
            runAction({ action: 'currency-bulkImport' }, btn);
        });
    });
    $(document).on('click.curPage', '#cur-workspace .cur-sync-one', function () {
        var id = this.getAttribute('data-id');
        var code = this.getAttribute('data-code');
        openConfirm('Sync ' + code + ' Rate', 'Update the exchange rate for ' + code + ' from the live provider?', function (btn) {
            runAction({ action: 'currency-rateSync', ItemID: id }, btn);
        });
    });
    $(document).on('click.curPage', '#cur-workspace .cur-edit-one', function () {
        var id = this.getAttribute('data-id');
        var spinner = document.querySelector('.global-loaderSpinner');
        if (spinner) spinner.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"></div>';

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'currency-info-byID', csrf_token: getCsrf(), ItemID: id },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true') {
                    document.getElementById('cur-edit-id').value = id || '';
                    document.getElementById('cur-edit-code').value = res.code || '';
                    document.getElementById('cur-edit-symbol').value = res.symbol || '';
                    document.getElementById('cur-edit-rate').value = res.rate || '';
                    document.getElementById('cur-edit-prefix').textContent = '1 ' + (res.code || '') + ' =';
                    var dlg = document.getElementById('cur-edit-dialog');
                    if (dlg && dlg.showModal) dlg.showModal();
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { if (spinner) spinner.innerHTML = ''; }
        });
    });
    $(document).on('click.curPage', '#cur-edit-save', function () {
        var id = document.getElementById('cur-edit-id').value.trim();
        var symbol = document.getElementById('cur-edit-symbol').value.trim();
        var rate = document.getElementById('cur-edit-rate').value.trim();
        if (!id || !symbol || !rate) { toast('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.'); return; }
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'currency-edit', csrf_token: getCsrf(), currency_id: id, currency_symbol: symbol, currency_rate: rate },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('cur-edit-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(currentPage); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    $(document).on('input.curPage', '#cur-search', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadList(1); }, 300);
    });
    $(document).on('change.curPage', '#cur-per-page', function () { loadList(1); });
    $(document).on('click.curPage', '#cur-pagination button[data-page]', function () {
        var p = parseInt($(this).data('page'), 10);
        if (p) loadList(p);
    });
    $(document).on('click.curPage', '#cur-columns-toggle', function (e) {
        e.stopPropagation();
        var menu = document.getElementById('cur-columns-menu');
        var opening = menu.hidden;
        if (opening) positionMenu(this, menu);
        menu.hidden = !opening;
        this.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });
    $(document).on('change.curPage', '#cur-columns-menu input[data-col-toggle]', function () {
        document.getElementById('cur-workspace').classList.toggle('cur-hide-' + this.getAttribute('data-col-toggle'), !this.checked);
    });
    $(document).on('click.curPage', '#cur-columns-reset', function () {
        document.querySelectorAll('#cur-columns-menu input[data-col-toggle]').forEach(function (cb) {
            cb.checked = true;
            document.getElementById('cur-workspace').classList.remove('cur-hide-' + cb.getAttribute('data-col-toggle'));
        });
    });
    $(document).on('click.curPage', function (e) {
        var menu = document.getElementById('cur-columns-menu');
        if (menu && !menu.hidden && !e.target.closest('#cur-columns-menu') && !e.target.closest('#cur-columns-toggle')) {
            menu.hidden = true;
            $('#cur-columns-toggle').attr('aria-expanded', 'false');
        }
    });

    loadList(1);
})(jQuery);
</script>
