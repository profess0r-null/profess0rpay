<?php
if (!defined('Profess0rPay_INIT') || empty($global_user_login)) {
    http_response_code(403);
    exit('Access denied.');
}

$auditEndpoint    = $site_url . $path_admin . '/dashboard';
$auditSelfUrl     = $site_url . $path_admin . '/activities';
$auditSessionsUrl = $site_url . $path_admin . '/activities?view=sessions';
$auditCategories  = array_values(array_unique(array_column(PP_ADMIN_AUDIT_ACTIONS, 0)));
sort($auditCategories);
?>
<style>
<?php
$aaStyles = file_get_contents(__DIR__ . '/sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#admin-activity-wrap', '#aa-status', '#aa-pagination', '#aa-filter-count'],
    $aaStyles
);
?>
#admin-activity-wrap{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#admin-activity-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
#admin-activity-wrap .sms-panel{width:100%;flex:1 1 auto}
#admin-activity-wrap .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#admin-activity-wrap .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#admin-activity-wrap .aa-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#admin-activity-wrap .aa-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#admin-activity-wrap #aa-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#admin-activity-wrap #aa-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#admin-activity-wrap table{width:100%;margin:0;min-width:0}
#admin-activity-wrap table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 14px}
#admin-activity-wrap table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 14px}
#admin-activity-wrap table tbody tr{height:auto}
#admin-activity-wrap .sms-search input{box-shadow:none}
#admin-activity-wrap .sms-columns-menu{z-index:1060}
#admin-activity-wrap .sms-footer{border-radius:0 0 12px 12px}

.aa-scope-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;background:#f4f4f5;border:1px solid #e4e4e7;color:#52525b;font-size:12.5px;font-weight:500}
.aa-scope-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:#2563eb}

#admin-activity-wrap .aa-event-title{font-weight:600;color:var(--tblr-body-color,#09090b);font-size:14.5px}
#admin-activity-wrap .aa-cat-tag{display:inline-flex;align-items:center;margin-top:3px;padding:1px 7px;border-radius:6px;background:#f4f4f5;color:#52525b;font-size:12px;font-weight:500}
#admin-activity-wrap .aa-actor-cell{display:flex;align-items:center;gap:10px}
#admin-activity-wrap .aa-avatar{width:32px;height:32px;border-radius:9px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none;text-transform:uppercase}
#admin-activity-wrap .aa-actor-name{font-weight:600;color:var(--tblr-body-color,#09090b);font-size:14.5px;line-height:1.3}
#admin-activity-wrap .aa-actor-role{font-size:12.5px;color:#71717a;text-transform:capitalize}
#admin-activity-wrap .aa-target-code{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#fafafa;border:1px solid #e4e4e7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;color:#3f3f46;word-break:break-all}
#admin-activity-wrap .aa-time{white-space:nowrap;font-size:13.5px;color:#52525b;font-variant-numeric:tabular-nums}
#admin-activity-wrap .aa-outcome{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;font-size:12.5px;font-weight:600;white-space:nowrap;border:1px solid transparent}
#admin-activity-wrap .aa-outcome::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#admin-activity-wrap .aa-completed{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#admin-activity-wrap .aa-partial{background:#fffbeb;border-color:#fde68a;color:#92400e}
#admin-activity-wrap .aa-failed{background:#fff1f2;border-color:#fecdd3;color:#be123c}

#admin-activity-wrap.aa-hide-actor [data-column="actor"],
#admin-activity-wrap.aa-hide-brand [data-column="brand"],
#admin-activity-wrap.aa-hide-target [data-column="target"],
#admin-activity-wrap.aa-hide-time [data-column="time"],
#admin-activity-wrap.aa-hide-result [data-column="result"]{display:none}

[data-bs-theme="dark"] .aa-scope-pill{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #admin-activity-wrap table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #admin-activity-wrap .aa-cat-tag,
[data-bs-theme="dark"] #admin-activity-wrap .aa-target-code{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #admin-activity-wrap .aa-avatar{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #admin-activity-wrap .aa-completed{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #admin-activity-wrap .aa-partial{background:rgba(245,158,11,.14);border-color:rgba(251,191,36,.3);color:#fbbf24}
[data-bs-theme="dark"] #admin-activity-wrap .aa-failed{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Activities</span></div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="page-title mb-0" id="aa-title">Activities</h2>
                    <span class="aa-scope-pill" id="aa-scope" aria-live="polite">Loading…</span>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="page-body" id="admin-activity-wrap" aria-labelledby="aa-title"
    data-endpoint="<?= htmlspecialchars($auditEndpoint, ENT_QUOTES, 'UTF-8') ?>">
    <div class="container-xl" id="admin-activity">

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
            <button type="button" role="tab" aria-pressed="true"
                onclick="load_content('Activities','<?= htmlspecialchars($auditSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                Activity Log
            </button>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Login &amp; Sessions','<?= htmlspecialchars($auditSessionsUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h11.5A2.25 2.25 0 0 1 18 4.25v8.5A2.25 2.25 0 0 1 15.75 15h-3.105a3.501 3.501 0 0 0 1.1 1.677A.75.75 0 0 1 13.26 18H6.74a.75.75 0 0 1-.484-1.323A3.501 3.501 0 0 0 7.355 15H4.25A2.25 2.25 0 0 1 2 12.75v-8.5Zm1.5 0a.75.75 0 0 1 .75-.75h11.5a.75.75 0 0 1 .75.75v7.5a.75.75 0 0 1-.75.75H4.25a.75.75 0 0 1-.75-.75v-7.5Z" clip-rule="evenodd"/></svg>
                Login &amp; Sessions
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon aa-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#aaFilterOffcanvas" aria-controls="aaFilterOffcanvas" title="Filter" aria-label="Filter activities">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="aa-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div></div>
                        <div class="aa-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" id="aa-search" placeholder="Search action, actor, brand or ID" aria-label="Search activity">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="aa-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="aa-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th data-column="activity">Activity</th>
                                    <th data-column="actor">Actor</th>
                                    <th data-column="brand">Brand</th>
                                    <th data-column="target">Target</th>
                                    <th data-column="time">Time</th>
                                    <th data-column="result" style="text-align:right;padding-right:18px;">Result</th>
                                </tr>
                            </thead>
                            <tbody id="aa-rows"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0" id="aa-status" role="status"></p>
                        <div class="d-flex align-items-center gap-2" id="aa-pagination">
                            <button type="button" class="sms-button" id="aa-prev" disabled>Previous</button>
                            <button type="button" class="sms-button" id="aa-next" disabled>Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="aa-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="aa-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="actor" checked> Actor</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="brand" checked> Brand</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="target" checked> Target</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="time" checked> Time</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="result" checked> Result</label>
        </div>
    </div>
</section>

<div class="offcanvas offcanvas-end" tabindex="-1" id="aaFilterOffcanvas" aria-labelledby="aaFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="aaFilterLabel" style="font-size:16px;font-weight:600;">Filter Activities</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label" for="aa-category">Category</label>
            <select class="form-select" id="aa-category">
                <option value="">All categories</option>
                <?php foreach ($auditCategories as $auditCategory):
                    $safeCategory = htmlspecialchars($auditCategory, ENT_QUOTES, 'UTF-8'); ?>
                    <option value="<?= $safeCategory ?>"><?= $safeCategory ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="aa-from">From</label>
            <input class="form-control" type="date" id="aa-from">
        </div>
        <div class="mb-3">
            <label class="form-label" for="aa-through">Through</label>
            <input class="form-control" type="date" id="aa-through">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" id="aa-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="aa-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<script data-cfasync="false">
(() => {
    const wrap = document.getElementById('admin-activity-wrap');
    if (!wrap) return;
    const field = id => document.getElementById('aa-' + id);
    const rows = field('rows');
    const previous = field('prev');
    const next = field('next');
    const status = field('status');
    const outcomes = {completed: 'Completed', partial: 'Partial', failed: 'Failed'};
    let page = 1, pages = 1, timer, pending;

    function node(tag, content, className) {
        const el = document.createElement(tag);
        el.textContent = content || '';
        if (className) el.className = className;
        return el;
    }
    function initials(name) { return (String(name || '?').trim().slice(0, 2) || '?').toUpperCase(); }
    function updateFilterBadge() {
        let c = 0;
        if (field('category').value) c++;
        if (field('from').value) c++;
        if (field('through').value) c++;
        const b = field('filter-count');
        if (b) { b.textContent = String(c); b.classList.toggle('has-active', c > 0); }
    }
    function empty(title, message) {
        const row = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 6;
        td.innerHTML = '<div class="sms-empty"><strong>' + title + '</strong><p class="m-0">' + (message || '') + '</p></div>';
        row.append(td);
        rows.replaceChildren(row);
    }
    function render(result) {
        page = result.page;
        pages = result.pages;
        field('scope').textContent = result.scope + ' · ' + result.timezone;
        rows.replaceChildren();
        for (const item of result.items) {
            const row = document.createElement('tr');

            const eventTd = document.createElement('td');
            eventTd.dataset.column = 'activity';
            eventTd.append(node('div', item.event, 'aa-event-title'));
            if (item.category) eventTd.append(node('span', item.category, 'aa-cat-tag'));

            const actorTd = document.createElement('td');
            actorTd.dataset.column = 'actor';
            const actorName = item.actor_name || item.actor_id || 'System';
            const actorBox = node('div', '', 'aa-actor-cell');
            const actorMeta = document.createElement('div');
            actorMeta.append(node('div', actorName, 'aa-actor-name'), node('div', item.actor_role || 'Admin', 'aa-actor-role'));
            actorBox.append(node('span', initials(actorName), 'aa-avatar'), actorMeta);
            actorTd.append(actorBox);

            const brandTd = node('td', item.brand_name || item.brand_id || '—');
            brandTd.dataset.column = 'brand';

            const targetTd = document.createElement('td');
            targetTd.dataset.column = 'target';
            if (item.target) targetTd.append(node('span', item.target, 'aa-target-code'));
            else targetTd.append(node('span', '—', 'text-muted'));

            const timeTd = node('td', item.time, 'aa-time');
            timeTd.dataset.column = 'time';

            const resultTd = document.createElement('td');
            resultTd.dataset.column = 'result';
            resultTd.style.textAlign = 'right';
            resultTd.style.paddingRight = '18px';
            const outcome = Object.hasOwn(outcomes, item.outcome) ? item.outcome : 'failed';
            resultTd.append(node('span', outcomes[outcome], 'aa-outcome aa-' + outcome));

            row.append(eventTd, actorTd, brandTd, targetTd, timeTd, resultTd);
            rows.append(row);
        }
        if (!result.items.length) {
            const filtered = field('search').value || field('category').value || field('from').value || field('through').value;
            empty(filtered ? 'No matching activity' : 'No activity yet', filtered ? 'Try adjusting your search or filter drawer.' : 'New admin activity will appear here.');
        }
        status.textContent = result.total ? 'Page ' + page + ' of ' + pages + ' · ' + result.total + ' events' : '0 events';
        previous.disabled = page <= 1;
        next.disabled = page >= pages;
    }
    function load() {
        updateFilterBadge();
        pending?.abort();
        previous.disabled = next.disabled = true;
        if (field('from').value && field('through').value && field('from').value > field('through').value) {
            empty('Invalid date range', 'The end date must be on or after the start date.');
            status.textContent = '';
            return;
        }
        status.textContent = 'Loading activity…';
        pending = $.ajax({
            url: wrap.dataset.endpoint, method: 'POST', dataType: 'json',
            data: {
                action: 'admin-audit-list',
                csrf_token: $('input[name="csrf_token_default"]').val(),
                page,
                search: field('search').value,
                category: field('category').value,
                from: field('from').value,
                through: field('through').value,
            },
        }).done(result => {
            if (result.csrf_token) $('input[name="csrf_token"], input[name="csrf_token_default"]').val(result.csrf_token);
            if (!wrap.isConnected) return;
            if (result.status === 'true') render(result);
            else { empty('Unable to load activities', result.message || 'Please try again.'); status.textContent = ''; }
        }).fail((_, error) => {
            if (error === 'abort' || !wrap.isConnected) return;
            empty('Unable to load activities', 'Please try again.'); status.textContent = '';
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
            cb.addEventListener('change', () => wrap.classList.toggle('aa-hide-' + cb.dataset.colToggle, !cb.checked));
        });
        field('columns-reset').addEventListener('click', () => {
            colMenu.querySelectorAll('[data-col-toggle]').forEach(cb => {
                cb.checked = true;
                wrap.classList.remove('aa-hide-' + cb.dataset.colToggle);
            });
        });
    }

    const restart = () => { clearTimeout(timer); page = 1; load(); };
    field('search').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(restart, 220); });
    field('apply-filters').addEventListener('click', restart);
    field('reset-filters').addEventListener('click', () => {
        field('category').value = '';
        field('from').value = '';
        field('through').value = '';
        restart();
    });
    previous.addEventListener('click', () => { if (page > 1) { page--; load(); } });
    next.addEventListener('click', () => { if (page < pages) { page++; load(); } });
    empty('Loading activity…', '');
    load();
})();
</script>
