<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

$thPerm = json_decode($global_response_permission['response'][0]['permission'], true);
$thRole = $global_user_response['response'][0]['role'];

if (!canAccessPage($thPerm, 'brand_settings', $thRole) || !hasPermission($thPerm, 'theme_settings', 'view', $thRole)) {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$allowEdit   = hasPermission($thPerm, 'theme_settings', 'edit', $thRole);
$activeTheme = $global_response_brand['response'][0]['theme'] ?? '';

$themes = [];
$themeDirs = glob(__DIR__ . '/../../../pp-modules/pp-themes/*', GLOB_ONLYDIR) ?: [];
foreach ($themeDirs as $dir) {
    if (!file_exists($dir . '/class.php')) continue;
    require_once $dir . '/class.php';
    $slug = basename($dir);
    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Theme';
    if (!class_exists($class)) continue;
    $themeObj = new $class();
    $themes[$slug] = $themeObj->info();
}
?>
<style>
.th-head{padding:0 12px}
.th-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted,#71717a);margin-bottom:6px}
.th-crumb a{color:var(--pp-dark-muted,#71717a);text-decoration:none;cursor:pointer}
.th-crumb a:hover{color:var(--pp-dark-blue,#2563eb)}
.th-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.th-title{font-size:26px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink,#09090b);margin:0}

#th-workspace{width:100%;max-width:none;padding:0 12px 36px;font-family:inherit}
#th-workspace>.container-xl{max-width:none;padding-inline:0}
#th-workspace .th-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px}
#th-workspace .th-card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.04);display:flex;flex-direction:column;transition:border-color .18s,box-shadow .18s,transform .18s}
#th-workspace .th-card:hover{border-color:#cbd5e1;box-shadow:0 6px 20px rgba(0,0,0,.06);transform:translateY(-1px)}
#th-workspace .th-card.is-active{border-color:#2563eb;box-shadow:0 0 0 1px #2563eb,0 6px 20px rgba(37,99,235,.08)}
#th-workspace .th-preview{position:relative;aspect-ratio:16/10;background:#fafafa;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:center;padding:16px;overflow:hidden}
#th-workspace .th-preview img{max-width:100%;max-height:100%;object-fit:contain;border-radius:8px}
#th-workspace .th-active-badge{position:absolute;top:12px;right:12px;display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:9999px;background:#2563eb;color:#fff;font-size:12px;font-weight:600;box-shadow:0 2px 6px rgba(37,99,235,.3)}
#th-workspace .th-active-badge::before{content:"";width:6px;height:6px;border-radius:50%;background:#fff}
#th-workspace .th-body{padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:auto}
#th-workspace .th-name{font-size:15.5px;font-weight:600;color:#09090b;margin:0}
#th-workspace .th-slug{font-size:12.5px;color:#71717a;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;margin-top:2px}
#th-workspace .th-btn-activate,.th-dialog .th-btn-activate{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s}
#th-workspace .th-btn-activate:hover,.th-dialog .th-btn-activate:hover{background:#1d4ed8;border-color:#1d4ed8}
#th-workspace .th-btn-manage{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:8px;border:1px solid #bfdbfe;background:#eff6ff;color:#2563eb;font-size:13px;font-weight:600;cursor:pointer;transition:background .15s}
#th-workspace .th-btn-manage:hover{background:#dbeafe;border-color:#93c5fd;color:#1d4ed8}
#th-workspace .th-btn-activate svg,#th-workspace .th-btn-manage svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.th-dialog{border:1px solid #e4e4e7;border-radius:14px;padding:0;width:min(440px,calc(100vw - 28px));background:#fff;color:#09090b;box-shadow:0 20px 50px rgba(0,0,0,.18)}
.th-dialog::backdrop{background:rgba(9,9,11,.45);backdrop-filter:blur(2px)}
.th-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.th-dialog-title{font-size:16px;font-weight:700;margin:0}
.th-dialog-close{width:30px;height:30px;border-radius:8px;border:0;background:transparent;color:#71717a;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.th-dialog-close:hover{background:#f4f4f5;color:#09090b}
.th-dialog-body{padding:18px 20px;font-size:14px;color:#52525b;line-height:1.55}
.th-dialog-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid #f1f5f9;background:#fafafa;border-radius:0 0 14px 14px}
.th-btn-sec{display:inline-flex;align-items:center;height:36px;padding:0 14px;border-radius:8px;border:1px solid #e4e4e7;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer}
.th-btn-sec:hover{background:#f4f4f5}

[data-bs-theme="dark"] .th-title,[data-bs-theme="dark"] #th-workspace .th-name{color:#f4f4f5}
[data-bs-theme="dark"] #th-workspace .th-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #th-workspace .th-card.is-active{border-color:#3b82f6;box-shadow:0 0 0 1px #3b82f6}
[data-bs-theme="dark"] #th-workspace .th-preview{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #th-workspace .th-btn-manage{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] .th-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .th-dialog-head,[data-bs-theme="dark"] .th-dialog-foot{border-color:#27272a}
[data-bs-theme="dark"] .th-dialog-foot{background:#111114}
[data-bs-theme="dark"] .th-dialog-body{color:#a1a1aa}
[data-bs-theme="dark"] .th-btn-sec{background:#18181b;border-color:#27272a;color:#f4f4f5}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl th-head" style="max-width:none;">
        <div class="th-crumb">
            <a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>Themes</span>
        </div>
        <h2 class="th-title">Checkout Themes</h2>
    </div>
</div>

<div class="page-body" id="th-workspace">
    <div class="container-xl">
        <div class="th-grid">
            <?php foreach ($themes as $slug => $theme):
                $isActive = ($activeTheme === $slug);
                $safeSlug = htmlspecialchars($slug, ENT_QUOTES, 'UTF-8');
                $safeTitle = htmlspecialchars($theme['title'] ?? $slug, ENT_QUOTES, 'UTF-8');
                $logoSrc = $site_url . 'pp-content/pp-modules/pp-themes/' . $safeSlug . '/' . htmlspecialchars($theme['logo'] ?? '', ENT_QUOTES, 'UTF-8');
            ?>
            <div class="th-card theme-li <?= $isActive ? 'is-active' : '' ?>" data-slug="<?= $safeSlug ?>">
                <div class="th-preview">
                    <img src="<?= $logoSrc ?>" alt="<?= $safeTitle ?>">
                    <span class="th-active-badge <?= $isActive ? '' : 'd-none' ?>">Active</span>
                </div>
                <div class="th-body">
                    <div>
                        <h3 class="th-name"><?= $safeTitle ?></h3>
                        <div class="th-slug"><?= $safeSlug ?></div>
                    </div>
                    <?php if ($allowEdit): ?>
                    <div>
                        <button type="button" class="th-btn-activate activeBTN <?= $isActive ? 'd-none' : '' ?>" data-slug="<?= $safeSlug ?>" data-title="<?= $safeTitle ?>">
                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                            Activate
                        </button>
                        <button type="button" class="th-btn-manage manage-btn <?= $isActive ? '' : 'd-none' ?>" onclick="load_content('Manage Setting','<?= $site_url.$path_admin ?>/brand-setting/themes-setting?slug=<?= $safeSlug ?>','nav-item-brand-setting')">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                            Manage
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<dialog id="th-confirm-dialog" class="th-dialog" aria-labelledby="th-confirm-title">
    <div class="th-dialog-head">
        <h3 class="th-dialog-title" id="th-confirm-title">Activate Theme</h3>
        <button type="button" class="th-dialog-close" id="th-confirm-close" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="th-dialog-body" id="th-confirm-msg">Switch your checkout theme?</div>
    <div class="th-dialog-foot">
        <button type="button" class="th-btn-sec" id="th-confirm-cancel">Cancel</button>
        <button type="button" class="th-btn-activate" id="th-confirm-ok">Confirm</button>
    </div>
</dialog>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var pendingSlug = null;

    $(document).off('.thPage');

    function getCsrf() {
        var el = document.querySelector('input[name="csrf_token_default"]') || document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }
    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Theme Activated' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
        }
    }

    $(document).on('click.thPage', '#th-workspace .activeBTN', function () {
        pendingSlug = this.getAttribute('data-slug');
        var title = this.getAttribute('data-title') || pendingSlug;
        document.getElementById('th-confirm-msg').textContent = 'Activate "' + title + '" as the live checkout theme for this brand?';
        var dlg = document.getElementById('th-confirm-dialog');
        if (dlg && dlg.showModal) dlg.showModal();
    });

    $(document).on('click.thPage', '#th-confirm-close, #th-confirm-cancel', function () {
        var dlg = document.getElementById('th-confirm-dialog');
        if (dlg && dlg.open) dlg.close();
    });

    $(document).on('click.thPage', '#th-confirm-ok', function () {
        if (!pendingSlug) return;
        var btn = this, orig = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Activating...';

        $.ajax({
            type: 'POST',
            url: ENDPOINT,
            data: { action: 'themes-new-active', csrf_token: getCsrf(), slug: pendingSlug },
            dataType: 'json',
            success: function (res) {
                if (res && res.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                }
                var dlg = document.getElementById('th-confirm-dialog');
                if (dlg && dlg.open) dlg.close();

                if (res && res.status === 'true') {
                    toast('success', res.title, res.message);
                    document.querySelectorAll('#th-workspace .theme-li').forEach(function (card) {
                        var match = card.getAttribute('data-slug') === pendingSlug;
                        card.classList.toggle('is-active', match);
                        var actBtn = card.querySelector('.activeBTN');
                        var mngBtn = card.querySelector('.manage-btn');
                        var badge  = card.querySelector('.th-active-badge');
                        if (actBtn) actBtn.classList.toggle('d-none', match);
                        if (mngBtn) mngBtn.classList.toggle('d-none', !match);
                        if (badge)  badge.classList.toggle('d-none', !match);
                    });
                } else {
                    toast('error', res && res.title, res && res.message);
                }
            },
            error: function () { toast('error'); },
            complete: function () { btn.disabled = false; btn.innerHTML = orig; }
        });
    });
})(jQuery);
</script>
