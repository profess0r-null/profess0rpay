<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$smPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$smRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($smPerm, 'staff_management', $smRole) || !hasPermission($smPerm, 'staff', 'create', $smRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$schema = permissionSchema();
$savedPermissions = [];
// Assign dropdown lists only caller-managed brands (admin: all brands).
$smManagedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
?>
<style>
#sm-create-wrap{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#sm-create-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
.smc-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap}

.smc-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.smc-btn:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa;color:#09090b}
.smc-btn:disabled{opacity:.6;cursor:not-allowed}
.smc-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.24)}
.smc-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.smc-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

#sm-create-wrap .smc-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);margin-bottom:16px;overflow:visible}
#sm-create-wrap .smc-card-head{padding:15px 22px;border-bottom:1px solid #f4f4f5;border-radius:12px 12px 0 0;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#sm-create-wrap .smc-card-title{font-size:16px;font-weight:600;color:#09090b;margin:0}
#sm-create-wrap .smc-card-sub{font-size:13.5px;color:#71717a;margin:3px 0 0}
#sm-create-wrap .smc-card-body{padding:20px 22px 22px}
#sm-create-wrap .smc-card-body .row{--bs-gutter-y:1.1rem}

#sm-create-wrap .form-label{font-size:14px;font-weight:600;color:#18181b;margin-bottom:6px;display:block}
#sm-create-wrap .smc-req{color:#dc2626;margin-left:2px}
#sm-create-wrap .form-control,#sm-create-wrap .form-select{border:1px solid #e4e4e7;border-radius:8px;min-height:40px;font-size:14px;color:#09090b;background:#fff}
#sm-create-wrap .form-control:focus,#sm-create-wrap .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#sm-create-wrap .smc-hint{display:block;margin-top:5px;font-size:13px;color:#71717a;line-height:1.45}
#sm-create-wrap .choices.is-open{z-index:40}
#sm-create-wrap .choices__list--dropdown,#sm-create-wrap .ts-dropdown{z-index:50}

#sm-create-wrap .smc-switch-box{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border:1px solid #e4e4e7;border-radius:9px;background:#fafafa;min-height:40px}
#sm-create-wrap .smc-switch-label{font-size:13.5px;font-weight:500;color:#18181b}

#sm-create-wrap .smc-tab-nav{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
#sm-create-wrap .smc-tab-btn{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 14px;border-radius:8px;border:1px solid transparent;background:transparent;color:#52525b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .14s,color .14s,border-color .14s}
#sm-create-wrap .smc-tab-btn:hover{background:#f4f4f5;color:#09090b}
#sm-create-wrap .smc-tab-btn.is-active{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#sm-create-wrap .smc-tab-badge{font-size:11.5px;font-weight:700;padding:1px 7px;border-radius:9999px;background:#e4e4e7;color:#52525b;font-variant-numeric:tabular-nums}
#sm-create-wrap .smc-tab-btn.is-active .smc-tab-badge{background:#dbeafe;color:#1d4ed8}
#sm-create-wrap .smc-tab-pane{display:none}
#sm-create-wrap .smc-tab-pane.is-active{display:block}

#sm-create-wrap .smc-mod-box{border:1px solid #e4e4e7;border-radius:10px;background:#fff;margin-bottom:14px;overflow:hidden}
#sm-create-wrap .smc-mod-box:last-child{margin-bottom:0}
#sm-create-wrap .smc-mod-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;background:#fafafa;border-bottom:1px solid #f4f4f5}
#sm-create-wrap .smc-mod-title{font-size:14px;font-weight:600;color:#09090b}
#sm-create-wrap .smc-mod-toggle{border:0;background:transparent;color:#2563eb;font-size:13px;font-weight:600;cursor:pointer;padding:2px 6px;border-radius:6px}
#sm-create-wrap .smc-mod-toggle:hover{background:#eff6ff}
#sm-create-wrap .smc-mod-body{padding:14px 16px}
#sm-create-wrap .smc-check{display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:500;color:#27272a;cursor:pointer;margin:0}
#sm-create-wrap .smc-check input{margin:0;cursor:pointer}
#sm-create-wrap .smc-submit-bar{display:flex;align-items:center;gap:10px;padding-top:4px}

[data-bs-theme="dark"] .smc-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .smc-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] #sm-create-wrap .smc-card,
[data-bs-theme="dark"] #sm-create-wrap .smc-mod-box{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #sm-create-wrap .smc-card-head,
[data-bs-theme="dark"] #sm-create-wrap .smc-mod-head,
[data-bs-theme="dark"] #sm-create-wrap .smc-switch-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #sm-create-wrap .smc-card-title,
[data-bs-theme="dark"] #sm-create-wrap .form-label,
[data-bs-theme="dark"] #sm-create-wrap .smc-mod-title,
[data-bs-theme="dark"] #sm-create-wrap .smc-switch-label,
[data-bs-theme="dark"] #sm-create-wrap .smc-check{color:#f4f4f5}
[data-bs-theme="dark"] #sm-create-wrap .smc-card-sub,
[data-bs-theme="dark"] #sm-create-wrap .smc-hint{color:#a1a1aa}
[data-bs-theme="dark"] #sm-create-wrap .form-control,
[data-bs-theme="dark"] #sm-create-wrap .form-select{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #sm-create-wrap .smc-tab-btn{color:#a1a1aa}
[data-bs-theme="dark"] #sm-create-wrap .smc-tab-btn.is-active{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #sm-create-wrap .smc-mod-toggle{color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="smc-head-row">
            <div>
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Staff Management</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Create Staff</a></li>
                    </ol>
                </div>
                <h2 class="page-title mb-0">Create Staff</h2>
            </div>
            <button type="button" class="smc-btn" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">
                <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                Back
            </button>
        </div>
    </div>
</div>

<div class="page-body" id="sm-create-wrap">
    <div class="container-xl">
        <form class="form-staff-management-create" id="sm-create-form" novalidate>
            <input type="hidden" name="action" value="staff-create">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">

            <div class="smc-card">
                <div class="smc-card-head">
                    <div>
                        <h3 class="smc-card-title">Staff Account Information</h3>
                        <p class="smc-card-sub">Create login credentials and assign brands for this staff member.</p>
                    </div>
                </div>
                <div class="smc-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="full-name" class="form-label">Full Name<span class="smc-req">*</span></label>
                            <input type="text" class="form-control" id="full-name" name="full-name" placeholder="Enter full name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username<span class="smc-req">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email-address" class="form-label">Email Address<span class="smc-req">*</span></label>
                            <input type="email" class="form-control" id="email-address" name="email-address" placeholder="staff@example.com" required>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password<span class="smc-req">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Assigned Brands<span class="smc-req">*</span></label>
                            <select class="js-select" name="brands[]" multiple data-search="true" data-remove="true" data-placeholder="Select brands" required>
                                <?php
                                    $response_brand = json_decode(getData($db_prefix . 'brands', ' ORDER BY 1 DESC'), true);
                                    if ($response_brand['status'] == true) {
                                        foreach ($response_brand['response'] as $row) {
                                            if ($smManagedBrandIds !== null && !in_array((string)$row['brand_id'], $smManagedBrandIds, true)) continue;
                                            echo '<option value="'.htmlspecialchars($row['brand_id'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($row['identify_name'], ENT_QUOTES, 'UTF-8').'</option>';
                                        }
                                    }
                                ?>
                            </select>
                            <span class="smc-hint">Choose which brands this staff account can access.</span>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Global Permission Switch</label>
                            <div class="smc-switch-box">
                                <span class="smc-switch-label">Select All Permissions</span>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" value="" id="btnAllPermission" checked>
                                </div>
                            </div>
                            <span class="smc-hint">Enables or disables every resource and page permission below.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="smc-card">
                <div class="smc-card-head">
                    <div>
                        <h3 class="smc-card-title">Permissions Matrix</h3>
                        <p class="smc-card-sub">Fine-tune module actions and accessible admin pages.</p>
                    </div>
                    <div class="smc-tab-nav" role="tablist">
                        <?php $i = 0; foreach ($schema as $tabKey => $tabData): $totalCount = countPermissions($tabKey, $tabData); ?>
                        <button type="button" class="smc-tab-btn<?= $i === 0 ? ' is-active' : '' ?>" data-smc-tab="<?= htmlspecialchars($tabKey, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $tabKey)), ENT_QUOTES, 'UTF-8') ?>
                            <span class="smc-tab-badge"><?= (int)$totalCount ?></span>
                        </button>
                        <?php $i++; endforeach; ?>
                    </div>
                </div>
                <div class="smc-card-body">
                    <?php $i = 0; foreach ($schema as $tabKey => $tabData): ?>
                    <div class="smc-tab-pane<?= $i === 0 ? ' is-active' : '' ?>" data-smc-pane="<?= htmlspecialchars($tabKey, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($tabKey === 'resources'): ?>
                            <?php foreach ($tabData as $module => $actions): $rand_id = uniqid('m_'); ?>
                            <div class="smc-mod-box">
                                <div class="smc-mod-head">
                                    <span class="smc-mod-title"><?= htmlspecialchars(ucfirst(str_replace(['_', '-'], ' ', $module)), ENT_QUOTES, 'UTF-8') ?></span>
                                    <button type="button" class="smc-mod-toggle btn-<?= $rand_id ?>" data-box="<?= $rand_id ?>">Deselect All</button>
                                </div>
                                <div class="smc-mod-body">
                                    <div class="row g-2">
                                        <?php foreach ($actions as $action => $_): $checked = $savedPermissions['resources'][$module][$action] ?? false; ?>
                                        <div class="col-sm-6 col-md-3">
                                            <label class="smc-check">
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
                        <?php elseif ($tabKey === 'pages'): $rand_id = uniqid('p_'); ?>
                            <div class="smc-mod-box">
                                <div class="smc-mod-head">
                                    <span class="smc-mod-title">Admin Pages Access</span>
                                    <button type="button" class="smc-mod-toggle btn-<?= $rand_id ?>" data-box="<?= $rand_id ?>">Deselect All</button>
                                </div>
                                <div class="smc-mod-body">
                                    <div class="row g-2">
                                        <?php foreach ($tabData as $page => $_): $checked = $savedPermissions['pages'][$page] ?? false; ?>
                                        <div class="col-sm-6 col-md-3">
                                            <label class="smc-check">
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

            <div class="smc-submit-bar">
                <button class="smc-btn primary btn-staff-management-create" type="submit">Create Staff</button>
                <button type="button" class="smc-btn" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var BACK_URL     = <?= json_encode($site_url . $path_admin . '/staff-management', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var root = document.getElementById('sm-create-wrap');
    if (!root) return;

    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title || (ok ? 'Created' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    // Tabs
    root.querySelectorAll('.smc-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = this.getAttribute('data-smc-tab');
            root.querySelectorAll('.smc-tab-btn').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-smc-tab') === k); });
            root.querySelectorAll('.smc-tab-pane').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-smc-pane') === k); });
        });
    });

    var globalSwitch = document.getElementById('btnAllPermission');
    function syncAllButtons() {
        root.querySelectorAll('.smc-mod-toggle').forEach(function (btn) {
            var box = btn.getAttribute('data-box');
            var cbs = Array.from(root.querySelectorAll('.checkbox-' + box));
            btn.textContent = cbs.length && cbs.every(function (c) { return c.checked; }) ? 'Deselect All' : 'Select All';
        });
        var allCbs = Array.from(root.querySelectorAll('.perm-checkbox'));
        if (globalSwitch) globalSwitch.checked = allCbs.length > 0 && allCbs.every(function (c) { return c.checked; });
    }

    // Initial check all since globalSwitch is checked by default
    root.querySelectorAll('.perm-checkbox').forEach(function (cb) { cb.checked = globalSwitch ? globalSwitch.checked : true; });
    syncAllButtons();

    if (globalSwitch) {
        globalSwitch.addEventListener('change', function () {
            var on = this.checked;
            root.querySelectorAll('.perm-checkbox').forEach(function (cb) { cb.checked = on; });
            syncAllButtons();
        });
    }
    root.querySelectorAll('.smc-mod-toggle').forEach(function (btn) {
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

    $('#sm-create-form').on('submit', function (e) {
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

        var $btn = $('.btn-staff-management-create');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Creating...');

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
                    load_content('Staff Management', BACK_URL, 'nav-item-staff-management');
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
