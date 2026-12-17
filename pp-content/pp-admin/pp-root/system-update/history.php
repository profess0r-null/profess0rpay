<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

// Admin role only.
if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$pdo = connectDatabase();
$stmt = $pdo->query("SELECT * FROM `{$db_prefix}update_logs` ORDER BY id DESC");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCount   = count($logs);
$successCount = 0;
$failedCount  = 0;
foreach ($logs as $l) {
    if (($l['status'] ?? '') === 'Success') $successCount++;
    else $failedCount++;
}
?>
<style>
<?php
$suhStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#suh-workspace', '#suh-summary', '#suh-pagination', '#suh-filter-count'],
    $suhStyles
);
?>
.suh-head{padding:0 12px}
.suh-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.suh-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.suh-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.suh-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.suh-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}
.suh-btn-back{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.suh-btn-back:hover{background:#f4f4f5;border-color:#d4d4d8;color:#09090b}
.suh-btn-back svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

#suh-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#suh-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#suh-workspace .sms-panel{width:100%;flex:1 1 auto}
#suh-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#suh-workspace .suh-count-label{font-size:13.5px;color:#71717a}
#suh-workspace .sms-search input{box-shadow:none}
#suh-workspace table{width:100%;margin:0;min-width:0}
#suh-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:#09090b;background:#fafafa;padding:12px 16px}
#suh-workspace table td{font-size:14.5px;font-weight:400;box-shadow:none;vertical-align:middle;padding:14px 16px}
#suh-workspace table tbody tr{height:auto}
#suh-workspace .suh-date{font-size:13.5px;color:#52525b;font-variant-numeric:tabular-nums;white-space:nowrap}
#suh-workspace .suh-ver{display:inline-flex;align-items:center;padding:3px 10px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12.5px;font-weight:600}
#suh-workspace .suh-status{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:9999px;font-size:12.5px;font-weight:600;white-space:nowrap;border:1px solid transparent}
#suh-workspace .suh-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#suh-workspace .suh-status.success{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#suh-workspace .suh-status.failed{background:#fff1f2;border-color:#fecdd3;color:#be123c}
#suh-workspace .suh-log{font-size:13.5px;color:#52525b;line-height:1.5;max-width:540px;white-space:normal}
#suh-workspace .sms-footer{justify-content:flex-start;border-radius:0 0 12px 12px}
#suh-workspace .suh-footer-text{font-size:13.5px;color:#71717a;margin:0}

[data-bs-theme="dark"] .suh-title{color:#f4f4f5}
[data-bs-theme="dark"] .suh-btn-back{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .suh-btn-back:hover{background:#27272a}
[data-bs-theme="dark"] #suh-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #suh-workspace .suh-date,[data-bs-theme="dark"] #suh-workspace .suh-log{color:#a1a1aa}
[data-bs-theme="dark"] #suh-workspace .suh-ver{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #suh-workspace .suh-status.success{background:rgba(16,185,129,.14);border-color:rgba(52,211,153,.3);color:#34d399}
[data-bs-theme="dark"] #suh-workspace .suh-status.failed{background:rgba(244,63,94,.14);border-color:rgba(251,113,133,.3);color:#ef4444}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl suh-head" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="suh-crumb">
                    <a href="javascript:void(0)" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">System Settings</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <a href="javascript:void(0)" onclick="load_content('System Update','<?php echo $site_url.$path_admin ?>/system-settings/update','nav-item-system-settings')">System Update</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span>History</span>
                </div>
                <h2 class="suh-title">Update History</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <button type="button" class="suh-btn-back" onclick="load_content('System Update','<?php echo $site_url.$path_admin ?>/system-settings/update','nav-item-system-settings')">
                    <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                    Back
                </button>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="suh-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="suhStatusTabs" role="tablist" aria-label="Update status">
            <button type="button" role="tab" data-status="" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All Updates (<?= $totalCount ?>)
            </button>
            <button type="button" role="tab" data-status="success" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                Success (<?= $successCount ?>)
            </button>
            <button type="button" role="tab" data-status="failed" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd"/></svg>
                Failed (<?= $failedCount ?>)
            </button>
        </div>

        <div class="sms-panel">
            <div class="sms-toolbar">
                <div class="suh-count-label" id="suh-visible-count">Showing <?= $totalCount ?> update record<?= $totalCount === 1 ? '' : 's' ?></div>
                <label class="sms-search">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                    <input type="search" id="suh-search" placeholder="Search version or log..." autocomplete="off">
                </label>
            </div>

            <div class="table-responsive sms-table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Version</th>
                            <th>Status</th>
                            <th>Log Details</th>
                        </tr>
                    </thead>
                    <tbody id="suh-tbody">
                        <?php if (empty($logs)): ?>
                            <tr class="suh-empty-row"><td colspan="4" class="sms-empty"><strong>No Updates Found</strong><p>System update history will appear here once updates are installed.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log):
                                $dt = new DateTime($log['created_at'], new DateTimeZone('UTC'));
                                $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
                                $isOk = (($log['status'] ?? '') === 'Success');
                                $stKey = $isOk ? 'success' : 'failed';
                            ?>
                            <tr class="suh-row" data-status="<?= $stKey ?>" data-search="<?= htmlspecialchars(strtolower('v' . ($log['version'] ?? '') . ' ' . ($log['log'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                <td><span class="suh-date"><?= htmlspecialchars($dt->format('d M Y, h:i A'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><span class="suh-ver">v<?= htmlspecialchars($log['version'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><span class="suh-status <?= $stKey ?>"><?= $isOk ? 'Success' : 'Failed' ?></span></td>
                                <td><div class="suh-log"><?= htmlspecialchars($log['log'] ?? '', ENT_QUOTES, 'UTF-8') ?></div></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="sms-footer">
                <p class="suh-footer-text">Total <strong><?= $totalCount ?></strong> update log<?= $totalCount === 1 ? '' : 's' ?></p>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var activeStatus = '';
    $(document).off('.suhPage');

    function applyFilter() {
        var q = ($('#suh-search').val() || '').trim().toLowerCase();
        var visible = 0;
        $('#suh-tbody .suh-row').each(function () {
            var st = this.getAttribute('data-status') || '';
            var txt = this.getAttribute('data-search') || '';
            var show = (!activeStatus || st === activeStatus) && (!q || txt.indexOf(q) !== -1);
            this.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        $('#suh-visible-count').text('Showing ' + visible + ' update record' + (visible === 1 ? '' : 's'));
    }

    $(document).on('click.suhPage', '#suhStatusTabs button[role="tab"]', function () {
        activeStatus = this.getAttribute('data-status') || '';
        $('#suhStatusTabs button[role="tab"]').attr('aria-pressed', 'false');
        this.setAttribute('aria-pressed', 'true');
        applyFilter();
    });

    $(document).on('input.suhPage', '#suh-search', applyFilter);
})(jQuery);
</script>
