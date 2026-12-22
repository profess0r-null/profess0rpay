<?php
if (!defined('Profess0rPay_INIT') || empty($global_user_login)) {
    http_response_code(403);
    exit('Access denied.');
}
require_once __DIR__.'/../../pp-include/pp-admin-audit.php';
$activityRouteParams = json_decode(is_string($_POST['params'] ?? null) ? $_POST['params'] : '{}', true);
if (($activityRouteParams['view'] ?? '') !== 'sessions') {
    require __DIR__.'/admin-audit-view.php';
    return;
}
$activityBackUrl = $site_url . $path_admin . '/activities';
$sessionsSelfUrl = $site_url . $path_admin . '/activities?view=sessions';
$sessionUsesOtp  = ($global_user_response['response'][0]['2fa_status'] ?? '') === 'enable';
?>
<style>
<?php
$lsStyles = file_get_contents(__DIR__ . '/sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#login-sessions-wrap', '#ls-page-status', '#ls-pagination', '#ls-filter-count'],
    $lsStyles
);
?>
#login-sessions-wrap{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#login-sessions-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
#login-sessions-wrap .sms-panel{width:100%;flex:1 1 auto}
#login-sessions-wrap .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#login-sessions-wrap .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#login-sessions-wrap .ls-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#login-sessions-wrap .ls-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#login-sessions-wrap #ls-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#login-sessions-wrap #ls-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#login-sessions-wrap table{width:100%;margin:0;min-width:0}
#login-sessions-wrap table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 14px}
#login-sessions-wrap table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 14px}
#login-sessions-wrap table tbody tr{height:auto}
#login-sessions-wrap .sms-action-cell{padding-right:18px!important;text-align:right;white-space:nowrap}
#login-sessions-wrap .sms-search input{box-shadow:none}
#login-sessions-wrap .sms-columns-menu{z-index:1060}
#login-sessions-wrap .sms-footer{border-radius:0 0 12px 12px}

.ls-summary-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;background:#ecfdf5;border:1px solid #bbf7d0;color:#047857;font-size:12.5px;font-weight:600}
.ls-summary-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#ls-notice{margin-bottom:14px;padding:12px 16px;border-radius:10px;font-size:14px;font-weight:500;border:1px solid transparent}
#ls-notice.is-ok{background:#ecfdf5;border-color:#bbf7d0;color:#065f46}
#ls-notice.is-err{background:#fff1f2;border-color:#fecdd3;color:#9f1239}

#login-sessions-wrap .ls-client-cell{display:flex;align-items:center;gap:10px}
#login-sessions-wrap .ls-dev-icon{width:34px;height:34px;border-radius:9px;background:#f4f4f5;border:1px solid #e4e4e7;color:#52525b;display:inline-flex;align-items:center;justify-content:center;flex:none}
#login-sessions-wrap .ls-dev-icon.is-current{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#login-sessions-wrap .ls-dev-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#login-sessions-wrap .ls-name{font-weight:600;color:var(--tblr-body-color,#09090b);font-size:14.5px;display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#login-sessions-wrap .ls-muted{color:#71717a;font-size:13px}
#login-sessions-wrap .ls-ip-code{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#fafafa;border:1px solid #e4e4e7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;color:#3f3f46;font-variant-numeric:tabular-nums}
#login-sessions-wrap .ls-time{white-space:nowrap;font-size:13.5px;color:#52525b;font-variant-numeric:tabular-nums}
#login-sessions-wrap .ls-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border:1px solid #e4e4e7;border-radius:9999px;background:#f4f4f5;color:#52525b;white-space:nowrap;font-size:12.5px;font-weight:600}
#login-sessions-wrap .ls-pill.current{background:#eff6ff;color:#2563eb;border-color:#bfdbfe;padding:2px 8px;font-size:11.5px}
#login-sessions-wrap .ls-pill.signed-in{background:#ecfdf5;color:#047857;border-color:#bbf7d0}
#login-sessions-wrap .ls-pill.pending{background:#fffbeb;color:#92400e;border-color:#fde68a}
#login-sessions-wrap .ls-pill:not(.current)::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#login-sessions-wrap .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px}
#login-sessions-wrap .sms-link{font-size:14px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#login-sessions-wrap .sms-link:hover{color:#1d4ed8}
#login-sessions-wrap .sms-link.danger{color:#dc2626}
#login-sessions-wrap .sms-link.danger:hover{color:#b91c1c}

#login-sessions-wrap.ls-hide-ip [data-column="ip"],
#login-sessions-wrap.ls-hide-signedin [data-column="signedin"],
#login-sessions-wrap.ls-hide-active [data-column="active"],
#login-sessions-wrap.ls-hide-status [data-column="status"]{display:none}

#login-sessions-wrap .ls-detail-grid{display:grid;grid-template-columns:minmax(130px,.45fr) 1fr;gap:10px 14px;margin:0}
#login-sessions-wrap .ls-detail-grid dt{font-size:13px;font-weight:600;color:#71717a}
#login-sessions-wrap .ls-detail-grid dd{margin:0;font-size:14px;color:var(--tblr-body-color,#09090b);overflow-wrap:anywhere}

[data-bs-theme="dark"] .ls-summary-pill{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #login-sessions-wrap table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #login-sessions-wrap .ls-dev-icon,
[data-bs-theme="dark"] #login-sessions-wrap .ls-ip-code,
[data-bs-theme="dark"] #login-sessions-wrap .ls-pill{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #login-sessions-wrap .ls-dev-icon.is-current,
[data-bs-theme="dark"] #login-sessions-wrap .ls-pill.current{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #login-sessions-wrap .ls-pill.signed-in{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #login-sessions-wrap .ls-pill.pending{background:rgba(245,158,11,.14);border-color:rgba(251,191,36,.3);color:#fbbf24}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Activities</span></div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="page-title mb-0" id="ls-title">Login &amp; Sessions</h2>
                    <span class="ls-summary-pill" id="ls-summary" aria-live="polite">Loading…</span>
                </div>
            </div>
            <?php if (empty($pp_demo_mode)) { ?>
            <div class="col-auto ms-auto d-print-none">
                <button type="button" class="btn btn-danger" id="ls-sign-out-others" disabled style="background:#dc2626;border-color:#dc2626;border-radius:8px;font-weight:600;height:38px;padding:0 15px;">
                    Sign out other sessions
                </button>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<section class="page-body" id="login-sessions-wrap" aria-labelledby="ls-title"
    data-endpoint="<?= htmlspecialchars($site_url . $path_admin . '/dashboard', ENT_QUOTES, 'UTF-8') ?>">
    <div class="container-xl" id="login-sessions">
        <div id="ls-notice" role="status" hidden></div>

        <div class="sms-tabs" role="tablist" aria-label="Logs and activity views">
            <?php if (($global_user_response['response'][0]['role'] ?? '') === 'admin' || empty($global_user_response['response'][0]['role'])) { ?>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('System Logs','<?= htmlspecialchars($site_url . $path_admin . '/system-logs', ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M3.25 3A2.25 2.25 0 0 0 1 5.25v9.5A2.25 2.25 0 0 0 3.25 17h13.5A2.25 2.25 0 0 0 19 14.75v-9.5A2.25 2.25 0 0 0 16.75 3H3.25Zm2.28 4.22a.75.75 0 0 0-1.06 1.06L6.19 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06l2.25-2.25a.75.75 0 0 0 0-1.06L5.53 7.22Zm4.72 4.03a.75.75 0 0 0 0 1.5h4a.75.75 0 0 0 0-1.5h-4Z" clip-rule="evenodd"/></svg>
                System Logs
            </button>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Webhook Logs','<?= htmlspecialchars($site_url . $path_admin . '/system-logs/webhooks', ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M12.232 4.232a2.5 2.5 0 0 1 3.536 3.536l-1.225 1.224a.75.75 0 0 0 1.061 1.06l1.224-1.224a4 4 0 0 0-5.656-5.656l-3 3a4 4 0 0 0 .225 5.865.75.75 0 0 0 .977-1.138 2.5 2.5 0 0 1-.142-3.667l3-3Z"/><path d="M11.603 7.963a.75.75 0 0 0-.977 1.138 2.5 2.5 0 0 1 .142 3.667l-3 3a2.5 2.5 0 0 1-3.536-3.536l1.225-1.224a.75.75 0 0 0-1.061-1.06l-1.224 1.224a4 4 0 1 0 5.656 5.656l3-3a4 4 0 0 0-.225-5.865Z"/></svg>
                Webhook Logs
            </button>
            <?php } ?>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Activities','<?= htmlspecialchars($activityBackUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                Activity Log
            </button>
            <button type="button" role="tab" aria-pressed="true"
                onclick="load_content('Login &amp; Sessions','<?= htmlspecialchars($sessionsSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h11.5A2.25 2.25 0 0 1 18 4.25v8.5A2.25 2.25 0 0 1 15.75 15h-3.105a3.501 3.501 0 0 0 1.1 1.677A.75.75 0 0 1 13.26 18H6.74a.75.75 0 0 1-.484-1.323A3.501 3.501 0 0 0 7.355 15H4.25A2.25 2.25 0 0 1 2 12.75v-8.5Zm1.5 0a.75.75 0 0 1 .75-.75h11.5a.75.75 0 0 1 .75.75v7.5a.75.75 0 0 1-.75.75H4.25a.75.75 0 0 1-.75-.75v-7.5Z" clip-rule="evenodd"/></svg>
                Login &amp; Sessions
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon ls-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#lsFilterOffcanvas" aria-controls="lsFilterOffcanvas" title="Filter" aria-label="Filter sessions">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="ls-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div></div>
                        <div class="ls-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input id="ls-search" type="search" placeholder="Search browser, device, OS or IP" aria-label="Find a session">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="ls-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="ls-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th data-column="client">Browser &amp; Device</th>
                                    <th data-column="ip">Login IP</th>
                                    <th data-column="signedin">Signed in</th>
                                    <th data-column="active">Last active</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="ls-rows"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0" id="ls-page-status" role="status"></p>
                        <label class="sms-per-page">Per page <select id="ls-limit" aria-label="Per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option></select></label>
                        <div class="d-flex align-items-center gap-2" id="ls-pagination">
                            <button class="sms-button" id="ls-prev" type="button" disabled>Previous</button>
                            <button class="sms-button" id="ls-next" type="button" disabled>Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="ls-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="ls-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="ip" checked> Login IP</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="signedin" checked> Signed in</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="active" checked> Last active</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog class="sms-dialog sms-confirm" id="ls-details" aria-labelledby="ls-details-title">
        <header style="display:flex;align-items:center;justify-content:space-between;">
            <h3 id="ls-details-title">Session details</h3>
            <form method="dialog" style="margin:0;"><button type="submit" class="sms-button">Close</button></form>
        </header>
        <div class="sms-dialog-body"><dl class="ls-detail-grid" id="ls-detail-grid"></dl></div>
    </dialog>

    <?php if (empty($pp_demo_mode)) { ?>
    <dialog class="sms-dialog sms-confirm" id="ls-confirm" aria-labelledby="ls-confirm-title">
        <header><h3 id="ls-confirm-title">Sign out session</h3></header>
        <form id="ls-confirm-form">
            <div class="sms-dialog-body">
                <p id="ls-confirm-description" class="mb-3"></p>
                <label class="form-label fw-semibold" for="ls-verification"><?= $sessionUsesOtp ? 'Authenticator code' : 'Current password' ?></label>
                <?php if ($sessionUsesOtp) { ?>
                    <input class="form-control" id="ls-verification" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Enter 6-digit code" required>
                <?php } else { ?>
                    <input class="form-control" id="ls-verification" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                <?php } ?>
                <p class="text-danger mt-2 mb-0" id="ls-confirm-error" role="alert" hidden></p>
            </div>
            <footer>
                <button class="sms-button" id="ls-confirm-cancel" type="button">Cancel</button>
                <button class="sms-button danger" id="ls-confirm-submit" type="submit">Sign out</button>
            </footer>
        </form>
    </dialog>
    <?php } ?>
</section>

<div class="offcanvas offcanvas-end" tabindex="-1" id="lsFilterOffcanvas" aria-labelledby="lsFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="lsFilterLabel" style="font-size:16px;font-weight:600;">Filter Sessions</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label" for="ls-status">Status</label>
            <select class="form-select" id="ls-status">
                <option value="">All statuses</option>
                <option value="signed-in">Signed in</option>
                <option value="pending">Verification pending</option>
                <option value="ended">Ended</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="ls-start">Signed in from</label>
            <input class="form-control" id="ls-start" type="date">
        </div>
        <div class="mb-3">
            <label class="form-label" for="ls-end">Signed in through</label>
            <input class="form-control" id="ls-end" type="date">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" id="ls-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="ls-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<script data-cfasync="false">
(() => {
    const wrap = document.getElementById('login-sessions-wrap');
    if (!wrap) return;
    const field = id => document.getElementById('ls-' + id);
    const rows = field('rows');
    const notice = field('notice');
    const signOutOthers = field('sign-out-others');
    const confirmation = field('confirm');
    const labels = {'signed-in': 'Signed in', pending: 'Verification pending', ended: 'Ended'};
    let page = 1, pageCount = 1, listRequest = null, debounce = null, target = null;

    function node(tag, content, className) {
        const el = document.createElement(tag);
        el.textContent = content ?? '';
        if (className) el.className = className;
        return el;
    }
    function button(text, className, click) {
        const el = node('button', text, className);
        el.type = 'button';
        el.addEventListener('click', click);
        return el;
    }
    function deviceIconSvg(device) {
        const isMobile = /mobile|phone|android|iphone/i.test(device || '');
        return isMobile
            ? '<svg viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 18h.01"/></svg>'
            : '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>';
    }
    function updateFilterBadge() {
        let c = 0;
        if (field('status').value) c++;
        if (field('start').value) c++;
        if (field('end').value) c++;
        const b = field('filter-count');
        if (b) { b.textContent = String(c); b.classList.toggle('has-active', c > 0); }
    }
    function noticeText(message, ok) {
        notice.className = ok ? 'is-ok' : 'is-err';
        notice.textContent = message;
        notice.hidden = false;
    }
    function request(data) {
        return $.ajax({
            method: 'POST', url: wrap.dataset.endpoint, dataType: 'json',
            data: {csrf_token: $('input[name="csrf_token_default"]').val(), ...data}
        }).done(res => {
            if (res?.csrf_token) $('input[name="csrf_token"], input[name="csrf_token_default"]').val(res.csrf_token);
        });
    }
    function showDetails(session) {
        const grid = field('detail-grid');
        grid.replaceChildren();
        for (const [label, value] of [
            ['Browser', session.browser], ['Device', session.device], ['Operating system', session.os],
            ['Login IP', (session.ip || 'Not recorded') + (session.local ? ' · Local device' : '')],
            ['Signed in', session.signed_in], ['Last active', session.last_active],
            ['Status', labels[session.status]], ['Current session', session.current ? 'This device' : 'Other device'],
        ]) grid.append(node('dt', label), node('dd', value || 'Not recorded'));
        field('details').showModal();
    }
    function confirmSignOut(session) {
        target = session ? session.id : 'other';
        field('confirm-title').textContent = session ? 'Sign out this session?' : 'Sign out other sessions?';
        field('confirm-description').textContent = session
            ? (session.browser || 'This browser') + ' will need to sign in again.'
            : 'All your other active sessions will end immediately. This device stays signed in.';
        field('verification').value = '';
        field('confirm-error').hidden = true;
        confirmation.showModal();
    }
    function empty(title, text) {
        const row = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.innerHTML = '<div class="sms-empty"><strong>' + title + '</strong><p class="m-0">' + (text || '') + '</p></div>';
        row.append(td);
        rows.replaceChildren(row);
    }
    function render(result) {
        page = result.page;
        pageCount = result.pages;
        field('summary').textContent = result.active + (result.active === 1 ? ' active session' : ' active sessions') + ' · ' + result.timezone;
        if (signOutOthers) signOutOthers.disabled = !result.others;
        rows.replaceChildren();

        for (const session of result.sessions) {
            const row = document.createElement('tr');

            const clientTd = document.createElement('td');
            clientTd.dataset.column = 'client';
            const clientBox = node('div', '', 'ls-client-cell');
            const iconBox = node('span', '', 'ls-dev-icon' + (session.current ? ' is-current' : ''));
            iconBox.innerHTML = deviceIconSvg(session.device);
            const meta = document.createElement('div');
            const title = node('div', '', 'ls-name');
            title.append(node('span', session.browser || 'Unknown browser'));
            if (session.current) title.append(node('span', 'This device', 'ls-pill current'));
            meta.append(title, node('div', [session.device, session.os].filter(Boolean).join(' · ') || 'Unknown device', 'ls-muted'));
            clientBox.append(iconBox, meta);
            clientTd.append(clientBox);

            const ipTd = document.createElement('td');
            ipTd.dataset.column = 'ip';
            ipTd.append(node('span', session.ip || 'Not recorded', 'ls-ip-code'));
            if (session.local) ipTd.append(node('div', 'Local device', 'ls-muted mt-1'));

            const signedInTd = node('td', session.signed_in || 'Not recorded', 'ls-time');
            signedInTd.dataset.column = 'signedin';
            const lastActiveTd = node('td', session.last_active || 'Not recorded', session.last_active ? 'ls-time' : 'ls-muted');
            lastActiveTd.dataset.column = 'active';

            const badgeTd = document.createElement('td');
            badgeTd.dataset.column = 'status';
            badgeTd.append(node('span', labels[session.status] || session.status, 'ls-pill ' + session.status));

            const actionsTd = document.createElement('td');
            actionsTd.className = 'sms-action-cell';
            const group = node('div', '', 'sms-inline-actions');
            group.append(button('Details', 'sms-link', () => showDetails(session)));
            if (confirmation && !session.current && session.status !== 'ended') {
                group.append(button('Sign out', 'sms-link danger', () => confirmSignOut(session)));
            }
            actionsTd.append(group);

            row.append(clientTd, ipTd, signedInTd, lastActiveTd, badgeTd, actionsTd);
            rows.append(row);
        }

        if (!result.sessions.length) empty('No matching sessions', 'Try adjusting your search or filter drawer.');
        field('page-status').textContent = result.total ? 'Page ' + page + ' of ' + pageCount + ' · ' + result.total + ' sessions' : '0 sessions';
        field('prev').disabled = page <= 1;
        field('next').disabled = page >= pageCount;
    }
    function load() {
        updateFilterBadge();
        if (listRequest) listRequest.abort();
        if (field('start').value && field('end').value && field('start').value > field('end').value) {
            empty('Invalid date range', 'The end date must be on or after the start date.');
            field('page-status').textContent = '';
            field('prev').disabled = field('next').disabled = true;
            return;
        }
        field('page-status').textContent = 'Loading sessions…';
        field('prev').disabled = field('next').disabled = true;
        listRequest = request({
            action: 'activities-list', page, limit: field('limit').value, search: field('search').value,
            session_status: field('status').value, start: field('start').value, end: field('end').value
        }).done(res => {
            if (!wrap.isConnected) return;
            if (res.status === 'true') render(res);
            else { empty('Unable to load sessions', res.message || 'Please try again.'); field('page-status').textContent = ''; }
        }).fail((_, status) => {
            if (status === 'abort' || !wrap.isConnected) return;
            empty('Unable to load sessions', 'Please try again.'); field('page-status').textContent = '';
        });
    }

    const colBtn = field('columns-btn');
    const colMenu = field('columns-menu');
    if (colBtn && colMenu) {
        colBtn.addEventListener('click', e => {
            e.stopPropagation();
            const isHidden = colMenu.hidden;
            colMenu.hidden = !isHidden;
            colBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            if (isHidden) {
                const r = colBtn.getBoundingClientRect();
                colMenu.style.position = 'fixed';
                colMenu.style.top = (r.bottom + 6) + 'px';
                colMenu.style.right = (window.innerWidth - r.right) + 'px';
            }
        });
        jQuery(document).off('click.ppColMenu').on('click.ppColMenu', e => {
            if (!colMenu.hidden && !colMenu.contains(e.target) && e.target !== colBtn) {
                colMenu.hidden = true;
                colBtn.setAttribute('aria-expanded', 'false');
            }
        });
        colMenu.querySelectorAll('[data-col-toggle]').forEach(cb => {
            cb.addEventListener('change', () => wrap.classList.toggle('ls-hide-' + cb.dataset.colToggle, !cb.checked));
        });
        field('columns-reset').addEventListener('click', () => {
            colMenu.querySelectorAll('[data-col-toggle]').forEach(cb => {
                cb.checked = true;
                wrap.classList.remove('ls-hide-' + cb.dataset.colToggle);
            });
        });
    }

    const reload = () => { clearTimeout(debounce); page = 1; load(); };
    field('search').addEventListener('input', () => { clearTimeout(debounce); debounce = setTimeout(reload, 220); });
    field('limit').addEventListener('change', reload);
    field('apply-filters').addEventListener('click', reload);
    field('reset-filters').addEventListener('click', () => {
        field('status').value = '';
        field('start').value = '';
        field('end').value = '';
        reload();
    });
    field('prev').addEventListener('click', () => { if (page > 1) { page--; load(); } });
    field('next').addEventListener('click', () => { if (page < pageCount) { page++; load(); } });

    const detailsDlg = field('details');
    if (detailsDlg) detailsDlg.addEventListener('click', e => { if (e.target === detailsDlg) detailsDlg.close(); });

    if (confirmation) {
        signOutOthers.addEventListener('click', () => confirmSignOut(null));
        const submit = field('confirm-submit');
        const cancel = field('confirm-cancel');
        const verification = field('verification');
        const confirmationError = field('confirm-error');
        cancel.addEventListener('click', () => confirmation.close());
        confirmation.addEventListener('click', e => { if (e.target === confirmation && !submit.disabled) confirmation.close(); });
        confirmation.addEventListener('cancel', e => { if (submit.disabled) e.preventDefault(); });
        confirmation.addEventListener('close', () => { verification.value = ''; });
        field('confirm-form').addEventListener('submit', e => {
            e.preventDefault();
            if (submit.disabled) return;
            submit.disabled = cancel.disabled = true;
            confirmationError.hidden = true;
            const error = msg => { confirmationError.textContent = msg; confirmationError.hidden = false; };
            request({action: 'activities-sign-out-session', session: target, 'my-two-step-verify-code': verification.value})
                .done(res => {
                    verification.value = '';
                    if (!wrap.isConnected) return;
                    if (res.status === 'true') { confirmation.close(); noticeText(res.message, true); load(); }
                    else error(res.message || 'Could not sign out this session.');
                }).fail(() => {
                    verification.value = '';
                    if (wrap.isConnected) error('Could not sign out this session. Try again.');
                }).always(() => { submit.disabled = cancel.disabled = false; });
        });
    }
    empty('Loading sessions…', '');
    load();
})();
</script>
