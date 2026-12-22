<?php
if (!defined('Profess0rPay_INIT')) {
    exit('Direct access not allowed');
}

$whRole = $global_user_response['response'][0]['role'] ?? '';
if ($whRole !== '' && $whRole !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

$whRows = [];
$whUnavailable = false;
$whLimit = get_env('geneal-application-settings-webhook_attempts_limit');
$whLimit = ($whLimit === '' || $whLimit === '--' || (int)$whLimit < 1) ? 5 : (int)$whLimit;

$whCounts = ['all' => 0, 'completed' => 0, 'pending' => 0, 'canceled' => 0];
$brandTz = $global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka';
if ($brandTz === '' || $brandTz === '--') $brandTz = 'Asia/Dhaka';

try {
    $pdo = connectDatabase();
    if (!$pdo) {
        throw new RuntimeException('Database unavailable');
    }
    $st = $pdo->query("SELECT id, ref, brand_id, payload, url, attempts, response_body, http_code, status, created_date, updated_date
        FROM `{$db_prefix}webhook_log` ORDER BY id DESC LIMIT 300");
    if ($st) {
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $payloadDecoded = json_decode((string)($r['payload'] ?? ''), true);
            $ppId = is_array($payloadDecoded) ? (string)($payloadDecoded['pp_id'] ?? '') : '';
            $txStatus = is_array($payloadDecoded) ? (string)($payloadDecoded['status'] ?? '') : '';
            $txAmt = is_array($payloadDecoded) ? trim((string)($payloadDecoded['amount'] ?? '') . ' ' . (string)($payloadDecoded['currency'] ?? '')) : '';
            $stKey = (string)($r['status'] ?? 'pending');
            if (!isset($whCounts[$stKey])) $stKey = 'pending';
            $whCounts['all']++;
            $whCounts[$stKey]++;

            $dispTime = (string)($r['updated_date'] ?: ($r['created_date'] ?? ''));
            if ($dispTime !== '' && $dispTime !== '--' && function_exists('convertUTCtoUserTZ')) {
                try {
                    $dispTime = convertUTCtoUserTZ($dispTime, $brandTz, 'M d, Y h:i A');
                } catch (Throwable $e) {}
            }

            $whRows[] = [
                'id'            => (int)$r['id'],
                'ref'           => (string)($r['ref'] ?? ''),
                'pp_id'         => $ppId,
                'tx_status'     => $txStatus,
                'tx_amount'     => $txAmt,
                'url'           => (string)($r['url'] ?? ''),
                'attempts'      => (int)($r['attempts'] ?? 0),
                'http_code'     => (string)($r['http_code'] ?? '0'),
                'status'        => $stKey,
                'payload'       => (string)($r['payload'] ?? ''),
                'response_body' => (string)($r['response_body'] ?? '--'),
                'time'          => $dispTime,
            ];
        }
    }
} catch (Throwable $e) {
    $whUnavailable = true;
}

$whSelfUrl     = $site_url . $path_admin . '/system-logs/webhooks';
$logsSelfUrl   = $site_url . $path_admin . '/system-logs';
$whEndpointUrl = $site_url . $path_admin . '/dashboard';
?>

<style>
<?php
$whBaseStyles = @file_get_contents(__DIR__ . '/../sms-data/style.css');
if (is_string($whBaseStyles)) {
    echo str_replace(
        ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
        ['#wh-logs-workspace', '#wh-summary', '#wh-pagination', '#wh-filter-count'],
        $whBaseStyles
    );
}
?>
#wh-logs-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit;color:#111827}
#wh-logs-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#wh-logs-workspace .sms-panel{width:100%;flex:1 1 auto}
#wh-logs-workspace .sms-search input{box-shadow:none}
#wh-logs-workspace .wh-count-pill{display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;background:#f4f4f5;color:#52525b;font-size:12px;font-weight:600}
#wh-logs-workspace .wh-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:600;white-space:nowrap}
#wh-logs-workspace .wh-badge.is-completed{background:#ecfdf5;color:#059669;border:1px solid #a7f3d0}
#wh-logs-workspace .wh-badge.is-pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
#wh-logs-workspace .wh-badge.is-canceled{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
#wh-logs-workspace .wh-http{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;font-weight:700}
#wh-logs-workspace .wh-http.ok{background:#ecfdf5;color:#047857}
#wh-logs-workspace .wh-http.err{background:#fef2f2;color:#b91c1c}
#wh-logs-workspace .wh-url{max-width:290px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;color:#334155}
#wh-logs-workspace .wh-ref{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;font-weight:600;color:#0f172a}
#wh-logs-workspace .wh-sub{font-size:11.5px;color:#64748b;margin-top:2px}
#wh-logs-workspace .wh-actions{display:inline-flex;align-items:center;gap:6px}
#wh-logs-workspace .wh-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:7px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s}
#wh-logs-workspace .wh-btn:hover{border-color:#cbd5e1;background:#f8fafc;color:#0f172a}
#wh-logs-workspace .wh-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#wh-logs-workspace .wh-btn.primary:hover{background:#1d4ed8}
#wh-logs-workspace .wh-btn:disabled{opacity:.6;cursor:not-allowed}
#wh-logs-workspace .wh-table-wrap{overflow-x:auto}
#wh-logs-workspace table.wh-tbl{width:100%;border-collapse:collapse;font-size:13px}
#wh-logs-workspace table.wh-tbl th{text-align:left;padding:11px 14px;font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:#64748b;border-bottom:1px solid #e5e7eb;background:#f9fafb;white-space:nowrap}
#wh-logs-workspace table.wh-tbl td{padding:12px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle}
#wh-logs-workspace table.wh-tbl tbody tr:hover{background:#f8fafc}
#wh-logs-workspace .wh-empty{padding:48px 20px;text-align:center;color:#64748b}
#wh-logs-workspace .wh-empty h4{margin:10px 0 4px;font-size:15px;font-weight:600;color:#0f172a}
#wh-logs-workspace .wh-modal-backdrop{position:fixed;inset:0;z-index:1060;background:rgba(15,23,42,.5);display:none;align-items:center;justify-content:center;padding:20px}
#wh-logs-workspace .wh-modal-backdrop.is-open{display:flex}
#wh-logs-workspace .wh-dialog{width:100%;max-width:680px;max-height:85vh;display:flex;flex-direction:column;background:#fff;border-radius:14px;border:1px solid #e2e8f0;box-shadow:0 24px 60px rgba(15,23,42,.22);overflow:hidden}
#wh-logs-workspace .wh-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb}
#wh-logs-workspace .wh-dialog-head h4{margin:0;font-size:15px;font-weight:700;color:#0f172a}
#wh-logs-workspace .wh-dialog-body{padding:16px 18px;overflow-y:auto;display:flex;flex-direction:column;gap:14px}
#wh-logs-workspace .wh-dialog-body pre{margin:0;padding:12px 14px;border-radius:9px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;line-height:1.5;max-height:220px;overflow:auto;white-space:pre-wrap;word-break:break-word;color:#0f172a}
#wh-logs-workspace .wh-dialog-lbl{font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;margin-bottom:5px;display:flex;align-items:center;justify-content:space-between}
#wh-logs-workspace .wh-filter-pills{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
#wh-logs-workspace .wh-pill{padding:5px 11px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;color:#475569;font-size:12.5px;font-weight:600;cursor:pointer;transition:all .15s}
#wh-logs-workspace .wh-pill.is-active{background:#0f172a;border-color:#0f172a;color:#fff}
[data-bs-theme="dark"] #wh-logs-workspace{color:#f4f4f5}
[data-bs-theme="dark"] #wh-logs-workspace .wh-count-pill{background:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl th{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl td{border-color:#27272a}
[data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl tbody tr:hover{background:rgba(255,255,255,.03)}
[data-bs-theme="dark"] #wh-logs-workspace .wh-url{color:#cbd5e1}
[data-bs-theme="dark"] #wh-logs-workspace .wh-ref{color:#f4f4f5}
[data-bs-theme="dark"] #wh-logs-workspace .wh-btn{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #wh-logs-workspace .wh-btn:hover{background:#27272a}
[data-bs-theme="dark"] #wh-logs-workspace .wh-dialog{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #wh-logs-workspace .wh-dialog-head{border-color:#27272a}
[data-bs-theme="dark"] #wh-logs-workspace .wh-dialog-head h4{color:#f4f4f5}
[data-bs-theme="dark"] #wh-logs-workspace .wh-dialog-body pre{background:#111114;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #wh-logs-workspace .wh-pill{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #wh-logs-workspace .wh-pill.is-active{background:#2563eb;border-color:#2563eb;color:#fff}

@media (max-width: 767.98px){
    .wh-head-actions{width:100%;display:flex;flex-wrap:wrap;gap:6px !important;margin-top:6px}
    .wh-head-actions .btn{flex:1 1 auto;height:35px !important;padding:0 10px !important;font-size:12.5px !important;justify-content:center}
    #wh-logs-workspace{padding:0 4px 24px}
    #wh-logs-workspace .sms-tabs{max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none;flex-wrap:nowrap}
    #wh-logs-workspace .sms-tabs::-webkit-scrollbar{display:none}
    #wh-logs-workspace .sms-tabs button{white-space:nowrap;flex-shrink:0}
    #wh-logs-workspace .sms-toolbar{padding:12px !important;gap:10px !important}
    #wh-logs-workspace .wh-filter-pills{width:100%;overflow-x:auto;flex-wrap:nowrap;-webkit-overflow-scrolling:touch;scrollbar-width:none;padding-bottom:2px}
    #wh-logs-workspace .wh-filter-pills::-webkit-scrollbar{display:none}
    #wh-logs-workspace .wh-pill{white-space:nowrap;flex-shrink:0;font-size:12px;padding:5px 10px}
    #wh-logs-workspace .sms-search{width:100% !important;max-width:none !important}
    #wh-logs-workspace .wh-table-wrap{overflow-x:visible;padding:0 10px 12px}
    #wh-logs-workspace table.wh-tbl,
    #wh-logs-workspace table.wh-tbl tbody{display:block;width:100%}
    #wh-logs-workspace table.wh-tbl thead{display:none}
    #wh-logs-workspace table.wh-tbl tbody tr{display:grid;grid-template-columns:1fr auto;gap:8px 10px;padding:13px 12px;margin-top:10px;border:1px solid #e5e7eb;border-radius:12px;background:#fff;box-shadow:0 1px 2px rgba(15,23,42,.04)}
    #wh-logs-workspace table.wh-tbl tbody tr:hover{background:#fff}
    #wh-logs-workspace table.wh-tbl td{display:block;padding:0 !important;border:none !important;text-align:left !important;white-space:normal !important}
    #wh-logs-workspace table.wh-tbl td[data-col="tx"]{grid-column:1;grid-row:1;min-width:0}
    #wh-logs-workspace table.wh-tbl td[data-col="status"]{grid-column:2;grid-row:1;justify-self:end;align-self:start}
    #wh-logs-workspace table.wh-tbl td[data-col="url"]{grid-column:1 / -1;grid-row:2;padding:7px 9px !important;border-radius:8px;background:#f8fafc;border:1px solid #f1f5f9 !important}
    #wh-logs-workspace table.wh-tbl td[data-col="url"] .wh-url{max-width:none;white-space:normal;word-break:break-all;font-size:11.5px;line-height:1.4}
    #wh-logs-workspace table.wh-tbl td[data-col="http"]{grid-column:1;grid-row:3;display:flex;align-items:center;gap:8px}
    #wh-logs-workspace table.wh-tbl td[data-col="http"]::before{content:"HTTP";font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase}
    #wh-logs-workspace table.wh-tbl td[data-col="attempts"]{grid-column:2;grid-row:3;justify-self:end;font-size:12px;color:#475569}
    #wh-logs-workspace table.wh-tbl td[data-col="attempts"]::before{content:"Attempts: ";color:#64748b;font-weight:500}
    #wh-logs-workspace table.wh-tbl td[data-col="time"]{grid-column:1 / -1;grid-row:4;font-size:11.5px !important;color:#64748b}
    #wh-logs-workspace table.wh-tbl td[data-col="actions"]{grid-column:1 / -1;grid-row:5;padding-top:8px !important;border-top:1px solid #f1f5f9 !important}
    #wh-logs-workspace table.wh-tbl td[data-col="actions"] .wh-actions{display:flex;width:100%;gap:8px}
    #wh-logs-workspace table.wh-tbl td[data-col="actions"] .wh-btn{flex:1;justify-content:center;padding:7px 10px;font-size:12.5px}
    [data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl tbody tr{background:#18181b;border-color:#27272a}
    [data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl td[data-col="url"]{background:#111114;border-color:#27272a !important}
    [data-bs-theme="dark"] #wh-logs-workspace table.wh-tbl td[data-col="actions"]{border-top-color:#27272a !important}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Webhook Logs</span></div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 id="wh-logs-heading" class="page-title mb-0">Webhook Delivery Logs</h2>
                    <span class="wh-count-pill"><?= $whCounts['all'] ?> <?= $whCounts['all'] === 1 ? 'delivery' : 'deliveries' ?> &middot; Max <?= $whLimit ?> retries</span>
                </div>
            </div>
            <div class="col-12 col-md-auto ms-md-auto d-print-none">
                <div class="btn-list align-items-center gap-2 wh-head-actions">
                    <button type="button" class="btn" onclick="load_content('Webhook Logs','<?= htmlspecialchars($whSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')" style="border-radius:8px;height:38px;font-weight:600;">Refresh</button>
                    <button type="button" class="btn btn-primary" id="wh-retry-all-btn" <?= $whCounts['pending'] === 0 ? 'disabled' : '' ?> style="border-radius:8px;height:38px;font-weight:600;">
                        Retry Pending (<?= $whCounts['pending'] ?>)
                    </button>
                    <button type="button" class="btn btn-outline-danger" id="wh-clear-completed-btn" <?= $whCounts['completed'] === 0 ? 'disabled' : '' ?> style="border-radius:8px;height:38px;font-weight:600;">
                        Clear Delivered
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<section id="wh-logs-workspace" class="page-body" aria-labelledby="wh-logs-heading">
    <div class="container-xl">
        <div class="sms-tabs" role="tablist" aria-label="Logs and activity views">
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('System Logs','<?= htmlspecialchars($logsSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M3.25 3A2.25 2.25 0 0 0 1 5.25v9.5A2.25 2.25 0 0 0 3.25 17h13.5A2.25 2.25 0 0 0 19 14.75v-9.5A2.25 2.25 0 0 0 16.75 3H3.25Zm2.28 4.22a.75.75 0 0 0-1.06 1.06L6.19 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06l2.25-2.25a.75.75 0 0 0 0-1.06L5.53 7.22Zm4.72 4.03a.75.75 0 0 0 0 1.5h4a.75.75 0 0 0 0-1.5h-4Z" clip-rule="evenodd"/></svg>
                System Logs
            </button>
            <button type="button" role="tab" aria-pressed="true"
                onclick="load_content('Webhook Logs','<?= htmlspecialchars($whSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M12.232 4.232a2.5 2.5 0 0 1 3.536 3.536l-1.225 1.224a.75.75 0 0 0 1.061 1.06l1.224-1.224a4 4 0 0 0-5.656-5.656l-3 3a4 4 0 0 0 .225 5.865.75.75 0 0 0 .977-1.138 2.5 2.5 0 0 1-.142-3.667l3-3Z"/><path d="M11.603 7.963a.75.75 0 0 0-.977 1.138 2.5 2.5 0 0 1 .142 3.667l-3 3a2.5 2.5 0 0 1-3.536-3.536l1.225-1.224a.75.75 0 0 0-1.061-1.06l-1.224 1.224a4 4 0 1 0 5.656 5.656l3-3a4 4 0 0 0-.225-5.865Z"/></svg>
                Webhook Logs
            </button>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Activities','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/activities','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                Activity Log
            </button>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Login &amp; Sessions','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/activities?view=sessions','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h11.5A2.25 2.25 0 0 1 18 4.25v8.5A2.25 2.25 0 0 1 15.75 15h-3.105a3.501 3.501 0 0 0 1.1 1.677A.75.75 0 0 1 13.26 18H6.74a.75.75 0 0 1-.484-1.323A3.501 3.501 0 0 0 7.355 15H4.25A2.25 2.25 0 0 1 2 12.75v-8.5Zm1.5 0a.75.75 0 0 1 .75-.75h11.5a.75.75 0 0 1 .75.75v7.5a.75.75 0 0 1-.75.75H4.25a.75.75 0 0 1-.75-.75v-7.5Z" clip-rule="evenodd"/></svg>
                Login &amp; Sessions
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-toolbar" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;">
                        <div class="wh-filter-pills" id="wh-status-filters">
                            <button type="button" class="wh-pill is-active" data-status="">All (<?= $whCounts['all'] ?>)</button>
                            <button type="button" class="wh-pill" data-status="completed">Delivered (<?= $whCounts['completed'] ?>)</button>
                            <button type="button" class="wh-pill" data-status="pending">Pending Retry (<?= $whCounts['pending'] ?>)</button>
                            <button type="button" class="wh-pill" data-status="canceled">Failed (<?= $whCounts['canceled'] ?>)</button>
                        </div>
                        <label class="sms-search">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                            <input id="wh-search-input" type="search" placeholder="Search URL, Transaction ID, or HTTP code..." aria-label="Search webhook logs">
                        </label>
                    </div>

                    <div class="wh-table-wrap">
                        <?php if ($whUnavailable): ?>
                            <div class="wh-empty"><h4>Unable to load webhook logs</h4><p>Database connection error.</p></div>
                        <?php elseif (empty($whRows)): ?>
                            <div class="wh-empty">
                                <h4>No webhook deliveries yet</h4>
                                <p>Every payment webhook delivery (successful or failed) will appear here with HTTP status, response body, and one-click resend.</p>
                            </div>
                        <?php else: ?>
                            <table class="wh-tbl" id="wh-logs-table">
                                <thead>
                                    <tr>
                                        <th>Transaction</th>
                                        <th>Destination URL</th>
                                        <th>HTTP</th>
                                        <th>Attempts</th>
                                        <th>Status</th>
                                        <th>Last Attempt</th>
                                        <th style="text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($whRows as $idx => $row):
                                        $codeInt = (int)$row['http_code'];
                                        $isOkHttp = ($codeInt >= 200 && $codeInt < 300);
                                        $stLabel = $row['status'] === 'completed' ? 'Delivered' : ($row['status'] === 'canceled' ? 'Failed' : 'Pending Retry');
                                    ?>
                                    <tr data-idx="<?= $idx ?>" data-status="<?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>" data-search="<?= htmlspecialchars(strtolower($row['pp_id'] . ' ' . $row['url'] . ' ' . $row['http_code'] . ' ' . $row['ref']), ENT_QUOTES, 'UTF-8') ?>">
                                        <td data-col="tx">
                                            <div class="wh-ref"><?= htmlspecialchars($row['pp_id'] !== '' ? $row['pp_id'] : ('#' . $row['id']), ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php if ($row['tx_amount'] !== '' || $row['tx_status'] !== ''): ?>
                                                <div class="wh-sub"><?= htmlspecialchars(trim($row['tx_amount'] . ($row['tx_status'] !== '' ? ' · ' . ucfirst($row['tx_status']) : '')), ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-col="url">
                                            <div class="wh-url" title="<?= htmlspecialchars($row['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['url'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td data-col="http">
                                            <span class="wh-http <?= $isOkHttp ? 'ok' : 'err' ?>"><?= htmlspecialchars($row['http_code'] !== '' ? $row['http_code'] : '0', ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td data-col="attempts">
                                            <strong><?= (int)$row['attempts'] ?></strong> / <?= $whLimit ?>
                                        </td>
                                        <td data-col="status">
                                            <span class="wh-badge is-<?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>"><?= $stLabel ?></span>
                                        </td>
                                        <td data-col="time" style="white-space:nowrap;color:#64748b;font-size:12.5px;"><?= htmlspecialchars($row['time'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td data-col="actions" style="text-align:right;white-space:nowrap;">
                                            <div class="wh-actions">
                                                <button type="button" class="wh-btn wh-btn-inspect" data-idx="<?= $idx ?>">Inspect</button>
                                                <button type="button" class="wh-btn primary wh-btn-resend" data-id="<?= (int)$row['id'] ?>">Resend</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="wh-modal-backdrop" id="wh-inspect-modal" role="dialog" aria-modal="true" aria-labelledby="wh-modal-title">
        <div class="wh-dialog">
            <div class="wh-dialog-head">
                <h4 id="wh-modal-title">Webhook Delivery Details</h4>
                <button type="button" class="wh-btn" id="wh-modal-close">&times; Close</button>
            </div>
            <div class="wh-dialog-body">
                <div>
                    <div class="wh-dialog-lbl"><span>Destination URL</span></div>
                    <pre id="wh-m-url"></pre>
                </div>
                <div>
                    <div class="wh-dialog-lbl">
                        <span>JSON Payload</span>
                        <button type="button" class="wh-btn" id="wh-m-copy-payload" style="padding:3px 8px;font-size:11px;">
                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            Copy
                        </button>
                    </div>
                    <pre id="wh-m-payload"></pre>
                </div>
                <div>
                    <div class="wh-dialog-lbl"><span>Endpoint Response (<span id="wh-m-http">HTTP 0</span>)</span></div>
                    <pre id="wh-m-response"></pre>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function($){
    var WH_ROWS = <?= json_encode($whRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var ENDPOINT = <?= json_encode($whEndpointUrl, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var SELF_URL = <?= json_encode($whSelfUrl, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var activeStatus = '';

    function getCsrf() {
        return $('input[name="csrf_token_default"]').val() || $('input[name="csrf_token"]').val() || '';
    }
    function syncCsrf(tok) {
        if (!tok) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function(i){ i.value = tok; });
    }
    function applyFilters() {
        var q = String($('#wh-search-input').val() || '').trim().toLowerCase();
        $('#wh-logs-table tbody tr').each(function(){
            var $tr = $(this);
            var st = String($tr.attr('data-status') || '');
            var hay = String($tr.attr('data-search') || '');
            var okSt = !activeStatus || st === activeStatus;
            var okQ = !q || hay.indexOf(q) !== -1;
            $tr.toggle(okSt && okQ);
        });
    }

    $('#wh-status-filters').on('click', '.wh-pill', function(){
        $('#wh-status-filters .wh-pill').removeClass('is-active');
        $(this).addClass('is-active');
        activeStatus = String($(this).attr('data-status') || '');
        applyFilters();
    });
    $('#wh-search-input').on('input', applyFilters);

    $(document).off('click.whInspect').on('click.whInspect', '.wh-btn-inspect', function(){
        var idx = parseInt($(this).attr('data-idx'), 10);
        var row = WH_ROWS[idx];
        if (!row) return;
        $('#wh-m-url').text(row.url || '--');
        var prettyPayload = row.payload || '{}';
        try { prettyPayload = JSON.stringify(JSON.parse(prettyPayload), null, 2); } catch(e){}
        $('#wh-m-payload').text(prettyPayload);
        $('#wh-m-http').text('HTTP ' + (row.http_code || '0'));
        $('#wh-m-response').text(row.response_body || '--');
        $('#wh-inspect-modal').addClass('is-open');
    });
    $('#wh-modal-close, #wh-inspect-modal').on('click', function(e){
        if (e.target === this) $('#wh-inspect-modal').removeClass('is-open');
    });
    $('#wh-m-copy-payload').on('click', function(){
        var txt = $('#wh-m-payload').text();
        if (typeof copyContent === 'function') {
            copyContent(txt, 'Copied!', 'Webhook payload copied.');
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(txt);
        }
    });

    $(document).off('click.whResend').on('click.whResend', '.wh-btn-resend', function(){
        var $btn = $(this);
        var id = $btn.attr('data-id');
        if (!id || $btn.prop('disabled')) return;
        $btn.prop('disabled', true).text('Sending...');
        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json',
            data: { action: 'webhook-log-resend', id: id, csrf_token: getCsrf() },
            success: function(res){
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (res && res.status === 'true') {
                    if (typeof notice === 'function') notice('success', res.title || 'Delivered', res.message || '');
                } else {
                    if (typeof notice === 'function') notice('error', (res && res.title) || 'Failed', (res && res.message) || 'Webhook resend failed.');
                }
                load_content('Webhook Logs', SELF_URL, 'nav-item-system-logs');
            },
            error: function(){
                $btn.prop('disabled', false).text('Resend');
                if (typeof notice === 'function') notice('error', 'Error', 'Could not send webhook request.');
            }
        });
    });

    $('#wh-retry-all-btn').on('click', function(){
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true).text('Retrying...');
        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json',
            data: { action: 'webhook-log-retry-pending', csrf_token: getCsrf() },
            success: function(res){
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (typeof notice === 'function') notice(res && res.status === 'true' ? 'success' : 'error', (res && res.title) || 'Done', (res && res.message) || '');
                load_content('Webhook Logs', SELF_URL, 'nav-item-system-logs');
            },
            error: function(){
                $btn.prop('disabled', false).text('Retry Pending');
                if (typeof notice === 'function') notice('error', 'Error', 'Retry request failed.');
            }
        });
    });

    $('#wh-clear-completed-btn').on('click', function(){
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true).text('Clearing...');
        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json',
            data: { action: 'webhook-log-clear', scope: 'completed', csrf_token: getCsrf() },
            success: function(res){
                if (res && res.csrf_token) syncCsrf(res.csrf_token);
                if (typeof notice === 'function') notice(res && res.status === 'true' ? 'success' : 'error', (res && res.title) || 'Done', (res && res.message) || '');
                load_content('Webhook Logs', SELF_URL, 'nav-item-system-logs');
            },
            error: function(){
                $btn.prop('disabled', false).text('Clear Delivered');
                if (typeof notice === 'function') notice('error', 'Error', 'Could not clear logs.');
            }
        });
    });
})(jQuery);
</script>
