<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$smPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$smRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($smPerm, 'staff_management', $smRole) || !hasPermission($smPerm, 'staff', 'edit_permission', $smRole)) {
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
    $response_permission = json_decode(getData($db_prefix.'permission','WHERE id = "'.$staff_id.'"'),true);
    if ($response_permission['status'] == true) {
        $response_staff = json_decode(getData($db_prefix.'admin','WHERE a_id = "'.$response_permission['response'][0]['a_id'].'" AND role = "staff"'),true);
        if ($response_staff['status'] == true) {
            if ($global_user_response['response'][0]['id'] == $response_staff['response'][0]['id']) {
                http_response_code(403);
                exit("You can't edit your info");
            }
        } else {
            http_response_code(403);
            exit('Direct access not allowed');
        }
    } else {
        http_response_code(403);
        exit('Direct access not allowed');
    }
}

// The permission row's brand must be one the caller manages (admin: all).
$smManagedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
if ($smManagedBrandIds !== null && !in_array((string)$response_permission['response'][0]['brand_id'], $smManagedBrandIds, true)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$permRow          = $response_permission['response'][0];
$staffRow         = $response_staff['response'][0];
$schema           = permissionSchema();
$savedPermissions = json_decode($permRow['permission'], true) ?: [];
$permListUrl      = $site_url . $path_admin . '/staff-management/permissions-list?staff=' . urlencode($permRow['a_id']);
?>
<style>
#sm-eperm-wrap{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#sm-eperm-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
.smep-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap}
.smep-title-line{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.smep-staff-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12.5px;font-weight:600}

.smep-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.smep-btn:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa;color:#09090b}
.smep-btn:disabled{opacity:.6;cursor:not-allowed}
.smep-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.24)}
.smep-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.smep-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

#sm-eperm-wrap .smep-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);margin-bottom:16px;overflow:visible}
#sm-eperm-wrap .smep-card-head{padding:15px 22px;border-bottom:1px solid #f4f4f5;border-radius:12px 12px 0 0;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#sm-eperm-wrap .smep-card-title{font-size:16px;font-weight:600;color:#09090b;margin:0}
#sm-eperm-wrap .smep-card-sub{font-size:13.5px;color:#71717a;margin:3px 0 0}
#sm-eperm-wrap .smep-card-body{padding:20px 22px 22px}

#sm-eperm-wrap .form-label{font-size:14px;font-weight:600;color:#18181b;margin-bottom:6px;display:block}
#sm-eperm-wrap .smep-req{color:#dc2626;margin-left:2px}
#sm-eperm-wrap .form-select{border:1px solid #e4e4e7;border-radius:8px;min-height:40px;font-size:14px;color:#09090b;background:#fff}
#sm-eperm-wrap .smep-hint{display:block;margin-top:5px;font-size:13px;color:#71717a}
#sm-eperm-wrap .choices.is-open{z-index:40}
#sm-eperm-wrap .choices__list--dropdown,#sm-eperm-wrap .ts-dropdown{z-index:50}

#sm-eperm-wrap .smep-switch-box{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border:1px solid #e4e4e7;border-radius:9px;background:#fafafa;min-height:40px}
#sm-eperm-wrap .smep-switch-label{font-size:13.5px;font-weight:500;color:#18181b}

#sm-eperm-wrap .smep-tab-nav{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
#sm-eperm-wrap .smep-tab-btn{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 14px;border-radius:8px;border:1px solid transparent;background:transparent;color:#52525b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .14s,color .14s,border-color .14s}
#sm-eperm-wrap .smep-tab-btn:hover{background:#f4f4f5;color:#09090b}
#sm-eperm-wrap .smep-tab-btn.is-active{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#sm-eperm-wrap .smep-tab-badge{font-size:11.5px;font-weight:700;padding:1px 7px;border-radius:9999px;background:#e4e4e7;color:#52525b;font-variant-numeric:tabular-nums}
#sm-eperm-wrap .smep-tab-btn.is-active .smep-tab-badge{background:#dbeafe;color:#1d4ed8}
#sm-eperm-wrap .smep-tab-pane{display:none}
#sm-eperm-wrap .smep-tab-pane.is-active{display:block}

#sm-eperm-wrap .smep-mod-box{border:1px solid #e4e4e7;border-radius:10px;background:#fff;margin-bottom:14px;overflow:hidden}
#sm-eperm-wrap .smep-mod-box:last-child{margin-bottom:0}
#sm-eperm-wrap .smep-mod-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;background:#fafafa;border-bottom:1px solid #f4f4f5}
#sm-eperm-wrap .smep-mod-title{font-size:14px;font-weight:600;color:#09090b}
#sm-eperm-wrap .smep-mod-toggle{border:0;background:transparent;color:#2563eb;font-size:13px;font-weight:600;cursor:pointer;padding:2px 6px;border-radius:6px}
#sm-eperm-wrap .smep-mod-toggle:hover{background:#eff6ff}
#sm-eperm-wrap .smep-mod-body{padding:14px 16px}
#sm-eperm-wrap .smep-check{display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:500;color:#27272a;cursor:pointer;margin:0}
#sm-eperm-wrap .smep-check input{margin:0;cursor:pointer}
#sm-eperm-wrap .smep-submit-bar{display:flex;align-items:center;gap:10px;padding-top:4px}

[data-bs-theme="dark"] .smep-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .smep-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .smep-staff-pill{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-card,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-mod-box{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-card-head,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-mod-head,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-switch-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-card-title,
[data-bs-theme="dark"] #sm-eperm-wrap .form-label,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-mod-title,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-switch-label,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-check{color:#f4f4f5}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-card-sub,
[data-bs-theme="dark"] #sm-eperm-wrap .smep-hint{color:#a1a1aa}
[data-bs-theme="dark"] #sm-eperm-wrap .form-select{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-tab-btn{color:#a1a1aa}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-tab-btn.is-active{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #sm-eperm-wrap .smep-mod-toggle{color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="smep-head-row">
            <div>
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Staff Management</a></li>
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Permission List','<?= htmlspecialchars($permListUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-staff-management')">Permission List</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Edit Permissions</a></li>
                    </ol>
                </div>
                <div class="smep-title-line">
                    <h2 class="page-title mb-0">Edit Permissions</h2>
                    <span class="smep-staff-pill"><?= htmlspecialchars($staffRow['full_name'] ?: $staffRow['username'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <button type="button" class="smep-btn" onclick="load_content('Permission List','<?= htmlspecialchars($permListUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-staff-management')">
                <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                Back
            </button>
        </div>
    </div>
</div>

<div class="page-body" id="sm-eperm-wrap">
    <div class="container-xl">
        <form class="form-staff-management-update" id="sm-eperm-form" novalidate>
            <input type="hidden" name="action" value="staff-update-permission">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="staff_id" value="<?= htmlspecialchars($staff_id, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="smep-card">
                <div class="smep-card-head">
                    <div>
                        <h3 class="smep-card-title">Access Control</h3>
                        <p class="smep-card-sub">Manage brand status and quickly toggle all permissions.</p>
                    </div>
                </div>
                <div class="smep-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Status<span class="smep-req">*</span></label>
                            <select class="form-select js-select" name="status" data-search="true" data-remove="true" data-placeholder="Select Status" required>
                                <option value="active" <?= $permRow['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="suspend" <?= $permRow['status'] === 'suspend' ? 'selected' : '' ?>>Suspend</option>
                            </select>
                            <span class="smep-hint">Suspending revokes this staff member's access to this brand.</span>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Global Permission Switch</label>
                            <div class="smep-switch-box">
                                <span class="smep-switch-label">Select All Permissions</span>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" value="" id="btnAllPermission">
                                </div>
                            </div>
                            <span class="smep-hint">Enables or disables all permissions for this brand.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="smep-card">
                <div class="smep-card-head">
                    <div>
                        <h3 class="smep-card-title">Permissions Matrix</h3>
                        <p class="smep-card-sub">Configure granular module and page permissions.</p>
                    </div>
                    <div class="smep-tab-nav" role="tablist">
                        <?php $i = 0; foreach ($schema as $tabKey => $tabData): $totalCount = countPermissions($tabKey, $tabData); ?>
                        <button type="button" class="smep-tab-btn<?= $i === 0 ? ' is-active' : '' ?>" data-smep-tab="<?= htmlspecialchars($tabKey, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $tabKey)), ENT_QUOTES, 'UTF-8') ?>
                            <span class="smep-tab-badge"><?= (int)$totalCount ?></span>
                        </button>
                        <?php $i++; endforeach; ?>
                    </div>
                </div>
                <div class="smep-card-body">
                    <?php $i = 0; foreach ($schema as $tabKey => $tabData): ?>
                    <div class="smep-tab-pane<?= $i === 0 ? ' is-active' : '' ?>" data-smep-pane="<?= htmlspecialchars($tabKey, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($tabKey === 'resources'): ?>
                            <?php foreach ($tabData as $module => $actions): $rand_id = uniqid('em_'); ?>
                            <div class="smep-mod-box">
                                <div class="smep-mod-head">
                                    <span class="smep-mod-title"><?= htmlspecialchars(ucfirst(str_replace(['_', '-'], ' ', $module)), ENT_QUOTES, 'UTF-8') ?></span>
                                    <button type="button" class="smep-mod-toggle btn-<?= $rand_id ?>" data-box="<?= $rand_id ?>">Select All</button>
                                </div>
                                <div class="smep-mod-body">
                                    <div class="row g-2">
                                        <?php foreach ($actions as $action => $_): $checked = !empty($savedPermissions['resources'][$module][$action]); ?>
                                        <div class="col-sm-6 col-md-3">
                                            <label class="smep-check">
                                                <input type="checkbox" class="form-check-input perm-checkbox checkbox-<?= $rand_id ?>"
                                                    data-type="resources" data-module="<?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ? 'checked' : '' ?>>
                                                <span><?= htmlspecialchars(ucfirst(str_replace(['_', '-'], ' ', $action)) . ' ' . ucfirst(str_replace(['_', '-'], ' ', $module)), ENT_QUOTES, 'UTF-8') ?></span>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php elseif ($tabKey === 'pages'): $rand_id = uniqid('ep_'); ?>
                            <div class="smep-mod-box">
                                <div class="smep-mod-head">
                                    <span class="smep-mod-title">Admin Pages Access</span>
                                    <button type="button" class="smep-mod-toggle btn-<?= $rand_id ?>" data-box="<?= $rand_id ?>">Select All</button>
                                </div>
                                <div class="smep-mod-body">
                                    <div class="row g-2">
                                        <?php foreach ($tabData as $page => $_): $checked = !empty($savedPermissions['pages'][$page]); ?>
                                        <div class="col-sm-6 col-md-3">
                                            <label class="smep-check">
                                                <input type="checkbox" class="form-check-input perm-checkbox checkbox-<?= $rand_id ?>"
                                                    data-type="pages" data-page="<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ? 'checked' : '' ?>>
                                                <span>View <?= htmlspecialchars(ucfirst(str_replace(['_', '-'], ' ', $page)), ENT_QUOTES, 'UTF-8') ?></span>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php $i++; endforeach; ?>
                </div>
            </div>

            <div class="smep-submit-bar">
                <button class="smep-btn primary btn-staff-management-update" type="submit">Save Changes</button>
                <button type="button" class="smep-btn" onclick="load_content('Permission List','<?= htmlspecialchars($permListUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-staff-management')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var root = document.getElementById('sm-eperm-wrap');
    if (!root) return;

    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    root.querySelectorAll('.smep-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = this.getAttribute('data-smep-tab');
            root.querySelectorAll('.smep-tab-btn').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-smep-tab') === k); });
            root.querySelectorAll('.smep-tab-pane').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-smep-pane') === k); });
        });
    });

    var globalSwitch = document.getElementById('btnAllPermission');
    function syncAllButtons() {
        root.querySelectorAll('.smep-mod-toggle').forEach(function (btn) {
            var box = btn.getAttribute('data-box');
            var cbs = Array.from(root.querySelectorAll('.checkbox-' + box));
            btn.textContent = cbs.length && cbs.every(function (c) { return c.checked; }) ? 'Deselect All' : 'Select All';
        });
        var allCbs = Array.from(root.querySelectorAll('.perm-checkbox'));
        if (globalSwitch) globalSwitch.checked = allCbs.length > 0 && allCbs.every(function (c) { return c.checked; });
    }
    syncAllButtons();

    if (globalSwitch) {
        globalSwitch.addEventListener('change', function () {
            var on = this.checked;
            root.querySelectorAll('.perm-checkbox').forEach(function (cb) { cb.checked = on; });
            syncAllButtons();
        });
    }
    root.querySelectorAll('.smep-mod-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = this.getAttribute('data-box');
            var selectAll = this.textContent.trim() === 'Select All';
            root.querySelectorAll('.checkbox-' + box).forEach(function (cb) { cb.checked = selectAll; });
            syncAllButtons();
        });
    });
    root.querySelectorAll('.perm-checkbox').forEach(function (cb) {
        cb.addEventListener('change', syncAllButtons);
    });

    $('#sm-eperm-form').on('submit', function (e) {
        e.preventDefault();
        var permissions = { resources: {}, pages: {} };
        root.querySelectorAll('.perm-checkbox').forEach(function (cb) {
            if (cb.dataset.type === 'resources') {
                if (!permissions.resources[cb.dataset.module]) permissions.resources[cb.dataset.module] = {};
                permissions.resources[cb.dataset.module][cb.dataset.action] = cb.checked;
            } else if (cb.dataset.type === 'pages') {
                permissions.pages[cb.dataset.page] = cb.checked;
            }
        });

        var $btn = $('.btn-staff-management-update');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        var formData = $(this).serialize() + '&permissions_json=' + encodeURIComponent(JSON.stringify(permissions));
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: formData, dataType: 'json',
            success: function (response) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                $btn.prop('disabled', false).html(origHtml);
                if (response && response.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = response.csrf_token; });
                }
                if (response && response.status === 'true') {
                    notice(true, response.title, response.message);
                } else {
                    notice(false, response && response.title, response && response.message);
                }
            },
            error: function () {
                $btn.prop('disabled', false).html(origHtml);
                notice(false);
            }
        });
    });
})(jQuery);
</script>
