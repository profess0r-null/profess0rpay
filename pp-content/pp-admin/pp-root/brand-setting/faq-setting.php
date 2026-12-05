<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$faqPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$faqRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($faqPerm, 'brand_settings', $faqRole) || !hasPermission($faqPerm, 'faq_settings', 'view', $faqRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$allowCreate = hasPermission($faqPerm, 'faq_settings', 'create', $faqRole);
$allowEdit   = hasPermission($faqPerm, 'faq_settings', 'edit', $faqRole);
$allowDelete = hasPermission($faqPerm, 'faq_settings', 'delete', $faqRole);
?>
<style>
<?php
$faqStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#faq-workspace', '#faq-summary', '#faq-pagination', '#faq-filter-count'],
    $faqStyles
);
?>
.faq-head{padding:0 12px}
.faq-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.faq-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.faq-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.faq-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.faq-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}
.faq-btn-primary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(37,99,235,.22);transition:background .15s}
.faq-btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.faq-btn-secondary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s}
.faq-btn-secondary:hover{background:#f4f4f5;border-color:#d4d4d8}
.faq-btn-danger{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #dc2626;background:#dc2626;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer}
.faq-btn-danger:hover{background:#b91c1c;border-color:#b91c1c}
.faq-btn-primary svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}

#faq-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#faq-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#faq-workspace .sms-panel{width:100%;flex:1 1 auto}
#faq-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#faq-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#faq-workspace .faq-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#faq-workspace .faq-toolbar-right{display:flex;align-items:center;gap:12px;margin-left:auto}
#faq-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;cursor:pointer}
#faq-workspace .bulk-action:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#faq-workspace #faq-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#faq-workspace table{width:100%;margin:0;min-width:0}
#faq-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 14px}
#faq-workspace table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:14px 14px}
#faq-workspace table tbody tr{height:auto}
#faq-workspace .sms-check{padding-left:20px!important;padding-right:6px!important}
#faq-workspace .sms-action-cell{padding-right:20px!important;text-align:right}
#faq-workspace .sms-search input{box-shadow:none}

#faq-workspace .faq-item-title{font-size:14.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);line-height:1.35;margin-bottom:2px}
#faq-workspace .faq-item-desc{font-size:13px;color:var(--pp-dark-muted,#71717a);max-width:460px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#faq-workspace .faq-date{font-size:13.5px;color:#71717a;font-variant-numeric:tabular-nums;white-space:nowrap}
#faq-workspace .faq-status{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;font-size:12.5px;font-weight:600;white-space:nowrap;border:1px solid transparent}
#faq-workspace .faq-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#faq-workspace .faq-status.active{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#faq-workspace .faq-status.inactive{background:#fff1f2;border-color:#fecdd3;color:#be123c}

#faq-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:14px;white-space:nowrap}
#faq-workspace .sms-inline-actions .sms-link{font-size:13.5px;display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#faq-workspace .sms-inline-actions .sms-link:hover{color:#1d4ed8}
#faq-workspace .sms-inline-actions .sms-link.danger{color:#dc2626}
#faq-workspace .sms-inline-actions .sms-link.danger:hover{color:#b91c1c}
#faq-workspace .sms-inline-actions .sms-link svg{width:17px;height:17px;fill:currentColor;stroke:none}
#faq-workspace .sms-columns-menu{z-index:1060}
#faq-workspace .sms-footer{border-radius:0 0 12px 12px}
#faq-workspace #faq-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#faq-workspace #faq-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#faq-workspace #faq-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#faq-workspace #faq-pagination .disabled{opacity:.55;pointer-events:none}

#faq-workspace.faq-hide-created [data-column="created"],
#faq-workspace.faq-hide-status [data-column="status"]{display:none}

/* Native Cobalt Dialogs */
.faq-dialog{border:1px solid #e4e4e7;border-radius:14px;padding:0;width:min(620px,calc(100vw - 28px));background:#fff;color:#09090b;box-shadow:0 20px 50px rgba(0,0,0,.18)}
.faq-dialog.sm{width:min(440px,calc(100vw - 28px))}
.faq-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
.faq-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.faq-dialog-title{font-size:16px;font-weight:700;margin:0;color:#09090b}
.faq-dialog-close{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.faq-dialog-close:hover{background:#f4f4f5;color:#09090b}
.faq-dialog-body{padding:18px 20px}
.faq-dialog-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#fafafa;border-radius:0 0 14px 14px}
.faq-label{display:block;font-size:13.5px;font-weight:600;color:#18181b;margin-bottom:6px}
.faq-label .req{color:#dc2626;margin-left:2px}
.faq-dialog .form-control,.faq-dialog .form-select{border:1px solid #e4e4e7;border-radius:8px;font-size:14px;box-shadow:none}
.faq-dialog input.form-control,.faq-dialog .form-select{height:40px}
.faq-dialog textarea.form-control{min-height:140px;line-height:1.55;padding:10px 12px}
.faq-dialog .form-control:focus,.faq-dialog .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.faq-radio-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.faq-radio-card{position:relative;display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border:1px solid #e4e4e7;border-radius:10px;cursor:pointer;transition:border-color .15s,background .15s}
.faq-radio-card:has(input:checked){border-color:#2563eb;background:#eff6ff}
.faq-radio-card input{margin-top:3px;accent-color:#2563eb}
.faq-radio-title{display:block;font-size:13.5px;font-weight:600;color:#09090b}
.faq-radio-desc{display:block;font-size:12px;color:#71717a;line-height:1.4;margin-top:2px}

[data-bs-theme="dark"] .faq-title,[data-bs-theme="dark"] #faq-workspace .faq-item-title{color:#f4f4f5}
[data-bs-theme="dark"] .faq-btn-secondary{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #faq-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #faq-workspace .faq-status.active{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #faq-workspace .faq-status.inactive{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
[data-bs-theme="dark"] .faq-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .faq-dialog-head,[data-bs-theme="dark"] .faq-dialog-foot{border-color:#27272a}
[data-bs-theme="dark"] .faq-dialog-foot{background:#111114}
[data-bs-theme="dark"] .faq-dialog-title,[data-bs-theme="dark"] .faq-label,[data-bs-theme="dark"] .faq-radio-title{color:#f4f4f5}
[data-bs-theme="dark"] .faq-dialog .form-control,[data-bs-theme="dark"] .faq-dialog .form-select{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .faq-radio-card{border-color:#27272a;background:#111114}
[data-bs-theme="dark"] .faq-radio-card:has(input:checked){border-color:#3b82f6;background:rgba(37,99,235,.14)}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl faq-head" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="faq-crumb">
                    <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span>FAQ Settings</span>
                </div>
                <h2 class="faq-title">FAQ Settings</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="d-flex align-items-center gap-2">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="faq-btn-primary" id="faq-btn-open-create">
                        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Create FAQ</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="faq-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="faqStatusTabs" role="tablist" aria-label="FAQ status">
            <button type="button" role="tab" data-status="" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All FAQs
            </button>
            <button type="button" role="tab" data-status="active" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                Active
            </button>
            <button type="button" role="tab" data-status="inactive" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd"/></svg>
                Inactive
            </button>
        </div>

        <div class="sms-panel">
            <div class="sms-filter-strip">
                <button type="button" class="sms-filter-icon" data-bs-toggle="offcanvas" data-bs-target="#faqFilterDrawer" aria-controls="faqFilterDrawer" title="Filters" aria-label="Filter FAQs">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                    <span id="faq-filter-count">0</span>
                </button>
            </div>

            <div class="sms-toolbar">
                <div class="faq-toolbar-left">
                    <button type="button" class="bulk-action d-none" id="faq-bulk-open">
                        <span>Bulk Actions</span>
                        <span id="faq-bulk-count">(0)</span>
                    </button>
                </div>
                <div class="faq-toolbar-right">
                    <label class="sms-search">
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                        <input type="search" class="search_input" id="faq-search" placeholder="Search FAQs..." autocomplete="off">
                    </label>
                    <div class="sms-tools">
                        <button type="button" class="sms-column-icon" id="faq-columns-toggle" aria-expanded="false" aria-controls="faq-columns-menu" aria-label="Toggle columns" title="Columns">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive sms-table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" id="faq-select-all" type="checkbox" aria-label="Select all FAQs"></th>
                            <th>FAQ</th>
                            <th data-column="created">Created Date</th>
                            <th data-column="status">Status</th>
                            <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="table-data-list" id="faq-tbody"></tbody>
                </table>
            </div>

            <div class="sms-footer">
                <p class="m-0 table-data-list-entries" id="faq-summary" aria-live="polite"></p>
                <label class="sms-per-page">Per page <select class="show_limit" id="faq-per-page"><option value="8" selected>8</option><option value="15">15</option><option value="25">25</option><option value="50">50</option></select></label>
                <div class="table-data-list-pagination" id="faq-pagination"></div>
            </div>
        </div>
    </div>

    <div id="faq-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="faq-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="faqFilterDrawer" aria-labelledby="faqFilterDrawerLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold" id="faqFilterDrawerLabel">Filter FAQs</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-3">
        <div>
            <label class="faq-label" for="filter-status">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div>
            <label class="faq-label" for="filter-created-from">Created From</label>
            <input type="date" class="form-control" id="filter-created-from">
        </div>
        <div>
            <label class="faq-label" for="filter-created-until">Created Until</label>
            <input type="date" class="form-control" id="filter-created-until">
        </div>
        <div class="mt-auto d-flex gap-2 pt-3 border-top">
            <button type="button" class="faq-btn-secondary flex-fill justify-content-center" id="faq-filter-reset">Reset</button>
            <button type="button" class="faq-btn-primary flex-fill justify-content-center" id="faq-filter-apply" data-bs-dismiss="offcanvas">Apply Filters</button>
        </div>
    </div>
</div>

<dialog id="faq-create-dialog" class="faq-dialog" aria-labelledby="faq-create-title">
    <div class="faq-dialog-head">
        <h3 class="faq-dialog-title" id="faq-create-title">Create New FAQ</h3>
        <button type="button" class="faq-dialog-close" data-close-dialog="faq-create-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="faq-dialog-body">
        <div class="mb-3">
            <label class="faq-label" for="faq-create-title-inp">Question / Title <span class="req">*</span></label>
            <input type="text" class="form-control" id="faq-create-title-inp" placeholder="e.g. How long does payment verification take?">
        </div>
        <div class="mb-3">
            <label class="faq-label" for="faq-create-desc-inp">Answer / Description <span class="req">*</span></label>
            <textarea class="form-control" id="faq-create-desc-inp" placeholder="Write a clear answer visible on the checkout page..."></textarea>
        </div>
        <div>
            <label class="faq-label">Visibility Status <span class="req">*</span></label>
            <div class="faq-radio-grid">
                <label class="faq-radio-card">
                    <input type="radio" name="faq-create-status" value="active" checked>
                    <span>
                        <span class="faq-radio-title">Active</span>
                        <span class="faq-radio-desc">Visible on the checkout page.</span>
                    </span>
                </label>
                <label class="faq-radio-card">
                    <input type="radio" name="faq-create-status" value="inactive">
                    <span>
                        <span class="faq-radio-title">Inactive</span>
                        <span class="faq-radio-desc">Hidden from checkout page.</span>
                    </span>
                </label>
            </div>
        </div>
    </div>
    <div class="faq-dialog-foot">
        <button type="button" class="faq-btn-secondary" data-close-dialog="faq-create-dialog">Cancel</button>
        <button type="button" class="faq-btn-primary" id="faq-create-submit">Create FAQ</button>
    </div>
</dialog>

<dialog id="faq-edit-dialog" class="faq-dialog" aria-labelledby="faq-edit-title">
    <div class="faq-dialog-head">
        <h3 class="faq-dialog-title" id="faq-edit-title">Edit FAQ</h3>
        <button type="button" class="faq-dialog-close" data-close-dialog="faq-edit-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="faq-dialog-body">
        <input type="hidden" id="faq-edit-id">
        <div class="mb-3">
            <label class="faq-label" for="faq-edit-title-inp">Question / Title <span class="req">*</span></label>
            <input type="text" class="form-control" id="faq-edit-title-inp" placeholder="FAQ Title">
        </div>
        <div class="mb-3">
            <label class="faq-label" for="faq-edit-desc-inp">Answer / Description <span class="req">*</span></label>
            <textarea class="form-control" id="faq-edit-desc-inp" placeholder="FAQ Description"></textarea>
        </div>
        <div>
            <label class="faq-label">Visibility Status <span class="req">*</span></label>
            <div class="faq-radio-grid">
                <label class="faq-radio-card">
                    <input type="radio" name="faq-edit-status" value="active" checked>
                    <span>
                        <span class="faq-radio-title">Active</span>
                        <span class="faq-radio-desc">Visible on the checkout page.</span>
                    </span>
                </label>
                <label class="faq-radio-card">
                    <input type="radio" name="faq-edit-status" value="inactive">
                    <span>
                        <span class="faq-radio-title">Inactive</span>
                        <span class="faq-radio-desc">Hidden from checkout page.</span>
                    </span>
                </label>
            </div>
        </div>
    </div>
    <div class="faq-dialog-foot">
        <button type="button" class="faq-btn-secondary" data-close-dialog="faq-edit-dialog">Cancel</button>
        <button type="button" class="faq-btn-primary" id="faq-edit-submit">Save Changes</button>
    </div>
</dialog>

<dialog id="faq-bulk-dialog" class="faq-dialog sm" aria-labelledby="faq-bulk-title">
    <div class="faq-dialog-head">
        <h3 class="faq-dialog-title" id="faq-bulk-title">Bulk Action</h3>
        <button type="button" class="faq-dialog-close" data-close-dialog="faq-bulk-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="faq-dialog-body">
        <label class="faq-label" for="faq-bulk-select">Select Action <span class="req">*</span></label>
        <select class="form-select" id="faq-bulk-select">
            <option value="">Choose an action...</option>
            <?php if ($allowDelete): ?><option value="deleted">Delete Selected</option><?php endif; ?>
            <?php if ($allowEdit): ?><option value="activated">Activate Selected</option><?php endif; ?>
            <?php if ($allowEdit): ?><option value="inactivated">Deactivate Selected</option><?php endif; ?>
        </select>
    </div>
    <div class="faq-dialog-foot">
        <button type="button" class="faq-btn-secondary" data-close-dialog="faq-bulk-dialog">Cancel</button>
        <button type="button" class="faq-btn-primary" id="faq-bulk-confirm">Apply Action</button>
    </div>
</dialog>

<dialog id="faq-delete-dialog" class="faq-dialog sm" aria-labelledby="faq-delete-title">
    <div class="faq-dialog-head">
        <h3 class="faq-dialog-title" id="faq-delete-title">Delete FAQ</h3>
        <button type="button" class="faq-dialog-close" data-close-dialog="faq-delete-dialog" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="faq-dialog-body">
        <p style="margin:0;font-size:14px;color:var(--pp-dark-muted,#52525b);line-height:1.55;">Are you sure you want to delete this FAQ? This action cannot be undone.</p>
    </div>
    <div class="faq-dialog-foot">
        <button type="button" class="faq-btn-secondary" data-close-dialog="faq-delete-dialog">Cancel</button>
        <button type="button" class="faq-btn-danger" id="faq-delete-confirm">Delete</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var ALLOW_EDIT = <?= $allowEdit ? 'true' : 'false' ?>;
    var ALLOW_DELETE = <?= $allowDelete ? 'true' : 'false' ?>;
    var currentPage = 1;
    var searchTimer = null;
    var pendingDeleteId = null;

    $(document).off('.faqPage');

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

    function updateFilterBadge() {
        var count = 0;
        if ($('#filter-status').val()) count++;
        if ($('#filter-created-from').val()) count++;
        if ($('#filter-created-until').val()) count++;
        var badge = document.getElementById('faq-filter-count');
        if (badge) { badge.textContent = String(count); badge.classList.toggle('has-active', count > 0); }
    }

    function updateSelection() {
        var checked = document.querySelectorAll('#faq-workspace .rowCheckbox:checked');
        var all = document.querySelectorAll('#faq-workspace .rowCheckbox');
        var selAll = document.getElementById('faq-select-all');
        if (selAll) selAll.checked = all.length > 0 && checked.length === all.length;
        var bulkBtn = document.getElementById('faq-bulk-open');
        var bulkCnt = document.getElementById('faq-bulk-count');
        if (bulkCnt) bulkCnt.textContent = '(' + checked.length + ')';
        if (bulkBtn) bulkBtn.classList.toggle('d-none', checked.length === 0);
    }

    function positionMenu(btn, menu) {
        var rect = btn.getBoundingClientRect();
        menu.style.top = Math.min(rect.bottom + 8, window.innerHeight - 180) + 'px';
        menu.style.left = Math.max(12, Math.min(rect.right - 236, window.innerWidth - 248)) + 'px';
    }

    function loadList(page) {
        currentPage = page || 1;
        updateFilterBadge();
        var tbody = document.getElementById('faq-tbody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted" style="padding:44px 16px;"><div class="spinner-border text-primary" role="status"></div></td></tr>';

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: {
                action: 'faq-list',
                csrf_token: getCsrf(),
                search_input: $('#faq-search').val() || '',
                show_limit: $('#faq-per-page').val() || '8',
                page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    var html = '';
                    res.response.forEach(function (item) {
                        var st = (item.status || '').toLowerCase();
                        var stClass = st === 'active' ? 'active' : 'inactive';
                        var stLabel = st ? st.charAt(0).toUpperCase() + st.slice(1) : 'Unknown';
                        var actions = '';
                        if (ALLOW_EDIT) {
                            actions += '<button type="button" class="sms-link faq-edit-one" data-id="' + esc(item.id) + '">' +
                                '<svg viewBox="0 0 20 20"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>' +
                                'Edit</button>';
                        }
                        if (ALLOW_DELETE) {
                            actions += '<button type="button" class="sms-link danger faq-del-one" data-id="' + esc(item.id) + '">' +
                                '<svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>' +
                                'Delete</button>';
                        }
                        html += '<tr data-id="' + esc(item.id) + '">' +
                            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select FAQ"></td>' +
                            '<td><div class="faq-item-title">' + esc(item.title) + '</div><div class="faq-item-desc">' + esc(item.description) + '</div></td>' +
                            '<td data-column="created"><span class="faq-date">' + esc(item.created_date) + '</span></td>' +
                            '<td data-column="status"><span class="faq-status ' + stClass + '">' + esc(stLabel) + '</span></td>' +
                            '<td class="sms-action-cell"><div class="sms-inline-actions">' + actions + '</div></td>' +
                        '</tr>';
                    });
                    tbody.innerHTML = html;
                    $('#faq-summary').html(res.datatableInfo || '');
                    $('#faq-pagination').html(res.pagination || '');
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" class="sms-empty"><strong>' + esc((res && res.title) || 'Nothing Here Yet') + '</strong><p>' + esc((res && res.message) || 'No data is available at the moment.') + '</p></td></tr>';
                    $('#faq-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    $('#faq-pagination').html('');
                }
                updateSelection();
            },
            error: function () { toast('error'); }
        });
    }

    $(document).on('click.faqPage', '[data-close-dialog]', function () {
        var dlg = document.getElementById(this.getAttribute('data-close-dialog'));
        if (dlg && dlg.open) dlg.close();
    });

    $(document).on('click.faqPage', '#faqStatusTabs button[role="tab"]', function () {
        var st = this.getAttribute('data-status') || '';
        $('#faqStatusTabs button[role="tab"]').attr('aria-pressed', 'false');
        this.setAttribute('aria-pressed', 'true');
        $('#filter-status').val(st);
        loadList(1);
    });

    $(document).on('click.faqPage', '#faq-filter-apply', function () {
        var st = $('#filter-status').val() || '';
        $('#faqStatusTabs button[role="tab"]').each(function () {
            this.setAttribute('aria-pressed', (this.getAttribute('data-status') || '') === st ? 'true' : 'false');
        });
        loadList(1);
    });
    $(document).on('click.faqPage', '#faq-filter-reset', function () {
        $('#filter-status').val(''); $('#filter-created-from').val(''); $('#filter-created-until').val('');
        $('#faqStatusTabs button[role="tab"]').attr('aria-pressed', 'false').first().attr('aria-pressed', 'true');
        loadList(1);
    });

    $(document).on('change.faqPage', '#faq-select-all', function () {
        var checked = this.checked;
        document.querySelectorAll('#faq-workspace .rowCheckbox').forEach(function (cb) { cb.checked = checked; });
        updateSelection();
    });
    $(document).on('change.faqPage', '#faq-workspace .rowCheckbox', updateSelection);

    $(document).on('click.faqPage', '#faq-btn-open-create', function () {
        document.getElementById('faq-create-title-inp').value = '';
        document.getElementById('faq-create-desc-inp').value = '';
        var r = document.querySelector('input[name="faq-create-status"][value="active"]');
        if (r) r.checked = true;
        var dlg = document.getElementById('faq-create-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });

    $(document).on('click.faqPage', '#faq-create-submit', function () {
        var title = document.getElementById('faq-create-title-inp').value.trim();
        var desc  = document.getElementById('faq-create-desc-inp').value.trim();
        var stEl  = document.querySelector('input[name="faq-create-status"]:checked');
        var st    = stEl ? stEl.value : '';
        if (!title || !desc || !st) { toast('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.'); return; }
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Creating...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'faq-create', csrf_token: getCsrf(), faq_title: title, faq_description: desc, faq_status: st },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('faq-create-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(1); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    $(document).on('click.faqPage', '#faq-workspace .faq-edit-one', function () {
        var id = this.getAttribute('data-id');
        var spinner = document.querySelector('.global-loaderSpinner');
        if (spinner) spinner.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"></div>';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'faq-info-byID', csrf_token: getCsrf(), ItemID: id },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true') {
                    document.getElementById('faq-edit-id').value = id || '';
                    document.getElementById('faq-edit-title-inp').value = res.title || '';
                    document.getElementById('faq-edit-desc-inp').value = res.description || '';
                    document.querySelectorAll('input[name="faq-edit-status"]').forEach(function (r) { r.checked = r.value === res.fstatus; });
                    var dlg = document.getElementById('faq-edit-dialog');
                    if (dlg && dlg.showModal) dlg.showModal();
                } else { toast('error', res && res.title, res && res.message); }
            },
            error: function () { toast('error'); },
            complete: function () { if (spinner) spinner.innerHTML = ''; }
        });
    });

    $(document).on('click.faqPage', '#faq-edit-submit', function () {
        var id    = document.getElementById('faq-edit-id').value.trim();
        var title = document.getElementById('faq-edit-title-inp').value.trim();
        var desc  = document.getElementById('faq-edit-desc-inp').value.trim();
        var stEl  = document.querySelector('input[name="faq-edit-status"]:checked');
        var st    = stEl ? stEl.value : '';
        if (!id || !title || !desc || !st) { toast('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.'); return; }
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'faq-edit', csrf_token: getCsrf(), faq_id: id, faq_title: title, faq_description: desc, faq_status: st },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('faq-edit-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(currentPage); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    $(document).on('click.faqPage', '#faq-workspace .faq-del-one', function () {
        pendingDeleteId = this.getAttribute('data-id');
        var dlg = document.getElementById('faq-delete-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('click.faqPage', '#faq-delete-confirm', function () {
        if (!pendingDeleteId) return;
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Deleting...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'faq-delete', csrf_token: getCsrf(), ItemID: pendingDeleteId },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('faq-delete-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(currentPage); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; pendingDeleteId = null; }
        });
    });

    $(document).on('click.faqPage', '#faq-bulk-open', function () {
        document.getElementById('faq-bulk-select').selectedIndex = 0;
        var dlg = document.getElementById('faq-bulk-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });
    $(document).on('click.faqPage', '#faq-bulk-confirm', function () {
        var actionID = document.getElementById('faq-bulk-select').value;
        if (!actionID) { toast('error', 'Action Required', 'Please select a bulk action to proceed.'); return; }
        var selectedRows = Array.from(document.querySelectorAll('#faq-workspace .rowCheckbox:checked')).map(function (cb) {
            return cb.closest('tr').dataset.id;
        });
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Applying...';
        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: { action: 'faq-bulk-action', csrf_token: getCsrf(), actionID: actionID, selected_ids: JSON.stringify(selectedRows) },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                var dlg = document.getElementById('faq-bulk-dialog');
                if (dlg && dlg.open) dlg.close();
                if (res && res.status === 'true') { toast('success', res.title, res.message); loadList(1); }
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    $(document).on('input.faqPage', '#faq-search', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadList(1); }, 300);
    });
    $(document).on('change.faqPage', '#faq-per-page', function () { loadList(1); });
    $(document).on('click.faqPage', '#faq-pagination button[data-page]', function () {
        var p = parseInt($(this).data('page'), 10);
        if (p) loadList(p);
    });
    $(document).on('click.faqPage', '#faq-columns-toggle', function (e) {
        e.stopPropagation();
        var menu = document.getElementById('faq-columns-menu');
        var opening = menu.hidden;
        if (opening) positionMenu(this, menu);
        menu.hidden = !opening;
        this.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });
    $(document).on('change.faqPage', '#faq-columns-menu input[data-col-toggle]', function () {
        document.getElementById('faq-workspace').classList.toggle('faq-hide-' + this.getAttribute('data-col-toggle'), !this.checked);
    });
    $(document).on('click.faqPage', '#faq-columns-reset', function () {
        document.querySelectorAll('#faq-columns-menu input[data-col-toggle]').forEach(function (cb) {
            cb.checked = true;
            document.getElementById('faq-workspace').classList.remove('faq-hide-' + cb.getAttribute('data-col-toggle'));
        });
    });
    $(document).on('click.faqPage', function (e) {
        var menu = document.getElementById('faq-columns-menu');
        if (menu && !menu.hidden && !e.target.closest('#faq-columns-menu') && !e.target.closest('#faq-columns-toggle')) {
            menu.hidden = true;
            $('#faq-columns-toggle').attr('aria-expanded', 'false');
        }
    });

    loadList(1);
})(jQuery);
</script>
