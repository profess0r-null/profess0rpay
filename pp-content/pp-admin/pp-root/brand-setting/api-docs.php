<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $apiPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $apiUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($apiPermData, 'brand_settings', $apiUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $githubRawUrl  = 'https://raw.githubusercontent.com/profess0r-null/profess0rpay/main/docs/API_DOCUMENTATION.md';
    $githubBlobUrl = 'https://github.com/profess0r-null/profess0rpay/blob/main/docs/API_DOCUMENTATION.md';
    $localDocPath  = dirname(__DIR__, 4) . '/docs/API_DOCUMENTATION.md';

    $cacheFile  = sys_get_temp_dir() . '/profess0rpay_api_docs_cache.json';
    $cacheTtl   = 900; 
    $forceFresh = !empty($_GET['refresh']) && $_GET['refresh'] === '1';

    $markdown     = '';
    $docSource    = 'github';
    $docUpdatedAt = '';

    if (!$forceFresh && is_file($cacheFile)) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['content']) && (time() - (int) ($cached['ts'] ?? 0)) < $cacheTtl) {
            $markdown     = (string) $cached['content'];
            $docSource    = 'github-cache';
            $docUpdatedAt = date('M d, Y h:i A', (int) $cached['ts']);
        }
    }

    if ($markdown === '') {
        $ch = curl_init($githubRawUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Profess0rPay-Admin-Docs',
        ]);
        $fetched  = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($fetched) && trim($fetched) !== '') {
            $markdown     = $fetched;
            $docSource    = 'github';
            $docUpdatedAt = date('M d, Y h:i A');
            @file_put_contents($cacheFile, json_encode(['ts' => time(), 'content' => $markdown]));
        } elseif (is_file($localDocPath)) {
            $markdown     = (string) @file_get_contents($localDocPath);
            $docSource    = 'local';
            $docUpdatedAt = date('M d, Y h:i A', (int) @filemtime($localDocPath));
        }
    }

    $liveBase = rtrim((string) $site_url, '/');
    if ($markdown !== '') {
        $markdown = str_replace('https://yourdomain.com', $liveBase, $markdown);
    }

    $sourceLabel = match ($docSource) {
        'github'       => 'Live from GitHub',
        'github-cache' => 'Synced from GitHub',
        default        => 'Local Fallback',
    };
?>

<style>
#apidocs-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 44px;font-family:inherit}
#apidocs-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}

.ad-head-btns{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ad-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 14px;border-radius:9px;border:1px solid var(--pp-dark-line, #e2e8f0);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #1e293b);font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(15,23,42,.04);transition:all .15s ease}
.ad-btn:hover{background:var(--pp-dark-soft, #f8fafc);border-color:var(--pp-dark-line-strong, #cbd5e1);color:var(--pp-dark-ink, #0f172a);text-decoration:none}
.ad-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.ad-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 2px 8px rgba(37,99,235,.22)}
.ad-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}

.ad-source-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;background:var(--pp-dark-green-bg, #ecfdf5);color:var(--pp-dark-green, #059669);border:1px solid var(--pp-dark-green-line, #a7f3d0)}
.ad-source-pill.local{background:var(--pp-dark-amber-bg, #fffbeb);color:var(--pp-dark-amber, #d97706);border-color:var(--pp-dark-amber-line, #fde68a)}
.ad-source-dot{width:7px;height:7px;border-radius:50%;background:currentColor;box-shadow:0 0 0 3px rgba(16,185,129,.18)}

.ad-hero{position:relative;overflow:hidden;border-radius:14px;padding:20px 22px;margin-bottom:18px;background:var(--pp-dark-surface, #ffffff);color:var(--pp-dark-ink, #09090b);border:1px solid var(--pp-dark-line, #e4e4e7);box-shadow:0 1px 2px rgba(0,0,0,.04)}
.ad-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}
.ad-hero-eyebrow{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--pp-dark-blue, #2563eb);margin-bottom:5px}
.ad-hero-title{font-size:19px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink, #09090b);margin:0 0 5px}
.ad-hero-sub{font-size:13.5px;color:var(--pp-dark-muted, #64748b);margin:0;max-width:640px;line-height:1.55}
.ad-hero-meta{font-size:12px;color:var(--pp-dark-muted, #71717a);white-space:nowrap}

.ad-hero-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:15px;padding-top:14px;border-top:1px solid var(--pp-dark-line, #f1f5f9)}
.ad-endpoint-chip{display:inline-flex;align-items:center;gap:8px;padding:6px 11px;border-radius:8px;background:var(--pp-dark-soft, #f8fafc);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-ink, #18181b);font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;cursor:pointer;transition:border-color .15s,background .15s}
.ad-endpoint-chip:hover{border-color:#93c5fd;background:var(--pp-dark-blue-bg, #eff6ff)}
.ad-chip-method{font-size:10.5px;font-weight:700;padding:2px 6px;border-radius:5px;background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb);border:1px solid var(--pp-dark-blue-line, #bfdbfe);letter-spacing:.04em}
.ad-chip-method.base{background:var(--pp-dark-green-bg, #ecfdf5);color:var(--pp-dark-green, #059669);border-color:var(--pp-dark-green-line, #bbf7d0)}
.ad-chip-copy{font-family:inherit;font-size:11.5px;font-weight:600;color:var(--pp-dark-blue, #2563eb);margin-left:2px}
[data-bs-theme="dark"] .ad-hero{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .ad-hero-bar{border-top-color:#27272a}
[data-bs-theme="dark"] .ad-endpoint-chip{background:#111114;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .ad-endpoint-chip:hover{background:#202024;border-color:#3b82f6}

.ad-layout{display:grid;grid-template-columns:255px minmax(0,1fr);gap:22px;align-items:start}
@media (max-width: 991px){.ad-layout{grid-template-columns:1fr}}

.ad-toc-card{position:sticky;top:18px;background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e2e8f0);border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(15,23,42,.03)}
.ad-toc-head{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;border:0;background:transparent;padding:0 6px;margin:0 0 10px;text-align:left;cursor:default}
.ad-toc-title{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--pp-dark-muted, #64748b);margin:0;padding:0}
.ad-toc-chev{display:none;width:16px;height:16px;color:var(--pp-dark-muted, #64748b);transition:transform .18s ease}
.ad-toc-body{display:block}
@media (max-width: 991.98px){
    .ad-layout{gap:12px}
    .ad-toc-card{position:static;top:auto;padding:10px 12px;border-radius:12px}
    .ad-toc-head{cursor:pointer;margin:0;padding:2px 2px}
    .ad-toc-chev{display:inline-block}
    .ad-toc-card:not(.is-open) .ad-toc-body{display:none}
    .ad-toc-card.is-open .ad-toc-head{margin-bottom:10px}
    .ad-toc-card.is-open .ad-toc-chev{transform:rotate(180deg)}
    .ad-toc-list{max-height:50vh}
}
@media (max-width: 767.98px){
    .ad-head-btns{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;width:100%}
    .ad-head-btns .ad-btn{width:100%;padding:0 6px;height:34px;font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .ad-head-btns .ad-btn svg{width:13px;height:13px}
    .ad-hero{padding:16px 14px;border-radius:12px;margin-bottom:12px}
    .ad-hero-title{font-size:17.5px}
    .ad-hero-sub{font-size:12.5px}
    .ad-hero-bar{gap:6px;margin-top:12px;padding-top:12px}
    .ad-endpoint-chip{width:100%;justify-content:space-between;font-size:11.5px;padding:6px 10px;overflow-x:auto}
    .ad-content-card{padding:16px 14px;border-radius:12px}
    .ad-md h1{font-size:20px}
    .ad-md h2{font-size:16.5px;margin:22px 0 10px}
    .ad-md p,.ad-md ul,.ad-md ol{font-size:13.5px}
    .ad-md code:not(pre code){font-size:11.5px;word-break:break-word}
    .ad-md .ad-table-wrap{-webkit-overflow-scrolling:touch}
    .ad-md table{min-width:560px}
    .ad-md td code:not(pre code){white-space:nowrap;word-break:normal}
    .ad-md th,.ad-md td{padding:9px 10px;font-size:12.5px}
    .ad-code-head{flex-wrap:wrap;gap:6px;padding:8px 10px}
    .ad-code-wrap pre{padding:12px;font-size:12px}
}
.ad-toc-search-wrap{position:relative;margin-bottom:10px}
.ad-toc-search-wrap svg{position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:var(--pp-dark-muted, #94a3b8);pointer-events:none}
.ad-toc-search{width:100%;height:34px;padding:0 10px 0 30px;border-radius:9px;border:1px solid var(--pp-dark-line, #e2e8f0);background:var(--pp-dark-soft, #f8fafc);color:var(--pp-dark-ink, #0f172a);font-size:13px;outline:none;transition:border-color .15s,background .15s}
.ad-toc-search:focus{border-color:#2563eb;background:var(--pp-dark-surface, #fff)}
.ad-toc-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:2px;max-height:66vh;overflow-y:auto}
.ad-toc-link{display:block;padding:7px 10px;border-radius:8px;border-left:2.5px solid transparent;font-size:13px;font-weight:500;color:var(--pp-dark-muted, #475569);text-decoration:none;transition:all .14s ease;line-height:1.35}
.ad-toc-link:hover{background:var(--pp-dark-soft, #f8fafc);color:var(--pp-dark-ink, #0f172a);text-decoration:none}
.ad-toc-link.active{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb);border-left-color:#2563eb;font-weight:600;text-decoration:none}
.ad-toc-link.sub{padding-left:20px;font-size:12.5px}

.ad-content-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e2e8f0);border-radius:16px;padding:30px 36px;box-shadow:0 2px 10px rgba(15,23,42,.03);min-width:0}
@media (max-width: 640px){.ad-content-card{padding:20px 16px}.ad-hero{padding:18px 16px}}

.ad-md h1{font-size:24px;font-weight:800;color:var(--pp-dark-ink, #0f172a);margin:0 0 10px;letter-spacing:-.025em}
.ad-md h2{font-size:18.5px;font-weight:800;color:var(--pp-dark-ink, #0f172a);margin:32px 0 14px;padding-bottom:10px;border-bottom:1px solid var(--pp-dark-line, #e2e8f0);scroll-margin-top:20px;display:flex;align-items:center;gap:8px;letter-spacing:-.015em}
.ad-md h3{font-size:14.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--pp-dark-muted, #475569);margin:22px 0 10px;scroll-margin-top:20px}
.ad-md p{font-size:14.5px;line-height:1.7;color:var(--pp-dark-text, #334155);margin:0 0 12px}
.ad-md ul,.ad-md ol{margin:0 0 14px;padding-left:22px;color:var(--pp-dark-text, #334155);font-size:14.5px;line-height:1.7}
.ad-md li{margin-bottom:6px}
.ad-md hr{border:0;border-top:1px dashed var(--pp-dark-line, #e2e8f0);margin:26px 0}
.ad-md code:not(pre code){font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;padding:2px 7px;border-radius:6px;background:var(--pp-dark-soft, #f1f5f9);color:#be123c;border:1px solid var(--pp-dark-line, #e2e8f0)}
[data-bs-theme="dark"] .ad-md code:not(pre code){color:#ef4444}

.ad-md .ad-table-wrap{overflow-x:auto;margin:12px 0 20px;border:1px solid var(--pp-dark-line, #e2e8f0);border-radius:12px}
.ad-md table{width:100%;border-collapse:collapse;font-size:13.5px}
.ad-md th{text-align:left;padding:11px 14px;background:var(--pp-dark-soft, #f8fafc);color:var(--pp-dark-muted, #475569);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--pp-dark-line, #e2e8f0)}
.ad-md td{padding:11px 14px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9);color:var(--pp-dark-text, #334155);vertical-align:middle}
.ad-md tr:last-child td{border-bottom:none}
.ad-md tbody tr:hover td{background:var(--pp-dark-soft, rgba(248,250,252,.65))}

.ad-pill-req{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.ad-pill-opt{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:var(--pp-dark-soft, #f1f5f9);color:var(--pp-dark-muted, #64748b);border:1px solid var(--pp-dark-line, #e2e8f0)}
.ad-pill-type{display:inline-block;padding:2px 7px;border-radius:6px;font-size:11.5px;font-weight:600;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb)}
.ad-method-badge{display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:800;letter-spacing:.05em;background:#2563eb;color:#fff;margin-right:6px;vertical-align:middle}

.ad-code-wrap{position:relative;margin:14px 0 20px;border-radius:13px;overflow:hidden;background:#0b1120;border:1px solid #1e293b;box-shadow:0 8px 20px rgba(15,23,42,.12)}
.ad-code-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 14px;background:#111827;border-bottom:1px solid #1f2937}
.ad-code-head-left{display:flex;align-items:center;gap:10px}
.ad-code-dots{display:inline-flex;gap:5px}
.ad-code-dots i{width:9px;height:9px;border-radius:50%;display:block}
.ad-code-dots i:nth-child(1){background:#ef4444}
.ad-code-dots i:nth-child(2){background:#f59e0b}
.ad-code-dots i:nth-child(3){background:#22c55e}
.ad-code-lang{color:#94a3b8;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.ad-code-tabs{display:inline-flex;align-items:center;gap:4px;flex-wrap:wrap}
.ad-code-tab{border:0;background:transparent;color:#94a3b8;padding:4px 10px;border-radius:7px;font-size:12px;font-weight:600;cursor:pointer;transition:all .14s}
.ad-code-tab:hover{color:#f8fafc;background:rgba(255,255,255,.06)}
.ad-code-tab.active{background:#2563eb;color:#fff}
.ad-code-copy{border:1px solid #334155;background:#1e293b;color:#e2e8f0;border-radius:7px;padding:4px 11px;font-size:11.5px;font-weight:600;cursor:pointer;transition:all .15s}
.ad-code-copy:hover{background:#2563eb;border-color:#2563eb;color:#fff}
.ad-code-wrap pre{margin:0;padding:16px 18px;overflow-x:auto;background:transparent!important;color:#e2e8f0!important;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:13px;line-height:1.62}
.ad-code-pane{display:none}
.ad-code-pane.active{display:block}

.ad-tok-key{color:#7dd3fc}
.ad-tok-str{color:#86efac}
.ad-tok-num{color:#fcd34d}
.ad-tok-kw{color:#c084fc;font-weight:600}
.ad-tok-com{color:#64748b;font-style:italic}

.ad-callout{display:flex;gap:12px;padding:14px 16px;border-radius:12px;margin:14px 0 18px;font-size:13.5px;line-height:1.6;border:1px solid #bfdbfe;border-left:4px solid #2563eb;background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-ink, #1e3a8a)}
.ad-callout.tip{border-color:#bbf7d0;border-left-color:#16a34a;background:var(--pp-dark-green-bg, #f0fdf4);color:var(--pp-dark-ink, #14532d)}
.ad-callout.warning{border-color:#fde68a;border-left-color:#d97706;background:var(--pp-dark-amber-bg, #fffbeb);color:var(--pp-dark-ink, #78350f)}
.ad-callout-title{font-weight:800;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;margin-bottom:3px;display:block}
</style>

<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Developers<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">API Documentation</span></div>
                <h2 class="page-title d-flex align-items-center gap-2 flex-wrap">
                    API Documentation
                    <span class="ad-source-pill <?= $docSource === 'local' ? 'local' : '' ?>" id="ad-source-pill">
                        <span class="ad-source-dot"></span>
                        <span id="ad-source-text"><?= htmlspecialchars($sourceLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                </h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="ad-head-btns">
                    <button type="button" class="ad-btn" id="ad-copy-full-btn" onclick="adCopyFullDocs(this)">
                        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                        <span>Copy Full Docs</span>
                    </button>
                    <button type="button" class="ad-btn" onclick="load_content('API Settings','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/brand-setting/api-setting','nav-item-brand-setting')">
                        <svg viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2zm10-10V7a4 4 0 0 0-8 0v4h8z"/></svg>
                        Manage API Keys
                    </button>
                    <button type="button" class="ad-btn" id="ad-sync-btn" onclick="adSyncFromGithub(this)">
                        <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                        <span>Sync GitHub</span>
                    </button>
                    <a href="<?= htmlspecialchars($githubBlobUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="ad-btn primary">
                        <svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        GitHub
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="apidocs-workspace">
    <div class="container-xl">

        <div class="ad-hero">
            <div class="ad-hero-top">
                <div>
                    <div class="ad-hero-eyebrow">REST API v1 &bull; JSON &bull; HMAC-SHA256 Webhooks</div>
                    <h3 class="ad-hero-title">Profess0rPay Developer Reference</h3>
                    <p class="ad-hero-sub">Integrate hosted checkout, server-to-server payment verification, and signed webhooks into any website or app. All code examples below are pre-filled with your live domain.</p>
                </div>
                <?php if ($docUpdatedAt !== ''): ?>
                <div class="ad-hero-meta" id="ad-updated-at">Synced: <?= htmlspecialchars($docUpdatedAt, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>
            <div class="ad-hero-bar">
                <button type="button" class="ad-endpoint-chip" onclick="adCopyChip('<?= htmlspecialchars($liveBase . '/api', ENT_QUOTES, 'UTF-8') ?>', this)">
                    <span class="ad-chip-method base">BASE</span>
                    <span><?= htmlspecialchars($liveBase . '/api', ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="ad-chip-copy">Copy</span>
                </button>
                <button type="button" class="ad-endpoint-chip" onclick="adCopyChip('<?= htmlspecialchars($liveBase . '/api/create-payment', ENT_QUOTES, 'UTF-8') ?>', this)">
                    <span class="ad-chip-method">POST</span>
                    <span>/api/create-payment</span>
                    <span class="ad-chip-copy">Copy</span>
                </button>
                <button type="button" class="ad-endpoint-chip" onclick="adCopyChip('<?= htmlspecialchars($liveBase . '/api/verify-payment', ENT_QUOTES, 'UTF-8') ?>', this)">
                    <span class="ad-chip-method">POST</span>
                    <span>/api/verify-payment</span>
                    <span class="ad-chip-copy">Copy</span>
                </button>
            </div>
        </div>

        <div class="ad-layout">
            <aside class="ad-toc-card" id="ad-toc-card">
                <button type="button" class="ad-toc-head" id="ad-toc-toggle" aria-expanded="false">
                    <span class="ad-toc-title">On This Page</span>
                    <svg class="ad-toc-chev" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5"/></svg>
                </button>
                <div class="ad-toc-body">
                    <div class="ad-toc-search-wrap">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                        <input type="search" id="ad-toc-search" class="ad-toc-search" placeholder="Filter sections...">
                    </div>
                    <ul class="ad-toc-list" id="ad-toc-list"></ul>
                </div>
            </aside>

            <main class="ad-content-card">
                <div class="ad-md" id="ad-md-root"></div>
            </main>
        </div>
    </div>
</div>

<script id="ad-raw-markdown" type="application/json"><?= json_encode($markdown, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script>
(function(){
    var tocCard = document.getElementById('ad-toc-card');
    var tocToggle = document.getElementById('ad-toc-toggle');
    if (tocCard && tocToggle) {
        tocToggle.addEventListener('click', function () {
            if (window.innerWidth >= 992) return;
            var open = tocCard.classList.toggle('is-open');
            tocToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        tocCard.addEventListener('click', function (e) {
            if (window.innerWidth < 992 && e.target.closest('.ad-toc-link')) {
                tocCard.classList.remove('is-open');
                tocToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function esc(s){
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function highlightCode(raw, lang){
        var code = esc(raw);
        var l = (lang || '').toLowerCase();
        if (l === 'json') {
            return code
                .replace(/(&quot;[^&]*?&quot;)(\s*:)/g, '<span class="ad-tok-key">$1</span>$2')
                .replace(/(:\s*)(&quot;[^&]*?&quot;)/g, '$1<span class="ad-tok-str">$2</span>')
                .replace(/\b(true|false|null)\b/g, '<span class="ad-tok-kw">$1</span>')
                .replace(/(:\s*)(-?\d+(?:\.\d+)?)\b/g, '$1<span class="ad-tok-num">$2</span>');
        }
        return code
            .replace(/(\/\/[^\n]*|#[^\n]*)/g, '<span class="ad-tok-com">$1</span>')
            .replace(/(&quot;[^&]*?&quot;|'[^']*?')/g, '<span class="ad-tok-str">$1</span>')
            .replace(/\b(const|let|var|await|async|function|return|if|else|import|from|echo|exit|true|false|null)\b/g, '<span class="ad-tok-kw">$1</span>');
    }

    function inlineFmt(s){
        var out = esc(s);
        out = out.replace(/`([^`]+)`/g, function(_, code){
            if (/^POST\s+\/api\//.test(code)) {
                return '<span class="ad-method-badge">POST</span><code>' + code.replace(/^POST\s+/, '') + '</code>';
            }
            return '<code>' + code + '</code>';
        });
        out = out.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        out = out.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        out = out.replace(/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        return out;
    }

    function formatCell(cell, colHeader){
        var h = (colHeader || '').toLowerCase();
        var clean = cell.replace(/\*\*/g, '').trim();
        if (h === 'required') {
            if (/^yes$/i.test(clean)) return '<span class="ad-pill-req">Required</span>';
            if (/^no$/i.test(clean)) return '<span class="ad-pill-opt">Optional</span>';
        }
        if (h === 'type' && /^(string|number|object|boolean|array|integer)$/i.test(clean)) {
            return '<span class="ad-pill-type">' + esc(clean) + '</span>';
        }
        return inlineFmt(cell);
    }

    function slugify(txt){
        return txt.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'section';
    }

    window.adCopyText = function(text, btn){
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function(){
                var prev = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(function(){ btn.textContent = prev; }, 1400);
            });
        }
    };

    window.adCopyChip = function(text, chip){
        var tag = chip.querySelector('.ad-chip-copy');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function(){
                if (tag) {
                    tag.textContent = 'Copied!';
                    setTimeout(function(){ tag.textContent = 'Copy'; }, 1400);
                }
            });
        }
    };

    function renderMarkdown(md){
        var lines = md.replace(/\r\n/g, '\n').split('\n');
        var html = [];
        var toc = [];
        var i = 0;

        while (i < lines.length) {
            var line = lines[i];

            // Group consecutive <details> code examples into a sleek Tabbed Code Window!
            if (/^\s*<details>\s*$/i.test(line)) {
                var tabs = [];
                while (i < lines.length && (/^\s*<details>\s*$/i.test(lines[i]) || lines[i].trim() === '')) {
                    if (lines[i].trim() === '') { i++; continue; }
                    i++; // skip <details>
                    var tabLabel = 'Example';
                    var tabLang = 'code';
                    var tabCode = [];
                    while (i < lines.length && !/^\s*<\/details>\s*$/i.test(lines[i])) {
                        var sm = lines[i].match(/^\s*<summary>(.*)<\/summary>\s*$/i);
                        if (sm) {
                            tabLabel = sm[1].replace(/<\/?b>/gi, '').trim();
                            i++;
                            continue;
                        }
                        var fm = lines[i].match(/^```([a-zA-Z0-9_-]*)\s*$/);
                        if (fm) {
                            tabLang = fm[1] || 'code';
                            i++;
                            while (i < lines.length && !/^```\s*$/.test(lines[i])) {
                                tabCode.push(lines[i]);
                                i++;
                            }
                            if (i < lines.length) i++;
                            continue;
                        }
                        i++;
                    }
                    if (i < lines.length) i++; // skip </details>
                    tabs.push({ label: tabLabel, lang: tabLang, code: tabCode.join('\n') });
                }
                if (tabs.length > 0) {
                    var grpId = 'ad-tabgrp-' + Math.random().toString(36).slice(2, 9);
                    var tabBtns = tabs.map(function(t, idx){
                        return '<button type="button" class="ad-code-tab' + (idx === 0 ? ' active' : '') + '" data-group="' + grpId + '" data-idx="' + idx + '">' + esc(t.label) + '</button>';
                    }).join('');
                    var tabPanes = tabs.map(function(t, idx){
                        return '<pre class="ad-code-pane' + (idx === 0 ? ' active' : '') + '" data-group="' + grpId + '" data-idx="' + idx + '" data-raw="' + esc(t.code) + '"><code>' + highlightCode(t.code, t.lang) + '</code></pre>';
                    }).join('');
                    html.push(
                        '<div class="ad-code-wrap" id="' + grpId + '">' +
                            '<div class="ad-code-head">' +
                                '<div class="ad-code-head-left"><span class="ad-code-dots"><i></i><i></i><i></i></span><div class="ad-code-tabs">' + tabBtns + '</div></div>' +
                                '<button type="button" class="ad-code-copy" data-tabgroup="' + grpId + '">Copy</button>' +
                            '</div>' +
                            tabPanes +
                        '</div>'
                    );
                }
                continue;
            }

            // Fenced code blocks
            var fence = line.match(/^```([a-zA-Z0-9_-]*)\s*$/);
            if (fence) {
                var lang = fence[1] || 'code';
                var buf = [];
                i++;
                while (i < lines.length && !/^```\s*$/.test(lines[i])) {
                    buf.push(lines[i]);
                    i++;
                }
                i++;
                var rawCode = buf.join('\n');
                var codeId = 'ad-code-' + Math.random().toString(36).slice(2, 9);
                html.push(
                    '<div class="ad-code-wrap">' +
                        '<div class="ad-code-head">' +
                            '<div class="ad-code-head-left"><span class="ad-code-dots"><i></i><i></i><i></i></span><span class="ad-code-lang">' + esc(lang) + '</span></div>' +
                            '<button type="button" class="ad-code-copy" data-target="' + codeId + '">Copy</button>' +
                        '</div>' +
                        '<pre><code id="' + codeId + '">' + highlightCode(rawCode, lang) + '</code></pre>' +
                    '</div>'
                );
                continue;
            }

            if (/^---+\s*$/.test(line)) {
                html.push('<hr>');
                i++;
                continue;
            }

            var hMatch = line.match(/^(#{1,3})\s+(.+)$/);
            if (hMatch) {
                var level = hMatch[1].length;
                var title = hMatch[2].trim();
                var cleanTitle = title.replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{20E3}]/gu, '').trim() || title;
                var id = slugify(cleanTitle);
                html.push('<h' + level + ' id="' + id + '">' + inlineFmt(title) + '</h' + level + '>');
                if (level === 2 || level === 3) {
                    toc.push({ id: id, text: cleanTitle, level: level });
                }
                i++;
                continue;
            }

            if (/^>\s*/.test(line)) {
                var bq = [];
                while (i < lines.length && /^>\s*/.test(lines[i])) {
                    bq.push(lines[i].replace(/^>\s*/, ''));
                    i++;
                }
                var first = bq[0] || '';
                var alertMatch = first.match(/^\[!(IMPORTANT|TIP|WARNING|NOTE)\]\s*$/i);
                if (alertMatch) {
                    var kind = alertMatch[1].toLowerCase();
                    var body = bq.slice(1).map(inlineFmt).join('<br>');
                    html.push('<div class="ad-callout ' + kind + '"><div><span class="ad-callout-title">' + esc(alertMatch[1]) + '</span>' + body + '</div></div>');
                } else {
                    html.push('<div class="ad-callout"><div>' + bq.map(inlineFmt).join('<br>') + '</div></div>');
                }
                continue;
            }

            if (line.indexOf('|') !== -1 && i + 1 < lines.length && /^\s*\|?[\s:-]+\|/.test(lines[i + 1])) {
                var headerCells = line.trim().replace(/^\||\|$/g, '').split('|').map(function(c){ return c.trim(); });
                i += 2;
                var bodyRows = [];
                while (i < lines.length && lines[i].indexOf('|') !== -1 && lines[i].trim() !== '') {
                    bodyRows.push(lines[i].trim().replace(/^\||\|$/g, '').split('|').map(function(c){ return c.trim(); }));
                    i++;
                }
                var t = '<div class="ad-table-wrap"><table><thead><tr>' +
                    headerCells.map(function(c){ return '<th>' + inlineFmt(c) + '</th>'; }).join('') +
                    '</tr></thead><tbody>' +
                    bodyRows.map(function(r){
                        return '<tr>' + r.map(function(c, ci){ return '<td>' + formatCell(c, headerCells[ci] || '') + '</td>'; }).join('') + '</tr>';
                    }).join('') +
                    '</tbody></table></div>';
                html.push(t);
                continue;
            }

            if (/^\s*[-*]\s+/.test(line)) {
                var items = [];
                while (i < lines.length && /^\s*[-*]\s+/.test(lines[i])) {
                    items.push('<li>' + inlineFmt(lines[i].replace(/^\s*[-*]\s+/, '')) + '</li>');
                    i++;
                }
                html.push('<ul>' + items.join('') + '</ul>');
                continue;
            }

            if (/^\s*\d+\.\s+/.test(line)) {
                var oitems = [];
                while (i < lines.length && /^\s*\d+\.\s+/.test(lines[i])) {
                    oitems.push('<li>' + inlineFmt(lines[i].replace(/^\s*\d+\.\s+/, '')) + '</li>');
                    i++;
                }
                html.push('<ol>' + oitems.join('') + '</ol>');
                continue;
            }

            if (line.trim() === '') {
                i++;
                continue;
            }

            var para = [];
            while (i < lines.length && lines[i].trim() !== '' && !/^(#{1,3}\s|```|---|\s*[-*]\s|\s*\d+\.\s|>\s*|<\/?details>|<summary>)/i.test(lines[i])) {
                para.push(lines[i]);
                i++;
            }
            html.push('<p>' + inlineFmt(para.join(' ')) + '</p>');
        }

        return { html: html.join('\n'), toc: toc };
    }

    var rawEl = document.getElementById('ad-raw-markdown');
    var rootEl = document.getElementById('ad-md-root');
    var tocEl = document.getElementById('ad-toc-list');
    var searchEl = document.getElementById('ad-toc-search');
    if (!rawEl || !rootEl) return;

    var mdText = '';
    try { mdText = JSON.parse(rawEl.textContent || '""'); } catch (e) { mdText = ''; }

    function mountDocs(md){
        if (!md) {
            rootEl.innerHTML = '<div class="ad-callout warning"><div><span class="ad-callout-title">Unavailable</span>Could not load API documentation from GitHub or local fallback.</div></div>';
            return;
        }
        var rendered = renderMarkdown(md);
        rootEl.innerHTML = rendered.html;

        // Tab switcher clicks
        rootEl.querySelectorAll('.ad-code-tab').forEach(function(tabBtn){
            tabBtn.addEventListener('click', function(){
                var grp = tabBtn.getAttribute('data-group');
                var idx = tabBtn.getAttribute('data-idx');
                rootEl.querySelectorAll('.ad-code-tab[data-group="' + grp + '"]').forEach(function(b){ b.classList.remove('active'); });
                rootEl.querySelectorAll('.ad-code-pane[data-group="' + grp + '"]').forEach(function(p){ p.classList.remove('active'); });
                tabBtn.classList.add('active');
                var activePane = rootEl.querySelector('.ad-code-pane[data-group="' + grp + '"][data-idx="' + idx + '"]');
                if (activePane) activePane.classList.add('active');
            });
        });

        // Copy buttons (single & tabbed)
        rootEl.querySelectorAll('.ad-code-copy').forEach(function(btn){
            btn.addEventListener('click', function(){
                var grp = btn.getAttribute('data-tabgroup');
                if (grp) {
                    var pane = rootEl.querySelector('.ad-code-pane.active[data-group="' + grp + '"]');
                    if (pane) adCopyText(pane.textContent || '', btn);
                    return;
                }
                var target = document.getElementById(btn.getAttribute('data-target'));
                if (target) adCopyText(target.textContent || '', btn);
            });
        });

        // Build TOC + ScrollSpy
        if (tocEl) {
            tocEl.innerHTML = rendered.toc.map(function(item, idx){
                return '<li><a href="#' + item.id + '" class="ad-toc-link' + (item.level === 3 ? ' sub' : '') + (idx === 0 ? ' active' : '') + '" data-id="' + item.id + '">' + esc(item.text) + '</a></li>';
            }).join('');

            tocEl.querySelectorAll('.ad-toc-link').forEach(function(link){
                link.addEventListener('click', function(e){
                    e.preventDefault();
                    var target = document.getElementById(link.getAttribute('data-id'));
                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    tocEl.querySelectorAll('.ad-toc-link').forEach(function(a){ a.classList.remove('active'); });
                    link.classList.add('active');
                });
            });

            if (typeof IntersectionObserver !== 'undefined') {
                var observer = new IntersectionObserver(function(entries){
                    entries.forEach(function(entry){
                        if (entry.isIntersecting) {
                            var id = entry.target.getAttribute('id');
                            var match = tocEl.querySelector('.ad-toc-link[data-id="' + id + '"]');
                            if (match) {
                                tocEl.querySelectorAll('.ad-toc-link').forEach(function(a){ a.classList.remove('active'); });
                                match.classList.add('active');
                            }
                        }
                    });
                }, { rootMargin: '-15% 0px -70% 0px' });
                rendered.toc.forEach(function(item){
                    var el = document.getElementById(item.id);
                    if (el) observer.observe(el);
                });
            }
        }
    }

    var currentMd = mdText;

    window.adCopyFullDocs = function(btn){
        var label = btn ? btn.querySelector('span') : null;
        var text = currentMd || '';
        if (!text) return;
        function onCopied(){
            if (label) label.textContent = 'Copied!';
            setTimeout(function(){ if (label) label.textContent = 'Copy Full Docs'; }, 1800);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(onCopied).catch(function(){
                fallbackCopy(text); onCopied();
            });
        } else {
            fallbackCopy(text); onCopied();
        }
    };

    function fallbackCopy(text){
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }

    window.adSyncFromGithub = function(btn){
        var label = btn ? btn.querySelector('span') : null;
        if (btn) btn.disabled = true;
        if (label) label.textContent = 'Syncing...';
        var liveBase = <?= json_encode($liveBase) ?>;
        fetch('https://raw.githubusercontent.com/profess0r-null/profess0rpay/main/docs/API_DOCUMENTATION.md?t=' + Date.now())
            .then(function(r){ if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
            .then(function(txt){
                currentMd = txt.replace(/https:\/\/yourdomain\.com/g, liveBase);
                mountDocs(currentMd);
                var st = document.getElementById('ad-source-text');
                var sp = document.getElementById('ad-source-pill');
                if (st) st.textContent = 'Live from GitHub';
                if (sp) sp.classList.remove('local');
                if (label) label.textContent = 'Synced!';
                setTimeout(function(){ if (label) label.textContent = 'Sync GitHub'; if (btn) btn.disabled = false; }, 1400);
            })
            .catch(function(){
                if (label) label.textContent = 'Sync Failed';
                setTimeout(function(){ if (label) label.textContent = 'Sync GitHub'; if (btn) btn.disabled = false; }, 1800);
            });
    };

    mountDocs(mdText);

    if (searchEl && tocEl) {
        searchEl.addEventListener('input', function(){
            var q = searchEl.value.trim().toLowerCase();
            tocEl.querySelectorAll('li').forEach(function(li){
                var txt = (li.textContent || '').toLowerCase();
                li.style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
})();
</script>
