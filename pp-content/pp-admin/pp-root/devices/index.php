<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    // Resolve direct latest APK download URL from GitHub Releases (6-hour cache + rate-limit-proof fallback)
    $companion_app_url = 'https://github.com/profess0r-null/profess0rpay-app/releases/latest';
    $companion_app_size = 'Latest Release';
    $companion_app_direct = false;
    $activeApkFile = '';

    $appCacheFile = sys_get_temp_dir() . '/profess0rpay-app-release-cache.json';
    $appRel = null;
    if (is_file($appCacheFile) && (time() - (int)@filemtime($appCacheFile)) < 21600) {
        $decoded = json_decode((string)@file_get_contents($appCacheFile), true);
        if (is_array($decoded) && !empty($decoded['url'])) $appRel = $decoded;
    }
    if ($appRel === null && function_exists('curl_init')) {
        // 1. Try GitHub Releases API for exact asset URL + size
        $ch = curl_init('https://api.github.com/repos/profess0r-null/profess0rpay-app/releases/latest');
        if ($ch) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT => 'Profess0rPay-Panel',
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($body)) {
                $json = json_decode($body, true);
                if (is_array($json) && !empty($json['assets'])) {
                    $tag = trim((string)($json['tag_name'] ?? ''));
                    foreach ($json['assets'] as $asset) {
                        $aName = (string)($asset['name'] ?? '');
                        $aUrl  = (string)($asset['browser_download_url'] ?? '');
                        if (preg_match('/\.apk$/i', $aName) && strpos($aUrl, 'https://github.com/profess0r-null/profess0rpay-app/releases/download/') === 0) {
                            $mb = !empty($asset['size']) ? number_format(((float)$asset['size']) / 1048576, 1) . ' MB' : '';
                            $appRel = ['url' => $aUrl, 'tag' => $tag, 'size' => $mb, 'direct' => true];
                            break;
                        }
                    }
                }
            }
        }
        // 2. Rate-limit-proof fallback via /releases/latest redirect
        if ($appRel === null) {
            $ch2 = curl_init('https://github.com/profess0r-null/profess0rpay-app/releases/latest');
            if ($ch2) {
                curl_setopt_array($ch2, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HEADER => true,
                    CURLOPT_NOBODY => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_USERAGENT => 'Profess0rPay-Panel',
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => 6,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ]);
                $hdr = (string)curl_exec($ch2);
                curl_close($ch2);
                if (preg_match('/^location:\s*https:\/\/github\.com\/profess0r-null\/profess0rpay-app\/releases\/tag\/(v?[0-9]+(?:\.[0-9]+){1,3})/im', $hdr, $m)) {
                    $tag = trim($m[1]);
                    $ver = ltrim($tag, 'vV');
                    $directUrl = 'https://github.com/profess0r-null/profess0rpay-app/releases/download/' . $tag . '/Profess0rPay-v' . $ver . '.apk';
                    $appRel = ['url' => $directUrl, 'tag' => $tag, 'size' => '', 'direct' => true];
                }
            }
        }
        if ($appRel !== null) {
            @file_put_contents($appCacheFile, json_encode($appRel));
        }
    }
    if (is_array($appRel) && !empty($appRel['url'])) {
        $companion_app_url = $appRel['url'];
        $companion_app_direct = !empty($appRel['direct']);
        $parts = [];
        if (!empty($appRel['tag'])) $parts[] = $appRel['tag'];
        if (!empty($appRel['size'])) $parts[] = $appRel['size'];
        $companion_app_size = !empty($parts) ? implode(' · ', $parts) : 'Latest Release';
    }
?>

<style>
<?php

$deviceListStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#device-workspace', '#device-summary', '#device-pagination', '#device-filter-count'],
    $deviceListStyles
);
?>
#device-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 24px}
#device-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#device-workspace .sms-panel{width:100%;flex:1 1 auto}
#device-workspace table{width:100%;margin:0}
#device-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px}
#device-workspace table td{font-weight:400;box-shadow:none}
#device-workspace table tbody tr{height:auto}
#device-workspace .sms-check{padding-right:0!important}
#device-workspace .sms-footer{border-radius:0 0 12px 12px}
#device-workspace .sms-search input{box-shadow:none}
#device-workspace .sms-search{font-weight:400}
#device-workspace .bulk-action{margin-right:auto;height:34px;padding:0 12px;font-size:13px;font-weight:600;border-radius:8px}
#device-workspace .filter-tab-data{background:var(--sms-soft);border-bottom:1px solid var(--sms-line);padding:16px 24px!important}
#device-workspace .sms-filter-strip{border-bottom:1px solid var(--sms-line)}
#device-workspace #device-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#device-workspace #device-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#device-workspace #device-pagination .active .page-link{background:var(--sms-accent);color:white}
#device-workspace #device-pagination .disabled{opacity:.55;pointer-events:none}
#device-workspace.dev-hide-db_id [data-column="db_id"],
#device-workspace.dev-hide-device_id [data-column="device_id"],
#device-workspace.dev-hide-name [data-column="name"],
#device-workspace.dev-hide-model [data-column="model"],
#device-workspace.dev-hide-android [data-column="android"],
#device-workspace.dev-hide-app_version [data-column="app_version"],
#device-workspace.dev-hide-status [data-column="status"],
#device-workspace.dev-hide-payment_review [data-column="payment_review"],
#device-workspace.dev-hide-created [data-column="created"],
#device-workspace.dev-hide-sync [data-column="sync"]{display:none}
#device-workspace .dev-review-wrap{display:inline-flex;align-items:center;gap:8px;cursor:pointer;user-select:none}
#device-workspace .dev-review-wrap.is-readonly{cursor:default;opacity:.72}
#device-workspace .dev-review-switch{margin:0;cursor:pointer;width:36px;height:20px}
#device-workspace .dev-review-switch:disabled{cursor:wait}
#device-workspace .dev-review-label{font-size:12px;font-weight:600;line-height:16px}
#device-workspace .dev-review-label.is-on{color:#15803d}
#device-workspace .dev-review-label.is-off{color:#64748b}
[data-bs-theme="dark"] #device-workspace .dev-review-label.is-on{color:#4ade80}
[data-bs-theme="dark"] #device-workspace .dev-review-label.is-off{color:#94a3b8}
#device-workspace .dev-name-input{width:170px;max-width:100%;height:36px;padding:6px 12px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);border-radius:8px;background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #09090b);font-size:13.5px;font-weight:400;line-height:20px;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:border-color .15s,box-shadow .15s}
#device-workspace .dev-name-input:focus{outline:none;border-color:var(--sms-accent);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
#device-workspace .dev-name-input.is-saved{border-color:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.14)}
#device-workspace .dev-name-input[readonly]{background:var(--pp-dark-soft, #fafafa);cursor:default}
#device-workspace .dev-status-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.025em;text-transform:uppercase;line-height:16px;border:1px solid}
#device-workspace .dev-status-badge.connected{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#device-workspace .dev-status-badge.disconnected{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #e11d48)}
#device-workspace .dev-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:14px}
#device-workspace .dev-action-link{display:inline-flex;align-items:center;gap:5px;font-size:13.5px;font-weight:600;color:var(--sms-accent);text-decoration:none}
#device-workspace .dev-action-link:hover{text-decoration:underline}
#device-workspace .dev-action-link.dev-verify-link{color:var(--sms-accent)}
#device-workspace .dev-action-link.dev-delete-link{color:var(--pp-dark-red, #dc2626)}
#device-workspace .dev-action-link svg{width:15px;height:15px;fill:currentColor;stroke:none;flex:none}
#device-workspace .dev-action-link.dev-verify-link svg{fill:none;stroke:currentColor;stroke-width:1.9}
#device-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
[data-bs-theme="dark"] #device-workspace .sms-confirm p{color:#a1a1aa}
[data-bs-theme="dark"] #device-workspace .dev-name-input{background:#18181b;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] #device-workspace .dev-status-badge.connected{background:rgba(37,99,235,.16);border-color:rgba(59,130,246,.35);color:#60a5fa}
[data-bs-theme="dark"] #device-workspace .dev-status-badge.disconnected{background:rgba(225,29,72,.16);border-color:rgba(244,63,94,.35);color:#ef4444}
.dev-download-btn{display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 14px;border-radius:10px;border:1px solid var(--pp-dark-line-strong, #e2e8f0);background:var(--pp-dark-surface, #ffffff);color:var(--pp-dark-ink, #0f172a);font-size:13.5px;font-weight:600;text-decoration:none;box-shadow:0 1px 2px rgba(15,23,42,.05);transition:all .16s ease}
.dev-download-btn:hover{background:var(--pp-dark-soft, #f8fafc);border-color:#cbd5e1;color:var(--pp-dark-ink, #0f172a);transform:translateY(-1px);box-shadow:0 4px 12px rgba(15,23,42,.08);text-decoration:none}
.dev-download-btn{display:inline-flex;align-items:center;gap:8px;height:38px;padding:0 13px;border-radius:9px;border:1px solid #bbf7d0;background:#f0fdf4;color:#15803d;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s,box-shadow .15s}
.dev-download-btn:hover{background:#dcfce7;border-color:#86efac;color:#166534;box-shadow:0 2px 8px rgba(22,163,74,.12)}
.dev-download-btn .dev-dl-ic{display:inline-flex;align-items:center;justify-content:center;flex:none;color:currentColor}
.dev-download-btn .dev-dl-ic svg{width:15px;height:15px}
.dev-download-btn .dev-dl-pill{font-size:11px;font-weight:700;padding:2px 7px;border-radius:6px;background:rgba(22,163,74,.12);color:#15803d;letter-spacing:.01em}
[data-bs-theme="dark"] .dev-download-btn{background:rgba(22,163,74,.12);border-color:rgba(74,222,128,.28);color:#4ade80}
[data-bs-theme="dark"] .dev-download-btn:hover{background:rgba(22,163,74,.2);border-color:rgba(74,222,128,.45);color:#86efac}
[data-bs-theme="dark"] .dev-download-btn .dev-dl-pill{background:rgba(74,222,128,.16);color:#86efac}
#modal-downloadApp .modal-dialog{max-width:650px;margin:20px auto}
#modal-downloadApp .modal-content{border:1px solid var(--pp-dark-line, #e2e8f0);border-radius:16px;background:var(--pp-dark-surface, #ffffff);color:var(--pp-dark-ink, #0f172a);box-shadow:0 24px 60px rgba(15,23,42,.18);overflow:hidden}
.dlm-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 22px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
.dlm-brand{display:flex;align-items:center;gap:12px;min-width:0}
.dlm-icon{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;display:inline-flex;align-items:center;justify-content:center;flex:none;box-shadow:0 4px 12px rgba(37,99,235,.22)}
.dlm-icon svg{width:21px;height:21px}
.dlm-title{margin:0;font-size:16px;font-weight:700;letter-spacing:-.015em;color:var(--pp-dark-ink, #0f172a)}
.dlm-sub{margin:2px 0 0;font-size:12.5px;color:var(--pp-dark-muted, #64748b)}
.dlm-link-card{margin:16px 22px 0;padding:12px 14px;border-radius:12px;background:var(--pp-dark-soft, #f8fafc);border:1px solid var(--pp-dark-line, #e2e8f0)}
.dlm-link-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dlm-url-box{flex:1;min-width:200px;display:flex;align-items:center;gap:6px;height:38px;padding:0 11px;border-radius:9px;background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line-strong, #cbd5e1)}
.dlm-url-box input{border:0;background:transparent;width:100%;font-size:12.5px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--pp-dark-ink, #1e293b);outline:0}
.dlm-copy-btn{display:inline-flex;align-items:center;gap:5px;height:38px;padding:0 12px;border-radius:9px;border:1px solid var(--pp-dark-line-strong, #cbd5e1);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #1e293b);font-size:12.5px;font-weight:600;cursor:pointer;transition:all .15s}
.dlm-copy-btn:hover{border-color:#2563eb;color:#2563eb}
.dlm-copy-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.dlm-dl-primary{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 16px;border-radius:9px;background:#16a34a;border:1px solid #16a34a;color:#fff;font-size:13px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(22,163,74,.22);transition:background .15s}
.dlm-dl-primary:hover{background:#15803d;border-color:#15803d;color:#fff;text-decoration:none}
.dlm-dl-primary svg{width:15px;height:15px}
.dlm-tabs{display:flex;gap:6px;padding:12px 22px 0;border-bottom:1px solid var(--pp-dark-line, #e2e8f0)}
.dlm-tab{border:0;background:transparent;padding:8px 12px 10px;font-size:13px;font-weight:600;color:var(--pp-dark-muted, #64748b);border-bottom:2px solid transparent;cursor:pointer;transition:all .15s}
.dlm-tab:hover{color:var(--pp-dark-ink, #0f172a)}
.dlm-tab.is-active{color:#2563eb;border-bottom-color:#2563eb}
.dlm-body{padding:16px 22px 20px;max-height:56vh;overflow-y:auto}
.dlm-panel[hidden]{display:none}
.dlm-list{display:flex;flex-direction:column;gap:10px}
.dlm-item{display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border-radius:11px;border:1px solid var(--pp-dark-line, #e2e8f0);background:var(--pp-dark-surface, #fff)}
.dlm-item.is-warn{background:#fffbeb;border-color:#fde68a}
.dlm-badge-num{width:24px;height:24px;border-radius:999px;background:#eff6ff;color:#2563eb;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none;margin-top:1px}
.dlm-item.is-warn .dlm-badge-num{background:#fef3c7;color:#b45309}
.dlm-tag{display:inline-flex;align-items:center;padding:1px 7px;margin-left:6px;border-radius:999px;font-size:10.5px;font-weight:700;background:#fef3c7;color:#b45309;vertical-align:middle}
.dlm-tag.blue{background:#eff6ff;color:#2563eb}
.dlm-badge-ic{width:28px;height:28px;border-radius:8px;background:#ecfdf5;color:#16a34a;display:inline-flex;align-items:center;justify-content:center;flex:none;margin-top:1px}
.dlm-badge-ic.warn{background:#fffbeb;color:#d97706}
.dlm-badge-ic svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.dlm-item h6{margin:0 0 3px;font-size:13.5px;font-weight:700;color:var(--pp-dark-ink, #0f172a)}
.dlm-item p{margin:0;font-size:12.5px;line-height:1.55;color:var(--pp-dark-muted, #475569)}
.dlm-item code{font-size:11.5px;padding:1px 5px;border-radius:5px;background:rgba(15,23,42,.06);color:var(--pp-dark-ink, #0f172a);font-weight:600}
.dlm-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 22px;border-top:1px solid var(--pp-dark-line, #f1f5f9);background:var(--pp-dark-soft, #f8fafc)}
.dlm-foot-note{font-size:12px;color:var(--pp-dark-muted, #64748b)}
.dlm-close-btn{height:36px;padding:0 16px;border-radius:9px;border:1px solid var(--pp-dark-line-strong, #cbd5e1);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #1e293b);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s}
.dlm-close-btn:hover{background:var(--pp-dark-soft, #f1f5f9)}
[data-bs-theme="dark"] .dlm-close-btn{background:#18181b;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] .dlm-close-btn:hover{background:#27272a}
[data-bs-theme="dark"] #modal-downloadApp .modal-content{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .dlm-head,[data-bs-theme="dark"] .dlm-tabs{border-color:#27272a}
[data-bs-theme="dark"] .dlm-link-card,[data-bs-theme="dark"] .dlm-foot{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .dlm-url-box,[data-bs-theme="dark"] .dlm-copy-btn,[data-bs-theme="dark"] .dlm-item{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .dlm-item.is-warn{background:rgba(245,158,11,.08);border-color:rgba(251,191,36,.28)}
[data-bs-theme="dark"] .dlm-item.is-warn .dlm-badge-num,[data-bs-theme="dark"] .dlm-tag{background:rgba(245,158,11,.18);color:#fbbf24}
[data-bs-theme="dark"] .dlm-tag.blue{background:rgba(37,99,235,.18);color:#60a5fa}
[data-bs-theme="dark"] .dlm-item code{background:rgba(255,255,255,.08);color:#f4f4f5}
[data-bs-theme="dark"] .dlm-badge-num{background:rgba(37,99,235,.18);color:#60a5fa}
[data-bs-theme="dark"] .dlm-badge-ic{background:rgba(22,163,74,.18);color:#4ade80}
[data-bs-theme="dark"] .dlm-badge-ic.warn{background:rgba(245,158,11,.18);color:#fbbf24}
@media (max-width: 576px) {
    #modal-downloadApp .modal-dialog{max-width:calc(100vw - 20px);margin:10px auto}
    .dlm-head,.dlm-tabs,.dlm-body,.dlm-foot{padding-left:15px;padding-right:15px}
    .dlm-link-card{margin:12px 15px 0;padding:10px}
    .dlm-url-box{flex:1 1 100%;min-width:0}
    .dlm-copy-btn,.dlm-dl-primary{flex:1 1 0;justify-content:center;padding:0 10px}
    .dlm-foot{flex-wrap:wrap;justify-content:flex-end}
    .dlm-foot-note{width:100%;text-align:center}
    .dlm-close-btn{width:100%}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
            
                <div class="page-pretitle">MFS Automation<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Devices</span></div>
                <h2 class="page-title">Devices</h2>
            </div>

            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-2">
                    <span class="global-loaderSpinner"></span>

                    <button type="button" class="dev-download-btn" data-bs-toggle="modal" data-bs-target="#modal-downloadApp" title="Download &amp; Setup Profess0rPay Android Companion App">
                        <span class="dev-dl-ic" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/></svg>
                        </span>
                        <span>Download App</span>
                        <span class="dev-dl-pill">APK<?= $companion_app_size !== '' ? ' · ' . htmlspecialchars($companion_app_size, ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </button>
                   
                    <span data-bs-target="#modal-createItem" data-bs-toggle="modal" onclick="iniConnectDeviceInfo()" class="<?= hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'connect', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>">
                        <a href="javascript:void(0)" class="dev-connect-btn d-inline-flex">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2.5"/><path d="M12 18h.01"/><path d="M9.5 9.5a3.5 3.5 0 0 1 5 0"/><path d="M12 12h.01"/></svg>
                            <span>Connect Device</span>
                        </a>
                    </span>
                </div>
                
                
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="device-workspace">
    <div class="container-xl">
        <div class="row">
            <div class="col-12">
                <div class="sms-panel" id="device-data-panel">
                    <div class="w-100">
                        <div class="sms-filter-strip">
                           <button type="button" class="sms-filter-icon" data-bs-toggle="offcanvas" data-bs-target="#deviceFilterOffcanvas" aria-controls="deviceFilterOffcanvas" aria-label="Filter devices" title="Filters">
                               <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                               <span id="device-filter-count">0</span>
                           </button>
                        </div>
                    </div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="deviceFilterOffcanvas" aria-labelledby="deviceFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="deviceFilterLabel" style="font-size:16px;font-weight:600;">Filter Devices</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label for="filter-status" class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="connected">Connected</option>
                <option value="disconnected">Disconnected</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="filter-created-from" class="form-label">Created From</label>
            <input type="date" class="form-control" id="filter-created-from">
        </div>
        <div class="mb-3">
            <label for="filter-created-until" class="form-label">Created Until</label>
            <input type="date" class="form-control" id="filter-created-until">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" data-bs-dismiss="offcanvas" onclick="updateDeviceFilterCount(); load_data_list(1);" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" data-bs-dismiss="offcanvas" onclick="filter_hide_show_reset('filter-tab-data')" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="sms-toolbar">
<button class="btn btn-danger bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
<label class="sms-search"><svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg><input type="search" class="search_input" placeholder="Search" aria-label="Search devices"></label>
<div class="sms-tools">
    <button type="button" class="sms-column-icon" id="device-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="device-columns-menu">
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
    </button>
</div>
</div>
                  <div class="table-responsive sms-table-scroll">
                    <table>
                      <thead>
                        <tr>
                            <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all devices"></th>
                            <th data-column="db_id">Id</th>
                            <th data-column="device_id">Device ID</th>
                            <th data-column="name">Device name</th>
                            <th data-column="model">Device model</th>
                            <th data-column="android">Android Version</th>
                            <th data-column="app_version">App Version</th>
                            <th data-column="status">Status</th>
                            <th data-column="payment_review" title="Allow this device to approve or reject pending payments">Payment Approval</th>
                            <th data-column="created">Created Date</th>
                            <th data-column="sync">Last Sync</th>
                            <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                        </tr>
                      </thead>
                      <tbody class="table-data-list">

                      </tbody>
                    </table>
                  </div>
<div class="sms-footer">
<p class="m-0 table-data-list-entries" id="device-summary" aria-live="polite"></p>
<label class="sms-per-page">Per page <select class="show_limit" aria-label="Devices per page"><option value="8">8</option><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option></select></label>
<div class="table-data-list-pagination" id="device-pagination"></div>
</div>
                </div>
            </div>
        </div>
    </div>
    <dialog id="dev-confirm" class="sms-dialog sms-confirm" aria-labelledby="dev-confirm-title">
        <form id="dev-confirm-form">
            <header><h3 id="dev-confirm-title">Delete device?</h3></header>
            <div class="sms-dialog-body">
                <p id="dev-confirm-description">Permanently delete this device? This cannot be undone.</p>
                <div id="dev-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-dev-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="dev-confirm-submit">Delete device</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="modal fade pp-bulk-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="pp-bulk-head-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
                <h5 class="modal-title model-bulkAction-title" id="scrollableLabel">Bulk Action</h5>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="pp-bulk-sub">Choose an action to apply to the selected devices.</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="pp-bulk-list" role="radiogroup">
                    <?php if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'delete', $global_user_response['response'][0]['role'])): ?>
                    <div class="pp-bulk-opt is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic red"><svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Delete Selected</span><span class="pp-bulk-opt-desc">Disconnect and remove the selected devices</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="pp-bulk-btn me-auto" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="pp-bulk-btn is-primary model-bulkAction-btn">Apply Action</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-editDeviceName" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit Device Name</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Device Name</label>
              <input type="text" class="form-control" id="edit-device-name-input" placeholder="e.g. My Galaxy S24">
              <input type="hidden" id="edit-device-id-input">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="saveDeviceName()">Save changes</button>
          </div>
        </div>
    </div>
</div>

<style>
.dev-connect-btn{align-items:center;justify-content:center;gap:8px;height:39px;padding:0 16px;border-radius:10px;border:1px solid #2563eb;background:#2563eb;color:#ffffff!important;font-size:13.5px;font-weight:600;text-decoration:none!important;box-shadow:0 4px 12px rgba(37,99,235,.26);transition:background .15s,border-color .15s,transform .12s}
.dev-connect-btn:hover{background:#1d4ed8;border-color:#1d4ed8;color:#ffffff!important;text-decoration:none!important}
.dev-connect-btn:active{transform:scale(.98)}
.dev-connect-btn svg{flex:none;color:#ffffff}
.dev-connect-btn-icon{width:39px;padding:0}

#modal-createItem{--pair-accent:#2563eb;--pair-accent-soft:#eff6ff;--pair-ink:#0f172a;--pair-muted:#64748b}
#modal-createItem .modal-dialog{max-width:540px;margin:24px auto}
#modal-createItem .modal-content{border:1px solid #e2e8f0;border-radius:18px;background:#ffffff;color:var(--pair-ink);overflow:hidden;box-shadow:0 24px 64px -12px rgba(15,23,42,.24)}
#modal-createItem .pair-layout{display:block;overflow-y:auto;max-height:calc(100dvh - 48px)}
#modal-createItem .pair-main{min-width:0;display:flex;flex-direction:column;background:#ffffff}
#modal-createItem .pair-header{display:flex;align-items:flex-start;justify-content:space-between;padding:22px 26px 18px;gap:14px;border-bottom:1px solid #f1f5f9}
#modal-createItem .pair-brand{display:flex;align-items:center;gap:10px}
#modal-createItem .pair-symbol{display:none}
#modal-createItem .modal-title{font-size:20px;letter-spacing:-.025em;line-height:1.25;font-weight:700;margin:0;color:#0f172a}
#modal-createItem .pair-subtitle{font-size:13.5px;line-height:1.5;color:#64748b;margin:4px 0 0}
#modal-createItem .btn-close{opacity:.55;padding:9px;margin:2px 0 0;border-radius:9px;background-size:11px;flex:none;transition:background-color .15s,opacity .15s}
#modal-createItem .btn-close:hover{opacity:1;background-color:#f1f5f9}

#modal-createItem .pair-platform-wrap{padding:18px 26px 14px;display:flex;justify-content:center}
#modal-createItem .pair-platforms{display:grid;grid-template-columns:1fr 1fr;width:100%;gap:4px;padding:4px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc}
#modal-createItem .pair-platform-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:0;background:transparent;color:#64748b;padding:9px 14px;border-radius:9px;font-size:14px;font-weight:600;cursor:pointer;transition:background .15s,color .15s,box-shadow .15s}
#modal-createItem .pair-platform-btn svg{width:16px;height:16px;flex:none}
#modal-createItem .pair-platform-btn.is-active{background:#ffffff;color:#2563eb;box-shadow:0 1px 3px rgba(15,23,42,.09)}
#modal-createItem .ios-on-pill{display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:11px;font-weight:700;line-height:1.35}
#modal-createItem[data-pair-platform=iphone] .pair-nav,
#modal-createItem[data-pair-platform=iphone] .pair-body,
#modal-createItem[data-pair-platform=iphone] .pair-footer{display:none}
#modal-createItem[data-pair-platform=android] .pair-iphone-body{display:none}

#modal-createItem .pair-nav{padding:2px 26px 0;display:flex;align-items:center;gap:10px;justify-content:space-between}
#modal-createItem .pair-methods{position:relative;isolation:isolate;display:grid;grid-template-columns:1fr 1fr;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:10px;padding:3px;gap:0;flex:1}
#modal-createItem .pair-methods:before{content:'';position:absolute;z-index:-1;inset:3px auto 3px 3px;width:calc(50% - 3px);background:#ffffff;box-shadow:0 1px 2px rgba(15,23,42,.07);border-radius:7px;transition:transform .24s cubic-bezier(.2,.8,.2,1)}
#modal-createItem[data-pair-mode=manual] .pair-methods:before{transform:translateX(100%)}
#modal-createItem .pair-methods button{border:0;border-radius:7px;background:transparent;color:#64748b;padding:8px 12px;display:flex;gap:6px;align-items:center;justify-content:center;font:inherit;font-size:13.5px;font-weight:600;white-space:nowrap;transition:color .18s}
#modal-createItem .pair-methods button[aria-selected=true]{color:#0f172a}
#modal-createItem .pair-methods svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#modal-createItem .pair-refresh{display:grid;place-items:center;border:1px solid #e2e8f0;background:#ffffff;border-radius:9px;width:38px;height:38px;color:#64748b;font-size:0;transition:color .15s,background .15s,border-color .15s}
#modal-createItem .pair-refresh svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;transition:transform .3s}
#modal-createItem .pair-refresh:hover{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#modal-createItem .pair-refresh:hover svg{transform:rotate(90deg)}
#modal-createItem[data-pair-state=loading] .pair-refresh svg{animation:pair-turn 1.1s linear infinite}

#modal-createItem .pair-body{padding:20px 26px 18px;flex:1}
#modal-createItem[data-pair-mode=qr] .pair-manual,#modal-createItem[data-pair-mode=manual] .pair-scan{display:none}
#modal-createItem .pair-scan,#modal-createItem .pair-manual{animation:pair-enter .2s ease-out}
#modal-createItem .pair-qr-box{text-align:center;padding:2px 0 4px}
#modal-createItem .pair-qr{position:relative;display:grid;place-items:center;width:264px;min-height:264px;margin:0 auto;padding:14px;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 2px 12px rgba(15,23,42,.05)}
#modal-createItem .loading-process{margin:0!important;padding:0!important;min-height:236px;width:100%;display:grid;place-items:center}
#modal-createItem #qrcode{position:relative;display:inline-block;background:#ffffff!important;padding:0;border-radius:6px;line-height:0}
#modal-createItem #qrcode :is(img:not(.pair-qr-logo-img),canvas){width:236px!important;height:236px!important;display:block}
#modal-createItem .pair-qr-logo{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:46px;height:46px;border-radius:11px;background:#ffffff;padding:3px;border:2px solid #ffffff;box-shadow:0 2px 10px rgba(15,23,42,.18);display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:2}
#modal-createItem .pair-qr-logo-img{width:100%!important;height:100%!important;object-fit:cover;border-radius:8px;display:block}
#modal-createItem .pair-caption{font-size:13.5px;line-height:1.55;color:#475569;margin:16px auto 0;max-width:340px}
#modal-createItem .pair-caption strong{font-weight:600;color:#0f172a}
#modal-createItem .pair-inline-steps{display:none}
#modal-createItem .pair-status{margin:12px auto 0;display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:#15803d;background:#f0fdf4;border:1px solid #dcfce7;padding:5px 12px;border-radius:999px}
#modal-createItem .pair-status:before{content:'';width:7px;height:7px;border-radius:50%;background:#16a34a}
#modal-createItem[data-pair-state=error] .pair-status{display:none}

#modal-createItem .pair-field,#modal-createItem .pair-otp-card{margin-bottom:16px}
#modal-createItem .pair-field-head{display:flex;align-items:center;justify-content:space-between;margin:0 0 7px}
#modal-createItem .form-label{font-size:13px;font-weight:600;color:#1e293b;margin:0}
#modal-createItem .input-group,#modal-createItem .pair-otp-row{display:flex;flex-wrap:nowrap;align-items:center;gap:8px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;padding:6px 6px 6px 12px;transition:border-color .15s,box-shadow .15s}
#modal-createItem .input-group:focus-within,#modal-createItem .pair-otp-row:focus-within{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
#modal-createItem .pair-field-icon{width:16px;height:16px;flex:none;fill:none;stroke:#64748b;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#modal-createItem .input-group input,#modal-createItem #one-time-password{height:32px;min-width:0;width:100%;border:0!important;box-shadow:none!important;background:transparent!important;padding:0!important;font-size:13.5px;font-weight:500;color:#0f172a}
#modal-createItem #one-time-password{font-size:20px;font-weight:700;letter-spacing:2px;font-variant-numeric:tabular-nums}
#modal-createItem #one-time-password::placeholder{font-size:13px;font-weight:400;letter-spacing:0}
#modal-createItem .pair-copy-pill{display:inline-flex;align-items:center;gap:5px;flex:none;border:1px solid #cbd5e1;background:#ffffff;border-radius:8px;padding:6px 12px;color:#334155;font-size:12.5px;font-weight:600;transition:background .15s,border-color .15s,color .15s}
#modal-createItem .pair-copy-pill svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#modal-createItem .pair-copy-pill:hover{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#modal-createItem .pair-copy-pill.is-copied{background:#16a34a;color:#ffffff;border-color:#16a34a}
#modal-createItem .pair-mini-refresh{display:inline-flex;align-items:center;gap:5px;border:0;background:none;color:#2563eb;font-size:12.5px;font-weight:600;cursor:pointer}
#modal-createItem .pair-mini-refresh:hover{text-decoration:underline}
#modal-createItem .pair-mini-refresh svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2}
#modal-createItem .pair-manual-hint{font-size:13px;line-height:1.6;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;color:#475569}
#modal-createItem .pair-manual-hint strong{font-weight:600;color:#0f172a}
#modal-createItem .pair-footer{padding:14px 26px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid #f1f5f9;background:#fafbfc}
#modal-createItem .pair-apk-link{display:inline-flex;align-items:center;gap:6px;color:#334155;font-size:13px;font-weight:600;text-decoration:none;transition:color .15s}
#modal-createItem .pair-apk-link:hover{color:#2563eb}
#modal-createItem .pair-apk-link svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#modal-createItem .pair-done{border:1px solid #cbd5e1;border-radius:9px;padding:7px 16px;font-size:13px;font-weight:600;background:#ffffff;color:#0f172a;transition:background .15s}
#modal-createItem .pair-done:hover{background:#f1f5f9}
#modal-createItem .pair-error{font-size:13px;line-height:1.55;color:#dc2626;padding:10px}
#modal-createItem .pair-error button{display:block;margin:8px auto 0;background:#ffffff;border:1px solid #fecaca;color:#dc2626;border-radius:7px;padding:6px 14px;font-weight:600}
#modal-createItem button:focus-visible,#modal-createItem a:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
@keyframes pair-enter{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
@keyframes pair-turn{to{transform:rotate(360deg)}}

#modal-createItem .pair-iphone-body{padding:4px 26px 24px;animation:pair-enter .2s ease-out}
#modal-createItem .ios-intro{font-size:13.5px;line-height:1.55;color:#475569;margin:0 0 14px}
#modal-createItem .ios-off-card{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;margin-bottom:18px}
#modal-createItem .ios-off-icon{width:40px;height:40px;border-radius:10px;background:#e2e8f0;color:#475569;display:grid;place-items:center;flex:none}
#modal-createItem .ios-off-card strong{display:block;font-size:15px;font-weight:700;color:#0f172a}
#modal-createItem .ios-off-card small{display:block;font-size:13px;color:#64748b;margin-top:2px}
#modal-createItem .ios-gen-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 22px;border:0;border-radius:10px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 3px 10px rgba(37,99,235,.26);transition:background .15s}
#modal-createItem .ios-gen-btn:hover{background:#1d4ed8}
#modal-createItem .ios-gen-btn:disabled{opacity:.65;cursor:wait}
#modal-createItem .ios-mini-steps{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-bottom:16px;font-size:13px;color:#334155;font-weight:600}
#modal-createItem .ios-mini-steps span{display:inline-flex;align-items:center;gap:6px}
#modal-createItem .ios-mini-steps b{width:22px;height:22px;border-radius:50%;background:#eff6ff;color:#2563eb;display:inline-grid;place-items:center;font-size:11.5px;font-weight:700}
#modal-createItem .ios-card{border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;margin-bottom:14px;background:#ffffff}
#modal-createItem .ios-card-head{display:flex;align-items:center;gap:10px;margin-bottom:10px}
#modal-createItem .ios-card-head svg{width:18px;height:18px;color:#2563eb;flex:none}
#modal-createItem .ios-card-head strong{font-size:15px;font-weight:700;letter-spacing:-.01em;color:#0f172a;display:block;line-height:1.25}
#modal-createItem .ios-card-head small{font-size:12.5px;color:#64748b;display:block;margin-top:2px}
#modal-createItem .ios-url-row{display:flex;align-items:center;gap:8px;border:1px solid #cbd5e1;border-radius:9px;background:#f8fafc;padding:5px 5px 5px 12px}
#modal-createItem .ios-url-row input{flex:1;min-width:0;border:0;background:transparent;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#0f172a;outline:none}
#modal-createItem .ios-url-copy{width:34px;height:34px;border:0;border-radius:7px;background:#2563eb;color:#ffffff;display:grid;place-items:center;cursor:pointer;flex:none;transition:background .15s}
#modal-createItem .ios-url-copy:hover{background:#1d4ed8}
#modal-createItem .ios-url-copy.is-copied{background:#16a34a}
#modal-createItem .ios-url-copy svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#modal-createItem .ios-ol{margin:0;padding-left:18px;font-size:13.5px;line-height:1.65;color:#334155}
#modal-createItem .ios-ol li{margin-bottom:5px}
#modal-createItem .ios-ol strong{color:#0f172a;font-weight:600}
#modal-createItem .ios-code-pill{display:inline-block;padding:3px 10px;border-radius:6px;background:#eff6ff;color:#1d4ed8;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;font-weight:600;margin-bottom:6px}
#modal-createItem .ios-warn{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border:1px solid #fde68a;border-radius:10px;background:#fffbeb;margin-bottom:16px;font-size:13px;line-height:1.55;color:#92400e}
#modal-createItem .ios-warn strong{display:block;color:#78350f;font-size:13.5px;font-weight:700;margin-bottom:2px}
#modal-createItem .ios-actions{display:flex;align-items:center;justify-content:center;gap:12px}
#modal-createItem .ios-btn-sec{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 16px;border:1px solid #cbd5e1;border-radius:9px;background:#ffffff;color:#0f172a;font-size:13.5px;font-weight:600;cursor:pointer}
#modal-createItem .ios-btn-sec:hover{background:#f1f5f9}
#modal-createItem .ios-btn-danger{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 16px;border:1px solid #fecaca;border-radius:9px;background:#ffffff;color:#dc2626;font-size:13.5px;font-weight:600;cursor:pointer}
#modal-createItem .ios-btn-danger:hover{background:#fef2f2}

[data-bs-theme="dark"] #modal-createItem .modal-content,[data-bs-theme="dark"] #modal-createItem .pair-main{background:#18181b;color:#f4f4f5;border-color:#27272a}
[data-bs-theme="dark"] #modal-createItem .pair-header,[data-bs-theme="dark"] #modal-createItem .pair-footer{border-color:#27272a;background:#18181b}
[data-bs-theme="dark"] #modal-createItem .modal-title,[data-bs-theme="dark"] #modal-createItem .pair-caption strong,[data-bs-theme="dark"] #modal-createItem .pair-manual-hint strong,[data-bs-theme="dark"] #modal-createItem .ios-off-card strong,[data-bs-theme="dark"] #modal-createItem .ios-card-head strong,[data-bs-theme="dark"] #modal-createItem .ios-ol strong{color:#f4f4f5}
[data-bs-theme="dark"] #modal-createItem .btn-close{filter:invert(1);opacity:.65}
[data-bs-theme="dark"] #modal-createItem .pair-platforms,[data-bs-theme="dark"] #modal-createItem .pair-methods{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #modal-createItem .pair-platform-btn.is-active,[data-bs-theme="dark"] #modal-createItem .pair-methods:before{background:#27272a;color:#60a5fa;box-shadow:none}
[data-bs-theme="dark"] #modal-createItem .pair-methods button[aria-selected=true]{color:#f4f4f5}
[data-bs-theme="dark"] #modal-createItem .pair-refresh,[data-bs-theme="dark"] #modal-createItem .input-group,[data-bs-theme="dark"] #modal-createItem .pair-otp-row,[data-bs-theme="dark"] #modal-createItem .pair-manual-hint,[data-bs-theme="dark"] #modal-createItem .ios-off-card,[data-bs-theme="dark"] #modal-createItem .ios-card,[data-bs-theme="dark"] #modal-createItem .ios-url-row{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #modal-createItem .input-group input,[data-bs-theme="dark"] #modal-createItem #one-time-password,[data-bs-theme="dark"] #modal-createItem .ios-url-row input{color:#f4f4f5!important}
[data-bs-theme="dark"] #modal-createItem .pair-copy-pill,[data-bs-theme="dark"] #modal-createItem .pair-done,[data-bs-theme="dark"] #modal-createItem .ios-btn-sec{background:#27272a;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] #modal-createItem .ios-btn-danger{background:#27272a;border-color:#7f1d1d;color:#ef4444}
@media(max-width:540px){#modal-createItem .modal-dialog{margin:12px;max-width:none}}
@media(prefers-reduced-motion:reduce){#modal-createItem *,#modal-createItem *:before,#modal-createItem *:after{animation:none!important;transition:none!important}}
</style>
<?php
    $device_connect_url = $site_url;
    $pair_copy_svg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>';
?>
<div class="modal modal-blur fade" id="modal-createItem" data-pair-mode="qr" data-pair-platform="android" tabindex="-1" role="dialog" aria-labelledby="pair-device-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
      <div class="pair-layout">
        <div class="pair-main">
        <div class="pair-header">
            <div class="pair-brand">
                <span class="pair-symbol"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 18h4M10 5h4"/></svg></span>
                <div>
                    <h5 class="modal-title" id="pair-device-title">Connect App</h5>
                    <p class="pair-subtitle">Sync MFS &amp; Bank SMS from your Android phone or iPhone.</p>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="pair-platform-wrap">
            <div class="pair-platforms" role="tablist" aria-label="Device platform">
                <button type="button" class="pair-platform-btn is-active" id="pair-plat-android" onclick="setPairPlatform('android')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 18h.01"/></svg>
                    <span>Android App</span>
                </button>
                <button type="button" class="pair-platform-btn" id="pair-plat-iphone" onclick="setPairPlatform('iphone')">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/></svg>
                    <span>iPhone</span>
                    <span class="ios-on-pill d-none" id="ios-tab-on-badge">On</span>
                </button>
            </div>
        </div>
        <div class="pair-iphone-body" id="pair-iphone-panel">
            <p class="ios-intro">No app needed. An iPhone Shortcuts automation forwards each MFS or Bank SMS to SMS Data.</p>
            <div id="ios-state-off">
                <div class="ios-off-card">
                    <div class="ios-off-icon"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div>
                    <div>
                        <strong>iPhone sync is off</strong>
                        <small>Generate a secret to turn it on.</small>
                    </div>
                </div>
                <div class="text-center">
                    <button type="button" class="ios-gen-btn" id="btn-ios-generate" onclick="generateIphoneSecret()">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                        <span>Generate Secret</span>
                    </button>
                </div>
            </div>
            <div id="ios-state-on" class="d-none">
                <div class="ios-mini-steps">
                    <span><b>1</b> Copy the URL</span>
                    <span><b>2</b> Create the automation</span>
                    <span><b>3</b> SMS syncs in</span>
                </div>
                <div class="ios-card">
                    <div class="ios-card-head">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        <div><strong>Endpoint</strong><small>Send a POST request to this URL.</small></div>
                    </div>
                    <label class="form-label mb-1" style="font-size:12.5px;" for="ios-endpoint-url">Endpoint URL</label>
                    <div class="ios-url-row">
                        <input type="text" id="ios-endpoint-url" readonly>
                        <button type="button" class="ios-url-copy" onclick="copyIphoneEndpoint(this)" title="Copy Endpoint URL" aria-label="Copy Endpoint URL"><?= $pair_copy_svg ?></button>
                    </div>
                </div>
                <div class="ios-card">
                    <div class="ios-card-head">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/></svg>
                        <div><strong>Shortcuts automation</strong><small>Set up once on the iPhone with the SIM.</small></div>
                    </div>
                    <ol class="ios-ol">
                        <li>Open Apple <strong>Shortcuts</strong> &rarr; <strong>Automation</strong> &rarr; tap <strong>+</strong> &rarr; choose <strong>Message</strong>.</li>
                        <li>Tap <strong>Sender</strong> and change it to <strong>Message</strong>, then set <strong>contains</strong> to <strong>Tk</strong> (matches bKash, Nagad, Rocket, Upay &amp; Bank SMS in one automation).</li>
                        <li>Tap the small <strong>&rsaquo;</strong> arrow next to <em>where</em>: turn <strong>Automation ON</strong> and <strong>Confirm Before Run OFF</strong> (or choose <strong>Run Immediately</strong> on older iOS).</li>
                        <li>Add action <strong>Get Contents of URL</strong>, paste the Endpoint URL above, tap the small arrow, and change <strong>Method</strong> from GET to <strong>POST</strong>.</li>
                        <li>Keep <strong>Request Body</strong> as <strong>JSON</strong> &rarr; tap <strong>Add new field &rarr; Text</strong> &rarr; enter key <strong>message</strong> and choose <strong>Shortcut Input</strong> from the keyboard bar as the value.</li>
                        <li>Done! Leave the Shortcut saved &mdash; test by receiving a real payment SMS (don&rsquo;t tap manual Play &blacktriangleright; since it has no SMS input).</li>
                    </ol>
                </div>
                <div class="ios-card">
                    <div class="ios-card-head">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        <div><strong>JSON body</strong></div>
                    </div>
                    <span class="ios-code-pill">message</span>
                    <div style="font-size:13.5px;color:#475569;line-height:1.5;">Set to <strong>Shortcut Input</strong>. Provider (bKash, Nagad, Rocket, Banks), amount, and TrxID are auto-detected from the SMS text.</div>
                </div>
                <div class="ios-warn">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:2px;"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div><strong>Treat this URL like a password</strong>Anyone with this URL can add transactions. Regenerate it if it leaks.</div>
                </div>
                <div class="ios-actions">
                    <button type="button" class="ios-btn-sec" id="btn-ios-regen" onclick="generateIphoneSecret()">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>
                        <span>Regenerate</span>
                    </button>
                    <button type="button" class="ios-btn-danger" id="btn-ios-disable" onclick="disableIphoneSync()">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="5.6" y1="5.6" x2="18.4" y2="18.4"/></svg>
                        <span>Disable</span>
                    </button>
                </div>
            </div>
        </div>
        <div class="pair-nav">
            <div class="pair-methods" role="tablist" aria-label="Connection method">
                <button type="button" id="pair-qr-tab" role="tab" aria-selected="true" aria-controls="pair-qr-panel" data-pair-method="qr"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/><path d="M8 8h2v2H8zm6 0h2v2h-2zm-6 6h2v2H8zm6 0h2v2h-2z"/></svg>Scan QR</button>
                <button type="button" id="pair-manual-tab" role="tab" aria-selected="false" aria-controls="pair-manual-panel" tabindex="-1" data-pair-method="manual"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 10h10M7 14h2m3 0h5"/></svg>Login details</button>
            </div>
            <div class="pair-nav-meta">
                <button type="button" class="pair-refresh" onclick="iniConnectDeviceInfo()" title="Generate a fresh pairing code" aria-label="Generate a fresh pairing code"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>Refresh</button>
            </div>
        </div>
        <div class="pair-body">
            <section class="pair-scan" id="pair-qr-panel" role="tabpanel" aria-labelledby="pair-qr-tab">
                <div class="pair-qr-box">
                    <div class="pair-qr">
                        <div class="loading-process"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Preparing QR code…</span></div></div>
                    </div>
                    <p class="pair-caption">Open the Companion app on your phone and tap <strong>Scan QR Code</strong>.</p>
                    <div class="pair-status" role="status" aria-live="polite">Preparing pairing code…</div>
                    <div class="pair-inline-steps">
                        <span class="pair-inline-step"><b>1</b> Open app</span>
                        <span class="pair-inline-step"><b>2</b> Scan QR</span>
                        <span class="pair-inline-step"><b>3</b> Auto synced</span>
                    </div>
                </div>
            </section>
            <section class="pair-manual" id="pair-manual-panel" role="tabpanel" aria-labelledby="pair-manual-tab" hidden>
                <div class="pair-field">
                    <div class="pair-field-head">
                        <label class="form-label" for="base-url">Payment panel URL</label>
                    </div>
                    <div class="input-group">
                        <svg class="pair-field-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M11.5 3a17 17 0 0 0 0 18M12.5 3a17 17 0 0 1 0 18"/></svg>
                        <input class="form-control" type="text" id="base-url" name="base-url" value="<?= htmlspecialchars($device_connect_url, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        <button class="pair-copy-pill" type="button" onclick="copyBaseUrl(this)" aria-label="Copy payment panel URL" title="Copy URL"><?= $pair_copy_svg ?>Copy</button>
                    </div>
                </div>
                <?php if ($path_admin !== 'admin'): ?>
                <div class="pair-field">
                    <div class="pair-field-head">
                        <label class="form-label" for="pair-admin-path">Admin path</label>
                    </div>
                    <div class="input-group">
                        <svg class="pair-field-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        <input class="form-control" type="text" id="pair-admin-path" value="<?= htmlspecialchars($path_admin, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        <button class="pair-copy-pill" type="button" onclick="copyAdminPath(this)" aria-label="Copy admin path" title="Copy admin path"><?= $pair_copy_svg ?>Copy</button>
                    </div>
                </div>
                <?php endif; ?>
                <div class="pair-otp-card">
                    <div class="pair-field-head">
                        <label class="form-label" for="one-time-password">One-time password</label>
                        <button type="button" class="pair-mini-refresh" onclick="iniConnectDeviceInfo()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>New code</button>
                    </div>
                    <div class="pair-otp-row">
                        <svg class="pair-field-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16.555 3.843l3.602 3.602a2.877 2.877 0 0 1 0 4.069l-2.643 2.643a2.877 2.877 0 0 1-4.069 0l-.301-.301l-6.558 6.558a2 2 0 0 1 -1.239 .578l-.175 .008h-1.172a1 1 0 0 1 -.993 -.883l-.007 -.117v-1.172a2 2 0 0 1 .467 -1.284l.119 -.13l.414 -.414h2v-2h2v-2l2.144 -2.144l-.301 -.301a2.877 2.877 0 0 1 0 -4.069l2.643 -2.643a2.877 2.877 0 0 1 4.069 0z"/><path d="M15 9h.01"/></svg>
                        <input class="form-control" type="text" id="one-time-password" name="one-time-password" placeholder="Preparing…" readonly>
                        <button class="pair-copy-pill" type="button" onclick="copyOnetimePass(this)" aria-label="Copy one-time password" title="Copy password"><?= $pair_copy_svg ?>Copy</button>
                    </div>
                </div>
                <div class="pair-manual-hint">Open the Companion app → tap <strong>Manual Login</strong> → paste the panel URL and one-time password above.</div>
            </section>
        </div>
        <div class="pair-footer">
            <a class="pair-apk-link" href="<?= htmlspecialchars($companion_app_url, ENT_QUOTES, 'UTF-8') ?>" <?= $companion_app_direct ? '' : 'target="_blank" rel="noopener"' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4-4m4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                Download Companion APK
            </a>
            <button type="button" class="pair-done" data-bs-dismiss="modal">Close</button>
        </div>
      </div></div>
    </div></div>
</div>

<div class="modal modal-blur fade" id="modal-downloadApp" tabindex="-1" role="dialog" aria-labelledby="dlm-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="dlm-head">
                <div class="dlm-brand">
                    <span class="dlm-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 18h4"/><path d="M9 7h6"/></svg>
                    </span>
                    <div>
                        <h5 class="dlm-title" id="dlm-modal-title">Profess0rPay Companion App</h5>
                        <p class="dlm-sub">Android 6.0+ · Signed Release APK<?= $companion_app_size !== '' ? ' · ' . htmlspecialchars($companion_app_size, ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="dlm-link-card">
                <div class="dlm-link-row">
                    <div class="dlm-url-box">
                        <input type="text" id="dlm-apk-url" value="<?= htmlspecialchars($companion_app_url, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <button type="button" class="dlm-copy-btn" onclick="copyDownloadApkUrl(this)">
                        <?= $pair_copy_svg ?>
                        <span>Copy Link</span>
                    </button>
                    <a href="<?= htmlspecialchars($companion_app_url, ENT_QUOTES, 'UTF-8') ?>"<?= $companion_app_direct ? '' : ' target="_blank" rel="noopener noreferrer"' ?> class="dlm-dl-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/></svg>
                        <span>Download APK</span>
                    </a>
                </div>
            </div>

            <div class="dlm-tabs" role="tablist">
                <button type="button" class="dlm-tab is-active" data-dlm-tab="setup" role="tab" aria-selected="true">Setup Guide</button>
                <button type="button" class="dlm-tab" data-dlm-tab="permissions" role="tab" aria-selected="false">Permissions</button>
                <button type="button" class="dlm-tab" data-dlm-tab="policy" role="tab" aria-selected="false">App Policy</button>
            </div>

            <div class="dlm-body">
                <div class="dlm-panel" data-dlm-panel="setup">
                    <div class="dlm-list">
                        <div class="dlm-item is-warn">
                            <span class="dlm-badge-num">1</span>
                            <div>
                                <h6>Google Play Protect Warning <span class="dlm-tag">Global Phones</span></h6>
                                <p>Because <strong>Profess0rPay.apk</strong> is self-hosted (outside Google Play Store), Play Protect may block installation. Tap <strong>More details → Install anyway</strong>, or open <strong>Google Play Store → Profile → Play Protect → Settings (⚙) → Turn OFF "Scan apps with Play Protect"</strong> before installing.</p>
                            </div>
                        </div>
                        <div class="dlm-item is-warn">
                            <span class="dlm-badge-num">2</span>
                            <div>
                                <h6>Allow Restricted Settings <span class="dlm-tag">Android 13–16</span></h6>
                                <p>If <strong>SMS</strong> or <strong>Notification Access</strong> is greyed out on Android 13+, go to <strong>Phone Settings → Apps → Profess0rPay → tap <code>⋮</code> (top-right) → Allow restricted settings</strong>, verify with your PIN/fingerprint, then grant permissions inside the app.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-num">3</span>
                            <div>
                                <h6>Pair Your Device</h6>
                                <p>Open <strong>Profess0rPay</strong> on your phone and scan the pairing QR code from <strong>Connect Device</strong> (or enter the URL &amp; OTP manually).</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-num">4</span>
                            <div>
                                <h6>Disable Battery Optimization &amp; Enable Autostart <span class="dlm-tag blue">24/7 Sync</span></h6>
                                <p>Go to <strong>Settings → Apps → Profess0rPay → Battery</strong> and select <strong>Unrestricted / No restrictions</strong>. Also turn <strong>Autostart ON</strong> on Xiaomi, Vivo/iQOO, Oppo, Realme, and Infinix phones.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-num">5</span>
                            <div>
                                <h6>Service SMS (Chinese ROMs) &amp; Lock in Recents</h6>
                                <p>On Vivo OriginOS / Xiaomi HyperOS, allow <strong>Service / Notification SMS</strong>, enable <strong>Notification Access</strong> as backup, and lock Profess0rPay in Recent Apps so background sync never stops.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dlm-panel" data-dlm-panel="permissions" hidden>
                    <div class="dlm-list">
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                            <div>
                                <h6>Read &amp; Receive SMS</h6>
                                <p>Detects incoming MFS &amp; Bank payment SMS in real time and recovers any missed payment SMS from the last 7 days when reconnected.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></span>
                            <div>
                                <h6>Notification Access</h6>
                                <p>Acts as a reliable backup listener for MFS/Bank apps and SMS notifications if the system SMS inbox delays delivery.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg></span>
                            <div>
                                <h6>Camera Permission</h6>
                                <p>Used only to scan the device pairing QR code when connecting your phone to the Profess0rPay dashboard.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-ic warn" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span>
                            <div>
                                <h6>Foreground Service &amp; Battery Exemption</h6>
                                <p>Prevents Android from killing the background sync worker while the phone screen is locked.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dlm-panel" data-dlm-panel="policy" hidden>
                    <div class="dlm-list">
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
                            <div>
                                <h6>Strict Payment-Only Filtering</h6>
                                <p>Only messages from enabled official MFS &amp; Bank senders containing valid payment receipts are synced. Personal chats are never read or uploaded.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                            <div>
                                <h6>OTP, PIN &amp; Outgoing Messages Blocked</h6>
                                <p>OTPs, verification codes, PIN/password alerts, Cash Out, Send Money, and Mobile Recharge SMS are automatically ignored locally on your phone.</p>
                            </div>
                        </div>
                        <div class="dlm-item">
                            <span class="dlm-badge-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg></span>
                            <div>
                                <h6>Encrypted Storage &amp; HTTPS Sync</h6>
                                <p>Your device pairing token is stored in Android Keystore encryption and synced exclusively to your own Profess0rPay portal over HTTPS.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dlm-foot">
                <span class="dlm-foot-note">Supports 21 official MFS &amp; Bank SMS senders</span>
                <button type="button" class="dlm-close-btn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
    function copyDownloadApkUrl(btn) {
        var inp = document.getElementById('dlm-apk-url');
        if (!inp) return;
        navigator.clipboard?.writeText(inp.value).then(function() {
            var span = btn.querySelector('span');
            if (span) {
                var orig = span.textContent;
                span.textContent = 'Copied!';
                setTimeout(function() { span.textContent = orig; }, 1500);
            }
        }).catch(function() {
            inp.select();
            try { document.execCommand('copy'); } catch (e) {}
        });
    }
    document.querySelectorAll('#modal-downloadApp .dlm-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            var target = tab.getAttribute('data-dlm-tab');
            document.querySelectorAll('#modal-downloadApp .dlm-tab').forEach(function(t) {
                var active = t === tab;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('#modal-downloadApp .dlm-panel').forEach(function(p) {
                p.hidden = p.getAttribute('data-dlm-panel') !== target;
            });
        });
    });
</script>

<script data-cfasync="false">
    function flashPairCopyButton(btn){
        if (!btn) return;
        if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
        btn.classList.add('is-copied');
        btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5l10 -10"/></svg>Copied';
        clearTimeout(btn._copyTimer);
        btn._copyTimer = setTimeout(function(){
            btn.classList.remove('is-copied');
            btn.innerHTML = btn.dataset.origHtml;
        }, 1500);
    }

    function iniModelConnectDevice(){
        var model = document.querySelector("#modal-createItem");
        var baseUrl = model.querySelector("#base-url").value;
        var pass = model.querySelector("#one-time-password").value;
        var adminPath = "<?php echo $path_admin; ?>";

        // Format: baseUrl----adminPath----otp
        var text = baseUrl+'----'+adminPath+'----'+pass;

        var qrBox = model.querySelector('#qrcode');
        if (!qrBox) return;
        qrBox.innerHTML = "";
        if (typeof QRCode === 'function') {
            var qrOpts = {
                text: text,
                width: 236,
                height: 236
            };
            if (QRCode.CorrectLevel && QRCode.CorrectLevel.H) {
                qrOpts.correctLevel = QRCode.CorrectLevel.H;
            }
            qr = new QRCode(qrBox, qrOpts);
            var qrLogoWrap = document.createElement('span');
            qrLogoWrap.className = 'pair-qr-logo';
            qrLogoWrap.setAttribute('aria-hidden', 'true');
            var qrLogoImg = document.createElement('img');
            qrLogoImg.className = 'pair-qr-logo-img';
            qrLogoImg.src = <?php echo json_encode(rtrim($site_url, '/') . '/assets/images/pwa-icon-192.png', JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            qrLogoImg.alt = 'Profess0rPay';
            qrLogoWrap.appendChild(qrLogoImg);
            qrBox.appendChild(qrLogoWrap);
        }
    }

    function setPairingState(model,state){
        model.dataset.pairState=state;
        model.querySelector('.pair-body').setAttribute('aria-busy',String(state==='loading'));
        model.querySelectorAll('.pair-refresh,.pair-mini-refresh').forEach(button=>button.disabled=state==='loading');
        const status=model.querySelector('.pair-status');
        if(status)status.textContent=state==='ready'?'Pairing code ready to scan':state==='loading'?'Preparing pairing code…':'Could not prepare the code';
    }

    function iniConnectDeviceInfo(){
        var csrf_token_default = $('input[name="csrf_token_default"]').val();

        // Get modal element
        var model = document.querySelector("#modal-createItem");

        if(model.dataset.pairState==='loading')return;
        setPairingState(model,'loading');
        model.querySelector("#one-time-password").value = '';

        model.querySelector('.loading-process').innerHTML = '<div class="spinner-border spinner-border-md text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "device-connect-info", csrf_token: csrf_token_default},
            dataType: 'json',
            success: function (response) {
                document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                    input.value = response.csrf_token;
                });
                document.querySelectorAll('input[name="csrf_token_default"]').forEach(input => {
                    input.value = response.csrf_token;
                });

                if (response.status === 'true') {
                    model.querySelector("#one-time-password").value = response.otp;

                    model.querySelector('.loading-process').innerHTML = '<div id="qrcode"></div>';

                    iniModelConnectDevice();
                    setPairingState(model,'ready');
                } else {
                    setPairingState(model,'error');
                    model.querySelector('.loading-process').innerHTML = '<div class="pair-error"><div>Could not generate pairing code.</div><button type="button" onclick="iniConnectDeviceInfo()">Retry</button></div>';
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                }
            },
            error: function (xhr, status, error) {
                setPairingState(model,'error');
                model.querySelector('.loading-process').innerHTML = '<div class="pair-error"><div>Connection error while loading QR.</div><button type="button" onclick="iniConnectDeviceInfo()">Retry</button></div>';
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    }

    function copyBaseUrl(btn){
        var model = document.querySelector("#modal-createItem");
        var baseUrl = model.querySelector("#base-url").value;

        copyContent(baseUrl, 'Copied!', 'Base url copied successfully.');
        flashPairCopyButton(btn);
    }

    function copyAdminPath(btn){
        var model = document.querySelector("#modal-createItem");
        var adminPathEl = model.querySelector("#pair-admin-path");
        if (!adminPathEl) return;

        copyContent(adminPathEl.value, 'Copied!', 'Admin path copied successfully.');
        flashPairCopyButton(btn);
    }

    function copyOnetimePass(btn){
        var model = document.querySelector("#modal-createItem");
        var pass = model.querySelector("#one-time-password").value;

        copyContent(pass, 'Copied!', 'One-Time Password copied successfully.');
        flashPairCopyButton(btn);
    }

    $('.model-bulkAction-btn').click(function () {
        var my_action_confirmation_btn = document.querySelector("#my-action-confirmation-btn").value;
        var actionID = document.querySelector("#model-bulkActionID").value;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();

        if(actionID == ""){
            createToast({
                title: 'Action Required',
                description: 'You haven’t selected any action. Please choose one to proceed.',
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                timeout: 6000,
                top: 70
            });
        }else{
            const selectedRows = Array.from(document.querySelectorAll('.rowCheckbox:checked')).map(cb => cb.closest('tr').dataset.id);

            var loaderSpinner = 'global-loaderSpinner';

            if(my_action_confirmation_btn !== ""){
                document.querySelector('.'+loaderSpinner).innerHTML = '<div class="spinner-border spinner-border-md text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';

                $.ajax({
                    type: 'POST',
                    url: '<?php echo $site_url.$path_admin ?>/dashboard',
                    data: {action: "device-bulk-action", csrf_token: csrf_token_default, actionID: actionID, selected_ids: JSON.stringify(selectedRows)},
                    dataType: 'json',
                    success: function (response) {
                        closeAllBootstrapModals();
                
                        document.querySelector("#my-action-confirmation-btn").value = '';

                        document.getElementById("model-bulkActionID").value = '';

                        document.querySelector('.'+loaderSpinner).innerHTML = '';

                        document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                            input.value = response.csrf_token;
                        });
                        document.querySelectorAll('input[name="csrf_token_default"]').forEach(input => {
                            input.value = response.csrf_token;
                        });

                        if (response.status === 'true') {
                            document.querySelectorAll('.select-all').forEach(cb => {
                                cb.checked = false;
                            });

                            document.querySelector('.bulk-action').classList.add('d-none');

                            createToast({
                                title: response.title,
                                description: response.message,
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                                timeout: 6000,
                                top: 70
                            });

                            load_data_list(1);
                        } else {
                            createToast({
                                title: response.title,
                                description: response.message,
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                timeout: 6000,
                                top: 70
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        createToast({
                            title: 'Something Wrong!',
                            description: 'For further assistance, please contact our support team.',
                            svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                            timeout: 6000,
                            top: 70
                        });
                    }
                });
            }else{
                show_action_confirmation_tab('model-bulkAction-btn', 'Confirm Action', 'Confirm', 'btn-danger');
            }
        }
    });
    
    function initCheckboxTable() {
        const selectAll = document.querySelector('.select-all');
        const rowCheckboxes = document.querySelectorAll('.rowCheckbox');
        const bulkActionBTN = document.querySelector('.bulk-action');

        function updateSelection() {
            const selected = document.querySelectorAll('.rowCheckbox:checked');
            document.getElementById("bulkActionBTN-count").innerHTML = `(${selected.length})`;
            if (selected.length > 0) {
                bulkActionBTN.classList.remove('d-none');
            } else {
                bulkActionBTN.classList.add('d-none');
            }
        }

        selectAll.addEventListener('change', () => {
            rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
            updateSelection();
        });

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                selectAll.checked = rowCheckboxes.length === document.querySelectorAll('.rowCheckbox:checked').length;
                updateSelection();
            });
        });
    }

    var devPendingDeleteId = null;

    function openDevDeleteConfirm(ItemID) {
        const dialog = document.getElementById('dev-confirm');
        if (!dialog) return;
        devPendingDeleteId = ItemID;
        const errBox = document.getElementById('dev-confirm-error');
        if (errBox) { errBox.textContent = ''; errBox.hidden = true; }
        const btn = document.getElementById('dev-confirm-submit');
        if (btn) { btn.disabled = false; btn.textContent = 'Delete device'; }
        document.getElementById('dev-confirm-title').textContent = 'Delete device?';
        document.getElementById('dev-confirm-description').textContent = 'Permanently delete this device? This cannot be undone.';
        if (!dialog.open) dialog.showModal();
    }

    function deleteItem(ItemID){
        openDevDeleteConfirm(ItemID);
    }

    document.querySelector('#dev-confirm [data-action="close-dev-confirm"]')?.addEventListener('click', () => {
        const dialog = document.getElementById('dev-confirm');
        if (dialog && dialog.open && !document.getElementById('dev-confirm-submit')?.disabled) {
            devPendingDeleteId = null;
            dialog.close();
        }
    });

    document.getElementById('dev-confirm-form')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const dialog = document.getElementById('dev-confirm');
        const submitBtn = document.getElementById('dev-confirm-submit');
        const errBox = document.getElementById('dev-confirm-error');
        if (!devPendingDeleteId || !submitBtn || submitBtn.disabled) return;
        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        submitBtn.disabled = true;
        submitBtn.textContent = 'Deleting…';
        if (errBox) { errBox.textContent = ''; errBox.hidden = true; }

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "device-delete", csrf_token: csrf_token_default, ItemID: devPendingDeleteId},
            dataType: 'json',
            success: function (response) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Delete device';
                document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(input => {
                    input.value = response.csrf_token;
                });
                if (response.status === 'true') {
                    devPendingDeleteId = null;
                    if (dialog?.open) dialog.close();
                    createToast({
                        title: response.title,
                        description: response.message,
                        svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                        timeout: 6000,
                        top: 70
                    });
                    load_data_list(1);
                } else {
                    if (errBox) { errBox.textContent = response.message || 'Could not delete device.'; errBox.hidden = false; }
                }
            },
            error: function () {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Delete device';
                if (errBox) { errBox.textContent = 'Could not reach the server. Please try again.'; errBox.hidden = false; }
            }
        });
    });

    function load_data_list(page = 1){
        currentPage = page;

        var csrf_token_default = $('input[name="csrf_token_default"]').val();
        var search_input = $('.search_input').val();
        var show_limit = $('.show_limit').val();

        var filter_status = $('#filter-status').val();
        var filter_start = $('#filter-created-from').val();
        var filter_end = $('#filter-created-until').val();

        let html = '';

        $(".table-data-list").html('<tr><td colspan="12" class="text-center text-muted"><div class="spinner-border text-primary" style="margin: 50px;">  <span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST',
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            data: {action: "device-list", csrf_token: csrf_token_default, search_input: search_input, show_limit: show_limit, page: page, filter_status: filter_status, filter_start: filter_start, filter_end: filter_end},
            dataType: 'json',
            success: function (res) {
                let html = '';

                document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                    input.value = res.csrf_token;
                });
                document.querySelectorAll('input[name="csrf_token_default"]').forEach(input => {
                    input.value = res.csrf_token;
                });

                if (res.status === 'true') {
                    res.response.forEach(item => {
                        let allowBalanceVerification = <?= hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role']) ? 'true' : 'false' ?>;
                        let allowDelete = <?= hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'delete', $global_user_response['response'][0]['role']) ? 'true' : 'false' ?>;
                        let allowEdit = <?= (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'edit', $global_user_response['response'][0]['role']) || hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'delete', $global_user_response['response'][0]['role'])) ? 'true' : 'false' ?>;
                        let redirectEdit = '';
                        let redirectDelete = '';
                        let redirectBalanceVerification = '';

                        if (allowBalanceVerification) {
                            redirectBalanceVerification = `onclick="load_content('Balance Verification','<?php echo $site_url.$path_admin ?>/devices/balance-verification?d_id=${item.id}','nav-item-devices')"`;
                        }

                        if (allowDelete) {
                            redirectDelete = `onclick="deleteItem('${item.id}')"`;
                        }

                        let safeName = String(item.name).replace(/"/g, '&quot;').replace(/'/g, '\\\'').replace(/(\r\n|\n|\r)/gm, " ");

                        const escapeDevice = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                        const device = item.device_info || {};
                        const rawModel = String(device.model || item.model || '').trim();
                        const mfr = String(device.manufacturer || device.brand || '').trim();
                        let displayModel = rawModel;
                        if (mfr && rawModel && !rawModel.toLowerCase().startsWith(mfr.toLowerCase())) {
                            displayModel = mfr.charAt(0).toUpperCase() + mfr.slice(1) + ' ' + rawModel;
                        } else if (!mfr && rawModel) {
                            if (/^SM-/i.test(rawModel)) displayModel = 'Samsung ' + rawModel;
                            else if (/^RMX/i.test(rawModel)) displayModel = 'Realme ' + rawModel;
                            else if (/^CPH/i.test(rawModel)) displayModel = 'OPPO ' + rawModel;
                            else if (/^\d{6,}[A-Z0-9]{1,4}$/.test(rawModel)) displayModel = 'Xiaomi ' + rawModel;
                        }
                        const rawLevel = String(device.sdk_int || item.android_level || '').trim();
                        const sdkNum = Number(rawLevel || 0);
                        const relMap = {16:'4.1',17:'4.2',18:'4.3',19:'4.4',21:'5.0',22:'5.1',23:'6.0',24:'7.0',25:'7.1',26:'8.0',27:'8.1',28:'9',29:'10',30:'11',31:'12',32:'12L',33:'13',34:'14',35:'15',36:'16'};
                        const rel = device.android_release || relMap[sdkNum] || '';
                        const androidVersion = rawLevel.toLowerCase() === 'ios'
                            ? 'iOS (Shortcuts)'
                            : (rel
                                ? `Android ${escapeDevice(rel)}${sdkNum ? ' (API ' + escapeDevice(sdkNum) + ')' : ''}`
                                : (sdkNum ? `API ${escapeDevice(sdkNum)}` : '—'));
                        const appVersion = String(device.app_version || item.app_version || '').trim();
                        const connStatus = item.connection_status === 'connected' ? 'connected' : 'disconnected';
                        const connLabel = connStatus === 'connected' ? 'CONNECTED' : 'DISCONNECTED';
                        const canReview = item.can_review_payments !== false;
                        const nameVal = escapeDevice(item.name || '');

                        html += `
                            <tr data-id="${item.id}">
                                <td class="sms-check"><input class="form-check-input m-0 align-middle table-selectable-check rowCheckbox" type="checkbox" aria-label="Select device"></td>
                                <td data-column="db_id">${escapeDevice(item.db_id || '')}</td>
                                <td data-column="device_id">${escapeDevice(item.id)}</td>
                                <td data-column="name"><input type="text" class="dev-name-input" value="${nameVal}" data-device-id="${escapeDevice(item.id)}" data-orig="${nameVal}" aria-label="Device name" ${allowEdit ? '' : 'readonly'}></td>
                                <td data-column="model">${escapeDevice(displayModel || 'Unavailable')}</td>
                                <td data-column="android">${androidVersion}</td>
                                <td data-column="app_version">${escapeDevice(appVersion || '—')}</td>
                                <td data-column="status"><span class="dev-status-badge ${connStatus}">${connLabel}</span></td>
                                <td data-column="payment_review">
                                    <label class="dev-review-wrap form-check form-switch m-0 p-0 ${allowEdit ? '' : 'is-readonly'}" title="${canReview ? 'Can approve/reject pending payments' : 'Cannot approve/reject pending payments'}">
                                        <input type="checkbox" class="form-check-input dev-review-switch" data-device-id="${escapeDevice(item.id)}" ${canReview ? 'checked' : ''} ${allowEdit ? '' : 'disabled'} aria-label="Allow pending payment approval">
                                        <span class="dev-review-label ${canReview ? 'is-on' : 'is-off'}">${canReview ? 'Allowed' : 'Blocked'}</span>
                                    </label>
                                </td>
                                <td data-column="created">${escapeDevice(item.created_date || '—')}</td>
                                <td data-column="sync">${escapeDevice(item.last_sync || '—')}</td>
                                <td class="text-end sms-action-cell">
                                    <div class="dev-inline-actions">
                                        ${allowBalanceVerification ? `<a class="dev-action-link dev-verify-link" href="javascript:void(0)" ${redirectBalanceVerification} title="Balance Verification"><svg viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2l4-4m5.618-4.016A11.955 11.955 0 0 1 12 2.944a11.955 11.955 0 0 1-8.618 3.04A12.02 12.02 0 0 0 3 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016Z"/></svg>Balance Verification</a>` : ''}
                                        ${allowDelete ? `<a class="dev-action-link dev-delete-link btnDeleteItem-${item.id}" href="javascript:void(0)" ${redirectDelete}><svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>Delete</a>` : ''}
                                    </div>
                                </td>
                            </tr>
                        `;
                    });

                    $(".table-data-list").html(html);

                    initCheckboxTable();

                    document.querySelector(".table-data-list-entries").innerHTML = res.datatableInfo;

                    $(".table-data-list-pagination").html(res.pagination);

                    initToolTips();
                } else {
                    html = `<tr><td colspan="12" class="text-center text-muted"> <div style="margin: 50px;"> <center> <svg xmlns="http://www.w3.org/2000/svg" style=" width: 40px; height: 40px; " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-mood-cry"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 10l.01 0" /><path d="M15 10l.01 0" /><path d="M9.5 15.25a3.5 3.5 0 0 1 5 0" /><path d="M17.566 17.606a2 2 0 1 0 2.897 .03l-1.463 -1.636l-1.434 1.606z" /><path d="M20.865 13.517a8.937 8.937 0 0 0 .135 -1.517a9 9 0 1 0 -9 9c.69 0 1.36 -.076 2 -.222" /></svg> <p style=" font-weight: 600; font-size: 16px; margin-top: 7px; margin-bottom: 3px; ">`+res.title+`</p> <p style=" margin: 0; ">`+res.message+`</p> </center> </div> </td></tr>`;
                    $(".table-data-list").html(html);
                    document.querySelector(".table-data-list-entries").innerHTML = 'Showing <strong>0 to 0</strong> of <strong>0 entries</strong>';

                    $(".table-data-list-pagination").html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"> <button class="page-link"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"> <path d="M15 6l-6 6l6 6"></path> </svg> </button> </li><li class="page-item active"> <button class="page-link disabled" data-page="1">1</button> </li><li class="page-item disabled"> <button class="page-link" data-page="2"> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"> <path d="M9 6l6 6l-6 6"></path> </svg> </button> </li> </ul>');
                }
            },
            error: function (xhr, status, error) {
                createToast({
                    title: 'Something Wrong!',
                    description: 'For further assistance, please contact our support team.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
            }
        });
    }

    $(document).off('click.devPage').on('click.devPage', '#device-workspace .table-data-list-pagination button', function () {
        let page = $(this).data('page');
        load_data_list(page);
    });

    load_data_list(1);

    function updateDeviceFilterCount() {
        const badge = document.getElementById('device-filter-count');
        if (!badge) return;
        const activeCount = ['#filter-status', '#filter-created-from', '#filter-created-until']
            .reduce((n, sel) => n + (document.querySelector(sel)?.value ? 1 : 0), 0);
        badge.textContent = String(activeCount);
    }

    function filter_hide_show_reset(className) {
        const container = document.querySelector('.' + className);
        if (!container) return;

        // Reset inputs
        container.querySelectorAll('input').forEach(input => {
            input.value = '';
        });

        // Reset selects
        container.querySelectorAll('select').forEach(select => {
            select.selectedIndex = 0;
        });

        updateDeviceFilterCount();
        load_data_list(1);
    }

    var devSearchTimer;
    document.querySelector('#device-workspace .search_input')?.addEventListener('input', function () {
        clearTimeout(devSearchTimer);
        devSearchTimer = setTimeout(() => load_data_list(1), 350);
    });

    document.querySelectorAll('.filter-tab-data input, .filter-tab-data select, .search_input, .show_limit').forEach(el => {
        el.addEventListener('change', function () {
            updateDeviceFilterCount();
            load_data_list(1);
        });
    });

    (() => {
        const devRoot = document.getElementById('device-workspace');
        const colBtn = document.getElementById('device-columns-btn');
        if (!devRoot || !colBtn) return;
        const devColumns = [
            ['db_id', 'Id'],
            ['device_id', 'Device ID'],
            ['name', 'Device name'],
            ['model', 'Device model'],
            ['android', 'Android Version'],
            ['app_version', 'App Version'],
            ['status', 'Status'],
            ['payment_review', 'Payment Approval'],
            ['created', 'Created Date'],
            ['sync', 'Last Sync']
        ];
        const defaultHidden = ['db_id', 'created', 'sync'];
        const storageKey = 'pp_device_hidden_cols_v2';
        let hiddenCols = new Set(defaultHidden);
        try {
            const rawSaved = localStorage.getItem(storageKey);
            if (rawSaved !== null) {
                const saved = JSON.parse(rawSaved);
                if (Array.isArray(saved)) {
                    const allowed = new Set(devColumns.map(([k]) => k));
                    hiddenCols = new Set(saved.filter(k => allowed.has(k)));
                }
            }
        } catch (_) {}

        const menu = document.createElement('div');
        menu.id = 'device-columns-menu';
        menu.className = 'sms-columns-menu';
        menu.setAttribute('popover', 'auto');
        menu.setAttribute('aria-label', 'Toggle device columns');
        menu.innerHTML = `<div class="sms-columns-head"><span class="sms-columns-title">Columns</span><button type="button" class="sms-columns-reset">Reset</button></div>` +
            `<div class="sms-columns-list">${devColumns.map(([k, l]) => `<label class="sms-column-option"><input type="checkbox" data-dev-col-toggle="${k}" ${hiddenCols.has(k) ? '' : 'checked'}><span>${l}</span></label>`).join('')}</div>`;
        devRoot.append(menu);

        function sync() {
            devColumns.forEach(([k]) => {
                const hidden = hiddenCols.has(k);
                devRoot.classList.toggle(`dev-hide-${k}`, hidden);
                const cb = menu.querySelector(`[data-dev-col-toggle="${k}"]`);
                if (cb) cb.checked = !hidden;
            });
            try { localStorage.setItem(storageKey, JSON.stringify([...hiddenCols])); } catch (_) {}
        }
        sync();

        colBtn.addEventListener('click', () => {
            if (menu.matches(':popover-open')) { menu.hidePopover(); return; }
            if (performance.now() - (menu._closedAt || 0) < 150) return;
            menu.showPopover();
            const r = colBtn.getBoundingClientRect();
            menu.style.left = Math.max(8, Math.min(r.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = Math.max(8, r.bottom + 8) + 'px';
        });
        menu.addEventListener('toggle', e => {
            if (e.newState === 'closed') menu._closedAt = performance.now();
            colBtn.setAttribute('aria-expanded', String(e.newState === 'open'));
        });
        menu.addEventListener('change', e => {
            const key = e.target?.dataset?.devColToggle;
            if (!key) return;
            e.target.checked ? hiddenCols.delete(key) : hiddenCols.add(key);
            sync();
        });
        menu.querySelector('.sms-columns-reset')?.addEventListener('click', () => {
            hiddenCols = new Set(defaultHidden);
            sync();
        });
        devRoot.addEventListener('scroll', e => {
            if (!menu.contains(e.target) && menu.matches(':popover-open')) menu.hidePopover();
        }, true);

        devRoot.addEventListener('keydown', e => {
            if (e.key === 'Enter' && e.target.classList.contains('dev-name-input')) {
                e.preventDefault();
                e.target.blur();
            }
        });
        devRoot.addEventListener('change', e => {
            const input = e.target;
            if (input.classList && input.classList.contains('dev-review-switch')) {
                const deviceId = input.dataset.deviceId;
                const allowed = input.checked;
                const label = input.closest('.dev-review-wrap')?.querySelector('.dev-review-label');
                const csrfToken = $('input[name="csrf_token_default"]').val();
                input.disabled = true;
                $.ajax({
                    url: '<?php echo $site_url.$path_admin ?>/dashboard',
                    type: 'POST',
                    data: { action: 'toggle-device-payment-review', device_id: deviceId, allowed: allowed ? '1' : '0', csrf_token: csrfToken },
                    dataType: 'json',
                    success: function (res) {
                        input.disabled = false;
                        if (res.csrf_token) {
                            document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => {
                                el.value = res.csrf_token;
                            });
                        }
                        if (res.status === 'true') {
                            if (label) {
                                label.textContent = allowed ? 'Allowed' : 'Blocked';
                                label.classList.toggle('is-on', allowed);
                                label.classList.toggle('is-off', !allowed);
                            }
                            createToast({
                                title: res.title || 'Updated',
                                description: res.message || 'Device permission updated.',
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                                timeout: 4000,
                                top: 70
                            });
                        } else {
                            input.checked = !allowed;
                            createToast({ title: res.title || 'Error', description: res.message || 'Could not update permission.', timeout: 4000, top: 70 });
                        }
                    },
                    error: function () {
                        input.disabled = false;
                        input.checked = !allowed;
                        createToast({ title: 'Error', description: 'Failed to update device permission.', timeout: 4000, top: 70 });
                    }
                });
                return;
            }
            if (!input.classList || !input.classList.contains('dev-name-input') || input.readOnly) return;
            const deviceId = input.dataset.deviceId;
            const origName = input.dataset.orig || '';
            const newName = input.value.trim();
            if (!newName) {
                input.value = origName;
                createToast({ title: 'Error', description: 'Device name cannot be empty.', timeout: 3000, top: 70 });
                return;
            }
            if (newName === origName) return;
            const csrfToken = $('input[name="csrf_token_default"]').val();
            const formData = new FormData();
            formData.append('action', 'edit-device-name');
            formData.append('device_id', deviceId);
            formData.append('name', newName);
            formData.append('csrf_token', csrfToken);
            input.disabled = true;
            $.ajax({
                url: '<?php echo $site_url.$path_admin ?>/dashboard',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function (res) {
                    input.disabled = false;
                    if (res.csrf_token) {
                        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => {
                            el.value = res.csrf_token;
                        });
                    }
                    if (res.status === 'true') {
                        input.dataset.orig = newName;
                        input.value = newName;
                        input.classList.add('is-saved');
                        setTimeout(() => input.classList.remove('is-saved'), 1200);
                        createToast({ title: 'Success', description: res.message || 'Device name updated successfully!', timeout: 3000, top: 70 });
                    } else {
                        input.value = origName;
                        createToast({ title: 'Error', description: res.message || 'Could not update device name.', timeout: 3000, top: 70 });
                    }
                },
                error: function () {
                    input.disabled = false;
                    input.value = origName;
                    createToast({ title: 'Error', description: 'Failed to update device name.', timeout: 3000, top: 70 });
                }
            });
        });
    })();

    window.setPairPlatform = function(platform) {
        const modal = document.getElementById('modal-createItem');
        if (!modal) return;
        const isIphone = platform === 'iphone';
        modal.dataset.pairPlatform = isIphone ? 'iphone' : 'android';
        document.getElementById('pair-plat-android')?.classList.toggle('is-active', !isIphone);
        document.getElementById('pair-plat-iphone')?.classList.toggle('is-active', isIphone);
        if (isIphone) loadIphoneSyncStatus();
    };

    window.applyIphoneSyncUi = function(enabled, endpointUrl) {
        const offBox = document.getElementById('ios-state-off');
        const onBox = document.getElementById('ios-state-on');
        const badge = document.getElementById('ios-tab-on-badge');
        const urlEl = document.getElementById('ios-endpoint-url');
        if (offBox) offBox.classList.toggle('d-none', !!enabled);
        if (onBox) onBox.classList.toggle('d-none', !enabled);
        if (badge) badge.classList.toggle('d-none', !enabled);
        if (urlEl) urlEl.value = enabled ? (endpointUrl || '') : '';
    };

    window.loadIphoneSyncStatus = function() {
        const csrfToken = $('input[name="csrf_token_default"]').val();
        $.ajax({
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            type: 'POST',
            data: { action: 'device-iphone-status', csrf_token: csrfToken },
            dataType: 'json',
            success: function(res) {
                if (res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => { el.value = res.csrf_token; });
                }
                if (res.status === 'true') applyIphoneSyncUi(!!res.enabled, res.endpoint_url || '');
            }
        });
    };

    window.generateIphoneSecret = function() {
        const btnGen = document.getElementById('btn-ios-generate');
        const btnRegen = document.getElementById('btn-ios-regen');
        const csrfToken = $('input[name="csrf_token_default"]').val();
        if (btnGen) btnGen.disabled = true;
        if (btnRegen) btnRegen.disabled = true;
        $.ajax({
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            type: 'POST',
            data: { action: 'device-iphone-generate', csrf_token: csrfToken },
            dataType: 'json',
            success: function(res) {
                if (btnGen) btnGen.disabled = false;
                if (btnRegen) btnRegen.disabled = false;
                if (res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => { el.value = res.csrf_token; });
                }
                if (res.status === 'true') {
                    applyIphoneSyncUi(true, res.endpoint_url || '');
                    load_data_list(1);
                    createToast({ title: res.title || 'iPhone Sync Enabled', description: res.message || 'Endpoint URL ready.', timeout: 4000, top: 70 });
                } else {
                    createToast({ title: res.title || 'Error', description: res.message || 'Could not generate secret.', timeout: 4000, top: 70 });
                }
            },
            error: function() {
                if (btnGen) btnGen.disabled = false;
                if (btnRegen) btnRegen.disabled = false;
                createToast({ title: 'Error', description: 'Connection error while generating secret.', timeout: 4000, top: 70 });
            }
        });
    };

    window.disableIphoneSync = function() {
        const btnDis = document.getElementById('btn-ios-disable');
        const csrfToken = $('input[name="csrf_token_default"]').val();
        if (btnDis) btnDis.disabled = true;
        $.ajax({
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            type: 'POST',
            data: { action: 'device-iphone-disable', csrf_token: csrfToken },
            dataType: 'json',
            success: function(res) {
                if (btnDis) btnDis.disabled = false;
                if (res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(el => { el.value = res.csrf_token; });
                }
                if (res.status === 'true') {
                    applyIphoneSyncUi(false, '');
                    load_data_list(1);
                    createToast({ title: res.title || 'iPhone Sync Disabled', description: res.message || 'iPhone sync turned off.', timeout: 4000, top: 70 });
                } else {
                    createToast({ title: res.title || 'Error', description: res.message || 'Could not disable iPhone sync.', timeout: 4000, top: 70 });
                }
            },
            error: function() {
                if (btnDis) btnDis.disabled = false;
                createToast({ title: 'Error', description: 'Connection error while disabling iPhone sync.', timeout: 4000, top: 70 });
            }
        });
    };

    window.copyIphoneEndpoint = function(btn) {
        const el = document.getElementById('ios-endpoint-url');
        if (!el || !el.value) return;
        copyContent(el.value, 'Copied!', 'Endpoint URL copied to clipboard.');
        if (btn) {
            btn.classList.add('is-copied');
            setTimeout(() => btn.classList.remove('is-copied'), 1200);
        }
    };

    document.getElementById('modal-createItem')?.addEventListener('show.bs.modal', () => {
        loadIphoneSyncStatus();
    });

    window.openEditDeviceNameModal = function(deviceId, currentName) {
        document.getElementById('edit-device-id-input').value = deviceId;
        document.getElementById('edit-device-name-input').value = currentName;
        $('#modal-editDeviceName').modal('show');
    };

    window.saveDeviceName = function() {
        let deviceId = document.getElementById('edit-device-id-input').value;
        let newName = document.getElementById('edit-device-name-input').value;
        let csrf_token_default = $('input[name="csrf_token_default"]').val();
        
        if (!newName.trim()) {
            createToast({ title: 'Error', description: 'Device name cannot be empty.', timeout: 3000, top: 70 });
            return;
        }

        let formData = new FormData();
        formData.append('action', 'edit-device-name');
        formData.append('device_id', deviceId);
        formData.append('name', newName);
        formData.append('csrf_token', csrf_token_default);

        $.ajax({
            url: '<?php echo $site_url.$path_admin ?>/dashboard',
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (res) {
                if (res.status === 'true') {
                    document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                        input.value = res.csrf_token;
                    });
                    document.querySelectorAll('input[name="csrf_token_default"]').forEach(input => {
                        input.value = res.csrf_token;
                    });

                    $('#modal-editDeviceName').modal('hide');
                    load_data_list(1);
                    createToast({ title: 'Success', description: res.message, timeout: 3000, top: 70 });
                } else {
                    createToast({ title: 'Error', description: res.message, timeout: 3000, top: 70 });
                }
            },
            error: function () {
                createToast({ title: 'Error', description: 'Failed to update device name.', timeout: 3000, top: 70 });
            }
        });
    };
</script>
<script data-cfasync="false">
(() => {
 const modal = document.getElementById('modal-createItem');
 const tabs = [...modal.querySelectorAll('[data-pair-method]')];
 function choose(button) {
  modal.dataset.pairMode = button.dataset.pairMethod;
  tabs.forEach(tab => {
   const active = tab === button;
   tab.setAttribute('aria-selected', String(active));
   tab.tabIndex = active ? 0 : -1;
   document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
  });
 }
 tabs.forEach((button,index) => {
  button.addEventListener('click', () => choose(button));
  button.addEventListener('keydown', event => {
   if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
   event.preventDefault();
   const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
   choose(tabs[next]); tabs[next].focus();
  });
 });
})();
</script>
<style>
#device-workspace .device-caption{font-size:12px;line-height:1.6;color:#7a8498;margin-top:3px}
#device-workspace .device-information{margin-top:6px;font-size:12px;white-space:normal}
#device-workspace .device-information summary{color:#7450dc;cursor:pointer;font-size:12px}
#device-workspace .device-information dl{display:grid;grid-template-columns:max-content minmax(80px,1fr);gap:5px 14px;margin:10px 0 0;padding:10px 12px;border:1px solid var(--sms-line,#e4e4e7);border-radius:10px;min-width:230px}
#device-workspace .device-information dt{font-weight:500;color:#7a8498}
#device-workspace .device-information dd{margin:0;overflow-wrap:anywhere}
</style>
