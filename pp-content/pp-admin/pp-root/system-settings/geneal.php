<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

    $sgPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $sgRole = $global_user_response['response'][0]['role'];

    // Global settings: admin role only.
    if ($sgRole !== 'admin' || !canAccessPage($sgPerm, 'system_settings', $sgRole) || !hasPermission($sgPerm, 'system_settings', 'manage_general', $sgRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $envVal = function ($key, $fallback = '') {
        $v = get_env($key);
        return ($v === '--' || $v === '' || $v === null) ? $fallback : $v;
    };

    $timezones        = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
    $selectedTimezone = $envVal('geneal-application-settings-default_timezone', 'Asia/Dhaka');
    $webhookLimit     = $envVal('geneal-application-settings-webhook_attempts_limit', '1');
    $homepageRedirect = $envVal('geneal-application-settings-homepageRedirect');
    $defaultPaymentLink = $envVal('geneal-application-settings-defaultPaymentLink', 'enabled');
    $adminPath        = $envVal('geneal-application-settings-adminPath');
    $invoicePath      = $envVal('geneal-application-settings-invoicePath');
    $paymentLinkPath  = $envVal('geneal-application-settings-paymentLinkPath');
    $paymentPath      = $envVal('geneal-application-settings-paymentPath');
    $cronPath         = $envVal('geneal-application-settings-cronPath');
?>

<style>
#sg-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#sg-workspace>.container-xl{max-width:none;padding-inline:0}
.sg-head{padding:0 12px}
.sg-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted, #71717a);margin-bottom:6px}
.sg-crumb a{color:var(--pp-dark-muted, #71717a);text-decoration:none;cursor:pointer}
.sg-crumb a:hover{color:var(--pp-dark-blue, #2563eb)}
.sg-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sg-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink, #09090b);margin:0}

#sg-workspace .sg-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#sg-workspace .sg-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
#sg-workspace .sg-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#sg-workspace .sg-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#sg-workspace .sg-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0;line-height:1.3}
#sg-workspace .sg-card-sub{font-size:13px;color:var(--pp-dark-muted, #71717a);margin:2px 0 0;line-height:1.35}
#sg-workspace .sg-card-body{padding:20px 22px}

#sg-workspace .sg-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
#sg-workspace .sg-label .req{color:var(--pp-dark-red, #dc2626);margin-left:2px}
#sg-workspace .form-control,#sg-workspace .form-select,#sg-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink, #09090b);background-color:var(--pp-dark-surface, #fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#sg-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 10px}
#sg-workspace .choices{margin-bottom:0;width:100%}
#sg-workspace .form-control:focus,#sg-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#sg-workspace .input-group{border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,.04);flex-wrap:nowrap}
#sg-workspace .input-group>.form-control{box-shadow:none;min-width:0}
#sg-workspace .input-group>.input-group-text{background:var(--pp-dark-soft, #fafafa);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #71717a);font-size:13px;font-weight:500;border-radius:8px 0 0 8px;white-space:nowrap}
#sg-workspace .sg-hint{display:block;margin-top:6px;font-size:12.5px;color:var(--pp-dark-muted, #71717a);line-height:1.45}

#sg-workspace .sg-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding-top:4px}
#sg-workspace .sg-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
#sg-workspace .sg-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
#sg-workspace .sg-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 3px rgba(37,99,235,.28)}
#sg-workspace .sg-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#sg-workspace .sg-btn:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .sg-title,[data-bs-theme="dark"] #sg-workspace .sg-card-title{color:#f4f4f5}
[data-bs-theme="dark"] #sg-workspace .sg-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #sg-workspace .sg-card-head{border-color:#27272a}
[data-bs-theme="dark"] #sg-workspace .sg-label{color:#e4e4e7}
[data-bs-theme="dark"] #sg-workspace .sg-btn:not(.primary){background:#18181b;border-color:#3f3f46;color:#f4f4f5}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl sg-head" style="max-width:none;">
        <div class="sg-crumb">
            <a href="javascript:void(0)" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">System Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>General Settings</span>
        </div>
        <h2 class="sg-title">General Settings</h2>
    </div>
</div>

<div class="page-body" id="sg-workspace">
    <div class="container-xl">

        <div class="sg-card">
            <div class="sg-card-head">
                <span class="sg-head-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                </span>
                <div>
                    <h3 class="sg-card-title">Application Settings</h3>
                    <p class="sg-card-sub">Configure system-wide timezone, webhook retry policy, and base domain redirection.</p>
                </div>
            </div>
            <div class="sg-card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label for="default_timezone" class="sg-label">Default Timezone<span class="req">*</span></label>
                        <select class="js-select" id="default_timezone" data-search="true" data-remove="true" data-placeholder="Select timezone" required>
                            <?php foreach ($timezones as $tz): ?>
                                <option value="<?= htmlspecialchars($tz, ENT_QUOTES, 'UTF-8') ?>" <?= ($tz === $selectedTimezone) ? 'selected' : '' ?>><?= htmlspecialchars($tz, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-lg-6">
                        <label for="webhook_attempts_limit" class="sg-label">Webhook Attempt Limit</label>
                        <select class="js-select" id="webhook_attempts_limit" data-search="true" data-remove="true" data-placeholder="Select attempt limit" required>
                            <?php for ($i = 0; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>" <?= ($i == $webhookLimit) ? 'selected' : '' ?>><?= $i ?> <?= $i === 1 ? 'Attempt' : 'Attempts' ?></option>
                            <?php endfor; ?>
                        </select>
                        <small class="sg-hint">How many times failed webhooks are retried. Set 0 to disable retries.</small>
                    </div>

                    <div class="col-12">
                        <label for="homepageRedirect" class="sg-label">Homepage Redirect</label>
                        <div class="input-group">
                            <span class="input-group-text">https://</span>
                            <input type="text" class="form-control" id="homepageRedirect" placeholder="example.com or example.com/custom-page" value="<?= htmlspecialchars($homepageRedirect, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Visitors to the base domain will be redirected here. Leave empty to show 404 (or Default Payment Link if enabled below).</small>
                    </div>

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-3" style="border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f8fafc);">
                            <div>
                                <label for="defaultPaymentLink" class="sg-label mb-1" style="cursor:pointer;">Default Payment Link</label>
                                <div class="sg-hint mb-0">Allow visitors to open the default payment form on the base domain or <code>/<?= htmlspecialchars($path_payment_link ?: 'payment', ENT_QUOTES, 'UTF-8') ?>/default/...</code>. When off, those URLs return 404.</div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="defaultPaymentLink" style="width:42px;height:22px;cursor:pointer;" <?= $defaultPaymentLink === 'enabled' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sg-card">
            <div class="sg-card-head">
                <span class="sg-head-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </span>
                <div>
                    <h3 class="sg-card-title">Custom Route Paths</h3>
                    <p class="sg-card-sub">Customize URL prefixes for admin, invoices, payment links, checkout, and cron jobs. Lowercase letters, numbers, and dashes only.</p>
                </div>
            </div>
            <div class="sg-card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <label for="adminPath" class="sg-label">Admin Path</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8'); ?></span>
                            <input type="text" class="form-control" id="adminPath" placeholder="admin" value="<?= htmlspecialchars($adminPath, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Example: admin, console, portal</small>
                    </div>

                    <div class="col-lg-6">
                        <label for="invoicePath" class="sg-label">Invoice Path</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8'); ?></span>
                            <input type="text" class="form-control" id="invoicePath" placeholder="invoice" value="<?= htmlspecialchars($invoicePath, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Example: invoice, myinvoice</small>
                    </div>

                    <div class="col-lg-6">
                        <label for="paymentLinkPath" class="sg-label">Payment Link Path</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8'); ?></span>
                            <input type="text" class="form-control" id="paymentLinkPath" placeholder="payment" value="<?= htmlspecialchars($paymentLinkPath, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Example: payment, pay, payment-link</small>
                    </div>

                    <div class="col-lg-6">
                        <label for="paymentPath" class="sg-label">Checkout Path</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8'); ?></span>
                            <input type="text" class="form-control" id="paymentPath" placeholder="checkout" value="<?= htmlspecialchars($paymentPath, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Example: checkout, payment</small>
                    </div>

                    <div class="col-lg-6">
                        <label for="cronPath" class="sg-label">Cron Path</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8'); ?></span>
                            <input type="text" class="form-control" id="cronPath" placeholder="cron" value="<?= htmlspecialchars($cronPath, ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <small class="sg-hint">Example: cron, jobs</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="sg-actions">
            <button type="button" class="sg-btn" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">Back</button>
            <button type="button" class="sg-btn primary btn-geneal-application-settings">Save Changes</button>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.sysGenPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('click.sysGenPage', '#sg-workspace .btn-geneal-application-settings', function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;

        var csrf = $('input[name="csrf_token_default"]').val() || '';
        var homepageRedirect = $('#homepageRedirect').val() || '';
        var defaultPaymentLink = $('#defaultPaymentLink').is(':checked') ? 'enabled' : 'disabled';
        var adminPath = $('#adminPath').val() || '';
        var invoicePath = $('#invoicePath').val() || '';
        var paymentLinkPath = $('#paymentLinkPath').val() || '';
        var paymentPath = $('#paymentPath').val() || '';
        var cronPath = $('#cronPath').val() || '';
        var default_timezone = $('#default_timezone').val() || '';
        var webhook_attempts_limit = $('#webhook_attempts_limit').val() || '1';

        var pathRegex = /^[a-z0-9-]+$/;
        var pathsToValidate = [
            { name: 'Admin Path', value: adminPath },
            { name: 'Invoice Path', value: invoicePath },
            { name: 'Payment Link Path', value: paymentLinkPath },
            { name: 'Checkout Path', value: paymentPath },
            { name: 'Cron Path', value: cronPath }
        ];

        for (var i = 0; i < pathsToValidate.length; i++) {
            var item = pathsToValidate[i];
            if (item.value && !pathRegex.test(item.value)) {
                toast('error', 'Invalid Input', item.name + ' must contain only lowercase letters, numbers, and dashes.');
                return;
            }
        }

        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            dataType: 'json',
            data: {
                action: 'geneal-application-settings',
                csrf_token: csrf,
                default_timezone: default_timezone,
                webhook_attempts_limit: webhook_attempts_limit,
                homepageRedirect: homepageRedirect,
                defaultPaymentLink: defaultPaymentLink,
                adminPath: adminPath,
                invoicePath: invoicePath,
                paymentLinkPath: paymentLinkPath,
                paymentPath: paymentPath,
                cronPath: cronPath
            },
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                var confirmInput = document.querySelector('#my-action-confirmation-btn');
                if (confirmInput) confirmInput.value = '';
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (input) { input.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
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
