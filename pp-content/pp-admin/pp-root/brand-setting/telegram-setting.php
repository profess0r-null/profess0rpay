<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $tgPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $tgRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($tgPerm, 'brand_settings', $tgRole) || !hasPermission($tgPerm, 'brand_settings', 'view', $tgRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowEdit = hasPermission($tgPerm, 'brand_settings', 'edit', $tgRole);
    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');

    $tgStatus    = (string)get_env('telegram_alert_status', $activeBrandId, 'disabled');
    $tgToken     = (string)get_env('telegram_bot_token', $activeBrandId, '');
    $tgChatId    = (string)get_env('telegram_chat_id', $activeBrandId, '');
    $tgCompleted = get_env('telegram_alert_completed', $activeBrandId, '1') !== '0';
    $tgPending   = get_env('telegram_alert_pending', $activeBrandId, '1') !== '0';
    $tgTwoWay    = get_env('telegram_two_way_enabled', $activeBrandId, '0') === '1';
    $tgConfirm   = get_env('telegram_confirm_actions', $activeBrandId, '1') !== '0';
    $tgWebhookActive = get_env('telegram_webhook_active', $activeBrandId, '0') === '1';
    if ($tgToken === '--') $tgToken = '';
    if ($tgChatId === '--') $tgChatId = '';
    // View-only staff never receive the real bot token or chat ID.
    if (!$allowEdit) { $tgToken = ''; $tgChatId = ''; }
?>

<style>
#tg-workspace{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#tg-workspace>.container-xl{max-width:none;padding-inline:0;width:100%}
.tg-head{padding:0 12px}
.tg-crumb{display:flex;align-items:center;gap:6px;font-size:13px;color:#71717a;margin-bottom:4px}
.tg-crumb a{color:#71717a;text-decoration:none}
.tg-crumb a:hover{color:#2563eb}
.tg-crumb svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2}
.tg-title{font-size:24px;font-weight:700;color:#09090b;margin:0;letter-spacing:-.02em}

#tg-workspace .tg-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);overflow:hidden;margin-bottom:16px}
#tg-workspace .tg-card-head{padding:16px 22px;border-bottom:1px solid #f4f4f5;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#tg-workspace .tg-card-head-l{display:flex;align-items:center;gap:12px}
#tg-workspace .tg-ico{width:38px;height:38px;border-radius:10px;background:#e0f2fe;border:1px solid #bae6fd;color:#0284c7;display:inline-flex;align-items:center;justify-content:center;flex:none}
#tg-workspace .tg-ico svg{width:19px;height:19px}
#tg-workspace .tg-card-title{font-size:15.5px;font-weight:600;color:#09090b;margin:0}
#tg-workspace .tg-card-sub{font-size:13px;color:#71717a;margin:2px 0 0}
#tg-workspace .tg-card-body{padding:20px 22px 22px}

#tg-workspace .tg-label{display:block;font-size:13.5px;font-weight:600;color:#18181b;margin-bottom:6px}
#tg-workspace .tg-label .req{color:#ef4444;margin-left:2px}
#tg-workspace .tg-hint{display:block;font-size:12.5px;color:#71717a;margin-top:5px;line-height:1.45}
#tg-workspace .tg-pw-wrap{position:relative}
#tg-workspace .tg-pw-wrap input{padding-right:42px}
#tg-workspace .tg-pw-toggle{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:30px;height:30px;border:0;border-radius:7px;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
#tg-workspace .tg-pw-toggle:hover{background:#f4f4f5;color:#09090b}

#tg-workspace .tg-events{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:4px}
#tg-workspace .tg-check-card{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border-radius:10px;border:1px solid #e4e4e7;background:#fafafa;cursor:pointer;margin:0;transition:border-color .15s,background .15s}
#tg-workspace .tg-check-card:hover{border-color:#cbd5e1}
#tg-workspace .tg-check-card input{margin-top:3px;width:16px;height:16px;accent-color:#2563eb;flex:none}
#tg-workspace .tg-check-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:13.5px;font-weight:600;color:#0f172a}
#tg-workspace .tg-check-desc{display:block;font-size:12px;color:#71717a;margin-top:2px;line-height:1.4}
#tg-workspace .tg-check-card-full{grid-column:1 / -1}
#tg-workspace .tg-wh-pill{display:inline-flex;align-items:center;gap:5px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#dcfce7;color:#15803d;border:1px solid #bbf7d0}
#tg-workspace .tg-wh-pill.off{background:#f4f4f5;color:#71717a;border-color:#e4e4e7}
#tg-workspace .tg-wh-dot{width:6px;height:6px;border-radius:50%;background:currentColor}

#tg-workspace .tg-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:6px}
#tg-workspace .tg-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 16px;border-radius:9px;font-size:13.5px;font-weight:600;cursor:pointer;transition:all .15s}
#tg-workspace .tg-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#tg-workspace .tg-btn-ghost{border:1px solid #d4d4d8;background:#fff;color:#18181b}
#tg-workspace .tg-btn-ghost:hover:not(:disabled){background:#f4f4f5;border-color:#a1a1aa}
#tg-workspace .tg-btn-primary{border:1px solid #2563eb;background:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.22)}
#tg-workspace .tg-btn-primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8}
#tg-workspace .tg-btn:disabled{opacity:.6;cursor:not-allowed}

#tg-workspace .tg-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
#tg-workspace .tg-step{padding:14px 16px;border-radius:10px;border:1px solid #e4e4e7;background:#fafafa}
#tg-workspace .tg-step-n{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11.5px;font-weight:700;margin-bottom:8px}
#tg-workspace .tg-step h4{margin:0 0 4px;font-size:13.5px;font-weight:600;color:#0f172a}
#tg-workspace .tg-step p{margin:0;font-size:12.5px;color:#64748b;line-height:1.5}

@media (max-width: 767.98px){
    .tg-head{padding:0 4px}
    #tg-workspace .tg-card-head,#tg-workspace .tg-card-body{padding:14px}
    #tg-workspace .tg-events,#tg-workspace .tg-steps{grid-template-columns:1fr}
    #tg-workspace .tg-actions .tg-btn{flex:1 1 auto}
}

[data-bs-theme="dark"] .tg-title,[data-bs-theme="dark"] #tg-workspace .tg-card-title,[data-bs-theme="dark"] #tg-workspace .tg-check-title,[data-bs-theme="dark"] #tg-workspace .tg-step h4{color:#f4f4f5}
[data-bs-theme="dark"] #tg-workspace .tg-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #tg-workspace .tg-card-head{border-color:#27272a}
[data-bs-theme="dark"] #tg-workspace .tg-ico{background:rgba(14,165,233,.15);border-color:rgba(56,189,248,.3);color:#38bdf8}
[data-bs-theme="dark"] #tg-workspace .tg-label{color:#e4e4e7}
[data-bs-theme="dark"] #tg-workspace .tg-card-sub,[data-bs-theme="dark"] #tg-workspace .tg-hint,[data-bs-theme="dark"] #tg-workspace .tg-check-desc,[data-bs-theme="dark"] #tg-workspace .tg-step p{color:#a1a1aa}
[data-bs-theme="dark"] #tg-workspace .tg-check-card,[data-bs-theme="dark"] #tg-workspace .tg-step{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #tg-workspace .tg-step-n{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.32);color:#60a5fa}
[data-bs-theme="dark"] #tg-workspace .tg-btn-ghost{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #tg-workspace .tg-btn-ghost:hover:not(:disabled){background:#27272a;color:#fff}
[data-bs-theme="dark"] #tg-workspace .tg-pw-toggle:hover{background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #tg-workspace .tg-wh-pill{background:rgba(22,163,74,.16);color:#4ade80;border-color:rgba(74,222,128,.3)}
[data-bs-theme="dark"] #tg-workspace .tg-wh-pill.off{background:#27272a;color:#a1a1aa;border-color:#3f3f46}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl tg-head" style="max-width:none;">
        <div class="tg-crumb">
            <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>Telegram Alerts</span>
        </div>
        <h2 class="tg-title">Telegram Payment Alerts</h2>
    </div>
</div>

<div class="page-body" id="tg-workspace">
    <div class="container-xl">
        <form class="form-tg-setting">
            <div class="tg-card">
                <div class="tg-card-head">
                    <div class="tg-card-head-l">
                        <span class="tg-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.94 4.66a1.5 1.5 0 0 0-1.63-.24L2.95 11.4a1.45 1.45 0 0 0 .1 2.71l4.15 1.38 1.6 5.05a1.2 1.2 0 0 0 2.02.45l2.3-2.34 4.24 3.12a1.5 1.5 0 0 0 2.35-.91l2.74-14.6a1.5 1.5 0 0 0-.51-1.6ZM9.9 15.65l-.76 3.17-.95-3.01 8.95-6.27-7.24 6.11Z"/></svg>
                        </span>
                        <div>
                            <h3 class="tg-card-title">Instant Payment Notifications</h3>
                            <p class="tg-card-sub">Receive real-time Telegram messages whenever a payment is completed or held for review.</p>
                        </div>
                    </div>
                </div>

                <div class="tg-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="tg-label" for="tg_status">Alert Status<span class="req">*</span></label>
                            <select class="form-select" id="tg_status" name="telegram_alert_status">
                                <option value="disabled" <?= $tgStatus !== 'enabled' ? 'selected' : '' ?>>Disabled</option>
                                <option value="enabled" <?= $tgStatus === 'enabled' ? 'selected' : '' ?>>Enabled</option>
                            </select>
                            <small class="tg-hint">Enable to forward payment events for this brand to Telegram.</small>
                        </div>

                        <div class="col-md-4">
                            <label class="tg-label" for="tg_bot_token">Bot Token<span class="req">*</span></label>
                            <div class="tg-pw-wrap">
                                <input type="password" class="form-control" id="tg_bot_token" name="telegram_bot_token" placeholder="<?= $allowEdit ? '123456789:AAH...' : '•••••• (hidden)' ?>" value="<?= htmlspecialchars($tgToken, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                                <button type="button" class="tg-pw-toggle" id="tg-toggle-token" aria-label="Toggle token visibility">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <small class="tg-hint">Create a bot via <strong>@BotFather</strong> and paste its HTTP API token.</small>
                        </div>

                        <div class="col-md-4">
                            <label class="tg-label" for="tg_chat_id">Authorized Chat ID(s)<span class="req">*</span></label>
                            <input type="text" class="form-control" id="tg_chat_id" name="telegram_chat_id" placeholder="<?= $allowEdit ? 'e.g. 5907731303, -100...' : '•••••• (hidden)' ?>" value="<?= htmlspecialchars($tgChatId, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                            <small class="tg-hint">Numeric ID, group ID (<code>-100...</code>), or <code>@channel</code>. Separate multiple admins with commas.</small>
                        </div>

                        <div class="col-12">
                            <label class="tg-label">Trigger Events</label>
                            <div class="tg-events">
                                <label class="tg-check-card">
                                    <input type="checkbox" id="tg_alert_completed" name="telegram_alert_completed" value="1" <?= $tgCompleted ? 'checked' : '' ?>>
                                    <span>
                                        <span class="tg-check-title">Completed Payments</span>
                                        <span class="tg-check-desc">Send an instant alert whenever a payment is verified or approved.</span>
                                    </span>
                                </label>
                                <label class="tg-check-card">
                                    <input type="checkbox" id="tg_alert_pending" name="telegram_alert_pending" value="1" <?= $tgPending ? 'checked' : '' ?>>
                                    <span>
                                        <span class="tg-check-title">Pending Review Payments</span>
                                        <span class="tg-check-desc">Notify immediately when a payment is held for manual approval.</span>
                                    </span>
                                </label>
                                <label class="tg-check-card">
                                    <input type="checkbox" id="tg_two_way_enabled" name="telegram_two_way_enabled" value="1" <?= $tgTwoWay ? 'checked' : '' ?>>
                                    <span>
                                        <span class="tg-check-title">
                                            2-Way Interactive Bot
                                            <span class="tg-wh-pill<?= ($tgTwoWay && $tgWebhookActive) ? '' : ' off' ?>" id="tg-wh-pill">
                                                <span class="tg-wh-dot"></span>
                                                <span id="tg-wh-pill-text"><?= ($tgTwoWay && $tgWebhookActive) ? 'Webhook Active' : 'Inactive' ?></span>
                                            </span>
                                        </span>
                                        <span class="tg-check-desc">Approve/Reject payments, view Payment &amp; Customer details, Proof Slips, and use <code>/menu</code>, <code>/pending</code>, <code>/recent</code>, <code>/stats</code>, <code>/find</code> right inside Telegram.</span>
                                    </span>
                                </label>
                                <label class="tg-check-card">
                                    <input type="checkbox" id="tg_confirm_actions" name="telegram_confirm_actions" value="1" <?= $tgConfirm ? 'checked' : '' ?>>
                                    <span>
                                        <span class="tg-check-title">2-Step Confirmation on Approve / Reject</span>
                                        <span class="tg-check-desc">Ask <em>"Yes, Approve / Cancel"</em> before finalizing a payment from Telegram to prevent accidental taps on mobile.</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($allowEdit): ?>
            <div class="tg-actions mb-3">
                <button type="button" class="tg-btn tg-btn-ghost" id="tg-test-btn">
                    <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span>Send Test Alert</span>
                </button>
                <button type="submit" class="tg-btn tg-btn-primary" id="tg-save-btn">Save Settings</button>
            </div>
            <?php endif; ?>
        </form>

        <div class="tg-card">
            <div class="tg-card-head">
                <div>
                    <h3 class="tg-card-title">Quick Setup</h3>
                    <p class="tg-card-sub">Takes under 60 seconds using any Telegram bot.</p>
                </div>
            </div>
            <div class="tg-card-body">
                <div class="tg-steps">
                    <div class="tg-step">
                        <span class="tg-step-n">1</span>
                        <h4>Create a Bot</h4>
                        <p>Message <strong>@BotFather</strong>, run <code>/newbot</code>, and copy the Bot Token.</p>
                    </div>
                    <div class="tg-step">
                        <span class="tg-step-n">2</span>
                        <h4>Start Your Bot</h4>
                        <p>Open your new bot in Telegram and tap <strong>Start</strong> (or add it to your admin group).</p>
                    </div>
                    <div class="tg-step">
                        <span class="tg-step-n">3</span>
                        <h4>Connect &amp; Use Commands</h4>
                        <p>Paste your Chat ID from <strong>@userinfobot</strong>, enable <strong>2-Way Interactive Bot</strong>, save, and type <code>/menu</code>, <code>/pending</code>, <code>/recent</code>, <code>/stats</code>, or <code>/find</code>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    $(document).off('.tgPage');

    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]') || document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }
    function syncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = token; });
    }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Success' : 'Error'), description: desc || 'Something went wrong.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('click.tgPage', '#tg-toggle-token', function () {
        var inp = document.getElementById('tg_bot_token');
        if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
    });

    $(document).on('click.tgPage', '#tg-test-btn', function () {
        var $btn = $(this), $span = $btn.find('span'), orig = $span.text();
        var token = ($('#tg_bot_token').val() || '').trim();
        var chatId = ($('#tg_chat_id').val() || '').trim();
        if (!token || !chatId) {
            notice('error', 'Missing Fields', 'Enter both Bot Token and Chat ID before sending a test alert.');
            return;
        }
        $btn.prop('disabled', true); $span.text('Sending...');
        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json',
            data: { action: 'brand-telegram-test', csrf_token: getCsrf(), telegram_bot_token: token, telegram_chat_id: chatId },
            success: function (res) {
                $btn.prop('disabled', false); $span.text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    notice('success', res.title || 'Test Sent', res.message || 'Check your Telegram for the test alert.');
                } else {
                    notice('error', (res && res.title) || 'Test Failed', (res && res.message) || 'Could not send Telegram alert.');
                }
            },
            error: function () { $btn.prop('disabled', false); $span.text(orig); notice('error', 'Request Failed', 'Could not reach server.'); }
        });
    });

    $(document).on('submit.tgPage', '#tg-workspace .form-tg-setting', function (e) {
        e.preventDefault();
        var $btn = $('#tg-save-btn'), orig = $btn.text();
        $btn.prop('disabled', true).text('Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json',
            data: {
                action: 'brand-telegram-save',
                csrf_token: getCsrf(),
                telegram_alert_status: $('#tg_status').val(),
                telegram_bot_token: ($('#tg_bot_token').val() || '').trim(),
                telegram_chat_id: ($('#tg_chat_id').val() || '').trim(),
                telegram_alert_completed: $('#tg_alert_completed').is(':checked') ? '1' : '0',
                telegram_alert_pending: $('#tg_alert_pending').is(':checked') ? '1' : '0',
                telegram_two_way_enabled: $('#tg_two_way_enabled').is(':checked') ? '1' : '0',
                telegram_confirm_actions: $('#tg_confirm_actions').is(':checked') ? '1' : '0'
            },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    var whActive = !!res.webhook_active;
                    $('#tg-wh-pill').toggleClass('off', !whActive);
                    $('#tg-wh-pill-text').text(whActive ? 'Webhook Active' : 'Inactive');
                    notice('success', res.title || 'Saved', res.message || 'Telegram alert settings saved.');
                } else {
                    notice('error', (res && res.title) || 'Save Failed', (res && res.message) || 'Could not save settings.');
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error', 'Request Failed', 'Could not save settings.'); }
        });
    });
})(jQuery);
</script>
