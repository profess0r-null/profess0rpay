<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

    $suPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $suRole = $global_user_response['response'][0]['role'];

    // Global settings: admin role only.
    if ($suRole !== 'admin' || !canAccessPage($suPerm, 'system_settings', $suRole) || !hasPermission($suPerm, 'system_settings', 'manage_update', $suRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    require_once __DIR__ . '/../../../pp-include/class-updater.php';

    $updater = new Profess0rPayUpdater();
    Profess0rPayUpdater::ensureSchemaUpgrades();

    $currentVersion = '1.0.0';
    $pdo = connectDatabase();
    $stmt = $pdo->prepare("SELECT `value` FROM `{$db_prefix}env` WHERE `option_name` = 'pp_version'");
    $stmt->execute();
    if ($val = $stmt->fetchColumn()) {
        $currentVersion = $val;
    }

    $preflightErrors = $updater->checkPreflight();
    $latestRelease = null;

    try {
        $latestRelease = $updater->getLatestRelease();
    } catch (Exception $e) {

    }

    $update_logs = [];
    try {
        $stmt_logs = $pdo->query("SELECT * FROM `{$db_prefix}update_logs` ORDER BY id DESC LIMIT 15");
        $update_logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {

    }

    if (!function_exists('pp_render_markdown')) {
        function pp_render_markdown($text) {
            if (empty($text)) return '';
            $html = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            $html = preg_replace('/^### (.+)$/m', '<h4 class="su-md-h4">$1</h4>', $html);
            $html = preg_replace('/^## (.+)$/m', '<h3 class="su-md-h3">$1</h3>', $html);
            $html = preg_replace('/^# (.+)$/m', '<h2 class="su-md-h2">$1</h2>', $html);
            $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
            $html = preg_replace('/\*([^\*]+?)\*/s', '<em>$1</em>', $html);
            $html = preg_replace('/`([^`]+)`/', '<code class="su-code">$1</code>', $html);
            // Convert Markdown links [label](https://...) first
            $html = preg_replace(
                '/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/',
                '<a href="$2" target="_blank" rel="noopener noreferrer" class="su-md-link">$1</a>',
                $html
            );
            // Auto-link bare https:// URLs that are not already inside an anchor tag
            $html = preg_replace(
                '/(?<!href="|">)(https?:\/\/[^\s<]+)/',
                '<a href="$1" target="_blank" rel="noopener noreferrer" class="su-md-link">$1</a>',
                $html
            );
            $html = preg_replace('/^[-\*] (.+)$/m', '<li class="su-md-li">$1</li>', $html);
            $html = preg_replace('/((?:<li class="su-md-li"[^>]*>.*<\/li>\s*)+)/s', '<ul class="su-md-ul">$1</ul>', $html);
            $html = nl2br($html);
            $html = preg_replace('/<ul([^>]*)><br \/>/s', '<ul$1>', $html);
            $html = preg_replace('/<\/li><br \/>/s', '</li>', $html);
            $html = preg_replace('/<\/ul><br \/>/s', '</ul>', $html);
            return $html;
        }
    }

    if (!function_exists('pp_parse_changelog_file')) {
        function pp_parse_changelog_file($filepath) {
            if (!$filepath || !file_exists($filepath)) return [];
            $content = file_get_contents($filepath);
            $releases = [];
            $parts = preg_split('/^## \[/m', $content);
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || strpos($part, '# Changelog') !== false) continue;
                if (preg_match('/^([0-9\.]+)\]\s*-\s*([0-9\-]+)/', $part, $m)) {
                    $ver = $m[1];
                    $date = $m[2];
                    $body = substr($part, strpos($part, "\n") + 1);
                    $sections = [];
                    $sec_parts = preg_split('/^### /m', $body);
                    foreach ($sec_parts as $sec) {
                        $sec = trim($sec);
                        if (empty($sec)) continue;
                        $lines = explode("\n", $sec);
                        $sec_title = trim(array_shift($lines));
                        $items = [];
                        foreach ($lines as $l) {
                            $l = trim($l);
                            if (strpos($l, '- ') === 0) {
                                $items[] = trim(substr($l, 2));
                            }
                        }
                        if (!empty($items)) {
                            $sections[$sec_title] = $items;
                        }
                    }
                    $releases[] = ['version' => $ver, 'date' => $date, 'sections' => $sections];
                }
            }
            return $releases;
        }
    }

    $changelog_path = realpath(__DIR__ . '/../../../../CHANGELOG.md');
    $changelog_releases = pp_parse_changelog_file($changelog_path);
    $hasRelease = ($latestRelease && isset($latestRelease['tag_name']));
    $latestVer = $hasRelease ? str_replace('v', '', $latestRelease['tag_name']) : '';
    $canInstall = ($hasRelease && empty($preflightErrors) && version_compare($currentVersion, $latestVer, '<='));
?>

<style>
#su-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#su-workspace>.container-xl{max-width:none;padding-inline:0}
.su-head{padding:0 12px}
.su-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted, #71717a);margin-bottom:6px}
.su-crumb a{color:var(--pp-dark-muted, #71717a);text-decoration:none;cursor:pointer}
.su-crumb a:hover{color:var(--pp-dark-blue, #2563eb)}
.su-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.su-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink, #09090b);margin:0}
.su-head-actions{display:flex;align-items:center;gap:8px}
.su-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:36px;padding:0 14px;border-radius:8px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
.su-btn:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #09090b)}
.su-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.su-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 3px rgba(37,99,235,.28)}
.su-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}

#su-workspace .su-hero-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;padding:20px 22px;height:100%;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 1px 2px rgba(0,0,0,.04)}
#su-workspace .su-hero-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
#su-workspace .su-hero-kicker{display:flex;align-items:center;gap:10px}
#su-workspace .su-icon-tile{width:36px;height:36px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
#su-workspace .su-icon-tile svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#su-workspace .su-icon-tile.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#su-workspace .su-icon-tile.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#su-workspace .su-icon-tile.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
#su-workspace .su-icon-tile.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#su-workspace .su-hero-label{font-size:13.5px;font-weight:600;color:var(--pp-dark-muted, #52525b)}
#su-workspace .su-ver-num{font-size:30px;font-weight:800;letter-spacing:-.025em;line-height:1.15;color:var(--pp-dark-ink, #09090b);margin:0}
#su-workspace .su-ver-num.cobalt{color:var(--pp-dark-blue, #2563eb)}
#su-workspace .su-ver-num.green{color:var(--pp-dark-green, #059669)}
#su-workspace .su-ver-num.muted{color:var(--pp-dark-muted, #71717a);font-size:24px}
#su-workspace .su-hero-foot{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:12px}

#su-workspace .su-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;border:1px solid transparent;line-height:1.4;white-space:nowrap;flex-shrink:0}
#su-workspace .su-pill.dot::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#su-workspace .su-pill.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#su-workspace .su-pill.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#su-workspace .su-pill.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #b45309)}
#su-workspace .su-pill.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#su-workspace .su-pill.zinc{background:var(--pp-dark-soft, #f4f4f5);border-color:var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #52525b)}

#su-workspace .su-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:18px;overflow:hidden}
#su-workspace .su-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:15px 22px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
#su-workspace .su-card-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0;display:flex;align-items:center;gap:9px}
#su-workspace .su-card-body{padding:20px 22px}
#su-workspace .su-alert{background:var(--pp-dark-red-bg, #fff1f2);border:1px solid var(--pp-dark-red-line, #fecdd3);border-radius:12px;padding:16px 20px;margin-bottom:18px;color:var(--pp-dark-red, #9f1239)}
#su-workspace .su-alert-title{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:700;color:var(--pp-dark-red, #dc2626);margin:0 0 6px}
#su-workspace .su-release-box{background:var(--pp-dark-soft, #fafafa);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;padding:18px 20px;max-height:280px;overflow-y:auto;overflow-x:hidden;margin-bottom:18px;font-size:14px;color:var(--pp-dark-ink, #27272a);overflow-wrap:anywhere;word-break:break-word}
#su-workspace .su-code{padding:1px 6px;border-radius:5px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);font-size:12.5px;color:var(--pp-dark-ink, #18181b);word-break:break-all;overflow-wrap:anywhere}
#su-workspace .su-md-h4{font-size:14px;font-weight:700;color:var(--pp-dark-blue, #2563eb);margin:12px 0 6px}
#su-workspace .su-md-ul{margin:0 0 8px;padding-left:18px}
#su-workspace .su-md-li{margin-bottom:4px;color:var(--pp-dark-muted, #52525b);line-height:1.55}
#su-workspace .su-md-link{color:var(--pp-dark-blue, #2563eb);font-weight:600;text-decoration:underline;text-underline-offset:2px;word-break:break-all}
#su-workspace .su-md-link:hover{color:#1d4ed8}
[data-bs-theme="dark"] #su-workspace .su-md-link{color:#60a5fa}
[data-bs-theme="dark"] #su-workspace .su-md-link:hover{color:#93c5fd}

#su-workspace .su-progress-wrap{background:var(--pp-dark-soft, #fafafa);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;padding:16px 18px}
#su-workspace .su-progress-track{height:10px;border-radius:9999px;background:var(--pp-dark-raised, #e4e4e7);overflow:hidden;margin:10px 0 8px}
#su-workspace .su-progress-bar{height:100%;width:0;background:#2563eb;border-radius:9999px;transition:width .35s ease}
#su-workspace .su-progress-bar.is-ok{background:#059669}
#su-workspace .su-progress-bar.is-err{background:#dc2626}

#su-workspace .su-tabs{display:inline-flex;align-items:center;gap:4px;padding:4px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px}
#su-workspace .su-tab{display:inline-flex;align-items:center;gap:7px;height:34px;padding:0 13px;border:0;border-radius:7px;background:transparent;color:var(--pp-dark-muted, #52525b);font-size:13.5px;font-weight:600;white-space:nowrap;cursor:pointer;transition:background .15s,color .15s}
#su-workspace .su-tab:hover{color:var(--pp-dark-ink, #09090b)}
#su-workspace .su-tab.active{background:var(--pp-dark-surface, #fff);color:var(--pp-dark-blue, #2563eb);box-shadow:0 1px 2px rgba(0,0,0,.06)}
#su-workspace .su-tab svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#su-workspace .su-tab-count{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb);font-size:11.5px;font-weight:700}

#su-workspace .su-timeline{display:flex;flex-direction:column;gap:8px}
#su-workspace .su-rel-item{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);overflow:hidden;transition:border-color .15s}
#su-workspace .su-rel-item:hover{border-color:var(--pp-dark-line-strong, #d4d4d8)}
#su-workspace .su-rel-btn{width:100%;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 16px;border:0;background:transparent;cursor:pointer;text-align:left}
#su-workspace .su-rel-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#su-workspace .su-rel-dot{width:9px;height:9px;border-radius:50%;background:#2563eb;flex:none;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
#su-workspace .su-rel-dot.current{background:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.18)}
#su-workspace .su-rel-ver{font-size:15px;font-weight:700;color:var(--pp-dark-ink, #09090b)}
#su-workspace .su-rel-right{display:flex;align-items:center;gap:12px;color:var(--pp-dark-muted, #71717a);font-size:13px}
#su-workspace .su-rel-date{display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
#su-workspace .su-rel-date svg,#su-workspace .su-rel-chev{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;transition:transform .15s}
#su-workspace .su-rel-btn[aria-expanded="true"] .su-rel-chev{transform:rotate(180deg)}
#su-workspace .su-rel-body{padding:14px 18px 16px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #f1f5f9)}
#su-workspace .su-sec-block{margin-bottom:12px}
#su-workspace .su-sec-block:last-child{margin-bottom:0}
#su-workspace .su-sec-list{margin:6px 0 0;padding-left:18px;font-size:13.5px;color:var(--pp-dark-muted, #52525b);line-height:1.6}
#su-workspace .su-sec-list li{margin-bottom:3px}

#su-workspace .su-table-wrap{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;overflow-x:auto;-webkit-overflow-scrolling:touch}
#su-workspace .su-table{width:100%;margin:0;border-collapse:collapse}
#su-workspace .su-table thead th{background:var(--pp-dark-soft, #fafafa);color:var(--pp-dark-muted, #52525b);font-size:13px;font-weight:600;padding:11px 16px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);text-align:left;white-space:nowrap}
#su-workspace .su-table tbody td{padding:13px 16px;font-size:14px;color:var(--pp-dark-ink, #18181b);border-bottom:1px solid var(--pp-dark-line, #f1f5f9);vertical-align:middle}
#su-workspace .su-table tbody tr:last-child td{border-bottom:0}
#su-workspace .su-table tbody tr:hover{background:var(--pp-dark-soft, #fafafa)}

#modal-confirm-update .modal-dialog{max-width:440px}
#modal-confirm-update .modal-content{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
#modal-confirm-update .modal-header{padding:17px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7)}
#modal-confirm-update .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
#modal-confirm-update .modal-body{padding:18px 22px;font-size:13.5px;color:var(--pp-dark-muted, #52525b)}
#modal-confirm-update .modal-footer{padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:flex-end;gap:10px}

[data-bs-theme="dark"] .su-title,[data-bs-theme="dark"] #su-workspace .su-card-title,[data-bs-theme="dark"] #su-workspace .su-ver-num,[data-bs-theme="dark"] #su-workspace .su-rel-ver{color:#f4f4f5}
[data-bs-theme="dark"] #su-workspace .su-hero-card,[data-bs-theme="dark"] #su-workspace .su-card,[data-bs-theme="dark"] #su-workspace .su-rel-item{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #su-workspace .su-rel-body,[data-bs-theme="dark"] #su-workspace .su-table thead th,[data-bs-theme="dark"] #su-workspace .su-release-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #su-workspace .su-tab.active{background:#27272a;color:#60a5fa}

/* Button Hierarchy: soft-primary (secondary utility) & subtle (force reinstall) */
.su-btn.soft-primary{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}
.su-btn.soft-primary:hover{background:#dbeafe;border-color:#93c5fd;color:#1e40af}
.su-btn.subtle{background:var(--pp-dark-soft, #f8fafc);border-color:var(--pp-dark-line, #e2e8f0);color:var(--pp-dark-muted, #475569)}
.su-btn.subtle:hover{background:var(--pp-dark-raised, #f1f5f9);border-color:var(--pp-dark-line-strong, #cbd5e1);color:var(--pp-dark-ink, #0f172a)}
.su-btn-back{padding:0 12px;color:var(--pp-dark-muted, #64748b)}
[data-bs-theme="dark"] .su-btn.soft-primary{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.32);color:#60a5fa}
[data-bs-theme="dark"] .su-btn.soft-primary:hover{background:rgba(37,99,235,.26);border-color:rgba(96,165,250,.48);color:#93c5fd}
[data-bs-theme="dark"] .su-btn.subtle{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] .su-btn.subtle:hover{background:#27272a;color:#f4f4f5}

@media (max-width: 640px){
    .su-head{padding:0 4px}
    .su-title{font-size:20px}
    .su-head-actions{width:100%;display:flex;align-items:center;gap:8px}
    .su-head-actions .su-btn-back{flex:0 0 38px;width:38px;height:38px;padding:0;justify-content:center}
    .su-head-actions .su-btn-back .su-back-txt{display:none}
    .su-head-actions .su-btn-check{flex:1;height:38px;justify-content:center}
    #su-workspace{padding:0 4px 28px}
    #su-workspace .su-ver-row{--bs-gutter-x:10px;--bs-gutter-y:10px}
    #su-workspace .su-hero-card{padding:13px 12px;gap:10px;height:100%}
    #su-workspace .su-hero-top{gap:6px;flex-direction:column;align-items:flex-start}
    #su-workspace .su-hero-kicker{min-width:0;gap:7px}
    #su-workspace .su-icon-tile{width:28px;height:28px;border-radius:8px}
    #su-workspace .su-icon-tile svg{width:14px;height:14px}
    #su-workspace .su-hero-label{font-size:12px;line-height:1.25}
    #su-workspace .su-hero-top > .su-pill{display:none}
    #su-workspace .su-ver-num{font-size:22px;margin-bottom:6px}
    #su-workspace .su-pill{font-size:10.5px;padding:2px 7px;max-width:100%;overflow:hidden;text-overflow:ellipsis}
    #su-workspace .su-card-head{padding:12px 14px;gap:8px}
    #su-workspace .su-card-title{font-size:14px}
    #su-workspace .su-card-body{padding:13px 14px}
    #su-workspace .su-release-box{padding:12px 13px;font-size:12.5px;max-height:220px}
    #su-workspace #btnRunUpdate{width:100%;justify-content:center}
    #su-workspace .su-tabs{display:flex;width:100%}
    #su-workspace .su-tab{flex:1;justify-content:center;padding:0 6px;gap:5px;font-size:11.5px;white-space:nowrap;min-width:0}
    #su-workspace .su-tab svg{width:13px;height:13px;flex-shrink:0}
    #su-workspace .su-tab-count{min-width:18px;height:18px;padding:0 5px;font-size:10.5px;flex-shrink:0}
    #su-workspace .su-rel-btn{padding:12px 13px;gap:8px}
    #su-workspace .su-rel-ver{font-size:14px}
    #su-workspace .su-rel-right{gap:6px;font-size:12px}
    #su-workspace .su-rel-body{padding:12px 14px}
    #su-workspace .su-progress-wrap{padding:13px 14px}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl su-head" style="max-width:none;">
        <div class="row g-2 align-items-end">
            <div class="col">
                <div class="su-crumb">
                    <a href="javascript:void(0)" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">System Settings</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span>System Update</span>
                </div>
                <h2 class="su-title">System Update &amp; History</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="su-head-actions">
                    <button type="button" class="su-btn su-btn-back" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')" title="Back to System Settings" aria-label="Back to System Settings">
                        <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
                        <span class="su-back-txt">Back</span>
                    </button>
                    <button type="button" class="su-btn primary su-btn-check" onclick="load_content('System Update','<?php echo $site_url.$path_admin ?>/system-settings/update','nav-item-system-settings')">
                        <svg viewBox="0 0 24 24"><path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>
                        Check for Updates
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="su-workspace">
    <div class="container-xl">

        <div class="row g-3 mb-4 su-ver-row">
            <div class="col-6 col-md-6">
                <div class="su-hero-card">
                    <div class="su-hero-top">
                        <div class="su-hero-kicker">
                            <span class="su-icon-tile cobalt" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 20h10M9 16v4M15 16v4"/></svg>
                            </span>
                            <span class="su-hero-label">Current Version</span>
                        </div>
                        <span class="su-pill cobalt dot">Active System</span>
                    </div>
                    <div>
                        <p class="su-ver-num cobalt">v<?= htmlspecialchars($currentVersion) ?></p>
                        <div class="su-hero-foot">
                            <span class="su-pill zinc">PHP <?= htmlspecialchars(phpversion()) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-6">
                <div class="su-hero-card">
                    <div class="su-hero-top">
                        <div class="su-hero-kicker">
                            <span class="su-icon-tile <?= $hasRelease ? (version_compare($currentVersion, $latestVer, '<') ? 'amber' : 'green') : 'rose' ?>" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            </span>
                            <span class="su-hero-label">Latest Version</span>
                        </div>
                        <span class="su-pill green">GitHub Release</span>
                    </div>
                    <div>
                        <?php if ($hasRelease): ?>
                            <p class="su-ver-num <?= version_compare($currentVersion, $latestVer, '<') ? 'green' : 'cobalt' ?>" id="latest-ver-tag">v<?= htmlspecialchars($latestVer) ?></p>
                            <div class="su-hero-foot">
                                <?php if (version_compare($currentVersion, $latestVer, '<')): ?>
                                    <span class="su-pill amber dot">Update Available</span>
                                <?php elseif (version_compare($currentVersion, $latestVer, '==')): ?>
                                    <span class="su-pill green dot">Up to Date</span>
                                <?php else: ?>
                                    <span class="su-pill green dot">Latest</span>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <p class="su-ver-num muted">Unavailable</p>
                            <div class="su-hero-foot">
                                <span class="su-pill rose dot">Could not fetch release</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($preflightErrors)): ?>
            <div class="su-alert">
                <h4 class="su-alert-title">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                    Pre-flight Checks Failed
                </h4>
                <p class="mb-2" style="font-size:13.5px;">Please fix the following server issues before installing updates:</p>
                <ul class="mb-0 ps-3" style="font-size:13.5px;">
                    <?php foreach ($preflightErrors as $err) echo '<li>' . $err . '</li>'; ?>
                </ul>
            </div>
        <?php elseif ($canInstall): ?>
            <div class="su-card">
                <div class="su-card-head">
                    <h3 class="su-card-title">
                        <span class="su-icon-tile cobalt" style="width:30px;height:30px;border-radius:8px;"><svg viewBox="0 0 24 24" style="width:15px;height:15px;"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg></span>
                        Release Notes (<?= htmlspecialchars($latestRelease['tag_name']) ?>)
                    </h3>
                    <span class="su-pill cobalt">Published <?= date('d M Y', strtotime($latestRelease['published_at'] ?? 'now')) ?></span>
                </div>
                <div class="su-card-body">
                    <div class="su-release-box">
                        <?= pp_render_markdown($latestRelease['body'] ?? 'No release notes provided.') ?>
                    </div>

                    <div id="update-action-container">
                        <?php $isForceReinstall = version_compare($currentVersion, $latestVer, '=='); ?>
                        <?php if ($isForceReinstall): ?>
                            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:12px 14px;border-radius:11px;background:var(--pp-dark-soft,#f8fafc);border:1px solid var(--pp-dark-line,#e4e4e7);">
                                <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                    <span style="width:28px;height:28px;border-radius:8px;background:var(--pp-dark-green-bg,#ecfdf5);border:1px solid var(--pp-dark-green-line,#bbf7d0);color:var(--pp-dark-green,#059669);display:inline-flex;align-items:center;justify-content:center;flex:none;">
                                        <svg style="width:15px;height:15px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    </span>
                                    <div style="min-width:0;">
                                        <div style="font-size:13.5px;font-weight:600;color:var(--pp-dark-ink,#0f172a);line-height:1.3;">You're up to date on v<?= htmlspecialchars($latestVer) ?></div>
                                        <div style="font-size:12px;color:var(--pp-dark-muted,#64748b);line-height:1.35;">Re-install to repair core files or pull the latest hotfix build.</div>
                                    </div>
                                </div>
                                <button type="button" class="su-btn subtle" style="height:36px;padding:0 14px;font-size:13px;" id="btnRunUpdate" data-bs-toggle="modal" data-bs-target="#modal-confirm-update">
                                    <svg style="width:14px;height:14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                                    Re-install v<?= htmlspecialchars($latestVer) ?>
                                </button>
                            </div>
                        <?php else: ?>
                            <button type="button" class="su-btn primary" style="height:40px;padding:0 18px;" id="btnRunUpdate" data-bs-toggle="modal" data-bs-target="#modal-confirm-update">
                                <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="M7 11l5 5 5-5"/><path d="M12 4v12"/></svg>
                                Download &amp; Install v<?= htmlspecialchars($latestVer) ?>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div id="update-progress-container" class="su-progress-wrap" style="display:none;">
                        <div style="display:flex;align-items:flex-start;gap:10px;padding:11px 14px;border-radius:10px;background:var(--pp-dark-amber-bg, #fffbeb);border:1px solid #fde68a;color:var(--pp-dark-amber, #92400e);font-size:12.5px;line-height:1.45;margin-bottom:14px;">
                            <svg style="width:17px;height:17px;flex:none;margin-top:1px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            <div><strong>Update in progress</strong> — please do not refresh, close, or navigate away from this page until installation reaches 100%.</div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong id="update-status-text" style="color:var(--pp-dark-blue, #2563eb);font-size:14.5px;">Initializing...</strong>
                            <span id="update-percent" style="font-size:13.5px;font-weight:700;color:var(--pp-dark-ink, #0f172a);">0%</span>
                        </div>
                        <div class="su-progress-track">
                            <div id="update-progress-bar" class="su-progress-bar" style="transition:width .35s ease;"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2" style="gap:8px;flex-wrap:wrap;">
                            <p class="m-0" style="font-size:12.5px;color:var(--pp-dark-muted, #64748b);" id="update-subtext">Preparing update environment...</p>
                            <div id="update-stage-pills" style="display:flex;gap:6px;flex-wrap:wrap;font-size:11px;font-weight:600;">
                                <span data-stage="download" style="padding:2px 8px;border-radius:99px;background:var(--pp-dark-soft,#f1f5f9);color:var(--pp-dark-muted,#64748b);">1. Download</span>
                                <span data-stage="extract" style="padding:2px 8px;border-radius:99px;background:var(--pp-dark-soft,#f1f5f9);color:var(--pp-dark-muted,#64748b);">2. Extract</span>
                                <span data-stage="install" style="padding:2px 8px;border-radius:99px;background:var(--pp-dark-soft,#f1f5f9);color:var(--pp-dark-muted,#64748b);">3. Install</span>
                                <span data-stage="finalize" style="padding:2px 8px;border-radius:99px;background:var(--pp-dark-soft,#f1f5f9);color:var(--pp-dark-muted,#64748b);">4. Finalize</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal modal-blur fade" id="modal-confirm-update" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Install Update <?= htmlspecialchars($latestRelease['tag_name']) ?>?</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Proceeding will update Profess0rPay to <strong><?= htmlspecialchars($latestRelease['tag_name']) ?></strong>:</p>
                            <ul class="mb-0 ps-3">
                                <li>Core system files will be replaced safely.</li>
                                <li>Custom settings and database will be preserved.</li>
                                <li>Typically finishes in under 15 seconds.</li>
                            </ul>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="su-btn" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="su-btn primary" data-bs-dismiss="modal" onclick="startUpdateSequence()">Confirm &amp; Install</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php
            $autoUpdateEnabled = (get_env('auto_update_enabled', 'both', 'disabled') === 'enabled');
            $autoUpdateStatusText = trim((string) get_env('auto_update_last_status', 'both', ''));
            $autoUpdateLastChecked = trim((string) get_env('auto_update_last_checked', 'both', ''));
        ?>
        <div class="su-card">
            <div class="su-card-head">
                <h3 class="su-card-title">
                    <span class="su-icon-tile cobalt" style="width:30px;height:30px;border-radius:8px;"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg></span>
                    Smart Auto-Update
                </h3>
                <span id="su-auto-badge" class="su-pill <?= $autoUpdateEnabled ? 'green dot' : 'muted' ?>"><?= $autoUpdateEnabled ? 'Enabled (Safe Mode)' : 'Manual Only' ?></span>
            </div>
            <div class="su-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                <div style="flex:1;min-width:240px;">
                    <div style="font-size:13.5px;font-weight:600;color:var(--pp-dark-ink,#0f172a);margin-bottom:4px;">Automatically install verified updates during idle traffic</div>
                    <div style="font-size:12.5px;color:var(--pp-dark-muted,#64748b);line-height:1.5;">
                        When enabled, cron waits until no customers have active checkouts (last 15 min), verifies pre-flight permissions and release stability, and preserves your config, database &amp; media.
                    </div>
                    <?php if ($autoUpdateStatusText !== '' && $autoUpdateStatusText !== '--'): ?>
                        <div style="margin-top:8px;font-size:12px;color:var(--pp-dark-muted,#475569);">
                            <strong>Last check:</strong> <?= htmlspecialchars($autoUpdateStatusText, ENT_QUOTES, 'UTF-8') ?>
                            <?= ($autoUpdateLastChecked !== '' && $autoUpdateLastChecked !== '--') ? ' (' . htmlspecialchars($autoUpdateLastChecked, ENT_QUOTES, 'UTF-8') . ' UTC)' : '' ?>
                        </div>
                    <?php endif; ?>
                </div>
                <label class="form-check form-switch m-0" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input class="form-check-input" type="checkbox" id="pp-auto-update-toggle" style="width:44px;height:24px;cursor:pointer;" <?= $autoUpdateEnabled ? 'checked' : '' ?>>
                </label>
            </div>
        </div>

        <div id="section-history" class="su-card">
            <div class="su-card-head">
                <div class="su-tabs" role="tablist">
                    <button type="button" class="su-tab active" data-su-tab="changelog" role="tab" aria-selected="true">
                        <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                        Version Changelog
                    </button>
                    <button type="button" class="su-tab" data-su-tab="logs" role="tab" aria-selected="false">
                        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/><path d="m9 14 2 2 4-4"/></svg>
                        Installation Logs
                        <?php if (!empty($update_logs)): ?>
                            <span class="su-tab-count"><?= count($update_logs) ?></span>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <div class="su-card-body">

                <div id="su-pane-changelog">
                    <?php if (empty($changelog_releases)): ?>
                        <div class="text-center text-muted py-4">No changelog entries found.</div>
                    <?php else: ?>
                        <div class="su-timeline">
                            <?php foreach ($changelog_releases as $idx => $rel):
                                $isCurr = ($rel['version'] === $currentVersion);
                                $cid = 'changelog-' . str_replace('.', '-', $rel['version']);
                                $itemCount = 0;
                                foreach ($rel['sections'] as $secItems) { $itemCount += count($secItems); }
                            ?>
                            <div class="su-rel-item">
                                <button type="button" class="su-rel-btn" data-bs-toggle="collapse" data-bs-target="#<?= htmlspecialchars($cid) ?>" aria-expanded="false" aria-controls="<?= htmlspecialchars($cid) ?>">
                                    <span class="su-rel-left">
                                        <span class="su-rel-dot <?= $isCurr ? 'current' : '' ?>"></span>
                                        <span class="su-rel-ver">v<?= htmlspecialchars($rel['version']) ?></span>
                                        <?php if ($isCurr): ?>
                                            <span class="su-pill green">Current</span>
                                        <?php endif; ?>
                                        <span class="su-pill zinc"><?= $itemCount ?> <?= $itemCount === 1 ? 'change' : 'changes' ?></span>
                                    </span>
                                    <span class="su-rel-right">
                                        <span class="su-rel-date">
                                            <svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M16 3v4M8 3v4M4 11h16"/></svg>
                                            <?= date('d M Y', strtotime($rel['date'])) ?>
                                        </span>
                                        <svg class="su-rel-chev" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                                    </span>
                                </button>
                                <div class="collapse" id="<?= htmlspecialchars($cid) ?>">
                                    <div class="su-rel-body">
                                        <?php foreach ($rel['sections'] as $sec_title => $items):
                                            $low = strtolower($sec_title);
                                            $tone = ($low === 'added') ? 'green' : (($low === 'fixed') ? 'cobalt' : (($low === 'changed') ? 'amber' : 'zinc'));
                                        ?>
                                        <div class="su-sec-block">
                                            <span class="su-pill <?= $tone ?>"><?= htmlspecialchars(strtoupper($sec_title)) ?></span>
                                            <ul class="su-sec-list">
                                                <?php foreach ($items as $item): ?>
                                                    <li><?= pp_render_markdown($item) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="su-pane-logs" style="display:none;">
                    <div class="su-table-wrap">
                        <div class="table-responsive">
                            <table class="su-table">
                                <thead>
                                    <tr>
                                        <th>Timestamp</th>
                                        <th>Target Version</th>
                                        <th>Status</th>
                                        <th>Log Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($update_logs)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-4">No update installation logs found.</td></tr>
                                    <?php else: foreach ($update_logs as $log):
                                        $created = $log['created_at'] ?? 'now';
                                        try {
                                            $dt = new DateTime($created, new DateTimeZone('UTC'));
                                            $dt->setTimezone(new DateTimeZone($global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka'));
                                            $ts = $dt->format('d M Y, h:i A');
                                        } catch (Exception $e) {
                                            $ts = date('d M Y, h:i A', strtotime($created));
                                        }
                                        $isOk = (strtolower($log['status'] ?? '') === 'success');
                                    ?>
                                        <tr>
                                            <td style="white-space:nowrap;color:var(--pp-dark-muted, #52525b);"><?= htmlspecialchars($ts) ?></td>
                                            <td><span class="su-pill cobalt">v<?= htmlspecialchars($log['version'] ?? '') ?></span></td>
                                            <td><span class="su-pill dot <?= $isOk ? 'green' : 'rose' ?>"><?= $isOk ? 'Success' : 'Failed' ?></span></td>
                                            <td style="color:var(--pp-dark-muted, #52525b);font-size:13.5px;"><?= htmlspecialchars($log['log'] ?? 'N/A') ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT   = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var UPDATE_URL = <?= json_encode($site_url . $path_admin . '/system-settings/update', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    $(document).off('.suPage');

    $(document).on('click.suPage', '#su-workspace .su-tab', function () {
        var tab = this.getAttribute('data-su-tab');
        $('#su-workspace .su-tab').removeClass('active').attr('aria-selected', 'false');
        $(this).addClass('active').attr('aria-selected', 'true');
        $('#su-pane-changelog').toggle(tab === 'changelog');
        $('#su-pane-logs').toggle(tab === 'logs');
    });

    function startUpdateSequence() {
        var tagEl = document.getElementById('latest-ver-tag');
        if (!tagEl) return;
        var targetVersion = tagEl.innerText.replace('v', '').trim();
        var csrfEl = document.querySelector('input[name="csrf_token_default"]');
        var csrf = csrfEl ? csrfEl.value : '';

        document.getElementById('update-action-container').style.display = 'none';
        document.getElementById('update-progress-container').style.display = 'block';

        function showToast(ok, title, desc) {
            if (typeof createToast !== 'function') return;
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
            createToast({ title: title, description: desc, svg: svg, timeout: 6000, top: 70 });
        }

        function showError(msg) {
            var st = document.getElementById('update-status-text');
            var bar = document.getElementById('update-progress-bar');
            st.innerText = 'Update Failed!';
            st.style.color = 'var(--pp-dark-red, #dc2626)';
            document.getElementById('update-subtext').innerText = msg;
            bar.className = 'su-progress-bar is-err';
            showToast(false, 'Update Failed', msg);
            setTimeout(function () {
                document.getElementById('update-progress-container').style.display = 'none';
                document.getElementById('update-action-container').style.display = 'block';
                bar.style.width = '0%';
                bar.className = 'su-progress-bar';
                document.getElementById('update-percent').innerText = '0%';
                st.style.color = 'var(--pp-dark-blue, #2563eb)';
            }, 5000);
        }

        var barEl = document.getElementById('update-progress-bar');
        var pctEl = document.getElementById('update-percent');
        var stEl  = document.getElementById('update-status-text');
        var subEl = document.getElementById('update-subtext');
        var curPct = 0;
        var pollTimer = null;
        var pollInFlight = false;
        var updateRunning = true;
        var stageOrder = { preflight: 0, download: 1, extract: 2, install: 3, finalize: 4, done: 5 };

        function beforeUnloadGuard(e) {
            if (!updateRunning) return;
            e.preventDefault();
            e.returnValue = 'A system update is currently installing. Leaving or refreshing now may interrupt the update.';
            return e.returnValue;
        }
        window.addEventListener('beforeunload', beforeUnloadGuard);

        function releaseGuard() {
            updateRunning = false;
            window.removeEventListener('beforeunload', beforeUnloadGuard);
        }

        function updateStagePills(stage) {
            var curIdx = stageOrder[stage] || 0;
            var pills = document.querySelectorAll('#update-stage-pills [data-stage]');
            pills.forEach(function (el) {
                var s = el.getAttribute('data-stage');
                var idx = stageOrder[s] || 0;
                if (curIdx > idx || stage === 'done') {
                    el.style.background = '#dcfce7';
                    el.style.color = '#15803d';
                } else if (curIdx === idx) {
                    el.style.background = '#dbeafe';
                    el.style.color = '#1d4ed8';
                } else {
                    el.style.background = 'var(--pp-dark-soft,#f1f5f9)';
                    el.style.color = 'var(--pp-dark-muted,#64748b)';
                }
            });
        }

        function setProgress(pct, statusText, subText, stage) {
            if (pct > curPct) curPct = pct;
            if (barEl) barEl.style.width = curPct + '%';
            if (pctEl) pctEl.innerText = curPct + '%';
            if (statusText && stEl) stEl.innerText = statusText;
            if (subText && subEl) subEl.innerText = subText;
            if (stage) updateStagePills(stage);
        }

        function stopPolling() {
            if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        }

        setProgress(2, 'Checking server requirements...', 'Preparing update to v' + targetVersion + '...', 'preflight');

        pollTimer = setInterval(function () {
            if (!updateRunning || pollInFlight) return;
            pollInFlight = true;
            $.ajax({
                type: 'POST', url: ENDPOINT, dataType: 'json', timeout: 8000,
                data: { action: 'system-update-progress', csrf_token: csrf },
                success: function (p) {
                    if (!updateRunning || !p) return;
                    if (typeof p.percent === 'number' && p.percent > 0 && p.stage !== 'idle' && p.stage !== 'error') {
                        setProgress(Math.min(99, p.percent), p.label || null, p.detail || null, p.stage || null);
                    }
                },
                complete: function () { pollInFlight = false; }
            });
        }, 600);

        $.ajax({
            type: 'POST', url: ENDPOINT, dataType: 'json', timeout: 310000,
            data: { action: 'process-system-update', step: 4, csrf_token: csrf },
            success: function (result) {
                stopPolling();
                releaseGuard();
                if (!result || result.status !== 'success') { showError((result && result.message) ? result.message : 'Update failed.'); return; }
                setProgress(100, 'Update installed!', 'System updated to v' + result.version + '. Refreshing page...', 'done');
                showToast(true, 'Update installed', 'System updated to v' + result.version + ' — refreshing...');
                setTimeout(function () {
                    try {
                        if ('caches' in window && caches.keys) {
                            caches.keys().then(function (keys) {
                                keys.forEach(function (k) { caches.delete(k); });
                            }).catch(function () {});
                        }
                    } catch (e) {}
                    var cleanUrl = window.location.href.split('#')[0]
                        .replace(/([?&])_pp_updated=\d+(&?)/g, function (_, p1, p2) { return p2 ? p1 : ''; })
                        .replace(/[?&]$/, '');
                    var sep = cleanUrl.indexOf('?') === -1 ? '?' : '&';
                    window.location.replace(cleanUrl + sep + '_pp_updated=' + Date.now());
                }, 1400);
            },
            error: function () {
                stopPolling();
                releaseGuard();
                showError('Could not confirm the update. Reload the update page before retrying.');
            }
        });
    }

    window.startUpdateSequence = startUpdateSequence;

    var autoToggle = document.getElementById('pp-auto-update-toggle');
    if (autoToggle) {
        autoToggle.addEventListener('change', function () {
            var checked = this.checked;
            var csrfEl = document.querySelector('input[name="csrf_token_default"]');
            var csrf = csrfEl ? csrfEl.value : '';
            var badge = document.getElementById('su-auto-badge');
            autoToggle.disabled = true;
            $.ajax({
                url: ENDPOINT,
                type: 'POST',
                dataType: 'json',
                data: { action: 'toggle-auto-update', enabled: checked ? '1' : '0', csrf_token: csrf },
                success: function (res) {
                    if (res && res.csrf_token && csrfEl) {
                        csrfEl.value = res.csrf_token;
                    }
                    if (res && res.status === 'true') {
                        if (badge) {
                            badge.className = 'su-pill ' + (checked ? 'green dot' : 'muted');
                            badge.textContent = checked ? 'Enabled (Safe Mode)' : 'Manual Only';
                        }
                        if (typeof showToast === 'function') {
                            showToast(true, 'Smart Auto-Update', res.message || 'Saved.');
                        }
                    } else {
                        autoToggle.checked = !checked;
                        if (typeof showToast === 'function') {
                            showToast(false, 'Smart Auto-Update', (res && res.message) ? res.message : 'Could not update setting.');
                        }
                    }
                },
                error: function () {
                    autoToggle.checked = !checked;
                    if (typeof showToast === 'function') {
                        showToast(false, 'Smart Auto-Update', 'Network error while saving setting.');
                    }
                },
                complete: function () {
                    autoToggle.disabled = false;
                }
            });
        });
    }
})(jQuery);
</script>
