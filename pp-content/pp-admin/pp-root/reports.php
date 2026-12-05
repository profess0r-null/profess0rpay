<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'reports', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action.');
    }
?>
<style>
    #reports-workspace {
        --rp-blue: #2563eb;
        --rp-hover: #1d4ed8;
        --rp-accent: #2563eb;
        --rp-soft-blue: #eff6ff;
        --rp-blue-border: #bfdbfe;
        --rp-ink: #09090b;
        --rp-muted: #71717a;
        --rp-line: #e4e4e7;
        --rp-surface: #fff;
        --rp-soft: #fafafa;
        --rp-green: #059669;
        --rp-amber: #b45309;
        --rp-red: #dc2626;
        color: var(--rp-ink);
        font-variant-numeric: tabular-nums;
    }
    [data-bs-theme="dark"] #reports-workspace {
        --rp-accent: #60a5fa;
        --rp-soft-blue: rgba(37,99,235,.16);
        --rp-blue-border: #1e40af;
        --rp-ink: #f4f4f5;
        --rp-muted: #a1a1aa;
        --rp-line: #27272a;
        --rp-surface: #18181b;
        --rp-soft: #111114;
        --rp-green: #34d399;
        --rp-amber: #fbbf24;
        --rp-red: #f87171;
    }
    #reports-workspace [hidden] { display: none !important; }
    #reports-workspace .rp-header, #reports-workspace .rp-filters,
    #reports-workspace .rp-panel-header, #reports-workspace .rp-panel-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    #reports-workspace .rp-header { margin-bottom: 20px; }
    #reports-workspace h2 { font-size: 28px; line-height: 1.15; margin: 0; }
    #reports-workspace h3 { font-size: 16px; line-height: 1.3; margin: 0; }
    #reports-workspace p { margin: 0; }
    #reports-workspace .rp-surface {
        background: var(--rp-surface);
        border: 1px solid var(--rp-line);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    #reports-workspace .rp-filters { padding: 14px 16px; margin-bottom: 16px; }
    #reports-workspace .rp-filter-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    #reports-workspace .rp-muted { color: var(--rp-muted); font-size: 13px; }
    #reports-workspace .rp-label { display: block; color: var(--rp-muted); font-size: 13px; margin-bottom: 4px; }
    #reports-workspace .rp-control, #reports-workspace .rp-button {
        min-height: 36px;
        border: 1px solid var(--rp-line);
        border-radius: 8px;
        background-color: var(--rp-surface);
        color: var(--rp-ink);
        font: inherit;
        font-size: 13px;
    }
    #reports-workspace .rp-control { width: auto; }
    #reports-workspace .rp-button { padding: 6px 12px; font-weight: 600; }
    #reports-workspace .rp-button:hover:enabled { background: var(--rp-soft); border-color: var(--rp-muted); }
    #reports-workspace .rp-primary { background: var(--rp-blue); color: #fff; border-color: var(--rp-blue); }
    #reports-workspace .rp-primary:hover:enabled { background: var(--rp-hover); border-color: var(--rp-hover); }
    #reports-workspace .rp-button:disabled { opacity: .56; }
    #reports-workspace :is(button, select, input, summary):focus-visible {
        outline: 2px solid var(--rp-accent);
        outline-offset: 2px;
        box-shadow: 0 0 0 3px rgba(37,99,235,.14);
    }
    #reports-workspace .rp-kpis { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 14px; }
    #reports-workspace .rp-kpi { padding: 16px; }
    #reports-workspace .rp-kpi:first-child { border-color: var(--rp-blue-border); }
    #reports-workspace .rp-value { font-size: clamp(21px, 2vw, 29px); font-weight: 680; line-height: 1.25; margin-bottom: 6px; overflow-wrap: anywhere; }
    #reports-workspace .rp-kpi:first-child .rp-value { color: var(--rp-accent); }
    #reports-workspace [data-trend="up"] { color: var(--rp-green); }
    #reports-workspace [data-trend="down"] { color: var(--rp-red); }
    #reports-workspace .rp-grid { display: grid; grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr); gap: 14px; margin-top: 14px; align-items: start; }
    #reports-workspace .rp-panel-header, #reports-workspace .rp-panel-footer { padding: 15px 16px; }
    #reports-workspace .rp-panel-header { border-bottom: 1px solid var(--rp-line); }
    #reports-workspace .rp-panel-footer { border-top: 1px solid var(--rp-line); }
    #reports-workspace .rp-chart-scroll { overflow-x: auto; padding: 14px 16px 12px; }
    #reports-workspace .rp-chart { display: flex; align-items: stretch; gap: 4px; min-width: max(100%, var(--rp-chart-width, 0px)); }
    #reports-workspace .rp-column { flex: 1; min-width: 16px; display: grid; grid-template-rows: 146px 20px; gap: 8px; }
    #reports-workspace .rp-track { display: flex; align-items: end; justify-content: center; background: var(--rp-soft); border-radius: 4px; border-bottom: 1px solid var(--rp-line); }
    #reports-workspace .rp-bar { width: min(74%, 42px); height: var(--rp-bar-height); border-radius: 4px 4px 0 0; background: var(--rp-accent); }
    #reports-workspace .rp-axis-label { text-align: center; color: var(--rp-muted); font-size: 11px; white-space: nowrap; }
    #reports-workspace .rp-status-list { list-style: none; padding: 4px 16px; margin: 0; }
    #reports-workspace .rp-status-row { display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 5px 12px; padding: 11px 0; }
    #reports-workspace .rp-status-row + .rp-status-row { border-top: 1px solid var(--rp-line); }
    #reports-workspace .rp-status-name { display: inline-flex; align-items: center; gap: 7px; font-weight: 600; font-size: 13px; }
    #reports-workspace .rp-status-name::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: var(--rp-status-color, var(--rp-muted)); }
    #reports-workspace .rp-status-track { grid-column: 1 / -1; height: 4px; border-radius: 4px; background: var(--rp-soft); overflow: hidden; }
    #reports-workspace .rp-status-fill { display: block; height: 100%; border-radius: inherit; background: var(--rp-status-color, var(--rp-muted)); }
    #reports-workspace [data-status="completed"] { --rp-status-color: var(--rp-green); }
    #reports-workspace [data-status="pending"] { --rp-status-color: var(--rp-amber); }
    #reports-workspace [data-status="refunded"] { --rp-status-color: var(--rp-accent); }
    #reports-workspace [data-status="canceled"], #reports-workspace [data-status="failed"] { --rp-status-color: var(--rp-red); }
    #reports-workspace .rp-empty { padding: 28px 16px; text-align: center; }
    #reports-workspace .rp-alert { padding: 12px 16px; margin-bottom: 14px; border: 1px solid var(--rp-blue-border); border-radius: 8px; background: var(--rp-soft-blue); }
    #reports-workspace #rp-error { color: var(--rp-red); }
    #reports-workspace .rp-details summary { cursor: pointer; color: var(--rp-accent); font-weight: 600; font-size: 13px; padding: 12px 16px; border-top: 1px solid var(--rp-line); }
    #reports-workspace .rp-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    #reports-workspace .rp-table th, #reports-workspace .rp-table td { padding: 9px 16px; border-top: 1px solid var(--rp-line); text-align: right; }
    #reports-workspace .rp-table th:first-child, #reports-workspace .rp-table td:first-child { text-align: left; }
    #reports-workspace .rp-table th { background: var(--rp-soft); }
    #reports-workspace #rp-custom { background: var(--rp-surface); color: var(--rp-ink); }
    #reports-workspace #rp-custom .rp-control { width: 100%; }
    @media (max-width: 1100px) {
        #reports-workspace .rp-kpis { grid-template-columns: repeat(2, minmax(0,1fr)); }
    }
    @media (max-width: 800px) {
        #reports-workspace .rp-grid { grid-template-columns: minmax(0,1fr); }
    }
    @media (max-width: 400px) {
        #reports-workspace .rp-kpis { grid-template-columns: minmax(0,1fr); }
    }
</style>

<section class="page-body" id="reports-workspace"
         data-endpoint="<?= htmlspecialchars($site_url.$path_admin.'/dashboard', ENT_QUOTES, 'UTF-8') ?>"
         data-currency-symbol="<?= htmlspecialchars($global_brand_currency_symbol, ENT_QUOTES, 'UTF-8') ?>"
         data-brand-name="<?= htmlspecialchars($global_response_brand['response'][0]['identify_name'] ?? 'Profess0rPay', ENT_QUOTES, 'UTF-8') ?>"
         aria-labelledby="rp-heading">
    <div class="container-xl">
        <header class="rp-header">
            <div>
                <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Reports</span></div>
                <h2 id="rp-heading">Reports</h2>
            </div>
            <div style="display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button type="button" class="rp-button" id="rp-export-pdf" disabled style="display:inline-flex;align-items:center;gap:6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    Export PDF
                </button>
                <button type="button" class="rp-button rp-primary" id="rp-export" disabled>Download CSV</button>
            </div>
        </header>

        <div class="rp-surface rp-filters">
            <div>
                <span class="rp-label">Reporting period</span>
                <strong id="rp-period">—</strong>
            </div>
            <div class="rp-filter-group">
                <select class="form-select rp-control" id="report-date" aria-label="Report date range">
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="this_week">This week</option>
                    <option value="last_week">Last week</option>
                    <option value="this_month">This month</option>
                    <option value="last_month">Last month</option>
                    <option value="this_year" selected>This year</option>
                    <option value="previous_year">Previous year</option>
                    <option value="custom" hidden>Custom range</option>
                </select>
                <button type="button" class="rp-button" id="rp-custom-button" data-bs-toggle="offcanvas" data-bs-target="#rp-custom" aria-controls="rp-custom">Custom range</button>
            </div>
        </div>

        <p id="rp-loading" class="rp-alert" role="status" hidden>Loading report…</p>
        <div id="rp-error" class="rp-alert" role="alert" hidden>
            <span id="rp-error-message"></span>
            <button type="button" class="rp-button ms-2" id="rp-retry">Retry</button>
        </div>

        <div id="rp-results" hidden>
            <p id="rp-currency-warning" class="rp-alert" role="status" hidden></p>
            <div class="rp-kpis">
                <div class="rp-surface rp-kpi">
                    <span class="rp-label">Revenue</span>
                    <p class="rp-value" id="rp-revenue">—</p>
                    <p class="rp-muted" id="rp-completed">—</p>
                </div>
                <div class="rp-surface rp-kpi">
                    <span class="rp-label">Transactions</span>
                    <p class="rp-value" id="rp-total">—</p>
                    <p class="rp-muted" id="rp-pending">—</p>
                </div>
                <div class="rp-surface rp-kpi">
                    <span class="rp-label">Success rate</span>
                    <p class="rp-value" id="rp-success">—</p>
                    <p class="rp-muted" id="rp-comparison">—</p>
                </div>
                <div class="rp-surface rp-kpi">
                    <span class="rp-label">Average payment</span>
                    <p class="rp-value" id="rp-average">—</p>
                    <p class="rp-muted">Completed payments</p>
                </div>
            </div>

            <div class="rp-grid">
                <section class="rp-surface" aria-labelledby="rp-revenue-heading">
                    <div class="rp-panel-header">
                        <div>
                            <h3 id="rp-revenue-heading">Revenue trend</h3>
                            <p class="rp-muted" id="rp-grouping"></p>
                        </div>
                        <strong id="rp-chart-total"></strong>
                    </div>
                    <div id="rp-chart-panel" class="rp-chart-scroll" role="region" aria-label="Scrollable revenue chart" tabindex="0">
                        <div id="rp-chart" class="rp-chart" aria-hidden="true"></div>
                    </div>
                    <p class="rp-empty rp-muted" id="rp-chart-empty" hidden></p>
                    <details class="rp-details" id="rp-details" hidden>
                        <summary>View revenue data</summary>
                        <table class="rp-table">
                            <thead><tr><th scope="col">Period</th><th scope="col">Revenue</th><th scope="col">Completed</th></tr></thead>
                            <tbody id="rp-trend-rows"></tbody>
                        </table>
                    </details>
                </section>

                <section class="rp-surface" aria-labelledby="rp-status-heading">
                    <div class="rp-panel-header">
                        <div>
                            <h3 id="rp-status-heading">Payment status</h3>
                            <p class="rp-muted">Share of transactions in this period</p>
                        </div>
                    </div>
                    <ul class="rp-status-list" id="rp-statuses"></ul>
                    <p class="rp-empty rp-muted" id="rp-status-empty" hidden>No transactions in this period.</p>
                    <p class="rp-panel-footer rp-muted">Initiated and expired payments are excluded.</p>
                </section>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="rp-custom" aria-labelledby="rp-custom-heading">
        <div class="offcanvas-header">
            <h3 class="offcanvas-title" id="rp-custom-heading">Custom date range</h3>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <form id="rp-custom-form"><p class="rp-muted mb-3">With only a start date, the report runs through today. With only an end date, it covers that day.</p>
                <label class="form-label" for="rp-start">Start date</label>
                <input type="date" id="rp-start" class="form-control rp-control">
                <label class="form-label mt-3" for="rp-end">End date</label>
                <input type="date" id="rp-end" class="form-control rp-control">
                <div class="rp-filter-group mt-4">
                    <button type="submit" class="rp-button rp-primary">Apply range</button>
                    <button type="button" class="rp-button" data-bs-dismiss="offcanvas">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</section>

<script data-cfasync="false">
(() => {
    const root = document.getElementById('reports-workspace');
    const field = name => root.querySelector('#' + name);
    const display = (name, value) => { field(name).textContent = value; };
    const preset = field('report-date');
    const start = field('rp-start');
    const end = field('rp-end');
    const number = new Intl.NumberFormat('en');
    const money = value => {
        const [whole, fraction = '00'] = String(value).split('.');
        const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        const symbol = root.dataset.currencySymbol;
        return symbol + (/^[A-Z]{3}$/.test(symbol) ? ' ' : '') + grouped + '.' + fraction;
    };
    const statusNames = {
        completed: 'Completed', pending: 'Pending', refunded: 'Refunded',
        canceled: 'Canceled', failed: 'Failed', other: 'Other'
    };
    let report;
    let requestParams;

    function periodLabel(period) {
        if (period.length === 4) return period;
        const date = new Date(period + (period.length === 7 ? '-01' : '') + 'T00:00:00Z');
        const options = period.length === 7 ? {year: 'numeric', month: 'short'} : {month: 'short', day: 'numeric'};
        return date.toLocaleDateString('en', {...options, timeZone: 'UTC'});
    }

    function renderTrend(data) {
        const chart = field('rp-chart');
        const rows = field('rp-trend-rows');
        const hasRevenue = data.buckets.some(bucket => Number(bucket.revenue) !== 0);
        const maximum = data.buckets.reduce((max, bucket) => Math.max(max, Math.abs(Number(bucket.revenue))), 0);
        const axisStep = Math.ceil(data.buckets.length / 8);
        chart.replaceChildren();
        rows.replaceChildren();
        chart.style.setProperty('--rp-chart-width', (data.buckets.length * 19) + 'px');
        data.buckets.forEach((bucket, index) => {
            const label = periodLabel(bucket.period);
            const amount = Number(bucket.revenue);
            const column = document.createElement('div');
            column.className = 'rp-column';
            column.title = label + ' · ' + money(bucket.revenue);
            const track = document.createElement('div');
            track.className = 'rp-track';
            const bar = document.createElement('div');
            bar.className = 'rp-bar';
            bar.style.setProperty('--rp-bar-height', (maximum && amount !== 0 ? Math.max(1, Math.abs(amount) / maximum * 100) : 0) + '%');
            if (amount < 0) bar.style.backgroundColor = 'var(--rp-red)';
            const axis = document.createElement('span');
            axis.className = 'rp-axis-label';
            if (index % axisStep === 0) axis.textContent = label;
            track.append(bar);
            column.append(track, axis);
            chart.append(column);

            const row = rows.insertRow();
            [label, money(bucket.revenue), number.format(bucket.completed)].forEach(value => {
                row.insertCell().textContent = value;
            });
        });
        field('rp-chart-panel').hidden = !hasRevenue;
        field('rp-chart-empty').hidden = hasRevenue;
        display('rp-chart-empty', data.completed ? 'No reportable revenue in this period.' : 'No completed payments in this period.');
        field('rp-details').hidden = !data.completed;
        field('rp-details').open = false;
    }

    function renderStatuses(data) {
        const list = field('rp-statuses');
        list.replaceChildren();
        for (const [key, label] of Object.entries(statusNames)) {
            const count = data.statuses[key];
            if (!data.total || (!count && (key === 'failed' || key === 'other'))) continue;
            const share = count / data.total * 100;
            const row = document.createElement('li');
            row.className = 'rp-status-row';
            row.dataset.status = key;
            const name = document.createElement('span');
            name.className = 'rp-status-name';
            name.textContent = label;
            const value = document.createElement('span');
            value.className = 'rp-muted';
            value.textContent = number.format(count) + ' · ' + share.toFixed(1) + '%';
            const track = document.createElement('span');
            track.className = 'rp-status-track';
            track.setAttribute('aria-hidden', 'true');
            const fill = document.createElement('span');
            fill.className = 'rp-status-fill';
            fill.style.width = share + '%';
            track.append(fill);
            row.append(name, value, track);
            list.append(row);
        }
        field('rp-status-empty').hidden = Boolean(data.total);
    }

    function render(data) {
        display('rp-period', data.date_range);
        display('rp-revenue', money(data.revenue));
        display('rp-completed', number.format(data.completed) + ' completed');
        display('rp-total', number.format(data.total));
        display('rp-pending', number.format(data.statuses.pending) + ' pending');
        display('rp-success', data.total ? data.success_rate + '%' : '—');
        display('rp-average', data.completed > data.missing_rates ? money(data.average) : '—');
        const comparison = field('rp-comparison');
        const comparable = data.total && data.previous_total;
        comparison.dataset.trend = comparable ? data.success_trend : '';
        const direction = {up: '↑ ', down: '↓ ', same: ''};
        comparison.textContent = comparable ? direction[data.success_trend] + 'Previous period: ' + data.prev_success_rate + '%' : 'No period comparison';
        const warning = field('rp-currency-warning');
        warning.hidden = !data.missing_rates;
        warning.textContent = data.missing_rates + ' completed payment(s) were excluded from revenue and average because a currency rate was unavailable.';
        display('rp-grouping', data.grouping + ' completed revenue · ' + data.currency);
        display('rp-chart-total', money(data.revenue));
        renderTrend(data);
        renderStatuses(data);
    }

    function load(params) {
        requestParams = params;
        report = null;
        preset.disabled = true;
        field('rp-custom-button').disabled = true;
        field('rp-export').disabled = true;
        field('rp-export-pdf').disabled = true;
        field('rp-error').hidden = true;
        field('rp-results').hidden = true;
        field('rp-loading').hidden = false;
        display('rp-period', '—');
        $.ajax({
            type: 'POST',
            url: root.dataset.endpoint,
            dataType: 'json',
            data: {action: 'reports', csrf_token: $('input[name="csrf_token_default"]').val(), ...params}
        }).done(data => {
            if (data.csrf_token) {
                document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(input => {
                    input.value = data.csrf_token;
                });
            }
            if (!root.isConnected) return;
            if (data.status !== 'true') {
                display('rp-error-message', data.message || 'Could not load the report.');
                field('rp-error').hidden = false;
                return;
            }
            render(data);
            report = data;
            start.value = data.start_date;
            end.value = data.end_date;
            field('rp-results').hidden = false;
            field('rp-export').disabled = false;
            field('rp-export-pdf').disabled = false;
        }).fail(() => {
            if (!root.isConnected) return;
            display('rp-error-message', 'Could not load the report. Check your connection and try again.');
            field('rp-error').hidden = false;
        }).always(() => {
            if (!root.isConnected) return;
            preset.disabled = false;
            field('rp-custom-button').disabled = false;
            field('rp-loading').hidden = true;
        });
    }

    const validateRange = () => {
        const reversed = start.value && end.value && start.value > end.value;
        end.setCustomValidity(reversed ? 'End date must be on or after the start date.' : '');
        start.setCustomValidity(!start.value && !end.value ? 'Enter at least one date.' : '');
    };
    start.addEventListener('input', validateRange);
    end.addEventListener('input', validateRange);
    field('rp-custom-form').addEventListener('submit', event => {
        event.preventDefault();
        validateRange();
        if (!event.currentTarget.reportValidity()) return;
        preset.value = 'custom';
        tabler.bootstrap.Offcanvas.getOrCreateInstance(field('rp-custom')).hide();
        load({date: 'custom', start: start.value, end: end.value});
    });
    preset.addEventListener('change', () => load({date: preset.value}));
    field('rp-retry').addEventListener('click', () => load(requestParams));
    field('rp-export').addEventListener('click', () => {
        if (!report) return;
        const btn = field('rp-export');
        const currency = /^[A-Z]{3}$/.test(String(report.currency || '')) ? report.currency : '';
        const statuses = report.statuses && typeof report.statuses === 'object' ? report.statuses : {};
        const buckets = Array.isArray(report.buckets) ? report.buckets : [];
        const rows = [
            ['Start date', 'End date', 'Currency', 'Revenue', 'Transactions', 'Completed',
             'Success rate (%)', 'Average payment', 'Missing currency rates'],
            [report.start_date || '', report.end_date || '', currency, report.revenue ?? 0, report.total ?? 0,
             report.completed ?? 0, report.total ? (report.success_rate ?? 0) : '',
             (report.completed > (report.missing_rates || 0)) ? (report.average ?? 0) : '', report.missing_rates ?? 0],
            [],
            ['Payment status', 'Transactions'],
            ...Object.entries(statusNames).map(([key, label]) => [label, statuses[key] ?? 0]),
            [],
            ['Period', 'Revenue', 'Completed'],
            ...buckets.map(bucket => [bucket.period ?? '', bucket.revenue ?? 0, bucket.completed ?? 0])
        ];
        const csv = rows.map(row => row.map(value => '"' + String(value ?? '').replace(/"/g, '""') + '"').join(',')).join('\r\n');
        const filename = 'reports-' + (report.start_date || 'export') + '-to-' + (report.end_date || 'export') + '.csv';
        const blob = new Blob(['\uFEFF', csv], {type: 'text/csv;charset=utf-8;'});
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => URL.revokeObjectURL(url), 2500);
        const orig = btn.textContent;
        btn.textContent = 'Downloaded!';
        setTimeout(() => { if (btn && btn.isConnected) btn.textContent = orig; }, 1600);
    });
    field('rp-export-pdf').addEventListener('click', () => {
        if (!report) return;
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const brand = root.dataset.brandName || 'Profess0rPay';
        const sym = root.dataset.currencySymbol || '';
        const currency = /^[A-Z]{3}$/.test(String(report.currency || '')) ? report.currency : '';
        const fmtAmt = v => {
            const n = Number(v || 0);
            const num = Number.isFinite(n) ? n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '0.00';
            return (sym ? sym : '') + num + (!sym && currency ? ' ' + currency : '');
        };
        const statuses = report.statuses && typeof report.statuses === 'object' ? report.statuses : {};
        const buckets = Array.isArray(report.buckets) ? report.buckets : [];
        const totalTx = Number(report.total || 0);
        const dotColors = {completed:'#16a34a', pending:'#d97706', refunded:'#2563eb', canceled:'#dc2626', failed:'#dc2626', other:'#64748b'};

        const statusRows = Object.entries(statusNames).map(([key, label]) => {
            const cnt = Number(statuses[key] || 0);
            const pct = totalTx > 0 ? ((cnt / totalTx) * 100).toFixed(1) + '%' : '0.0%';
            return '<tr>'
                + '<td><span class="dot" style="background:' + (dotColors[key] || '#64748b') + '"></span>' + esc(label) + '</td>'
                + '<td class="num">' + cnt.toLocaleString() + '</td>'
                + '<td class="num muted">' + pct + '</td>'
                + '</tr>';
        }).join('');

        let sumRev = 0, sumComp = 0;
        const periodRows = buckets.map(b => {
            const rev = Number(b.revenue || 0);
            const cmp = Number(b.completed || 0);
            sumRev += rev; sumComp += cmp;
            return '<tr>'
                + '<td>' + esc(b.period || '') + '</td>'
                + '<td class="num">' + cmp.toLocaleString() + '</td>'
                + '<td class="num">' + esc(fmtAmt(rev)) + '</td>'
                + '</tr>';
        }).join('');

        const periodText = (report.start_date || '') + ' to ' + (report.end_date || '');
        const generatedAt = new Date().toLocaleString();
        const html = '<!DOCTYPE html><html><head><meta charset="utf-8">'
            + '<title>Reports - ' + esc(periodText) + '</title>'
            + '<style>'
            + '@page{size:A4;margin:14mm}'
            + '*{box-sizing:border-box;margin:0;padding:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}'
            + 'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,sans-serif;color:#0f172a;background:#fff;font-size:12.5px;line-height:1.5}'
            + '.top{display:flex;justify-content:space-between;align-items:flex-start;padding-bottom:14px;border-bottom:2px solid #2563eb;margin-bottom:18px}'
            + '.brand{font-size:20px;font-weight:800;letter-spacing:-.02em;color:#0f172a}'
            + '.sub{font-size:12px;color:#64748b;margin-top:2px}'
            + '.meta{text-align:right;font-size:11.5px;color:#475569}'
            + '.meta strong{color:#0f172a;display:block;font-size:12.5px}'
            + '.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:20px}'
            + '.kpi{border:1px solid #e2e8f0;border-radius:10px;padding:12px;background:#f8fafc}'
            + '.kpi-lbl{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;margin-bottom:4px}'
            + '.kpi-val{font-size:17px;font-weight:800;color:#0f172a}'
            + '.kpi-sub{font-size:11px;color:#64748b;margin-top:2px}'
            + 'h3{font-size:13px;font-weight:700;color:#0f172a;margin:16px 0 8px;text-transform:uppercase;letter-spacing:.04em}'
            + 'table{width:100%;border-collapse:collapse;margin-bottom:16px;font-size:12px}'
            + 'th,td{padding:8px 10px;border-bottom:1px solid #e2e8f0;text-align:left}'
            + 'th{background:#f1f5f9;color:#334155;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.03em}'
            + 'tfoot td{font-weight:700;background:#eff6ff;border-top:2px solid #bfdbfe;color:#0f172a}'
            + '.num{text-align:right;font-variant-numeric:tabular-nums}'
            + '.muted{color:#64748b}'
            + '.dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:7px;vertical-align:middle}'
            + '.foot{margin-top:22px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;font-size:11px;color:#94a3b8}'
            + '</style></head><body>'
            + '<div class="top"><div><div class="brand">' + esc(brand) + '</div><div class="sub">Payment &amp; Revenue Report' + (currency ? ' (' + esc(currency) + ')' : '') + '</div></div>'
            + '<div class="meta"><strong>' + esc(periodText) + '</strong>Generated: ' + esc(generatedAt) + '</div></div>'
            + '<div class="kpis">'
            + '<div class="kpi"><div class="kpi-lbl">Total Revenue</div><div class="kpi-val">' + esc(fmtAmt(report.revenue)) + '</div><div class="kpi-sub">' + Number(report.completed || 0).toLocaleString() + ' completed</div></div>'
            + '<div class="kpi"><div class="kpi-lbl">Transactions</div><div class="kpi-val">' + totalTx.toLocaleString() + '</div><div class="kpi-sub">All statuses</div></div>'
            + '<div class="kpi"><div class="kpi-lbl">Success Rate</div><div class="kpi-val">' + (totalTx ? Number(report.success_rate || 0).toFixed(2) + '%' : '—') + '</div><div class="kpi-sub">Completed / total</div></div>'
            + '<div class="kpi"><div class="kpi-lbl">Average Payment</div><div class="kpi-val">' + (report.completed > (report.missing_rates || 0) ? esc(fmtAmt(report.average)) : '—') + '</div><div class="kpi-sub">Per completed tx</div></div>'
            + '</div>'
            + '<h3>Payment Status Breakdown</h3>'
            + '<table><thead><tr><th>Status</th><th class="num">Transactions</th><th class="num">Share</th></tr></thead><tbody>' + statusRows + '</tbody></table>'
            + '<h3>Revenue by Period</h3>'
            + '<table><thead><tr><th>Period</th><th class="num">Completed</th><th class="num">Revenue</th></tr></thead><tbody>' + (periodRows || '<tr><td colspan="3" class="muted">No period data</td></tr>') + '</tbody>'
            + '<tfoot><tr><td>Total</td><td class="num">' + sumComp.toLocaleString() + '</td><td class="num">' + esc(fmtAmt(sumRev)) + '</td></tr></tfoot></table>'
            + '<div class="foot"><span>Generated by Profess0rPay</span><span>' + esc(periodText) + '</span></div>'
            + '</body></html>';

        const frame = document.createElement('iframe');
        frame.style.position = 'fixed';
        frame.style.right = '0';
        frame.style.bottom = '0';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        document.body.appendChild(frame);
        const doc = frame.contentDocument || frame.contentWindow.document;
        doc.open();
        doc.write(html);
        doc.close();
        setTimeout(() => {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } finally {
                setTimeout(() => { if (frame.parentNode) frame.parentNode.removeChild(frame); }, 1500);
            }
        }, 250);
    });
    load({date: preset.value});
})();
</script>

