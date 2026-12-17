<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$smPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$smRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($smPerm, 'staff_management', $smRole) || !hasPermission($smPerm, 'staff', 'view_permission_list', $smRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$staff_id = getParam($params, 'staff');

if ($staff_id === null) {
    http_response_code(403);
    exit('Invalid staff id');
} else {
    $staff_id = escape_string($staff_id);
    $response_staff = json_decode(getData($db_prefix . 'admin', 'WHERE a_id = "' . $staff_id . '" AND role = "staff"'), true);
    if ($response_staff['status'] == true) {
        if ($global_user_response['response'][0]['id'] == $staff_id) {
            http_response_code(403);
            exit("You can't edit your info");
        }
    } else {
        http_response_code(403);
        exit('Direct access not allowed');
    }
}

// Target staff must share a brand the caller manages (admin: all brands).
$smManagedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
if ($smManagedBrandIds !== null) {
    $smTargetPerms = json_decode(getData($db_prefix . 'permission', 'WHERE a_id = "' . $staff_id . '"'), true);
    $smSharesManagedBrand = false;
    foreach (($smTargetPerms['response'] ?? []) as $smTargetPermRow) {
        if (in_array((string)$smTargetPermRow['brand_id'], $smManagedBrandIds, true)) {
            $smSharesManagedBrand = true;
            break;
        }
    }
    if (!$smSharesManagedBrand) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }
}

$staffRow      = $response_staff['response'][0];
$allowAssign   = hasPermission($smPerm, 'staff', 'assign_brand_to', $smRole);
$allowEditPerm = hasPermission($smPerm, 'staff', 'edit_permission', $smRole);
$allowDelPerm  = hasPermission($smPerm, 'staff', 'delete_permission_of', $smRole);
?>
<style>
<?php
$smpStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#smp-workspace', '#smp-summary', '#smp-pagination', '#smp-filter-count'],
    $smpStyles
);
?>
#smp-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#smp-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#smp-workspace .sms-panel{width:100%;flex:1 1 auto}
#smp-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#smp-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#smp-workspace .smp-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#smp-workspace .smp-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#smp-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;box-shadow:none}
#smp-workspace .bulk-action:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#smp-workspace .smp-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#smp-workspace #smp-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#smp-workspace #smp-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#smp-workspace table{width:100%;margin:0;min-width:0}
#smp-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 12px}
#smp-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#smp-workspace table tbody tr{height:auto}
#smp-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#smp-workspace .sms-action-cell{padding-right:18px!important;text-align:right}
#smp-workspace .sms-search input{box-shadow:none}

.smp-staff-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12.5px;font-weight:600}
#smp-workspace .smp-brand-name{font-size:15px;font-weight:600;color:var(--tblr-body-color,#182433)}
#smp-workspace .smp-brand-sub{font-size:13px;color:var(--tblr-secondary,#667382)}
#smp-workspace .smp-date{font-size:14px;color:var(--tblr-secondary,#667382);font-variant-numeric:tabular-nums;white-space:nowrap}
#smp-workspace .smp-status{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;font-size:12.5px;font-weight:600;white-space:nowrap;border:1px solid transparent}
#smp-workspace .smp-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#smp-workspace .smp-status.active{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#smp-workspace .smp-status.suspend{background:#fff1f2;border-color:#fecdd3;color:#be123c}
#smp-workspace .smp-status.other{background:#f4f4f5;border-color:#e4e4e7;color:#52525b}

#smp-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#smp-workspace .sms-inline-actions .sms-link{font-size:14px;display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#smp-workspace .sms-inline-actions .sms-link:hover{color:#1d4ed8}
#smp-workspace .sms-inline-actions .sms-link.danger{color:#dc2626}
#smp-workspace .sms-inline-actions .sms-link.danger:hover{color:#b91c1c}
#smp-workspace .sms-inline-actions .sms-link svg{width:17px;height:17px;fill:currentColor;stroke:none}
#smp-workspace .sms-columns-menu{z-index:1060}
#smp-workspace .sms-footer{border-radius:0 0 12px 12px}
#smp-workspace #smp-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#smp-workspace #smp-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#smp-workspace #smp-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#smp-workspace #smp-pagination .disabled{opacity:.55;pointer-events:none}
#smp-workspace .sms-confirm p{margin:0;color:#52525b;line-height:1.5}
#smp-workspace .sms-button.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#smp-workspace .sms-button.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#smp-workspace.smp-hide-created [data-column="created"],
#smp-workspace.smp-hide-status [data-column="status"]{display:none}
#modal-createItem .modal-content{border-radius:14px;border:1px solid #e4e4e7;overflow:visible}
#modal-createItem .modal-body{overflow:visible}

[data-bs-theme="dark"] .smp-staff-pill{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #smp-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #smp-workspace .smp-status.active{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #smp-workspace .smp-status.suspend{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Staff Management</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Permission List</a></li>
                    </ol>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="page-title mb-0">Permission List</h2>
                    <span class="smp-staff-pill"><?= htmlspecialchars($staffRow['full_name'] ?: $staffRow['username'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-2">
                    <span class="global-loaderSpinner"></span>
                    <button type="button" class="btn" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')" style="border-radius:8px;height:38px;font-weight:600;">Back</button>
                    <?php if ($allowAssign): ?>
                    <button type="button" class="btn btn-primary" data-bs-target="#modal-createItem" data-bs-toggle="modal" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;height:38px;padding:0 15px;display:inline-flex;align-items:center;gap:6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Add Brand
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="smp-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Brand permission status">
            <button type="button" role="tab" data-status="" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All Brands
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
                        <button type="button" class="sms-filter-icon smp-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#smpFilterOffcanvas" aria-controls="smpFilterOffcanvas" title="Filter" aria-label="Filter permissions">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="smp-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="smp-toolbar-left">
                            <?php if ($allowEditPerm || $allowDelPerm): ?>
                            <button type="button" class="btn bulk-action d-none" id="smp-bulk-open">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="smp-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search brand">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="smp-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="smp-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all"></th>
                                    <th data-column="brand">Brand</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="smp-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="smp-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="smp-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="smp-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="smp-confirm" class="sms-dialog sms-confirm" aria-labelledby="smp-del-title">
        <header><h3 id="smp-del-title">Remove brand access?</h3></header>
        <div class="sms-dialog-body"><p id="smp-del-desc">Remove this brand's permissions from this staff member?</p></div>
        <footer>
            <button type="button" class="sms-button" id="smp-del-cancel">Cancel</button>
            <button type="button" class="sms-button danger" id="smp-del-confirm">Remove</button>
        </footer>
    </dialog>

    <dialog id="smp-bulk-dialog" class="sms-dialog sms-confirm" aria-labelledby="smp-bulk-title">
        <header><h3 id="smp-bulk-title">Action for Selected Brands</h3></header>
        <div class="sms-dialog-body">
            <label for="model-bulkActionID" class="form-label fw-semibold">Action <span class="text-danger">*</span></label>
            <select class="form-select" id="model-bulkActionID">
                <option value="" selected>Select an action</option>
                <?= $allowEditPerm ? '<option value="activated">Activate Selected</option>' : '' ?>
                <?= $allowEditPerm ? '<option value="suspended">Suspend Selected</option>' : '' ?>
                <?= $allowDelPerm ? '<option value="deleted">Delete Selected</option>' : '' ?>
            </select>
        </div>
        <footer>
            <button type="button" class="sms-button" id="smp-bulk-cancel">Cancel</button>
            <button type="button" class="sms-button primary" id="smp-bulk-confirm">Confirm</button>
        </footer>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="smpFilterOffcanvas" aria-labelledby="smpFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="smpFilterLabel" style="font-size:16px;font-weight:600;">Filter Permissions</h2>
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
            <button type="button" class="btn btn-primary" id="smp-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="smp-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal modal-blur fade" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">Assign Brand to <?= htmlspecialchars($staffRow['full_name'] ?: $staffRow['username'], ENT_QUOTES, 'UTF-8') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" class="staff-brand-add">
                <input type="hidden" name="action" value="staff-brand-add">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
                <input type="hidden" name="staff_id" value="<?= htmlspecialchars($staff_id, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body">
                    <label class="form-label fw-semibold">Select Brands <span class="text-danger">*</span></label>
                    <select class="js-select" name="brands[]" multiple data-search="true" data-remove="true" data-placeholder="Select brands" required>
                        <?php
                            $response_brand = json_decode(getData($db_prefix . 'brands', ' ORDER BY 1 DESC'), true);
                            if ($response_brand['status'] == true) {
                                foreach ($response_brand['response'] as $row) {
                                    if ($smManagedBrandIds !== null && !in_array((string)$row['brand_id'], $smManagedBrandIds, true)) continue;
                                    $response_permission = json_decode(getData($db_prefix . 'permission', ' WHERE a_id = "'.$staffRow['a_id'].'" AND brand_id = "'.$row['brand_id'].'"'), true);
                                    if ($response_permission['status'] != true) {
                                        echo '<option value="'.htmlspecialchars($row['brand_id'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($row['identify_name'], ENT_QUOTES, 'UTF-8').'</option>';
                                    }
                                }
                            }
                        ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:8px;">Cancel</button>
                    <button type="submit" class="btn btn-primary modal-createItem-btn" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Assign Brands</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL  = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var EDIT_PERM_URL = <?= json_encode($site_url . $path_admin . '/staff-management/edit-permissions?staff=', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var STAFF_ID = <?= json_encode((string)$staff_id, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var allowEdit = <?= $allowEditPerm ? 'true' : 'false' ?>;
    var allowDelete = <?= $allowDelPerm ? 'true' : 'false' ?>;
    var pendingDeleteId = '';
    var searchTimer = null;

    function esc(v) { return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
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
        var badge = document.getElementById('smp-filter-count');
        if (badge) { badge.textContent = String(count); badge.classList.toggle('has-active', count > 0); }
    }

    function updateSelection() {
        var selected = document.querySelectorAll('#smp-workspace .rowCheckbox:checked');
        var allBoxes = document.querySelectorAll('#smp-workspace .rowCheckbox');
        var selectAll = document.querySelector('#smp-workspace .select-all');
        if (selectAll) selectAll.checked = allBoxes.length > 0 && selected.length === allBoxes.length;
        var cnt = document.getElementById('bulkActionBTN-count');
        if (cnt) cnt.textContent = '(' + selected.length + ')';
        var bulkBtn = document.getElementById('smp-bulk-open');
        if (bulkBtn) bulkBtn.classList.toggle('d-none', selected.length === 0);
    }

    function load_data_list(page) {
        updateFilterBadge();
        var tbody = $('#smp-workspace .table-data-list');
        tbody.html('<tr><td colspan="5" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"><span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'staff-permissions',
                csrf_token: $('input[name="csrf_token_default"]').val() || '',
                a_id: STAFF_ID,
                search_input: $('#smp-workspace .search_input').val() || '',
                show_limit: $('#smp-workspace .show_limit').val(),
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
                        var editUrl = EDIT_PERM_URL + encodeURIComponent(item.id);
                        var rowClick = allowEdit ? ' style="cursor:pointer;" onclick="load_content(\'Edit Permission\',\'' + esc(editUrl) + '\',\'nav-item-staff-management\')"' : '';

                        var acts = '';
                        if (allowEdit) {
                            acts += '<button type="button" class="sms-link" onclick="load_content(\'Edit Permission\',\'' + esc(editUrl) + '\',\'nav-item-staff-management\')">' +
                                '<svg viewBox="0 0 20 20"><path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>Edit</button>';
                        }
                        if (allowDelete) {
                            acts += '<button type="button" class="sms-link danger smp-del-trigger" data-id="' + esc(item.id) + '" data-name="' + esc(item.identify_name) + '">' +
                                '<svg viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>Delete</button>';
                        }

                        return '<tr data-id="' + esc(item.id) + '">' +
                            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select brand"></td>' +
                            '<td data-column="brand"' + rowClick + '><div class="smp-brand-name">' + esc(item.identify_name) + '</div><div class="smp-brand-sub">' + esc(item.brandname) + '</div></td>' +
                            '<td data-column="created"' + rowClick + ' class="smp-date">' + esc(item.created_date) + '</td>' +
                            '<td data-column="status"' + rowClick + '><span class="smp-status ' + stCls + '">' + esc(stLbl) + '</span></td>' +
                            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td>' +
                        '</tr>';
                    }).join('');
                    tbody.html(html);
                    $('#smp-summary').html(res.datatableInfo || '');
                    $('#smp-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="5"><div class="sms-empty"><strong>' + esc((res && res.title) || 'No brand permissions found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Assign a brand to manage permissions.') + '</p></div></td></tr>');
                    $('#smp-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    $('#smp-pagination').html('');
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="5"><div class="sms-empty"><strong>Unable to load permissions</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice(false);
            }
        });
    }

    // Columns Menu
    var colBtn = document.getElementById('smp-columns-btn');
    var colMenu = document.getElementById('smp-columns-menu');
    var workspace = document.getElementById('smp-workspace');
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
                workspace.classList.toggle('smp-hide-' + this.dataset.colToggle, !this.checked);
            });
        });
        document.getElementById('smp-columns-reset').addEventListener('click', function () {
            colMenu.querySelectorAll('[data-col-toggle]').forEach(function (cb) {
                cb.checked = true;
                workspace.classList.remove('smp-hide-' + cb.dataset.colToggle);
            });
        });
    }

    $('.staff-brand-add').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('.modal-createItem-btn');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Assigning...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: $(this).serialize(), dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                $btn.prop('disabled', false).html(origHtml);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { notice(true, res.title, res.message); load_data_list(1); }
                else notice(false, res && res.title, res && res.message);
            },
            error: function () { $btn.prop('disabled', false).html(origHtml); notice(false); }
        });
    });

    function syncStatusTabs(val) {
        document.querySelectorAll('#smp-workspace #statusTabs button').forEach(function (b) {
            b.setAttribute('aria-pressed', (b.getAttribute('data-status') || '') === (val || '') ? 'true' : 'false');
        });
    }
    $('#smp-workspace #statusTabs').on('click', 'button', function () {
        var val = this.getAttribute('data-status') || '';
        $('#filter-status').val(val);
        syncStatusTabs(val);
        load_data_list(1);
    });

    $('#smp-workspace .search_input').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { load_data_list(1); }, 250);
    });
    $('#smp-workspace .show_limit').on('change', function () { load_data_list(1); });
    $('#smp-apply-filters').on('click', function () {
        syncStatusTabs($('#filter-status').val() || '');
        load_data_list(1);
    });
    $('#smp-reset-filters').on('click', function () {
        $('#filter-status').val('');
        $('#filter-created-from').val('');
        $('#filter-created-until').val('');
        syncStatusTabs('');
        load_data_list(1);
    });

    $('#smp-workspace').on('change', '.select-all', function () {
        var checked = this.checked;
        document.querySelectorAll('#smp-workspace .rowCheckbox').forEach(function (cb) { cb.checked = checked; });
        updateSelection();
    });
    $('#smp-workspace').on('change', '.rowCheckbox', updateSelection);
    $('#smp-workspace').on('click', '#smp-pagination button', function () {
        var p = $(this).data('page');
        if (p) load_data_list(p);
    });

    var delDlg = document.getElementById('smp-confirm');
    var delConfirm = document.getElementById('smp-del-confirm');
    var delCancel = document.getElementById('smp-del-cancel');
    $('#smp-workspace').on('click', '.smp-del-trigger', function () {
        pendingDeleteId = $(this).data('id') || '';
        var nm = $(this).data('name') || 'this brand';
        document.getElementById('smp-del-desc').innerHTML = 'Remove brand permissions for <strong>' + esc(nm) + '</strong>?';
        delDlg.showModal();
    });
    delCancel.addEventListener('click', function () { if (delDlg.open) delDlg.close(); });
    delDlg.addEventListener('click', function (e) { if (e.target === delDlg && !delConfirm.disabled) delDlg.close(); });
    delConfirm.addEventListener('click', function () {
        if (!pendingDeleteId) return;
        var orig = delConfirm.textContent;
        delConfirm.disabled = delCancel.disabled = true;
        delConfirm.textContent = 'Removing...';
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'staff-permission-delete', csrf_token: $('input[name="csrf_token_default"]').val() || '', ItemID: pendingDeleteId },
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

    var bulkDlg = document.getElementById('smp-bulk-dialog');
    var bulkConfirm = document.getElementById('smp-bulk-confirm');
    var bulkCancel = document.getElementById('smp-bulk-cancel');
    var bulkOpen = document.getElementById('smp-bulk-open');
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
            var selectedRows = Array.from(document.querySelectorAll('#smp-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; });
            if (!selectedRows.length) return;
            var orig = bulkConfirm.textContent;
            bulkConfirm.disabled = bulkCancel.disabled = true;
            bulkConfirm.textContent = 'Applying...';
            $.ajax({
                type: 'POST', url: ENDPOINT_URL, dataType: 'json',
                data: { action: 'staff-permission-bulk-action', csrf_token: $('input[name="csrf_token_default"]').val() || '', actionID: actionID, selected_ids: JSON.stringify(selectedRows) },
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
