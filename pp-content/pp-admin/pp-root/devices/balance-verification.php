<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $params = json_decode($_POST['params'] ?? '{}', true);
    $d_id = getParam($params, 'd_id');

    if ($d_id === null) {
        http_response_code(403);
        exit('Invalid item id');
    } else {
        $d_id = escape_string($d_id);
        $response_staff = json_decode(getData($db_prefix . 'device', 'WHERE device_id = "' . $d_id . '"'), true);
        if ($response_staff['status'] != true) {
            http_response_code(403);
            exit('Direct access not allowed');
        }
    }

    $allProviders = senderWhitelist();
    $bvProviders = [];
    foreach ($allProviders as $k => $p) {
        if (($p['balance_verify'] ?? '') === 'true') {
            $bvProviders[$k] = ['name' => $p['name'], 'currency' => $p['currency'] ?? 'BDT', 'default_type' => ''];
        }
    }
    $brandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
    if ($brandId !== '' && function_exists('ppResolveGatewayBalanceMethods')) {
        foreach (ppResolveGatewayBalanceMethods($brandId) as $meta) {
            if (!isset($bvProviders[$meta['sender_key']])) {
                $bvProviders[$meta['sender_key']] = [
                    'name' => $meta['name'],
                    'currency' => $meta['currency'],
                    'default_type' => $meta['type']
                ];
            }
        }
    }
    $canManageBV = hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role']);
?>
<style>
<?php
$bvBaseStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#bv-workspace', '#bv-summary', '#bv-pagination', '#bv-filter-count'],
    $bvBaseStyles
);
?>
#bv-workspace{width:100%;max-width:none;margin-inline:0;padding:8px 12px 24px}
#bv-workspace>.bv-inner{max-width:1200px;margin-inline:auto}
#bv-workspace .sms-breadcrumb{margin-bottom:4px}
#bv-workspace .sms-breadcrumb a{color:var(--pp-dark-muted, #71717a);text-decoration:none}
#bv-workspace .sms-breadcrumb a:hover{color:var(--pp-dark-ink, #09090b);text-decoration:underline}
#bv-workspace .bv-panel-head{padding:16px 24px;border-bottom:1px solid var(--sms-line);display:flex;align-items:center;justify-content:space-between;gap:14px;background:var(--sms-surface)}
#bv-workspace .bv-panel-title{margin:0;font-size:15px;font-weight:600;color:var(--sms-ink)}
#bv-workspace .sms-toolbar{justify-content:space-between;padding:12px 24px}
#bv-workspace .bv-toolbar-right{display:flex;align-items:center;gap:14px;margin-left:auto}
#bv-workspace .bv-bulk-btn{height:34px;padding:0 12px;font-size:13px;font-weight:600;border-radius:8px}
#bv-workspace table{min-width:0;width:100%;margin:0}
#bv-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px}
#bv-workspace table td{font-weight:400;box-shadow:none}
#bv-workspace .sms-check{padding-right:0!important}
#bv-workspace .sms-footer{border-radius:0 0 12px 12px}
#bv-workspace #bv-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#bv-workspace #bv-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none;padding:0 8px}
#bv-workspace #bv-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#bv-workspace #bv-pagination .disabled{opacity:.55;pointer-events:none}
#bv-workspace.bv-hide-simslot [data-column="simslot"],
#bv-workspace.bv-hide-payment_method [data-column="payment_method"],
#bv-workspace.bv-hide-payment_type [data-column="payment_type"],
#bv-workspace.bv-hide-current_balance [data-column="current_balance"],
#bv-workspace.bv-hide-status [data-column="status"],
#bv-workspace.bv-hide-created [data-column="created"]{display:none}
#bv-workspace .bv-balance-input{width:170px;max-width:100%;height:36px;padding:6px 12px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);border-radius:8px;background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #09090b);font-size:13.5px;font-variant-numeric:tabular-nums;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:border-color .15s,box-shadow .15s}
#bv-workspace .bv-balance-input:focus{outline:none;border-color:var(--sms-accent);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
#bv-workspace .bv-balance-input.is-saved{border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.14)}
#bv-workspace .bv-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;vertical-align:middle}
#bv-workspace .bv-switch input{position:absolute;opacity:0;width:0;height:0}
#bv-workspace .bv-switch-track{width:42px;height:24px;border-radius:999px;background:var(--pp-dark-raised, #e4e4e7);position:relative;transition:background .18s ease}
#bv-workspace .bv-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:20px;height:20px;border-radius:50%;background:var(--pp-dark-surface, #fff);box-shadow:0 1px 3px rgba(0,0,0,.18);transition:transform .18s ease}
#bv-workspace .bv-switch input:checked + .bv-switch-track{background:var(--sms-accent)}
#bv-workspace .bv-switch input:checked + .bv-switch-track::after{transform:translateX(18px)}
#bv-workspace .bv-switch input:focus-visible + .bv-switch-track{outline:2px solid var(--pp-dark-blue-line, #93c5fd);outline-offset:2px}
#bv-workspace .bv-switch input:disabled + .bv-switch-track{opacity:.6;cursor:wait}
#bv-workspace .bv-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:14px}
#bv-workspace .sms-field-tag.bv-tag-bank-method{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #e11d48)}
#bv-workspace .sms-field-tag.bv-tag-bank-type{background:var(--pp-dark-soft, #f4f4f5);border-color:var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #52525b)}
#bv-workspace .bv-action-link{display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:600;color:var(--sms-accent);text-decoration:none}
#bv-workspace .bv-action-link:hover{text-decoration:underline}
#bv-workspace .bv-action-link.bv-delete-link{color:var(--pp-dark-red, #dc2626)}
#bv-workspace .bv-action-link svg{width:15px;height:15px;fill:currentColor;stroke:none;flex:none}
#bv-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
[data-bs-theme="dark"] #bv-workspace .sms-confirm p{color:#a1a1aa}
.bv-modal .modal-dialog{max-width:680px}
.bv-modal .modal-content{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:16px;background:var(--pp-dark-surface, #fff);box-shadow:0 24px 60px rgba(0,0,0,.16)}
.bv-modal .modal-header{padding:18px 24px;border-bottom:1px solid var(--pp-dark-line, #f4f4f5);background:var(--pp-dark-surface, #fff)}
.bv-modal .modal-title{font-size:16.5px;font-weight:700;color:var(--pp-dark-ink, #09090b)}
.bv-modal .modal-body{padding:20px 24px;background:var(--pp-dark-surface, #fff);display:flex;flex-direction:column;gap:16px}
.bv-modal .bv-section{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;background:var(--pp-dark-surface, #fff);overflow:hidden}
.bv-modal .bv-section-head{padding:14px 20px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
.bv-modal .bv-section-body{padding:18px 20px}
.bv-modal .bv-field-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.bv-modal .form-label{font-size:13px;font-weight:600;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
.bv-modal .form-select,.bv-modal .form-control,.bv-modal .input-group-text{border-color:var(--pp-dark-line-strong, #d4d4d8);border-radius:8px;font-size:13.5px;min-height:38px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.bv-modal .input-group-text{background:var(--pp-dark-soft, #fafafa);color:var(--pp-dark-muted, #52525b);font-weight:600;border-top-right-radius:0;border-bottom-right-radius:0}
.bv-modal .input-group .form-control{border-top-left-radius:0;border-bottom-left-radius:0}
.bv-modal .form-select:focus,.bv-modal .form-control:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.bv-modal .bv-helper{margin:6px 0 0;font-size:12px;line-height:1.45;color:var(--pp-dark-muted, #71717a)}
.bv-modal .bv-toggle-row{display:flex;align-items:flex-start;gap:12px}
.bv-modal .bv-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;flex:none;margin-top:2px}
.bv-modal .bv-switch input{position:absolute;opacity:0;width:0;height:0}
.bv-modal .bv-switch-track{width:42px;height:24px;border-radius:999px;background:var(--pp-dark-raised, #e4e4e7);position:relative;transition:background .18s ease}
.bv-modal .bv-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:20px;height:20px;border-radius:50%;background:var(--pp-dark-surface, #fff);box-shadow:0 1px 3px rgba(0,0,0,.18);transition:transform .18s ease}
.bv-modal .bv-switch input:checked + .bv-switch-track{background:#2563eb}
.bv-modal .bv-switch input:checked + .bv-switch-track::after{transform:translateX(18px)}
.bv-modal .bv-toggle-title{font-size:13.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.bv-modal .bv-toggle-desc{font-size:12.5px;line-height:1.5;color:var(--pp-dark-muted, #71717a);margin:4px 0 0}
.bv-modal .modal-footer{padding:14px 24px 20px;border-top:0;background:var(--pp-dark-surface, #fff);justify-content:flex-start;gap:10px}
.bv-modal .bv-btn-primary{background:#2563eb;border-color:#2563eb;color:#fff;font-size:13.5px;font-weight:600;border-radius:8px;padding:8px 16px}
.bv-modal .bv-btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.bv-modal .bv-btn-outline{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line-strong, #d4d4d8);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;border-radius:8px;padding:8px 14px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.bv-modal .bv-btn-outline:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #09090b)}
@media (max-width:640px){.bv-modal .bv-field-grid{grid-template-columns:1fr}}
[data-bs-theme="dark"] #bv-workspace .bv-balance-input{background:#18181b;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] #bv-workspace .bv-switch-track,[data-bs-theme="dark"] .bv-modal .bv-switch-track{background:#3f3f46}
[data-bs-theme="dark"] .bv-modal .modal-content,[data-bs-theme="dark"] .bv-modal .modal-header,[data-bs-theme="dark"] .bv-modal .modal-body,[data-bs-theme="dark"] .bv-modal .modal-footer,[data-bs-theme="dark"] .bv-modal .bv-section{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .bv-modal .bv-section-head{border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .bv-modal .modal-title,[data-bs-theme="dark"] .bv-modal .form-label,[data-bs-theme="dark"] .bv-modal .bv-toggle-title{color:#f4f4f5}
[data-bs-theme="dark"] .bv-modal .bv-btn-outline,[data-bs-theme="dark"] .bv-modal .form-select,[data-bs-theme="dark"] .bv-modal .form-control,[data-bs-theme="dark"] .bv-modal .input-group-text{background:#141417;border-color:#3f3f46;color:#f4f4f5}
</style>

<main id="bv-workspace">
<div class="bv-inner">
    <div class="sms-breadcrumb">
        <a href="javascript:void(0)" onclick="load_content('SMS Data','<?php echo $site_url.$path_admin ?>/sms-data','nav-item-sms-data')">SMS Data</a>
        <svg class="sms-breadcrumb-sep" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        <a href="javascript:void(0)" onclick="load_content('Devices','<?php echo $site_url.$path_admin ?>/devices','nav-item-devices')">Devices</a>
        <svg class="sms-breadcrumb-sep" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        <span class="sms-breadcrumb-current">Manage</span>
    </div>

    <header class="sms-heading">
        <h2>Manage Balance Verification</h2>
        <span class="global-loaderSpinner"></span>
    </header>

    <div class="alert alert-info d-flex align-items-start gap-2 mb-3" role="note" style="border-radius:12px;font-size:13.5px;">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <div>
            <strong>MFS Wallets Only:</strong> Balance verification currently applies to <strong>MFS wallets</strong> (bKash, Nagad, Rocket, Upay, etc.) and auto-updates on incoming payments. <strong>Bank gateways</strong> are verified directly by account &amp; amount and do not require balance verification yet.
        </div>
    </div>

    <section class="sms-panel" aria-label="Balance Verifications">
        <div class="bv-panel-head">
            <h3 class="bv-panel-title">Balance Verifications</h3>
            <?php if ($canManageBV): ?>
                <button type="button" class="sms-button primary" data-bs-target="#modal-createItem" data-bs-toggle="modal">
                    New balance verification
                </button>
            <?php endif; ?>
        </div>

        <div class="sms-toolbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-danger bv-bulk-btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
            </div>
            <div class="bv-toolbar-right">
                <div class="sms-tools">
                    <button type="button" class="sms-column-icon" id="bv-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="bv-columns-menu">
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="sms-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all balance verifications"></th>
                        <th data-column="payment_method">Payment Method</th>
                        <th data-column="payment_type">Payment Type</th>
                        <th data-column="simslot">Sim Slot</th>
                        <th data-column="current_balance">Current Balance</th>
                        <th data-column="status">Balance Verification</th>
                        <th data-column="created">Created Date</th>
                        <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="table-data-list"></tbody>
            </table>
        </div>

        <div class="sms-footer">
            <p class="m-0 table-data-list-entries" id="bv-summary" aria-live="polite"></p>
            <label class="sms-per-page">Per page
                <select class="show_limit" aria-label="Rows per page">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </label>
            <div class="table-data-list-pagination" id="bv-pagination"></div>
        </div>
    </section>
</div>
<dialog id="bv-confirm" class="sms-dialog sms-confirm" aria-labelledby="bv-confirm-title">
    <form id="bv-confirm-form">
        <header><h3 id="bv-confirm-title">Delete balance verification?</h3></header>
        <div class="sms-dialog-body">
            <p id="bv-confirm-description">Permanently delete this balance verification record? This cannot be undone.</p>
            <div id="bv-confirm-error" class="sms-notice error" role="alert" hidden></div>
        </div>
        <footer>
            <button type="button" class="sms-button" data-action="close-bv-confirm">Cancel</button>
            <button type="submit" class="sms-button danger" id="bv-confirm-submit">Delete record</button>
        </footer>
    </form>
</dialog>
</main>

<div class="modal fade pp-bulk-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="pp-bulk-head-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
                <h5 class="modal-title model-bulkAction-title" id="scrollableLabel">Bulk Action</h5>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="pp-bulk-sub">Choose an action to apply to the selected balance verification rules.</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="pp-bulk-list" role="radiogroup">
                    <?php if ($canManageBV): ?>
                    <div class="pp-bulk-opt" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Activate Selected</span><span class="pp-bulk-opt-desc">Enable balance verification for selected rules</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <div class="pp-bulk-opt" data-bulk-val="inactivated" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9h6v6H9z"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Deactivate Selected</span><span class="pp-bulk-opt-desc">Pause balance verification for selected rules</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <div class="pp-bulk-opt is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic red"><svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Delete Selected</span><span class="pp-bulk-opt-desc">Permanently remove the selected rules</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="pp-bulk-btn me-auto" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="pp-bulk-btn is-primary model-bulkAction-btn">Apply Action</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade bv-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Balance Verification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="bv-section">
                    <div class="bv-section-head">Device &amp; Account Information</div>
                    <div class="bv-section-body">
                        <div class="bv-field-grid mb-3">
                            <div>
                                <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" name="sender_key" onchange="paymentChangedCreate(this)">
                                    <option value="" data-currency="BDT" data-default-type="">Select an option</option>
                                    <?php foreach ($bvProviders as $key => $provider): ?>
                                        <option value="<?= htmlspecialchars($key) ?>" data-currency="<?= htmlspecialchars($provider['currency']) ?>" data-default-type="<?= htmlspecialchars($provider['default_type']) ?>"><?= htmlspecialchars($provider['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="payment-type">
                                    <option value="Personal">Personal</option>
                                    <option value="Agent">Agent</option>
                                    <option value="Merchant">Merchant</option>
                                    <option value="Bank" disabled>Bank (Not supported yet)</option>
                                </select>
                                <p class="bv-helper">Only unique device-method-type combinations are allowed</p>
                            </div>
                        </div>
                        <div class="bv-field-grid">
                            <div>
                                <label class="form-label">Current Balance <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text payment-method-currency">BDT</span>
                                    <input type="text" class="form-control" name="current-balance" placeholder="0.00" value="0">
                                </div>
                                <p class="bv-helper">Your actual MFS wallet balance. Auto-updates when money is received. Update manually after cash-out or send money.</p>
                            </div>
                            <div>
                                <label class="form-label">Sim Slot <span class="text-danger">*</span></label>
                                <select class="form-select" name="simslot">
                                    <option value="Any">Any</option>
                                    <option value="Sim1">Sim 1</option>
                                    <option value="Sim2">Sim 2</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bv-section">
                    <div class="bv-section-head">Verification Settings</div>
                    <div class="bv-section-body">
                        <div class="bv-toggle-row">
                            <label class="bv-switch" aria-label="Enable Balance Verification">
                                <input type="checkbox" name="balance-verification-enabled" checked>
                                <span class="bv-switch-track"></span>
                            </label>
                            <div>
                                <div class="bv-toggle-title">Enable Balance Verification</div>
                                <p class="bv-toggle-desc">Verify incoming SMS against your account balance. Automatically detects fake SMS by comparing the balance shown in SMS with expected calculations.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn bv-btn-primary modal-createItem-btn">Create</button>
                <button type="button" class="btn bv-btn-outline modal-createAnother-btn">Create &amp; create another</button>
                <button type="button" class="btn bv-btn-outline" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade bv-modal" id="modal-editItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Balance Verification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="itemID">
                <div class="bv-section">
                    <div class="bv-section-head">Device &amp; Account Information</div>
                    <div class="bv-section-body">
                        <div class="bv-field-grid mb-3">
                            <div>
                                <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" name="sender_key" onchange="paymentChangedCreate2(this)">
                                    <?php foreach ($bvProviders as $key => $provider): ?>
                                        <option value="<?= htmlspecialchars($key) ?>" data-currency="<?= htmlspecialchars($provider['currency']) ?>" data-default-type="<?= htmlspecialchars($provider['default_type']) ?>"><?= htmlspecialchars($provider['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="payment-type">
                                    <option value="Personal">Personal</option>
                                    <option value="Agent">Agent</option>
                                    <option value="Merchant">Merchant</option>
                                    <option value="Bank" disabled>Bank (Not supported yet)</option>
                                </select>
                                <p class="bv-helper">Only unique device-method-type combinations are allowed</p>
                            </div>
                        </div>
                        <div class="bv-field-grid">
                            <div>
                                <label class="form-label">Current Balance <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text payment-method-currency">BDT</span>
                                    <input type="text" class="form-control" name="current-balance" placeholder="0.00" value="0">
                                </div>
                                <p class="bv-helper">Your actual MFS wallet balance. Auto-updates when money is received. Update manually after cash-out or send money.</p>
                            </div>
                            <div>
                                <label class="form-label">Sim Slot <span class="text-danger">*</span></label>
                                <select class="form-select" name="simslot">
                                    <option value="Any">Any</option>
                                    <option value="Sim1">Sim 1</option>
                                    <option value="Sim2">Sim 2</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bv-section">
                    <div class="bv-section-head">Verification Settings</div>
                    <div class="bv-section-body">
                        <div class="bv-toggle-row">
                            <label class="bv-switch" aria-label="Enable Balance Verification">
                                <input type="checkbox" name="balance-verification-enabled" checked>
                                <span class="bv-switch-track"></span>
                            </label>
                            <div>
                                <div class="bv-toggle-title">Enable Balance Verification</div>
                                <p class="bv-toggle-desc">Verify incoming SMS against your account balance. Automatically detects fake SMS by comparing the balance shown in SMS with expected calculations.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn bv-btn-primary modal-editItem-btn">Save Changes</button>
                <button type="button" class="btn bv-btn-outline" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
    function bvSyncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => {
            el.value = token;
        });
    }

    function updateItem(ItemID){
        var input = document.getElementById('tr-data' + ItemID);
        if (!input) return;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        var balance = input.value;

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-iupdate", csrf_token: csrf_token_default, ItemID: ItemID, balance: balance},
            dataType: 'json',
            success: function (response) {
                bvSyncCsrf(response.csrf_token);
                if (response.status === 'true') {
                    input.classList.add('is-saved');
                    setTimeout(() => input.classList.remove('is-saved'), 1200);
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 5000,
                        top: 70
                    });
                } else {
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 5000,
                        top: 70
                    });
                }
            },
            error: function () {
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 5000,
                    top: 70
                });
            }
        });
    }

    function toggleBvRowStatus(checkbox) {
        var itemId = checkbox.dataset.id;
        var nextAction = checkbox.checked ? 'activated' : 'inactivated';
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        checkbox.disabled = true;

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-bulk-action", csrf_token: csrf_token_default, actionID: nextAction, selected_ids: JSON.stringify([itemId])},
            dataType: 'json',
            success: function (response) {
                checkbox.disabled = false;
                bvSyncCsrf(response.csrf_token);
                if (response.status === 'true') {
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 4500,
                        top: 70
                    });
                } else {
                    checkbox.checked = !checkbox.checked;
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 5000,
                        top: 70
                    });
                }
            },
            error: function () {
                checkbox.disabled = false;
                checkbox.checked = !checkbox.checked;
                createToast({
                    title: 'Something Wrong!',
                    description: 'Failed to update verification status.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 5000,
                    top: 70
                });
            }
        });
    }

    $('.model-bulkAction-btn').click(function () {
        var my_action_confirmation_btn = document.querySelector("#my-action-confirmation-btn").value;
        var actionID = document.querySelector("#model-bulkActionID").value;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();

        if(actionID == ""){
            createToast({
                title: 'Action Required',
                description: 'You haven’t selected any action. Please choose one to proceed.',
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                timeout: 6000,
                top: 70
            });
        }else{
            const selectedRows = Array.from(document.querySelectorAll('.rowCheckbox:checked')).map(cb => cb.closest('tr').dataset.id);
            var loaderSpinner = 'global-loaderSpinner';

            if(my_action_confirmation_btn !== ""){
                document.querySelector('.'+loaderSpinner).innerHTML = '<div class="spinner-border spinner-border-md text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';

                $.ajax({
                    type: 'POST',
                    url: '<?php echo $site_url.$path_admin ?>/dashboard',
                    data: {action: "balance-verification-bulk-action", csrf_token: csrf_token_default, actionID: actionID, selected_ids: JSON.stringify(selectedRows)},
                    dataType: 'json',
                    success: function (response) {
                        closeAllBootstrapModals();
                        document.querySelector("#my-action-confirmation-btn").value = '';
                        document.getElementById("model-bulkActionID").value = '';
                        document.querySelector('.'+loaderSpinner).innerHTML = '';
                        bvSyncCsrf(response.csrf_token);

                        if (response.status === 'true') {
                            document.querySelectorAll('.select-all').forEach(cb => cb.checked = false);
                            document.querySelector('.bulk-action').classList.add('d-none');
                            createToast({
                                title: response.title,
                                description: response.message,
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                                timeout: 6000,
                                top: 70
                            });
                            load_data_list(1);
                        } else {
                            createToast({
                                title: response.title,
                                description: response.message,
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                timeout: 6000,
                                top: 70
                            });
                        }
                    },
                    error: function () {
                        document.querySelector('.'+loaderSpinner).innerHTML = '';
                        createToast({
                            title: 'Something Wrong!',
                            description: 'For further assistance, please contact our support team.',
                            svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                            timeout: 6000,
                            top: 70
                        });
                    }
                });
            }else{
                show_action_confirmation_tab('model-bulkAction-btn', 'Confirm Action', 'Confirm', 'btn-danger');
            }
        }
    });

    function initCheckboxTable() {
        const selectAll = document.querySelector('#bv-workspace .select-all');
        const rowCheckboxes = document.querySelectorAll('#bv-workspace .rowCheckbox');
        const bulkActionBTN = document.querySelector('#bv-workspace .bulk-action');
        if (!selectAll || !bulkActionBTN) return;

        function updateSelection() {
            const selected = document.querySelectorAll('#bv-workspace .rowCheckbox:checked');
            document.getElementById("bulkActionBTN-count").innerHTML = `(${selected.length})`;
            bulkActionBTN.classList.toggle('d-none', selected.length === 0);
        }

        selectAll.checked = false;
        selectAll.onchange = () => {
            rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
            updateSelection();
        };

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                selectAll.checked = rowCheckboxes.length > 0 && rowCheckboxes.length === document.querySelectorAll('#bv-workspace .rowCheckbox:checked').length;
                updateSelection();
            });
        });
    }

    var bvPendingDeleteId = null;

    function deleteItem(ItemID){
        const dialog = document.getElementById('bv-confirm');
        if (!dialog) return;
        bvPendingDeleteId = ItemID;
        const errBox = document.getElementById('bv-confirm-error');
        if (errBox) { errBox.textContent = ''; errBox.hidden = true; }
        const btn = document.getElementById('bv-confirm-submit');
        if (btn) { btn.disabled = false; btn.textContent = 'Delete record'; }
        document.getElementById('bv-confirm-title').textContent = 'Delete balance verification?';
        document.getElementById('bv-confirm-description').textContent = 'Permanently delete this balance verification record? This cannot be undone.';
        if (!dialog.open) dialog.showModal();
    }

    document.querySelector('#bv-confirm [data-action="close-bv-confirm"]')?.addEventListener('click', () => {
        const dialog = document.getElementById('bv-confirm');
        if (dialog && dialog.open && !document.getElementById('bv-confirm-submit')?.disabled) {
            bvPendingDeleteId = null;
            dialog.close();
        }
    });

    document.getElementById('bv-confirm-form')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const dialog = document.getElementById('bv-confirm');
        const submitBtn = document.getElementById('bv-confirm-submit');
        const errBox = document.getElementById('bv-confirm-error');
        if (!bvPendingDeleteId || !submitBtn || submitBtn.disabled) return;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        submitBtn.disabled = true;
        submitBtn.textContent = 'Deleting…';
        if (errBox) { errBox.textContent = ''; errBox.hidden = true; }

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-delete", csrf_token: csrf_token_default, ItemID: bvPendingDeleteId},
            dataType: 'json',
            success: function (response) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Delete record';
                bvSyncCsrf(response.csrf_token);
                if (response.status === 'true') {
                    bvPendingDeleteId = null;
                    if (dialog?.open) dialog.close();
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                    load_data_list(1);
                } else {
                    if (errBox) { errBox.textContent = response.message || 'Could not delete record.'; errBox.hidden = false; }
                }
            },
            error: function () {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Delete record';
                if (errBox) { errBox.textContent = 'Could not reach the server. Please try again.'; errBox.hidden = false; }
            }
        });
    });

    function load_data_list(page = 1){
        currentPage = page;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        var show_limit = $('#bv-workspace .show_limit').val() || '10';

        $(".table-data-list").html('<tr><td colspan="8" class="text-center text-muted"><div class="spinner-border text-primary" style="margin: 50px;"><span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-list", csrf_token: csrf_token_default, d_id: "<?php echo $d_id?>", search_input: "", show_limit: show_limit, page: page, filter_status: "", filter_start: "", filter_end: ""},
            dataType: 'json',
            success: function (res) {
                let html = '';
                bvSyncCsrf(res.csrf_token);
                const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                const editIcon = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
                const deleteIcon = '<svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

                if (res.status === 'true') {
                    let canManage = <?= $canManageBV ? 'true' : 'false' ?>;
                    res.response.forEach(item => {
                        const checked = item.status === 'active' ? 'checked' : '';
                        const id = esc(item.id);
                        const isBank = String(item.payment_type || '').toLowerCase() === 'bank';
                        const methodClass = isBank ? 'sms-field-tag bv-tag-bank-method' : 'sms-field-tag';
                        const typeClass = isBank ? 'sms-field-tag bv-tag-bank-type' : 'sms-field-tag';
                        html += `
                            <tr data-id="${id}">
                                <td class="sms-check"><input class="form-check-input m-0 align-middle table-selectable-check rowCheckbox" type="checkbox" aria-label="Select item"></td>
                                <td data-column="payment_method"><span class="${methodClass}">${esc(item.payment_method || '—')}</span></td>
                                <td data-column="payment_type"><span class="${typeClass}">${esc(item.payment_type || '—')}</span></td>
                                <td data-column="simslot">${esc(item.simslot || 'Any')}</td>
                                <td data-column="current_balance"><input type="text" value="${esc(item.current_balance)}" class="bv-balance-input" id="tr-data${id}" ${canManage ? `onchange="updateItem('${id}')"` : 'readonly'}></td>
                                <td data-column="status"><label class="bv-switch" aria-label="Toggle balance verification"><input type="checkbox" ${checked} data-id="${id}" ${canManage ? 'onchange="toggleBvRowStatus(this)"' : 'disabled'}><span class="bv-switch-track"></span></label></td>
                                <td data-column="created">${esc(item.created_date || '—')}</td>
                                <td class="text-end sms-action-cell">
                                    <div class="bv-inline-actions">
                                        ${canManage ? `<a class="bv-action-link" href="javascript:void(0)" onclick="openEditModel('${id}')">${editIcon}Edit</a>` : ''}
                                        ${canManage ? `<a class="bv-action-link bv-delete-link btnDeleteItem-${id}" href="javascript:void(0)" onclick="deleteItem('${id}')">${deleteIcon}Delete</a>` : ''}
                                    </div>
                                </td>
                            </tr>
                        `;
                    });

                    $(".table-data-list").html(html);
                    initCheckboxTable();
                    document.querySelector(".table-data-list-entries").innerHTML = res.datatableInfo;
                    $(".table-data-list-pagination").html(res.pagination);
                } else {
                    html = `<tr><td colspan="8" class="text-center text-muted"><div style="margin:50px;"><center><svg xmlns="http://www.w3.org/2000/svg" style="width:40px;height:40px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-mood-cry"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 10l.01 0"/><path d="M15 10l.01 0"/><path d="M9.5 15.25a3.5 3.5 0 0 1 5 0"/><path d="M17.566 17.606a2 2 0 1 0 2.897 .03l-1.463 -1.636l-1.434 1.606z"/><path d="M20.865 13.517a8.937 8.937 0 0 0 .135 -1.517a9 9 0 1 0 -9 9c.69 0 1.36 -.076 2 -.222"/></svg><p style="font-weight:600;font-size:16px;margin-top:7px;margin-bottom:3px;">${esc(res.title)}</p><p style="margin:0;">${esc(res.message)}</p></center></div></td></tr>`;
                    $(".table-data-list").html(html);
                    document.querySelector(".table-data-list-entries").innerHTML = 'Showing <strong>0 to 0</strong> of <strong>0 entries</strong>';
                    $(".table-data-list-pagination").html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button class="page-link">‹</button></li><li class="page-item active"><button class="page-link disabled" data-page="1">1</button></li><li class="page-item disabled"><button class="page-link" data-page="2">›</button></li></ul>');
                }
            },
            error: function () {
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    }

    $(document).off('click.bvPage').on('click.bvPage', '#bv-workspace .table-data-list-pagination button', function () {
        let page = $(this).data('page');
        load_data_list(page);
    });

    load_data_list(1);

    document.querySelector('#bv-workspace .show_limit')?.addEventListener('change', function () {
        load_data_list(1);
    });

    (() => {
        const bvRoot = document.getElementById('bv-workspace');
        const colBtn = document.getElementById('bv-columns-btn');
        if (!bvRoot || !colBtn) return;
        const bvColumns = [
            ['payment_method', 'Payment Method'],
            ['payment_type', 'Payment Type'],
            ['current_balance', 'Current Balance'],
            ['status', 'Balance Verification'],
            ['simslot', 'Sim Slot'],
            ['created', 'Created Date']
        ];
        const defaultHidden = ['simslot', 'created'];
        const storageKey = 'pp_bv_hidden_cols_v1';
        let hiddenCols = new Set(defaultHidden);
        try {
            const rawSaved = localStorage.getItem(storageKey);
            if (rawSaved !== null) {
                const saved = JSON.parse(rawSaved);
                if (Array.isArray(saved)) {
                    const allowed = new Set(bvColumns.map(([k]) => k));
                    hiddenCols = new Set(saved.filter(k => allowed.has(k)));
                }
            }
        } catch (_) {}

        const menu = document.createElement('div');
        menu.id = 'bv-columns-menu';
        menu.className = 'sms-columns-menu';
        menu.setAttribute('popover', 'auto');
        menu.setAttribute('aria-label', 'Toggle balance verification columns');
        menu.innerHTML = `<div class="sms-columns-head"><span class="sms-columns-title">Columns</span><button type="button" class="sms-columns-reset">Reset</button></div>` +
            `<div class="sms-columns-list">${bvColumns.map(([k, l]) => `<label class="sms-column-option"><input type="checkbox" data-bv-col-toggle="${k}" ${hiddenCols.has(k) ? '' : 'checked'}><span>${l}</span></label>`).join('')}</div>`;
        bvRoot.append(menu);

        function sync() {
            bvColumns.forEach(([k]) => {
                const hidden = hiddenCols.has(k);
                bvRoot.classList.toggle(`bv-hide-${k}`, hidden);
                const cb = menu.querySelector(`[data-bv-col-toggle="${k}"]`);
                if (cb) cb.checked = !hidden;
            });
            try { localStorage.setItem(storageKey, JSON.stringify([...hiddenCols])); } catch (_) {}
        }
        sync();

        colBtn.addEventListener('click', () => {
            if (menu.matches(':popover-open')) { menu.hidePopover(); return; }
            if (performance.now() - (menu._closedAt || 0) < 150) return;
            menu.showPopover();
            const r = colBtn.getBoundingClientRect();
            menu.style.left = Math.max(8, Math.min(r.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = Math.max(8, r.bottom + 8) + 'px';
        });
        menu.addEventListener('toggle', e => {
            if (e.newState === 'closed') menu._closedAt = performance.now();
            colBtn.setAttribute('aria-expanded', String(e.newState === 'open'));
        });
        menu.addEventListener('change', e => {
            const key = e.target?.dataset?.bvColToggle;
            if (!key) return;
            e.target.checked ? hiddenCols.delete(key) : hiddenCols.add(key);
            sync();
        });
        menu.querySelector('.sms-columns-reset')?.addEventListener('click', () => {
            hiddenCols = new Set(defaultHidden);
            sync();
        });
        bvRoot.addEventListener('scroll', e => {
            if (!menu.contains(e.target) && menu.matches(':popover-open')) menu.hidePopover();
        }, true);
    })();

    function openEditModel(itemID){
        var loaderSpinner = 'global-loaderSpinner';
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        document.querySelector('.'+loaderSpinner).innerHTML = '<div class="spinner-border spinner-border-md text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-info-byID", csrf_token: csrf_token_default, ItemID: itemID},
            dataType: 'json',
            success: function (response) {
                document.querySelector('.'+loaderSpinner).innerHTML = '';
                bvSyncCsrf(response.csrf_token);

                if (response.status === 'true') {
                    const modal = document.getElementById("modal-editItem");
                    modal.querySelector('input[name="itemID"]').value = itemID || '';

                    const sender_key = modal.querySelector('select[name="sender_key"]');
                    sender_key.value = response.sender_key || '';
                    sender_key.dispatchEvent(new Event('change'));

                    const payment_type = modal.querySelector('select[name="payment-type"]');
                    payment_type.value = response.type || '';
                    payment_type.dispatchEvent(new Event('change'));

                    const simslot = modal.querySelector('select[name="simslot"]');
                    simslot.value = response.simslot || '';
                    simslot.dispatchEvent(new Event('change'));

                    modal.querySelector('input[name="current-balance"]').value = response.current_balance || '';
                    const toggle = modal.querySelector('input[name="balance-verification-enabled"]');
                    if (toggle) toggle.checked = (response.istatus === 'active');

                    $('#modal-editItem').modal('show');
                } else {
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                }
            },
            error: function () {
                document.querySelector('.'+loaderSpinner).innerHTML = '';
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    }

    function paymentChangedCreate(select){
        const opt = select.options[select.selectedIndex];
        const modal = document.getElementById("modal-createItem");
        modal.querySelector('.payment-method-currency').innerHTML = opt?.dataset.currency || 'BDT';
        if (opt?.dataset.defaultType) {
            modal.querySelector('select[name="payment-type"]').value = opt.dataset.defaultType;
        }
    }

    function paymentChangedCreate2(select){
        const opt = select.options[select.selectedIndex];
        const modal = document.getElementById("modal-editItem");
        modal.querySelector('.payment-method-currency').innerHTML = opt?.dataset.currency || 'BDT';
        if (opt?.dataset.defaultType) {
            modal.querySelector('select[name="payment-type"]').value = opt.dataset.defaultType;
        }
    }

    function submitCreateBalanceVerification(createAnother, triggerBtn) {
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        const modal = document.getElementById("modal-createItem");
        var sender_key = modal.querySelector('select[name="sender_key"]').value;
        var payment_type = modal.querySelector('select[name="payment-type"]').value;
        var simslot = modal.querySelector('select[name="simslot"]').value;
        var current_balance = modal.querySelector('input[name="current-balance"]').value;
        var toggle = modal.querySelector('input[name="balance-verification-enabled"]');
        var balance_verification_status = toggle && toggle.checked ? 'active' : 'inactive';

        if(sender_key == "" || payment_type == "" || simslot == "" || current_balance == ""){
            createToast({
                title: 'Incomplete Information',
                description: 'Please fill in all required fields before proceeding.',
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                timeout: 6000,
                top: 70
            });
            return;
        }

        var origHtml = triggerBtn.innerHTML;
        triggerBtn.disabled = true;
        triggerBtn.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-create", csrf_token: csrf_token_default, d_id: "<?php echo $d_id?>", sender_key: sender_key, payment_type: payment_type, simslot: simslot, current_balance: current_balance, balance_verification_status: balance_verification_status},
            dataType: 'json',
            success: function (response) {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = origHtml;
                bvSyncCsrf(response.csrf_token);

                if (response.status === 'true') {
                    modal.querySelector('input[name="current-balance"]').value = '0';
                    modal.querySelectorAll('select').forEach(select => { select.selectedIndex = 0; });
                    modal.querySelector('.payment-method-currency').innerHTML = 'BDT';
                    if (toggle) toggle.checked = true;
                    if (!createAnother) closeAllBootstrapModals();

                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                    load_data_list(1);
                } else {
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                }
            },
            error: function () {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = origHtml;
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    }

    $('.modal-createItem-btn').click(function () { submitCreateBalanceVerification(false, this); });
    $('.modal-createAnother-btn').click(function () { submitCreateBalanceVerification(true, this); });

    $('.modal-editItem-btn').click(function () {
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        const modal = document.getElementById("modal-editItem");
        var itemID = modal.querySelector('input[name="itemID"]').value;
        var sender_key = modal.querySelector('select[name="sender_key"]').value;
        var payment_type = modal.querySelector('select[name="payment-type"]').value;
        var simslot = modal.querySelector('select[name="simslot"]').value;
        var current_balance = modal.querySelector('input[name="current-balance"]').value;
        var toggle = modal.querySelector('input[name="balance-verification-enabled"]');
        var balance_verification_status = toggle && toggle.checked ? 'active' : 'inactive';

        if(sender_key == "" || payment_type == "" || simslot == "" || current_balance == ""){
            createToast({
                title: 'Incomplete Information',
                description: 'Please fill in all required fields before proceeding.',
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                timeout: 6000,
                top: 70
            });
            return;
        }

        var btnEl = this;
        var btn = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "balance-verification-update", csrf_token: csrf_token_default, d_id: "<?php echo $d_id?>", itemID: itemID, sender_key: sender_key, payment_type: payment_type, simslot: simslot, current_balance: current_balance, balance_verification_status: balance_verification_status},
            dataType: 'json',
            success: function (response) {
                btnEl.disabled = false;
                btnEl.innerHTML = btn;
                bvSyncCsrf(response.csrf_token);

                if (response.status === 'true') {
                    closeAllBootstrapModals();
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                    load_data_list(1);
                } else {
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                }
            },
            error: function () {
                btnEl.disabled = false;
                btnEl.innerHTML = btn;
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    });
</script>
