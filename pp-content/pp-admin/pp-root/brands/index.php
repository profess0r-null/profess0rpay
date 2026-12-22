<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $brPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $brUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($brPermData, 'brands', $brUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($brPermData, 'brands', 'create', $brUserRole);
    $allowEdit   = hasPermission($brPermData, 'brands', 'edit',   $brUserRole);
    $allowDelete = hasPermission($brPermData, 'brands', 'delete', $brUserRole);
?>

<style>
<?php
$brStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#br-workspace', '#br-summary', '#br-pagination', '#br-filter-count'],
    $brStyles
);
?>
#br-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#br-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#br-workspace .sms-panel{width:100%;flex:1 1 auto}
#br-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#br-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#br-workspace .br-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#br-workspace .br-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#br-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#br-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
#br-workspace .br-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#br-workspace #br-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#br-workspace #br-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#br-workspace table{width:100%;margin:0;min-width:0}
#br-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#br-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#br-workspace table tbody tr{height:auto}
#br-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#br-workspace .sms-action-cell{padding-right:18px!important}
#br-workspace .sms-search input{box-shadow:none}
#br-workspace .br-wrap{display:flex;align-items:center;gap:11px;min-width:180px}
#br-workspace .br-avatar{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:13.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none}
#br-workspace .br-title-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#br-workspace .br-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#br-workspace .br-sub{font-size:13px;color:var(--tblr-secondary,#667382);line-height:1.35}
#br-workspace .br-pill{display:inline-flex;align-items:center;padding:2px 8px;border-radius:9999px;font-size:11.5px;font-weight:600;border:1px solid transparent}
#br-workspace .br-pill.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#br-workspace .br-pill.zinc{background:var(--pp-dark-soft, #f4f4f5);border-color:var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #71717a)}
#br-workspace .br-date{font-size:14px;color:var(--tblr-secondary,#667382)}
#br-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#br-workspace .sms-inline-actions .sms-link{font-size:14px}
#br-workspace .sms-footer{border-radius:0 0 12px 12px}
#br-workspace #br-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#br-workspace #br-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#br-workspace #br-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#br-workspace #br-pagination .disabled{opacity:.55;pointer-events:none}
#br-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}

.br-modal .modal-dialog{max-width:440px}
.br-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.br-modal .modal-header{padding:17px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff)}
.br-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.br-modal .modal-body{padding:18px 22px;background:var(--pp-dark-surface, #fff)}
.br-modal .brm-sub{margin:0 0 12px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
.br-modal .brm-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.br-modal .brm-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.br-modal .brm-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.br-modal .brm-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;background:var(--pp-dark-red-bg, #fff1f2);border:1px solid var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
.br-modal .brm-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.br-modal .brm-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);flex:1}
.br-modal .brm-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #fff);flex:none}
.br-modal .brm-option.is-selected.is-danger .brm-check{border-color:#dc2626;background:#dc2626;box-shadow:inset 0 0 0 3px #fff}
.br-modal .modal-footer{padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:space-between;gap:10px}
.br-modal .brm-btn{height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer}
.br-modal .brm-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
.br-modal .brm-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
.br-modal .brm-btn.danger:hover{background:#b91c1c}
[data-bs-theme="dark"] #br-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] .br-modal .modal-content,[data-bs-theme="dark"] .br-modal .modal-header,[data-bs-theme="dark"] .br-modal .modal-body,[data-bs-theme="dark"] .br-modal .brm-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .br-modal .modal-title,[data-bs-theme="dark"] .br-modal .brm-title{color:#f4f4f5}
[data-bs-theme="dark"] .br-modal .modal-footer{background:#111114;border-color:#27272a}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Brands</span></div>
                <h2 class="page-title">Brands</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <a href="javascript:void(0)" onclick="load_content('Brands','<?php echo $site_url.$path_admin ?>/brands/create','nav-item-brands')" class="btn btn-primary" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Create Brand
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="br-workspace">
    <div class="container-xl">
        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon br-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#brFilterOffcanvas" aria-controls="brFilterOffcanvas" title="Filter" aria-label="Filter brands">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="br-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="br-toolbar-left">
                            <?php if ($allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="br-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search brands">
                            </label>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all brands"></th>
                                    <th>Brand</th>
                                    <th>Created Date</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="br-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Brands per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="br-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <dialog id="br-confirm" class="sms-dialog sms-confirm" aria-labelledby="br-confirm-title">
        <form id="br-confirm-form">
            <header><h3 id="br-confirm-title">Delete brand?</h3></header>
            <div class="sms-dialog-body">
                <p id="br-confirm-description">Are you sure you want to continue?</p>
                <div id="br-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-br-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="br-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="brFilterOffcanvas" aria-labelledby="brFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="brFilterLabel" style="font-size:16px;font-weight:600;">Filter Brands</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Created From</label>
            <input type="date" class="form-control" id="filter-created-from">
        </div>
        <div class="mb-3">
            <label class="form-label">Created Until</label>
            <input type="date" class="form-control" id="filter-created-until">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" id="br-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="br-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade br-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Brands</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="brm-sub">Choose an action to apply to all selected brands:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <?php if ($allowDelete): ?>
                <div class="brm-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                    <span class="brm-icon"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                    <span class="brm-title">Delete Selected</span>
                    <span class="brm-check"></span>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="brm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="brm-btn danger" id="br-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var ADMIN_URL    = <?= json_encode($site_url . $path_admin, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_EDIT = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_DEL  = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '';

    $(document).off('.brPage');

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function getCsrf() { return $('input[name="csrf_token_default"]').val() || ''; }
    function syncCsrf(t) { if (!t) return; document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; }); }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }
    function updateBadge() {
        var n = 0;
        if (($('#filter-created-from').val() || '') !== '') n++;
        if (($('#filter-created-until').val() || '') !== '') n++;
        var el = document.getElementById('br-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#br-workspace .rowCheckbox:not(:disabled)');
        var c = document.querySelectorAll('#br-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#br-workspace .select-all');
        var bulk = document.querySelector('#br-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .brm-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function emptyPager() {
        $('#br-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }

    function renderRow(item) {
        var id = esc(item.id);
        var idName = String(item.identify_name || '').trim() || 'Brand';
        var bName = (item.name && item.name !== '--') ? String(item.name).trim() : '';
        var initials = idName.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'BR';
        var locked = (String(item.deleteable) === 'false');
        var isPrimary = (item.is_primary === true || String(item.is_primary) === 'true');
        var isActive = (item.is_active === true || String(item.is_active) === 'true');
        var badge = isPrimary ? '<span class="br-pill cobalt">Primary</span>' : (isActive ? '<span class="br-pill cobalt">Active</span>' : '');
        var click = (allowEdit && !locked) ? ' class="br-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';

        var acts = '';
        if (locked) {
            acts = '<span class="br-pill zinc">' + (isPrimary ? 'Protected' : 'Active') + '</span>';
        } else {
            if (allowEdit) acts += '<button type="button" class="sms-link br-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
            if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link br-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';
        }

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select brand"' + (locked ? ' disabled' : '') + '></td>' +
            '<td' + click + '><div class="br-wrap"><span class="br-avatar">' + esc(initials) + '</span><div><div class="br-title-row"><span class="br-name">' + esc(idName) + '</span>' + badge + '</div>' + (bName ? '<div class="br-sub">' + esc(bName) + '</div>' : '') + '</div></div></td>' +
            '<td' + click + '><span class="br-date">' + esc(item.created_date) + '</span></td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#br-workspace .table-data-list');
        tbody.html('<tr><td colspan="4" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'all-brand-list', csrf_token: getCsrf(),
                search_input: $('#br-workspace .search_input').val() || '',
                show_limit: $('#br-workspace .show_limit').val(),
                page: currentPage,
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#br-summary').html(res.datatableInfo || '');
                    $('#br-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="4"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg><strong>' + esc((res && res.title) || 'No brands found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Create a new brand or adjust your filters.') + '</p></div></td></tr>');
                    $('#br-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="4"><div class="sms-empty"><strong>Unable to load brands</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }

    function openConfirm(mode, id) {
        pendingMode = mode; pendingId = id || '';
        var d = document.getElementById('br-confirm'); if (!d) return;
        $('#br-confirm-title').text(mode === 'bulk' ? 'Delete selected brands?' : 'Delete brand?');
        $('#br-confirm-description').text(mode === 'bulk' ? 'Permanently delete all selected brands? This cannot be undone.' : 'Permanently delete this brand? This cannot be undone.');
        $('#br-confirm-submit').prop('disabled', false).text('Delete');
        $('#br-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() { var d = document.getElementById('br-confirm'); if (d && d.open) d.close(); pendingMode = ''; pendingId = ''; }

    $(document).on('input.brPage search.brPage', '#br-workspace .search_input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260); });
    $(document).on('change.brPage', '#br-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.brPage', '#br-pagination button[data-page]', function () { var p = $(this).data('page'); if (p) load_data_list(p); });
    $(document).on('click.brPage', '#br-apply-filters', function () { load_data_list(1); });
    $(document).on('click.brPage', '#br-reset-filters', function () { $('.filter-tab-data input').val(''); load_data_list(1); });
    $(document).on('change.brPage', '#br-workspace .select-all', function () { var c = this.checked; document.querySelectorAll('#br-workspace .rowCheckbox:not(:disabled)').forEach(function (cb) { cb.checked = c; }); updateSelection(); });
    $(document).on('change.brPage', '#br-workspace .rowCheckbox', updateSelection);

    $(document).on('click.brPage', '#br-workspace .br-open-edit', function () { load_content('Edit Brand', ADMIN_URL + '/brands/edit?b_id=' + this.getAttribute('data-id'), 'nav-item-brands'); });
    $(document).on('click.brPage', '#br-workspace .br-delete-btn', function () { openConfirm('delete', this.getAttribute('data-id')); });
    $(document).on('click.brPage', '[data-action="close-br-confirm"]', closeConfirm);
    $(document).on('click.brPage', function (e) { var d = document.getElementById('br-confirm'); if (d && d.open && e.target === d) closeConfirm(); });

    $(document).on('click.brPage', '#model-bulkAction .brm-option', function () { setBulk(this.getAttribute('data-bulk-val')); });
    $(document).on('click.brPage', '#br-bulk-confirm', function () {
        if (!$('#model-bulkActionID').val()) { notice('error', 'Action Required', 'Please select an action to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '');
    });

    $(document).on('submit.brPage', '#br-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#br-confirm-error'), $btn = $('#br-confirm-submit');
        $err.prop('hidden', true); $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'brand-bulk-action', csrf_token: getCsrf(), actionID: 'deleted', selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#br-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'brand-delete', csrf_token: getCsrf(), ItemID: pendingId };
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: payload, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    closeConfirm(); setBulk('');
                    notice('success', res.title, res.message);
                    location.reload();
                } else {
                    $err.text((res && res.message) || 'Action failed.').prop('hidden', false);
                    $btn.prop('disabled', false).text('Delete');
                }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text('Delete'); }
        });
    });

    window.load_data_list = load_data_list;
    window.deleteItem = function (id) { openConfirm('delete', id); };

    load_data_list(1);
})(jQuery);
</script>
