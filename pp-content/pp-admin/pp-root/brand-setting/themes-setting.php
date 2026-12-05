<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$tsPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$tsRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($tsPerm, 'brand_settings', $tsRole) || !hasPermission($tsPerm, 'theme_settings', 'edit', $tsRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$params = json_decode($_POST['params'] ?? '{}', true);
$slug = getParam($params, 'slug');

if ($slug === null) {
    http_response_code(403);
    exit('Invalid slug');
}

$slug = escape_string($slug);
if (($global_response_brand['response'][0]['theme'] ?? '') !== $slug) {
    http_response_code(403);
    exit('Invalid slug');
}

$classFile = __DIR__ . '/../../../pp-modules/pp-themes/' . $slug . '/class.php';
if (!file_exists($classFile)) {
    http_response_code(403);
    exit('Invalid slug');
}

require_once $classFile;
$class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Theme';
$theme = new $class();
$fields = $theme->fields();
$supported_languages = $theme->supported_languages();
$themeInfo = method_exists($theme, 'info') ? $theme->info() : [];
$themeTitle = $themeInfo['title'] ?? ucwords(str_replace('-', ' ', $slug));
$themeSlug = $slug;
$brandId = $global_response_brand['response'][0]['brand_id'];
?>
<style>
.ts-head{padding:0 12px}
.ts-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px;flex-wrap:wrap}
.ts-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.ts-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.ts-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ts-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#ts-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#ts-workspace>.container-xl{max-width:none;padding-inline:0}
#ts-workspace .ts-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#ts-workspace .ts-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0}
#ts-workspace .ts-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#ts-workspace .ts-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#ts-workspace .ts-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0;line-height:1.3}
#ts-workspace .ts-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#ts-workspace .ts-card-body{padding:22px}

#ts-workspace .ts-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px}
#ts-workspace .ts-label .req{color:#dc2626;margin-left:2px}
#ts-workspace .form-control,#ts-workspace .form-select,#ts-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#ts-workspace textarea.form-control{height:auto;min-height:100px;padding:10px 12px;line-height:1.5}
#ts-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 10px}
#ts-workspace .choices{margin-bottom:0;width:100%}
#ts-workspace .choices__list--dropdown,#ts-workspace .choices__list[aria-expanded]{z-index:50}
#ts-workspace .form-control:focus,#ts-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#ts-workspace .ts-hint{display:block;margin-top:6px;font-size:12.5px;color:var(--pp-dark-muted,#71717a);line-height:1.45}

#ts-workspace .ts-color-wrap{display:flex;align-items:center;gap:10px}
#ts-workspace input[type="color"].form-control{width:54px;height:40px;padding:4px;cursor:pointer;flex:none}
#ts-workspace .ts-color-hex{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13.5px;color:#52525b}
#ts-workspace .form-switch .form-check-input{width:42px;height:23px;cursor:pointer;border-color:#d4d4d8;background-color:#d4d4d8}
#ts-workspace .form-switch .form-check-input:checked{background-color:#2563eb;border-color:#2563eb}
#ts-workspace .ts-img-preview{margin-top:10px;height:96px;max-width:280px;border-radius:10px;border:1px solid #e4e4e7;background:#fafafa;padding:8px;display:flex;align-items:center;justify-content:center;overflow:hidden}
#ts-workspace .ts-img-preview img{max-width:100%;max-height:100%;object-fit:contain}
#ts-workspace .ts-lang-list{display:flex;flex-wrap:wrap;gap:8px}
#ts-workspace .ts-lang-pill{display:inline-flex;align-items:center;padding:4px 12px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:12.5px;font-weight:600}

#ts-workspace .ts-save-bar{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding-top:4px}
#ts-workspace .ts-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 20px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28)}
#ts-workspace .ts-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#ts-workspace .ts-btn-save:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .ts-title,[data-bs-theme="dark"] #ts-workspace .ts-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #ts-workspace .ts-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #ts-workspace .ts-card-head{border-color:#27272a}
[data-bs-theme="dark"] #ts-workspace .ts-label{color:#e4e4e7}
[data-bs-theme="dark"] #ts-workspace .ts-img-preview{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #ts-workspace .ts-lang-pill{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #ts-workspace .ts-color-hex{color:#a1a1aa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl ts-head" style="max-width:none;">
        <div class="ts-crumb">
            <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <a href="javascript:void(0)" onclick="load_content('Themes','<?php echo $site_url.$path_admin ?>/brand-setting/themes','nav-item-brand-setting')">Themes</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span><?= htmlspecialchars($themeTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <h2 class="ts-title"><?= htmlspecialchars($themeTitle, ENT_QUOTES, 'UTF-8') ?> Settings</h2>
    </div>
</div>

<div class="page-body" id="ts-workspace">
    <div class="container-xl">
        <form class="form-submit" enctype="multipart/form-data">
            <input type="hidden" name="action" value="theme-setting-update">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="ts-card">
                <div class="ts-card-head">
                    <span class="ts-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                    </span>
                    <div>
                        <h3 class="ts-card-title">Theme Configuration</h3>
                        <p class="ts-card-sub">Customize appearance, colors, and checkout layout options for this theme.</p>
                    </div>
                </div>
                <div class="ts-card-body">
                    <div class="row g-3">
                        <?php foreach ($fields as $field):
                            $optionName = $themeSlug . '-' . $field['name'];
                            $value = (($field['value'] ?? '') === '--') ? '' : ($field['value'] ?? '');
                            $envVal = get_env($optionName, $brandId);
                            $value = ($envVal == '--' || $envVal == '') ? $value : $envVal;
                            if (!empty($field['multiple']) && !empty($value)) {
                                $value = is_array($value) ? $value : json_decode($value, true);
                            }
                            $reqAttr = !empty($field['required']) ? 'required' : '';
                            $ph = htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="col-md-6">
                            <label class="ts-label">
                                <?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($field['required'])): ?><span class="req">*</span><?php endif; ?>
                            </label>
                            <div>
                                <?php switch ($field['type']):
                                    case 'text': ?>
                                        <input type="text" class="form-control" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $ph ?>" <?= $reqAttr ?>>
                                    <?php break; case 'color': ?>
                                        <div class="ts-color-wrap">
                                            <input type="color" class="form-control ts-color-input" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?>" <?= $reqAttr ?>>
                                            <span class="ts-color-hex"><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    <?php break; case 'textarea': ?>
                                        <textarea class="form-control" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $ph ?>" <?= $reqAttr ?>><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <?php break; case 'select':
                                        $multiple = !empty($field['multiple']);
                                        $name = $multiple ? $field['name'] . '[]' : $field['name'];
                                        $valueArray = $multiple ? (array)$value : [$value];
                                    ?>
                                        <select class="form-select js-select" data-search="true" data-remove="true" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= $multiple ? 'multiple' : '' ?> <?= $reqAttr ?>>
                                            <?php foreach ($field['options'] as $k => $v): ?>
                                                <option value="<?= htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($k, $valueArray) ? 'selected' : '' ?>><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php break; case 'checkbox': ?>
                                        <div class="form-check form-switch pt-1">
                                            <input class="form-check-input" type="checkbox" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" value="1" <?= $value ? 'checked' : '' ?>>
                                        </div>
                                    <?php break; case 'image': ?>
                                        <input type="file" class="form-control img-input" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" data-preview="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" accept="image/*" <?= $reqAttr ?>>
                                        <div class="ts-img-preview">
                                            <img src="<?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?>" alt="" id="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                    <?php break; case 'radio': ?>
                                        <div class="d-flex flex-wrap gap-3 pt-1">
                                            <?php foreach ($field['options'] as $k => $v): ?>
                                                <label class="form-check d-inline-flex align-items-center gap-2 m-0">
                                                    <input class="form-check-input m-0" type="radio" name="<?= htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8') ?>" <?= ($value == $k) ? 'checked' : '' ?> <?= $reqAttr ?>>
                                                    <span class="form-check-label"><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                <?php break; endswitch; ?>
                            </div>
                            <?php if (!empty($field['hint'])): ?>
                                <small class="ts-hint"><?= $field['hint'] ?></small>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="ts-card">
                <div class="ts-card-head">
                    <span class="ts-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18M12.5 3a17 17 0 0 1 0 18"/></svg>
                    </span>
                    <div>
                        <h3 class="ts-card-title">Supported Languages</h3>
                        <p class="ts-card-sub">Languages bundled and ready for this checkout theme.</p>
                    </div>
                </div>
                <div class="ts-card-body">
                    <?php if (!empty($supported_languages)): ?>
                        <div class="ts-lang-list">
                            <?php foreach ($supported_languages as $language): ?>
                                <span class="ts-lang-pill"><?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted m-0">No supported languages available.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ts-save-bar">
                <button class="ts-btn-save btn-saveChanges" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.tsPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('input.tsPage', '#ts-workspace .ts-color-input', function () {
        var hex = this.parentElement.querySelector('.ts-color-hex');
        if (hex) hex.textContent = this.value;
    });

    $(document).on('change.tsPage', '#ts-workspace .img-input', function () {
        var file = this.files && this.files[0];
        var preview = document.getElementById(this.dataset.preview);
        if (!file || !preview) return;
        if (['image/jpeg', 'image/png'].indexOf(file.type) === -1) {
            toast('error', 'Action required!', 'The selected file is not a supported image format.');
            this.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            toast('error', 'Action required!', 'Image size exceeds the maximum allowed limit (Max: 2 MB).');
            this.value = '';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(file);
    });

    $(document).on('submit.tsPage', '#ts-workspace .form-submit', function (e) {
        e.preventDefault();
        var invalid = false;
        $(this).find('input[type="file"]').each(function () {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            if (!file.type.startsWith('image/')) {
                toast('error', 'Action required!', 'The selected file is not a supported image format.');
                invalid = true;
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                toast('error', 'Action required!', 'Image size exceeds the maximum allowed limit (Max: 2 MB).');
                invalid = true;
                return false;
            }
        });
        if (invalid) return;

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
