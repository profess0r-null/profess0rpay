<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $invPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $invUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($invPermData, 'invoice', $invUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($invPermData, 'invoice', 'create', $invUserRole);
    $allowEdit   = hasPermission($invPermData, 'invoice', 'edit',   $invUserRole);
    $allowDelete = hasPermission($invPermData, 'invoice', 'delete', $invUserRole);
?>

<style>
<?php
$invStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#inv-workspace', '#inv-summary', '#inv-pagination', '#inv-filter-count'],
    $invStyles
);
?>
#inv-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#inv-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#inv-workspace .sms-tabs{margin-inline:auto;margin-bottom:18px;width:fit-content;max-width:100%}
#inv-workspace .sms-panel{width:100%;flex:1 1 auto}
#inv-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#inv-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#inv-workspace .inv-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#inv-workspace .inv-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#inv-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#inv-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
#inv-workspace .inv-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#inv-workspace #inv-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#inv-workspace #inv-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#inv-workspace table{width:100%;margin:0;min-width:0}
#inv-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#inv-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#inv-workspace table tbody tr{height:auto}
#inv-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#inv-workspace .sms-action-cell{padding-right:18px!important}
#inv-workspace .sms-search input{box-shadow:none}
#inv-workspace .inv-cust-wrap{display:flex;align-items:center;gap:10px;min-width:150px}
#inv-workspace .inv-avatar{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:13px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none}
#inv-workspace .inv-cust-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#inv-workspace .inv-cust-sub{font-size:13px;color:var(--tblr-secondary,#667382);line-height:1.35}
#inv-workspace .inv-items-badge{display:inline-flex;align-items:center;justify-content:center;min-width:28px;padding:2px 9px;border-radius:6px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-ink, #27272a);font-size:13px;font-weight:600}
#inv-workspace .inv-amt{font-size:15px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
#inv-workspace .inv-date{font-size:14px;color:var(--tblr-secondary,#667382)}
#inv-workspace .inv-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:13px;font-weight:600;border:1px solid transparent}
#inv-workspace .inv-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#inv-workspace .inv-status.paid{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#inv-workspace .inv-status.unpaid{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #b45309)}
#inv-workspace .inv-status.refunded{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#inv-workspace .inv-status.canceled{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#inv-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#inv-workspace .sms-inline-actions .sms-link{font-size:14px}
#inv-workspace .sms-columns-menu{z-index:1060}
#inv-workspace .sms-footer{border-radius:0 0 12px 12px}
#inv-workspace #inv-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#inv-workspace #inv-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#inv-workspace #inv-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#inv-workspace #inv-pagination .disabled{opacity:.55;pointer-events:none}
#inv-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#inv-workspace.inv-hide-items [data-column="items"],
#inv-workspace.inv-hide-created [data-column="created"],
#inv-workspace.inv-hide-status [data-column="status"]{display:none}
.inv-modal .modal-dialog{max-width:440px}
.inv-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.inv-modal .modal-header{padding:17px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff)}
.inv-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.inv-modal .modal-body{padding:18px 22px;background:var(--pp-dark-surface, #fff)}
.inv-modal .iv-sub{margin:0 0 12px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
.inv-modal .iv-list{display:flex;flex-direction:column;gap:8px}
.inv-modal .iv-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.inv-modal .iv-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.inv-modal .iv-option.is-selected{border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.inv-modal .iv-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.inv-modal .iv-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
.inv-modal .iv-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.inv-modal .iv-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
.inv-modal .iv-icon.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
.inv-modal .iv-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
.inv-modal .iv-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
.inv-modal .iv-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);flex:1}
.inv-modal .iv-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #fff);flex:none}
.inv-modal .iv-option.is-selected .iv-check{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3px #fff}
.inv-modal .iv-option.is-selected.is-danger .iv-check{border-color:#dc2626;background:#dc2626}
.inv-modal .modal-footer{padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:space-between;gap:10px}
.inv-modal .iv-btn{height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer}
.inv-modal .iv-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
.inv-modal .iv-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
.inv-modal .iv-btn.primary:hover{background:#1d4ed8}
.inv-modal .iv-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
[data-bs-theme="dark"] .inv-modal .modal-content,[data-bs-theme="dark"] .inv-modal .modal-header,[data-bs-theme="dark"] .inv-modal .modal-body,[data-bs-theme="dark"] .inv-modal .iv-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .inv-modal .modal-title,[data-bs-theme="dark"] .inv-modal .iv-title{color:#f4f4f5}
[data-bs-theme="dark"] .inv-modal .modal-footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #inv-workspace table th{background:#18181b;color:#f4f4f5}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Invoices</span></div>
                <h2 class="page-title">Invoices</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <a href="javascript:void(0)" onclick="load_content('Create Invoice','<?php echo $site_url.$path_admin ?>/invoice/create','nav-item-invoice')" class="btn btn-primary" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Create Invoice
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="inv-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Invoice status">
            <button type="button" role="tab" data-type="all" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All
            </button>
            <button type="button" role="tab" data-type="paid" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                Paid
            </button>
            <button type="button" role="tab" data-type="unpaid" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                Unpaid
            </button>
            <button type="button" role="tab" data-type="refunded" aria-pressed="false">
                <svg class="sms-outline-status-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                Refunded
            </button>
            <button type="button" role="tab" data-type="canceled" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd"/></svg>
                Canceled
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon inv-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#invFilterOffcanvas" aria-controls="invFilterOffcanvas" title="Filter" aria-label="Filter invoices">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="inv-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="inv-toolbar-left">
                            <?php if ($allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="inv-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search invoices">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="inv-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="inv-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.500 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all invoices"></th>
                                    <th data-column="customer">Customer</th>
                                    <th data-column="items">Items</th>
                                    <th data-column="amount">Amount</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="inv-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Invoices per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="inv-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="inv-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="inv-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="items" checked> Items</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="inv-confirm" class="sms-dialog sms-confirm" aria-labelledby="inv-confirm-title">
        <form id="inv-confirm-form">
            <header><h3 id="inv-confirm-title">Delete invoice?</h3></header>
            <div class="sms-dialog-body">
                <p id="inv-confirm-description">Are you sure you want to continue?</p>
                <div id="inv-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-inv-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="inv-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="invFilterOffcanvas" aria-labelledby="invFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="invFilterLabel" style="font-size:16px;font-weight:600;">Filter Invoices</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="paid">Paid</option>
                <option value="unpaid">Unpaid</option>
                <option value="refunded">Refunded</option>
                <option value="canceled">Canceled</option>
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
            <button type="button" class="btn btn-primary" id="inv-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="inv-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade inv-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="iv-sub">Choose an action to apply to all selected invoices:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="iv-list" role="radiogroup">
                    <?php if ($allowDelete): ?>
                    <div class="iv-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="iv-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <span class="iv-title">Delete Selected</span>
                        <span class="iv-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="iv-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="iv-btn primary" id="inv-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade inv-modal" id="model-manageStatus" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="form-manageStatus">
                <input type="hidden" name="action" value="invoice-manageStatus">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
                <input type="hidden" name="invoice-id">
                <input type="hidden" name="status" id="invoice-status" value="">
                <div class="modal-header">
                    <h5 class="modal-title">Change Invoice Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="iv-list" role="radiogroup">
                        <div class="iv-option" data-status-val="paid" role="radio" tabindex="0"><span class="iv-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span><span class="iv-title">Paid</span><span class="iv-check"></span></div>
                        <div class="iv-option" data-status-val="unpaid" role="radio" tabindex="0"><span class="iv-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><span class="iv-title">Unpaid</span><span class="iv-check"></span></div>
                        <div class="iv-option" data-status-val="refunded" role="radio" tabindex="0"><span class="iv-icon cobalt"><svg viewBox="0 0 24 24"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg></span><span class="iv-title">Refunded</span><span class="iv-check"></span></div>
                        <div class="iv-option is-danger" data-status-val="canceled" role="radio" tabindex="0"><span class="iv-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span><span class="iv-title">Canceled</span><span class="iv-check"></span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="iv-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="iv-btn primary btn-manageStatus">Save Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard'); ?>;
    var INVOICE_URL  = <?= json_encode($site_url . $path_invoice . '/'); ?>;
    var ADMIN_URL    = <?= json_encode($site_url . $path_admin); ?>;
    var COL_KEY      = 'profess0rpay_inv_columns_v1';
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_COPY   = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12A1.5 1.5 0 0 1 17 6.622V12.5a1.5 1.5 0 0 1-1.5 1.5h-1v-3.379a3 3 0 0 0-.879-2.121L10.5 5.379A3 3 0 0 0 8.379 4.5H7v-1Z"/><path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-5.879a1.5 1.5 0 0 0-.44-1.06L9.44 6.439A1.5 1.5 0 0 0 8.378 6H4.5Z"/></svg>';
    var ICON_EDIT   = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_STATUS = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M13.2 2.24a.75.75 0 0 0 .04 1.06l2.1 1.95H6.75a.75.75 0 0 0 0 1.5h8.59l-2.1 1.95a.75.75 0 1 0 1.02 1.1l3.5-3.25a.75.75 0 0 0 0-1.1l-3.5-3.25a.75.75 0 0 0-1.06.04Zm-6.4 8a.75.75 0 0 0-1.06-.04l-3.5 3.25a.75.75 0 0 0 0 1.1l3.5 3.25a.75.75 0 1 0 1.02-1.1l-2.1-1.95h8.59a.75.75 0 0 0 0-1.5H4.66l2.1-1.95a.75.75 0 0 0 .04-1.06Z" clip-rule="evenodd"/></svg>';
    var ICON_DEL    = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '';

    $(document).off('.invPage');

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
        var ws = document.getElementById('inv-workspace'); if (!ws) return;
        var h = readHidden();
        ['items', 'created', 'status'].forEach(function (c) {
            ws.classList.toggle('inv-hide-' + c, h.indexOf(c) !== -1);
            var cb = document.querySelector('#inv-columns-menu input[data-col-toggle="' + c + '"]');
            if (cb) cb.checked = h.indexOf(c) === -1;
        });
    }
    function closeColsMenu() {
        var m = document.getElementById('inv-columns-menu'), b = document.getElementById('inv-columns-btn');
        if (m) m.hidden = true; if (b) b.setAttribute('aria-expanded', 'false');
    }
    function posColsMenu() {
        var b = document.getElementById('inv-columns-btn'), m = document.getElementById('inv-columns-menu');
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
        var el = document.getElementById('inv-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#inv-workspace .rowCheckbox');
        var c = document.querySelectorAll('#inv-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#inv-workspace .select-all');
        var bulk = document.querySelector('#inv-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .iv-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function setStatusOpt(val) {
        $('#invoice-status').val(val || '');
        $('#model-manageStatus .iv-option').each(function () {
            var m = this.getAttribute('data-status-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function activeTab() {
        var b = document.querySelector('#inv-workspace #statusTabs button[aria-pressed="true"]');
        return b ? (b.getAttribute('data-type') || 'all') : 'all';
    }
    function emptyPager() {
        $('#inv-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }
    function renderRow(item) {
        var id = esc(item.id);
        var name = String(item.name || '').trim() || 'Guest';
        var initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'GU';
        var contact = (item.email && String(item.email).trim() !== '' && item.email !== '--') ? item.email : ((item.mobile && item.mobile !== '--') ? item.mobile : '');
        var st = String(item.status || '').toLowerCase();
        var stLabel = st ? st.charAt(0).toUpperCase() + st.slice(1) : 'Unknown';
        var click = allowEdit ? ' class="inv-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';
        var acts = '<button type="button" class="sms-link inv-copy" data-id="' + id + '">' + ICON_COPY + 'Copy Link</button>';
        if (allowEdit) {
            acts += '<button type="button" class="sms-link inv-status-btn" data-id="' + id + '" data-status="' + esc(st) + '">' + ICON_STATUS + 'Status</button>';
            acts += '<button type="button" class="sms-link inv-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
        }
        if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link inv-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select invoice"></td>' +
            '<td data-column="customer"' + click + '><div class="inv-cust-wrap"><span class="inv-avatar">' + esc(initials) + '</span><div><div class="inv-cust-name">' + esc(name) + '</div>' + (contact ? '<div class="inv-cust-sub">' + esc(contact) + '</div>' : '') + '</div></div></td>' +
            '<td data-column="items"' + click + '><span class="inv-items-badge">' + esc(item.items) + '</span></td>' +
            '<td data-column="amount"' + click + '><span class="inv-amt">' + esc(item.amount) + '</span></td>' +
            '<td data-column="created"' + click + '><span class="inv-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status"' + click + '><span class="inv-status ' + esc(st) + '">' + esc(stLabel) + '</span></td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }
    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#inv-workspace .table-data-list');
        tbody.html('<tr><td colspan="7" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'invoice-list', csrf_token: getCsrf(),
                search_input: $('#inv-workspace .search_input').val() || '',
                show_limit: $('#inv-workspace .show_limit').val(),
                tabType: activeTab(), page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#inv-summary').html(res.datatableInfo || '');
                    $('#inv-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="7"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg><strong>' + esc((res && res.title) || 'No invoices found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Try adjusting your search or status filter.') + '</p></div></td></tr>');
                    $('#inv-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="7"><div class="sms-empty"><strong>Unable to load invoices</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }
    function openConfirm(mode, id) {
        pendingMode = mode; pendingId = id;
        var d = document.getElementById('inv-confirm'); if (!d) return;
        var bulk = mode === 'bulk';
        $('#inv-confirm-title').text(bulk ? 'Delete selected invoices?' : 'Delete invoice?');
        $('#inv-confirm-description').text(bulk ? 'Permanently delete all selected invoices? This cannot be undone.' : 'Permanently delete this invoice? This cannot be undone.');
        $('#inv-confirm-submit').prop('disabled', false).text('Delete');
        $('#inv-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() {
        var d = document.getElementById('inv-confirm');
        if (d && d.open) d.close();
        pendingMode = ''; pendingId = '';
    }
    function copyText(text) {
        var ok = function () { notice('success', 'Copied!', 'Invoice URL copied successfully.'); };
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(ok); return; }
        var ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.left = '-9999px';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); ok(); } catch (e) {}
        document.body.removeChild(ta);
    }
    function openChangeStatusModel(id, status) {
        var m = document.getElementById('model-manageStatus');
        m.querySelector('input[name="invoice-id"]').value = id || '';
        setStatusOpt(status);
        $('#model-manageStatus').modal('show');
    }

    $(document).on('click.invPage', '#inv-workspace #statusTabs button', function () {
        var b = this;
        document.querySelectorAll('#inv-workspace #statusTabs button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        load_data_list(1);
    });
    $(document).on('input.invPage search.invPage', '#inv-workspace .search_input', function () {
        clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260);
    });
    $(document).on('change.invPage', '#inv-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.invPage', '#inv-pagination button[data-page]', function () {
        var p = $(this).data('page'); if (p) load_data_list(p);
    });
    $(document).on('click.invPage', '#inv-apply-filters', function () { load_data_list(1); });
    $(document).on('click.invPage', '#inv-reset-filters', function () {
        $('.filter-tab-data input').val(''); $('.filter-tab-data select').prop('selectedIndex', 0); load_data_list(1);
    });
    $(document).on('change.invPage', '#inv-workspace .select-all', function () {
        var c = this.checked;
        document.querySelectorAll('#inv-workspace .rowCheckbox').forEach(function (cb) { cb.checked = c; });
        updateSelection();
    });
    $(document).on('change.invPage', '#inv-workspace .rowCheckbox', updateSelection);
    $(document).on('click.invPage', '#inv-workspace .inv-open-edit', function () {
        var id = this.getAttribute('data-id');
        load_content('Edit Invoice', ADMIN_URL + '/invoice/edit?i_id=' + id, 'nav-item-invoice');
    });
    $(document).on('click.invPage', '#inv-workspace .inv-copy', function () { copyText(INVOICE_URL + this.getAttribute('data-id')); });
    $(document).on('click.invPage', '#inv-workspace .inv-status-btn', function () {
        openChangeStatusModel(this.getAttribute('data-id'), this.getAttribute('data-status'));
    });
    $(document).on('click.invPage', '#inv-workspace .inv-delete-btn', function () { openConfirm('delete', this.getAttribute('data-id')); });
    $(document).on('click.invPage', '[data-action="close-inv-confirm"]', closeConfirm);

    $(document).on('click.invPage', '#inv-columns-btn', function (e) {
        e.stopPropagation();
        var m = document.getElementById('inv-columns-menu'); if (!m) return;
        if (m.hidden) { m.hidden = false; this.setAttribute('aria-expanded', 'true'); posColsMenu(); } else { closeColsMenu(); }
    });
    $(document).on('click.invPage', '#inv-columns-menu', function (e) { e.stopPropagation(); });
    $(document).on('change.invPage', '#inv-columns-menu input[data-col-toggle]', function () {
        var c = this.getAttribute('data-col-toggle');
        var h = readHidden().filter(function (x) { return x !== c; });
        if (!this.checked) h.push(c);
        writeHidden(h); applyCols();
    });
    $(document).on('click.invPage', '#inv-columns-reset', function () { writeHidden([]); applyCols(); });
    $(document).on('click.invPage', function (e) {
        var m = document.getElementById('inv-columns-menu'), b = document.getElementById('inv-columns-btn');
        if (m && !m.hidden && !m.contains(e.target) && (!b || !b.contains(e.target))) closeColsMenu();
        var d = document.getElementById('inv-confirm');
        if (d && d.open && e.target === d) closeConfirm();
    });
    $(document).on('keydown.invPage', function (e) { if (e.key === 'Escape') closeColsMenu(); });

    $(document).on('click.invPage', '#model-bulkAction .iv-option', function () { setBulk(this.getAttribute('data-bulk-val')); });
    $(document).on('click.invPage', '#model-manageStatus .iv-option', function () { setStatusOpt(this.getAttribute('data-status-val')); });
    $(document).on('keydown.invPage', '.inv-modal .iv-option', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
    });
    $(document).on('click.invPage', '#inv-bulk-confirm', function () {
        if (!$('#model-bulkActionID').val()) { notice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '');
    });

    $(document).on('submit.invPage', '#inv-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#inv-confirm-error'), $btn = $('#inv-confirm-submit');
        $err.prop('hidden', true);
        $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'invoice-bulk-action', csrf_token: getCsrf(), actionID: 'deleted', selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#inv-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'invoice-delete', csrf_token: getCsrf(), ItemID: pendingId };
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
                    $btn.prop('disabled', false).text('Delete');
                }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text('Delete'); }
        });
    });

    $(document).on('submit.invPage', '.form-manageStatus', function (e) {
        e.preventDefault();
        if (!$('#invoice-status').val()) { notice('error', 'Status Required', 'Please choose a status.'); return; }
        var $btn = $('.btn-manageStatus'), orig = $btn.text();
        $btn.prop('disabled', true).text('Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: $(this).serialize(), dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                $('#model-manageStatus').modal('hide');
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { notice('success', res.title, res.message); load_data_list(currentPage); }
                else { notice('error', res && res.title, res && res.message); }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    window.load_data_list = load_data_list;
    window.openChangeStatusModel = openChangeStatusModel;
    window.deleteItem = function (id) { openConfirm('delete', id); };

    applyCols();
    load_data_list(1);
})(jQuery);
</script>
