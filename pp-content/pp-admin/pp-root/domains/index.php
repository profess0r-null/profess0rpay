<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $domPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $domUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($domPermData, 'domains', $domUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($domPermData, 'domains', 'whitelist', $domUserRole);
    $allowEdit   = hasPermission($domPermData, 'domains', 'edit',      $domUserRole);
    $allowDelete = hasPermission($domPermData, 'domains', 'delete',    $domUserRole);
?>

<style>
<?php
$domStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#dom-workspace', '#dom-summary', '#dom-pagination', '#dom-filter-count'],
    $domStyles
);
?>
#dom-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#dom-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#dom-workspace .sms-panel{width:100%;flex:1 1 auto}
#dom-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#dom-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#dom-workspace .dom-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#dom-workspace .dom-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#dom-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;box-shadow:none}
#dom-workspace .bulk-action:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#dom-workspace .dom-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#dom-workspace #dom-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#dom-workspace #dom-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#dom-workspace table{width:100%;margin:0;min-width:0}
#dom-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 12px}
#dom-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#dom-workspace table tbody tr{height:auto}
#dom-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#dom-workspace .sms-action-cell{padding-right:18px!important}
#dom-workspace .sms-search input{box-shadow:none}
#dom-workspace .dom-host-wrap{display:flex;align-items:center;gap:10px;min-width:160px}
#dom-workspace .dom-globe-tile{width:34px;height:34px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none}
#dom-workspace .dom-globe-tile svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#dom-workspace .dom-host-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#dom-workspace .dom-date{font-size:14px;color:var(--tblr-secondary,#667382);font-variant-numeric:tabular-nums}
#dom-workspace .dom-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;margin:0;vertical-align:middle}
#dom-workspace .dom-switch.is-disabled{opacity:.55;cursor:not-allowed}
#dom-workspace .dom-switch input{position:absolute;opacity:0;width:0;height:0}
#dom-workspace .dom-switch-track{position:relative;width:40px;height:22px;border-radius:9999px;background:#d4d4d8;transition:background .18s ease,box-shadow .18s ease}
#dom-workspace .dom-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.18);transition:transform .18s ease}
#dom-workspace .dom-switch input:checked + .dom-switch-track{background:#2563eb}
#dom-workspace .dom-switch input:checked + .dom-switch-track::after{transform:translateX(18px)}
#dom-workspace .dom-switch input:focus-visible + .dom-switch-track{box-shadow:0 0 0 3px rgba(37,99,235,.2)}
#dom-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#dom-workspace .sms-inline-actions .sms-link{font-size:14px}
#dom-workspace .sms-columns-menu{z-index:1060}
#dom-workspace .sms-footer{border-radius:0 0 12px 12px}
#dom-workspace #dom-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#dom-workspace #dom-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#dom-workspace #dom-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#dom-workspace #dom-pagination .disabled{opacity:.55;pointer-events:none}
#dom-workspace .sms-confirm p{margin:0;color:#52525b;line-height:1.5}
#dom-workspace .sms-button.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#dom-workspace .sms-button.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#dom-workspace.dom-hide-created [data-column="created"],
#dom-workspace.dom-hide-status [data-column="status"]{display:none}

/* Modals (Bulk, Create, Edit) */
.dom-modal .modal-dialog{max-width:440px}
.dom-modal.dom-form-modal .modal-dialog{max-width:540px}
.dom-modal .modal-content{background:#fff;border:1px solid #e4e4e7;border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.dom-modal .modal-header{padding:16px 22px;border-bottom:1px solid #e4e4e7;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:12px}
.dom-modal .dm-head-left{display:flex;align-items:center;gap:11px}
.dom-modal .dm-head-icon{width:34px;height:34px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none}
.dom-modal .dm-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.dom-modal .modal-title{font-size:15.5px;font-weight:600;color:#09090b;margin:0}
.dom-modal .modal-body{padding:20px 22px;background:#fff}
.dom-modal .modal-footer{padding:13px 22px;background:#fafafa;border-top:1px solid #e4e4e7;display:flex;justify-content:space-between;gap:10px}
.dom-modal .dm-sub{margin:0 0 12px;font-size:13px;color:#71717a}
.dom-modal .dm-label{display:block;font-size:13px;font-weight:600;color:#18181b;margin-bottom:6px}
.dom-modal .dm-url-wrap{display:flex;align-items:stretch;border:1px solid #e4e4e7;border-radius:8px;background:#fff;overflow:hidden;transition:border-color .15s,box-shadow .15s}
.dom-modal .dm-url-wrap:hover{border-color:#d4d4d8}
.dom-modal .dm-url-wrap:focus-within{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.dom-modal .dm-url-prefix{display:inline-flex;align-items:center;padding:0 12px;background:#fafafa;border-right:1px solid #e4e4e7;font-size:13px;font-weight:600;color:#71717a;user-select:none}
.dom-modal .dm-url-wrap input{border:0;outline:none;background:transparent;height:38px;padding:0 12px;font-size:14px;color:#09090b;flex:1;min-width:0}
.dom-modal .dm-list{display:flex;flex-direction:column;gap:8px}
.dom-modal .dm-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.dom-modal .dm-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid #e4e4e7;border-radius:10px;background:#fff;cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.dom-modal .dm-option:hover{background:#fafafa;border-color:#d4d4d8}
.dom-modal .dm-option.is-selected{border-color:#2563eb;background:#eff6ff;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.dom-modal .dm-option.is-selected.is-danger{border-color:#dc2626;background:#fff1f2;box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.dom-modal .dm-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
.dom-modal .dm-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.dom-modal .dm-icon.green{background:#ecfdf5;border-color:#bbf7d0;color:#059669}
.dom-modal .dm-icon.amber{background:#fffbeb;border-color:#fde68a;color:#d97706}
.dom-modal .dm-icon.rose{background:#fff1f2;border-color:#fecdd3;color:#dc2626}
.dom-modal .dm-opt-body{flex:1;min-width:0}
.dom-modal .dm-title{display:block;font-size:14px;font-weight:600;color:#09090b;line-height:1.3}
.dom-modal .dm-desc{display:block;font-size:12.5px;color:#71717a;line-height:1.35;margin-top:2px}
.dom-modal .dm-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:#fff;flex:none}
.dom-modal .dm-option.is-selected .dm-check{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3px #fff}
.dom-modal .dm-option.is-selected.is-danger .dm-check{border-color:#dc2626;background:#dc2626}
.dom-modal .dm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
.dom-modal .dm-btn:hover{background:#f4f4f5}
.dom-modal .dm-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
.dom-modal .dm-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
.dom-modal .dm-btn:disabled{opacity:.65;cursor:not-allowed}

@media (max-width: 576px) {
    .dom-modal .dm-grid-2{grid-template-columns:1fr}
}

[data-bs-theme="dark"] #dom-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #dom-workspace .dom-globe-tile{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #dom-workspace .dom-switch-track{background:#3f3f46}
[data-bs-theme="dark"] .dom-modal .modal-content,[data-bs-theme="dark"] .dom-modal .modal-header,[data-bs-theme="dark"] .dom-modal .modal-body,[data-bs-theme="dark"] .dom-modal .dm-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .dom-modal .modal-title,[data-bs-theme="dark"] .dom-modal .dm-title,[data-bs-theme="dark"] .dom-modal .dm-label{color:#f4f4f5}
[data-bs-theme="dark"] .dom-modal .dm-sub,[data-bs-theme="dark"] .dom-modal .dm-desc{color:#a1a1aa}
[data-bs-theme="dark"] .dom-modal .dm-url-wrap{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .dom-modal .dm-url-prefix{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] .dom-modal .dm-url-wrap input{color:#f4f4f5}
[data-bs-theme="dark"] .dom-modal .modal-footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .dom-modal .dm-btn{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .dom-modal .dm-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .dom-modal .dm-head-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Domains</span></div>
                <h2 class="page-title">Domains</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="btn btn-primary" data-bs-target="#modal-createItem" data-bs-toggle="modal" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;height:38px;padding:0 15px;display:inline-flex;align-items:center;gap:6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Whitelist Domain
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="dom-workspace">
    <div class="container-xl">
        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon dom-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#domFilterOffcanvas" aria-controls="domFilterOffcanvas" title="Filter" aria-label="Filter domains">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="dom-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="dom-toolbar-left">
                            <?php if ($allowEdit || $allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="dom-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search domains">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="dom-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="dom-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all domains"></th>
                                    <th data-column="domain">Domain</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="dom-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Domains per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="dom-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="dom-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="dom-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="dom-confirm" class="sms-dialog sms-confirm" aria-labelledby="dom-confirm-title">
        <form id="dom-confirm-form">
            <header><h3 id="dom-confirm-title">Delete domain?</h3></header>
            <div class="sms-dialog-body">
                <p id="dom-confirm-description">Are you sure you want to continue?</p>
                <div id="dom-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-dom-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="dom-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="domFilterOffcanvas" aria-labelledby="domFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="domFilterLabel" style="font-size:16px;font-weight:600;">Filter Domains</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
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
            <button type="button" class="btn btn-primary" id="dom-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="dom-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade dom-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="dm-sub">Choose an action to apply to all selected domains:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="dm-list" role="radiogroup">
                    <?php if ($allowEdit): ?>
                    <div class="dm-option" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="dm-icon green"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <span class="dm-opt-body"><span class="dm-title">Activate Selected</span></span>
                        <span class="dm-check"></span>
                    </div>
                    <div class="dm-option" data-bulk-val="inactive" role="radio" aria-checked="false" tabindex="0">
                        <span class="dm-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg></span>
                        <span class="dm-opt-body"><span class="dm-title">Deactivate Selected</span></span>
                        <span class="dm-check"></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($allowDelete): ?>
                    <div class="dm-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="dm-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <span class="dm-opt-body"><span class="dm-title">Delete Selected</span></span>
                        <span class="dm-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="dm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="dm-btn primary" id="dom-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade dom-modal dom-form-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="dm-head-left">
                    <span class="dm-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18"/><path d="M12.5 3a17 17 0 0 1 0 18"/></svg>
                    </span>
                    <h5 class="modal-title">Whitelist Domain</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="dm-label">Domain Name <span class="text-danger">*</span></label>
                    <div class="dm-url-wrap">
                        <span class="dm-url-prefix">https://</span>
                        <input type="text" name="domain-name" placeholder="example.com">
                    </div>
                </div>

                <label class="dm-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="domain-status" value="active">
                <div class="dm-grid-2" role="radiogroup">
                    <div class="dm-option is-selected" data-dom-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="dm-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="dm-opt-body">
                            <span class="dm-title">Active</span>
                            <span class="dm-desc">Can initiate payments</span>
                        </span>
                        <span class="dm-check"></span>
                    </div>
                    <div class="dm-option is-danger" data-dom-status="inactive" role="radio" aria-checked="false" tabindex="0">
                        <span class="dm-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="dm-opt-body">
                            <span class="dm-title">Inactive</span>
                            <span class="dm-desc">Blocked from payments</span>
                        </span>
                        <span class="dm-check"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="dm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="dm-btn primary modal-createItem-btn">Whitelist Domain</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade dom-modal dom-form-modal" id="modal-editItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="dm-head-left">
                    <span class="dm-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                    </span>
                    <h5 class="modal-title">Edit Domain</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="domain-id">
                <div class="mb-3">
                    <label class="dm-label">Domain Name <span class="text-danger">*</span></label>
                    <div class="dm-url-wrap">
                        <span class="dm-url-prefix">https://</span>
                        <input type="text" name="domain-name" placeholder="example.com">
                    </div>
                </div>

                <label class="dm-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="domain-status" value="active">
                <div class="dm-grid-2" role="radiogroup">
                    <div class="dm-option is-selected" data-dom-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="dm-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="dm-opt-body">
                            <span class="dm-title">Active</span>
                            <span class="dm-desc">Can initiate payments</span>
                        </span>
                        <span class="dm-check"></span>
                    </div>
                    <div class="dm-option is-danger" data-dom-status="inactive" role="radio" aria-checked="false" tabindex="0">
                        <span class="dm-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="dm-opt-body">
                            <span class="dm-title">Inactive</span>
                            <span class="dm-desc">Blocked from payments</span>
                        </span>
                        <span class="dm-check"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="dm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="dm-btn primary modal-editItem-btn">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var COL_KEY      = 'profess0rpay_dom_columns_v1';
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_EDIT = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_DEL  = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '', pendingBulkAction = '';

    $(document).off('.domPage');

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function getCsrf() { return $('input[name="csrf_token_default"]').val() || ''; }
    function syncCsrf(t) { if (!t) return; document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; }); }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    function readHidden() { try { var p = JSON.parse(localStorage.getItem(COL_KEY) || '{}'); return Array.isArray(p.hidden) ? p.hidden : []; } catch (e) { return []; } }
    function writeHidden(h) { try { localStorage.setItem(COL_KEY, JSON.stringify({ hidden: h })); } catch (e) {} }
    function applyCols() {
        var ws = document.getElementById('dom-workspace'); if (!ws) return;
        var h = readHidden();
        ['created', 'status'].forEach(function (c) {
            ws.classList.toggle('dom-hide-' + c, h.indexOf(c) !== -1);
            var cb = document.querySelector('#dom-columns-menu input[data-col-toggle="' + c + '"]');
            if (cb) cb.checked = h.indexOf(c) === -1;
        });
    }
    function closeColsMenu() { var m = document.getElementById('dom-columns-menu'), b = document.getElementById('dom-columns-btn'); if (m) m.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }
    function posColsMenu() {
        var b = document.getElementById('dom-columns-btn'), m = document.getElementById('dom-columns-menu');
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
        var el = document.getElementById('dom-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#dom-workspace .rowCheckbox');
        var c = document.querySelectorAll('#dom-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#dom-workspace .select-all');
        var bulk = document.querySelector('#dom-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .dm-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function setModalStatus(modalEl, val) {
        if (!modalEl) return;
        var st = val === 'inactive' ? 'inactive' : 'active';
        var hidden = modalEl.querySelector('input[name="domain-status"]');
        if (hidden) hidden.value = st;
        modalEl.querySelectorAll('.dm-option[data-dom-status]').forEach(function (opt) {
            var m = opt.getAttribute('data-dom-status') === st;
            opt.classList.toggle('is-selected', m);
            opt.setAttribute('aria-checked', m ? 'true' : 'false');
        });
    }
    function resetDomModal(modalId) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        modal.querySelectorAll('input[type="text"]').forEach(function (i) { i.value = ''; });
        setModalStatus(modal, 'active');
    }
    function emptyPager() {
        $('#dom-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }

    function renderRow(item) {
        var id = esc(item.id);
        var domain = String(item.domain || '').trim() || '--';
        var st = String(item.status || '').toLowerCase();
        var isActive = (st === 'active');
        var click = allowEdit ? ' class="dom-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';

        var acts = '';
        if (allowEdit) acts += '<button type="button" class="sms-link dom-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
        if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link dom-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';

        var switchHtml = '<label class="dom-switch' + (allowEdit ? '' : ' is-disabled') + '" title="' + (isActive ? 'Active' : 'Inactive') + '">' +
            '<input type="checkbox" class="dom-status-toggle" data-id="' + id + '"' + (isActive ? ' checked' : '') + (allowEdit ? '' : ' disabled') + ' aria-label="Toggle domain status">' +
            '<span class="dom-switch-track"></span></label>';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select domain"></td>' +
            '<td data-column="domain"' + click + '><div class="dom-host-wrap"><span class="dom-globe-tile"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18"/><path d="M12.5 3a17 17 0 0 1 0 18"/></svg></span><span class="dom-host-name">' + esc(domain) + '</span></div></td>' +
            '<td data-column="created"' + click + '><span class="dom-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status">' + switchHtml + '</td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#dom-workspace .table-data-list');
        tbody.html('<tr><td colspan="5" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'all-domain-list', csrf_token: getCsrf(),
                search_input: $('#dom-workspace .search_input').val() || '',
                show_limit: $('#dom-workspace .show_limit').val(),
                page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#dom-summary').html(res.datatableInfo || '');
                    $('#dom-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="5"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18"/><path d="M12.5 3a17 17 0 0 1 0 18"/></svg><strong>' + esc((res && res.title) || 'No domains found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Whitelist a domain or adjust your filters.') + '</p></div></td></tr>');
                    $('#dom-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="5"><div class="sms-empty"><strong>Unable to load domains</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }

    function openConfirm(mode, id, bulkAction) {
        pendingMode = mode; pendingId = id || ''; pendingBulkAction = bulkAction || '';
        var d = document.getElementById('dom-confirm'); if (!d) return;
        var $sub = $('#dom-confirm-submit');
        $sub.removeClass('danger primary').prop('disabled', false);
        if (mode === 'bulk') {
            if (bulkAction === 'activated') {
                $('#dom-confirm-title').text('Activate selected domains?');
                $('#dom-confirm-description').text('All selected domains will be allowed to initiate payments.');
                $sub.addClass('primary').text('Activate');
            } else if (bulkAction === 'inactive') {
                $('#dom-confirm-title').text('Deactivate selected domains?');
                $('#dom-confirm-description').text('All selected domains will be blocked from initiating payments.');
                $sub.addClass('danger').text('Deactivate');
            } else {
                $('#dom-confirm-title').text('Delete selected domains?');
                $('#dom-confirm-description').text('Permanently delete all selected domains? This cannot be undone.');
                $sub.addClass('danger').text('Delete');
            }
        } else {
            $('#dom-confirm-title').text('Delete domain?');
            $('#dom-confirm-description').text('Permanently delete this whitelisted domain? This cannot be undone.');
            $sub.addClass('danger').text('Delete');
        }
        $('#dom-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() { var d = document.getElementById('dom-confirm'); if (d && d.open) d.close(); pendingMode = ''; pendingId = ''; pendingBulkAction = ''; }

    function openEditModel(itemID) {
        var spinner = document.querySelector('.global-loaderSpinner');
        if (spinner) spinner.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'domains-info-byID', csrf_token: getCsrf(), ItemID: itemID },
            success: function (res) {
                if (spinner) spinner.innerHTML = '';
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    var modal = document.getElementById('modal-editItem');
                    modal.querySelector('input[name="domain-id"]').value = itemID || '';
                    modal.querySelector('input[name="domain-name"]').value = res.domain || '';
                    setModalStatus(modal, res.istatus);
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

    $(document).on('input.domPage search.domPage', '#dom-workspace .search_input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260); });
    $(document).on('change.domPage', '#dom-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.domPage', '#dom-pagination button[data-page]', function () { var p = $(this).data('page'); if (p) load_data_list(p); });
    $(document).on('click.domPage', '#dom-apply-filters', function () { load_data_list(1); });
    $(document).on('click.domPage', '#dom-reset-filters', function () { $('.filter-tab-data input').val(''); $('.filter-tab-data select').prop('selectedIndex', 0); load_data_list(1); });
    $(document).on('change.domPage', '#dom-workspace .select-all', function () { var c = this.checked; document.querySelectorAll('#dom-workspace .rowCheckbox').forEach(function (cb) { cb.checked = c; }); updateSelection(); });
    $(document).on('change.domPage', '#dom-workspace .rowCheckbox', updateSelection);

    $(document).on('click.domPage', '#dom-workspace .dom-open-edit', function () { openEditModel(this.getAttribute('data-id')); });
    $(document).on('click.domPage', '#dom-workspace .dom-delete-btn', function () { openConfirm('delete', this.getAttribute('data-id')); });
    $(document).on('click.domPage', '[data-action="close-dom-confirm"]', closeConfirm);

    $(document).on('change.domPage', '#dom-workspace .dom-status-toggle', function () {
        var el = this, id = el.getAttribute('data-id'), nextActive = el.checked;
        var wrap = el.closest('.dom-switch');
        el.disabled = true;
        if (wrap) wrap.classList.add('is-disabled');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'domain-bulk-action', csrf_token: getCsrf(), actionID: nextActive ? 'activated' : 'inactive', selected_ids: JSON.stringify([id]) },
            success: function (res) {
                el.disabled = false;
                if (wrap) { wrap.classList.remove('is-disabled'); wrap.title = nextActive ? 'Active' : 'Inactive'; }
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { notice('success', res.title, res.message); }
                else { el.checked = !nextActive; if (wrap) wrap.title = el.checked ? 'Active' : 'Inactive'; notice('error', res && res.title, res && res.message); }
            },
            error: function () {
                el.disabled = false;
                el.checked = !nextActive;
                if (wrap) { wrap.classList.remove('is-disabled'); wrap.title = el.checked ? 'Active' : 'Inactive'; }
                notice('error');
            }
        });
    });

    $(document).on('click.domPage', '#dom-columns-btn', function (e) {
        e.stopPropagation();
        var m = document.getElementById('dom-columns-menu'); if (!m) return;
        if (m.hidden) { m.hidden = false; this.setAttribute('aria-expanded', 'true'); posColsMenu(); } else { closeColsMenu(); }
    });
    $(document).on('click.domPage', '#dom-columns-menu', function (e) { e.stopPropagation(); });
    $(document).on('change.domPage', '#dom-columns-menu input[data-col-toggle]', function () {
        var c = this.getAttribute('data-col-toggle');
        var h = readHidden().filter(function (x) { return x !== c; });
        if (!this.checked) h.push(c);
        writeHidden(h); applyCols();
    });
    $(document).on('click.domPage', '#dom-columns-reset', function () { writeHidden([]); applyCols(); });
    $(document).on('click.domPage', function (e) {
        var m = document.getElementById('dom-columns-menu'), b = document.getElementById('dom-columns-btn');
        if (m && !m.hidden && !m.contains(e.target) && (!b || !b.contains(e.target))) closeColsMenu();
        var d = document.getElementById('dom-confirm');
        if (d && d.open && e.target === d) closeConfirm();
    });
    $(document).on('keydown.domPage', function (e) { if (e.key === 'Escape') closeColsMenu(); });

    $(document).on('click.domPage', '#model-bulkAction .dm-option', function () { setBulk(this.getAttribute('data-bulk-val')); });
    $(document).on('click.domPage', '.dom-form-modal .dm-option[data-dom-status]', function () { setModalStatus(this.closest('.modal'), this.getAttribute('data-dom-status')); });
    $(document).on('keydown.domPage', '.dom-modal .dm-option', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });
    $(document).on('click.domPage', '#dom-bulk-confirm', function () {
        var act = $('#model-bulkActionID').val();
        if (!act) { notice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '', act);
    });

    $(document).on('submit.domPage', '#dom-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#dom-confirm-error'), $btn = $('#dom-confirm-submit'), origText = $btn.text();
        $err.prop('hidden', true); $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'domain-bulk-action', csrf_token: getCsrf(), actionID: pendingBulkAction, selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#dom-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'domains-delete', csrf_token: getCsrf(), ItemID: pendingId };
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: payload, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { closeConfirm(); setBulk(''); notice('success', res.title, res.message); load_data_list(1); }
                else { $err.text((res && res.message) || 'Action failed.').prop('hidden', false); $btn.prop('disabled', false).text(origText); }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text(origText); }
        });
    });

    $(document).on('click.domPage', '.modal-createItem-btn', function () {
        var modal = document.getElementById('modal-createItem');
        var domain_name = modal.querySelector('input[name="domain-name"]').value.trim();
        var domain_status = modal.querySelector('input[name="domain-status"]').value;

        if (!domain_name || !domain_status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'create-domains', csrf_token: getCsrf(), domain_name: domain_name, domain_status: domain_status },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-createItem').modal('hide');
                    resetDomModal('modal-createItem');
                    notice('success', res.title, res.message);
                    load_data_list(1);
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    $(document).on('click.domPage', '.modal-editItem-btn', function () {
        var modal = document.getElementById('modal-editItem');
        var domain_id = modal.querySelector('input[name="domain-id"]').value;
        var domain_name = modal.querySelector('input[name="domain-name"]').value.trim();
        var domain_status = modal.querySelector('input[name="domain-status"]').value;

        if (!domain_id || !domain_name || !domain_status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'domains-edit', csrf_token: getCsrf(), domain_id: domain_id, domain_name: domain_name, domain_status: domain_status },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-editItem').modal('hide');
                    resetDomModal('modal-editItem');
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
