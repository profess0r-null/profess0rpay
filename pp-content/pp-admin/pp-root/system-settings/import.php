<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$ssPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$ssRole = $global_user_response['response'][0]['role'];

// Global settings: admin role only.
if ($ssRole !== 'admin' || !canAccessPage($ssPerm, 'system_settings', $ssRole) || !hasPermission($ssPerm, 'system_settings', 'manage_import', $ssRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}
?>
<style>
#import-workspace{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#import-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
.im-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap}

.im-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 15px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.im-btn:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa;color:#09090b}
.im-btn:disabled{opacity:.6;cursor:not-allowed}
.im-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.24)}
.im-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.im-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

#import-workspace .im-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);overflow:hidden}
#import-workspace .im-card-head{padding:16px 22px;border-bottom:1px solid #f4f4f5;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#import-workspace .im-card-title{font-size:16px;font-weight:600;color:#09090b;margin:0}
#import-workspace .im-card-sub{font-size:13.5px;color:#71717a;margin:3px 0 0;line-height:1.45}
#import-workspace .im-card-body{padding:22px}

#import-workspace .im-tags{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:18px}
#import-workspace .im-tag{display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12.5px;font-weight:600}

#import-workspace .im-file-hidden{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
#import-workspace .im-dropzone{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;min-height:164px;padding:24px 20px;border:1.5px dashed #d4d4d8;border-radius:11px;background:#fafafa;cursor:pointer;text-align:center;transition:border-color .15s,background .15s}
#import-workspace .im-dropzone:hover,#import-workspace .im-dropzone.is-dragover{border-color:#2563eb;background:#eff6ff}
#import-workspace .im-dz-icon{width:44px;height:44px;border-radius:10px;background:#fff;border:1px solid #e4e4e7;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 1px 2px rgba(0,0,0,.04)}
#import-workspace .im-dz-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#import-workspace .im-dz-title{font-size:14.5px;font-weight:600;color:#09090b;margin:0}
#import-workspace .im-dz-title strong{color:#2563eb}
#import-workspace .im-dz-sub{font-size:13px;color:#71717a;margin:0}

#import-workspace .im-file-pill{display:none;align-items:center;justify-content:space-between;gap:12px;margin-top:12px;padding:11px 14px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe}
#import-workspace .im-file-pill.is-shown{display:flex}
#import-workspace .im-file-meta{display:flex;align-items:center;gap:10px;min-width:0}
#import-workspace .im-file-name{font-size:13.5px;font-weight:600;color:#1e3a8a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#import-workspace .im-file-size{font-size:12.5px;color:#2563eb;font-variant-numeric:tabular-nums;white-space:nowrap}
#import-workspace .im-file-remove{border:0;background:transparent;color:#1d4ed8;font-size:13px;font-weight:600;cursor:pointer;padding:2px 6px;border-radius:6px}
#import-workspace .im-file-remove:hover{background:#dbeafe}

#import-workspace .im-actions{display:flex;align-items:center;gap:10px;margin-top:18px}

[data-bs-theme="dark"] .im-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .im-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] #import-workspace .im-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #import-workspace .im-card-head{border-color:#27272a}
[data-bs-theme="dark"] #import-workspace .im-card-title,
[data-bs-theme="dark"] #import-workspace .im-dz-title{color:#f4f4f5}
[data-bs-theme="dark"] #import-workspace .im-card-sub,
[data-bs-theme="dark"] #import-workspace .im-dz-sub{color:#a1a1aa}
[data-bs-theme="dark"] #import-workspace .im-tag{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #import-workspace .im-dropzone{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #import-workspace .im-dropzone:hover,#import-workspace .im-dropzone.is-dragover{background:rgba(37,99,235,.12);border-color:#3b82f6}
[data-bs-theme="dark"] #import-workspace .im-dz-icon{background:#18181b;border-color:#27272a;color:#60a5fa}
[data-bs-theme="dark"] #import-workspace .im-file-pill{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35)}
[data-bs-theme="dark"] #import-workspace .im-file-name{color:#dbeafe}
[data-bs-theme="dark"] #import-workspace .im-file-size,
[data-bs-theme="dark"] #import-workspace .im-file-remove{color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="im-head-row">
            <div>
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">System Settings</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Import</a></li>
                    </ol>
                </div>
                <h2 class="page-title mb-0">Import</h2>
            </div>
            <button type="button" class="im-btn" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">
                <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                Back
            </button>
        </div>
    </div>
</div>

<div class="page-body" id="import-workspace">
    <div class="container-xl">
        <div class="im-card">
            <div class="im-card-head">
                <div>
                    <h3 class="im-card-title">Import Module Package</h3>
                    <p class="im-card-sub">Upload a packaged ZIP archive to install themes, add-ons, payment gateways, or system modules.</p>
                </div>
            </div>
            <div class="im-card-body">
                <div class="im-tags" aria-label="Supported package types">
                    <span class="im-tag">Themes</span>
                    <span class="im-tag">Add-ons</span>
                    <span class="im-tag">Payment Gateways</span>
                    <span class="im-tag">Modules</span>
                </div>

                <form action="" class="form-general-setting" id="im-upload-form" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="system-settings-import">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">

                    <label class="im-dropzone" id="im-dropzone" for="zip_file">
                        <input type="file" name="zip_file" class="im-file-hidden" id="zip_file" accept=".zip" required>
                        <span class="im-dz-icon">
                            <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="m7 9 5-5 5 5"/><path d="M12 4v12"/></svg>
                        </span>
                        <p class="im-dz-title">Drag &amp; drop your ZIP package here, or <strong>Browse</strong></p>
                        <p class="im-dz-sub">Only valid .zip module archives are supported.</p>
                    </label>

                    <div class="im-file-pill" id="im-file-pill">
                        <div class="im-file-meta">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span class="im-file-name" id="im-file-name"></span>
                            <span class="im-file-size" id="im-file-size"></span>
                        </div>
                        <button type="button" class="im-file-remove" id="im-file-remove">Remove</button>
                    </div>

                    <div class="im-actions">
                        <button class="im-btn primary btn-save-changes" id="im-submit-btn" type="submit">
                            <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="m7 9 5-5 5 5"/><path d="M12 4v12"/></svg>
                            Upload &amp; Import
                        </button>
                        <button type="button" class="im-btn" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var form       = document.getElementById('im-upload-form');
    var fileInput  = document.getElementById('zip_file');
    var dropzone   = document.getElementById('im-dropzone');
    var filePill   = document.getElementById('im-file-pill');
    var fileNameEl = document.getElementById('im-file-name');
    var fileSizeEl = document.getElementById('im-file-size');
    var removeBtn  = document.getElementById('im-file-remove');
    var submitBtn  = document.getElementById('im-submit-btn');

    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title, description: desc, svg: svg, timeout: 6000, top: 70 });
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 B';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function showSelectedFile(file) {
        if (!file) {
            filePill.classList.remove('is-shown');
            fileNameEl.textContent = '';
            fileSizeEl.textContent = '';
            return;
        }
        if (!/\.zip$/i.test(file.name)) {
            notice(false, 'Invalid File', 'Please select a valid .zip archive.');
            fileInput.value = '';
            showSelectedFile(null);
            return;
        }
        fileNameEl.textContent = file.name;
        fileSizeEl.textContent = formatBytes(file.size);
        filePill.classList.add('is-shown');
    }

    fileInput.addEventListener('change', function () {
        showSelectedFile(this.files && this.files[0] ? this.files[0] : null);
    });

    removeBtn.addEventListener('click', function () {
        fileInput.value = '';
        showSelectedFile(null);
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.add('is-dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.remove('is-dragover'); });
    });
    dropzone.addEventListener('drop', function (e) {
        var files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length) {
            try {
                var dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
            } catch (err) {}
            showSelectedFile(files[0]);
        }
    });

    $(form).on('submit', function (e) {
        e.preventDefault();
        if (!fileInput.files || !fileInput.files.length) {
            notice(false, 'No File Selected', 'Please choose a .zip package before uploading.');
            return;
        }

        var formData = new FormData(this);
        var origHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Uploading...';

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (response) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                submitBtn.disabled = false;
                submitBtn.innerHTML = origHtml;

                if (response && response.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) {
                        i.value = response.csrf_token;
                    });
                }

                if (response && response.status === 'true') {
                    form.reset();
                    showSelectedFile(null);
                    notice(true, response.title || 'Import Complete', response.message || 'The package has been imported successfully.');
                } else {
                    notice(false, (response && response.title) || 'Import Failed', (response && response.message) || 'Could not import this package.');
                }
            },
            error: function () {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origHtml;
                notice(false, 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    });
})(jQuery);
</script>
