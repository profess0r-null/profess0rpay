<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $smPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $smRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($smPerm, 'staff_management', $smRole) || !hasPermission($smPerm, 'staff', 'edit', $smRole)) {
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
        $response_staff = json_decode(getData($db_prefix.'admin','WHERE a_id = "'.$staff_id.'" AND role = "staff"'),true);
        if($response_staff['status'] == true){
            if($global_user_response['response'][0]['id'] == $staff_id){
                http_response_code(403);
                exit("You can't edit your info");
            }
        }else{
            http_response_code(403);
            exit('Direct access not allowed');
        }
    }

    // Target staff must share a brand the caller manages (admin: all brands).
    $smManagedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
    if ($smManagedBrandIds !== null) {
        $smTargetPerms = json_decode(getData($db_prefix.'permission','WHERE a_id = "'.$staff_id.'"'),true);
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

    $staffRow = $response_staff['response'][0];
    $allowPermList = hasPermission($smPerm, 'staff', 'view_permission_list', $smRole);
?>
<style>
#sm-edit-wrap{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#sm-edit-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
.sme-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap}
.sme-head-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}

.sme-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.sme-btn:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa;color:#09090b}
.sme-btn:disabled{opacity:.6;cursor:not-allowed}
.sme-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.24)}
.sme-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.sme-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

#sm-edit-wrap .sme-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);margin-bottom:16px;overflow:hidden}
#sm-edit-wrap .sme-card-head{padding:16px 22px;border-bottom:1px solid #f4f4f5}
#sm-edit-wrap .sme-card-title{font-size:16px;font-weight:600;color:#09090b;margin:0}
#sm-edit-wrap .sme-card-sub{font-size:13.5px;color:#71717a;margin:3px 0 0}
#sm-edit-wrap .sme-card-body{padding:20px 22px 22px}
#sm-edit-wrap .sme-card-body .row{--bs-gutter-y:1.15rem}

#sm-edit-wrap .form-label{font-size:14px;font-weight:600;color:#18181b;margin-bottom:6px;display:block}
#sm-edit-wrap .sme-req{color:#dc2626;margin-left:2px}
#sm-edit-wrap .form-control{border:1px solid #e4e4e7;border-radius:8px;min-height:40px;font-size:14px;color:#09090b;background:#fff}
#sm-edit-wrap .form-control:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#sm-edit-wrap .sme-hint{display:block;margin-top:5px;font-size:13px;color:#71717a}
#sm-edit-wrap .sme-submit-bar{display:flex;align-items:center;gap:10px;padding-top:4px}

[data-bs-theme="dark"] .sme-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .sme-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] #sm-edit-wrap .sme-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #sm-edit-wrap .sme-card-head{border-color:#27272a}
[data-bs-theme="dark"] #sm-edit-wrap .sme-card-title,
[data-bs-theme="dark"] #sm-edit-wrap .form-label{color:#f4f4f5}
[data-bs-theme="dark"] #sm-edit-wrap .sme-card-sub,
[data-bs-theme="dark"] #sm-edit-wrap .sme-hint{color:#a1a1aa}
[data-bs-theme="dark"] #sm-edit-wrap .form-control{background:#111114;border-color:#27272a;color:#f4f4f5}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="sme-head-row">
            <div>
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Staff Management</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Edit Staff</a></li>
                    </ol>
                </div>
                <h2 class="page-title mb-0">Edit Staff</h2>
            </div>
            <div class="sme-head-actions">
                <?php if ($allowPermList): ?>
                <button type="button" class="sme-btn" onclick="load_content('Permissions List','<?php echo $site_url.$path_admin ?>/staff-management/permissions-list?staff=<?php echo urlencode($staffRow['a_id']); ?>','nav-item-staff-management')">
                    Permissions
                </button>
                <?php endif; ?>
                <button type="button" class="sme-btn" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">
                    <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                    Back
                </button>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="sm-edit-wrap">
    <div class="container-xl">
        <form class="form-staff-management-update" id="sm-edit-form">
            <input type="hidden" name="action" value="staff-update">
            <input type="hidden" name="itemID" value="<?php echo htmlspecialchars($staffRow['a_id'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">

            <div class="sme-card">
                <div class="sme-card-head">
                    <h3 class="sme-card-title">Account Details</h3>
                    <p class="sme-card-sub">Update profile information or reset the password for this staff account.</p>
                </div>
                <div class="sme-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="full-name" class="form-label">Full Name<span class="sme-req">*</span></label>
                            <input type="text" class="form-control" id="full-name" name="full-name" placeholder="Full Name" value="<?php echo htmlspecialchars($staffRow['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username<span class="sme-req">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" placeholder="Username" value="<?php echo htmlspecialchars($staffRow['username'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email-address" class="form-label">Email Address<span class="sme-req">*</span></label>
                            <input type="email" class="form-control" id="email-address" name="email-address" placeholder="Email Address" value="<?php echo htmlspecialchars($staffRow['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Leave blank to keep current password">
                            <span class="sme-hint">Only fill this field if you want to change the staff member's password.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sme-submit-bar">
                <button class="sme-btn primary btn-staff-management-update" type="submit">Save Changes</button>
                <button type="button" class="sme-btn" onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title || (ok ? 'Updated' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    $('#sm-edit-form').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('.btn-staff-management-update');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: $(this).serialize(), dataType: 'json',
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
