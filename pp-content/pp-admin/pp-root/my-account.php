<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $acctUser = $global_user_response['response'][0] ?? [];
    $acctFullName = trim((string)($acctUser['full_name'] ?? 'Admin'));
    $acctUsername = trim((string)($acctUser['username'] ?? ''));
    $acctEmail    = trim((string)($acctUser['email'] ?? ''));
    $acctRoleRaw  = trim((string)($acctUser['role'] ?? ''));
    if ($acctRoleRaw === '' || $acctRoleRaw === '--') {
        $acctRoleRaw = 'admin';
    }
    $acctRole     = ucwords(str_replace(['_', '-'], ' ', $acctRoleRaw));
    $acct2faOn    = (($acctUser['2fa_status'] ?? '') === 'enable');
    $acct2faSecret = (string)($acctUser['2fa_secret'] ?? '');

    $nameParts = preg_split('/\s+/', $acctFullName);
    $acctInitials = '';
    foreach ($nameParts as $part) {
        if ($part !== '') {
            $acctInitials .= strtoupper(substr($part, 0, 1));
            if (strlen($acctInitials) >= 2) break;
        }
    }
    if ($acctInitials === '') $acctInitials = 'AD';
?>

<style>
#acct-workspace {
    --acct-accent: #2563eb;
    --acct-accent-hover: #1d4ed8;
    --acct-accent-soft: #eff6ff;
    --acct-accent-border: #bfdbfe;
    --acct-ink: var(--tblr-body-color, #182433);
    --acct-muted: var(--tblr-secondary, #667382);
    --acct-line: #e4e4e7;
    --acct-surface: #ffffff;
    --acct-soft: #fafafa;
    --acct-danger: #dc2626;
    --acct-danger-hover: #b91c1c;
    font-family: inherit;
    color: var(--acct-ink);
    padding: 0 12px 32px;
}
#acct-workspace > .container-xl {
    max-width: 1120px;
    padding-inline: 0;
}
#acct-workspace .acct-card {
    background: var(--acct-surface);
    border: 1px solid var(--acct-line);
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
#acct-workspace .acct-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding: 20px 24px;
    margin-bottom: 20px;
}
#acct-workspace .acct-hero-main {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
}
#acct-workspace .acct-avatar {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: var(--acct-accent-soft);
    border: 1px solid var(--acct-accent-border);
    color: var(--acct-accent);
    font-size: 17px;
    font-weight: 700;
    letter-spacing: 0.02em;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
}
#acct-workspace .acct-hero-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
#acct-workspace .acct-hero-name {
    margin: 0;
    font-size: 17px;
    font-weight: 600;
    line-height: 22px;
    color: var(--pp-dark-ink, #09090b);
}
#acct-workspace .acct-hero-meta {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: var(--acct-muted);
    word-break: break-word;
}
#acct-workspace .acct-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 600;
    line-height: 18px;
    border: 1px solid transparent;
    white-space: nowrap;
}
#acct-workspace .acct-pill.role {
    background: var(--acct-accent-soft);
    border-color: var(--acct-accent-border);
    color: var(--acct-accent);
}
#acct-workspace .acct-pill.enabled {
    background: var(--pp-dark-green-bg, #ecfdf5);
    border-color: var(--pp-dark-green-line, #bbf7d0);
    color: var(--pp-dark-green, #059669);
}
#acct-workspace .acct-pill.disabled {
    background: var(--pp-dark-red-bg, #fff1f2);
    border-color: var(--pp-dark-red-line, #fecdd3);
    color: var(--pp-dark-red, #e11d48);
}
#acct-workspace .acct-pill-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
    flex: none;
}
#acct-workspace .acct-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 24px;
    border-bottom: 1px solid var(--acct-line);
}
#acct-workspace .acct-head-left {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
}
#acct-workspace .acct-icon-box {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    background: var(--acct-accent-soft);
    border: 1px solid var(--acct-accent-border);
    color: var(--acct-accent);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
}
#acct-workspace .acct-icon-box svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
#acct-workspace .acct-card-title {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    line-height: 21px;
    color: var(--pp-dark-ink, #09090b);
}
#acct-workspace .acct-card-desc {
    margin: 2px 0 0;
    font-size: 13px;
    line-height: 18px;
    color: var(--acct-muted);
}
#acct-workspace .acct-card-body {
    padding: 22px 24px;
}
#acct-workspace .acct-card-foot {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 24px;
    background: var(--acct-soft);
    border-top: 1px solid var(--acct-line);
}
#acct-workspace .acct-label {
    display: block;
    margin-bottom: 6px;
    font-size: 13.5px;
    font-weight: 500;
    color: var(--pp-dark-ink, #18181b);
}
#acct-workspace .acct-req {
    color: var(--acct-danger);
}
#acct-workspace .acct-input {
    width: 100%;
    height: 38px;
    padding: 7px 12px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    border-radius: 8px;
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #09090b);
    font-size: 14px;
    line-height: 20px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    transition: border-color 0.15s, box-shadow 0.15s;
}
#acct-workspace .acct-input:focus {
    outline: none;
    border-color: var(--acct-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}
#acct-workspace .acct-pw-wrap {
    position: relative;
}
#acct-workspace .acct-pw-wrap .acct-input {
    padding-right: 40px;
}
#acct-workspace .acct-pw-toggle {
    position: absolute;
    top: 50%;
    right: 6px;
    transform: translateY(-50%);
    width: 30px;
    height: 30px;
    border: 0;
    background: transparent;
    color: var(--pp-dark-muted, #71717a);
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
#acct-workspace .acct-pw-toggle:hover {
    background: var(--pp-dark-soft, #f4f4f5);
    color: var(--pp-dark-ink, #09090b);
}
#acct-workspace .acct-pw-toggle svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.85;
    stroke-linecap: round;
    stroke-linejoin: round;
}
#acct-workspace .acct-hint {
    margin: 6px 0 0;
    font-size: 12.5px;
    color: var(--acct-muted);
}
#acct-workspace .acct-divider {
    border: 0;
    border-top: 1px solid var(--acct-line);
    margin: 20px 0 16px;
}
#acct-workspace .acct-section-kicker {
    margin: 0 0 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--acct-muted);
}
#acct-workspace .acct-side-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
#acct-workspace .acct-body-copy {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.55;
    color: var(--acct-muted);
}
#acct-workspace .acct-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    height: 38px;
    padding: 0 16px;
    border-radius: 8px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #18181b);
    font-size: 13.5px;
    font-weight: 600;
    line-height: 20px;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s;
}
#acct-workspace .acct-btn:hover {
    background: var(--pp-dark-soft, #f4f4f5);
}
#acct-workspace .acct-btn.primary {
    background: var(--acct-accent);
    border-color: var(--acct-accent);
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
}
#acct-workspace .acct-btn.primary:hover {
    background: var(--acct-accent-hover);
    border-color: var(--acct-accent-hover);
}
#acct-workspace .acct-btn.danger {
    background: var(--acct-danger);
    border-color: var(--acct-danger);
    color: #ffffff;
}
#acct-workspace .acct-btn.danger:hover {
    background: var(--acct-danger-hover);
    border-color: var(--acct-danger-hover);
}
#acct-workspace .acct-btn.danger-outline {
    background: var(--pp-dark-surface, #ffffff);
    border-color: var(--pp-dark-red-line, #fecdd3);
    color: var(--acct-danger);
}
#acct-workspace .acct-btn.danger-outline:hover {
    background: var(--pp-dark-red-bg, #fff1f2);
    border-color: #fda4af;
}
#acct-workspace .acct-btn.full {
    width: 100%;
}
#acct-workspace .acct-btn:disabled {
    opacity: 0.6;
    cursor: wait;
}
#btn-my-account-two-factor-authentication .modal-content {
    border: 1px solid var(--pp-dark-line, #e4e4e7);
    border-radius: 14px;
    box-shadow: 0 20px 45px -12px rgba(9, 9, 11, 0.22);
    overflow: hidden;
}
#btn-my-account-two-factor-authentication .modal-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
    background: var(--pp-dark-surface, #ffffff);
}
#btn-my-account-two-factor-authentication .modal-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--pp-dark-ink, #09090b);
}
#btn-my-account-two-factor-authentication .modal-body {
    padding: 20px 22px;
}
#btn-my-account-two-factor-authentication .modal-footer {
    padding: 14px 22px;
    background: var(--pp-dark-soft, #fafafa);
    border-top: 1px solid var(--pp-dark-line, #e4e4e7);
}
#btn-my-account-two-factor-authentication .acct-2fa-info {
    padding: 12px 14px;
    border-radius: 10px;
    background: var(--pp-dark-blue-bg, #eff6ff);
    border: 1px solid var(--pp-dark-blue-line, #bfdbfe);
    color: var(--pp-dark-blue, #1e40af);
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 16px;
}
#btn-my-account-two-factor-authentication .acct-2fa-info a {
    color: var(--pp-dark-blue, #1d4ed8);
    font-weight: 600;
    text-decoration: underline;
}
#btn-my-account-two-factor-authentication .acct-2fa-warn {
    padding: 12px 14px;
    border-radius: 10px;
    background: var(--pp-dark-red-bg, #fff1f2);
    border: 1px solid var(--pp-dark-red-line, #fecdd3);
    color: var(--pp-dark-red, #9f1239);
    font-size: 13px;
    line-height: 1.5;
    margin-bottom: 16px;
}
#btn-my-account-two-factor-authentication .acct-qr-box {
    display: flex;
    justify-content: center;
    padding: 14px;
    margin: 12px 0 14px;
    border: 1px solid var(--pp-dark-line, #e4e4e7);
    border-radius: 12px;
    background: var(--pp-dark-surface, #ffffff);
}
#btn-my-account-two-factor-authentication .acct-qr-box img {
    width: 176px;
    height: 176px;
    object-fit: contain;
}
#btn-my-account-two-factor-authentication .acct-secret-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 12px;
    margin-bottom: 16px;
    border: 1px solid var(--pp-dark-line, #e4e4e7);
    border-radius: 9px;
    background: var(--pp-dark-soft, #fafafa);
}
#btn-my-account-two-factor-authentication .acct-secret-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
    font-weight: 600;
    color: var(--pp-dark-ink, #09090b);
    letter-spacing: 0.04em;
    word-break: break-all;
}
#btn-my-account-two-factor-authentication .acct-copy-btn {
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #18181b);
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    flex: none;
}
#btn-my-account-two-factor-authentication .acct-copy-btn:hover {
    background: var(--pp-dark-soft, #f4f4f5);
}
#btn-my-account-two-factor-authentication .acct-otp-grid {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 10px;
}
#btn-my-account-two-factor-authentication .acct-otp-sep {
    width: 8px;
    height: 2px;
    border-radius: 2px;
    background: var(--pp-dark-line-strong, #cbd5e1);
    flex: none;
}
#btn-my-account-two-factor-authentication .acct-otp-box {
    flex: none;
    width: 44px;
    height: 46px;
    padding: 0;
    text-align: center;
    font-size: 18px;
    font-weight: 700;
    border-radius: 9px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    background: var(--pp-dark-input, #ffffff);
    color: var(--pp-dark-ink, #09090b);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    transition: border-color 0.15s, box-shadow 0.15s;
}
#btn-my-account-two-factor-authentication .acct-otp-box:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .acct-otp-box {
    background: #111114;
    border-color: #3f3f46;
    color: #f4f4f5;
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .acct-otp-sep {
    background: #3f3f46;
}
#btn-my-account-two-factor-authentication .acct-modal-btn {
    height: 36px;
    padding: 0 16px;
    border-radius: 8px;
    font-size: 13.5px;
    font-weight: 600;
}
#btn-my-account-two-factor-authentication .acct-modal-btn.primary {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}
#btn-my-account-two-factor-authentication .acct-modal-btn.primary:hover {
    background: #1d4ed8;
    border-color: #1d4ed8;
}
#btn-my-account-two-factor-authentication .acct-modal-btn.danger {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}
#btn-my-account-two-factor-authentication .acct-modal-btn.danger:hover {
    background: #b91c1c;
    border-color: #b91c1c;
}
[data-bs-theme="dark"] #acct-workspace {
    --acct-surface: #18181b;
    --acct-soft: #111114;
    --acct-line: #27272a;
    --acct-accent-soft: rgba(37, 99, 235, 0.16);
    --acct-accent-border: rgba(59, 130, 246, 0.35);
}
[data-bs-theme="dark"] #acct-workspace .acct-hero-name,
[data-bs-theme="dark"] #acct-workspace .acct-card-title,
[data-bs-theme="dark"] #acct-workspace .acct-label {
    color: #f4f4f5;
}
[data-bs-theme="dark"] #acct-workspace .acct-input {
    background: #111114;
    border-color: #3f3f46;
    color: #f4f4f5;
}
[data-bs-theme="dark"] #acct-workspace .acct-pw-toggle:hover {
    background: #27272a;
    color: #f4f4f5;
}
[data-bs-theme="dark"] #acct-workspace .acct-btn:not(.primary):not(.danger) {
    background: #18181b;
    border-color: #3f3f46;
    color: #f4f4f5;
}
[data-bs-theme="dark"] #acct-workspace .acct-btn.danger-outline {
    border-color: rgba(244, 63, 94, 0.4);
    color: #fb7185;
}
[data-bs-theme="dark"] #acct-workspace .acct-btn.danger-outline:hover {
    background: rgba(225, 29, 72, 0.16);
}
[data-bs-theme="dark"] #acct-workspace .acct-pill.enabled {
    background: rgba(5, 150, 105, 0.16);
    border-color: rgba(16, 185, 129, 0.35);
    color: #34d399;
}
[data-bs-theme="dark"] #acct-workspace .acct-pill.disabled {
    background: rgba(225, 29, 72, 0.16);
    border-color: rgba(244, 63, 94, 0.35);
    color: #fb7185;
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .modal-content,
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .modal-header {
    background: #18181b;
    border-color: #27272a;
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .modal-title,
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .acct-secret-code {
    color: #f4f4f5;
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .modal-footer,
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .acct-secret-box {
    background: #111114;
    border-color: #27272a;
}
[data-bs-theme="dark"] #btn-my-account-two-factor-authentication .acct-copy-btn {
    background: #27272a;
    border-color: #3f3f46;
    color: #f4f4f5;
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width: 1120px;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Account<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">My Account</span></div>
                <h2 class="page-title">My Account</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="acct-workspace">
    <div class="container-xl">

        <div class="acct-card acct-hero">
            <div class="acct-hero-main">
                <div class="acct-avatar" id="acct-hero-avatar"><?= htmlspecialchars($acctInitials, ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <div class="acct-hero-title-row">
                        <h3 class="acct-hero-name" id="acct-hero-name"><?= htmlspecialchars($acctFullName, ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="acct-pill role"><?= htmlspecialchars($acctRole, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="acct-hero-meta" id="acct-hero-meta">@<?= htmlspecialchars($acctUsername, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($acctEmail, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <div>
                <span class="acct-pill <?= $acct2faOn ? 'enabled' : 'disabled' ?>">
                    <span class="acct-pill-dot"></span>
                    <?= $acct2faOn ? '2FA Enabled' : '2FA Disabled' ?>
                </span>
            </div>
        </div>

        <div class="row g-4 align-items-start">

            <div class="col-12 col-lg-8">
                <form action="" class="form-my-account-profile-information">
                    <input type="hidden" name="action" value="my-account-profile-information">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="acct-card">
                        <div class="acct-card-head">
                            <div class="acct-head-left">
                                <div class="acct-icon-box" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                                </div>
                                <div>
                                    <h3 class="acct-card-title">Profile Information</h3>
                                    <p class="acct-card-desc">Update your display name, username, email address, and account password.</p>
                                </div>
                            </div>
                        </div>

                        <div class="acct-card-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="fullname" class="acct-label">Full Name <span class="acct-req">*</span></label>
                                    <input type="text" class="acct-input" id="fullname" name="fullname" placeholder="Full Name" value="<?= htmlspecialchars($acctFullName, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="username" class="acct-label">Username <span class="acct-req">*</span></label>
                                    <input type="text" class="acct-input" id="username" name="username" placeholder="Username" value="<?= htmlspecialchars($acctUsername, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>

                                <div class="col-12">
                                    <label for="email-address" class="acct-label">Email Address <span class="acct-req">*</span></label>
                                    <input type="email" class="acct-input" id="email-address" name="email-address" placeholder="Email Address" value="<?= htmlspecialchars($acctEmail, ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                            </div>

                            <hr class="acct-divider">
                            <p class="acct-section-kicker">Change Password</p>

                            <div>
                                <label for="password" class="acct-label">New Password</label>
                                <div class="acct-pw-wrap">
                                    <input type="password" class="acct-input" id="password" name="password" placeholder="Enter a new password" autocomplete="new-password">
                                    <button type="button" class="acct-pw-toggle" id="acct-toggle-pw" aria-label="Show password" title="Show password">
                                        <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <p class="acct-hint">Leave blank if you want to keep your current password.</p>
                            </div>
                        </div>

                        <div class="acct-card-foot">
                            <button type="submit" class="acct-btn primary btn-my-account-profile-information">Save changes</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg-4">
                <div class="acct-side-stack">

                    <div class="acct-card">
                        <div class="acct-card-head">
                            <div class="acct-head-left">
                                <div class="acct-icon-box" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M12 3 4 7v5c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V7l-8-4Z"/><path d="m9.5 12.2 1.8 1.8 3.6-3.8"/></svg>
                                </div>
                                <div>
                                    <h3 class="acct-card-title">Two-Factor Auth</h3>
                                    <p class="acct-card-desc">Authenticator app protection</p>
                                </div>
                            </div>
                            <span class="acct-pill <?= $acct2faOn ? 'enabled' : 'disabled' ?>"><?= $acct2faOn ? 'Enabled' : 'Disabled' ?></span>
                        </div>

                        <div class="acct-card-body">
                            <p class="acct-body-copy">
                                <?= $acct2faOn
                                    ? 'Two-factor authentication is active. Your account requires a 6-digit authenticator code for sensitive actions.'
                                    : 'Add an extra layer of security to your account using an authenticator app like Google Authenticator.' ?>
                            </p>
                        </div>

                        <div class="acct-card-foot">
                            <button type="button" class="acct-btn full <?= $acct2faOn ? 'danger' : 'primary' ?>" data-bs-toggle="modal" data-bs-target="#btn-my-account-two-factor-authentication">
                                <?= $acct2faOn ? 'Disable 2FA' : 'Enable 2FA' ?>
                            </button>
                        </div>
                    </div>

                    <div class="acct-card">
                        <div class="acct-card-head">
                            <div class="acct-head-left">
                                <div class="acct-icon-box" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>
                                </div>
                                <div>
                                    <h3 class="acct-card-title">Browser Sessions</h3>
                                    <p class="acct-card-desc">Active logins on other devices</p>
                                </div>
                            </div>
                        </div>

                        <div class="acct-card-body">
                            <p class="acct-body-copy">If necessary, log out of all other browser sessions across your devices. If you feel your account has been compromised, update your password as well.</p>
                        </div>

                        <div class="acct-card-foot">
                            <form action="" class="form-my-account-browser-sessions w-100">
                                <input type="hidden" name="action" value="my-account-account-browser-sessions">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="acct-btn danger-outline full btn-my-account-browser-sessions">Log Out Other Browser Sessions</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="btn-my-account-two-factor-authentication" data-bs-keyboard="false" tabindex="-1" aria-labelledby="acct2faModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" class="form-my-account-two-factor-authentication">
                <input type="hidden" name="action" value="my-account-account-two-factor-authentication">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="modal-header">
                    <h5 class="modal-title" id="acct2faModalTitle"><?= $acct2faOn ? 'Disable Two-Factor Authentication' : 'Enable Two-Factor Authentication' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <?php if ($acct2faOn): ?>
                        <div class="acct-2fa-warn">
                            To disable 2FA, enter the 6-digit verification code from your authenticator app (e.g., Google Authenticator) and confirm.
                        </div>
                    <?php else: ?>
                        <div class="acct-2fa-info">
                            Install an app like <strong>Google Authenticator</strong>
                            (<a href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank" rel="noopener">iOS</a>,
                            <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener">Android</a>)
                            and scan the QR code below.
                        </div>

                        <?php
                            $userEncoded   = urlencode($acctEmail);
                            $issuerEncoded = urlencode('Profess0rPay');
                            $secretEncoded = urlencode($acct2faSecret);
                            $qrCodeUrl     = 'https://api.qrserver.com/v1/create-qr-code/?data=' . urlencode("otpauth://totp/{$issuerEncoded}:{$userEncoded}?secret={$secretEncoded}&issuer={$issuerEncoded}") . '&size=300x300';
                        ?>

                        <div class="acct-qr-box">
                            <img src="<?= htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8'); ?>" class="two-factor-authentication-qr-code" alt="2FA QR Code">
                        </div>

                        <div class="acct-secret-box">
                            <span class="acct-secret-code" id="acct-2fa-secret"><?= htmlspecialchars($acct2faSecret, ENT_QUOTES, 'UTF-8'); ?></span>
                            <button type="button" class="acct-copy-btn" id="acct-copy-secret">Copy</button>
                        </div>
                    <?php endif; ?>

                    <div>
                        <label class="form-label mb-1">6-digit authenticator code <span class="text-danger">*</span></label>
                        <input type="hidden" id="auth-code" name="auth-code" value="">
                        <div class="acct-otp-grid" id="acct-otp-grid">
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" data-acct-otp aria-label="Digit 1">
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-acct-otp aria-label="Digit 2">
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-acct-otp aria-label="Digit 3">
                            <span class="acct-otp-sep" aria-hidden="true"></span>
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-acct-otp aria-label="Digit 4">
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-acct-otp aria-label="Digit 5">
                            <input type="text" class="acct-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-acct-otp aria-label="Digit 6">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn acct-modal-btn <?= $acct2faOn ? 'danger' : 'primary' ?> btn-my-account-two-factor-authentication">
                        <?= $acct2faOn ? 'Disable 2FA' : 'Confirm & Enable' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard'); ?>;
    var ACCOUNT_URL  = <?= json_encode($site_url . $path_admin . '/my-account'); ?>;

    $(document).off('.myAcctPage');

    function syncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (input) {
            input.value = token;
        });
    }

    function showNotice(type, title, description) {
        var isSuccess = type === 'success';
        var svg = isSuccess
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>';
        createToast({
            title: title || (isSuccess ? 'Saved' : 'Something Wrong!'),
            description: description || 'For further assistance, please contact our support team.',
            svg: svg,
            timeout: 6000,
            top: 70
        });
    }

    function updateHeroSummary() {
        var fullName = ($('#acct-workspace #fullname').val() || '').trim();
        var username = ($('#acct-workspace #username').val() || '').trim();
        var email    = ($('#acct-workspace #email-address').val() || '').trim();
        if (fullName) {
            $('#acct-hero-name').text(fullName);
            var initials = fullName.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'AD';
            $('#acct-hero-avatar').text(initials);
        }
        $('#acct-hero-meta').text('@' + username + ' · ' + email);
    }

    $(document).on('click.myAcctPage', '#acct-toggle-pw', function () {
        var input = document.getElementById('password');
        if (!input) return;
        var showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        this.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        this.setAttribute('title', showing ? 'Show password' : 'Hide password');
        this.innerHTML = showing
            ? '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>'
            : '<svg viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a18.4 18.4 0 0 1 5.06-5.94"/><path d="M9.9 4.24A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/><path d="M1 1l22 22"/></svg>';
    });

    $(document).on('click.myAcctPage', '#acct-copy-secret', function () {
        var btn = this;
        var secret = ($('#acct-2fa-secret').text() || '').trim();
        if (!secret) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(secret).then(function () {
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = 'Copy'; }, 1600);
            });
        }
    });

    function syncAcctOtp() {
        var boxes = document.querySelectorAll('#acct-otp-grid [data-acct-otp]');
        var code = '';
        boxes.forEach(function (b) { code += (b.value || '').replace(/\D/g, '').slice(0, 1); });
        var hidden = document.getElementById('auth-code');
        if (hidden) hidden.value = code;
        return code;
    }

    function clearAcctOtp() {
        document.querySelectorAll('#acct-otp-grid [data-acct-otp]').forEach(function (b) { b.value = ''; });
        var hidden = document.getElementById('auth-code');
        if (hidden) hidden.value = '';
    }

    $(document).on('input.myAcctPage', '#acct-otp-grid [data-acct-otp]', function () {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('#acct-otp-grid [data-acct-otp]'));
        var idx = boxes.indexOf(this);
        this.value = (this.value || '').replace(/\D/g, '').slice(0, 1);
        syncAcctOtp();
        if (this.value.length === 1 && idx + 1 < boxes.length) {
            boxes[idx + 1].focus();
        }
    });

    $(document).on('keydown.myAcctPage', '#acct-otp-grid [data-acct-otp]', function (e) {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('#acct-otp-grid [data-acct-otp]'));
        var idx = boxes.indexOf(this);
        if (e.key === 'Backspace' && this.value.length === 0 && idx > 0) {
            boxes[idx - 1].focus();
        } else if (e.key === 'ArrowLeft' && idx > 0) {
            boxes[idx - 1].focus();
        } else if (e.key === 'ArrowRight' && idx + 1 < boxes.length) {
            boxes[idx + 1].focus();
        }
    });

    $(document).on('paste.myAcctPage', '#acct-otp-grid [data-acct-otp]', function (e) {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('#acct-otp-grid [data-acct-otp]'));
        var idx = boxes.indexOf(this);
        var cd = e.originalEvent ? e.originalEvent.clipboardData : e.clipboardData;
        var pasted = (cd || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, boxes.length);
        if (!pasted) return;
        e.preventDefault();
        for (var j = 0; j < pasted.length && (idx + j) < boxes.length; j++) {
            boxes[idx + j].value = pasted[j];
        }
        syncAcctOtp();
        boxes[Math.min(idx + pasted.length, boxes.length - 1)].focus();
    });

    $(document).on('shown.bs.modal.myAcctPage', '#btn-my-account-two-factor-authentication', function () {
        clearAcctOtp();
        var first = document.querySelector('#acct-otp-grid [data-acct-otp]');
        if (first) first.focus();
    });

    $(document).on('submit.myAcctPage', '.form-my-account-two-factor-authentication', function (e) {
        e.preventDefault();
        var form = this;
        var otpCode = syncAcctOtp();
        if (otpCode.length < 6) {
            var boxes = document.querySelectorAll('#acct-otp-grid [data-acct-otp]');
            for (var i = 0; i < boxes.length; i++) {
                if (!boxes[i].value) { boxes[i].focus(); break; }
            }
            return;
        }
        var btnEl = form.querySelector('.btn-my-account-two-factor-authentication');
        var origHtml = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';
        }

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: $(form).serialize(),
            dataType: 'json',
            success: function (res) {
                form.reset();
                clearAcctOtp();
                closeAllBootstrapModals();
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
                syncCsrf(res && res.csrf_token);

                if (res && res.status === 'true') {
                    showNotice('success', res.title, res.message);
                    location.href = ACCOUNT_URL;
                } else {
                    showNotice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
                showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    });

    function submitWithTwoStep(form, btnClass, onSuccess) {
        var formData = new FormData(form);
        var codeInput = document.querySelector('#my-two-step-verify-code');
        var verifyCode = codeInput ? codeInput.value : '';

        if (verifyCode === '') {
            show_two_step_verify_tab(btnClass);
            return;
        }

        closeAllBootstrapModals();
        formData.append('my-two-step-verify-code', verifyCode);

        var btnEl = document.querySelector('.' + btnClass);
        var origHtml = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';
        }

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (res) {
                if (codeInput) codeInput.value = '';
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
                syncCsrf(res && res.csrf_token);

                if (res && res.status === 'true') {
                    showNotice('success', res.title, res.message);
                    if (typeof onSuccess === 'function') onSuccess(res);
                } else {
                    showNotice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.innerHTML = origHtml;
                }
                showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    }

    $(document).on('submit.myAcctPage', '.form-my-account-browser-sessions', function (e) {
        e.preventDefault();
        submitWithTwoStep(this, 'btn-my-account-browser-sessions');
    });

    $(document).on('submit.myAcctPage', '.form-my-account-profile-information', function (e) {
        e.preventDefault();
        submitWithTwoStep(this, 'btn-my-account-profile-information', function () {
            $('#acct-workspace #password').val('');
            updateHeroSummary();
        });
    });
})(jQuery);
</script>
