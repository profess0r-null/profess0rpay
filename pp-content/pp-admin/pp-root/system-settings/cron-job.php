<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$ssPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$ssRole = $global_user_response['response'][0]['role'];

// Global settings (incl. the cron secret): admin role only.
if ($ssRole !== 'admin' || !canAccessPage($ssPerm, 'system_settings', $ssRole) || !hasPermission($ssPerm, 'system_settings', 'manage_cron', $ssRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$cronKey     = (string)get_env('cron-job');
$cronLastRaw = trim((string)get_env('last-cron-invocation'));
$cronTz      = (string)($global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka');
if ($cronTz === '' || $cronTz === '--') $cronTz = 'Asia/Dhaka';
$cronLastLabel = ($cronLastRaw !== '' && $cronLastRaw !== '--')
    ? convertUTCtoUserTZ($cronLastRaw, $cronTz, 'M d, Y h:i A')
    : 'Never run yet';
$cronHasRun  = ($cronLastRaw !== '' && $cronLastRaw !== '--');
$cronUrl = rtrim($site_url, '/').'/'.trim($path_cron, '/');
$safeCronUrl = "'".str_replace("'", "'\"'\"'", $cronUrl)."'";
$cronCmd = 'curl -fsS -X POST -H "Authorization: Bearer ' . (preg_match('/^[a-f0-9]{16,64}$/Di', $cronKey) ? $cronKey : '<CRON_KEY>') . '" ' . $safeCronUrl . ' >/dev/null 2>&1';
$crontabLine = '* * * * * ' . $cronCmd;
?>
<style>
#cron-workspace{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#cron-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
.cr-head-row{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap}

.cr-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.cr-btn:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa;color:#09090b}
.cr-btn:disabled{opacity:.6;cursor:not-allowed}
.cr-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.22)}
.cr-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.cr-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

#cron-workspace .cr-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);margin-bottom:16px;overflow:hidden}
#cron-workspace .cr-card-head{padding:16px 22px;border-bottom:1px solid #f4f4f5;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#cron-workspace .cr-card-title{font-size:16px;font-weight:600;color:#09090b;margin:0}
#cron-workspace .cr-card-sub{font-size:13.5px;color:#71717a;margin:3px 0 0;line-height:1.45}
#cron-workspace .cr-status-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;margin-top:8px;border:1px solid #e4e4e7;background:#fafafa;color:#52525b}
#cron-workspace .cr-status-pill.is-ok{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
#cron-workspace .cr-status-dot{width:7px;height:7px;border-radius:50%;background:#a1a1aa}
#cron-workspace .cr-status-pill.is-ok .cr-status-dot{background:#10b981}
[data-bs-theme="dark"] #cron-workspace .cr-status-pill{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #cron-workspace .cr-status-pill.is-ok{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.35);color:#34d399}
#cron-workspace .cr-card-body{padding:20px 22px 22px}

#cron-workspace .cr-label{display:block;font-size:14px;font-weight:600;color:#18181b;margin-bottom:7px}
#cron-workspace .cr-cmd-box{display:flex;align-items:stretch;border:1px solid #e4e4e7;border-radius:9px;background:#fafafa;overflow:hidden;transition:border-color .15s,box-shadow .15s}
#cron-workspace .cr-cmd-box:focus-within{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#cron-workspace .cr-cmd-input{flex:1;min-width:0;border:0;background:transparent;padding:0 14px;height:42px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:13.5px;color:#09090b;outline:none}
#cron-workspace .cr-cmd-act{border:0;border-left:1px solid #e4e4e7;background:#fff;color:#52525b;padding:0 14px;display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s,color .15s;white-space:nowrap}
#cron-workspace .cr-cmd-act:hover:not(:disabled){background:#eff6ff;color:#2563eb}
#cron-workspace .cr-cmd-act svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#cron-workspace .cr-hint{display:block;margin-top:8px;font-size:13px;color:#71717a;line-height:1.5}

#cron-workspace .cr-guide-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:16px}
#cron-workspace .cr-step{padding:14px 16px;border-radius:10px;background:#fafafa;border:1px solid #e4e4e7}
#cron-workspace .cr-step-num{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12px;font-weight:700;margin-bottom:8px}
#cron-workspace .cr-step h4{margin:0 0 4px;font-size:14px;font-weight:600;color:#09090b}
#cron-workspace .cr-step p{margin:0;font-size:13px;color:#71717a;line-height:1.5}
#cron-workspace .cr-code-pill{display:inline-block;padding:1px 6px;border-radius:5px;background:#fff;border:1px solid #e4e4e7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12px;color:#18181b}

#cr-regen-dialog{width:min(430px,calc(100vw - 24px));padding:0;border:1px solid #e4e4e7;border-radius:14px;background:#fff;box-shadow:0 24px 55px -14px rgba(9,9,11,.25);overflow:hidden}
#cr-regen-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
#cr-regen-dialog header{padding:16px 20px;border-bottom:1px solid #e4e4e7}
#cr-regen-dialog header h3{margin:0;font-size:16px;font-weight:600;color:#09090b}
#cr-regen-dialog .cr-dlg-body{padding:16px 20px;font-size:14px;color:#52525b;line-height:1.55}
#cr-regen-dialog footer{padding:12px 20px;background:#fafafa;border-top:1px solid #e4e4e7;display:flex;justify-content:flex-end;gap:8px}

@media (max-width: 767.98px){
    #cron-workspace .cr-guide-grid{grid-template-columns:1fr}
}

[data-bs-theme="dark"] .cr-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .cr-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] #cron-workspace .cr-card,
[data-bs-theme="dark"] #cr-regen-dialog{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #cron-workspace .cr-card-head,
[data-bs-theme="dark"] #cr-regen-dialog header{border-color:#27272a}
[data-bs-theme="dark"] #cron-workspace .cr-card-title,
[data-bs-theme="dark"] #cron-workspace .cr-label,
[data-bs-theme="dark"] #cron-workspace .cr-step h4,
[data-bs-theme="dark"] #cr-regen-dialog header h3{color:#f4f4f5}
[data-bs-theme="dark"] #cron-workspace .cr-card-sub,
[data-bs-theme="dark"] #cron-workspace .cr-hint,
[data-bs-theme="dark"] #cron-workspace .cr-step p,
[data-bs-theme="dark"] #cr-regen-dialog .cr-dlg-body{color:#a1a1aa}
[data-bs-theme="dark"] #cron-workspace .cr-cmd-box,
[data-bs-theme="dark"] #cron-workspace .cr-step,
[data-bs-theme="dark"] #cr-regen-dialog footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #cron-workspace .cr-cmd-input,
[data-bs-theme="dark"] #cron-workspace .cr-code-pill{color:#f4f4f5}
[data-bs-theme="dark"] #cron-workspace .cr-code-pill{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #cron-workspace .cr-cmd-act{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #cron-workspace .cr-cmd-act:hover:not(:disabled){background:rgba(37,99,235,.16);color:#60a5fa}
[data-bs-theme="dark"] #cron-workspace .cr-step-num{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="cr-head-row">
            <div>
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">System Settings</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Cron Job</a></li>
                    </ol>
                </div>
                <h2 class="page-title mb-0">Cron Job</h2>
            </div>
            <button type="button" class="cr-btn" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">
                <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                Back
            </button>
        </div>
    </div>
</div>

<div class="page-body" id="cron-workspace">
    <div class="container-xl">
        <div class="cr-card">
            <div class="cr-card-head">
                <div>
                    <h3 class="cr-card-title">Command-Line Cron</h3>
                    <p class="cr-card-sub">Configure a server cron job to run automated payment checks, webhooks, and cleanup tasks.</p>
                    <span class="cr-status-pill<?php echo $cronHasRun ? ' is-ok' : ''; ?>"<?php if (!$cronHasRun) echo ' style="background:rgba(217,119,6,.12);border-color:rgba(245,158,11,.35);color:#b45309;"'; ?>>
                        <span class="cr-status-dot"<?php if (!$cronHasRun) echo ' style="background:#f59e0b;"'; ?>></span>
                        Last run: <?php echo htmlspecialchars($cronLastLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <?php if (!$cronHasRun): ?>
                        <p class="mb-0 mt-2" style="font-size:12px;color:#b45309;">Automated webhook retries, expired checkout cleanup, and scheduled tasks stay inactive until this cron job runs.</p>
                    <?php endif; ?>
                </div>
                <button type="button" class="cr-btn" id="cr-regen-open">
                    <svg viewBox="0 0 24 24"><path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>
                    Regenerate Key
                </button>
            </div>
            <div class="cr-card-body">
                <div class="mb-4">
                    <label class="cr-label" for="cron-command">cPanel / Command-Line Command</label>
                    <div class="cr-cmd-box">
                        <input type="text" class="cr-cmd-input" id="cron-command" readonly value="<?= htmlspecialchars($cronCmd, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="cr-cmd-act" id="cr-copy-cmd" type="button">
                            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            Copy
                        </button>
                    </div>
                    <span class="cr-hint">Paste this command into your hosting panel's Cron Jobs section and set the interval to <strong>Once Per Minute</strong> (<span class="cr-code-pill">* * * * *</span>).</span>
                </div>

                <div>
                    <label class="cr-label" for="cron-crontab">Linux Crontab Entry (Optional)</label>
                    <div class="cr-cmd-box">
                        <input type="text" class="cr-cmd-input" id="cron-crontab" readonly value="<?= htmlspecialchars($crontabLine, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="cr-cmd-act" id="cr-copy-tab" type="button">
                            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            Copy
                        </button>
                    </div>
                </div>

                <div class="cr-guide-grid">
                    <div class="cr-step">
                        <span class="cr-step-num">1</span>
                        <h4>Open Cron Jobs</h4>
                        <p>Go to cPanel → <strong>Cron Jobs</strong> or run <span class="cr-code-pill">crontab -e</span> on your VPS.</p>
                    </div>
                    <div class="cr-step">
                        <span class="cr-step-num">2</span>
                        <h4>Set Every Minute</h4>
                        <p>Choose <span class="cr-code-pill">* * * * *</span> so webhooks and scheduled tasks execute without delay.</p>
                    </div>
                    <div class="cr-step">
                        <span class="cr-step-num">3</span>
                        <h4>Rotate Key Safely</h4>
                        <p>If your cron URL is ever exposed, click <strong>Regenerate Key</strong> and update your server entry.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <dialog id="cr-regen-dialog" aria-labelledby="cr-dlg-title">
        <header><h3 id="cr-dlg-title">Regenerate Cron Key?</h3></header>
        <div class="cr-dlg-body">
            Generating a new key will immediately invalidate your current cron URL. You will need to update your server's cron job with the new command.
        </div>
        <footer>
            <button type="button" class="cr-btn" id="cr-dlg-cancel">Cancel</button>
            <button type="button" class="cr-btn primary" id="cr-dlg-confirm">Regenerate Key</button>
        </footer>
    </dialog>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var CRON_BASE    = <?= json_encode($safeCronUrl, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    function notice(ok, title, desc) {
        if (typeof createToast !== 'function') return;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        createToast({ title: title, description: desc, svg: svg, timeout: 5500, top: 70 });
    }

    function bindCopy(btnId, inputId, label) {
        var btn = document.getElementById(btnId);
        var inp = document.getElementById(inputId);
        if (!btn || !inp) return;
        btn.addEventListener('click', function () {
            inp.select();
            inp.setSelectionRange(0, 99999);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(inp.value).then(function () {
                    notice(true, 'Copied!', label + ' copied to clipboard.');
                }).catch(function () {
                    notice(false, 'Copy Failed', 'Please select and copy the command manually.');
                });
            }
        });
    }

    bindCopy('cr-copy-cmd', 'cron-command', 'Cron command');
    bindCopy('cr-copy-tab', 'cron-crontab', 'Crontab entry');

    var dlg     = document.getElementById('cr-regen-dialog');
    var openBtn = document.getElementById('cr-regen-open');
    var cancel  = document.getElementById('cr-dlg-cancel');
    var confirm = document.getElementById('cr-dlg-confirm');

    if (openBtn && dlg) {
        openBtn.addEventListener('click', function () { dlg.showModal(); });
        cancel.addEventListener('click', function () { if (dlg.open) dlg.close(); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg && !confirm.disabled) dlg.close(); });
        confirm.addEventListener('click', function () {
            var origText = confirm.textContent;
            confirm.disabled = true;
            cancel.disabled = true;
            confirm.textContent = 'Generating...';

            $.ajax({
                type: 'POST',
                url: ENDPOINT_URL,
                data: {
                    action: 'cron-job-command-generate',
                    csrf_token: $('input[name="csrf_token_default"]').val() || ''
                },
                dataType: 'json',
                success: function (res) {
                    confirm.disabled = false;
                    cancel.disabled = false;
                    confirm.textContent = origText;
                    if (dlg.open) dlg.close();

                    if (res && res.csrf_token) {
                        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) {
                            i.value = res.csrf_token;
                        });
                    }
                    if (res && res.status === 'true') {
                        var cmd = 'curl -fsS -X POST -H "Authorization: Bearer ' + res.cron_command + '" ' + CRON_BASE + ' >/dev/null 2>&1';
                        var cmdEl = document.getElementById('cron-command');
                        var tabEl = document.getElementById('cron-crontab');
                        if (cmdEl) cmdEl.value = cmd;
                        if (tabEl) tabEl.value = '* * * * * ' + cmd;
                        notice(true, res.title || 'Cron Key Updated', res.message || 'A new cron command has been generated.');
                    } else {
                        notice(false, (res && res.title) || 'Failed', (res && res.message) || 'Could not generate a new key.');
                    }
                },
                error: function () {
                    confirm.disabled = false;
                    cancel.disabled = false;
                    confirm.textContent = origText;
                    if (dlg.open) dlg.close();
                    notice(false, 'Something Wrong!', 'For further assistance, please contact our support team.');
                }
            });
        });
    }
})(jQuery);
</script>
