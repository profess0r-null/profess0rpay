<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$aePerm = json_decode($global_response_permission['response'][0]['permission'], true);
$aeRole = $global_user_response['response'][0]['role'];

// Add-ons are global: admin role only.
if ($aeRole !== 'admin' || !canAccessPage($aePerm, 'addons', $aeRole) || !hasPermission($aePerm, 'addons', 'edit', $aeRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$ref = getParam($params, 'ref');

if ($ref === null) {
    http_response_code(403);
    exit('Invalid slug');
}

$ref = escape_string($ref);
$response_addon = json_decode(getData($db_prefix . 'addon', 'WHERE addon_id = "' . $ref . '"'), true);
if (empty($response_addon['status']) || empty($response_addon['response'][0])) {
    http_response_code(403);
    exit('Invalid slug');
}

$addonRow = $response_addon['response'][0];
$addonFile = __DIR__ . '/../../../pp-modules/pp-addons/' . $addonRow['slug'] . '/class.php';
if (!file_exists($addonFile)) {
    http_response_code(403);
    exit('Invalid slug');
}

require_once $addonFile;
$slug = basename(__DIR__ . '/../../../pp-modules/pp-addons/' . $addonRow['slug']);
$class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Addon';
if (!class_exists($class)) {
    http_response_code(403);
    exit('Invalid slug');
}

$addonObj = new $class();
if (!method_exists($addonObj, 'info')) {
    http_response_code(403);
    exit('Invalid info');
}
$addonInfo = $addonObj->info();
?>
<style>
.ae-head{padding:0 12px}
.ae-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.ae-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.ae-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.ae-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ae-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#ae-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#ae-workspace>.container-xl{max-width:none;padding-inline:0}
#ae-workspace .ae-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#ae-workspace .ae-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0}
#ae-workspace .ae-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#ae-workspace .ae-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#ae-workspace .ae-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0}
#ae-workspace .ae-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#ae-workspace .ae-card-body{padding:22px}

#ae-workspace .ae-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px}
#ae-workspace .ae-label .req{color:#dc2626;margin-left:2px}
#ae-workspace .form-control,#ae-workspace .form-select,#ae-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#ae-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 10px}
#ae-workspace .choices{margin-bottom:0;width:100%}
#ae-workspace .choices__list--dropdown,#ae-workspace .choices__list[aria-expanded]{z-index:50}
#ae-workspace .form-control:focus,#ae-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#ae-workspace .ae-save-bar{display:flex;align-items:center;justify-content:flex-end;margin-bottom:22px}
#ae-workspace .ae-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 20px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28)}
#ae-workspace .ae-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#ae-workspace .ae-btn-save:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .ae-title,[data-bs-theme="dark"] #ae-workspace .ae-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #ae-workspace .ae-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #ae-workspace .ae-card-head{border-color:#27272a}
[data-bs-theme="dark"] #ae-workspace .ae-label{color:#e4e4e7}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl ae-head" style="max-width:none;">
        <div class="ae-crumb">
            <a href="javascript:void(0)" onclick="load_content('Addons','<?php echo $site_url.$path_admin ?>/addons','nav-item-addons')">Addons</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span><?= htmlspecialchars($addonRow['name'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <h2 class="ae-title">Addon Settings</h2>
    </div>
</div>

<div class="page-body" id="ae-workspace">
    <div class="container-xl">
        <form class="form-submit" enctype="multipart/form-data">
            <input type="hidden" name="action" value="addon-setting-update">
            <input type="hidden" name="addon-id" value="<?= htmlspecialchars($addonRow['addon_id'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="ae-card">
                <div class="ae-card-head">
                    <span class="ae-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    </span>
                    <div>
                        <h3 class="ae-card-title">Addon Information</h3>
                        <p class="ae-card-sub">Manage activation state for this addon.</p>
                    </div>
                </div>
                <div class="ae-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="ae-label" for="addon_name">Addon Name<span class="req">*</span></label>
                            <input type="text" class="form-control" id="addon_name" name="addon_name" value="<?= htmlspecialchars($addonRow['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter addon name" required readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="ae-label" for="status">Status<span class="req">*</span></label>
                            <select class="js-select" id="status" name="status" data-search="true" data-remove="true" data-placeholder="Select status" required>
                                <option value="active" <?= ($addonRow['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($addonRow['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ae-save-bar">
                <button class="ae-btn-save btn-saveChanges" type="submit">Save Changes</button>
            </div>
        </form>

        <?php
        if (method_exists($addonObj, 'configuration')) {
            echo $addonObj->configuration();
        }
        ?>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.aePage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('submit.aePage', '#ae-workspace .form-submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('.btn-saveChanges');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            data: new FormData(this),
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') toast('success', res.title, res.message);
                else toast('error', res && res.title, res && res.message);
            },
            error: function () { toast('error'); },
            complete: function () { $btn.prop('disabled', false).html(origHtml); }
        });
    });
})(jQuery);
</script>
