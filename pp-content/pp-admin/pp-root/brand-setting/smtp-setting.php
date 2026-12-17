<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$smtpPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$smtpRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($smtpPerm, 'brand_settings', $smtpRole) || !hasPermission($smtpPerm, 'brand_settings', 'view', $smtpRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$brandId        = $global_response_brand['response'][0]['brand_id'];
$smtpStatus     = get_env('smtp_status', $brandId);
$smtpHost       = get_env('smtp_host', $brandId);
$smtpPort       = get_env('smtp_port', $brandId);
$smtpEncryption = get_env('smtp_encryption', $brandId);
$smtpUsername   = get_env('smtp_username', $brandId);
$smtpPassword   = get_env('smtp_password', $brandId);
$allowEdit      = hasPermission($smtpPerm, 'brand_settings', 'edit', $smtpRole);
// View-only staff never receive the real SMTP password.
if (!$allowEdit) $smtpPassword = '';
?>
<style>
.smtp-head{padding:0 12px}
.smtp-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.smtp-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.smtp-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.smtp-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.smtp-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#smtp-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#smtp-workspace>.container-xl{max-width:none;padding-inline:0}
#smtp-workspace .smtp-card{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#smtp-workspace .smtp-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);border-radius:12px 12px 0 0;flex-wrap:wrap}
#smtp-workspace .smtp-head-left{display:flex;align-items:center;gap:12px}
#smtp-workspace .smtp-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#smtp-workspace .smtp-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#smtp-workspace .smtp-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0;line-height:1.3}
#smtp-workspace .smtp-card-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0;line-height:1.35}
#smtp-workspace .smtp-card-body{padding:22px}

#smtp-workspace .smtp-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink,#18181b);margin-bottom:6px}
#smtp-workspace .smtp-label .req{color:#dc2626;margin-left:2px}
#smtp-workspace .form-control,#smtp-workspace .form-select{height:40px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink,#09090b);background-color:var(--pp-dark-surface,#fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#smtp-workspace .form-control:focus,#smtp-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#smtp-workspace .smtp-hint{display:block;margin-top:6px;font-size:12.5px;color:var(--pp-dark-muted,#71717a);line-height:1.45}
#smtp-workspace .smtp-pw-wrap{position:relative}
#smtp-workspace .smtp-pw-wrap .form-control{padding-right:42px}
#smtp-workspace .smtp-pw-toggle{position:absolute;top:50%;right:6px;transform:translateY(-50%);width:30px;height:30px;border-radius:6px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
#smtp-workspace .smtp-pw-toggle:hover{background:#f4f4f5;color:#09090b}

#smtp-workspace .smtp-guide-btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 12px;border-radius:8px;border:1px solid #bfdbfe;background:#eff6ff;color:#2563eb;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
#smtp-workspace .smtp-guide-btn:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#smtp-workspace .smtp-guide-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

#smtp-workspace .smtp-save-bar{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding-top:4px}
#smtp-workspace .smtp-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 20px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28);transition:background .15s}
#smtp-workspace .smtp-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#smtp-workspace .smtp-btn-save:disabled{opacity:.65;cursor:not-allowed}

.smtp-dialog{border:0;border-radius:16px;padding:0;width:min(640px,calc(100vw - 24px));max-height:88vh;background:#fff;color:#0f172a;box-shadow:0 24px 60px rgba(9,9,11,.24),0 0 0 1px rgba(15,23,42,.08);overflow:hidden}
.smtp-dialog[open]{display:flex;flex-direction:column;animation:smtpPop .16s ease-out}
@keyframes smtpPop{from{opacity:0;transform:translateY(6px) scale(.985)}to{opacity:1;transform:none}}
.smtp-dialog::backdrop{background:rgba(9,9,11,.58);backdrop-filter:blur(3px)}
.smtp-dialog-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 22px;border-bottom:1px solid #e4e4e7;flex:none}
.smtp-dialog-head-l{display:flex;align-items:center;gap:12px;min-width:0}
.smtp-dialog-icon{width:38px;height:38px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none}
.smtp-dialog-icon svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.smtp-dialog-title{font-size:16px;font-weight:700;margin:0;color:#0f172a;letter-spacing:-.015em;line-height:1.25}
.smtp-dialog-sub{font-size:12.5px;color:#64748b;margin:2px 0 0;line-height:1.4}
.smtp-dialog-close{width:32px;height:32px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:none;transition:background .14s,color .14s}
.smtp-dialog-close:hover{background:#f4f4f5;color:#09090b}
.smtp-seg-wrap{padding:14px 22px 0;flex:none}
.smtp-seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;background:#f4f4f5;border-radius:10px;border:1px solid #e4e4e7}
.smtp-seg button{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 10px;border:0;border-radius:7px;background:transparent;color:#52525b;font-size:13px;font-weight:600;white-space:nowrap;min-width:0;cursor:pointer;transition:background .15s,color .15s}
.smtp-seg button:hover{color:#09090b}
.smtp-seg button.active{background:#fff;color:#0f172a;box-shadow:0 1px 3px rgba(15,23,42,.08)}
.smtp-seg .smtp-seg-tag{font-size:10.5px;font-weight:600;padding:1px 7px;border-radius:9999px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;white-space:nowrap;flex-shrink:0}
.smtp-dialog-body{padding:18px 22px 20px;overflow-y:auto;flex:1 1 auto;min-height:0;font-size:13.5px;line-height:1.6;color:#3f3f46}
.smtp-pane{display:none}
.smtp-pane.active{display:block}
.smtp-section-label{font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#71717a;margin:0 0 10px}
.smtp-steps{list-style:none;padding:0;margin:0 0 18px;display:flex;flex-direction:column;gap:10px}
.smtp-steps li{display:flex;gap:11px;align-items:flex-start;font-size:13px;color:#3f3f46;line-height:1.55}
.smtp-step-num{width:22px;height:22px;border-radius:999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none;margin-top:1px;font-variant-numeric:tabular-nums}
.smtp-steps strong{color:#0f172a}
.smtp-kv{border:1px solid #e4e4e7;border-radius:11px;overflow:hidden;background:#fff}
.smtp-kv-row{display:grid;grid-template-columns:135px 1fr auto;align-items:center;gap:12px;padding:10px 14px;border-bottom:1px solid #f1f5f9;font-size:13px}
.smtp-kv-row:last-child{border-bottom:0}
.smtp-kv-key{font-weight:600;color:#64748b}
.smtp-kv-val{color:#0f172a;min-width:0;overflow-wrap:anywhere;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.smtp-kv-val code{background:#f1f5f9;border:1px solid #e2e8f0;border-radius:6px;padding:2px 8px;color:#1d4ed8;font-size:12.5px;font-weight:600;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace}
.smtp-kv-val small{color:#71717a;font-size:12px}
.smtp-copy{width:30px;height:30px;border-radius:7px;border:1px solid #e4e4e7;background:#fafafa;color:#52525b;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:all .14s}
.smtp-copy:hover{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
.smtp-copy svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.smtp-note-box{margin-top:16px;padding:12px 14px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:12.5px;line-height:1.55;display:flex;gap:10px;align-items:flex-start}
.smtp-note-box svg{flex:none;margin-top:2px;width:16px;height:16px}
.smtp-dialog-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 22px;border-top:1px solid #e4e4e7;background:#fafafa;flex:none}
.smtp-btn-autofill{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:9px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13px;font-weight:600;cursor:pointer;transition:all .14s}
.smtp-btn-autofill:hover{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
.smtp-btn-autofill svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.smtp-btn-ok{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 18px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:background .14s}
.smtp-btn-ok:hover{background:#1d4ed8;border-color:#1d4ed8}
@media (max-width:576px){
    .smtp-dialog-head,.smtp-dialog-body,.smtp-dialog-foot{padding-inline:16px}
    .smtp-seg-wrap{padding:12px 16px 0}
    .smtp-seg{grid-template-columns:auto 1fr}
    .smtp-seg button{font-size:12px;gap:5px;padding:0 10px;height:34px}
    .smtp-seg .smtp-seg-tag{font-size:9.5px;padding:1px 6px}
    .smtp-kv-row{grid-template-columns:1fr auto;gap:4px 10px;padding:10px 12px}
    .smtp-kv-key{grid-column:1/-1;font-size:12px}
    .smtp-dialog-foot{flex-wrap:wrap}
    .smtp-btn-autofill,.smtp-btn-ok{flex:1 1 auto;justify-content:center}
}

[data-bs-theme="dark"] .smtp-title,[data-bs-theme="dark"] #smtp-workspace .smtp-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #smtp-workspace .smtp-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #smtp-workspace .smtp-card-head{border-color:#27272a}
[data-bs-theme="dark"] #smtp-workspace .smtp-label{color:#e4e4e7}
[data-bs-theme="dark"] #smtp-workspace .smtp-guide-btn{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #smtp-workspace .smtp-pw-toggle:hover{background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .smtp-dialog{background:#18181b;color:#f4f4f5;box-shadow:0 24px 60px rgba(0,0,0,.6),0 0 0 1px #27272a}
[data-bs-theme="dark"] .smtp-dialog-head{border-color:#27272a}
[data-bs-theme="dark"] .smtp-dialog-icon{background:rgba(37,99,235,.15);border-color:rgba(96,165,250,.3);color:#60a5fa}
[data-bs-theme="dark"] .smtp-dialog-title,[data-bs-theme="dark"] .smtp-steps strong,[data-bs-theme="dark"] .smtp-kv-val{color:#f4f4f5}
[data-bs-theme="dark"] .smtp-dialog-sub,[data-bs-theme="dark"] .smtp-section-label,[data-bs-theme="dark"] .smtp-kv-key,[data-bs-theme="dark"] .smtp-kv-val small{color:#a1a1aa}
[data-bs-theme="dark"] .smtp-dialog-close{color:#a1a1aa}
[data-bs-theme="dark"] .smtp-dialog-close:hover{background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .smtp-seg{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .smtp-seg button{color:#a1a1aa}
[data-bs-theme="dark"] .smtp-seg button:hover{color:#f4f4f5}
[data-bs-theme="dark"] .smtp-seg button.active{background:#27272a;color:#f4f4f5;box-shadow:none}
[data-bs-theme="dark"] .smtp-seg .smtp-seg-tag{background:rgba(16,185,129,.16);color:#34d399;border-color:rgba(52,211,153,.32)}
[data-bs-theme="dark"] .smtp-dialog-body,[data-bs-theme="dark"] .smtp-steps li{color:#d4d4d8}
[data-bs-theme="dark"] .smtp-step-num{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.32);color:#60a5fa}
[data-bs-theme="dark"] .smtp-kv{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .smtp-kv-row{border-color:#27272a}
[data-bs-theme="dark"] .smtp-kv-val code{background:rgba(37,99,235,.15);border-color:rgba(96,165,250,.3);color:#60a5fa}
[data-bs-theme="dark"] .smtp-copy{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] .smtp-copy:hover{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] .smtp-note-box{background:rgba(217,119,6,.1);border-color:rgba(245,158,11,.28);color:#f59e0b}
[data-bs-theme="dark"] .smtp-dialog-foot{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .smtp-btn-autofill{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .smtp-btn-autofill:hover{background:#27272a;border-color:#3f3f46;color:#fff}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl smtp-head" style="max-width:none;">
        <div class="smtp-crumb">
            <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>SMTP Settings</span>
        </div>
        <h2 class="smtp-title">SMTP Settings</h2>
    </div>
</div>

<div class="page-body" id="smtp-workspace">
    <div class="container-xl">
        <form action="" class="form-smtp-setting" enctype="multipart/form-data">
            <input type="hidden" name="action" value="smtp-setting">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="smtp-card">
                <div class="smtp-card-head">
                    <div class="smtp-head-left">
                        <span class="smtp-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>
                        </span>
                        <div>
                            <h3 class="smtp-card-title">SMTP Configuration</h3>
                            <p class="smtp-card-sub">Route payment receipts and customer alerts through your own authenticated mail server.</p>
                        </div>
                    </div>
                    <button type="button" class="smtp-guide-btn" id="smtp-open-guide">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        Setup Guide
                    </button>
                </div>

                <div class="smtp-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_status">SMTP Status<span class="req">*</span></label>
                            <select class="form-select" id="smtp_status" name="smtp_status">
                                <option value="enabled" <?= $smtpStatus == 'enabled' ? 'selected' : '' ?>>Enabled</option>
                                <option value="disabled" <?= $smtpStatus == 'disabled' ? 'selected' : '' ?>>Disabled</option>
                            </select>
                            <small class="smtp-hint">Enable SMTP to securely route emails through an external server. If disabled, defaults to native mail().</small>
                        </div>

                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_host">SMTP Host<span class="req">*</span></label>
                            <input type="text" class="form-control" id="smtp_host" name="smtp_host" placeholder="e.g. smtp.gmail.com" value="<?= htmlspecialchars((string)$smtpHost, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_port">SMTP Port<span class="req">*</span></label>
                            <input type="number" class="form-control" id="smtp_port" name="smtp_port" placeholder="e.g. 465 or 587" value="<?= htmlspecialchars((string)$smtpPort, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_encryption">Encryption<span class="req">*</span></label>
                            <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                <option value="tls" <?= $smtpEncryption == 'tls' ? 'selected' : '' ?>>TLS (Recommended for 587)</option>
                                <option value="ssl" <?= $smtpEncryption == 'ssl' ? 'selected' : '' ?>>SSL (Recommended for 465)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_username">SMTP Username<span class="req">*</span></label>
                            <input type="text" class="form-control" id="smtp_username" name="smtp_username" placeholder="e.g. your_email@gmail.com" value="<?= htmlspecialchars((string)$smtpUsername, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="smtp-label" for="smtp_password">SMTP Password<span class="req">*</span></label>
                            <div class="smtp-pw-wrap">
                                <input type="password" class="form-control" id="smtp_password" name="smtp_password" placeholder="<?= $allowEdit ? 'Enter SMTP password or App Password' : '•••••• (hidden)' ?>" value="<?= htmlspecialchars((string)$smtpPassword, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" class="smtp-pw-toggle" id="smtp-toggle-pw" aria-label="Toggle password visibility">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($allowEdit): ?>
            <div class="smtp-save-bar">
                <button type="submit" class="smtp-btn-save btn-save-smtp">Save Settings</button>
            </div>
            <?php endif; ?>
        </form>

        <?php if ($allowEdit):
            $defaultTestEmail = trim((string)($global_user_response['response'][0]['email'] ?? ''));
            if ($defaultTestEmail === '--') $defaultTestEmail = '';
        ?>
        <div class="smtp-card" style="margin-top:18px;">
            <div class="smtp-card-head">
                <div class="smtp-head-left">
                    <span class="smtp-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </span>
                    <div>
                        <h3 class="smtp-card-title">Test SMTP Delivery</h3>
                        <p class="smtp-card-sub">Send a real test email using the settings above to verify inbox delivery.</p>
                    </div>
                </div>
            </div>
            <div class="smtp-card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label class="smtp-label" for="smtp_test_email">Recipient Email Address</label>
                        <input type="email" class="form-control" id="smtp_test_email" placeholder="e.g. you@gmail.com" value="<?= htmlspecialchars($defaultTestEmail, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="smtp-btn-save w-100" id="btn-send-test-email" style="background:var(--pp-dark-surface,#fff);color:var(--pp-dark-blue,#2563eb);border:1px solid var(--pp-dark-blue-line,#bfdbfe);box-shadow:none;">
                            Send Test Email
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<dialog id="smtp-guide-dialog" class="smtp-dialog" aria-labelledby="smtp-guide-title">
    <div class="smtp-dialog-head">
        <div class="smtp-dialog-head-l">
            <span class="smtp-dialog-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>
            </span>
            <div>
                <h3 class="smtp-dialog-title" id="smtp-guide-title">SMTP Setup Guide</h3>
                <p class="smtp-dialog-sub">Choose your mail provider and follow the steps to deliver receipts straight to the inbox.</p>
            </div>
        </div>
        <button type="button" class="smtp-dialog-close" id="smtp-close-guide" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="smtp-seg-wrap">
        <div class="smtp-seg" role="tablist" aria-label="SMTP provider options">
            <button type="button" class="active" data-smtp-tab="gmail" role="tab" aria-selected="true">
                <span>Gmail SMTP</span>
                <span class="smtp-seg-tag">Recommended</span>
            </button>
            <button type="button" data-smtp-tab="cpanel" role="tab" aria-selected="false">
                <span>cPanel / Webmail</span>
            </button>
        </div>
    </div>

    <div class="smtp-dialog-body" id="smtp-guide-body">
        <div class="smtp-pane active" data-smtp-pane="gmail">
            <p class="smtp-section-label">1. Create a Google App Password</p>
            <ol class="smtp-steps">
                <li>
                    <span class="smtp-step-num">1</span>
                    <div>Open <strong>Manage your Google Account &rarr; Security</strong> and enable <strong>2-Step Verification</strong>.</div>
                </li>
                <li>
                    <span class="smtp-step-num">2</span>
                    <div>Search for <strong>App Passwords</strong> in your Google Account (your regular Gmail password will not work).</div>
                </li>
                <li>
                    <span class="smtp-step-num">3</span>
                    <div>Enter <strong>Profess0rPay</strong> as the app name, click <strong>Create</strong>, and copy the 16-character password.</div>
                </li>
            </ol>

            <p class="smtp-section-label">2. Gmail SMTP Settings</p>
            <div class="smtp-kv">
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">SMTP Host</span>
                    <span class="smtp-kv-val"><code>smtp.gmail.com</code></span>
                    <button type="button" class="smtp-copy" data-copy="smtp.gmail.com" title="Copy host"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">SMTP Port</span>
                    <span class="smtp-kv-val"><code>465</code> <small>(or 587 for TLS)</small></span>
                    <button type="button" class="smtp-copy" data-copy="465" title="Copy port"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Encryption</span>
                    <span class="smtp-kv-val"><code>ssl</code> <small>(use tls with port 587)</small></span>
                    <button type="button" class="smtp-copy" data-copy="ssl" title="Copy encryption"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Username</span>
                    <span class="smtp-kv-val">Your Gmail address <small>(e.g. you@gmail.com)</small></span>
                    <span></span>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Password</span>
                    <span class="smtp-kv-val">The 16-character <strong>App Password</strong></span>
                    <span></span>
                </div>
            </div>
        </div>

        <div class="smtp-pane" data-smtp-pane="cpanel">
            <p class="smtp-section-label">1. Prepare Your Domain Email</p>
            <ol class="smtp-steps">
                <li>
                    <span class="smtp-step-num">1</span>
                    <div>In cPanel, open <strong>Email Accounts</strong> and create an address (e.g. <strong>support@yourdomain.com</strong>).</div>
                </li>
                <li>
                    <span class="smtp-step-num">2</span>
                    <div>In <strong>Email Deliverability</strong>, verify that <strong>SPF</strong>, <strong>DKIM</strong>, and <strong>DMARC</strong> TXT records are added in your DNS (Cloudflare / registrar).</div>
                </li>
                <li>
                    <span class="smtp-step-num">3</span>
                    <div>In <strong>Email Routing</strong>, select your domain and save <strong>Local Mail Exchanger</strong>.</div>
                </li>
            </ol>

            <p class="smtp-section-label">2. cPanel / Webmail Settings</p>
            <div class="smtp-kv">
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">SMTP Host</span>
                    <span class="smtp-kv-val"><code>localhost</code> <small>or</small> <code>mail.yourdomain.com</code></span>
                    <button type="button" class="smtp-copy" data-copy="localhost" title="Copy localhost"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">SMTP Port</span>
                    <span class="smtp-kv-val"><code>465</code></span>
                    <button type="button" class="smtp-copy" data-copy="465" title="Copy port"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Encryption</span>
                    <span class="smtp-kv-val"><code>ssl</code></span>
                    <button type="button" class="smtp-copy" data-copy="ssl" title="Copy encryption"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Username</span>
                    <span class="smtp-kv-val">Full email address <small>(e.g. support@yourdomain.com)</small></span>
                    <span></span>
                </div>
                <div class="smtp-kv-row">
                    <span class="smtp-kv-key">Password</span>
                    <span class="smtp-kv-val">Your email account password</span>
                    <span></span>
                </div>
            </div>
        </div>

        <div class="smtp-note-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div><strong>Tip:</strong> Set your Brand's <strong>Support Email</strong> to the same address as your <strong>SMTP Username</strong> so Gmail and Outlook don't flag receipts as spam.</div>
        </div>
    </div>

    <div class="smtp-dialog-foot">
        <button type="button" class="smtp-btn-autofill" id="smtp-autofill-btn">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            <span>Auto-fill Gmail Defaults</span>
        </button>
        <button type="button" class="smtp-btn-ok" id="smtp-ok-guide">Done</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.smtpPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Error'), description: desc || 'Something went wrong. Please try again.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    var activeGuideTab = 'gmail';
    $(document).on('click.smtpPage', '#smtp-open-guide', function () {
        var dlg = document.getElementById('smtp-guide-dialog');
        var body = document.getElementById('smtp-guide-body');
        if (dlg && dlg.showModal) {
            dlg.showModal();
            if (body) body.scrollTop = 0;
        }
    });
    $(document).on('click.smtpPage', '#smtp-close-guide, #smtp-ok-guide', function () {
        var dlg = document.getElementById('smtp-guide-dialog');
        if (dlg && dlg.open) dlg.close();
    });
    $(document).on('click.smtpPage', '#smtp-guide-dialog', function (e) {
        if (e.target === this && this.open) this.close();
    });
    $(document).on('click.smtpPage', '#smtp-guide-dialog [data-smtp-tab]', function () {
        activeGuideTab = this.getAttribute('data-smtp-tab') || 'gmail';
        $('#smtp-guide-dialog [data-smtp-tab]').removeClass('active').attr('aria-selected', 'false');
        $(this).addClass('active').attr('aria-selected', 'true');
        $('#smtp-guide-dialog [data-smtp-pane]').removeClass('active');
        $('#smtp-guide-dialog [data-smtp-pane="' + activeGuideTab + '"]').addClass('active');
        $('#smtp-autofill-btn span').text(activeGuideTab === 'gmail' ? 'Auto-fill Gmail Defaults' : 'Auto-fill cPanel Defaults');
        var body = document.getElementById('smtp-guide-body');
        if (body) body.scrollTop = 0;
    });
    $(document).on('click.smtpPage', '#smtp-autofill-btn', function () {
        $('#smtp_status').val('enabled');
        $('#smtp_host').val(activeGuideTab === 'gmail' ? 'smtp.gmail.com' : 'localhost');
        $('#smtp_port').val('465');
        $('#smtp_encryption').val('ssl');
        var dlg = document.getElementById('smtp-guide-dialog');
        if (dlg && dlg.open) dlg.close();
        toast('success', 'Defaults Applied', 'Host, Port, and Encryption filled. Enter your username & password and click Save Settings.');
    });
    $(document).on('click.smtpPage', '#smtp-guide-dialog .smtp-copy', function () {
        var val = this.getAttribute('data-copy');
        if (!val) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(val);
        }
        toast('success', 'Copied', '"' + val + '" copied to clipboard.');
    });

    $(document).on('click.smtpPage', '#smtp-toggle-pw', function () {
        var inp = document.getElementById('smtp_password');
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
    });

    $(document).on('submit.smtpPage', '#smtp-workspace .form-smtp-setting', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('.btn-save-smtp');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            data: $form.serialize(),
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function (xhr) {
                var msg = 'Something went wrong. Please try again.';
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed.title) msg = parsed.title + ': ' + parsed.message;
                } catch (e) {}
                toast('error', 'Error', msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    $(document).on('click.smtpPage', '#btn-send-test-email', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var toEmail = String($('#smtp_test_email').val() || '').trim();
        if (!toEmail || toEmail.indexOf('@') === -1) {
            toast('error', 'Invalid Email', 'Please enter a valid recipient email address.');
            $('#smtp_test_email').focus();
            return;
        }
        var csrfEl = document.querySelector('#smtp-workspace input[name="csrf_token"]') || document.querySelector('input[name="csrf_token_default"]');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Sending...');

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            dataType: 'json',
            data: {
                action: 'smtp-test-email',
                csrf_token: csrfEl ? csrfEl.value : '',
                test_email: toEmail,
                smtp_host: $('#smtp_host').val(),
                smtp_port: $('#smtp_port').val(),
                smtp_encryption: $('#smtp_encryption').val(),
                smtp_username: $('#smtp_username').val(),
                smtp_password: $('#smtp_password').val()
            },
            success: function (res) {
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    toast('success', res.title || 'Test Email Sent', res.message || 'Check your inbox (and spam folder).');
                } else {
                    toast('error', (res && res.title) || 'Test Failed', (res && res.message) || 'Could not send test email.');
                }
            },
            error: function () {
                toast('error', 'Error', 'Failed to reach server. Please try again.');
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });
})(jQuery);
</script>
