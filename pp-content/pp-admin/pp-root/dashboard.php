<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'dashboard', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $brandRow      = $global_response_brand['response'][0] ?? [];
    $brandId       = $brandRow['brand_id'] ?? '';
    $brandCurrency = $brandRow['currency_code'] ?? 'BDT';
    $tz_string     = (($brandRow['timezone'] ?? '') === '--' || empty($brandRow['timezone'])) ? 'Asia/Dhaka' : $brandRow['timezone'];
    $permArr       = json_decode($global_response_permission['response'][0]['permission'], true);
    $userRole      = $global_user_response['response'][0]['role'] ?? '';
    $allowApprove  = hasPermission($permArr, 'transaction', 'approve', $userRole);

    $total_payments   = 0;
    $pending_payments = 0;
    $todays_revenue   = 0.0;
    $total_customers  = 0;

    $res_total = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status NOT IN ("initiated")'), true);
    if (($res_total['status'] ?? false) == true && !empty($res_total['response'])) {
        $total_payments = count($res_total['response']);
    }

    $res_pending = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status = "pending"'), true);
    if (($res_pending['status'] ?? false) == true && !empty($res_pending['response'])) {
        $pending_payments = count($res_pending['response']);
    }

    try {
        $start_of_day_tz  = new DateTime('today', new DateTimeZone($tz_string));
        $start_of_day_utc = clone $start_of_day_tz;
        $start_of_day_utc->setTimezone(new DateTimeZone('UTC'));
        $start_utc_str = $start_of_day_utc->format('Y-m-d H:i:s');

        $end_of_day_tz  = new DateTime('tomorrow', new DateTimeZone($tz_string));
        $end_of_day_utc = clone $end_of_day_tz;
        $end_of_day_utc->setTimezone(new DateTimeZone('UTC'));
        $end_utc_str = $end_of_day_utc->format('Y-m-d H:i:s');
        $todayLabel  = $start_of_day_tz->format('D, M d, Y');
    } catch (Exception $e) {
        $start_utc_str = date('Y-m-d 00:00:00');
        $end_utc_str   = date('Y-m-d 23:59:59');
        $todayLabel    = date('D, M d, Y');
    }

    $res_today = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status = "completed" AND created_date >= "'.$start_utc_str.'" AND created_date < "'.$end_utc_str.'"'), true);
    if (($res_today['status'] ?? false) == true && !empty($res_today['response'])) {
        foreach ($res_today['response'] as $row) {
            $todays_revenue += (float)($row['amount'] ?? 0);
        }
    }

    $res_cust = json_decode(getData($db_prefix.'customer', ' WHERE brand_id = "'.$brandId.'"'), true);
    if (($res_cust['status'] ?? false) == true && !empty($res_cust['response'])) {
        $total_customers = count($res_cust['response']);
    }

    $gateways_map = [];
    $active_gateways_count = 0;
    $gateways_query = json_decode(getData($db_prefix.'gateways', ' WHERE brand_id = "'.$brandId.'"'), true);
    if (($gateways_query['status'] ?? false) == true && !empty($gateways_query['response'])) {
        foreach ($gateways_query['response'] as $gwRow) {
            if (strtolower((string)($gwRow['status'] ?? '')) === 'active') {
                $active_gateways_count++;
            }
        }
    }
    $connected_devices_count = 0;
    $res_devs = json_decode(getData($db_prefix.'device', ' WHERE brand_id = "'.$brandId.'" AND status = "used"'), true);
    if (($res_devs['status'] ?? false) == true && !empty($res_devs['response'])) {
        $connected_devices_count = count($res_devs['response']);
    }
    $show_onboarding = ($total_payments === 0 && ($active_gateways_count === 0 || $connected_devices_count === 0));
    if (($gateways_query['status'] ?? false) == true && !empty($gateways_query['response'])) {
        foreach ($gateways_query['response'] as $gw) {
            $gwLabel = (!empty($gw['display']) && $gw['display'] !== '--') ? $gw['display'] : $gw['name'];
            $gateways_map[$gw['gateway_id']] = $gwLabel;
        }
    }

    $analytics_30_days = ['completed' => 0, 'pending' => 0, 'failed' => 0];
    $payment_methods   = [];
    $start_30_utc      = gmdate('Y-m-d H:i:s', strtotime('-30 days'));
    $res_30 = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status NOT IN ("initiated") AND created_date >= "'.$start_30_utc.'"'), true);
    if (($res_30['status'] ?? false) == true && !empty($res_30['response'])) {
        foreach ($res_30['response'] as $tx) {
            $st = strtolower((string)($tx['status'] ?? ''));
            if ($st === 'completed') {
                $analytics_30_days['completed']++;
            } elseif ($st === 'pending') {
                $analytics_30_days['pending']++;
            } else {
                $analytics_30_days['failed']++;
            }

            $method_id   = (!empty($tx['gateway_id']) && $tx['gateway_id'] !== '--') ? $tx['gateway_id'] : 'Unselected';
            $method_name = $gateways_map[$method_id] ?? $method_id;
            if (!isset($payment_methods[$method_name])) $payment_methods[$method_name] = 0;
            $payment_methods[$method_name]++;
        }
    }

    $pending_query   = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status = "pending" ORDER BY id DESC LIMIT 10'), true);
    $completed_query = json_decode(getData($db_prefix.'transaction', ' WHERE brand_id = "'.$brandId.'" AND status = "completed" ORDER BY id DESC LIMIT 10'), true);
    $adminBaseUrl    = rtrim($site_url, '/') . '/' . $path_admin;

    $dashMethodTone = function ($label) {
        $l = strtolower((string)$label);
        if (strpos($l, 'bkash') !== false) return 'bkash';
        if (strpos($l, 'nagad') !== false) return 'nagad';
        if (strpos($l, 'rocket') !== false) return 'rocket';
        if (strpos($l, 'upay') !== false) return 'upay';
        if (strpos($l, 'cellfin') !== false) return 'cellfin';
        if (strpos($l, 'bank') !== false || strpos($l, 'city') !== false || strpos($l, 'brac') !== false || strpos($l, 'dbbl') !== false) return 'bank';
        return 'default';
    };

    $dashRelativeTime = function ($utcStr) {
        if (empty($utcStr) || $utcStr === '--') return '';
        try {
            $dt   = new DateTime($utcStr, new DateTimeZone('UTC'));
            $now  = new DateTime('now', new DateTimeZone('UTC'));
            $diff = $now->getTimestamp() - $dt->getTimestamp();
            if ($diff < 60) return 'Just now';
            if ($diff < 3600) return floor($diff / 60) . 'm ago';
            if ($diff < 86400) return floor($diff / 3600) . 'h ago';
            if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
            return '';
        } catch (Exception $e) {
            return '';
        }
    };
?>

<style>
#dash-workspace {
    --dash-accent: #2563eb;
    --dash-accent-hover: #1d4ed8;
    --dash-accent-soft: #eff6ff;
    --dash-accent-border: #bfdbfe;
    --dash-surface: #ffffff;
    --dash-soft: #fafafa;
    --dash-line: #e4e4e7;
    --dash-ink: var(--tblr-body-color, #182433);
    --dash-muted: var(--tblr-secondary, #667382);
    --dash-danger: #dc2626;
    font-family: inherit;
    color: var(--dash-ink);
    padding: 0 12px 32px;
}
#dash-workspace > .container-xl {
    max-width: none;
    padding-inline: 0;
}
#dash-workspace .dash-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    padding: 0 14px;
    border-radius: 8px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #18181b);
    font-size: 13.5px;
    font-weight: 600;
    line-height: 20px;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.15s, border-color 0.15s, color 0.15s;
}
#dash-workspace .dash-btn:hover {
    background: var(--pp-dark-soft, #f4f4f5);
    color: var(--pp-dark-ink, #09090b);
}
#dash-workspace .dash-btn.primary {
    background: var(--dash-accent);
    border-color: var(--dash-accent);
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(37, 99, 235, 0.24);
}
#dash-workspace .dash-btn.primary:hover {
    background: var(--dash-accent-hover);
    border-color: var(--dash-accent-hover);
    color: #ffffff;
}
#dash-workspace .dash-btn svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex: none;
}
#dash-workspace .dash-card {
    background: var(--dash-surface);
    border: 1px solid var(--dash-line);
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
#dash-workspace .dash-kpi {
    padding: 18px 20px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    height: 100%;
}
#dash-workspace .dash-kpi-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--dash-muted);
    margin-bottom: 6px;
}
#dash-workspace .dash-kpi-value {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.2;
    color: var(--pp-dark-ink, #09090b);
    letter-spacing: -0.02em;
}
#dash-workspace .dash-kpi-unit {
    font-size: 13px;
    font-weight: 600;
    color: var(--dash-muted);
    margin-left: 3px;
}
#dash-workspace .dash-kpi-sub {
    margin-top: 8px;
    font-size: 12px;
    color: var(--dash-muted);
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
#dash-workspace .dash-kpi-link {
    border: 0;
    background: transparent;
    padding: 0;
    font-size: 12px;
    font-weight: 600;
    color: var(--pp-dark-amber, #d97706);
    cursor: pointer;
}
#dash-workspace .dash-kpi-link:hover {
    text-decoration: underline;
}
#dash-workspace .dash-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
    border: 1px solid transparent;
}
#dash-workspace .dash-kpi-icon svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
#dash-workspace .dash-kpi-icon.cobalt { background: var(--pp-dark-blue-bg, #eff6ff); border-color: var(--pp-dark-blue-line, #bfdbfe); color: var(--pp-dark-blue, #2563eb); }
#dash-workspace .dash-kpi-icon.amber  { background: var(--pp-dark-amber-bg, #fffbeb); border-color: var(--pp-dark-amber-line, #fde68a); color: var(--pp-dark-amber, #d97706); }
#dash-workspace .dash-kpi-icon.green  { background: var(--pp-dark-green-bg, #ecfdf5); border-color: var(--pp-dark-green-line, #bbf7d0); color: var(--pp-dark-green, #059669); }
#dash-workspace .dash-kpi-icon.slate  { background: var(--pp-dark-soft, #f4f4f5); border-color: var(--pp-dark-line, #e4e4e7); color: var(--pp-dark-text, #3f3f46); }
#dash-workspace .dash-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--dash-line);
    flex-wrap: wrap;
}
#dash-workspace .dash-head-title-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}
#dash-workspace .dash-card-title {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: var(--pp-dark-ink, #09090b);
    line-height: 20px;
}
#dash-workspace .dash-count-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 600;
    background: var(--pp-dark-amber-bg, #fffbeb);
    border: 1px solid var(--pp-dark-amber-line, #fde68a);
    color: var(--pp-dark-amber, #b45309);
}
#dash-workspace .dash-head-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 13px;
    font-weight: 600;
    color: var(--dash-accent);
    text-decoration: none;
    border: 0;
    background: transparent;
    padding: 0;
    cursor: pointer;
}
#dash-workspace .dash-head-link:hover {
    text-decoration: underline;
}
#dash-workspace .dash-select {
    height: 34px;
    min-width: 128px;
    padding: 0 32px 0 12px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    border-radius: 8px;
    background-color: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #18181b);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
}
#dash-workspace .dash-select:focus {
    outline: none;
    border-color: var(--dash-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}
#dash-workspace .dash-chart-body {
    padding: 16px 20px 14px;
    position: relative;
}
#dash-workspace .dash-rev-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding-bottom: 14px;
    margin-bottom: 8px;
    border-bottom: 1px solid var(--dash-line);
}
#dash-workspace .dash-rev-metric {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
#dash-workspace .dash-rev-label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 500;
    color: var(--dash-muted);
}
#dash-workspace .dash-rev-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex: none;
}
#dash-workspace .dash-rev-val {
    font-size: 20px;
    font-weight: 700;
    line-height: 1.2;
    color: var(--pp-dark-ink, #09090b);
}
#dash-workspace .dash-pm-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
#dash-workspace .dash-pm-row {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
#dash-workspace .dash-pm-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 13.5px;
}
#dash-workspace .dash-pm-name {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    color: var(--dash-ink);
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
#dash-workspace .dash-pm-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex: none;
}
#dash-workspace .dash-pm-meta {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--dash-ink);
    white-space: nowrap;
}
#dash-workspace .dash-pm-pct {
    font-weight: 500;
    color: var(--dash-muted);
    margin-left: 4px;
}
#dash-workspace .dash-pm-track {
    width: 100%;
    height: 7px;
    border-radius: 9999px;
    background: var(--pp-dark-soft, #f4f4f5);
    overflow: hidden;
}
#dash-workspace .dash-pm-fill {
    height: 100%;
    border-radius: 9999px;
    transition: width 0.35s ease;
}
#dash-workspace .dash-status-hero {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
}
#dash-workspace .dash-status-rate {
    font-size: 26px;
    font-weight: 700;
    line-height: 1.1;
    color: var(--pp-dark-ink, #09090b);
    letter-spacing: -0.02em;
}
#dash-workspace .dash-status-rate-label {
    font-size: 12.5px;
    font-weight: 500;
    color: var(--dash-muted);
    margin-left: 6px;
}
#dash-workspace .dash-status-total {
    font-size: 12.5px;
    font-weight: 500;
    color: var(--dash-muted);
}
#dash-workspace .dash-seg-bar {
    display: flex;
    width: 100%;
    height: 10px;
    border-radius: 9999px;
    overflow: hidden;
    background: var(--pp-dark-soft, #f4f4f5);
    gap: 2px;
    margin-bottom: 16px;
}
#dash-workspace .dash-seg-part {
    height: 100%;
    min-width: 4px;
    transition: width 0.35s ease;
}
#dash-workspace .dash-seg-part.completed { background: #10b981; }
#dash-workspace .dash-seg-part.pending   { background: #f59e0b; }
#dash-workspace .dash-seg-part.failed    { background: #ef4444; }
#dash-workspace .dash-status-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}
#dash-workspace .dash-status-tile {
    padding: 10px;
    border-radius: 9px;
    background: var(--dash-soft);
    border: 1px solid var(--dash-line);
}
#dash-workspace .dash-status-tile-head {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 500;
    color: var(--dash-muted);
    margin-bottom: 4px;
}
#dash-workspace .dash-status-tile-val {
    font-size: 16px;
    font-weight: 700;
    color: var(--pp-dark-ink, #09090b);
    line-height: 1.2;
}
#dash-workspace .dash-status-tile-pct {
    font-size: 11.5px;
    color: var(--dash-muted);
    margin-top: 2px;
}
[data-bs-theme="dark"] #dash-workspace .dash-rev-val,
[data-bs-theme="dark"] #dash-workspace .dash-status-rate,
[data-bs-theme="dark"] #dash-workspace .dash-status-tile-val {
    color: #f4f4f5;
}
[data-bs-theme="dark"] #dash-workspace .dash-pm-track,
[data-bs-theme="dark"] #dash-workspace .dash-seg-bar {
    background: #27272a;
}
#dash-workspace .dash-table-wrap {
    overflow-x: auto;
}
#dash-workspace .dash-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    font-size: 14px;
}
#dash-workspace .dash-table thead th {
    background: var(--dash-soft);
    border-bottom: 1px solid var(--dash-line);
    color: var(--pp-dark-ink, #09090b);
    font-size: 13px;
    font-weight: 600;
    padding: 11px 18px;
    text-align: left;
    white-space: nowrap;
}
#dash-workspace .dash-table tbody tr {
    border-bottom: 1px solid var(--dash-line);
    transition: background 0.12s;
}
#dash-workspace .dash-table tbody tr:last-child {
    border-bottom: 0;
}
#dash-workspace .dash-table tbody tr:hover {
    background: var(--pp-dark-soft, #fafafa);
}
#dash-workspace .dash-table td {
    padding: 13px 18px;
    vertical-align: middle;
    white-space: nowrap;
}
#dash-workspace .dash-method-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 6px;
    background: var(--pp-dark-soft, #f4f4f5);
    border: 1px solid var(--pp-dark-line, #e4e4e7);
    color: var(--pp-dark-ink, #27272a);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.02em;
}
#dash-workspace .dash-method-badge.tone-bkash   { background: #fdf2f8; border-color: #fbcfe8; color: #be185d; }
#dash-workspace .dash-method-badge.tone-nagad   { background: var(--pp-dark-amber-bg, #fff7ed); border-color: var(--pp-dark-amber-line, #fed7aa); color: var(--pp-dark-amber, #c2410c); }
#dash-workspace .dash-method-badge.tone-rocket  { background: var(--pp-dark-purple-bg, #f5f3ff); border-color: var(--pp-dark-purple-line, #ddd6fe); color: var(--pp-dark-purple, #6d28d9); }
#dash-workspace .dash-method-badge.tone-upay    { background: var(--pp-dark-blue-bg, #eff6ff); border-color: var(--pp-dark-blue-line, #bfdbfe); color: var(--pp-dark-blue, #1d4ed8); }
#dash-workspace .dash-method-badge.tone-cellfin { background: var(--pp-dark-green-bg, #ecfdf5); border-color: var(--pp-dark-green-line, #bbf7d0); color: var(--pp-dark-green, #047857); }
#dash-workspace .dash-method-badge.tone-bank    { background: #eef2ff; border-color: var(--pp-dark-blue-line, #c7d2fe); color: #4338ca; }
#dash-workspace .dash-id-stack {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
#dash-workspace .dash-rel-badge {
    display: inline-flex;
    align-items: center;
    margin-left: 6px;
    padding: 1px 6px;
    border-radius: 9999px;
    background: var(--pp-dark-soft, #f4f4f5);
    color: var(--pp-dark-muted, #52525b);
    font-size: 11px;
    font-weight: 600;
}
#dash-workspace .dash-all-clear {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 20px;
    color: var(--dash-muted);
    font-size: 13.5px;
}
#dash-workspace .dash-all-clear-icon {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--pp-dark-green-bg, #ecfdf5);
    border: 1px solid var(--pp-dark-green-line, #bbf7d0);
    color: var(--pp-dark-green, #059669);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
}
#dash-workspace .dash-all-clear-icon svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.3;
    stroke-linecap: round;
    stroke-linejoin: round;
}
#dash-workspace .dash-act-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 30px;
    padding: 0 11px;
    border-radius: 7px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid transparent;
    transition: background 0.15s, border-color 0.15s, color 0.15s;
}
#dash-workspace .dash-act-btn svg {
    width: 13px;
    height: 13px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.3;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex: none;
}
#dash-workspace .dash-amount {
    font-weight: 600;
    color: var(--pp-dark-ink, #09090b);
}
#dash-workspace .dash-amount.positive {
    color: var(--pp-dark-green, #059669);
}
#dash-workspace .dash-currency {
    font-size: 11.5px;
    font-weight: 500;
    color: var(--dash-muted);
    margin-left: 2px;
}
#dash-workspace .dash-cell-main {
    font-size: 13.5px;
    font-weight: 500;
    color: var(--dash-ink);
    line-height: 1.35;
}
#dash-workspace .dash-cell-sub {
    font-size: 12px;
    color: var(--dash-muted);
    line-height: 1.35;
}
#dash-workspace .dash-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 9px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 600;
    background: var(--pp-dark-green-bg, #ecfdf5);
    border: 1px solid var(--pp-dark-green-line, #bbf7d0);
    color: var(--pp-dark-green, #059669);
}
#dash-workspace .dash-status-pill::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}
#dash-workspace .dash-row-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}
#dash-workspace .dash-act-btn {
    height: 30px;
    padding: 0 11px;
    border-radius: 7px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid transparent;
    transition: background 0.15s, border-color 0.15s, color 0.15s;
}
#dash-workspace .dash-act-btn.approve {
    background: var(--pp-dark-green-bg, #ecfdf5);
    border-color: var(--pp-dark-green-line, #bbf7d0);
    color: var(--pp-dark-green, #059669);
}
#dash-workspace .dash-act-btn.approve:hover {
    background: #059669;
    border-color: #059669;
    color: #ffffff;
}
#dash-workspace .dash-act-btn.reject {
    background: var(--pp-dark-red-bg, #fff1f2);
    border-color: var(--pp-dark-red-line, #fecdd3);
    color: var(--pp-dark-red, #dc2626);
}
#dash-workspace .dash-act-btn.reject:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}
#dash-workspace .dash-empty {
    padding: 36px 16px;
    text-align: center;
    color: var(--dash-muted);
    font-size: 13.5px;
}
#dash-workspace .dash-dialog {
    border: 1px solid var(--dash-line);
    border-radius: 14px;
    padding: 0;
    width: min(420px, calc(100vw - 24px));
    background: var(--dash-surface);
    color: var(--dash-ink);
    box-shadow: 0 20px 45px -12px rgba(9, 9, 11, 0.25);
    overflow: hidden;
}
#dash-workspace .dash-dialog::backdrop {
    background: rgba(9, 9, 11, 0.45);
}
#dash-workspace .dash-dialog header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--dash-line);
}
#dash-workspace .dash-dialog h3 {
    margin: 0;
    font-size: 16.5px;
    font-weight: 600;
    color: var(--pp-dark-ink, #09090b);
}
#dash-workspace .dash-dialog-body {
    padding: 18px 22px;
}
#dash-workspace .dash-dialog-body p {
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
    color: var(--pp-dark-muted, #52525b);
}
#dash-workspace .dash-dialog-error {
    margin-top: 12px;
    padding: 10px 12px;
    border-radius: 8px;
    background: var(--pp-dark-red-bg, #fff1f2);
    border: 1px solid var(--pp-dark-red-line, #fecdd3);
    color: var(--pp-dark-red, #be123c);
    font-size: 13px;
}
#dash-workspace .dash-dialog footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    background: var(--dash-soft);
    border-top: 1px solid var(--dash-line);
}
#dash-workspace .dash-dialog-btn {
    height: 36px;
    padding: 0 15px;
    border-radius: 8px;
    border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #18181b);
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
}
#dash-workspace .dash-dialog-btn.approve {
    background: #059669;
    border-color: #059669;
    color: #ffffff;
}
#dash-workspace .dash-dialog-btn.reject {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}
#dash-workspace .dash-dialog-btn:disabled {
    opacity: 0.6;
    cursor: wait;
}
[data-bs-theme="dark"] #dash-workspace {
    --dash-surface: #18181b;
    --dash-soft: #111114;
    --dash-line: #27272a;
}
[data-bs-theme="dark"] #dash-workspace .dash-kpi-value,
[data-bs-theme="dark"] #dash-workspace .dash-card-title,
[data-bs-theme="dark"] #dash-workspace .dash-table thead th,
[data-bs-theme="dark"] #dash-workspace .dash-amount,
[data-bs-theme="dark"] #dash-workspace .dash-dialog h3 {
    color: #f4f4f5;
}
[data-bs-theme="dark"] #dash-workspace .dash-amount.positive { color: #34d399; }
[data-bs-theme="dark"] #dash-workspace .dash-table tbody tr:hover { background: #202024; }
[data-bs-theme="dark"] #dash-workspace .dash-method-badge { background: #27272a; border-color: #3f3f46; color: #e4e4e7; }
[data-bs-theme="dark"] #dash-workspace .dash-btn:not(.primary),
[data-bs-theme="dark"] #dash-workspace .dash-select,
[data-bs-theme="dark"] #dash-workspace .dash-dialog-btn:not(.approve):not(.reject) {
    background: #18181b;
    border-color: #3f3f46;
    color: #f4f4f5;
}
[data-bs-theme="dark"] #dash-workspace .dash-dialog-body p { color: #a1a1aa; }
[data-bs-theme="dark"] #dash-workspace .dash-kpi-icon.cobalt { background: rgba(37, 99, 235, 0.16); border-color: rgba(59, 130, 246, 0.35); color: #60a5fa; }
[data-bs-theme="dark"] #dash-workspace .dash-kpi-icon.amber  { background: rgba(217, 119, 6, 0.16); border-color: rgba(245, 158, 11, 0.35); color: #fbbf24; }
[data-bs-theme="dark"] #dash-workspace .dash-kpi-icon.green  { background: rgba(5, 150, 105, 0.16); border-color: rgba(16, 185, 129, 0.35); color: #34d399; }
[data-bs-theme="dark"] #dash-workspace .dash-kpi-icon.slate  { background: #27272a; border-color: #3f3f46; color: #d4d4d8; }
@media (max-width: 767.98px) {
    #dash-quick-nav {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        width: 100%;
    }
    #dash-quick-nav .btn {
        width: 100%;
        padding: 0 6px !important;
        height: 34px !important;
        font-size: 12px !important;
        justify-content: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        gap: 4px !important;
    }
    #dash-quick-nav .btn svg {
        width: 14px;
        height: 14px;
        flex: none;
    }
    #dash-workspace .dash-kpi {
        padding: 13px 12px;
        gap: 8px;
    }
    #dash-workspace .dash-kpi-label {
        font-size: 11.5px;
        margin-bottom: 4px;
    }
    #dash-workspace .dash-kpi-value {
        font-size: 19px;
        line-height: 1.15;
    }
    #dash-workspace .dash-kpi-unit {
        font-size: 11px;
    }
    #dash-workspace .dash-kpi-sub,
    #dash-workspace .dash-kpi-link {
        margin-top: 6px;
        font-size: 11px;
    }
    #dash-workspace .dash-kpi-link {
        margin-top: 0;
    }
    #dash-workspace .dash-kpi-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        flex: none;
    }
    #dash-workspace .dash-kpi-icon svg {
        width: 16px;
        height: 16px;
    }
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width: none;">
        <?php
            $ppDashAnnounce = null;
            try {
                $pdoAnn = connectDatabase();
                $stmtAnn = $pdoAnn->prepare("
                    SELECT n.id, n.title, n.message, n.type, n.created_at, COALESCE(m.category, 'system') AS category, COALESCE(m.target, '') AS target
                    FROM `{$db_prefix}notifications` n
                    LEFT JOIN `{$db_prefix}notification_meta` m ON m.notification_id = n.id
                    WHERE m.category = 'system' OR n.title LIKE '%Announcement%'
                    ORDER BY n.id DESC
                    LIMIT 1
                ");
                $stmtAnn->execute();
                $rowAnn = $stmtAnn->fetch(PDO::FETCH_ASSOC);
                if ($rowAnn) {
                    $ppDashAnnounce = [
                        'id'         => (int) $rowAnn['id'],
                        'title'      => (string) $rowAnn['title'],
                        'message'    => (string) $rowAnn['message'],
                        'type'       => (string) ($rowAnn['type'] ?: 'info'),
                        'category'   => (string) ($rowAnn['category'] ?: 'system'),
                        'target'     => (string) ($rowAnn['target'] ?? ''),
                        'created_at' => (string) ($rowAnn['created_at'] ?? ''),
                        'is_read'    => true,
                    ];
                }
            } catch (Throwable $ignore) {}
        ?>
        <?php if ($ppDashAnnounce): ?>
        <style>
            #pp-dash-announce {
                position: relative;
                display: none;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 10px 14px;
                margin-bottom: 14px;
                border-radius: 10px;
                background: var(--pp-dark-surface, #ffffff);
                border: 1px solid var(--pp-dark-line, #e2e8f0);
                box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            }
            .pp-da-main { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
            .pp-da-ico { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 8px; background: rgba(37, 99, 235, .10); color: #2563eb; flex-shrink: 0; }
            .pp-da-text { min-width: 0; flex: 1; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
            .pp-da-badge { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #2563eb; background: rgba(37, 99, 235, .10); padding: 2px 7px; border-radius: 999px; flex-shrink: 0; }
            .pp-da-title { font-size: 13.5px; font-weight: 600; color: var(--pp-dark-ink, #0f172a); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
            .pp-da-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
            @media (max-width: 640px) {
                #pp-dash-announce { flex-direction: column; align-items: stretch; gap: 10px; padding: 12px 14px; }
                .pp-da-main { align-items: flex-start; padding-right: 32px; }
                .pp-da-text { flex-direction: column; align-items: flex-start; gap: 5px; }
                .pp-da-title { white-space: normal; overflow: visible; text-overflow: clip; line-height: 1.4; font-size: 13.5px; }
                .pp-da-actions { width: 100%; }
                #pp-dash-announce-read { width: 100%; height: 34px !important; }
                #pp-dash-announce-close { position: absolute; top: 10px; right: 10px; }
            }
        </style>
        <div id="pp-dash-announce" data-announce-id="<?= (int)$ppDashAnnounce['id'] ?>">
            <div class="pp-da-main">
                <span class="pp-da-ico">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </span>
                <div class="pp-da-text">
                    <span class="pp-da-badge">Announcement</span>
                    <span class="pp-da-title"><?= htmlspecialchars($ppDashAnnounce['title'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <div class="pp-da-actions">
                <button type="button" id="pp-dash-announce-read" class="btn btn-sm" style="height:30px;padding:0 12px;border-radius:7px;background:#2563eb;color:#fff;border:none;font-size:12.5px;font-weight:600;cursor:pointer;">Read More</button>
                <button type="button" id="pp-dash-announce-close" aria-label="Dismiss announcement" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--pp-dark-line,#e2e8f0);background:transparent;color:var(--pp-dark-muted,#64748b);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
            </div>
        </div>
        <script>
        (function(){
            var bar = document.getElementById('pp-dash-announce');
            if (!bar) return;
            var id = bar.getAttribute('data-announce-id');
            var key = 'pp_announce_dismissed_' + id;
            try { if (localStorage.getItem(key) === '1') return; } catch (_) {}
            bar.style.display = 'flex';
            var payload = <?= json_encode($ppDashAnnounce, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
            var readBtn = document.getElementById('pp-dash-announce-read');
            var closeBtn = document.getElementById('pp-dash-announce-close');
            if (readBtn) {
                readBtn.addEventListener('click', function(){
                    if (typeof window.ppOpenNotificationDetail === 'function') {
                        window.ppOpenNotificationDetail(payload);
                    } else {
                        var bell = document.getElementById('nc-bell-trigger');
                        if (bell) bell.click();
                    }
                });
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', function(){
                    bar.style.display = 'none';
                    try { localStorage.setItem(key, '1'); } catch (_) {}
                });
            }
        })();
        </script>
        <?php endif; ?>
        <?php
            $ppShowCronWarn = false;
            $ppCronWarnTitle = '';
            $ppCronWarnDesc  = '';
            if ($userRole === 'admin' && canAccessPage($permArr, 'system_settings', $userRole) && hasPermission($permArr, 'system_settings', 'manage_cron', $userRole) && trim((string)get_env('cron-dashboard-warning')) === 'enabled') {
                $ppDashCronKey  = trim((string)get_env('cron-job'));
                $ppDashCronLast = trim((string)get_env('last-cron-invocation'));
                $ppDashKeyValid = (bool)preg_match('/^[a-f0-9]{16,64}$/Di', $ppDashCronKey);
                $ppDashHasRun   = ($ppDashCronLast !== '' && $ppDashCronLast !== '--');
                $ppDashLastTs   = $ppDashHasRun ? strtotime($ppDashCronLast . ' UTC') : false;
                $ppDashAgeSec   = ($ppDashLastTs !== false && $ppDashLastTs > 0) ? max(0, time() - $ppDashLastTs) : null;

                if (!$ppDashKeyValid) {
                    $ppShowCronWarn  = true;
                    $ppCronWarnTitle = 'Cron Job key is not configured';
                    $ppCronWarnDesc  = 'Generate your cron key and set up the 1-minute cron job so webhooks and automatic verification run properly.';
                } elseif (!$ppDashHasRun) {
                    $ppShowCronWarn  = true;
                    $ppCronWarnTitle = 'Cron Job has never run yet';
                    $ppCronWarnDesc  = 'Webhooks, auto-verification, and buyer redirects require the 1-minute cron job. Verify your command uses the real key (not <CRON_KEY>).';
                } elseif ($ppDashAgeSec !== null && $ppDashAgeSec > 300) {
                    $ppShowCronWarn = true;
                    if ($ppDashAgeSec < 3600) {
                        $ppAgeTxt = max(1, (int)floor($ppDashAgeSec / 60)) . ' min ago';
                    } elseif ($ppDashAgeSec < 86400) {
                        $ppAgeTxt = max(1, (int)floor($ppDashAgeSec / 3600)) . ' hr ago';
                    } else {
                        $ppAgeTxt = max(1, (int)floor($ppDashAgeSec / 86400)) . ' day(s) ago';
                    }
                    $ppCronWarnTitle = 'Cron Job has not run recently (last run ' . $ppAgeTxt . ')';
                    $ppCronWarnDesc  = 'Webhooks and checkout redirects may stall. Check your server cron setup and ensure it uses your real cron key.';
                }
            }
        ?>
        <?php if ($ppShowCronWarn): ?>
        <style>
            #pp-dash-cron-warn {
                position: relative;
                display: none;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 11px 14px;
                margin-bottom: 14px;
                border-radius: 10px;
                background: #fffbeb;
                border: 1px solid #fde68a;
                color: #92400e;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            }
            [data-bs-theme="dark"] #pp-dash-cron-warn {
                background: rgba(217, 119, 6, .12);
                border-color: rgba(245, 158, 11, .35);
                color: #fcd34d;
            }
            .pp-cw-main { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
            .pp-cw-ico { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px; background: rgba(217, 119, 6, .15); color: #d97706; flex-shrink: 0; }
            [data-bs-theme="dark"] .pp-cw-ico { color: #fbbf24; }
            .pp-cw-text { min-width: 0; flex: 1; }
            .pp-cw-title { font-size: 13.5px; font-weight: 700; line-height: 1.35; }
            .pp-cw-desc { font-size: 12.5px; opacity: .9; line-height: 1.4; margin-top: 2px; }
            .pp-cw-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
            @media (max-width: 640px) {
                #pp-dash-cron-warn { flex-direction: column; align-items: stretch; gap: 10px; padding: 12px 14px; }
                .pp-cw-main { align-items: flex-start; padding-right: 32px; }
                .pp-cw-actions { width: 100%; }
                #pp-dash-cron-btn { width: 100%; height: 34px !important; }
                #pp-dash-cron-close { position: absolute; top: 10px; right: 10px; }
            }
        </style>
        <div id="pp-dash-cron-warn" role="alert">
            <div class="pp-cw-main">
                <span class="pp-cw-ico">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg>
                </span>
                <div class="pp-cw-text">
                    <div class="pp-cw-title"><?= htmlspecialchars($ppCronWarnTitle, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="pp-cw-desc"><?= htmlspecialchars($ppCronWarnDesc, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="pp-cw-actions">
                <button type="button" id="pp-dash-cron-btn" class="btn btn-sm" style="height:30px;padding:0 12px;border-radius:7px;background:#d97706;color:#fff;border:none;font-size:12.5px;font-weight:600;cursor:pointer;" onclick="load_content('Cron Job','<?= htmlspecialchars($adminBaseUrl . '/system-settings/cron-job', ENT_QUOTES, 'UTF-8') ?>','nav-item-system-settings')">Check Cron</button>
                <button type="button" id="pp-dash-cron-close" aria-label="Dismiss cron warning" style="width:28px;height:28px;border-radius:7px;border:1px solid rgba(217,119,6,.35);background:transparent;color:inherit;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
            </div>
        </div>
        <script>
        (function(){
            var el = document.getElementById('pp-dash-cron-warn');
            if (!el) return;
            try { if (sessionStorage.getItem('pp_cron_warn_dismissed') === '1') return; } catch (_) {}
            el.style.display = 'flex';
            var cls = document.getElementById('pp-dash-cron-close');
            if (cls) {
                cls.addEventListener('click', function(){
                    el.style.display = 'none';
                    try { sessionStorage.setItem('pp_cron_warn_dismissed', '1'); } catch (_) {}
                });
            }
        })();
        </script>
        <?php endif; ?>
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Overview &middot; <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?></div>
                <h2 class="page-title">Dashboard</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="d-flex flex-wrap align-items-center gap-2" id="dash-quick-nav">
                    <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-size:13.5px;font-weight:600;height:36px;" onclick="load_content('Payment Link','<?= htmlspecialchars($adminBaseUrl . '/payment-link', ENT_QUOTES, 'UTF-8') ?>','nav-item-payment-link')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 15l6 -6"/><path d="M11 6l.463 -.536a5 5 0 0 1 7.071 7.072l-.534 .464"/><path d="M13 18l-.397 .534a5.068 5.068 0 0 1 -7.127 0a4.972 4.972 0 0 1 0 -7.071l.524 -.463"/></svg>
                        Payment Link
                    </button>
                    <button type="button" class="btn d-inline-flex align-items-center gap-1" style="border-radius:8px;font-size:13.5px;font-weight:600;height:36px;" onclick="load_content('Gateways','<?= htmlspecialchars($adminBaseUrl . '/gateways', ENT_QUOTES, 'UTF-8') ?>','nav-item-gateways')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8v-3a1 1 0 0 0 -1 -1h-10a2 2 0 0 0 0 4h12a1 1 0 0 1 1 1v3m0 4v3a1 1 0 0 1 -1 1h-12a2 2 0 0 1 -2 -2v-12"/><path d="M20 12v4h-4a2 2 0 0 1 0 -4h4"/></svg>
                        Gateways
                    </button>
                    <button type="button" class="btn d-inline-flex align-items-center gap-1" style="border-radius:8px;font-size:13.5px;font-weight:600;height:36px;" onclick="load_content('Transaction','<?= htmlspecialchars($adminBaseUrl . '/transaction', ENT_QUOTES, 'UTF-8') ?>','nav-item-transaction')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-3 2m4 -14h6m-6 4h6m-2 4h2"/></svg>
                        Transactions
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="dash-workspace">
    <div class="container-xl">

        <?php if ($show_onboarding): ?>
        <div id="pp-dash-onboarding" class="dash-card mb-3 mb-md-4" style="padding:16px 20px;border-color:rgba(37,99,235,.28);">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:14.5px;font-weight:700;color:var(--pp-dark-ink,#0f172a);">Getting Started with Profess0rPay</div>
                    <div style="font-size:12.5px;color:var(--pp-dark-muted,#64748b);">Complete these quick steps to start accepting automated MFS &amp; Bank payments.</div>
                </div>
                <button type="button" onclick="try{localStorage.setItem('pp_hide_onboarding_<?= htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8') ?>','1');}catch(e){} var el=document.getElementById('pp-dash-onboarding'); if(el) el.style.display='none';" style="background:transparent;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:7px;padding:4px 10px;font-size:12px;font-weight:600;color:var(--pp-dark-muted,#64748b);cursor:pointer;">Dismiss</button>
            </div>
            <div class="row g-2">
                <div class="col-md-4">
                    <button type="button" onclick="load_content('Gateways','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/gateways','nav-item-gateways')" style="width:100%;text-align:left;padding:11px 13px;border-radius:10px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f8fafc);cursor:pointer;display:flex;align-items:center;gap:10px;">
                        <span style="width:24px;height:24px;border-radius:99px;flex:none;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;background:<?= $active_gateways_count > 0 ? '#059669' : '#2563eb' ?>;color:#fff;"><?= $active_gateways_count > 0 ? '✓' : '1' ?></span>
                        <span>
                            <span style="display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink,#0f172a);">Enable a Payment Gateway</span>
                            <span style="display:block;font-size:11.5px;color:var(--pp-dark-muted,#64748b);"><?= $active_gateways_count > 0 ? ($active_gateways_count . ' active') : 'Add bKash, Nagad, Rocket or Bank' ?></span>
                        </span>
                    </button>
                </div>
                <div class="col-md-4">
                    <button type="button" onclick="load_content('Devices','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/devices','nav-item-devices')" style="width:100%;text-align:left;padding:11px 13px;border-radius:10px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f8fafc);cursor:pointer;display:flex;align-items:center;gap:10px;">
                        <span style="width:24px;height:24px;border-radius:99px;flex:none;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;background:<?= $connected_devices_count > 0 ? '#059669' : '#2563eb' ?>;color:#fff;"><?= $connected_devices_count > 0 ? '✓' : '2' ?></span>
                        <span>
                            <span style="display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink,#0f172a);">Connect Companion App</span>
                            <span style="display:block;font-size:11.5px;color:var(--pp-dark-muted,#64748b);"><?= $connected_devices_count > 0 ? ($connected_devices_count . ' device paired') : 'Pair your phone for SMS auto-verify' ?></span>
                        </span>
                    </button>
                </div>
                <div class="col-md-4">
                    <button type="button" onclick="load_content('Payment Link','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/payment-link','nav-item-payment-link')" style="width:100%;text-align:left;padding:11px 13px;border-radius:10px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f8fafc);cursor:pointer;display:flex;align-items:center;gap:10px;">
                        <span style="width:24px;height:24px;border-radius:99px;flex:none;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;background:#2563eb;color:#fff;">3</span>
                        <span>
                            <span style="display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink,#0f172a);">Share Link or Connect API</span>
                            <span style="display:block;font-size:11.5px;color:var(--pp-dark-muted,#64748b);">Test checkout with your Payment Link</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
        <script data-cfasync="false">(function(){try{if(localStorage.getItem('pp_hide_onboarding_<?= htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8') ?>')==='1'){var el=document.getElementById('pp-dash-onboarding');if(el)el.style.display='none';}}catch(e){}})();</script>
        <?php endif; ?>

        <div class="row g-2 g-md-3 mb-3 mb-md-4">
            <div class="col-6 col-xl-3">
                <div class="dash-card dash-kpi">
                    <div>
                        <div class="dash-kpi-label">Today's Revenue</div>
                        <div class="dash-kpi-value"><?= number_format($todays_revenue, 2) ?><span class="dash-kpi-unit"><?= htmlspecialchars($brandCurrency, ENT_QUOTES, 'UTF-8') ?></span></div>
                        <div class="dash-kpi-sub">Completed today</div>
                    </div>
                    <div class="dash-kpi-icon green" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="dash-card dash-kpi">
                    <div>
                        <div class="dash-kpi-label">Pending Payments</div>
                        <div class="dash-kpi-value"><?= number_format($pending_payments) ?></div>
                        <div class="dash-kpi-sub">
                            <?php if ($pending_payments > 0): ?>
                                <button type="button" class="dash-kpi-link" id="dash-scroll-pending">Review pending &rarr;</button>
                            <?php else: ?>
                                All caught up
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="dash-kpi-icon amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="dash-card dash-kpi">
                    <div>
                        <div class="dash-kpi-label">Total Payments</div>
                        <div class="dash-kpi-value"><?= number_format($total_payments) ?></div>
                        <div class="dash-kpi-sub">Excluding initiated</div>
                    </div>
                    <div class="dash-kpi-icon cobalt" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h.01"/><path d="M11 15h2"/></svg>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="dash-card dash-kpi">
                    <div>
                        <div class="dash-kpi-label">Total Customers</div>
                        <div class="dash-kpi-value"><?= number_format($total_customers) ?></div>
                        <div class="dash-kpi-sub">Registered profiles</div>
                    </div>
                    <div class="dash-kpi-icon slate" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash-card mb-4" id="dash-pending-section">
            <div class="dash-card-head">
                <div class="dash-head-title-wrap">
                    <h3 class="dash-card-title">Pending Requests</h3>
                    <?php if ($pending_payments > 0): ?>
                        <span class="dash-count-pill"><?= number_format($pending_payments) ?> pending</span>
                    <?php endif; ?>
                </div>
                <button type="button" class="dash-head-link" onclick="load_content('Transaction','<?= htmlspecialchars($adminBaseUrl . '/transaction', ENT_QUOTES, 'UTF-8') ?>','nav-item-transaction')">View All &rarr;</button>
            </div>
            <?php if (($pending_query['status'] ?? false) == true && !empty($pending_query['response'])): ?>
            <div class="dash-table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Trx ID / Number</th>
                            <th>Date</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_query['response'] as $tx):
                            $dateFormatted   = convertUTCtoUserTZ($tx['created_date'], $tz_string, "M d, Y");
                            $timeFormatted   = convertUTCtoUserTZ($tx['created_date'], $tz_string, "h:i A");
                            $relTime         = $dashRelativeTime($tx['created_date'] ?? '');
                            $gateway_name    = $gateways_map[$tx['gateway_id']] ?? $tx['gateway_id'];
                            $gateway_label   = ($gateway_name && $gateway_name !== '--') ? $gateway_name : 'Unknown';
                            $methodTone      = $dashMethodTone($gateway_label);
                            $amountFormatted = number_format((float)$tx['amount'], 2, '.', '');
                            $txRef           = (string)($tx['ref'] ?? '');
                            $txTrx           = (string)($tx['trx_id'] ?? '');
                            $txSender        = (string)($tx['sender'] ?? '');
                            $customerInfo    = json_decode($tx['customer_info'] ?? '', true);
                            $custName        = (!empty($customerInfo['name']) && $customerInfo['name'] !== '--') ? $customerInfo['name'] : 'Guest';
                            $custContact     = (!empty($customerInfo['email']) && $customerInfo['email'] !== '--') ? $customerInfo['email'] : ((!empty($customerInfo['mobile']) && $customerInfo['mobile'] !== '--') ? $customerInfo['mobile'] : '');
                            $summaryText     = $amountFormatted . ' ' . ($tx['currency'] ?? '') . ' (' . $gateway_label . ')';
                            $shortRef        = (strlen($txRef) > 18) ? (substr($txRef, 0, 10) . '…' . substr($txRef, -6)) : $txRef;
                        ?>
                        <tr data-pending-ref="<?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?>">
                            <td><span class="dash-method-badge tone-<?= htmlspecialchars($methodTone, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($gateway_label, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <div class="dash-cell-main"><?= htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($custContact !== ''): ?>
                                    <div class="dash-cell-sub"><?= htmlspecialchars($custContact, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="dash-amount"><?= $amountFormatted ?></span><span class="dash-currency"><?= htmlspecialchars($tx['currency'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <?php
                                    $primaryId = ($txTrx !== '' && $txTrx !== '--') ? $txTrx : (($txSender !== '' && $txSender !== '--') ? $txSender : '');
                                    $showSenderSub = ($txSender !== '' && $txSender !== '--' && strcasecmp($txSender, $primaryId) !== 0);
                                ?>
                                <div class="dash-id-stack">
                                    <div class="dash-cell-main"><?= htmlspecialchars($primaryId !== '' ? $primaryId : 'N/A', ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($showSenderSub): ?>
                                        <div class="dash-cell-sub"><?= htmlspecialchars($txSender, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="dash-cell-main">
                                    <?= htmlspecialchars($dateFormatted, ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($relTime !== ''): ?><span class="dash-rel-badge"><?= htmlspecialchars($relTime, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                </div>
                                <div class="dash-cell-sub"><?= htmlspecialchars($timeFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td style="text-align:right;">
                                <?php if ($allowApprove): ?>
                                    <div class="dash-row-actions">
                                        <button type="button" class="dash-act-btn approve dash-tx-action" data-ref="<?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?>" data-action="approved" data-summary="<?= htmlspecialchars($summaryText, ENT_QUOTES, 'UTF-8') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Approve</button>
                                        <button type="button" class="dash-act-btn reject dash-tx-action" data-ref="<?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?>" data-action="canceled" data-summary="<?= htmlspecialchars($summaryText, ENT_QUOTES, 'UTF-8') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>Reject</button>
                                    </div>
                                <?php else: ?>
                                    <span class="dash-cell-sub">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="dash-all-clear">
                <span class="dash-all-clear-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                <span>All caught up &mdash; no pending requests waiting for approval right now.</span>
            </div>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-8">
                <div class="dash-card h-100">
                    <div class="dash-card-head">
                        <div class="dash-head-title-wrap">
                            <h3 class="dash-card-title">Revenue Overview</h3>
                            <span class="dashboard-transaction-statistics-loading"></span>
                        </div>
                        <select class="form-select form-select-sm dash-select" id="dateFilter-transaction-statistics" aria-label="Revenue period" style="width:auto;">
                            <option value="today">Today</option>
                            <option value="yesterday">Yesterday</option>
                            <option value="this_month" selected>This Month</option>
                            <option value="this_year">This Year</option>
                        </select>
                    </div>
                    <div class="dash-chart-body">
                        <div class="dash-rev-strip" id="dash-rev-summary">
                            <div class="dash-rev-metric">
                                <span class="dash-rev-label"><span class="dash-rev-dot" style="background:#2563eb;"></span>Total Transactions</span>
                                <span class="dash-rev-val" id="dash-rev-total">0</span>
                            </div>
                            <div class="dash-rev-metric">
                                <span class="dash-rev-label"><span class="dash-rev-dot" style="background:#10b981;"></span>Completed</span>
                                <span class="dash-rev-val" id="dash-rev-completed">0</span>
                            </div>
                            <div class="dash-rev-metric">
                                <span class="dash-rev-label">Completion Rate</span>
                                <span class="dash-rev-val" id="dash-rev-rate">&mdash;</span>
                            </div>
                        </div>
                        <div id="chart-transaction-statistics" style="min-height: 270px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="d-flex flex-column gap-3 h-100">
                    <?php
                        arsort($payment_methods);
                        $pmTotalCount = array_sum($payment_methods);
                        $pmColorMap = [
                            'bkash'   => '#e11d48',
                            'nagad'   => '#ea580c',
                            'rocket'  => '#7c3aed',
                            'upay'    => '#2563eb',
                            'cellfin' => '#059669',
                            'bank'    => '#4f46e5',
                            'default' => '#2563eb'
                        ];
                    ?>
                    <div class="dash-card flex-fill">
                        <div class="dash-card-head">
                            <h3 class="dash-card-title">Payment Methods (30 Days)</h3>
                            <span class="dash-cell-sub"><?= number_format($pmTotalCount) ?> total</span>
                        </div>
                        <div class="dash-chart-body">
                            <?php if ($pmTotalCount > 0): ?>
                                <div class="dash-pm-list">
                                    <?php foreach (array_slice($payment_methods, 0, 5, true) as $pmLabel => $pmCount):
                                        $pmPct  = round(($pmCount / $pmTotalCount) * 100);
                                        $pmTone = $dashMethodTone($pmLabel);
                                        $pmHex  = $pmColorMap[$pmTone] ?? '#2563eb';
                                    ?>
                                    <div class="dash-pm-row">
                                        <div class="dash-pm-head">
                                            <span class="dash-pm-name" title="<?= htmlspecialchars($pmLabel, ENT_QUOTES, 'UTF-8') ?>">
                                                <span class="dash-pm-dot" style="background:<?= $pmHex ?>;"></span>
                                                <?= htmlspecialchars($pmLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span class="dash-pm-meta"><?= number_format($pmCount) ?><span class="dash-pm-pct">(<?= $pmPct ?>%)</span></span>
                                        </div>
                                        <div class="dash-pm-track">
                                            <div class="dash-pm-fill" style="width:<?= max(4, $pmPct) ?>%;background:<?= $pmHex ?>;"></div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="dash-empty py-3">No payment method activity in the last 30 days.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php
                        $stCompleted = (int)($analytics_30_days['completed'] ?? 0);
                        $stPending   = (int)($analytics_30_days['pending'] ?? 0);
                        $stFailed    = (int)($analytics_30_days['failed'] ?? 0);
                        $stTotal     = $stCompleted + $stPending + $stFailed;
                        $stCompPct   = $stTotal > 0 ? round(($stCompleted / $stTotal) * 100) : 0;
                        $stPendPct   = $stTotal > 0 ? round(($stPending / $stTotal) * 100) : 0;
                        $stFailPct   = $stTotal > 0 ? round(($stFailed / $stTotal) * 100) : 0;
                    ?>
                    <div class="dash-card flex-fill">
                        <div class="dash-card-head">
                            <h3 class="dash-card-title">Transaction Status (30 Days)</h3>
                        </div>
                        <div class="dash-chart-body">
                            <div class="dash-status-hero">
                                <div>
                                    <span class="dash-status-rate"><?= $stTotal > 0 ? ($stCompPct . '%') : '—' ?></span>
                                    <span class="dash-status-rate-label">Success rate</span>
                                </div>
                                <span class="dash-status-total"><?= number_format($stTotal) ?> total</span>
                            </div>

                            <div class="dash-seg-bar" role="img" aria-label="Transaction status breakdown">
                                <?php if ($stCompleted > 0): ?><div class="dash-seg-part completed" style="width:<?= $stCompPct ?>%;"></div><?php endif; ?>
                                <?php if ($stPending > 0): ?><div class="dash-seg-part pending" style="width:<?= $stPendPct ?>%;"></div><?php endif; ?>
                                <?php if ($stFailed > 0): ?><div class="dash-seg-part failed" style="width:<?= $stFailPct ?>%;"></div><?php endif; ?>
                            </div>

                            <div class="dash-status-grid">
                                <div class="dash-status-tile">
                                    <div class="dash-status-tile-head"><span class="dash-rev-dot" style="background:#10b981;"></span>Completed</div>
                                    <div class="dash-status-tile-val"><?= number_format($stCompleted) ?></div>
                                    <div class="dash-status-tile-pct"><?= $stCompPct ?>%</div>
                                </div>
                                <div class="dash-status-tile">
                                    <div class="dash-status-tile-head"><span class="dash-rev-dot" style="background:#f59e0b;"></span>Pending</div>
                                    <div class="dash-status-tile-val"><?= number_format($stPending) ?></div>
                                    <div class="dash-status-tile-pct"><?= $stPendPct ?>%</div>
                                </div>
                                <div class="dash-status-tile">
                                    <div class="dash-status-tile-head"><span class="dash-rev-dot" style="background:#ef4444;"></span>Failed</div>
                                    <div class="dash-status-tile-val"><?= number_format($stFailed) ?></div>
                                    <div class="dash-status-tile-pct"><?= $stFailPct ?>%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-head">
                <h3 class="dash-card-title">Recent Transactions</h3>
                <button type="button" class="dash-head-link" onclick="load_content('Transaction','<?= htmlspecialchars($adminBaseUrl . '/transaction', ENT_QUOTES, 'UTF-8') ?>','nav-item-transaction')">View All &rarr;</button>
            </div>
            <div class="dash-table-wrap">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Amount</th>
                            <th>Trx ID / Number</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (($completed_query['status'] ?? false) == true && !empty($completed_query['response'])): ?>
                            <?php foreach ($completed_query['response'] as $tx):
                                $dateFormatted = convertUTCtoUserTZ($tx['created_date'], $tz_string, "M d, Y");
                                $timeFormatted = convertUTCtoUserTZ($tx['created_date'], $tz_string, "h:i A");
                                $gateway_name  = $gateways_map[$tx['gateway_id']] ?? $tx['gateway_id'];
                                $gateway_label = ($gateway_name && $gateway_name !== '--') ? $gateway_name : 'Unknown';
                                $methodTone    = $dashMethodTone($gateway_label);
                                $txTrx         = (string)($tx['trx_id'] ?? '');
                                $txSender      = (string)($tx['sender'] ?? '');
                                $primaryId     = ($txTrx !== '' && $txTrx !== '--') ? $txTrx : (($txSender !== '' && $txSender !== '--') ? $txSender : '');
                                $showSenderSub = ($txSender !== '' && $txSender !== '--' && strcasecmp($txSender, $primaryId) !== 0);
                            ?>
                            <tr>
                                <td><span class="dash-method-badge tone-<?= htmlspecialchars($methodTone, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($gateway_label, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><span class="dash-amount positive">+<?= number_format((float)$tx['amount'], 2, '.', '') ?></span><span class="dash-currency"><?= htmlspecialchars($tx['currency'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="dash-id-stack">
                                        <div class="dash-cell-main"><?= htmlspecialchars($primaryId !== '' ? $primaryId : 'N/A', ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php if ($showSenderSub): ?>
                                            <div class="dash-cell-sub"><?= htmlspecialchars($txSender, ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><span class="dash-status-pill">Completed</span></td>
                                <td>
                                    <div class="dash-cell-main"><?= htmlspecialchars($dateFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="dash-cell-sub"><?= htmlspecialchars($timeFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="dash-empty">No recent transactions yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <dialog id="dash-confirm" class="dash-dialog" aria-labelledby="dash-confirm-title">
        <form id="dash-confirm-form">
            <header><h3 id="dash-confirm-title">Confirm Action</h3></header>
            <div class="dash-dialog-body">
                <p id="dash-confirm-desc">Are you sure you want to continue?</p>
                <div id="dash-confirm-error" class="dash-dialog-error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="dash-dialog-btn" data-action="close-dash-confirm">Cancel</button>
                <button type="submit" class="dash-dialog-btn" id="dash-confirm-submit">Confirm</button>
            </footer>
        </form>
    </dialog>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL  = <?= json_encode($adminBaseUrl . '/dashboard'); ?>;
    var DASHBOARD_URL = <?= json_encode($adminBaseUrl . '/dashboard'); ?>;
    var FALLBACK_CSRF = <?= json_encode($csrf_token); ?>;
    var PM_DATA       = <?= json_encode($payment_methods); ?>;
    var STATUS_DATA   = <?= json_encode($analytics_30_days); ?>;

    var pendingRef    = '';
    var pendingAction = '';

    $(document).off('.dashPage');

    function isDarkTheme() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark' ||
               document.body.getAttribute('data-bs-theme') === 'dark';
    }

    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]');
        return (el && el.value) ? el.value : FALLBACK_CSRF;
    }

    function syncCsrf(token) {
        if (!token) return;
        FALLBACK_CSRF = token;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (input) {
            input.value = token;
        });
    }

    function showNotice(type, title, description) {
        var isSuccess = type === 'success';
        var svg = isSuccess
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M9 12l2 2l4 -4"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>';
        if (typeof createToast === 'function') {
            createToast({
                title: title || (isSuccess ? 'Success' : 'Something Wrong!'),
                description: description || 'Please try again.',
                svg: svg,
                timeout: 5500,
                top: 70
            });
        }
    }

    function openConfirm(ref, actionID, summary) {
        pendingRef = ref || '';
        pendingAction = actionID || '';
        var dialog = document.getElementById('dash-confirm');
        var title  = document.getElementById('dash-confirm-title');
        var desc   = document.getElementById('dash-confirm-desc');
        var err    = document.getElementById('dash-confirm-error');
        var submit = document.getElementById('dash-confirm-submit');
        if (!dialog) return;

        var isApprove = pendingAction === 'approved';
        if (title) title.textContent = isApprove ? 'Approve Transaction?' : 'Reject Transaction?';
        if (desc) {
            desc.textContent = isApprove
                ? 'Mark ' + (summary || 'this transaction') + ' as completed?'
                : 'Reject and cancel ' + (summary || 'this transaction') + '? This cannot be undone.';
        }
        if (err) {
            err.hidden = true;
            err.textContent = '';
        }
        if (submit) {
            submit.disabled = false;
            submit.className = 'dash-dialog-btn ' + (isApprove ? 'approve' : 'reject');
            submit.textContent = isApprove ? 'Approve' : 'Reject';
        }
        dialog.showModal();
    }

    function closeConfirm() {
        var dialog = document.getElementById('dash-confirm');
        if (dialog && dialog.open) dialog.close();
        pendingRef = '';
        pendingAction = '';
    }

    function load_dashboard_transaction_statistics() {
        var dateEl = document.getElementById('dateFilter-transaction-statistics');
        var dateVal = dateEl ? dateEl.value : 'this_month';
        var loader = document.querySelector('#dash-workspace .dashboard-transaction-statistics-loading');
        if (loader) loader.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: {
                action: 'dashboard-transaction-statistics',
                csrf_token: getCsrf(),
                date: dateVal,
                start: '',
                end: ''
            },
            dataType: 'json',
            success: function (res) {
                if (loader) loader.innerHTML = '';
                syncCsrf(res && res.csrf_token);
                if (!res || res.status !== 'true') return;

                var target = document.getElementById('chart-transaction-statistics');
                if (!target) return;
                if (window.chartTransactionStatistics) {
                    try { window.chartTransactionStatistics.destroy(); } catch (e) {}
                    window.chartTransactionStatistics = null;
                }

                var dark = isDarkTheme();
                var totalSeries = Array.isArray(res.total) ? res.total.map(Number) : [];
                var completeSeries = Array.isArray(res.complete) ? res.complete.map(Number) : [];
                var sumTotal = totalSeries.reduce(function (a, b) { return a + (b || 0); }, 0);
                var sumComp  = completeSeries.reduce(function (a, b) { return a + (b || 0); }, 0);
                var maxVal   = Math.max.apply(null, totalSeries.concat(completeSeries, [0]));

                var elTotal = document.getElementById('dash-rev-total');
                var elComp  = document.getElementById('dash-rev-completed');
                var elRate  = document.getElementById('dash-rev-rate');
                if (elTotal) elTotal.textContent = sumTotal.toLocaleString();
                if (elComp)  elComp.textContent  = sumComp.toLocaleString();
                if (elRate)  elRate.textContent  = sumTotal > 0 ? Math.round((sumComp / sumTotal) * 100) + '%' : '—';

                var isMobileChart = window.innerWidth < 768;
                var labelCount = Array.isArray(res.labels) ? res.labels.length : 0;

                window.chartTransactionStatistics = new ApexCharts(target, {
                    chart: {
                        type: 'bar',
                        height: isMobileChart ? 230 : 270,
                        fontFamily: 'inherit',
                        background: 'transparent',
                        toolbar: { show: false },
                        animations: { enabled: true, speed: 320 }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: totalSeries.length > 20 ? (isMobileChart ? '72%' : '62%') : '44%',
                            borderRadius: isMobileChart ? 3 : 5,
                            borderRadiusApplication: 'end'
                        }
                    },
                    stroke: { show: true, width: isMobileChart ? 1 : 2, colors: ['transparent'] },
                    dataLabels: { enabled: false },
                    series: [
                        { name: 'Total', data: totalSeries },
                        { name: 'Completed', data: completeSeries }
                    ],
                    xaxis: {
                        categories: res.labels || [],
                        tickAmount: (isMobileChart && labelCount > 10) ? 6 : undefined,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: {
                            rotate: 0,
                            hideOverlappingLabels: true,
                            trim: true,
                            style: { colors: dark ? '#a1a1aa' : '#71717a', fontSize: isMobileChart ? '10.5px' : '11.5px' }
                        }
                    },
                    yaxis: {
                        min: 0,
                        max: maxVal < 4 ? 4 : undefined,
                        tickAmount: 4,
                        forceNiceScale: true,
                        labels: {
                            style: { colors: dark ? '#a1a1aa' : '#71717a', fontSize: isMobileChart ? '11px' : '12px' },
                            formatter: function (v) { return Math.round(v); }
                        }
                    },
                    grid: { strokeDashArray: 4, borderColor: dark ? '#27272a' : '#f1f5f9' },
                    tooltip: {
                        theme: dark ? 'dark' : 'light',
                        y: { formatter: function (v) { return v + ' tx'; } }
                    },
                    legend: { show: false },
                    colors: ['#2563eb', '#10b981'],
                    responsive: [{
                        breakpoint: 768,
                        options: {
                            chart: { height: 230 },
                            xaxis: {
                                tickAmount: labelCount > 10 ? 6 : undefined,
                                labels: {
                                    rotate: 0,
                                    hideOverlappingLabels: true,
                                    style: { fontSize: '10.5px' }
                                }
                            }
                        }
                    }]
                });
                window.chartTransactionStatistics.render();
            },
            error: function () {
                if (loader) loader.innerHTML = '';
            }
        });
    }

    function initAdvancedAnalytics() {}

    $(document).on('pp-theme-change.dashPage', function () {
        const chart = window.chartTransactionStatistics;
        if (!chart || !chart.el?.isConnected) return;
        const dark = isDarkTheme();
        const labels = { style: { colors: dark ? '#a1a1aa' : '#71717a' } };
        chart.updateOptions({
            xaxis: { labels },
            yaxis: { labels },
            grid: { borderColor: dark ? '#27272a' : '#f1f5f9' },
            tooltip: { theme: dark ? 'dark' : 'light' }
        }, false, false);
    });

    $(document).on('change.dashPage', '#dateFilter-transaction-statistics', function () {
        load_dashboard_transaction_statistics();
    });

    $(document).on('click.dashPage', '#dash-scroll-pending', function () {
        var el = document.getElementById('dash-pending-section');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    $(document).on('click.dashPage', '#dash-workspace .dash-tx-action', function () {
        openConfirm(
            this.getAttribute('data-ref'),
            this.getAttribute('data-action'),
            this.getAttribute('data-summary')
        );
    });

    $(document).on('click.dashPage', '[data-action="close-dash-confirm"]', function () {
        closeConfirm();
    });

    $(document).on('click.dashPage', function (e) {
        var dialog = document.getElementById('dash-confirm');
        if (dialog && dialog.open && e.target === dialog) {
            closeConfirm();
        }
    });

    $(document).on('submit.dashPage', '#dash-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingRef || !pendingAction) return;

        var err    = document.getElementById('dash-confirm-error');
        var submit = document.getElementById('dash-confirm-submit');
        if (err) { err.hidden = true; err.textContent = ''; }
        if (submit) { submit.disabled = true; submit.textContent = 'Processing...'; }

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: {
                action: 'transaction-bulk-action',
                csrf_token: getCsrf(),
                actionID: pendingAction,
                selected_ids: JSON.stringify([pendingRef])
            },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    closeConfirm();
                    showNotice('success', res.title, res.message);
                    if (typeof load_content === 'function') {
                        load_content('Dashboard', DASHBOARD_URL, 'nav-item-dashboard');
                    } else {
                        window.location.reload();
                    }
                } else {
                    if (err) {
                        err.textContent = (res && res.message) || 'Could not update transaction.';
                        err.hidden = false;
                    }
                    if (submit) {
                        submit.disabled = false;
                        submit.textContent = pendingAction === 'approved' ? 'Approve' : 'Reject';
                    }
                }
            },
            error: function () {
                if (err) {
                    err.textContent = 'Network error while updating transaction.';
                    err.hidden = false;
                }
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = pendingAction === 'approved' ? 'Approve' : 'Reject';
                }
            }
        });
    });

    window.quickActionItem = function (itemID, actionID) {
        openConfirm(itemID, actionID, '');
    };
    window.handleFilterChangeTransactionStatistics = function () {
        load_dashboard_transaction_statistics();
    };

    (function waitForApexCharts() {
        if (typeof ApexCharts !== 'undefined') {
            load_dashboard_transaction_statistics();
            initAdvancedAnalytics();
        } else {
            setTimeout(waitForApexCharts, 200);
        }
    })();
})(jQuery);
</script>
