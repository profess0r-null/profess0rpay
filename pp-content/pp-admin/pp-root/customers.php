<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $custPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $custUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($custPermData, 'customers', $custUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($custPermData, 'customers', 'create', $custUserRole);
    $allowEdit   = hasPermission($custPermData, 'customers', 'edit',   $custUserRole);
    $allowDelete = hasPermission($custPermData, 'customers', 'delete', $custUserRole);
?>

<style>
<?php
$custStyles = file_get_contents(__DIR__ . '/sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#cust-workspace', '#cust-summary', '#cust-pagination', '#cust-filter-count'],
    $custStyles
);
?>
#cust-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#cust-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#cust-workspace .sms-tabs{margin-inline:auto;margin-bottom:18px;width:fit-content;max-width:100%}
#cust-workspace .sms-panel{width:100%;flex:1 1 auto}
#cust-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#cust-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#cust-workspace .cust-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#cust-workspace .cust-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#cust-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#cust-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
#cust-workspace .cust-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#cust-workspace #cust-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#cust-workspace #cust-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#cust-workspace table{width:100%;margin:0;min-width:0}
#cust-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#cust-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#cust-workspace table tbody tr{height:auto}
#cust-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#cust-workspace .sms-action-cell{padding-right:18px!important}
#cust-workspace .sms-search input{box-shadow:none}
#cust-workspace .cust-user-wrap{display:flex;align-items:center;gap:10px;min-width:170px}
#cust-workspace .cust-avatar{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:13px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none}
#cust-workspace .cust-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#cust-workspace .cust-email{font-size:13px;color:var(--tblr-secondary,#667382);line-height:1.35}
#cust-workspace .cust-mobile{font-size:14.5px;font-weight:500;color:var(--pp-dark-ink, #18181b);font-variant-numeric:tabular-nums}
#cust-workspace .cust-date{font-size:14px;color:var(--tblr-secondary,#667382);font-variant-numeric:tabular-nums}
#cust-workspace .cust-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:13px;font-weight:600;border:1px solid transparent}
#cust-workspace .cust-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#cust-workspace .cust-status.active{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#cust-workspace .cust-status.suspend{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#cust-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#cust-workspace .sms-inline-actions .sms-link{font-size:14px}
#cust-workspace .sms-columns-menu{z-index:1060}
#cust-workspace .sms-footer{border-radius:0 0 12px 12px}
#cust-workspace #cust-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#cust-workspace #cust-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#cust-workspace #cust-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#cust-workspace #cust-pagination .disabled{opacity:.55;pointer-events:none}
#cust-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#cust-workspace .sms-button.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#cust-workspace .sms-button.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#cust-workspace.cust-hide-mobile [data-column="mobile"],
#cust-workspace.cust-hide-created [data-column="created"],
#cust-workspace.cust-hide-status [data-column="status"]{display:none}

/* Modals (Bulk, Create, Edit) */
.cust-modal .modal-dialog{max-width:440px}
.cust-modal.cust-form-modal .modal-dialog{max-width:580px}
.cust-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.cust-modal .modal-header{padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);display:flex;align-items:center;justify-content:space-between;gap:12px}
.cust-modal .cm-head-left{display:flex;align-items:center;gap:11px}
.cust-modal .cm-head-icon{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
.cust-modal .cm-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.cust-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.cust-modal .modal-body{padding:20px 22px;background:var(--pp-dark-surface, #fff)}
.cust-modal .modal-footer{padding:13px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:space-between;gap:10px}
.cust-modal .cm-sub{margin:0 0 12px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
.cust-modal .cm-label{display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
.cust-modal .cm-input,.cust-modal .cm-textarea{width:100%;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #09090b);font-size:14px;transition:border-color .15s,box-shadow .15s}
.cust-modal .cm-input{height:38px;padding:0 12px}
.cust-modal .cm-textarea{padding:9px 12px;resize:vertical;min-height:84px}
.cust-modal .cm-input:hover,.cust-modal .cm-textarea:hover{border-color:var(--pp-dark-line-strong, #d4d4d8)}
.cust-modal .cm-input:focus,.cust-modal .cm-textarea:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.cust-modal .cm-list{display:flex;flex-direction:column;gap:8px}
.cust-modal .cm-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.cust-modal .cm-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.cust-modal .cm-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.cust-modal .cm-option.is-selected{border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.cust-modal .cm-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.cust-modal .cm-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
.cust-modal .cm-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.cust-modal .cm-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
.cust-modal .cm-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
.cust-modal .cm-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
.cust-modal .cm-opt-body{flex:1;min-width:0}
.cust-modal .cm-title{display:block;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);line-height:1.3}
.cust-modal .cm-desc{display:block;font-size:12.5px;color:var(--pp-dark-muted, #71717a);line-height:1.35;margin-top:2px}
.cust-modal .cm-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #fff);flex:none}
.cust-modal .cm-option.is-selected .cm-check{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3px #fff}
.cust-modal .cm-option.is-selected.is-danger .cm-check{border-color:#dc2626;background:#dc2626}
.cust-modal .cm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
.cust-modal .cm-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
.cust-modal .cm-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
.cust-modal .cm-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
.cust-modal .cm-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
.cust-modal .cm-btn:disabled{opacity:.65;cursor:not-allowed}

@media (max-width: 576px) {
    .cust-modal .cm-grid-2{grid-template-columns:1fr}
}

[data-bs-theme="dark"] #cust-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #cust-workspace .cust-mobile{color:#e4e4e7}
[data-bs-theme="dark"] #cust-workspace .cust-avatar{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] .cust-modal .modal-content,[data-bs-theme="dark"] .cust-modal .modal-header,[data-bs-theme="dark"] .cust-modal .modal-body,[data-bs-theme="dark"] .cust-modal .cm-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .cust-modal .modal-title,[data-bs-theme="dark"] .cust-modal .cm-title,[data-bs-theme="dark"] .cust-modal .cm-label{color:#f4f4f5}
[data-bs-theme="dark"] .cust-modal .cm-sub,[data-bs-theme="dark"] .cust-modal .cm-desc{color:#a1a1aa}
[data-bs-theme="dark"] .cust-modal .cm-input,[data-bs-theme="dark"] .cust-modal .cm-textarea{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cust-modal .modal-footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .cust-modal .cm-btn{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cust-modal .cm-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .cust-modal .cm-head-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Customers</span></div>
                <h2 class="page-title">Customers</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="btn btn-primary" data-bs-target="#modal-createItem" data-bs-toggle="modal" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;height:38px;padding:0 15px;display:inline-flex;align-items:center;gap:6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Create Customer
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="cust-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Customer source">
            <button type="button" role="tab" data-type="all" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All
            </button>
            <button type="button" role="tab" data-type="manual" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z"/></svg>
                Manual
            </button>
            <button type="button" role="tab" data-type="checkout" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M6 5v1H4.667a1.75 1.75 0 0 0-1.743 1.598l-.826 9.5A1.75 1.75 0 0 0 3.84 19H16.16a1.75 1.75 0 0 0 1.743-1.902l-.826-9.5A1.75 1.75 0 0 0 15.333 6H14V5a4 4 0 0 0-8 0Zm4-2.5A2.5 2.5 0 0 0 7.5 5v1h5V5A2.5 2.5 0 0 0 10 2.5ZM7.5 10a2.5 2.5 0 0 0 5 0V8.75a.75.75 0 0 1 1.5 0V10a4 4 0 0 1-8 0V8.75a.75.75 0 0 1 1.5 0V10Z" clip-rule="evenodd"/></svg>
                Checkout
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon cust-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#custFilterOffcanvas" aria-controls="custFilterOffcanvas" title="Filter" aria-label="Filter customers">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="cust-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="cust-toolbar-left">
                            <?php if ($allowEdit || $allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="cust-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search customers">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="cust-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="cust-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all customers"></th>
                                    <th data-column="customer">Customer</th>
                                    <th data-column="mobile">Mobile Number</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="cust-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Customers per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="cust-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="cust-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="cust-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="mobile" checked> Mobile Number</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="cust-confirm" class="sms-dialog sms-confirm" aria-labelledby="cust-confirm-title">
        <form id="cust-confirm-form">
            <header><h3 id="cust-confirm-title">Delete customer?</h3></header>
            <div class="sms-dialog-body">
                <p id="cust-confirm-description">Are you sure you want to continue?</p>
                <div id="cust-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-cust-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="cust-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="custFilterOffcanvas" aria-labelledby="custFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="custFilterLabel" style="font-size:16px;font-weight:600;">Filter Customers</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="suspend">Suspend</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Created From</label>
            <input type="date" class="form-control" id="filter-created-from">
        </div>
        <div class="mb-3">
            <label class="form-label">Created Until</label>
            <input type="date" class="form-control" id="filter-created-until">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" id="cust-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="cust-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade cust-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="cm-sub">Choose an action to apply to all selected customers:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="cm-list" role="radiogroup">
                    <?php if ($allowEdit): ?>
                    <div class="cm-option" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="cm-icon green"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <span class="cm-opt-body"><span class="cm-title">Activate Selected</span></span>
                        <span class="cm-check"></span>
                    </div>
                    <div class="cm-option" data-bulk-val="suspended" role="radio" aria-checked="false" tabindex="0">
                        <span class="cm-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg></span>
                        <span class="cm-opt-body"><span class="cm-title">Suspend Selected</span></span>
                        <span class="cm-check"></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($allowDelete): ?>
                    <div class="cm-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="cm-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <span class="cm-opt-body"><span class="cm-title">Delete Selected</span></span>
                        <span class="cm-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="cm-btn primary" id="cust-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade cust-modal cust-form-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="cm-head-left">
                    <span class="cm-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/></svg>
                    </span>
                    <h5 class="modal-title">New Customer</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="cm-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="cm-input" name="customer-name" placeholder="Customer name">
                    </div>
                    <div class="col-md-6">
                        <label class="cm-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="cm-input" name="customer-email" placeholder="customer@example.com">
                    </div>
                    <div class="col-12">
                        <label class="cm-label">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" class="cm-input" name="customer-mobile" placeholder="Customer mobile number">
                    </div>
                </div>

                <label class="cm-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="customer-status" value="active">
                <div class="cm-grid-2 mb-3" role="radiogroup">
                    <div class="cm-option is-selected" data-cust-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="cm-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="cm-opt-body">
                            <span class="cm-title">Active</span>
                            <span class="cm-desc">Can initiate payments</span>
                        </span>
                        <span class="cm-check"></span>
                    </div>
                    <div class="cm-option is-danger" data-cust-status="suspend" role="radio" aria-checked="false" tabindex="0">
                        <span class="cm-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="cm-opt-body">
                            <span class="cm-title">Suspend</span>
                            <span class="cm-desc">Blocked from payments</span>
                        </span>
                        <span class="cm-check"></span>
                    </div>
                </div>

                <div class="d-none cust-suspend-reason-wrap">
                    <label class="cm-label">Suspend Reason</label>
                    <textarea class="cm-textarea" name="suspend-reason" rows="3" placeholder="Optional reason for suspending this customer..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="cm-btn primary modal-createItem-btn">Create Customer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade cust-modal cust-form-modal" id="modal-editItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="cm-head-left">
                    <span class="cm-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                    </span>
                    <h5 class="modal-title">Edit Customer</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="customer-id">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="cm-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="cm-input" name="customer-name" placeholder="Customer name">
                    </div>
                    <div class="col-md-6">
                        <label class="cm-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="cm-input" name="customer-email" placeholder="customer@example.com">
                    </div>
                    <div class="col-12">
                        <label class="cm-label">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" class="cm-input" name="customer-mobile" placeholder="Customer mobile number">
                    </div>
                </div>

                <label class="cm-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="customer-status" value="active">
                <div class="cm-grid-2 mb-3" role="radiogroup">
                    <div class="cm-option is-selected" data-cust-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="cm-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="cm-opt-body">
                            <span class="cm-title">Active</span>
                            <span class="cm-desc">Can initiate payments</span>
                        </span>
                        <span class="cm-check"></span>
                    </div>
                    <div class="cm-option is-danger" data-cust-status="suspend" role="radio" aria-checked="false" tabindex="0">
                        <span class="cm-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="cm-opt-body">
                            <span class="cm-title">Suspend</span>
                            <span class="cm-desc">Blocked from payments</span>
                        </span>
                        <span class="cm-check"></span>
                    </div>
                </div>

                <div class="d-none cust-suspend-reason-wrap">
                    <label class="cm-label">Suspend Reason</label>
                    <textarea class="cm-textarea" name="suspend-reason" rows="3" placeholder="Optional reason for suspending this customer..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="cm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="cm-btn primary modal-editItem-btn">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var COL_KEY      = 'profess0rpay_cust_columns_v1';
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_EDIT = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_DEL  = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '', pendingBulkAction = '';

    $(document).off('.custPage');

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function getCsrf() { return $('input[name="csrf_token_default"]').val() || ''; }
    function syncCsrf(t) {
        if (!t) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; });
    }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
        }
    }
    function readHidden() { try { var p = JSON.parse(localStorage.getItem(COL_KEY) || '{}'); return Array.isArray(p.hidden) ? p.hidden : []; } catch (e) { return []; } }
    function writeHidden(h) { try { localStorage.setItem(COL_KEY, JSON.stringify({ hidden: h })); } catch (e) {} }
    function applyCols() {
        var ws = document.getElementById('cust-workspace'); if (!ws) return;
        var h = readHidden();
        ['mobile', 'created', 'status'].forEach(function (c) {
            ws.classList.toggle('cust-hide-' + c, h.indexOf(c) !== -1);
            var cb = document.querySelector('#cust-columns-menu input[data-col-toggle="' + c + '"]');
            if (cb) cb.checked = h.indexOf(c) === -1;
        });
    }
    function closeColsMenu() {
        var m = document.getElementById('cust-columns-menu'), b = document.getElementById('cust-columns-btn');
        if (m) m.hidden = true; if (b) b.setAttribute('aria-expanded', 'false');
    }
    function posColsMenu() {
        var b = document.getElementById('cust-columns-btn'), m = document.getElementById('cust-columns-menu');
        if (!b || !m) return;
        var r = b.getBoundingClientRect(), w = m.offsetWidth || 210;
        m.style.left = Math.min(window.innerWidth - w - 12, Math.max(12, r.right - w)) + 'px';
        m.style.top = (r.bottom + 8) + 'px';
    }
    function updateBadge() {
        var n = 0;
        if (($('#filter-status').val() || '') !== '') n++;
        if (($('#filter-created-from').val() || '') !== '') n++;
        if (($('#filter-created-until').val() || '') !== '') n++;
        var el = document.getElementById('cust-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#cust-workspace .rowCheckbox');
        var c = document.querySelectorAll('#cust-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#cust-workspace .select-all');
        var bulk = document.querySelector('#cust-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .cm-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function setModalStatus(modalEl, val) {
        if (!modalEl) return;
        var st = val === 'suspend' ? 'suspend' : 'active';
        var hidden = modalEl.querySelector('input[name="customer-status"]');
        if (hidden) hidden.value = st;
        modalEl.querySelectorAll('.cm-option[data-cust-status]').forEach(function (opt) {
            var m = opt.getAttribute('data-cust-status') === st;
            opt.classList.toggle('is-selected', m);
            opt.setAttribute('aria-checked', m ? 'true' : 'false');
        });
        var wrap = modalEl.querySelector('.cust-suspend-reason-wrap');
        var ta = modalEl.querySelector('textarea[name="suspend-reason"]');
        if (wrap) {
            if (st === 'suspend') {
                wrap.classList.remove('d-none');
            } else {
                wrap.classList.add('d-none');
                if (ta) ta.value = '';
            }
        }
    }
    function resetCustomerModal(modalId) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        modal.querySelectorAll('input[type="text"], input[type="email"]').forEach(function (i) { i.value = ''; });
        var ta = modal.querySelector('textarea[name="suspend-reason"]');
        if (ta) ta.value = '';
        setModalStatus(modal, 'active');
    }
    function activeTab() {
        var b = document.querySelector('#cust-workspace #statusTabs button[aria-pressed="true"]');
        return b ? (b.getAttribute('data-type') || 'all') : 'all';
    }
    function emptyPager() {
        $('#cust-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }
    function renderRow(item) {
        var id = esc(item.id);
        var name = String(item.name || '').trim() || 'Customer';
        var initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'CU';
        var email = (item.email && String(item.email).trim() !== '' && item.email !== '--') ? item.email : '';
        var mobile = (item.mobile && String(item.mobile).trim() !== '' && item.mobile !== '--') ? item.mobile : '--';
        var st = String(item.status || '').toLowerCase();
        var stLabel = st ? st.charAt(0).toUpperCase() + st.slice(1) : 'Unknown';
        var click = allowEdit ? ' class="cust-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';
        var acts = '';
        if (allowEdit) acts += '<button type="button" class="sms-link cust-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
        if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link cust-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select customer"></td>' +
            '<td data-column="customer"' + click + '><div class="cust-user-wrap"><span class="cust-avatar">' + esc(initials) + '</span><div><div class="cust-name">' + esc(name) + '</div>' + (email ? '<div class="cust-email">' + esc(email) + '</div>' : '') + '</div></div></td>' +
            '<td data-column="mobile"' + click + '><span class="cust-mobile">' + esc(mobile) + '</span></td>' +
            '<td data-column="created"' + click + '><span class="cust-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status"' + click + '><span class="cust-status ' + esc(st) + '">' + esc(stLabel) + '</span></td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }
    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#cust-workspace .table-data-list');
        tbody.html('<tr><td colspan="6" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'customer-list', csrf_token: getCsrf(),
                search_input: $('#cust-workspace .search_input').val() || '',
                show_limit: $('#cust-workspace .show_limit').val(),
                tabType: activeTab(), page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#cust-summary').html(res.datatableInfo || '');
                    $('#cust-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="6"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg><strong>' + esc((res && res.title) || 'No customers found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Try adjusting your search or filter criteria.') + '</p></div></td></tr>');
                    $('#cust-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="6"><div class="sms-empty"><strong>Unable to load customers</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }
    function openConfirm(mode, id, bulkAction) {
        pendingMode = mode; pendingId = id || ''; pendingBulkAction = bulkAction || '';
        var d = document.getElementById('cust-confirm'); if (!d) return;
        var $sub = $('#cust-confirm-submit');
        $sub.removeClass('danger primary').prop('disabled', false);
        if (mode === 'bulk') {
            if (bulkAction === 'activated') {
                $('#cust-confirm-title').text('Activate selected customers?');
                $('#cust-confirm-description').text('All selected customers will be marked active and allowed to initiate payments.');
                $sub.addClass('primary').text('Activate');
            } else if (bulkAction === 'suspended') {
                $('#cust-confirm-title').text('Suspend selected customers?');
                $('#cust-confirm-description').text('All selected customers will be suspended and blocked from initiating payments.');
                $sub.addClass('danger').text('Suspend');
            } else {
                $('#cust-confirm-title').text('Delete selected customers?');
                $('#cust-confirm-description').text('Permanently delete all selected customers? This cannot be undone.');
                $sub.addClass('danger').text('Delete');
            }
        } else {
            $('#cust-confirm-title').text('Delete customer?');
            $('#cust-confirm-description').text('Permanently delete this customer? This cannot be undone.');
            $sub.addClass('danger').text('Delete');
        }
        $('#cust-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() {
        var d = document.getElementById('cust-confirm');
        if (d && d.open) d.close();
        pendingMode = ''; pendingId = ''; pendingBulkAction = '';
    }
    function openEditModel(itemID) {
        var spinner = document.querySelector('.global-loaderSpinner');
        if (spinner) spinner.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'customers-info-byID', csrf_token: getCsrf(), ItemID: itemID },
            success: function (res) {
                if (spinner) spinner.innerHTML = '';
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    var modal = document.getElementById('modal-editItem');
                    modal.querySelector('input[name="customer-id"]').value = itemID || '';
                    modal.querySelector('input[name="customer-name"]').value = res.name || '';
                    modal.querySelector('input[name="customer-email"]').value = res.email || '';
                    modal.querySelector('input[name="customer-mobile"]').value = res.mobile || '';
                    setModalStatus(modal, res.istatus);
                    if (res.istatus === 'suspend') {
                        var ta = modal.querySelector('textarea[name="suspend-reason"]');
                        if (ta) ta.value = res.suspend_reason || '';
                    }
                    $('#modal-editItem').modal('show');
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                if (spinner) spinner.innerHTML = '';
                notice('error');
            }
        });
    }

    $(document).on('click.custPage', '#cust-workspace #statusTabs button', function () {
        var b = this;
        document.querySelectorAll('#cust-workspace #statusTabs button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        load_data_list(1);
    });
    $(document).on('input.custPage search.custPage', '#cust-workspace .search_input', function () {
        clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260);
    });
    $(document).on('change.custPage', '#cust-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.custPage', '#cust-pagination button[data-page]', function () {
        var p = $(this).data('page'); if (p) load_data_list(p);
    });
    $(document).on('click.custPage', '#cust-apply-filters', function () { load_data_list(1); });
    $(document).on('click.custPage', '#cust-reset-filters', function () {
        $('.filter-tab-data input').val(''); $('.filter-tab-data select').prop('selectedIndex', 0); load_data_list(1);
    });
    $(document).on('change.custPage', '#cust-workspace .select-all', function () {
        var c = this.checked;
        document.querySelectorAll('#cust-workspace .rowCheckbox').forEach(function (cb) { cb.checked = c; });
        updateSelection();
    });
    $(document).on('change.custPage', '#cust-workspace .rowCheckbox', updateSelection);
    $(document).on('click.custPage', '#cust-workspace .cust-open-edit', function () {
        openEditModel(this.getAttribute('data-id'));
    });
    $(document).on('click.custPage', '#cust-workspace .cust-delete-btn', function () {
        openConfirm('delete', this.getAttribute('data-id'));
    });
    $(document).on('click.custPage', '[data-action="close-cust-confirm"]', closeConfirm);

    $(document).on('click.custPage', '#cust-columns-btn', function (e) {
        e.stopPropagation();
        var m = document.getElementById('cust-columns-menu'); if (!m) return;
        if (m.hidden) { m.hidden = false; this.setAttribute('aria-expanded', 'true'); posColsMenu(); } else { closeColsMenu(); }
    });
    $(document).on('click.custPage', '#cust-columns-menu', function (e) { e.stopPropagation(); });
    $(document).on('change.custPage', '#cust-columns-menu input[data-col-toggle]', function () {
        var c = this.getAttribute('data-col-toggle');
        var h = readHidden().filter(function (x) { return x !== c; });
        if (!this.checked) h.push(c);
        writeHidden(h); applyCols();
    });
    $(document).on('click.custPage', '#cust-columns-reset', function () { writeHidden([]); applyCols(); });
    $(document).on('click.custPage', function (e) {
        var m = document.getElementById('cust-columns-menu'), b = document.getElementById('cust-columns-btn');
        if (m && !m.hidden && !m.contains(e.target) && (!b || !b.contains(e.target))) closeColsMenu();
        var d = document.getElementById('cust-confirm');
        if (d && d.open && e.target === d) closeConfirm();
    });
    $(document).on('keydown.custPage', function (e) { if (e.key === 'Escape') closeColsMenu(); });

    $(document).on('click.custPage', '#model-bulkAction .cm-option', function () {
        setBulk(this.getAttribute('data-bulk-val'));
    });
    $(document).on('click.custPage', '.cust-form-modal .cm-option[data-cust-status]', function () {
        setModalStatus(this.closest('.modal'), this.getAttribute('data-cust-status'));
    });
    $(document).on('keydown.custPage', '.cust-modal .cm-option', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
    });
    $(document).on('click.custPage', '#cust-bulk-confirm', function () {
        var act = $('#model-bulkActionID').val();
        if (!act) { notice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '', act);
    });

    $(document).on('submit.custPage', '#cust-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#cust-confirm-error'), $btn = $('#cust-confirm-submit'), origText = $btn.text();
        $err.prop('hidden', true);
        $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'customers-bulk-action', csrf_token: getCsrf(), actionID: pendingBulkAction, selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#cust-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'customers-delete', csrf_token: getCsrf(), ItemID: pendingId };
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: payload, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    closeConfirm(); setBulk('');
                    notice('success', res.title, res.message);
                    load_data_list(1);
                } else {
                    $err.text((res && res.message) || 'Action failed.').prop('hidden', false);
                    $btn.prop('disabled', false).text(origText);
                }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text(origText); }
        });
    });

    $(document).on('click.custPage', '.modal-createItem-btn', function () {
        var modal = document.getElementById('modal-createItem');
        var name = modal.querySelector('input[name="customer-name"]').value.trim();
        var email = modal.querySelector('input[name="customer-email"]').value.trim();
        var mobile = modal.querySelector('input[name="customer-mobile"]').value.trim();
        var status = modal.querySelector('input[name="customer-status"]').value;
        var suspend_reason = (modal.querySelector('textarea[name="suspend-reason"]').value || '').trim();

        if (!name || !email || !mobile || !status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Creating...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'customers-create', csrf_token: getCsrf(), name: name, email: email, mobile: mobile, status: status, suspend_reason: suspend_reason },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-createItem').modal('hide');
                    resetCustomerModal('modal-createItem');
                    notice('success', res.title, res.message);
                    load_data_list(1);
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    $(document).on('click.custPage', '.modal-editItem-btn', function () {
        var modal = document.getElementById('modal-editItem');
        var customer_id = modal.querySelector('input[name="customer-id"]').value;
        var name = modal.querySelector('input[name="customer-name"]').value.trim();
        var email = modal.querySelector('input[name="customer-email"]').value.trim();
        var mobile = modal.querySelector('input[name="customer-mobile"]').value.trim();
        var status = modal.querySelector('input[name="customer-status"]').value;
        var suspend_reason = (modal.querySelector('textarea[name="suspend-reason"]').value || '').trim();

        if (!name || !email || !mobile || !status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'customers-edit', csrf_token: getCsrf(), customer_id: customer_id, name: name, email: email, mobile: mobile, status: status, suspend_reason: suspend_reason },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-editItem').modal('hide');
                    resetCustomerModal('modal-editItem');
                    notice('success', res.title, res.message);
                    load_data_list(currentPage);
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    window.load_data_list = load_data_list;
    window.openEditModel = openEditModel;
    window.deleteItem = function (id) { openConfirm('delete', id); };

    applyCols();
    load_data_list(1);
})(jQuery);
</script>
