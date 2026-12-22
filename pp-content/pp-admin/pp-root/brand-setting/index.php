<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $bsPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $bsRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($bsPerm, 'brand_settings', $bsRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $bsItems = [
        [
            'perm'  => 'brand_settings',
            'label' => 'General Settings',
            'route' => 'general-setting',
            'title' => 'General Settings',
            'desc'  => 'Manage brand details, timezone, receipts, logos, and basic configuration.',
            'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>',
        ],
        [
            'perm'  => 'api_settings',
            'label' => 'Api Settings',
            'route' => 'api-setting',
            'title' => 'API Settings',
            'desc'  => 'Configure API keys, webhook secrets, and integration access permissions.',
            'icon'  => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        ],
        [
            'perm'  => 'brand_settings',
            'label' => 'SMTP Settings',
            'route' => 'smtp-setting',
            'title' => 'SMTP Settings',
            'desc'  => 'Configure outgoing mail servers, ports, and email delivery credentials.',
            'icon'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/>',
        ],
        [
            'perm'  => 'brand_settings',
            'label' => 'Telegram Alerts',
            'route' => 'telegram-setting',
            'title' => 'Telegram Alerts',
            'desc'  => 'Send instant Completed & Pending payment alerts directly to your Telegram bot or group.',
            'icon'  => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        ],
        [
            'perm'  => 'theme_settings',
            'label' => 'Themes',
            'route' => 'themes',
            'title' => 'Themes',
            'desc'  => 'Browse, activate, and customize your public checkout and invoice themes.',
            'icon'  => '<path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z"/><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>',
        ],
        [
            'perm'  => 'faq_settings',
            'label' => 'FAQ Settings',
            'route' => 'faq-setting',
            'title' => 'FAQ Settings',
            'desc'  => 'Manage frequently asked questions and customer help content.',
            'icon'  => '<circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        ],
        [
            'perm'  => 'currency_settings',
            'label' => 'Currency Settings',
            'route' => 'currency-setting',
            'title' => 'Currency Settings',
            'desc'  => 'Set supported currencies, symbols, exchange rates, and defaults.',
            'icon'  => '<path d="M16.7 8a3 3 0 0 0 -2.7 -2h-4a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6h-4a3 3 0 0 1 -2.7 -2"/><path d="M12 3v3m0 12v3"/>',
        ],
    ];
?>

<style>
#bs-workspace{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#bs-workspace>.container-xl{max-width:none;padding-inline:0;width:100%}
.bs-head{padding:0 12px}
#bs-workspace .bs-panel{background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);overflow:hidden}
#bs-workspace .bs-panel-head{padding:16px 22px;border-bottom:1px solid var(--pp-dark-line,#f4f4f5);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#bs-workspace .bs-panel-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0}
#bs-workspace .bs-panel-sub{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:2px 0 0}
#bs-workspace .bs-panel-body{padding:18px 22px 22px}
#bs-workspace .bs-search-wrap{margin-bottom:16px}
#bs-workspace .bs-search-input{width:100%;height:38px;padding:0 13px;border:1px solid var(--pp-dark-line-strong,#d4d4d8);border-radius:9px;background:var(--pp-dark-surface,#fff);color:var(--pp-dark-ink,#09090b);font-size:13.5px;transition:border-color .15s,box-shadow .15s}
#bs-workspace .bs-search-input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#bs-workspace .bs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
#bs-workspace .bs-tile{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:11px;background:var(--pp-dark-surface,#fff);text-align:left;width:100%;cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s,transform .14s}
#bs-workspace .bs-tile:hover{border-color:#93c5fd;background:#fafcff;box-shadow:0 6px 18px -10px rgba(37,99,235,.22);transform:translateY(-1px)}
#bs-workspace .bs-icon{width:44px;height:44px;border-radius:10px;background:var(--pp-dark-blue-bg,#eff6ff);border:1px solid var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none;transition:background .15s,border-color .15s,color .15s}
#bs-workspace .bs-tile:hover .bs-icon{background:#2563eb;border-color:#2563eb;color:#fff}
#bs-workspace .bs-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#bs-workspace .bs-tile-meta{flex:1;min-width:0}
#bs-workspace .bs-tile-title{font-size:14.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);margin:0 0 2px;line-height:1.3;display:block}
#bs-workspace .bs-tile:hover .bs-tile-title{color:#1d4ed8}
#bs-workspace .bs-tile-desc{font-size:13px;color:var(--pp-dark-muted,#71717a);margin:0;line-height:1.4;display:block}
#bs-workspace .bs-tile-arrow{width:17px;height:17px;color:#a1a1aa;flex:none;transition:transform .15s,color .15s}
#bs-workspace .bs-tile:hover .bs-tile-arrow{transform:translateX(3px);color:#2563eb}
#bs-workspace .bs-empty{display:none;text-align:center;padding:24px 12px;font-size:13.5px;color:var(--pp-dark-muted,#71717a)}

@media (max-width: 767.98px){
    .bs-head{padding:0 4px}
    #bs-workspace .bs-panel-head{padding:14px 14px}
    #bs-workspace .bs-panel-body{padding:12px 14px 14px}
    #bs-workspace .bs-search-wrap{margin-bottom:12px}
    #bs-workspace .bs-grid{grid-template-columns:1fr;gap:10px}
    #bs-workspace .bs-tile{padding:13px 14px;gap:12px}
    #bs-workspace .bs-icon{width:38px;height:38px;border-radius:9px}
    #bs-workspace .bs-icon svg{width:18px;height:18px}
    #bs-workspace .bs-tile-title{font-size:14px}
    #bs-workspace .bs-tile-desc{font-size:12.5px}
}

[data-bs-theme="dark"] #bs-workspace .bs-panel{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #bs-workspace .bs-panel-head{border-color:#27272a}
[data-bs-theme="dark"] #bs-workspace .bs-panel-title,
[data-bs-theme="dark"] #bs-workspace .bs-tile-title{color:#f4f4f5}
[data-bs-theme="dark"] #bs-workspace .bs-panel-sub,
[data-bs-theme="dark"] #bs-workspace .bs-tile-desc{color:#a1a1aa}
[data-bs-theme="dark"] #bs-workspace .bs-search-input{background:#111114;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] #bs-workspace .bs-tile{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #bs-workspace .bs-tile:hover{background:#18181b;border-color:#3b82f6}
[data-bs-theme="dark"] #bs-workspace .bs-tile:hover .bs-tile-title{color:#60a5fa}
[data-bs-theme="dark"] #bs-workspace .bs-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #bs-workspace .bs-tile:hover .bs-icon{background:#2563eb;border-color:#2563eb;color:#fff}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl bs-head" style="max-width:none;">
        <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Brand Settings</span></div>
        <h2 class="page-title mb-0">Brand Settings</h2>
    </div>
</div>

<div class="page-body" id="bs-workspace">
    <div class="container-xl">
        <div class="bs-panel">
            <div class="bs-panel-head">
                <div>
                    <h3 class="bs-panel-title">All Settings</h3>
                    <p class="bs-panel-sub">Manage configuration, integrations, themes, and currencies for your active brand.</p>
                </div>
            </div>
            <div class="bs-panel-body">
                <div class="bs-search-wrap">
                    <input type="search" id="bs-settings-search" class="bs-search-input" placeholder="Search settings..." autocomplete="off">
                </div>
                <div class="bs-grid" id="bs-settings-grid">
                    <?php foreach ($bsItems as $it):
                        $allowed = hasPermission($bsPerm, $it['perm'], 'view', $bsRole);
                        $searchBlob = strtolower($it['title'] . ' ' . $it['desc']);
                    ?>
                    <button type="button" class="bs-tile <?= $allowed ? '' : 'd-none' ?>" data-bs-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>" onclick="load_content('<?= htmlspecialchars($it['label'], ENT_QUOTES) ?>','<?php echo $site_url.$path_admin ?>/brand-setting/<?= htmlspecialchars($it['route'], ENT_QUOTES) ?>','nav-item-brand-setting')">
                        <span class="bs-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><?= $it['icon'] ?></svg>
                        </span>
                        <span class="bs-tile-meta">
                            <span class="bs-tile-title"><?= htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="bs-tile-desc"><?= htmlspecialchars($it['desc'], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                        <svg class="bs-tile-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <?php endforeach; ?>
                </div>
                <div class="bs-empty" id="bs-settings-empty">No matching settings found.</div>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function () {
    var inp = document.getElementById('bs-settings-search');
    var grid = document.getElementById('bs-settings-grid');
    var empty = document.getElementById('bs-settings-empty');
    if (!inp || !grid) return;
    inp.addEventListener('input', function () {
        var q = (inp.value || '').trim().toLowerCase();
        var visible = 0;
        grid.querySelectorAll('.bs-tile').forEach(function (tile) {
            if (tile.classList.contains('d-none')) return;
            var text = tile.getAttribute('data-bs-search') || '';
            var match = !q || text.indexOf(q) !== -1;
            tile.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
    });
})();
</script>
