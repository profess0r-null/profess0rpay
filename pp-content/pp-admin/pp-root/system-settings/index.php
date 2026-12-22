<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $ssPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $ssRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($ssPerm, 'system_settings', $ssRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    // Global settings cards: admin role only.
    $ssIsAdmin  = $ssRole === 'admin';
    $canGeneral = $ssIsAdmin && hasPermission($ssPerm, 'system_settings', 'manage_general', $ssRole);
    $canCron    = $ssIsAdmin && hasPermission($ssPerm, 'system_settings', 'manage_cron', $ssRole);
    $canUpdate  = $ssIsAdmin && hasPermission($ssPerm, 'system_settings', 'manage_update', $ssRole);
    $canImport  = $ssIsAdmin && hasPermission($ssPerm, 'system_settings', 'manage_import', $ssRole);
?>
<style>
#ss-hub-wrap{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#ss-hub-wrap>.container-xl{padding-inline:0;max-width:none;width:100%}
#ss-hub-wrap .ss-panel{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);overflow:hidden}
#ss-hub-wrap .ss-panel-head{padding:16px 22px;border-bottom:1px solid #f4f4f5;display:flex;align-items:center;justify-content:space-between;gap:12px}
#ss-hub-wrap .ss-panel-title{font-size:15.5px;font-weight:600;color:#09090b;margin:0}
#ss-hub-wrap .ss-panel-sub{font-size:13px;color:#71717a;margin:2px 0 0}
#ss-hub-wrap .ss-panel-body{padding:20px 22px 22px}
#ss-hub-wrap .ss-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}

#ss-hub-wrap .ss-tile{display:flex;align-items:center;gap:15px;padding:18px 20px;border:1px solid #e4e4e7;border-radius:11px;background:#fff;text-align:left;width:100%;cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s,transform .14s}
#ss-hub-wrap .ss-tile:hover{border-color:#93c5fd;background:#fafcff;box-shadow:0 6px 18px -10px rgba(37,99,235,.22);transform:translateY(-1px)}
#ss-hub-wrap .ss-icon{width:48px;height:48px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none;transition:background .15s,color .15s,border-color .15s}
#ss-hub-wrap .ss-tile:hover .ss-icon{background:#2563eb;border-color:#2563eb;color:#fff}
#ss-hub-wrap .ss-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#ss-hub-wrap .ss-tile-meta{flex:1;min-width:0}
#ss-hub-wrap .ss-tile-title{font-size:15px;font-weight:600;color:#09090b;margin:0 0 3px;line-height:1.35}
#ss-hub-wrap .ss-tile:hover .ss-tile-title{color:#1d4ed8}
#ss-hub-wrap .ss-tile-desc{font-size:13.5px;color:#71717a;margin:0;line-height:1.45}
#ss-hub-wrap .ss-tile-arrow{width:18px;height:18px;color:#a1a1aa;flex:none;transition:transform .15s,color .15s}
#ss-hub-wrap .ss-tile:hover .ss-tile-arrow{transform:translateX(3px);color:#2563eb}

@media (max-width: 767.98px){
    #ss-hub-wrap .ss-grid{grid-template-columns:1fr}
}

[data-bs-theme="dark"] #ss-hub-wrap .ss-panel{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #ss-hub-wrap .ss-panel-head{border-color:#27272a}
[data-bs-theme="dark"] #ss-hub-wrap .ss-panel-title,
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile-title{color:#f4f4f5}
[data-bs-theme="dark"] #ss-hub-wrap .ss-panel-sub,
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile-desc{color:#a1a1aa}
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile:hover{background:#18181b;border-color:#3b82f6}
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile:hover .ss-tile-title{color:#60a5fa}
[data-bs-theme="dark"] #ss-hub-wrap .ss-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #ss-hub-wrap .ss-tile:hover .ss-icon{background:#2563eb;border-color:#2563eb;color:#fff}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Administration<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">System Settings</span></div>
                <h2 class="page-title mb-0">System Settings</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="ss-hub-wrap">
    <div class="container-xl">
        <div class="ss-panel">
            <div class="ss-panel-head">
                <div>
                    <h3 class="ss-panel-title">All Settings</h3>
                    <p class="ss-panel-sub">Configure core preferences, scheduled tasks, updates, and module packages</p>
                </div>
            </div>
            <div class="ss-panel-body">
                <div class="ss-grid">
                    <?php if ($canGeneral): ?>
                    <button type="button" class="ss-tile" onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings/geneal','nav-item-system-settings')">
                        <span class="ss-icon">
                            <svg viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37 1 .608 2.296.07 2.572-1.065Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                        <span class="ss-tile-meta">
                            <span class="ss-tile-title d-block">General Settings</span>
                            <span class="ss-tile-desc d-block">Manage essential system preferences and core configurations.</span>
                        </span>
                        <svg class="ss-tile-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <?php endif; ?>

                    <?php if ($canCron): ?>
                    <button type="button" class="ss-tile" onclick="load_content('Cron Job','<?php echo $site_url.$path_admin ?>/system-settings/cron-job','nav-item-system-settings')">
                        <span class="ss-icon">
                            <svg viewBox="0 0 24 24"><path d="M10.5 21H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3"/><path d="M16 3v4M8 3v4M4 11h10"/><circle cx="18" cy="18" r="4"/><path d="M18 16.5V18l.8.8"/></svg>
                        </span>
                        <span class="ss-tile-meta">
                            <span class="ss-tile-title d-block">Cron Job</span>
                            <span class="ss-tile-desc d-block">Manage scheduled tasks and automated background processes.</span>
                        </span>
                        <svg class="ss-tile-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <?php endif; ?>

                    <?php if ($canUpdate): ?>
                    <button type="button" class="ss-tile" onclick="load_content('System Update','<?php echo $site_url.$path_admin ?>/system-settings/update','nav-item-system-settings')">
                        <span class="ss-icon">
                            <svg viewBox="0 0 24 24"><path d="M20 11a8.1 8.1 0 0 0-15.5-2m-.5-4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>
                        </span>
                        <span class="ss-tile-meta">
                            <span class="ss-tile-title d-block">Update</span>
                            <span class="ss-tile-desc d-block">Manage system updates, patches, and version upgrades.</span>
                        </span>
                        <svg class="ss-tile-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <?php endif; ?>

                    <?php if ($canImport): ?>
                    <button type="button" class="ss-tile" onclick="load_content('Import','<?php echo $site_url.$path_admin ?>/system-settings/import','nav-item-system-settings')">
                        <span class="ss-icon">
                            <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="m7 9 5-5 5 5"/><path d="M12 4v12"/></svg>
                        </span>
                        <span class="ss-tile-meta">
                            <span class="ss-tile-title d-block">Import</span>
                            <span class="ss-tile-desc d-block">Import themes, add-ons, payment gateways, or other modules.</span>
                        </span>
                        <svg class="ss-tile-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
