<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

    $gsPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $gsRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($gsPerm, 'brand_settings', $gsRole) || !hasPermission($gsPerm, 'brand_settings', 'view', $gsRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $b = $global_response_brand['response'][0];
    $val = function ($key, $fallback = '') use ($b) {
        $v = $b[$key] ?? '';
        return ($v === '--' || $v === '') ? $fallback : $v;
    };

    $siteName         = $val('name', $b['identify_name'] ?? '');
    $selectedTimezone = $val('timezone');
    $selectedLanguage = $val('language');
    $selectedCurrency = $val('currency_code');
    $paymentTolerance = $b['payment_tolerance'] ?? '0';
    $autoExchange     = $val('autoExchange');
    $emailReceipt     = $val('email_receipt', 'enabled');
    $dynamicNumeric       = get_env('dynamicNumericRoute', $b['brand_id']);
    $pendingAutoRedirect  = get_env('pending_auto_redirect', $b['brand_id'], 'disabled');
    $pendingRedirectDelay = get_env('pending_redirect_delay', $b['brand_id'], '3');
    if ($pendingRedirectDelay === '--' || $pendingRedirectDelay === '' || !is_numeric($pendingRedirectDelay)) $pendingRedirectDelay = '3';
    $pendingRedirectDelay = (string)max(1, min(60, intval($pendingRedirectDelay)));
    $smsValidity          = get_env('sms_data_validity', $b['brand_id'], '1');
    $checkoutExpiry   = get_env('checkout_expiry_time', $b['brand_id'], '15');
    if ($checkoutExpiry === '--' || $checkoutExpiry === '') $checkoutExpiry = '15';
    $redirectUrl      = $val('redirect_url');
    $faviconUrl       = $val('favicon', $professorpay_favicon);
    $logoUrl          = $val('logo', $professorpay_logo_light);

    $streetAddress    = $val('street_address');
    $cityTown         = $val('city_town');
    $postalCode       = $val('postal_code');
    $country          = $val('country');

    $supportPhone     = $val('support_phone_number');
    $supportEmail     = $val('support_email_address');
    $supportWebsite   = $val('support_website');
    $whatsappNumber   = $val('whatsapp_number');
    $telegram         = $val('telegram');
    $fbMessenger      = $val('facebook_messenger');
    $fbPage           = $val('facebook_page');

    $timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
    $currenciesRes = json_decode(getData($db_prefix . 'currency', 'WHERE brand_id ="' . $b['brand_id'] . '" ORDER BY 1 DESC'), true);
    $currencies = (!empty($currenciesRes['status']) && !empty($currenciesRes['response'])) ? $currenciesRes['response'] : [];
?>

<style>
#gs-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#gs-workspace>.container-xl{max-width:none;padding-inline:0}
.gs-head{padding:0 12px}
.gs-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted, #71717a);margin-bottom:6px}
.gs-crumb a{color:var(--pp-dark-muted, #71717a);text-decoration:none;cursor:pointer}
.gs-crumb a:hover{color:var(--pp-dark-blue, #2563eb)}
.gs-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.gs-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink, #09090b);margin:0}

#gs-workspace .gs-tabs-wrap{display:flex;justify-content:center;margin-bottom:20px}
#gs-workspace .gs-tabs{display:inline-flex;align-items:center;gap:4px;padding:5px;background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);flex-wrap:wrap}
#gs-workspace .gs-tab{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 14px;border:0;border-radius:8px;background:transparent;color:var(--pp-dark-muted, #52525b);font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,color .15s}
#gs-workspace .gs-tab:hover{color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #f4f4f5)}
#gs-workspace .gs-tab.active{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb)}
#gs-workspace .gs-tab svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.85;stroke-linecap:round;stroke-linejoin:round}
@media (max-width: 767.98px){
    .gs-head{padding:0 4px}
    #gs-workspace .gs-tabs-wrap{justify-content:stretch;margin-bottom:14px}
    #gs-workspace .gs-tabs{display:flex;flex-wrap:nowrap;overflow-x:auto;width:100%;scrollbar-width:none;gap:4px;padding:4px}
    #gs-workspace .gs-tabs::-webkit-scrollbar{display:none}
    #gs-workspace .gs-tab{flex:1 0 auto;justify-content:center;height:34px;padding:0 10px;font-size:12.5px;gap:5px;white-space:nowrap}
    #gs-workspace .gs-tab svg{width:14px;height:14px;flex:none}
    #gs-workspace .gs-card-head{flex-wrap:nowrap!important;align-items:flex-start}
}

#gs-workspace .gs-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:visible}
#gs-workspace .gs-card-head{display:flex;align-items:center;gap:12px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
#gs-workspace .gs-head-icon{width:36px;height:36px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#gs-workspace .gs-head-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#gs-workspace .gs-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0;line-height:1.3}
#gs-workspace .gs-card-sub{font-size:13px;color:var(--pp-dark-muted, #71717a);margin:2px 0 0;line-height:1.35}
#gs-workspace .gs-card-body{padding:20px 22px}

#gs-workspace .gs-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
#gs-workspace .gs-label .req{color:var(--pp-dark-red, #dc2626);margin-left:2px}
#gs-workspace .form-control,#gs-workspace .form-select,#gs-workspace .choices__inner{height:40px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink, #09090b);background-color:var(--pp-dark-surface, #fff);box-shadow:0 1px 2px rgba(0,0,0,.04)}
#gs-workspace .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;padding:4px 10px}
#gs-workspace .choices{margin-bottom:0;width:100%}
#gs-workspace .form-control:focus,#gs-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#gs-workspace .input-group{border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,.04);flex-wrap:nowrap}
#gs-workspace .input-group>.form-control{box-shadow:none}
#gs-workspace .input-group>.input-group-text{background:var(--pp-dark-soft, #fafafa);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #52525b);font-size:13px;font-weight:500}
#gs-workspace .input-group>.input-group-text svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;color:var(--pp-dark-muted, #71717a)}
#gs-workspace .input-group>.input-group-text:first-child{border-radius:8px 0 0 8px}
#gs-workspace .input-group>.input-group-text:last-child{border-radius:0 8px 8px 0}
#gs-workspace .gs-hint{display:block;margin-top:6px;font-size:12.5px;color:var(--pp-dark-muted, #71717a);line-height:1.45}
#gs-workspace .gs-hint code{background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:5px;padding:1px 5px;color:var(--pp-dark-ink, #18181b);font-size:12px}
#gs-workspace .gs-presets{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
#gs-workspace .gs-preset-btn{border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-soft, #fafafa);color:var(--pp-dark-muted, #52525b);border-radius:6px;padding:3px 9px;font-size:12px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
#gs-workspace .gs-preset-btn:hover{border-color:#93c5fd;color:#2563eb;background:#eff6ff}
#gs-workspace .gs-preset-btn.active{background:#eff6ff;border-color:#2563eb;color:#2563eb}
[data-bs-theme="dark"] #gs-workspace .gs-preset-btn{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #gs-workspace .gs-preset-btn.active,[data-bs-theme="dark"] #gs-workspace .gs-preset-btn:hover{background:rgba(37,99,235,.18);border-color:#3b82f6;color:#60a5fa}

#gs-workspace .gs-toggle-list{display:flex;flex-direction:column}
#gs-workspace .gs-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
#gs-workspace .gs-toggle-row:last-child{border-bottom:0}
#gs-workspace .gs-toggle-info{min-width:0}
#gs-workspace .gs-toggle-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0 0 2px}
#gs-workspace .gs-toggle-desc{font-size:13px;color:var(--pp-dark-muted, #71717a);margin:0;line-height:1.45}
#gs-workspace .gs-toggle-desc code{background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:5px;padding:1px 5px;color:var(--pp-dark-ink, #18181b);font-size:12px}
#gs-workspace .form-switch .form-check-input{width:42px;height:23px;cursor:pointer;margin:0;border-color:var(--pp-dark-line-strong, #d4d4d8);background-color:#d4d4d8;background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23ffffff'/%3e%3c/svg%3e")}
#gs-workspace .form-switch .form-check-input:checked{background-color:#2563eb;border-color:#2563eb;background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23ffffff'/%3e%3c/svg%3e")}
#gs-workspace .form-switch .form-check-input:focus{box-shadow:0 0 0 3px rgba(37,99,235,.18)}

#gs-workspace .gs-asset-box{display:flex;align-items:center;gap:16px;padding:16px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-soft, #fafafa);height:100%}
#gs-workspace .gs-asset-preview{width:84px;height:84px;border-radius:10px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);display:flex;align-items:center;justify-content:center;padding:8px;flex:none;overflow:hidden}
#gs-workspace .gs-asset-preview.wide{width:150px}
#gs-workspace .gs-asset-preview img{max-width:100%;max-height:100%;object-fit:contain}
#gs-workspace .gs-asset-meta{flex:1;min-width:0}
#gs-workspace .gs-asset-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0 0 3px}
#gs-workspace .gs-asset-hint{font-size:12.5px;color:var(--pp-dark-muted, #71717a);margin:0 0 10px}
#gs-workspace .gs-upload-btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 12px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
#gs-workspace .gs-upload-btn:hover{background:var(--pp-dark-soft, #f4f4f5);border-color:#a1a1aa}
#gs-workspace .gs-upload-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#gs-workspace .gs-file-hidden{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}

#gs-workspace .gs-save-bar{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding-top:4px}
#gs-workspace .gs-btn-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:40px;padding:0 20px;border-radius:9px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 1px 3px rgba(37,99,235,.28);transition:background .15s,border-color .15s}
#gs-workspace .gs-btn-save:hover{background:#1d4ed8;border-color:#1d4ed8}
#gs-workspace .gs-btn-save:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .gs-title,[data-bs-theme="dark"] #gs-workspace .gs-card-title,[data-bs-theme="dark"] #gs-workspace .gs-toggle-title,[data-bs-theme="dark"] #gs-workspace .gs-asset-title{color:#f4f4f5}
[data-bs-theme="dark"] #gs-workspace .gs-tabs,[data-bs-theme="dark"] #gs-workspace .gs-card,[data-bs-theme="dark"] #gs-workspace .gs-asset-preview{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gs-workspace .gs-card-head,[data-bs-theme="dark"] #gs-workspace .gs-toggle-row{border-color:#27272a}
[data-bs-theme="dark"] #gs-workspace .gs-asset-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #gs-workspace .gs-label{color:#e4e4e7}
[data-bs-theme="dark"] #gs-workspace .gs-tab.active{background:rgba(37,99,235,.18);color:#60a5fa}
[data-bs-theme="dark"] #gs-workspace .gs-upload-btn{background:#18181b;border-color:#3f3f46;color:#f4f4f5}
@media (max-width: 576px){
    #gs-workspace .gs-asset-box{flex-direction:column;align-items:flex-start}
    #gs-workspace .gs-toggle-row{align-items:flex-start}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl gs-head" style="max-width:none;">
        <div class="gs-crumb">
            <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>General Settings</span>
        </div>
        <h2 class="gs-title">General Settings</h2>
    </div>
</div>

<div class="page-body" id="gs-workspace">
    <div class="container-xl">
        <form action="" class="form-general-setting" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="action" value="general-setting">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">

            <div class="gs-tabs-wrap">
                <div class="gs-tabs" id="statusTabs" role="tablist" aria-label="General settings sections">
                    <button type="button" class="gs-tab active" data-type="general" role="tab" aria-selected="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                        General
                    </button>
                    <button type="button" class="gs-tab" data-type="business_details" role="tab" aria-selected="false">
                        <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                        Business Details
                    </button>
                    <button type="button" class="gs-tab" data-type="contact_social" role="tab" aria-selected="false">
                        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Contact &amp; Social
                    </button>
                </div>
            </div>

            <div class="tab-general">

                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Basic Information</h3>
                            <p class="gs-card-sub">Core identity, locale, currency, and payment matching rules for this brand.</p>
                        </div>
                    </div>
                    <div class="gs-card-body">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label for="site_name" class="gs-label">Site Name<span class="req">*</span></label>
                                <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter your site name" required>
                            </div>

                            <div class="col-lg-6">
                                <label for="default_timezone" class="gs-label">Default Timezone<span class="req">*</span></label>
                                <select class="js-select" id="default_timezone" name="default_timezone" data-search="true" data-remove="true" data-placeholder="Select timezone" required>
                                    <?php foreach ($timezones as $tz): ?>
                                        <option value="<?= htmlspecialchars($tz, ENT_QUOTES, 'UTF-8') ?>" <?= ($tz === $selectedTimezone) ? 'selected' : '' ?>><?= htmlspecialchars($tz, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-lg-6">
                                <label for="default_language" class="gs-label">Default Language<span class="req">*</span></label>
                                <select class="js-select" id="default_language" name="default_language" data-search="true" data-remove="true" data-placeholder="Select language" required>
                                    <option value="en" <?= ($selectedLanguage === 'en') ? 'selected' : '' ?>>English</option>
                                    <option value="bn" <?= ($selectedLanguage === 'bn') ? 'selected' : '' ?>>Bangla</option>
                                    <option value="hi" <?= ($selectedLanguage === 'hi') ? 'selected' : '' ?>>Hindi</option>
                                    <option value="ur" <?= ($selectedLanguage === 'ur') ? 'selected' : '' ?>>Urdu</option>
                                    <option value="ar" <?= ($selectedLanguage === 'ar') ? 'selected' : '' ?>>Arabic</option>
                                </select>
                            </div>

                            <div class="col-lg-6">
                                <label for="default_currency" class="gs-label">Default Currency<span class="req">*</span></label>
                                <select class="js-select" id="default_currency" name="default_currency" data-search="true" data-remove="true" data-placeholder="Select currency" required onchange="FNcurrency()">
                                    <?php foreach ($currencies as $row): ?>
                                        <option value="<?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?>" <?= ($row['code'] === $selectedCurrency) ? 'selected' : '' ?>><?= htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-lg-6">
                                <label for="payment_tolerance" class="gs-label">Max Payment Tolerance<span class="req">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text payment_tolerance_currency"><?php echo htmlspecialchars($selectedCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <input type="number" class="form-control" id="payment_tolerance" name="payment_tolerance" value="<?php echo htmlspecialchars($paymentTolerance, ENT_QUOTES, 'UTF-8'); ?>" placeholder="0" required>
                                </div>
                                <small class="gs-hint">Allow a small amount difference (e.g. <code>1</code> or <code>2</code>) to still auto-verify. Keep <code>0</code> for exact match.</small>
                            </div>

                            <div class="col-lg-6">
                                <label for="sms_data_validity" class="gs-label">SMS Data Validity<span class="req">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="sms_data_validity" name="sms_data_validity" value="<?php echo htmlspecialchars($smsValidity, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 1" min="0" required>
                                    <span class="input-group-text">Hours</span>
                                </div>
                                <small class="gs-hint">Unused SMS older than this won't auto-match. Set <code>0</code> for unlimited.</small>
                            </div>

                            <div class="col-lg-6">
                                <label for="checkout_expiry_time" class="gs-label">Checkout Expiry Time<span class="req">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="checkout_expiry_time" name="checkout_expiry_time" value="<?php echo htmlspecialchars($checkoutExpiry, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 15" min="0" required>
                                    <span class="input-group-text">Minutes</span>
                                </div>
                                <div class="gs-presets" role="group" aria-label="Checkout expiry presets">
                                    <?php foreach (['10' => '10m', '15' => '15m', '30' => '30m', '60' => '1h', '0' => 'No Expiry'] as $minVal => $minLbl): ?>
                                        <button type="button" class="gs-preset-btn <?= ((string)$checkoutExpiry === (string)$minVal) ? 'active' : '' ?>" data-expiry-val="<?= $minVal ?>"><?= $minLbl ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <small class="gs-hint">How long a checkout session stays open before expiring. Set <code>0</code> for no expiry.</small>
                            </div>

                            <div class="col-lg-6">
                                <label for="redirect_url" class="gs-label">Custom Redirect URL <span style="color:var(--pp-dark-muted, #71717a);font-weight:400;">(Optional)</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></span>
                                    <input type="url" class="form-control" id="redirect_url" name="redirect_url" value="<?php echo htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://yourwebsite.com/thank-you">
                                </div>
                                <small class="gs-hint">Users will be redirected here when they complete or cancel a payment via Payment Links.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Automation &amp; Features</h3>
                            <p class="gs-card-sub">Control customer receipts and quick numeric links. Exchange rates are managed manually in Currency Settings.</p>
                        </div>
                    </div>
                    <div class="gs-toggle-list">
                        <div class="gs-toggle-row">
                            <div class="gs-toggle-info">
                                <p class="gs-toggle-title">Customer Email Receipts</p>
                                <p class="gs-toggle-desc">Automatically send an email receipt to the customer when a payment completes (configure SMTP Settings for reliable inbox delivery).</p>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="emailReceipt" value="enabled" <?= ($emailReceipt === 'enabled') ? 'checked' : '' ?>>
                            </div>
                        </div>

                        <div class="gs-toggle-row">
                            <div class="gs-toggle-info">
                                <p class="gs-toggle-title">Quick Amount Links</p>
                                <p class="gs-toggle-desc">Share short links like <code>yoursite.com/500</code> to open your default payment link with the amount pre-filled to 500.</p>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="dynamicNumericRoute" value="enabled" <?= ($dynamicNumeric === 'enabled') ? 'checked' : '' ?>>
                            </div>
                        </div>

                        <div class="gs-toggle-row" style="flex-direction:column;align-items:stretch;gap:12px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:20px;">
                                <div class="gs-toggle-info">
                                    <p class="gs-toggle-title">Auto-Redirect on Pending Payment</p>
                                    <p class="gs-toggle-desc">Automatically redirect customers back to the merchant site after a short delay on pending payments. Webhooks still fire when you approve later. You can also override this per gateway in <code>Gateways → Edit → Advanced</code>.</p>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" id="pendingAutoRedirect" value="enabled" <?= ($pendingAutoRedirect === 'enabled') ? 'checked' : '' ?>>
                                </div>
                            </div>
                            <div id="pendingRedirectDelayWrap" style="display:<?= ($pendingAutoRedirect === 'enabled') ? 'flex' : 'none' ?>;flex-wrap:wrap;align-items:center;gap:10px 14px;padding-top:10px;border-top:1px dashed var(--pp-dark-line, #e4e4e7);">
                                <label for="pending_redirect_delay" class="gs-label m-0" style="font-size:13px;white-space:nowrap;">Default Redirect Delay</label>
                                <div class="input-group" style="width:155px;">
                                    <input type="number" class="form-control" id="pending_redirect_delay" name="pending_redirect_delay" value="<?= htmlspecialchars($pendingRedirectDelay, ENT_QUOTES, 'UTF-8') ?>" min="1" max="60" placeholder="3" style="height:34px;font-size:13px;">
                                    <span class="input-group-text" style="height:34px;font-size:12.5px;">Seconds</span>
                                </div>
                                <div class="gs-presets m-0" role="group" aria-label="Pending redirect delay presets">
                                    <?php foreach (['2' => '2s', '3' => '3s', '5' => '5s', '10' => '10s'] as $secVal => $secLbl): ?>
                                        <button type="button" class="gs-preset-btn <?= ($pendingRedirectDelay === (string)$secVal) ? 'active' : '' ?>" data-delay-val="<?= $secVal ?>"><?= $secLbl ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Logo &amp; Favicon</h3>
                            <p class="gs-card-sub">Displayed across your admin panel, checkout pages, and customer invoices.</p>
                        </div>
                    </div>
                    <div class="gs-card-body">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <div class="gs-asset-box">
                                    <div class="gs-asset-preview">
                                        <img src="<?php echo htmlspecialchars($faviconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Favicon" id="preview1">
                                    </div>
                                    <div class="gs-asset-meta">
                                        <p class="gs-asset-title">Favicon</p>
                                        <p class="gs-asset-hint">JPG or PNG · Square icon · Max 2 MB</p>
                                        <div class="gs-asset-actions">
                                            <label for="favicon" class="gs-upload-btn">
                                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                                Upload Favicon
                                            </label>
                                            <button type="button" class="gs-edit-img-btn" data-crop-target="favicon" title="Crop &amp; adjust position">
                                                <svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
                                                Edit
                                            </button>
                                        </div>
                                        <input type="file" class="gs-file-hidden img-input" id="favicon" name="favicon" data-preview="preview1" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="gs-asset-box">
                                    <div class="gs-asset-preview wide">
                                        <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Primary Logo" id="preview2">
                                    </div>
                                    <div class="gs-asset-meta">
                                        <p class="gs-asset-title">Primary Logo</p>
                                        <p class="gs-asset-hint">JPG or PNG · Recommended 270×97px · Max 2 MB</p>
                                        <div class="gs-asset-actions">
                                            <label for="primary_logo" class="gs-upload-btn">
                                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                                Upload Logo
                                            </label>
                                            <button type="button" class="gs-edit-img-btn" data-crop-target="primary_logo" title="Crop &amp; adjust position">
                                                <svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
                                                Edit
                                            </button>
                                        </div>
                                        <input type="file" class="gs-file-hidden img-input" id="primary_logo" name="primary_logo" data-preview="preview2" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-business_details" style="display:none;">
                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Business Address</h3>
                            <p class="gs-card-sub">Shown on customer invoices, receipts, and checkout footers.</p>
                        </div>
                    </div>
                    <div class="gs-card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="street_address" class="gs-label">Street Address</label>
                                <input type="text" class="form-control" id="street_address" name="street_address" value="<?php echo htmlspecialchars($streetAddress, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter your street address">
                            </div>
                            <div class="col-md-4">
                                <label for="city_town" class="gs-label">City / Town</label>
                                <input type="text" class="form-control" id="city_town" name="city_town" value="<?php echo htmlspecialchars($cityTown, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Dhaka">
                            </div>
                            <div class="col-md-4">
                                <label for="postal_code" class="gs-label">Postal Code</label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($postalCode, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 1212">
                            </div>
                            <div class="col-md-4">
                                <label for="country" class="gs-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($country, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Bangladesh">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-contact_social" style="display:none;">
                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Support Contact Information</h3>
                            <p class="gs-card-sub">Direct support details visible to your customers during checkout and on invoices.</p>
                        </div>
                    </div>
                    <div class="gs-card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="support_phone_number" class="gs-label">Support Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.8 19.8 0 0 1 3.09 5.18 2 2 0 0 1 5.11 3h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L9.09 10.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
                                    <input type="text" class="form-control" id="support_phone_number" name="support_phone_number" value="<?php echo htmlspecialchars($supportPhone, ENT_QUOTES, 'UTF-8'); ?>" placeholder="8801XXXXXXXXX">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="support_email_address" class="gs-label">Support Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg></span>
                                    <input type="text" class="form-control" id="support_email_address" name="support_email_address" value="<?php echo htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8'); ?>" placeholder="support@yourdomain.com">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="support_website" class="gs-label">Support Website</label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18M12.5 3a17 17 0 0 1 0 18"/></svg></span>
                                    <input type="text" class="form-control" id="support_website" name="support_website" value="<?php echo htmlspecialchars($supportWebsite, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://yoursite.com">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gs-card">
                    <div class="gs-card-head">
                        <span class="gs-head-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                        </span>
                        <div>
                            <h3 class="gs-card-title">Social Media Profiles</h3>
                            <p class="gs-card-sub">Connect messaging channels so customers can reach you easily.</p>
                        </div>
                    </div>
                    <div class="gs-card-body">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label for="whatsapp_number" class="gs-label">WhatsApp Number</label>
                                <div class="input-group">
                                    <span class="input-group-text">WhatsApp</span>
                                    <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number" value="<?php echo htmlspecialchars($whatsappNumber, ENT_QUOTES, 'UTF-8'); ?>" placeholder="8801XXXXXXXXX">
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <label for="telegram" class="gs-label">Telegram</label>
                                <div class="input-group">
                                    <span class="input-group-text">https://t.me/</span>
                                    <input type="text" class="form-control" id="telegram" name="telegram" value="<?php echo htmlspecialchars($telegram, ENT_QUOTES, 'UTF-8'); ?>" placeholder="username">
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <label for="facebook_messenger" class="gs-label">Facebook Messenger</label>
                                <div class="input-group">
                                    <span class="input-group-text">https://m.me/</span>
                                    <input type="text" class="form-control" id="facebook_messenger" name="facebook_messenger" value="<?php echo htmlspecialchars($fbMessenger, ENT_QUOTES, 'UTF-8'); ?>" placeholder="username">
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <label for="facebook_page" class="gs-label">Facebook Page</label>
                                <div class="input-group">
                                    <span class="input-group-text">https://facebook.com/</span>
                                    <input type="text" class="form-control" id="facebook_page" name="facebook_page" value="<?php echo htmlspecialchars($fbPage, ENT_QUOTES, 'UTF-8'); ?>" placeholder="username">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="gs-save-bar">
                <button class="gs-btn-save btn-save-changes" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<style>
.gs-asset-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.gs-edit-img-btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 12px;border-radius:8px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-ink,#18181b);font-size:12.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
.gs-edit-img-btn:hover{background:var(--pp-dark-blue-bg,#eff6ff);border-color:var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb)}
.gs-edit-img-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.gs-crop-dlg{border:1px solid #27272a;border-radius:16px;padding:0;width:min(940px,calc(100vw - 24px));max-height:calc(100dvh - 24px);background:#141418;color:#f4f4f5;box-shadow:0 30px 90px rgba(0,0,0,.65);overflow:hidden}
.gs-crop-dlg::backdrop{background:rgba(5,5,9,.72);backdrop-filter:blur(4px)}
.gs-crop-studio{display:grid;grid-template-columns:minmax(0,1fr) 268px;min-height:510px;max-height:calc(100dvh - 26px)}
.gs-crop-left{position:relative;background:repeating-conic-gradient(#232329 0% 25%, #1a1a1f 0% 50%) 50% / 18px 18px;display:flex;align-items:center;justify-content:center;overflow:hidden;min-height:360px;padding:14px}
.gs-crop-left img{display:block;max-width:100%;max-height:480px}
.gs-crop-left.is-circle .cropper-view-box,
.gs-crop-left.is-circle .cropper-face{border-radius:50%}
.gs-crop-left .cropper-view-box{outline:1.5px solid #3b82f6;outline-color:rgba(59,130,246,.95)}
.gs-crop-left .cropper-point{background-color:#3b82f6;width:8px;height:8px;border-radius:2px}
.gs-crop-left .cropper-line{background-color:#3b82f6}
.gs-crop-left .cropper-bg{background-image:none!important}

.gs-crop-right{background:#18181b;border-left:1px solid #27272a;padding:16px;display:flex;flex-direction:column;gap:12px;overflow-y:auto}
.gs-crop-rhead{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:8px;border-bottom:1px solid #27272a}
.gs-crop-rtitle{margin:0;font-size:14px;font-weight:700;color:#f4f4f5}
.gs-crop-x{width:28px;height:28px;border-radius:7px;border:0;background:transparent;color:#a1a1aa;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.gs-crop-x:hover{background:#27272a;color:#fff}

.gs-crop-metrics{display:flex;flex-direction:column;gap:7px}
.gs-metric-row{display:flex;align-items:center;border:1px solid #2e2e36;border-radius:8px;background:#111114;overflow:hidden;height:34px}
.gs-metric-row:focus-within{border-color:#3b82f6;box-shadow:0 0 0 2px rgba(59,130,246,.22)}
.gs-metric-lbl{width:64px;padding:0 10px;font-size:12px;font-weight:600;color:#a1a1aa;border-right:1px solid #27272a;height:100%;display:flex;align-items:center;flex-shrink:0}
.gs-metric-inp{flex:1;min-width:0;border:0!important;background:transparent!important;color:#f4f4f5!important;font-size:12.5px;font-weight:600;padding:0 8px;height:100%;outline:none;box-shadow:none!important;font-variant-numeric:tabular-nums}
.gs-metric-unit{padding:0 9px;font-size:11.5px;color:#71717a;flex-shrink:0}

.gs-tool-grid{display:grid;gap:6px}
.gs-tool-row-5{display:grid;grid-template-columns:repeat(5,1fr);gap:5px}
.gs-tool-row-4{display:grid;grid-template-columns:repeat(4,1fr);gap:5px}
.gs-tool-row-3{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}
.gs-tbtn{height:32px;border-radius:7px;border:1px solid #2e2e36;background:#202026;color:#d4d4d8;font-size:11.5px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;gap:4px;cursor:pointer;transition:background .13s,border-color .13s,color .13s;padding:0 4px}
.gs-tbtn:hover,.gs-tbtn.active{background:#2563eb26;border-color:#3b82f6;color:#93c5fd}
.gs-tbtn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.gs-crop-reset-row{display:flex;align-items:center;justify-content:space-between;padding-top:2px}
.gs-crop-circle-lbl{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#a1a1aa;cursor:pointer;margin:0}
.gs-crop-circle-lbl input{accent-color:#2563eb;cursor:pointer}
.gs-crop-reset-link{border:0;background:transparent;color:#f87171;font-size:12.5px;font-weight:600;cursor:pointer;padding:2px 4px}
.gs-crop-reset-link:hover{text-decoration:underline}

.gs-crop-actions{margin-top:auto;padding-top:12px;border-top:1px solid #27272a;display:flex;align-items:center;justify-content:flex-end;gap:8px}
.gs-crop-cancel{height:36px;padding:0 14px;border-radius:8px;border:1px solid #3f3f46;background:#27272a;color:#e4e4e7;font-size:13px;font-weight:600;cursor:pointer}
.gs-crop-cancel:hover{background:#3f3f46}
.gs-crop-apply{height:36px;padding:0 16px;border-radius:8px;border:1px solid #16a34a;background:#16a34a;color:#ffffff;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.gs-crop-apply:hover{background:#15803d;border-color:#15803d}
.gs-crop-apply:disabled{opacity:.65;cursor:not-allowed}

[data-bs-theme="dark"] .gs-edit-img-btn{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .gs-edit-img-btn:hover{background:rgba(37,99,235,.18);border-color:rgba(96,165,250,.4);color:#60a5fa}

@media (max-width: 760px){
    .gs-crop-studio{grid-template-columns:1fr;overflow-y:auto}
    .gs-crop-left{min-height:260px}
    .gs-crop-right{border-left:0;border-top:1px solid #27272a}
}
</style>

<dialog id="gs-crop-dialog" class="gs-crop-dlg" aria-labelledby="gs-crop-title">
    <div class="gs-crop-studio">
        <div class="gs-crop-left" id="gs-crop-stage">
            <img id="gs-crop-img" src="" alt="Crop Preview">
        </div>
        <div class="gs-crop-right">
            <div class="gs-crop-rhead">
                <h3 class="gs-crop-rtitle" id="gs-crop-title">Edit Image</h3>
                <button type="button" class="gs-crop-x" id="gs-crop-close" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="gs-crop-metrics">
                <div class="gs-metric-row"><span class="gs-metric-lbl">X</span><input type="number" class="gs-metric-inp" id="gs-m-x" value="0"><span class="gs-metric-unit">px</span></div>
                <div class="gs-metric-row"><span class="gs-metric-lbl">Y</span><input type="number" class="gs-metric-inp" id="gs-m-y" value="0"><span class="gs-metric-unit">px</span></div>
                <div class="gs-metric-row"><span class="gs-metric-lbl">Width</span><input type="number" class="gs-metric-inp" id="gs-m-w" value="256"><span class="gs-metric-unit">px</span></div>
                <div class="gs-metric-row"><span class="gs-metric-lbl">Height</span><input type="number" class="gs-metric-inp" id="gs-m-h" value="256"><span class="gs-metric-unit">px</span></div>
                <div class="gs-metric-row"><span class="gs-metric-lbl">Rotation</span><input type="number" class="gs-metric-inp" id="gs-m-r" value="0"><span class="gs-metric-unit">deg</span></div>
            </div>

            <div class="gs-tool-grid">
                <div class="gs-tool-row-5">
                    <button type="button" class="gs-tbtn" id="gs-t-move" title="Move mode"><svg viewBox="0 0 24 24"><path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/></svg></button>
                    <button type="button" class="gs-tbtn active" id="gs-t-crop" title="Crop mode"><svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-zin" title="Zoom In"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-zout" title="Zoom Out"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-fit" title="Fit Canvas"><svg viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></button>
                </div>
                <div class="gs-tool-row-4">
                    <button type="button" class="gs-tbtn" id="gs-t-left" title="Move Left"><svg viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-right" title="Move Right"><svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-up" title="Move Up"><svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-down" title="Move Down"><svg viewBox="0 0 24 24"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></button>
                </div>
                <div class="gs-tool-row-4">
                    <button type="button" class="gs-tbtn" id="gs-t-rotl" title="Rotate -45°"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-rotr" title="Rotate +45°"><svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg></button>
                    <button type="button" class="gs-tbtn" id="gs-t-fliph" title="Flip Horizontal">Flip H</button>
                    <button type="button" class="gs-tbtn" id="gs-t-flipv" title="Flip Vertical">Flip V</button>
                </div>
                <div class="gs-tool-row-3">
                    <button type="button" class="gs-tbtn active" data-ratio="preset">Preset</button>
                    <button type="button" class="gs-tbtn" data-ratio="1">1:1</button>
                    <button type="button" class="gs-tbtn" data-ratio="free">Free</button>
                </div>
            </div>

            <div class="gs-crop-reset-row">
                <label class="gs-crop-circle-lbl"><input type="checkbox" id="gs-crop-circle"> Circle mask</label>
                <button type="button" class="gs-crop-reset-link" id="gs-crop-reset">Reset</button>
            </div>

            <div class="gs-crop-actions">
                <button type="button" class="gs-crop-cancel" id="gs-crop-cancel">Cancel</button>
                <button type="button" class="gs-crop-apply" id="gs-crop-apply">Save</button>
            </div>
        </div>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.gsPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    function FNcurrency() {
        var el = document.querySelector('#default_currency');
        var target = document.querySelector('.payment_tolerance_currency');
        if (el && target) target.textContent = el.value;
    }
    window.FNcurrency = FNcurrency;

    $(document).on('click.gsPage', '#gs-workspace .gs-preset-btn[data-expiry-val]', function () {
        var val = this.getAttribute('data-expiry-val');
        $('#checkout_expiry_time').val(val);
        $('#gs-workspace .gs-preset-btn[data-expiry-val]').removeClass('active');
        $(this).addClass('active');
    });

    $(document).on('input.gsPage', '#checkout_expiry_time', function () {
        var cur = String(this.value).trim();
        $('#gs-workspace .gs-preset-btn[data-expiry-val]').each(function () {
            $(this).toggleClass('active', this.getAttribute('data-expiry-val') === cur);
        });
    });

    $(document).on('change.gsPage', '#pendingAutoRedirect', function () {
        $('#pendingRedirectDelayWrap').css('display', this.checked ? 'flex' : 'none');
    });

    $(document).on('click.gsPage', '#gs-workspace .gs-preset-btn[data-delay-val]', function () {
        var val = this.getAttribute('data-delay-val');
        $('#pending_redirect_delay').val(val);
        $('#gs-workspace .gs-preset-btn[data-delay-val]').removeClass('active');
        $(this).addClass('active');
    });

    $(document).on('input.gsPage', '#pending_redirect_delay', function () {
        var cur = String(this.value).trim();
        $('#gs-workspace .gs-preset-btn[data-delay-val]').each(function () {
            $(this).toggleClass('active', this.getAttribute('data-delay-val') === cur);
        });
    });

    $(document).on('click.gsPage', '#gs-workspace #statusTabs .gs-tab', function () {
        var type = this.getAttribute('data-type');
        $('#gs-workspace #statusTabs .gs-tab').removeClass('active').attr('aria-selected', 'false');
        $(this).addClass('active').attr('aria-selected', 'true');
        $('#gs-workspace .tab-general, #gs-workspace .tab-business_details, #gs-workspace .tab-contact_social').hide();
        $('#gs-workspace .tab-' + type).show();
    });

    var croppedBlobs = {};
    var cropperInst = null;
    var cropMeta = { targetId: null, previewId: null, presetRatio: 1, scaleX: 1, scaleY: 1, syncing: false };

    function ensureCropperAssets(cb) {
        if (!document.getElementById('pp-cropper-css')) {
            var lnk = document.createElement('link');
            lnk.id = 'pp-cropper-css';
            lnk.rel = 'stylesheet';
            lnk.href = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css';
            document.head.appendChild(lnk);
        }
        if (typeof window.Cropper === 'function') { cb(); return; }
        var sc = document.createElement('script');
        sc.src = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js';
        sc.onload = cb;
        sc.onerror = function () { toast('error', 'Editor Load Failed', 'Could not load image cropper library.'); };
        document.head.appendChild(sc);
    }

    function destroyCropper() {
        if (cropperInst) {
            try { cropperInst.destroy(); } catch (e) {}
            cropperInst = null;
        }
    }

    function openCropEditor(targetId, srcUrl) {
        var isLogo = targetId === 'primary_logo';
        cropMeta.targetId = targetId;
        cropMeta.previewId = isLogo ? 'preview2' : 'preview1';
        cropMeta.presetRatio = isLogo ? NaN : 1;
        cropMeta.scaleX = 1;
        cropMeta.scaleY = 1;

        document.getElementById('gs-crop-title').textContent = isLogo ? 'Edit Primary Logo' : 'Edit Favicon';
        var circleCb = document.getElementById('gs-crop-circle');
        if (circleCb) {
            circleCb.checked = !isLogo;
            document.getElementById('gs-crop-stage').classList.toggle('is-circle', !isLogo);
        }
        var defaultRatioKey = isLogo ? 'free' : '1';
        document.querySelectorAll('#gs-crop-dialog [data-ratio]').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-ratio') === defaultRatioKey);
        });
        document.getElementById('gs-t-crop').classList.add('active');
        document.getElementById('gs-t-move').classList.remove('active');

        ensureCropperAssets(function () {
            destroyCropper();
            var imgEl = document.getElementById('gs-crop-img');
            imgEl.crossOrigin = 'anonymous';
            imgEl.onload = function () {
                var dlg = document.getElementById('gs-crop-dialog');
                if (dlg && dlg.showModal && !dlg.open) dlg.showModal();
                cropperInst = new window.Cropper(imgEl, {
                    aspectRatio: cropMeta.presetRatio,
                    viewMode: 0,
                    dragMode: 'crop',
                    autoCropArea: 1,
                    responsive: true,
                    background: false,
                    guides: true,
                    center: true,
                    crop: function (ev) {
                        if (cropMeta.syncing) return;
                        cropMeta.syncing = true;
                        document.getElementById('gs-m-x').value = Math.round(ev.detail.x);
                        document.getElementById('gs-m-y').value = Math.round(ev.detail.y);
                        document.getElementById('gs-m-w').value = Math.round(ev.detail.width);
                        document.getElementById('gs-m-h').value = Math.round(ev.detail.height);
                        document.getElementById('gs-m-r').value = Math.round(ev.detail.rotate || 0);
                        cropMeta.syncing = false;
                    }
                });
            };
            imgEl.onerror = function () {
                toast('error', 'Unable to load image', 'Please upload a fresh JPG or PNG image first.');
            };
            imgEl.src = srcUrl;
        });
    }

    $(document).on('change.gsPage', '#gs-m-x, #gs-m-y, #gs-m-w, #gs-m-h, #gs-m-r', function () {
        if (!cropperInst || cropMeta.syncing) return;
        cropperInst.setData({
            x: parseFloat(document.getElementById('gs-m-x').value) || 0,
            y: parseFloat(document.getElementById('gs-m-y').value) || 0,
            width: Math.max(10, parseFloat(document.getElementById('gs-m-w').value) || 100),
            height: Math.max(10, parseFloat(document.getElementById('gs-m-h').value) || 100),
            rotate: parseFloat(document.getElementById('gs-m-r').value) || 0
        });
    });

    $(document).on('click.gsPage', '#gs-t-move', function () {
        if (!cropperInst) return;
        cropperInst.setDragMode('move');
        this.classList.add('active');
        document.getElementById('gs-t-crop').classList.remove('active');
    });
    $(document).on('click.gsPage', '#gs-t-crop', function () {
        if (!cropperInst) return;
        cropperInst.setDragMode('crop');
        this.classList.add('active');
        document.getElementById('gs-t-move').classList.remove('active');
    });
    $(document).on('click.gsPage', '#gs-t-zin', function () { if (cropperInst) cropperInst.zoom(0.12); });
    $(document).on('click.gsPage', '#gs-t-zout', function () { if (cropperInst) cropperInst.zoom(-0.12); });
    $(document).on('click.gsPage', '#gs-t-fit', function () { if (cropperInst) cropperInst.reset(); });
    $(document).on('click.gsPage', '#gs-t-left', function () { if (cropperInst) cropperInst.move(-10, 0); });
    $(document).on('click.gsPage', '#gs-t-right', function () { if (cropperInst) cropperInst.move(10, 0); });
    $(document).on('click.gsPage', '#gs-t-up', function () { if (cropperInst) cropperInst.move(0, -10); });
    $(document).on('click.gsPage', '#gs-t-down', function () { if (cropperInst) cropperInst.move(0, 10); });
    $(document).on('click.gsPage', '#gs-t-rotl', function () { if (cropperInst) cropperInst.rotate(-45); });
    $(document).on('click.gsPage', '#gs-t-rotr', function () { if (cropperInst) cropperInst.rotate(45); });
    $(document).on('click.gsPage', '#gs-t-fliph', function () {
        if (!cropperInst) return;
        cropMeta.scaleX = cropMeta.scaleX * -1;
        cropperInst.scaleX(cropMeta.scaleX);
    });
    $(document).on('click.gsPage', '#gs-t-flipv', function () {
        if (!cropperInst) return;
        cropMeta.scaleY = cropMeta.scaleY * -1;
        cropperInst.scaleY(cropMeta.scaleY);
    });
    $(document).on('click.gsPage', '#gs-crop-dialog [data-ratio]', function () {
        if (!cropperInst) return;
        var mode = this.getAttribute('data-ratio');
        document.querySelectorAll('#gs-crop-dialog [data-ratio]').forEach(function (b) { b.classList.remove('active'); });
        this.classList.add('active');
        if (mode === 'preset') cropperInst.setAspectRatio(270 / 97);
        else if (mode === '1') cropperInst.setAspectRatio(1);
        else cropperInst.setAspectRatio(NaN);
    });
    $(document).on('change.gsPage', '#gs-crop-circle', function () {
        document.getElementById('gs-crop-stage').classList.toggle('is-circle', this.checked);
    });
    $(document).on('click.gsPage', '#gs-crop-reset', function () {
        if (!cropperInst) return;
        cropMeta.scaleX = 1; cropMeta.scaleY = 1;
        cropperInst.reset();
    });
    $(document).on('click.gsPage', '#gs-crop-close, #gs-crop-cancel', function () {
        destroyCropper();
        var dlg = document.getElementById('gs-crop-dialog');
        if (dlg && dlg.open) dlg.close();
    });

    $(document).on('click.gsPage', '#gs-crop-apply', function () {
        if (!cropperInst) return;
        var applyBtn = this;
        var origText = applyBtn.textContent;
        applyBtn.disabled = true;
        applyBtn.textContent = 'Saving...';

        var isLogo = cropMeta.targetId === 'primary_logo';
        var isCircle = !!document.getElementById('gs-crop-circle').checked;
        var rawCanvas = cropperInst.getCroppedCanvas({
            maxWidth: isLogo ? 800 : 512,
            maxHeight: isLogo ? 500 : 512,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        });
        if (!rawCanvas) {
            applyBtn.disabled = false;
            applyBtn.textContent = origText;
            toast('error', 'Crop Failed', 'Please try uploading the image again.');
            return;
        }

        var outCanvas = rawCanvas;
        if (isCircle) {
            var size = Math.min(rawCanvas.width, rawCanvas.height);
            outCanvas = document.createElement('canvas');
            outCanvas.width = size;
            outCanvas.height = size;
            var octx = outCanvas.getContext('2d');
            octx.beginPath();
            octx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
            octx.closePath();
            octx.clip();
            octx.drawImage(rawCanvas, (rawCanvas.width - size) / 2, (rawCanvas.height - size) / 2, size, size, 0, 0, size, size);
        }

        outCanvas.toBlob(function (blob) {
            if (!blob) {
                applyBtn.disabled = false;
                applyBtn.textContent = origText;
                return;
            }
            var fileName = isLogo ? 'logo.png' : 'favicon.png';
            var file = new File([blob], fileName, { type: 'image/png' });
            croppedBlobs[cropMeta.targetId] = file;

            var inputEl = document.getElementById(cropMeta.targetId);
            if (inputEl && typeof DataTransfer !== 'undefined') {
                try {
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    inputEl.files = dt.files;
                } catch (err) {}
            }
            var preview = document.getElementById(cropMeta.previewId);
            if (preview) preview.src = outCanvas.toDataURL('image/png');

            destroyCropper();
            var dlg = document.getElementById('gs-crop-dialog');
            if (dlg && dlg.open) dlg.close();
            applyBtn.disabled = false;
            applyBtn.textContent = origText;

            // Immediately persist to server so refresh keeps the new cropped image
            $('#gs-workspace .form-general-setting').trigger('submit');
        }, 'image/png');
    });

    $(document).on('click.gsPage', '#gs-workspace .gs-edit-img-btn', function () {
        var targetId = this.getAttribute('data-crop-target');
        var previewId = targetId === 'primary_logo' ? 'preview2' : 'preview1';
        var previewEl = document.getElementById(previewId);
        if (!previewEl || !previewEl.src) {
            toast('error', 'No Image', 'Please upload an image first.');
            return;
        }
        openCropEditor(targetId, previewEl.src);
    });

    $(document).on('change.gsPage', '#gs-workspace .img-input', function () {
        var file = this.files && this.files[0];
        var targetId = this.id;
        var preview = document.getElementById(this.getAttribute('data-preview'));
        if (!file || !preview) return;
        if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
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
        reader.onload = function (e) {
            preview.src = e.target.result;
            openCropEditor(targetId, e.target.result);
        };
        reader.readAsDataURL(file);
    });

    $(document).on('submit.gsPage', '#gs-workspace .form-general-setting', function (e) {
        e.preventDefault();
        var siteNameInput = document.getElementById('site_name');
        if (siteNameInput && !siteNameInput.value.trim()) {
            $('#gs-workspace #statusTabs .gs-tab[data-type="general"]').trigger('click');
            siteNameInput.focus();
            toast('error', 'Action required!', 'Please enter your Site Name.');
            return;
        }
        var formData = new FormData(this);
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

        var $btn = $('#gs-workspace .btn-save-changes');
        if ($btn.prop('disabled')) return;
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        if (croppedBlobs.favicon) formData.set('favicon', croppedBlobs.favicon, 'favicon.png');
        if (croppedBlobs.primary_logo) formData.set('primary_logo', croppedBlobs.primary_logo, 'logo.png');
        formData.set('autoExchange', 'disabled');
        formData.set('email_receipt', document.getElementById('emailReceipt')?.checked ? 'enabled' : 'disabled');
        formData.set('dynamicNumericRoute', document.getElementById('dynamicNumericRoute')?.checked ? 'enabled' : 'disabled');
        formData.set('pending_auto_redirect', document.getElementById('pendingAutoRedirect')?.checked ? 'enabled' : 'disabled');
        var delayInput = document.getElementById('pending_redirect_delay');
        var delayVal = delayInput ? Math.max(1, Math.min(60, parseInt(delayInput.value, 10) || 3)) : 3;
        formData.set('pending_redirect_delay', String(delayVal));

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (res) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                if (res && res.status === 'true') {
                    croppedBlobs = {};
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
