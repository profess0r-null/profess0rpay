<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $smPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $smRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($smPerm, 'staff_management', $smRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate     = hasPermission($smPerm, 'staff', 'create', $smRole);
    $allowEdit       = hasPermission($smPerm, 'staff', 'edit', $smRole);
    $allowDelete     = hasPermission($smPerm, 'staff', 'delete', $smRole);
    $allowPermission = hasPermission($smPerm, 'staff', 'view_permission_list', $smRole);
?>
<style>
<?php
$smStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#sm-workspace', '#sm-summary', '#sm-pagination', '#sm-filter-count'],
    $smStyles
);
?>
#sm-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#sm-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#sm-workspace .sms-panel{width:100%;flex:1 1 auto}
#sm-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#sm-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#sm-workspace .sm-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#sm-workspace .sm-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#sm-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;box-shadow:none}
#sm-workspace .bulk-action:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#sm-workspace .sm-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#sm-workspace #sm-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#sm-workspace #sm-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#sm-workspace table{width:100%;margin:0;min-width:0}
#sm-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 12px}
#sm-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#sm-workspace table tbody tr{height:auto}
#sm-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#sm-workspace .sms-action-cell{padding-right:18px!important;text-align:right}
#sm-workspace .sms-search input{box-shadow:none}

#sm-workspace .sm-staff-cell{display:flex;align-items:center;gap:10px;min-width:180px}
#sm-workspace .sm-avatar{width:34px;height:34px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none;text-transform:uppercase}
#sm-workspace .sm-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#sm-workspace .sm-email{font-size:13px;color:var(--tblr-secondary,#667382)}
#sm-workspace .sm-code{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#fafafa;border:1px solid #e4e4e7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:13px;color:#3f3f46}
#sm-workspace .sm-role-pill{display:inline-flex;align-items:center;padding:2px 9px;border-radius:9999px;background:#f4f4f5;border:1px solid #e4e4e7;color:#3f3f46;font-size:12.5px;font-weight:600;text-transform:capitalize}
#sm-workspace .sm-date{font-size:14px;color:var(--tblr-secondary,#667382);font-variant-numeric:tabular-nums;white-space:nowrap}
#sm-workspace .sm-status{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;font-size:12.5px;font-weight:600;white-space:nowrap;border:1px solid transparent}
#sm-workspace .sm-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#sm-workspace .sm-status.active{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#sm-workspace .sm-status.suspend{background:#fff1f2;border-color:#fecdd3;color:#be123c}
#sm-workspace .sm-status.other{background:#f4f4f5;border-color:#e4e4e7;color:#52525b}

#sm-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#sm-workspace .sms-inline-actions .sms-link{font-size:14px;display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#sm-workspace .sms-inline-actions .sms-link:hover{color:#1d4ed8}
#sm-workspace .sms-inline-actions .sms-link.danger{color:#dc2626}
#sm-workspace .sms-inline-actions .sms-link.danger:hover{color:#b91c1c}
#sm-workspace .sms-inline-actions .sms-link svg{width:17px;height:17px;fill:currentColor;stroke:none}
#sm-workspace .sms-columns-menu{z-index:1060}
#sm-workspace .sms-footer{border-radius:0 0 12px 12px}
#sm-workspace #sm-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#sm-workspace #sm-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#sm-workspace #sm-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#sm-workspace #sm-pagination .disabled{opacity:.55;pointer-events:none}
#sm-workspace .sms-confirm p{margin:0;color:#52525b;line-height:1.5}
#sm-workspace .sms-button.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#sm-workspace .sms-button.primary:hover{background:#1d4ed8;border-color:#1d4ed8}

#sm-workspace.sm-hide-username [data-column="username"],
#sm-workspace.sm-hide-role [data-column="role"],
#sm-workspace.sm-hide-created [data-column="created"],
#sm-workspace.sm-hide-status [data-column="status"]{display:none}

[data-bs-theme="dark"] #sm-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #sm-workspace .sm-avatar{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #sm-workspace .sm-code,
[data-bs-theme="dark"] #sm-workspace .sm-role-pill{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #sm-workspace .sm-status.active{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #sm-workspace .sm-status.suspend{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Staff Management</span></div>
                <h2 class="page-title">Staff Management</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="btn btn-primary" onclick="load_content('Create Staff','<?php echo $site_url.$path_admin ?>/staff-management/create','nav-item-staff-management')" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;height:38px;padding:0 15px;display:inline-flex;align-items:center;gap:6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Create Staff
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="sm-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Staff status">
            <button type="button" role="tab" data-status="" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All Staff
            </button>
            <button type="button" role="tab" data-status="active" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                Active
            </button>
            <button type="button" role="tab" data-status="suspend" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd"/></svg>
                Suspended
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon sm-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#smFilterOffcanvas" aria-controls="smFilterOffcanvas" title="Filter" aria-label="Filter staff">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="sm-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="sm-toolbar-left">
                            <?php if ($allowEdit || $allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" id="sm-bulk-open">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="sm-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search staff">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="sm-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="sm-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all staff"></th>
                                    <th data-column="staff">Staff</th>
                                    <th data-column="username">Username</th>
                                    <th data-column="role">Role</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="sm-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Staff per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="sm-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="sm-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="sm-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="username" checked> Username</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="role" checked> Role</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="sm-confirm" class="sms-dialog sms-confirm" aria-labelledby="sm-confirm-title">
        <header><h3 id="sm-confirm-title">Delete staff member?</h3></header>
        <div class="sms-dialog-body">
            <p id="sm-confirm-description">Permanently delete this staff account? This cannot be undone.</p>
        </div>
        <footer>
            <button type="button" class="sms-button" id="sm-del-cancel">Cancel</button>
            <button type="button" class="sms-button danger" id="sm-del-confirm">Delete</button>
        </footer>
    </dialog>

    <dialog id="sm-bulk-dialog" class="sms-dialog sms-confirm" aria-labelledby="sm-bulk-title">
        <header><h3 id="sm-bulk-title">Action for Selected Staff</h3></header>
        <div class="sms-dialog-body">
            <label for="model-bulkActionID" class="form-label fw-semibold">Action <span class="text-danger">*</span></label>
            <select class="form-select" id="model-bulkActionID">
                <option value="" selected>Select an action</option>
                <?= $allowEdit ? '<option value="activated">Activate Selected</option>' : '' ?>
                <?= $allowEdit ? '<option value="suspended">Suspend Selected</option>' : '' ?>
                <?= $allowDelete ? '<option value="deleted">Delete Selected</option>' : '' ?>
            </select>
        </div>
        <footer>
            <button type="button" class="sms-button" id="sm-bulk-cancel">Cancel</button>
            <button type="button" class="sms-button primary" id="sm-bulk-confirm">Confirm</button>
        </footer>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="smFilterOffcanvas" aria-labelledby="smFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="smFilterLabel" style="font-size:16px;font-weight:600;">Filter Staff</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="suspend">Suspended</option>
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
            <button type="button" class="btn btn-primary" id="sm-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="sm-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var BASE_URL     = <?= json_encode($site_url . $path_admin . '/staff-management', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var allowEdit       = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete     = <?= $allowDelete ? 'true' : 'false' ?>;
    var allowPermission = <?= $allowPermission ? 'true' : 'false' ?>;
    var pendingDeleteId = '';
    var searchTimer = null;

    function esc(v) { return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function initials(name) { return (String(name || '?').trim().slice(0, 2) || '?').toUpperCase(); }
    function syncCsrf(tok) {
        if (!tok) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = tok; });
    }
    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title || (ok ? 'Success' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    function updateFilterBadge() {
        var count = 0;
        if ($('#filter-status').val()) count++;
        if ($('#filter-created-from').val()) count++;
        if ($('#filter-created-until').val()) count++;
        var badge = document.getElementById('sm-filter-count');
        if (badge) {
            badge.textContent = String(count);
            badge.classList.toggle('has-active', count > 0);
        }
    }

    function updateSelection() {
        var selected = document.querySelectorAll('#sm-workspace .rowCheckbox:checked');
        var allBoxes = document.querySelectorAll('#sm-workspace .rowCheckbox');
        var selectAll = document.querySelector('#sm-workspace .select-all');
        if (selectAll) selectAll.checked = allBoxes.length > 0 && selected.length === allBoxes.length;
        var cnt = document.getElementById('bulkActionBTN-count');
        if (cnt) cnt.textContent = '(' + selected.length + ')';
        var bulkBtn = document.getElementById('sm-bulk-open');
        if (bulkBtn) bulkBtn.classList.toggle('d-none', selected.length === 0);
    }

    function load_data_list(page) {
        updateFilterBadge();
        var tbody = $('#sm-workspace .table-data-list');
        tbody.html('<tr><td colspan="7" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"><span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'staff-management-list',
                csrf_token: $('input[name="csrf_token_default"]').val() || '',
                search_input: $('#sm-workspace .search_input').val() || '',
                show_limit: $('#sm-workspace .show_limit').val(),
                page: page || 1,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    var html = res.response.map(function (item) {
                        var st = String(item.status || '').toLowerCase();
                        var stCls = st === 'active' ? 'active' : (st === 'suspend' ? 'suspend' : 'other');
                        var stLbl = st ? st.charAt(0).toUpperCase() + st.slice(1) : 'Unknown';
                        var editUrl = BASE_URL + '/edit?staff=' + encodeURIComponent(item.id);
                        var permUrl = BASE_URL + '/permissions-list?staff=' + encodeURIComponent(item.id);
                        var rowClick = allowEdit ? ' style="cursor:pointer;" onclick="load_content(\'Edit Staff\',\'' + esc(editUrl) + '\',\'nav-item-staff-management\')"' : '';

                        var acts = '';
                        if (allowPermission) {
                            acts += '<button type="button" class="sms-link" onclick="load_content(\'Permissions List\',\'' + esc(permUrl) + '\',\'nav-item-staff-management\')">' +
                                '<svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M9.661 2.237a.531.531 0 0 1 .678 0 11.947 11.947 0 0 0 7.078 2.749.5.5 0 0 1 .479.425c.069.52.104 1.05.104 1.59 0 5.162-3.26 9.563-7.834 11.256a.48.48 0 0 1-.332 0C5.26 16.564 2 12.163 2 7c0-.538.035-1.069.104-1.589a.5.5 0 0 1 .48-.425 11.947 11.947 0 0 0 7.077-2.75Zm4.196 5.954a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>Permissions</button>';
                        }
                        if (allowEdit) {
                            acts += '<button type="button" class="sms-link" onclick="load_content(\'Edit Staff\',\'' + esc(editUrl) + '\',\'nav-item-staff-management\')">' +
                                '<svg viewBox="0 0 20 20"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>Edit</button>';
                        }
                        if (allowDelete) {
                            acts += '<button type="button" class="sms-link danger sm-del-trigger" data-id="' + esc(item.id) + '" data-name="' + esc(item.name) + '">' +
                                '<svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>Delete</button>';
                        }

                        return '<tr data-id="' + esc(item.id) + '">' +
                            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select staff"></td>' +
                            '<td data-column="staff"' + rowClick + '><div class="sm-staff-cell"><span class="sm-avatar">' + esc(initials(item.name)) + '</span><div><div class="sm-name">' + esc(item.name) + '</div><div class="sm-email">' + esc(item.email) + '</div></div></div></td>' +
                            '<td data-column="username"' + rowClick + '><span class="sm-code">' + esc(item.username) + '</span></td>' +
                            '<td data-column="role"' + rowClick + '><span class="sm-role-pill">' + esc(item.role) + '</span></td>' +
                            '<td data-column="created"' + rowClick + ' class="sm-date">' + esc(item.created_date) + '</td>' +
                            '<td data-column="status"' + rowClick + '><span class="sm-status ' + stCls + '">' + esc(stLbl) + '</span></td>' +
                            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td>' +
                        '</tr>';
                    }).join('');
                    tbody.html(html);
                    $('#sm-summary').html(res.datatableInfo || '');
                    $('#sm-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="7"><div class="sms-empty">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>' +
                        '<strong>' + esc((res && res.title) || 'No staff found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Try another search query or create a new staff member.') + '</p></div></td></tr>');
                    $('#sm-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    $('#sm-pagination').html('');
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="7"><div class="sms-empty"><strong>Unable to load staff</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice(false);
            }
        });
    }

    // Columns Menu
    var colBtn = document.getElementById('sm-columns-btn');
    var colMenu = document.getElementById('sm-columns-menu');
    var workspace = document.getElementById('sm-workspace');
    if (colBtn && colMenu) {
        colBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isHidden = colMenu.hidden;
            colMenu.hidden = !isHidden;
            colBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            if (isHidden) {
                var r = colBtn.getBoundingClientRect();
                colMenu.style.position = 'fixed';
                colMenu.style.top = (r.bottom + 6) + 'px';
                colMenu.style.right = (window.innerWidth - r.right) + 'px';
            }
        });
        jQuery(document).off('click.ppColMenu').on('click.ppColMenu', function (e) {
            if (!colMenu.hidden && !colMenu.contains(e.target) && e.target !== colBtn) {
                colMenu.hidden = true;
                colBtn.setAttribute('aria-expanded', 'false');
            }
        });
        colMenu.querySelectorAll('[data-col-toggle]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                workspace.classList.toggle('sm-hide-' + this.dataset.colToggle, !this.checked);
            });
        });
        document.getElementById('sm-columns-reset').addEventListener('click', function () {
            colMenu.querySelectorAll('[data-col-toggle]').forEach(function (cb) {
                cb.checked = true;
                workspace.classList.remove('sm-hide-' + cb.dataset.colToggle);
            });
        });
    }

    // Status Tabs synced with Offcanvas Status Select
    function syncStatusTabs(val) {
        document.querySelectorAll('#sm-workspace #statusTabs button').forEach(function (b) {
            b.setAttribute('aria-pressed', (b.getAttribute('data-status') || '') === (val || '') ? 'true' : 'false');
        });
    }
    $('#sm-workspace #statusTabs').on('click', 'button', function () {
        var val = this.getAttribute('data-status') || '';
        $('#filter-status').val(val);
        syncStatusTabs(val);
        load_data_list(1);
    });

    // Search, Per Page, Offcanvas Filters
    $('#sm-workspace .search_input').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { load_data_list(1); }, 250);
    });
    $('#sm-workspace .show_limit').on('change', function () { load_data_list(1); });
    $('#sm-apply-filters').on('click', function () {
        syncStatusTabs($('#filter-status').val() || '');
        load_data_list(1);
    });
    $('#sm-reset-filters').on('click', function () {
        $('#filter-status').val('');
        $('#filter-created-from').val('');
        $('#filter-created-until').val('');
        syncStatusTabs('');
        load_data_list(1);
    });

    // Checkboxes & Pagination
    $('#sm-workspace').on('change', '.select-all', function () {
        var checked = this.checked;
        document.querySelectorAll('#sm-workspace .rowCheckbox').forEach(function (cb) { cb.checked = checked; });
        updateSelection();
    });
    $('#sm-workspace').on('change', '.rowCheckbox', updateSelection);
    $('#sm-workspace').on('click', '#sm-pagination button', function () {
        var p = $(this).data('page');
        if (p) load_data_list(p);
    });

    // Delete Confirm Dialog
    var delDlg = document.getElementById('sm-confirm');
    var delConfirm = document.getElementById('sm-del-confirm');
    var delCancel = document.getElementById('sm-del-cancel');
    $('#sm-workspace').on('click', '.sm-del-trigger', function () {
        pendingDeleteId = $(this).data('id') || '';
        var nm = $(this).data('name') || 'this staff account';
        document.getElementById('sm-confirm-description').innerHTML = 'Permanently delete <strong>' + esc(nm) + '</strong>? This action cannot be undone.';
        delDlg.showModal();
    });
    delCancel.addEventListener('click', function () { if (delDlg.open) delDlg.close(); });
    delDlg.addEventListener('click', function (e) { if (e.target === delDlg && !delConfirm.disabled) delDlg.close(); });
    delConfirm.addEventListener('click', function () {
        if (!pendingDeleteId) return;
        var orig = delConfirm.textContent;
        delConfirm.disabled = delCancel.disabled = true;
        delConfirm.textContent = 'Deleting...';
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'staff-delete', csrf_token: $('input[name="csrf_token_default"]').val() || '', ItemID: pendingDeleteId },
            success: function (res) {
                delConfirm.disabled = delCancel.disabled = false;
                delConfirm.textContent = orig;
                syncCsrf(res && res.csrf_token);
                if (delDlg.open) delDlg.close();
                if (res && res.status === 'true') { notice(true, res.title, res.message); load_data_list(1); }
                else notice(false, res && res.title, res && res.message);
            },
            error: function () {
                delConfirm.disabled = delCancel.disabled = false;
                delConfirm.textContent = orig;
                if (delDlg.open) delDlg.close();
                notice(false);
            }
        });
    });

    // Bulk Dialog
    var bulkDlg = document.getElementById('sm-bulk-dialog');
    var bulkConfirm = document.getElementById('sm-bulk-confirm');
    var bulkCancel = document.getElementById('sm-bulk-cancel');
    var bulkOpen = document.getElementById('sm-bulk-open');
    if (bulkOpen && bulkDlg) {
        bulkOpen.addEventListener('click', function () {
            document.getElementById('model-bulkActionID').selectedIndex = 0;
            bulkDlg.showModal();
        });
        bulkCancel.addEventListener('click', function () { if (bulkDlg.open) bulkDlg.close(); });
        bulkDlg.addEventListener('click', function (e) { if (e.target === bulkDlg && !bulkConfirm.disabled) bulkDlg.close(); });
        bulkConfirm.addEventListener('click', function () {
            var actionID = document.getElementById('model-bulkActionID').value;
            if (!actionID) { notice(false, 'Action Required', 'Please select an action to proceed.'); return; }
            var selectedRows = Array.from(document.querySelectorAll('#sm-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; });
            if (!selectedRows.length) return;
            var orig = bulkConfirm.textContent;
            bulkConfirm.disabled = bulkCancel.disabled = true;
            bulkConfirm.textContent = 'Applying...';
            $.ajax({
                type: 'POST', url: ENDPOINT_URL, dataType: 'json',
                data: { action: 'staff-bulk-action', csrf_token: $('input[name="csrf_token_default"]').val() || '', actionID: actionID, selected_ids: JSON.stringify(selectedRows) },
                success: function (res) {
                    bulkConfirm.disabled = bulkCancel.disabled = false;
                    bulkConfirm.textContent = orig;
                    syncCsrf(res && res.csrf_token);
                    if (bulkDlg.open) bulkDlg.close();
                    if (res && res.status === 'true') { notice(true, res.title, res.message); load_data_list(1); }
                    else notice(false, res && res.title, res && res.message);
                },
                error: function () {
                    bulkConfirm.disabled = bulkCancel.disabled = false;
                    bulkConfirm.textContent = orig;
                    if (bulkDlg.open) bulkDlg.close();
                    notice(false);
                }
            });
        });
    }

    window.load_data_list = load_data_list;
    load_data_list(1);
})(jQuery);
</script>
