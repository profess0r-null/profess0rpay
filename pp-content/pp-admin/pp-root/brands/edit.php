<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$bePerm = json_decode($global_response_permission['response'][0]['permission'], true);
$beRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($bePerm, 'brands', $beRole) || !hasPermission($bePerm, 'brands', 'edit', $beRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$b_id = getParam($params, 'b_id');

if ($b_id === null) {
    http_response_code(403);
    exit('Invalid brand id');
}

$b_id = escape_string($b_id);
$response_brands = json_decode(getData($db_prefix . 'brands', 'WHERE brand_id = "' . $b_id . '"'), true);
if (empty($response_brands['status']) || empty($response_brands['response'][0])) {
    http_response_code(403);
    exit('Direct access not allowed');
}
if ($response_brands['response'][0]['id'] == 1) {
    http_response_code(403);
    exit("You can't edit default brand");
}
$brandRow = $response_brands['response'][0];

// Staff must hold brands.edit on the TARGET brand, not just the current one.
if ($beRole !== 'admin') {
    $beCallerAid = escape_string((string)($global_user_response['response'][0]['a_id'] ?? ''));
    $beTargetPerm = json_decode(getData($db_prefix . 'permission', 'WHERE a_id = "' . $beCallerAid . '" AND brand_id = "' . $b_id . '" AND status = "active"'), true);
    $beTargetPermData = !empty($beTargetPerm['response'][0]['permission'])
        ? json_decode($beTargetPerm['response'][0]['permission'], true)
        : null;
    if (!is_array($beTargetPermData) || !hasPermission($beTargetPermData, 'brands', 'edit', 'staff')) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }
}
?>
<style>
.bf-head{padding:0 12px}
.bf-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.bf-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.bf-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.bf-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.bf-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#bf-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#bf-workspace>.container-xl{max-width:none;padding-inline:0}
#bf-workspace .bf-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#bf-workspace .bf-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0}
#bf-workspace .bf-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#bf-workspace .bf-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#bf-workspace .bf-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0}
#bf-workspace .bf-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#bf-workspace .bf-card-body{padding:22px}
#bf-workspace .bf-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px}
#bf-workspace .bf-label .req{color:#dc2626;margin-left:2px}
#bf-workspace .form-control{height:40px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#bf-workspace .form-control:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#bf-workspace .bf-save-bar{display:flex;align-items:center;justify-content:flex-end;gap:10px}
#bf-workspace .bf-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 22px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28)}
#bf-workspace .bf-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#bf-workspace .bf-btn-save:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .bf-title,[data-bs-theme="dark"] #bf-workspace .bf-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #bf-workspace .bf-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #bf-workspace .bf-card-head{border-color:#27272a}
[data-bs-theme="dark"] #bf-workspace .bf-label{color:#e4e4e7}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl bf-head" style="max-width:none;">
        <div class="bf-crumb">
            <a href="javascript:void(0)" onclick="load_content('All Brands','<?php echo $site_url.$path_admin ?>/brands','nav-item-brands')">All Brands</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>Edit Brand</span>
        </div>
        <h2 class="bf-title">Edit Brand</h2>
    </div>
</div>

<div class="page-body" id="bf-workspace">
    <div class="container-xl">
        <form class="form-edit-brand">
            <input type="hidden" name="action" value="edit-brand">
            <input type="hidden" name="b_id" value="<?= htmlspecialchars($b_id, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="bf-card">
                <div class="bf-card-head">
                    <span class="bf-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    </span>
                    <div>
                        <h3 class="bf-card-title">Brand Details</h3>
                        <p class="bf-card-sub">Rename this brand workspace identifier.</p>
                    </div>
                </div>
                <div class="bf-card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="brand-name" class="bf-label">Brand Name<span class="req">*</span></label>
                            <input type="text" class="form-control" id="brand-name" name="brand-name" placeholder="Brand Name" value="<?= htmlspecialchars($brandRow['identify_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bf-save-bar">
                <button class="bf-btn-save btn-edit-brand" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.bfEdit');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('submit.bfEdit', '#bf-workspace .form-edit-brand', function (e) {
        e.preventDefault();
        var $btn = $(this).find('.btn-edit-brand');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST', url: ENDPOINT,
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    location.reload();
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { $btn.prop('disabled', false).html(origHtml); }
        });
    });
})(jQuery);
</script>
