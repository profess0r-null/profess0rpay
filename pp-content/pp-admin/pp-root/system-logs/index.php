<?php
if (!defined('Profess0rPay_INIT')) {
    exit('Direct access not allowed');
}

if (!class_exists('Profess0rPayLogger') && file_exists(__DIR__ . '/../../../pp-include/pp-error-logger.php')) {
    require_once __DIR__ . '/../../../pp-include/pp-error-logger.php';
}

$logsRole = $global_user_response['response'][0]['role'] ?? '';
if ($logsRole !== '' && $logsRole !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

$systemLogRows = [];
$systemLogsUnavailable = false;
try {
    $logsDatabase = connectDatabase();
    if (!$logsDatabase) {
        throw new RuntimeException('Log database unavailable');
    }
    $logsDatabase->exec("CREATE TABLE IF NOT EXISTS `{$db_prefix}system_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `error_level` varchar(50) DEFAULT NULL,
        `message` text DEFAULT NULL,
        `file_name` varchar(255) DEFAULT NULL,
        `line_number` int(11) DEFAULT NULL,
        `url` text DEFAULT NULL,
        `ip_address` varchar(100) DEFAULT NULL,
        `created_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $logsQuery = $logsDatabase->query("SELECT id, error_level, message, file_name, line_number, url, ip_address, created_at
        FROM {$db_prefix}system_logs ORDER BY id DESC LIMIT 500");
    if (!$logsQuery) {
        throw new RuntimeException('Log query failed');
    }
    foreach ($logsQuery->fetchAll(PDO::FETCH_ASSOC) as $logRow) {
        $systemLogRows[] = Profess0rPayLogger::details($logRow);
    }
} catch (Throwable $error) {
    $systemLogsUnavailable = true;
}

$logsSelfUrl = $site_url . $path_admin . '/system-logs';
?>
<style>
<?php
$slStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#system-logs-workspace', '#system-logs-count', '#sl-pagination', '#sl-filter-count'],
    $slStyles
);
?>
#system-logs-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#system-logs-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#system-logs-workspace .sms-panel{width:100%;flex:1 1 auto}
#system-logs-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#system-logs-workspace .sl-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#system-logs-workspace table{width:100%;margin:0;min-width:860px;table-layout:auto;border-collapse:collapse}
#system-logs-workspace .sms-table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
#system-logs-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 14px}
#system-logs-workspace table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 14px;overflow-wrap:anywhere}
#system-logs-workspace table tbody tr{height:auto}
#system-logs-workspace .sms-action-cell{padding-right:18px!important;text-align:right;white-space:nowrap}
#system-logs-workspace .sms-search input{box-shadow:none}
#system-logs-workspace .sms-columns-menu{z-index:1060}
#system-logs-workspace .sms-footer{border-radius:0 0 12px 12px}

.sl-count-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;background:#f4f4f5;border:1px solid #e4e4e7;color:#52525b;font-size:12.5px;font-weight:600;font-variant-numeric:tabular-nums}
.sl-count-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:#2563eb}
.sl-tab-cnt{font-size:11.5px;font-weight:700;padding:1px 6px;border-radius:9999px;background:#e4e4e7;color:#52525b;margin-left:2px;font-variant-numeric:tabular-nums}
#system-logs-workspace .sms-tabs button[aria-pressed="true"] .sl-tab-cnt{background:#dbeafe;color:#1d4ed8}

#system-logs-error{margin-bottom:14px;padding:12px 16px;border-radius:10px;background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;font-size:14px;font-weight:500}
#system-logs-workspace .sl-id{font-weight:600;color:var(--tblr-body-color,#09090b);font-variant-numeric:tabular-nums;white-space:nowrap}
#system-logs-workspace .sl-sub{display:block;color:#71717a;font-size:12.5px;margin-top:2px;font-variant-numeric:tabular-nums}
#system-logs-workspace .sl-msg{font-weight:600;color:var(--tblr-body-color,#09090b);font-size:14px;max-width:360px;white-space:normal;word-break:break-word;line-height:1.4}
#system-logs-workspace .sl-file-code{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#fafafa;border:1px solid #e4e4e7;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;color:#3f3f46;max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#system-logs-workspace .sl-badge{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border:1px solid #e4e4e7;border-radius:9999px;background:#f4f4f5;color:#52525b;font-size:12.5px;font-weight:600;white-space:nowrap}
#system-logs-workspace .sl-badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#system-logs-workspace .sl-badge[data-tone="warning"]{background:#fffbeb;color:#92400e;border-color:#fde68a}
#system-logs-workspace .sl-badge[data-tone="danger"]{background:#fff1f2;color:#be123c;border-color:#fecdd3}
#system-logs-workspace .sms-link{font-size:14px;display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;cursor:pointer;font-weight:600;color:#2563eb}
#system-logs-workspace .sms-link:hover{color:#1d4ed8}

#system-logs-workspace.sl-hide-level [data-column="level"],
#system-logs-workspace.sl-hide-source [data-column="source"]{display:none}

/* Details Dialog */
#system-logs-workspace .sl-dialog{width:min(760px,calc(100vw - 24px));max-height:calc(100dvh - 28px);padding:0;background:#fff;color:#18181b;border:1px solid #e4e4e7;border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.28);overflow:hidden}
#system-logs-workspace .sl-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
#system-logs-workspace .sl-dialog-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid #e4e4e7}
#system-logs-workspace .sl-dialog-head h3{margin:0;font-size:16px;font-weight:600;color:#09090b}
#system-logs-workspace .sl-dialog-body{padding:18px 20px;max-height:calc(100dvh - 140px);overflow-y:auto;font-size:14px;line-height:1.55}
#system-logs-workspace .sl-insight-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:16px}
#system-logs-workspace .sl-insight-box{padding:12px 14px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe}
#system-logs-workspace .sl-insight-box h4{margin:0 0 4px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#1d4ed8}
#system-logs-workspace .sl-insight-box p{margin:0;font-size:13.5px;color:#1e3a8a;line-height:1.5}
#system-logs-workspace .sl-sec-label{margin:16px 0 6px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#71717a}
#system-logs-workspace .sl-dialog pre{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;background:#fafafa!important;color:#18181b!important;border:1px solid #e4e4e7;border-radius:9px;padding:12px 14px;font-size:13px;line-height:1.55;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace}
#system-logs-workspace .sl-ctx-grid{display:grid;grid-template-columns:minmax(130px,.32fr) 1fr;gap:8px 14px;margin:0;padding:12px 14px;border-radius:9px;background:#fafafa;border:1px solid #e4e4e7}
#system-logs-workspace .sl-ctx-grid dt{font-size:13px;font-weight:600;color:#71717a}
#system-logs-workspace .sl-ctx-grid dd{margin:0;font-size:13.5px;color:#09090b;overflow-wrap:anywhere;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace}
@media (max-width:767.98px){#system-logs-workspace .sl-insight-grid{grid-template-columns:1fr}}

[data-bs-theme="dark"] .sl-count-pill{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #system-logs-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #system-logs-workspace .sl-file-code,
[data-bs-theme="dark"] #system-logs-workspace .sl-badge{background:#111114;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #system-logs-workspace .sl-badge[data-tone="warning"]{background:rgba(245,158,11,.14);border-color:rgba(251,191,36,.3);color:#fbbf24}
[data-bs-theme="dark"] #system-logs-workspace .sl-badge[data-tone="danger"]{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
[data-bs-theme="dark"] #system-logs-workspace .sl-dialog,
[data-bs-theme="dark"] #system-logs-workspace .sl-dialog-head{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #system-logs-workspace .sl-dialog-head h3,
[data-bs-theme="dark"] #system-logs-workspace .sl-ctx-grid dd{color:#f4f4f5}
[data-bs-theme="dark"] #system-logs-workspace .sl-ctx-grid,
[data-bs-theme="dark"] #system-logs-workspace .sl-dialog pre{background:#111114!important;border-color:#27272a;color:#e4e4e7!important}
[data-bs-theme="dark"] #system-logs-workspace .sl-insight-box{background:rgba(37,99,235,.14);border-color:rgba(96,165,250,.3)}
[data-bs-theme="dark"] #system-logs-workspace .sl-insight-box h4{color:#60a5fa}
[data-bs-theme="dark"] #system-logs-workspace .sl-insight-box p{color:#dbeafe}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">System Logs</span></div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 id="system-logs-heading" class="page-title mb-0">System Logs</h2>
                    <span class="sl-count-pill" id="system-logs-total-pill"><?= count($systemLogRows) ?> <?= count($systemLogRows) === 1 ? 'entry' : 'entries' ?></span>
                </div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-2">
                    <button type="button" class="btn" onclick="load_content('System Logs','<?= htmlspecialchars($logsSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')" style="border-radius:8px;height:38px;font-weight:600;">Refresh</button>
                    <button id="system-logs-clear" type="button" class="btn btn-danger" <?= $systemLogsUnavailable || !$systemLogRows ? 'disabled' : '' ?> style="background:#dc2626;border-color:#dc2626;border-radius:8px;font-weight:600;height:38px;padding:0 15px;display:inline-flex;align-items:center;gap:6px;">
                        <svg style="width:17px;height:17px;fill:currentColor;" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                        Clear all logs
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<section id="system-logs-workspace" class="page-body" aria-labelledby="system-logs-heading">
    <div class="container-xl">
        <div id="system-logs-error" role="alert" <?= $systemLogsUnavailable ? '' : 'hidden' ?>>The database log could not be read. Check the local error.log file.</div>

        <div class="sms-tabs" role="tablist" aria-label="Logs and activity views">
            <button type="button" role="tab" aria-pressed="true"
                onclick="load_content('System Logs','<?= htmlspecialchars($logsSelfUrl, ENT_QUOTES, 'UTF-8') ?>','nav-item-system-logs')">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M3.25 3A2.25 2.25 0 0 0 1 5.25v9.5A2.25 2.25 0 0 0 3.25 17h13.5A2.25 2.25 0 0 0 19 14.75v-9.5A2.25 2.25 0 0 0 16.75 3H3.25Zm2.28 4.22a.75.75 0 0 0-1.06 1.06L6.19 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06l2.25-2.25a.75.75 0 0 0 0-1.06L5.53 7.22Zm4.72 4.03a.75.75 0 0 0 0 1.5h4a.75.75 0 0 0 0-1.5h-4Z" clip-rule="evenodd"/></svg>
                System Logs
            </button>
            <button type="button" role="tab" aria-pressed="false"
                onclick="load_content('Webhook Logs','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/system-logs/webhooks','nav-item-system-logs')">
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

        <input type="hidden" id="system-logs-level" value="">

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-toolbar">
                        <div class="sl-toolbar-left" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <div class="sms-tabs" id="system-logs-level-tabs" role="tablist" aria-label="Filter by severity" style="margin:0;padding:3px;box-shadow:none;"></div>
                            <button type="button" class="sms-button" id="system-logs-reset" hidden>Reset filter</button>
                        </div>
                        <div class="sl-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input id="system-logs-search" type="search" placeholder="Search message, file, URL, or ID" aria-label="Search logs">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="sl-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="sl-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th data-column="id">ID / Time</th>
                                    <th data-column="level">Level</th>
                                    <th data-column="error">Error</th>
                                    <th data-column="source">File / URL</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Details</span></th>
                                </tr>
                            </thead>
                            <tbody id="system-logs-rows"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0" id="system-logs-count" aria-live="polite"></p>
                        <div class="d-flex align-items-center gap-2">
                            <button class="sms-button" type="button" id="system-logs-prev" disabled>Previous</button>
                            <button class="sms-button" type="button" id="system-logs-next" disabled>Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="sl-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="sl-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="level" checked> Level</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="source" checked> File / URL</label>
        </div>
    </div>

    <dialog id="system-logs-details" class="sl-dialog" aria-labelledby="system-log-detail-title">
        <header class="sl-dialog-head">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h3 id="system-log-detail-title">Log details</h3>
                <span id="system-log-detail-badge" class="sl-badge"></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <button type="button" class="sms-button" id="system-log-copy">Copy report</button>
                <form method="dialog" style="margin:0;"><button type="submit" class="sms-button">Close</button></form>
            </div>
        </header>
        <div class="sl-dialog-body">
            <div class="sl-insight-grid">
                <div class="sl-insight-box"><h4>Likely cause</h4><p id="system-log-cause"></p></div>
                <div class="sl-insight-box"><h4>Where to check</h4><p id="system-log-check"></p></div>
            </div>
            <h4 class="sl-sec-label">Full message</h4>
            <pre id="system-log-message"></pre>
            <h4 class="sl-sec-label">Request &amp; source</h4>
            <dl id="system-log-context" class="sl-ctx-grid"></dl>
            <h4 class="sl-sec-label">Call stack</h4>
            <pre id="system-log-trace"></pre>
            <div id="system-log-exceptions" hidden>
                <h4 class="sl-sec-label">Caused by</h4>
                <pre id="system-log-previous"></pre>
            </div>
        </div>
    </dialog>

    <dialog id="system-logs-clear-dialog" class="sms-dialog sms-confirm" aria-labelledby="sl-clr-title">
        <header><h3 id="sl-clr-title">Clear all system logs?</h3></header>
        <div class="sms-dialog-body"><p>Permanently delete all recorded database system logs? This cannot be undone.</p></div>
        <footer>
            <button type="button" class="sms-button" id="sl-clr-cancel">Cancel</button>
            <button type="button" class="sms-button danger" id="sl-clr-confirm">Clear all logs</button>
        </footer>
    </dialog>

    <script type="application/json" id="system-logs-data"><?= json_encode(
        $systemLogRows,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    ) ?></script>
</section>

<script data-cfasync="false">
(() => {
    const root = document.getElementById('system-logs-workspace');
    if (!root) return;
    const byId = id => document.getElementById(id);
    const logs = JSON.parse(byId('system-logs-data').textContent);
    const rows = byId('system-logs-rows');
    const search = byId('system-logs-search');
    const severity = byId('system-logs-level');
    const levelTabs = byId('system-logs-level-tabs');
    const resetBtn = byId('system-logs-reset');
    const clearBtn = byId('system-logs-clear');
    const totalPill = byId('system-logs-total-pill');
    const errorBox = byId('system-logs-error');
    const previous = byId('system-logs-prev');
    const next = byId('system-logs-next');
    const dialog = byId('system-logs-details');
    const copyBtn = byId('system-log-copy');
    const clearDialog = byId('system-logs-clear-dialog');
    const clearCancel = byId('sl-clr-cancel');
    const clearConfirm = byId('sl-clr-confirm');
    const pageSize = 25;
    let page = 0;
    let activeLog = null;

    function node(tag, text, className) {
        const el = document.createElement(tag);
        el.textContent = text;
        if (className) el.className = className;
        return el;
    }
    function location(file, line) { return file ? file + (Number(line) > 0 ? ':' + line : '') : '—'; }
    function severityTone(level) {
        if (/fatal|exception|database error|browser error/i.test(level)) return 'danger';
        if (/warning|deprecation|api error|webhook error/i.test(level)) return 'warning';
        return '';
    }
    function tabIconSvg(val) {
        if (!val) return '<svg class="sms-solid-status-icon" viewBox="0 0 20 20"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>';
        if (severityTone(val) === 'danger') return '<svg class="sms-solid-status-icon" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>';
        return '<svg class="sms-solid-status-icon" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>';
    }

    function buildLevelTabs() {
        const counts = {};
        for (const log of logs) {
            const lvl = log.error_level || 'Unknown';
            counts[lvl] = (counts[lvl] || 0) + 1;
        }
        levelTabs.replaceChildren();
        const addTab = (val, label, count) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('role', 'tab');
            btn.setAttribute('aria-pressed', severity.value === val ? 'true' : 'false');
            btn.innerHTML = tabIconSvg(val);
            btn.append(document.createTextNode(' ' + label + ' '), node('span', String(count), 'sl-tab-cnt'));
            btn.addEventListener('click', () => {
                severity.value = val;
                levelTabs.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
                page = 0;
                render();
            });
            levelTabs.append(btn);
        };
        addTab('', 'All Levels', logs.length);
        Object.keys(counts).sort().forEach(lvl => addTab(lvl, lvl, counts[lvl]));
    }

    function showDetails(log) {
        activeLog = log;
        byId('system-log-detail-title').textContent = 'Log #' + log.id + ' · ' + log.category;
        const badge = byId('system-log-detail-badge');
        badge.textContent = log.error_level || 'Unknown';
        badge.dataset.tone = severityTone(log.error_level || '');
        byId('system-log-cause').textContent = log.cause || '—';
        byId('system-log-check').textContent = log.check || '—';
        byId('system-log-message').textContent = log.message || '—';
        const context = byId('system-log-context');
        context.replaceChildren();
        const type = [log.error_type, log.error_code].filter(v => v !== '' && v !== null).join(' · ');
        for (const [name, value] of [
            ['Time', log.created_at], ['Severity', log.error_level],
            [log.browser_page ? 'JavaScript type' : 'PHP type / code', type],
            ['Browser page', log.browser_page], ['Occurrences', log.occurrences],
            ['Last seen', log.last_seen], ['Column', log.column],
            ['File & line', location(log.file_name, log.line_number)],
            ['Request', [log.method, log.url].filter(Boolean).join(' ')],
            ['Request ID', log.request_id], ['Client IP', log.ip_address]
        ]) { if (value) context.append(node('dt', name), node('dd', String(value))); }
        byId('system-log-trace').textContent = log.trace.length
            ? log.trace.map((f, i) => '#' + i + '  ' + f.call + '  ' + location(f.file, f.line)).join('\n')
            : 'No call stack was recorded for this error.';
        byId('system-log-exceptions').hidden = !log.previous.length;
        byId('system-log-previous').textContent = log.previous.map(c => c.type + ': ' + c.message + '\n' + location(c.file, c.line)).join('\n\n');
        copyBtn.textContent = 'Copy report';
        dialog.showModal();
        const body = dialog.querySelector('.sl-dialog-body');
        if (body) body.scrollTop = 0;
    }

    function render() {
        const query = search.value.trim().toLowerCase();
        resetBtn.hidden = !(query || severity.value);
        if (totalPill) totalPill.textContent = logs.length + (logs.length === 1 ? ' entry' : ' entries');

        const filtered = logs.filter(log => (!severity.value || (log.error_level || 'Unknown') === severity.value) && (!query ||
            [log.id, log.created_at, log.message, log.category, log.file_name, log.url, log.request_id, log.browser_page, log.error_type]
                .some(v => String(v ?? '').toLowerCase().includes(query))));

        const start = page * pageSize;
        rows.replaceChildren();
        for (const log of filtered.slice(start, start + pageSize)) {
            const row = document.createElement('tr');
            const timeTd = document.createElement('td');
            timeTd.dataset.column = 'id';
            timeTd.append(node('div', '#' + log.id, 'sl-id'), node('span', log.created_at, 'sl-sub'));

            const levelTd = document.createElement('td');
            levelTd.dataset.column = 'level';
            const badge = node('span', log.error_level || 'Unknown', 'sl-badge');
            badge.dataset.tone = severityTone(log.error_level || '');
            levelTd.append(badge);

            const snippet = Array.from(log.message || '');
            const summaryTd = document.createElement('td');
            summaryTd.dataset.column = 'error';
            summaryTd.append(
                node('div', snippet.length > 105 ? snippet.slice(0, 105).join('') + '…' : (log.message || ''), 'sl-msg'),
                node('span', log.category + (log.occurrences ? ' · ' + log.occurrences + (log.occurrences === 1 ? ' occurrence' : ' occurrences') : ''), 'sl-sub')
            );

            const sourceTd = document.createElement('td');
            sourceTd.dataset.column = 'source';
            sourceTd.append(node('span', location(log.file_name, log.line_number), 'sl-file-code'), node('span', log.browser_page || log.url || '—', 'sl-sub'));

            const actionTd = document.createElement('td');
            actionTd.className = 'sms-action-cell';
            const view = node('button', 'View details', 'sms-link');
            view.type = 'button';
            view.addEventListener('click', () => showDetails(log));
            actionTd.append(view);

            row.append(timeTd, levelTd, summaryTd, sourceTd, actionTd);
            rows.append(row);
        }
        if (!filtered.length) {
            const row = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 5;
            td.innerHTML = '<div class="sms-empty"><strong>' + (logs.length ? 'No matching logs' : 'No system logs') + '</strong><p class="m-0">' + (logs.length ? 'Try another search query or severity tab.' : (errorBox.hidden ? 'Everything is running cleanly.' : 'System logs unavailable.')) + '</p></div>';
            row.append(td);
            rows.append(row);
        }
        byId('system-logs-count').textContent = filtered.length
            ? 'Showing ' + (start + 1) + '–' + Math.min(start + pageSize, filtered.length) + ' of ' + filtered.length + ' logs'
            : '0 logs';
        previous.disabled = page === 0;
        next.disabled = start + pageSize >= filtered.length;
    }

    // Columns Menu
    const colBtn = byId('sl-columns-btn');
    const colMenu = byId('sl-columns-menu');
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
            cb.addEventListener('change', () => root.classList.toggle('sl-hide-' + cb.dataset.colToggle, !cb.checked));
        });
        byId('sl-columns-reset').addEventListener('click', () => {
            colMenu.querySelectorAll('[data-col-toggle]').forEach(cb => {
                cb.checked = true;
                root.classList.remove('sl-hide-' + cb.dataset.colToggle);
            });
        });
    }

    search.addEventListener('input', () => { page = 0; render(); });
    resetBtn.addEventListener('click', () => { search.value = ''; severity.value = ''; buildLevelTabs(); page = 0; render(); });
    previous.addEventListener('click', () => { if (page > 0) { page--; render(); } });
    next.addEventListener('click', () => { page++; render(); });
    if (dialog) dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
    if (copyBtn) {
        copyBtn.addEventListener('click', () => {
            if (!activeLog) return;
            const text = ['Log #' + activeLog.id + ' [' + (activeLog.error_level || 'Unknown') + '] ' + activeLog.category,
                'Time: ' + activeLog.created_at, 'Location: ' + location(activeLog.file_name, activeLog.line_number),
                'URL: ' + (activeLog.browser_page || activeLog.url || '—'), 'Message: ' + activeLog.message,
                activeLog.trace.length ? '\nTrace:\n' + activeLog.trace.map((f, i) => '#' + i + ' ' + f.call + ' ' + location(f.file, f.line)).join('\n') : ''
            ].join('\n');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => { copyBtn.textContent = 'Copied!'; setTimeout(() => { copyBtn.textContent = 'Copy report'; }, 1800); });
            }
        });
    }
    if (clearBtn && clearDialog) {
        clearBtn.addEventListener('click', () => clearDialog.showModal());
        clearCancel.addEventListener('click', () => clearDialog.close());
        clearDialog.addEventListener('click', e => { if (e.target === clearDialog && !clearConfirm.disabled) clearDialog.close(); });
        clearConfirm.addEventListener('click', () => {
            const origText = clearConfirm.textContent;
            clearConfirm.disabled = clearCancel.disabled = true;
            clearConfirm.textContent = 'Clearing...';
            errorBox.hidden = true;
            const showError = msg => { errorBox.textContent = msg; errorBox.hidden = false; clearConfirm.disabled = clearCancel.disabled = false; clearConfirm.textContent = origText; if (clearDialog.open) clearDialog.close(); };
            $.ajax({
                type: 'POST', url: <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, dataType: 'json',
                data: { action: 'clear-system-logs', csrf_token: $('input[name="csrf_token_default"]').val() || <?= json_encode($_SESSION['csrf_token'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> }
            }).done(res => {
                if (res.csrf_token) $('input[name="csrf_token"], input[name="csrf_token_default"]').val(res.csrf_token);
                if (res.status === 'true') {
                    logs.length = 0; severity.value = ''; clearBtn.disabled = true;
                    clearConfirm.disabled = clearCancel.disabled = false; clearConfirm.textContent = origText;
                    if (clearDialog.open) clearDialog.close();
                    buildLevelTabs(); page = 0; render();
                } else showError(res.message || 'Logs could not be cleared.');
            }).fail(() => showError('Logs could not be cleared. Try again.'));
        });
    }

    buildLevelTabs();
    render();
})();
</script>
