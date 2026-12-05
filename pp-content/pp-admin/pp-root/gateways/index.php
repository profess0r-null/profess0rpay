<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }
?>

<style>
<?php
$gwStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#gw-workspace', '#gw-summary', '#gw-pagination', '#gw-filter-count'],
    $gwStyles
);
?>
#gw-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 24px;font-family:inherit}
#gw-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#gw-workspace .sms-tabs{margin-inline:auto;margin-bottom:18px;width:fit-content;max-width:100%}
#gw-workspace .sms-panel{width:100%;flex:1 1 auto}
#gw-workspace .sms-toolbar{justify-content:space-between;gap:12px}
#gw-workspace .gw-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#gw-workspace .gw-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#gw-workspace .gw-sort-btn{width:34px;height:34px;border:0;border-radius:8px;background:transparent;color:var(--pp-dark-muted, #71717a);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s,color .15s}
#gw-workspace .gw-sort-btn:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #09090b)}
#gw-workspace .gw-sort-btn[aria-pressed="true"]{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--sms-accent)}
#gw-workspace .gw-sort-btn svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.85;stroke-linecap:round;stroke-linejoin:round}
#gw-workspace .gw-reorder-bar{display:inline-flex;align-items:center;gap:8px;padding:3px 10px;border-radius:8px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #1d4ed8);font-size:12.5px;font-weight:500}
#gw-workspace .gw-reorder-bar[hidden]{display:none}
#gw-workspace .gw-reorder-done{border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #09090b);border-radius:6px;padding:2px 9px;font-size:12px;font-weight:600;cursor:pointer;line-height:18px}
#gw-workspace .gw-reorder-done:hover{background:var(--pp-dark-soft, #f4f4f5)}
#gw-workspace table{width:100%;margin:0}
#gw-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa)}
#gw-workspace table td{font-weight:400;box-shadow:none;vertical-align:middle}
#gw-workspace table tbody tr{height:auto;transition:background .12s,opacity .12s}
#gw-workspace table tbody tr.gw-dragging{opacity:.42;background:var(--pp-dark-blue-bg, #eff6ff)!important}
#gw-workspace .gw-th-sort{display:inline-flex;align-items:center;gap:5px;border:0;background:transparent;padding:0;font:inherit;font-weight:600;color:inherit;cursor:pointer;user-select:none}
#gw-workspace .gw-th-sort:hover{color:var(--sms-accent)}
#gw-workspace .gw-th-sort svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;opacity:.45;transition:opacity .15s,color .15s}
#gw-workspace .gw-th-sort.is-active svg{opacity:1;color:var(--sms-accent)}
#gw-workspace .gw-drag-controls{display:inline-flex;align-items:center;gap:2px}
#gw-workspace .gw-drag-handle{display:inline-flex;align-items:center;justify-content:center;width:22px;height:26px;color:var(--pp-dark-muted, #71717a);cursor:grab;border-radius:5px}
#gw-workspace .gw-drag-handle:active{cursor:grabbing}
#gw-workspace .gw-drag-handle svg{width:14px;height:14px;fill:currentColor}
#gw-workspace .gw-move-btn{display:inline-flex;align-items:center;justify-content:center;width:20px;height:22px;border:0;background:transparent;color:var(--pp-dark-muted, #71717a);border-radius:4px;cursor:pointer;padding:0}
#gw-workspace .gw-move-btn:hover:not(:disabled){background:var(--pp-dark-raised, #e4e4e7);color:var(--pp-dark-ink, #09090b)}
#gw-workspace .gw-move-btn:disabled{opacity:.28;cursor:not-allowed}
#gw-workspace .gw-move-btn svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
#gw-workspace .sms-check{padding-right:0!important}
#gw-workspace .sms-search{font-weight:400}
#gw-workspace .sms-search input{box-shadow:none}
#gw-workspace .bulk-action{height:34px;padding:0 12px;font-size:13px;font-weight:600;border-radius:8px}
#gw-workspace .gw-display-cell{display:flex;flex-direction:column;gap:0;min-width:160px}
@media (max-width: 767.98px){
    #gw-workspace .gw-display-cell{min-width:0}
    #gw-workspace .gw-display-name{font-size:13px}
    #gw-workspace .gw-display-sub{font-size:12px}
}
#gw-workspace .gw-display-name{font-size:14px;font-weight:500;line-height:1.4285714;color:var(--tblr-body-color,#182433)}
#gw-workspace .gw-display-sub{font-size:14px;font-weight:400;line-height:1.4285714;color:var(--tblr-secondary,#667382)}
#gw-workspace .gw-currency{font-size:13.5px;font-weight:500;color:var(--pp-dark-ink, #09090b);letter-spacing:.01em}
#gw-workspace .gw-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;margin:0;user-select:none}
#gw-workspace .gw-switch input{position:absolute;opacity:0;width:0;height:0;pointer-events:none}
#gw-workspace .gw-switch-track{width:40px;height:22px;border-radius:9999px;background:#d4d4d8;transition:background-color .16s ease,box-shadow .16s ease;position:relative;display:inline-block;flex:none}
#gw-workspace .gw-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:9999px;background:var(--pp-dark-surface, #fff);box-shadow:0 1px 2px rgba(0,0,0,.18);transition:transform .16s ease}
#gw-workspace .gw-switch input:checked+.gw-switch-track{background:#2563eb}
#gw-workspace .gw-switch input:checked+.gw-switch-track::after{transform:translateX(18px)}
#gw-workspace .gw-switch input:focus-visible+.gw-switch-track{box-shadow:0 0 0 3px rgba(37,99,235,.22)}
#gw-workspace .gw-switch input:disabled+.gw-switch-track{opacity:.55;cursor:not-allowed}
#gw-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:14px;white-space:nowrap}
#gw-workspace .sms-footer{border-radius:0 0 12px 12px}
#gw-workspace #gw-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#gw-workspace #gw-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#gw-workspace #gw-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#gw-workspace #gw-pagination .disabled{opacity:.55;pointer-events:none}
#gw-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#gw-workspace .sms-columns-menu{z-index:1060}
#gw-workspace.gw-hide-currency [data-column="currency"],
#gw-workspace.gw-hide-status [data-column="status"]{display:none}
#gw-workspace.gw-is-reordering .select-all{display:none}
#gw-workspace.gw-is-reordering tbody tr[draggable="true"]{cursor:grab}
[data-bs-theme="dark"] #gw-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #gw-workspace .gw-display-name,
[data-bs-theme="dark"] #gw-workspace .gw-currency{color:#f4f4f5}
[data-bs-theme="dark"] #gw-workspace .gw-display-sub{color:#a1a1aa}
[data-bs-theme="dark"] #gw-workspace .gw-sort-btn:hover{background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #gw-workspace .gw-sort-btn[aria-pressed="true"]{background:rgba(37,99,235,.18);color:#60a5fa}
[data-bs-theme="dark"] #gw-workspace .gw-reorder-bar{background:rgba(37,99,235,.16);border-color:rgba(59,130,246,.35);color:#60a5fa}
[data-bs-theme="dark"] #gw-workspace .gw-reorder-done{background:#27272a;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] #gw-workspace .gw-move-btn:hover:not(:disabled){background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #gw-workspace .gw-switch-track{background:#3f3f46}
[data-bs-theme="dark"] #gw-workspace .sms-confirm p{color:#a1a1aa}

/* New Gateway Right Slide-Over Panel (Wide Multi-Column Tile Grid) */
#offcanvas-createGateway{--bs-offcanvas-width:min(820px, 95vw);--tblr-offcanvas-width:min(820px, 95vw);width:min(820px, 95vw)!important;max-width:95vw!important;background:#fff;border-left:1px solid #e4e4e7;box-shadow:-18px 0 48px -18px rgba(9,9,11,.22)}
#offcanvas-createGateway .gw-oc-head{padding:18px 24px;border-bottom:1px solid #f4f4f5;display:flex;align-items:center;justify-content:space-between;gap:12px;background:#fff}
#offcanvas-createGateway .gw-oc-title{font-size:16.5px;font-weight:600;color:#09090b;margin:0;line-height:1.25}
#offcanvas-createGateway .gw-oc-search-bar{padding:14px 24px 12px;background:#fff}
#offcanvas-createGateway .gw-oc-search-bar input{width:100%;height:40px;padding:0 14px;border:1px solid #d4d4d8;border-radius:8px;background:#fff;color:#09090b;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
#offcanvas-createGateway .gw-oc-search-bar input:focus{border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.18)}
#offcanvas-createGateway .gw-oc-body{padding:4px 24px 20px;overflow-y:auto;flex:1 1 auto;background:#fff}
#offcanvas-createGateway .gw-group{margin-bottom:18px}
#offcanvas-createGateway .gw-group:last-child{margin-bottom:0}
#offcanvas-createGateway .gw-group-label{font-size:12.5px;font-weight:500;color:#71717a;margin:0 0 10px}
#offcanvas-createGateway .gw-pick-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
#offcanvas-createGateway .gw-pick-card{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;min-height:102px;padding:14px 8px 12px;border:1px solid #e4e4e7;border-radius:10px;background:#fff;cursor:pointer;text-align:center;width:100%;transition:border-color .14s,background .14s,box-shadow .14s,transform .12s}
#offcanvas-createGateway .gw-pick-card:hover{border-color:#d4d4d8;background:#fafafa;box-shadow:0 2px 6px rgba(9,9,11,.05)}
#offcanvas-createGateway .gw-pick-card.is-selected{border-color:#2563eb;background:#eff6ff;box-shadow:0 0 0 2px rgba(37,99,235,.22)}
#offcanvas-createGateway .gw-pick-logo{height:36px;width:100%;display:flex;align-items:center;justify-content:center;overflow:hidden}
#offcanvas-createGateway .gw-pick-logo img{max-height:34px;max-width:78%;object-fit:contain;display:block}
#offcanvas-createGateway .gw-pick-fallback{width:34px;height:34px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
#offcanvas-createGateway .gw-pick-name{font-size:12.5px;font-weight:500;color:#18181b;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:break-word;word-break:normal}
#offcanvas-createGateway .gw-pick-card.is-selected .gw-pick-name{color:#1d4ed8;font-weight:600}
#offcanvas-createGateway .gw-pick-empty{text-align:center;padding:42px 16px;color:#71717a;font-size:13.5px}
#offcanvas-createGateway .gw-oc-footer{padding:14px 24px;border-top:1px solid #e4e4e7;background:#fff;display:flex;align-items:center;justify-content:flex-start;gap:10px}
#offcanvas-createGateway .gw-oc-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
#offcanvas-createGateway .gw-oc-btn:hover{background:#f4f4f5}
#offcanvas-createGateway .gw-oc-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#offcanvas-createGateway .gw-oc-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8}
#offcanvas-createGateway .gw-oc-btn:disabled{opacity:.55;cursor:not-allowed}
@media (max-width: 900px){#offcanvas-createGateway .gw-pick-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media (max-width: 600px){
    #offcanvas-createGateway{--bs-offcanvas-width:100vw;--tblr-offcanvas-width:100vw;width:100vw!important;max-width:100vw!important;border-left:0}
    #offcanvas-createGateway .gw-oc-head{padding:14px 16px}
    #offcanvas-createGateway .gw-oc-search-bar{padding:10px 16px 10px}
    #offcanvas-createGateway .gw-oc-body{padding:4px 16px 16px}
    #offcanvas-createGateway .gw-oc-footer{padding:12px 16px}
    #offcanvas-createGateway .gw-pick-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
    #offcanvas-createGateway .gw-pick-card{min-height:92px;padding:10px 6px 9px;gap:7px;border-radius:10px}
    #offcanvas-createGateway .gw-pick-logo{height:30px}
    #offcanvas-createGateway .gw-pick-logo img{max-height:28px;max-width:82%}
    #offcanvas-createGateway .gw-pick-name{font-size:11.5px;line-height:1.3}
}
@media (max-width: 339px){#offcanvas-createGateway .gw-pick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
[data-bs-theme="dark"] #offcanvas-createGateway,[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-head,[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-search-bar,[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-body,[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-footer{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-title,[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-name{color:#f4f4f5}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-group-label{color:#a1a1aa}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-search-bar input,[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-card,[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-card:hover{background:#202024;border-color:#3f3f46}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-card.is-selected{background:rgba(37,99,235,.18);border-color:#3b82f6}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-card.is-selected .gw-pick-name{color:#60a5fa}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-logo{background:#ffffff;border-radius:8px;padding:4px 7px;width:72px;height:36px;margin:0 auto}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-pick-logo img{max-height:26px;max-width:100%}
[data-bs-theme="dark"] #offcanvas-createGateway .gw-oc-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">

                <div class="page-pretitle">Gateways</div>
                <h2 class="page-title">Gateways</h2>
            </div>

            <div class="col-auto ms-auto d-print-none">
                <div class="btn-list align-items-center gap-3">
                    <span class="global-loaderSpinner"></span>

                    <span data-bs-target="#offcanvas-createGateway" data-bs-toggle="offcanvas" aria-controls="offcanvas-createGateway" class="<?= hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'create', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>">
                        <a href="javascript:void(0)" class="btn btn-primary btn-5 d-inline-flex align-items-center gap-1" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;height:36px;padding:0 13px;font-size:13px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                            <span>New Gateway</span>
                        </a>
                    </span>

                    <span onclick="load_content('Gateways','<?php echo $site_url.$path_admin ?>/gateways/create-bank','nav-item-gateways')" class="<?= hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'create', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>">
                        <a href="javascript:void(0)" class="btn btn-success btn-5 d-inline-flex align-items-center gap-1" style="border-radius:8px;font-weight:600;height:36px;padding:0 13px;font-size:13px;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                            <span>New Bank</span>
                        </a>
                    </span>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="page-body" id="gw-workspace">
    <div class="container-xl">
        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Gateway categories">
            <button type="button" role="tab" data-type="all" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All
            </button>
            <button type="button" role="tab" data-type="mfs" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M8 16.25a.75.75 0 0 1 .75-.75h2.5a.75.75 0 0 1 0 1.5h-2.5a.75.75 0 0 1-.75-.75Z"/><path fill-rule="evenodd" d="M4 4a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V4Zm4-1.5v.75c0 .414.336.75.75.75h2.5a.75.75 0 0 0 .75-.75V2.5h1A1.5 1.5 0 0 1 14.5 4v12a1.5 1.5 0 0 1-1.5 1.5H7A1.5 1.5 0 0 1 5.5 16V4A1.5 1.5 0 0 1 7 2.5h1Z" clip-rule="evenodd"/></svg>
                MFS Gateways
            </button>
            <button type="button" role="tab" data-type="bank" aria-pressed="false">
                <svg class="sms-outline-status-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18"/><path d="M5 10v8"/><path d="M9 10v8"/><path d="M15 10v8"/><path d="M19 10v8"/><path d="M3 18h18"/><path d="M12 3 3 7.5V10h18V7.5L12 3Z"/></svg>
                Bank Gateways
            </button>
            <button type="button" role="tab" data-type="global" aria-pressed="false">
                <svg class="sms-outline-status-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M12 3a13.5 13.5 0 0 1 0 18"/><path d="M12 3a13.5 13.5 0 0 0 0 18"/></svg>
                Global Gateways
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-toolbar">
                        <div class="gw-toolbar-left">
                            <button type="button" class="gw-sort-btn" id="gw-sort-btn" aria-pressed="false" title="Reorder gateways" aria-label="Reorder gateways">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 16V4m0 0-3 3m3-3 3 3"/><path d="M17 8v12m0 0 3-3m-3 3-3-3"/></svg>
                            </button>
                            <div class="gw-reorder-bar" id="gw-reorder-bar" hidden>
                                <span>Drag or use arrows to reorder</span>
                                <button type="button" class="gw-reorder-done" id="gw-reorder-done">Done</button>
                            </div>
                            <button type="button" class="btn btn-danger bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                        </div>

                        <div class="gw-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search gateways">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="gw-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="gw-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all gateways"></th>
                                    <th data-column="display_name"><button type="button" class="gw-th-sort" data-sort="name">Display name <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7 8l3-3 3 3"/><path d="M7 12l3 3 3-3"/></svg></button></th>
                                    <th data-column="currency"><button type="button" class="gw-th-sort" data-sort="currency">Currency <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7 8l3-3 3 3"/><path d="M7 12l3 3 3-3"/></svg></button></th>
                                    <th data-column="status"><button type="button" class="gw-th-sort" data-sort="status">Status <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7 8l3-3 3 3"/><path d="M7 12l3 3 3-3"/></svg></button></th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list">

                            </tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="gw-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Gateways per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="gw-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="gw-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="gw-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="currency" checked> Currency</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="gw-confirm" class="sms-dialog sms-confirm" aria-labelledby="gw-confirm-title">
        <form id="gw-confirm-form">
            <header><h3 id="gw-confirm-title">Delete gateway?</h3></header>
            <div class="sms-dialog-body">
                <p id="gw-confirm-description">Permanently delete this gateway? This cannot be undone.</p>
                <div id="gw-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-gw-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="gw-confirm-submit">Delete gateway</button>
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
                <p class="pp-bulk-sub">Choose an action to apply to the selected payment gateways.</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="pp-bulk-list" role="radiogroup">
                    <?php if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'edit', $global_user_response['response'][0]['role'])): ?>
                    <div class="pp-bulk-opt" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Activate Selected</span><span class="pp-bulk-opt-desc">Show selected gateways on customer checkout</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <div class="pp-bulk-opt" data-bulk-val="inactivated" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9h6v6H9z"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Deactivate Selected</span><span class="pp-bulk-opt-desc">Hide selected gateways from customer checkout</span></span>
                        <span class="pp-bulk-check"></span>
                    </div>
                    <?php endif; ?>
                    <?php if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'delete', $global_user_response['response'][0]['role'])): ?>
                    <div class="pp-bulk-opt is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="pp-bulk-opt-ic red"><svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg></span>
                        <span class="pp-bulk-opt-text"><span class="pp-bulk-opt-title">Delete Selected</span><span class="pp-bulk-opt-desc">Permanently remove the selected gateways</span></span>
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

<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvas-createGateway" aria-labelledby="gwCreateLabel">
    <div class="gw-oc-head">
        <h5 class="gw-oc-title" id="gwCreateLabel">Create Gateway</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="gw-oc-search-bar">
        <input type="search" id="gw-pick-search" placeholder="Search gateways..." autocomplete="off" aria-label="Search gateways">
    </div>

    <div class="gw-oc-body" id="gw-pick-container">
        <input type="hidden" name="gateway_module" id="gw-selected-module" value="">
        <?php
            $gateways = [];
            $gatewayDirs = glob(__DIR__ . '/../../../pp-modules/pp-gateways/*', GLOB_ONLYDIR);
            foreach ($gatewayDirs as $dir) {
                if (!file_exists($dir . '/class.php')) continue;
                ob_start();
                require_once $dir . '/class.php';
                ob_end_clean();
                $slug = basename($dir);
                $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Gateway';
                if (!class_exists($class)) continue;
                $gatewayObj = new $class();
                $gateways[$slug] = $gatewayObj->info();
            }
            $parseGatewaySort = function ($title) {
                $t = trim((string)$title);
                $lower = strtolower($t);
                $rank = 5;
                $base = $lower;
                if (preg_match('/^(.+?)\s+(?:merchant\s+api|api(?:\s*\([^)]*\))?)$/i', $t, $m)) {
                    $base = strtolower(trim($m[1]));
                    $rank = 4;
                } elseif (preg_match('/^(.+?)\s+personal$/i', $t, $m)) {
                    $base = strtolower(trim($m[1]));
                    $rank = 1;
                } elseif (preg_match('/^(.+?)\s+merchant$/i', $t, $m)) {
                    $base = strtolower(trim($m[1]));
                    $rank = 2;
                } elseif (preg_match('/^(.+?)\s+agent$/i', $t, $m)) {
                    $base = strtolower(trim($m[1]));
                    $rank = 3;
                }
                return [$base, $rank, $lower];
            };
            uasort($gateways, function ($a, $b) use ($parseGatewaySort) {
                [$baseA, $rankA, $fullA] = $parseGatewaySort($a['title'] ?? '');
                [$baseB, $rankB, $fullB] = $parseGatewaySort($b['title'] ?? '');
                $cmp = strcasecmp($baseA, $baseB);
                if ($cmp !== 0) return $cmp;
                if ($rankA !== $rankB) return $rankA <=> $rankB;
                return strcasecmp($fullA, $fullB);
            });

            $groupedGateways = [];
            foreach ($gateways as $slug => $gateway) {
                $curr = strtoupper(trim((string)($gateway['currency'] ?? 'OTHER')));
                if ($curr === '') $curr = 'OTHER';
                $groupedGateways[$curr][$slug] = $gateway;
            }
            uksort($groupedGateways, function ($a, $b) {
                if ($a === 'BDT') return -1;
                if ($b === 'BDT') return 1;
                if ($a === 'OTHER') return 1;
                if ($b === 'OTHER') return -1;
                return strcmp($a, $b);
            });

            $gwModuleBaseUrl = rtrim($site_url, '/') . '/pp-content/pp-modules/pp-gateways/';
            foreach ($groupedGateways as $currCode => $groupItems):
        ?>
        <div class="gw-group" data-gw-group="<?php echo htmlspecialchars($currCode, ENT_QUOTES, 'UTF-8'); ?>">
            <p class="gw-group-label"><?php echo $currCode === 'OTHER' ? 'Other Gateways' : 'Available for ' . htmlspecialchars($currCode, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="gw-pick-grid" role="radiogroup" aria-label="Gateways for <?php echo htmlspecialchars($currCode, ENT_QUOTES, 'UTF-8'); ?>">
                <?php foreach ($groupItems as $slug => $gateway):
                    $gwTitle = trim((string)($gateway['title'] ?? $slug));
                    $gwLogo  = trim((string)($gateway['logo'] ?? ''));
                    if ($gwLogo !== '' && !preg_match('#^https?://#i', $gwLogo)) {
                        $gwLogoUrl = $gwModuleBaseUrl . rawurlencode($slug) . '/' . ltrim($gwLogo, '/');
                    } else {
                        $gwLogoUrl = $gwLogo;
                    }
                    $gwInit = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $gwTitle), 0, 2) ?: 'GW');
                ?>
                <button type="button" class="gw-pick-card" data-slug="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>" data-name="<?php echo htmlspecialchars(strtolower($gwTitle . ' ' . $slug . ' ' . $currCode), ENT_QUOTES, 'UTF-8'); ?>" role="radio" aria-checked="false">
                    <span class="gw-pick-logo">
                        <?php if ($gwLogoUrl !== ''): ?>
                            <img src="<?php echo htmlspecialchars($gwLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($gwTitle, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                            <span class="gw-pick-fallback" style="display:none;"><?php echo htmlspecialchars($gwInit, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php else: ?>
                            <span class="gw-pick-fallback"><?php echo htmlspecialchars($gwInit, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="gw-pick-name"><?php echo htmlspecialchars($gwTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="gw-pick-empty d-none" id="gw-pick-empty">No matching gateways found.</div>
    </div>

    <div class="gw-oc-footer">
        <button type="button" class="gw-oc-btn primary modal-createItem-btn" id="gw-create-submit" disabled>Create</button>
        <button type="button" class="gw-oc-btn" data-bs-dismiss="offcanvas">Cancel</button>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?php echo json_encode($site_url . $path_admin . '/dashboard'); ?>;
    var EDIT_BASE_URL = <?php echo json_encode(rtrim($site_url, '/') . '/' . $path_admin . '/gateways/edit?ref='); ?>;
    var COL_STORAGE_KEY = 'profess0rpay_gw_columns_v1';
    var DEFAULT_HIDDEN_COLS = [];
    <?php
        $gwPermData = json_decode($global_response_permission['response'][0]['permission'], true);
        $gwUserRole = $global_user_response['response'][0]['role'];
    ?>
    var allowEdit   = <?= hasPermission($gwPermData, 'gateways', 'edit',   $gwUserRole) ? 'true' : 'false' ?>;
    var allowDelete = <?= hasPermission($gwPermData, 'gateways', 'delete', $gwUserRole) ? 'true' : 'false' ?>;
    var EDIT_ICON = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var DELETE_ICON = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1;
    var sortCol = 'default';
    var sortDir = 'asc';
    var reorderMode = false;
    var savedLimitBeforeReorder = '10';
    var draggedRow = null;
    var searchTimer = null;
    var pendingDeleteId = '';
    var pendingDeleteName = '';

    $(document).off('.gwPage');

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getCsrf() {
        return $('input[name="csrf_token_default"]').val() || '';
    }

    function syncCsrf(token) {
        if (!token) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (input) {
            input.value = token;
        });
    }

    function setGlobalLoading(active) {
        var el = document.querySelector('.global-loaderSpinner');
        if (!el) return;
        el.innerHTML = active
            ? '<div class="spinner-border spinner-border-md text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
            : '';
    }

    function showNotice(type, title, description) {
        var isSuccess = type === 'success';
        var svg = isSuccess
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>';
        createToast({
            title: title || (isSuccess ? 'Done' : 'Something Wrong!'),
            description: description || 'For further assistance, please contact our support team.',
            svg: svg,
            timeout: 6000,
            top: 70
        });
    }

    function readHiddenCols() {
        try {
            var raw = localStorage.getItem(COL_STORAGE_KEY);
            if (!raw) return DEFAULT_HIDDEN_COLS.slice();
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed.hidden) ? parsed.hidden : DEFAULT_HIDDEN_COLS.slice();
        } catch (e) {
            return DEFAULT_HIDDEN_COLS.slice();
        }
    }

    function writeHiddenCols(hidden) {
        try {
            localStorage.setItem(COL_STORAGE_KEY, JSON.stringify({ hidden: hidden }));
        } catch (e) {}
    }

    function applyColumnsState() {
        var workspace = document.getElementById('gw-workspace');
        if (!workspace) return;
        var hidden = readHiddenCols();
        ['currency', 'status'].forEach(function (col) {
            workspace.classList.toggle('gw-hide-' + col, hidden.indexOf(col) !== -1);
            var cb = document.querySelector('#gw-columns-menu input[data-col-toggle="' + col + '"]');
            if (cb) cb.checked = hidden.indexOf(col) === -1;
        });
    }

    function closeColumnsMenu() {
        var menu = document.getElementById('gw-columns-menu');
        var btn = document.getElementById('gw-columns-btn');
        if (menu) menu.hidden = true;
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }

    function positionColumnsMenu() {
        var btn = document.getElementById('gw-columns-btn');
        var menu = document.getElementById('gw-columns-menu');
        if (!btn || !menu) return;
        var rect = btn.getBoundingClientRect();
        var menuWidth = menu.offsetWidth || 200;
        var left = Math.min(window.innerWidth - menuWidth - 12, Math.max(12, rect.right - menuWidth));
        var top = rect.bottom + 8;
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
    }

    function updateSelectionState() {
        var checkboxes = document.querySelectorAll('#gw-workspace .rowCheckbox');
        var checkedCount = document.querySelectorAll('#gw-workspace .rowCheckbox:checked').length;
        var selectAll = document.querySelector('#gw-workspace .select-all');
        var bulkBtn = document.querySelector('#gw-workspace .bulk-action');
        var countEl = document.getElementById('bulkActionBTN-count');

        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && checkedCount === checkboxes.length;
        }
        if (countEl) {
            countEl.textContent = '(' + checkedCount + ')';
        }
        if (bulkBtn) {
            bulkBtn.classList.toggle('d-none', checkedCount === 0);
        }
    }

    function initCheckboxTable() {
        updateSelectionState();
    }

    function renderEmptyPagination() {
        $('#gw-pagination').html(
            '<ul class="pagination m-0 ms-auto">' +
                '<li class="page-item disabled"><button type="button" class="page-link" disabled><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"><path d="M15 6l-6 6l6 6"></path></svg></button></li>' +
                '<li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li>' +
                '<li class="page-item disabled"><button type="button" class="page-link" disabled><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"><path d="M9 6l6 6l-6 6"></path></svg></button></li>' +
            '</ul>'
        );
    }

    function updateSortHeadersUI() {
        document.querySelectorAll('#gw-workspace .gw-th-sort').forEach(function (btn) {
            var col = btn.getAttribute('data-sort');
            var active = !reorderMode && sortCol === col;
            btn.classList.toggle('is-active', active);
            var svg = btn.querySelector('svg');
            if (!svg) return;
            if (!active) {
                svg.innerHTML = '<path d="M7 8l3-3 3 3"/><path d="M7 12l3 3 3-3"/>';
            } else if (sortDir === 'asc') {
                svg.innerHTML = '<path d="M6 12l4-4 4 4"/>';
            } else {
                svg.innerHTML = '<path d="M6 8l4 4 4-4"/>';
            }
        });
    }

    function updateMoveButtonsState() {
        var rows = Array.prototype.slice.call(document.querySelectorAll('#gw-workspace .table-data-list tr[data-id]'));
        rows.forEach(function (tr, idx) {
            var upBtn = tr.querySelector('.gw-move-up');
            var downBtn = tr.querySelector('.gw-move-down');
            if (upBtn) upBtn.disabled = idx === 0;
            if (downBtn) downBtn.disabled = idx === rows.length - 1;
        });
    }

    function saveReorderedGateways() {
        var orderedIds = Array.prototype.slice.call(document.querySelectorAll('#gw-workspace .table-data-list tr[data-id]'))
            .map(function (tr) { return tr.getAttribute('data-id'); })
            .filter(Boolean);
        if (!orderedIds.length) return;

        setGlobalLoading(true);
        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: { action: 'gateways-reorder', csrf_token: getCsrf(), ordered_ids: JSON.stringify(orderedIds) },
            dataType: 'json',
            success: function (res) {
                setGlobalLoading(false);
                syncCsrf(res && res.csrf_token);
                if (!res || res.status !== 'true') {
                    showNotice('error', res && res.title, (res && res.message) || 'Failed to save order.');
                }
            },
            error: function () {
                setGlobalLoading(false);
                showNotice('error', 'Something Wrong!', 'Failed to save gateway order.');
            }
        });
    }

    function renderRow(item, idx, totalCount) {
        var id = esc(item.id);
        var name = esc(item.name || '');
        var rawDisplay = String(item.display || '');
        var acct = item.account_number
            ? String(item.account_number)
            : (rawDisplay && rawDisplay.toLowerCase() !== String(item.name || '').toLowerCase() ? rawDisplay : '');
        var isActive = item.status === 'active';
        var editLink = allowEdit
            ? '<button type="button" class="sms-link gw-edit-btn" data-id="' + id + '">' + EDIT_ICON + 'Edit</button>'
            : '';
        var deleteBtn = allowDelete
            ? '<button type="button" class="sms-link sms-delete-link gw-delete-btn" data-id="' + id + '" data-name="' + name + '">' + DELETE_ICON + 'Delete</button>'
            : '';

        var firstCol = reorderMode
            ? '<div class="gw-drag-controls">' +
                  '<span class="gw-drag-handle" title="Drag to reorder" aria-hidden="true"><svg viewBox="0 0 16 16"><circle cx="5.5" cy="3.5" r="1.2"/><circle cx="10.5" cy="3.5" r="1.2"/><circle cx="5.5" cy="8" r="1.2"/><circle cx="10.5" cy="8" r="1.2"/><circle cx="5.5" cy="12.5" r="1.2"/><circle cx="10.5" cy="12.5" r="1.2"/></svg></span>' +
                  '<button type="button" class="gw-move-btn gw-move-up" title="Move up"' + (idx === 0 ? ' disabled' : '') + '><svg viewBox="0 0 16 16"><path d="M4 10l4-4 4 4"/></svg></button>' +
                  '<button type="button" class="gw-move-btn gw-move-down" title="Move down"' + (idx === totalCount - 1 ? ' disabled' : '') + '><svg viewBox="0 0 16 16"><path d="M4 6l4 4 4-4"/></svg></button>' +
              '</div>'
            : '<input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select ' + name + '">';

        return '<tr data-id="' + id + '"' + (reorderMode ? ' draggable="true"' : '') + '>' +
            '<td class="sms-check">' + firstCol + '</td>' +
            '<td data-column="display_name">' +
                '<div class="gw-display-cell' + (!reorderMode && allowEdit ? ' gw-edit-btn" style="cursor:pointer;" data-id="' + id : '') + '">' +
                    '<div class="gw-display-name">' + name + '</div>' +
                    (acct ? '<div class="gw-display-sub">' + esc(acct) + '</div>' : '') +
                '</div>' +
            '</td>' +
            '<td data-column="currency"><span class="gw-currency">' + esc(item.currency || '—') + '</span></td>' +
            '<td data-column="status">' +
                '<label class="gw-switch" title="' + (isActive ? 'Active (click to disable)' : 'Inactive (click to enable)') + '">' +
                    '<input type="checkbox" class="gw-status-toggle" data-id="' + id + '"' + (isActive ? ' checked' : '') + (allowEdit ? '' : ' disabled') + ' aria-label="Toggle ' + name + ' status">' +
                    '<span class="gw-switch-track"></span>' +
                '</label>' +
            '</td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + editLink + deleteBtn + '</div></td>' +
        '</tr>';
    }

    function getActiveTabType() {
        var btn = document.querySelector('#gw-workspace #statusTabs button[aria-pressed="true"]');
        return btn ? (btn.getAttribute('data-type') || 'all') : 'all';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateSortHeadersUI();
        var tbody = $('#gw-workspace .table-data-list');
        tbody.html('<tr><td colspan="5" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"><span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: {
                action: 'gateways-list',
                csrf_token: getCsrf(),
                search_input: $('#gw-workspace .search_input').val() || '',
                show_limit: reorderMode ? '' : $('#gw-workspace .show_limit').val(),
                tabType: getActiveTabType(),
                page: reorderMode ? 1 : currentPage,
                sort_col: reorderMode ? 'default' : sortCol,
                sort_dir: sortDir,
                filter_status: '',
                filter_start: '',
                filter_end: ''
            },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length > 0) {
                    var total = res.response.length;
                    var html = res.response.map(function (item, idx) { return renderRow(item, idx, total); }).join('');
                    tbody.html(html);
                    $('#gw-summary').html(res.datatableInfo || '');
                    $('#gw-pagination').html(res.pagination || '');
                } else {
                    var title = esc((res && res.title) || 'No gateways found');
                    var message = esc((res && res.message) || 'Try another search query or add a new gateway.');
                    tbody.html(
                        '<tr><td colspan="5"><div class="sms-empty">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>' +
                            '<strong>' + title + '</strong><p class="m-0">' + message + '</p>' +
                        '</div></td></tr>'
                    );
                    $('#gw-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    renderEmptyPagination();
                }
                var selectAll = document.querySelector('#gw-workspace .select-all');
                if (selectAll) selectAll.checked = false;
                updateSelectionState();
            },
            error: function () {
                tbody.html('<tr><td colspan="5"><div class="sms-empty"><strong>Unable to load gateways</strong><p class="m-0">Please try again.</p></div></td></tr>');
                showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    }

    function openConfirmDelete(itemID, itemName) {
        pendingDeleteId = itemID || '';
        pendingDeleteName = itemName || '';
        var dialog = document.getElementById('gw-confirm');
        var desc = document.getElementById('gw-confirm-description');
        var err = document.getElementById('gw-confirm-error');
        var submit = document.getElementById('gw-confirm-submit');
        if (!dialog) return;

        if (desc) {
            desc.textContent = pendingDeleteName
                ? 'Permanently delete "' + pendingDeleteName + '"? This cannot be undone.'
                : 'Permanently delete this gateway? This cannot be undone.';
        }
        if (err) {
            err.hidden = true;
            err.textContent = '';
        }
        if (submit) {
            submit.disabled = false;
            submit.textContent = 'Delete gateway';
        }
        dialog.showModal();
    }

    function closeConfirmDelete() {
        var dialog = document.getElementById('gw-confirm');
        if (dialog && dialog.open) dialog.close();
        pendingDeleteId = '';
        pendingDeleteName = '';
    }

    function deleteItem(itemID, itemName) {
        openConfirmDelete(itemID, itemName);
    }

    function toggleGatewayStatus(itemID, newStatus, checkboxEl) {
        if (checkboxEl) checkboxEl.disabled = true;

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: {
                action: 'gateways-bulk-action',
                csrf_token: getCsrf(),
                actionID: newStatus === 'active' ? 'activated' : 'inactivated',
                selected_ids: JSON.stringify([itemID])
            },
            dataType: 'json',
            success: function (res) {
                if (checkboxEl) checkboxEl.disabled = !allowEdit;
                syncCsrf(res && res.csrf_token);

                if (!res || res.status !== 'true') {
                    if (checkboxEl) checkboxEl.checked = newStatus !== 'active';
                    showNotice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                if (checkboxEl) {
                    checkboxEl.disabled = !allowEdit;
                    checkboxEl.checked = newStatus !== 'active';
                }
                showNotice('error', 'Something Wrong!', 'Could not update gateway status.');
            }
        });
    }

    $(document).on('click.gwPage', '#gw-workspace #statusTabs button', function () {
        var btn = this;
        document.querySelectorAll('#gw-workspace #statusTabs button').forEach(function (b) {
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        load_data_list(1);
    });

    function setReorderMode(active) {
        if (active && !allowEdit) {
            showNotice('error', 'Access Denied', 'You do not have permission to reorder gateways.');
            return;
        }
        reorderMode = Boolean(active);
        var workspace = document.getElementById('gw-workspace');
        var sortBtn = document.getElementById('gw-sort-btn');
        var bar = document.getElementById('gw-reorder-bar');
        var limitSelect = document.querySelector('#gw-workspace .show_limit');

        if (workspace) workspace.classList.toggle('gw-is-reordering', reorderMode);
        if (sortBtn) sortBtn.setAttribute('aria-pressed', reorderMode ? 'true' : 'false');
        if (bar) bar.hidden = !reorderMode;

        if (reorderMode) {
            sortCol = 'default';
            sortDir = 'asc';
            if (limitSelect) savedLimitBeforeReorder = limitSelect.value;
        } else if (limitSelect && savedLimitBeforeReorder !== undefined) {
            limitSelect.value = savedLimitBeforeReorder;
        }
        load_data_list(1);
    }

    $(document).on('click.gwPage', '#gw-sort-btn', function () {
        setReorderMode(!reorderMode);
    });

    $(document).on('click.gwPage', '#gw-reorder-done', function () {
        setReorderMode(false);
    });

    $(document).on('click.gwPage', '#gw-workspace .gw-th-sort', function () {
        if (reorderMode) return;
        var col = this.getAttribute('data-sort');
        if (sortCol !== col) {
            sortCol = col;
            sortDir = 'asc';
        } else if (sortDir === 'asc') {
            sortDir = 'desc';
        } else {
            sortCol = 'default';
            sortDir = 'asc';
        }
        load_data_list(1);
    });

    $(document).on('click.gwPage', '#gw-workspace .gw-move-up, #gw-workspace .gw-move-down', function () {
        var row = this.closest('tr[data-id]');
        if (!row) return;
        var isUp = this.classList.contains('gw-move-up');
        var sibling = isUp ? row.previousElementSibling : row.nextElementSibling;
        if (!sibling || !sibling.hasAttribute('data-id')) return;
        if (isUp) {
            row.parentNode.insertBefore(row, sibling);
        } else {
            row.parentNode.insertBefore(sibling, row);
        }
        updateMoveButtonsState();
        saveReorderedGateways();
    });

    $(document).on('dragstart.gwPage', '#gw-workspace.gw-is-reordering tbody tr[draggable="true"]', function (e) {
        draggedRow = this;
        this.classList.add('gw-dragging');
        if (e.originalEvent && e.originalEvent.dataTransfer) {
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', this.getAttribute('data-id') || '');
        }
    });

    $(document).on('dragover.gwPage', '#gw-workspace.gw-is-reordering tbody tr[draggable="true"]', function (e) {
        if (!draggedRow || draggedRow === this) return;
        e.preventDefault();
        var rect = this.getBoundingClientRect();
        var after = (e.originalEvent.clientY - rect.top) > (rect.height / 2);
        this.parentNode.insertBefore(draggedRow, after ? this.nextSibling : this);
    });

    $(document).on('dragend.gwPage', '#gw-workspace.gw-is-reordering tbody tr[draggable="true"]', function () {
        this.classList.remove('gw-dragging');
        draggedRow = null;
        updateMoveButtonsState();
        saveReorderedGateways();
    });

    $(document).on('input.gwPage search.gwPage', '#gw-workspace .search_input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            load_data_list(1);
        }, 260);
    });

    $(document).on('change.gwPage', '#gw-workspace .show_limit', function () {
        load_data_list(1);
    });

    $(document).on('click.gwPage', '#gw-pagination button[data-page]', function () {
        var page = $(this).data('page');
        if (page) load_data_list(page);
    });

    $(document).on('change.gwPage', '#gw-workspace .select-all', function () {
        var checked = this.checked;
        document.querySelectorAll('#gw-workspace .rowCheckbox').forEach(function (cb) {
            cb.checked = checked;
        });
        updateSelectionState();
    });

    $(document).on('change.gwPage', '#gw-workspace .rowCheckbox', function () {
        updateSelectionState();
    });

    $(document).on('change.gwPage', '#gw-workspace .gw-status-toggle', function () {
        var itemID = this.getAttribute('data-id');
        if (!itemID) return;
        toggleGatewayStatus(itemID, this.checked ? 'active' : 'inactive', this);
    });

    $(document).on('click.gwPage', '#gw-workspace .gw-edit-btn', function () {
        var itemID = this.getAttribute('data-id');
        if (!itemID || !allowEdit) return;
        load_content('Edit Gateway', EDIT_BASE_URL + encodeURIComponent(itemID), 'nav-item-gateways');
    });

    $(document).on('click.gwPage', '#gw-workspace .gw-delete-btn', function () {
        openConfirmDelete(this.getAttribute('data-id'), this.getAttribute('data-name'));
    });

    $(document).on('click.gwPage', '#gw-columns-btn', function (e) {
        e.stopPropagation();
        var menu = document.getElementById('gw-columns-menu');
        if (!menu) return;
        var willOpen = menu.hidden;
        if (willOpen) {
            menu.hidden = false;
            this.setAttribute('aria-expanded', 'true');
            positionColumnsMenu();
        } else {
            closeColumnsMenu();
        }
    });

    $(document).on('click.gwPage', '#gw-columns-menu', function (e) {
        e.stopPropagation();
    });

    $(document).on('change.gwPage', '#gw-columns-menu input[data-col-toggle]', function () {
        var col = this.getAttribute('data-col-toggle');
        var hidden = readHiddenCols().filter(function (c) { return c !== col; });
        if (!this.checked) hidden.push(col);
        writeHiddenCols(hidden);
        applyColumnsState();
    });

    $(document).on('click.gwPage', '#gw-columns-reset', function () {
        writeHiddenCols(DEFAULT_HIDDEN_COLS.slice());
        applyColumnsState();
    });

    $(document).on('click.gwPage', function (e) {
        var menu = document.getElementById('gw-columns-menu');
        var btn = document.getElementById('gw-columns-btn');
        if (menu && !menu.hidden && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
            closeColumnsMenu();
        }
        var dialog = document.getElementById('gw-confirm');
        if (dialog && dialog.open && e.target === dialog) {
            closeConfirmDelete();
        }
    });

    $(document).on('keydown.gwPage', function (e) {
        if (e.key === 'Escape') closeColumnsMenu();
    });

    $(document).on('click.gwPage', '[data-action="close-gw-confirm"]', function () {
        closeConfirmDelete();
    });

    $(document).on('submit.gwPage', '#gw-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingDeleteId) return;

        var err = document.getElementById('gw-confirm-error');
        var submit = document.getElementById('gw-confirm-submit');
        if (err) {
            err.hidden = true;
            err.textContent = '';
        }
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Deleting...';
        }

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: { action: 'gateways-delete', csrf_token: getCsrf(), ItemID: pendingDeleteId },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    closeConfirmDelete();
                    showNotice('success', res.title, res.message);
                    load_data_list(currentPage);
                } else {
                    if (err) {
                        err.textContent = (res && res.message) || 'Failed to delete gateway.';
                        err.hidden = false;
                    }
                    if (submit) {
                        submit.disabled = false;
                        submit.textContent = 'Delete gateway';
                    }
                }
            },
            error: function () {
                if (err) {
                    err.textContent = 'Network error while deleting gateway.';
                    err.hidden = false;
                }
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = 'Delete gateway';
                }
            }
        });
    });

    $(document).on('click.gwPage', '.model-bulkAction-btn', function () {
        var myActionConfirmEl = document.querySelector('#my-action-confirmation-btn');
        var confirmVal = myActionConfirmEl ? myActionConfirmEl.value : '';
        var actionID = (document.querySelector('#model-bulkActionID') || {}).value || '';

        if (!actionID) {
            showNotice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.');
            return;
        }

        var selectedRows = Array.from(document.querySelectorAll('#gw-workspace .rowCheckbox:checked'))
            .map(function (cb) { return cb.closest('tr').dataset.id; })
            .filter(Boolean);

        if (confirmVal !== '') {
            setGlobalLoading(true);
            $.ajax({
                type: 'POST',
                url: ENDPOINT_URL,
                data: {
                    action: 'gateways-bulk-action',
                    csrf_token: getCsrf(),
                    actionID: actionID,
                    selected_ids: JSON.stringify(selectedRows)
                },
                dataType: 'json',
                success: function (res) {
                    closeAllBootstrapModals();
                    if (myActionConfirmEl) myActionConfirmEl.value = '';
                    var selectAction = document.getElementById('model-bulkActionID');
                    if (selectAction) selectAction.value = '';
                    setGlobalLoading(false);
                    syncCsrf(res && res.csrf_token);

                    if (res && res.status === 'true') {
                        showNotice('success', res.title, res.message);
                        load_data_list(1);
                    } else {
                        showNotice('error', res && res.title, res && res.message);
                    }
                },
                error: function () {
                    setGlobalLoading(false);
                    showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
                }
            });
        } else {
            show_action_confirmation_tab('model-bulkAction-btn', 'Confirm Action', 'Confirm', 'btn-danger');
        }
    });

    function filterGatewayPicker() {
        var q = ($('#gw-pick-search').val() || '').trim().toLowerCase();
        var totalVisible = 0;
        $('#gw-pick-container .gw-group').each(function () {
            var groupVisible = 0;
            $(this).find('.gw-pick-card').each(function () {
                var name = this.getAttribute('data-name') || '';
                var match = !q || name.indexOf(q) !== -1;
                $(this).toggleClass('d-none', !match);
                if (match) groupVisible++;
            });
            $(this).toggleClass('d-none', groupVisible === 0);
            totalVisible += groupVisible;
        });
        $('#gw-pick-empty').toggleClass('d-none', totalVisible > 0);
    }

    function resetGatewayPicker() {
        $('#gw-selected-module').val('');
        $('#gw-pick-search').val('');
        $('#gw-pick-container .gw-pick-card').removeClass('is-selected').attr('aria-checked', 'false');
        $('#gw-create-submit').prop('disabled', true);
        filterGatewayPicker();
    }

    $(document).on('input.gwPage search.gwPage', '#gw-pick-search', filterGatewayPicker);

    $(document).on('click.gwPage', '#gw-pick-container .gw-pick-card', function () {
        var slug = this.getAttribute('data-slug') || '';
        $('#gw-selected-module').val(slug);
        $('#gw-pick-container .gw-pick-card').removeClass('is-selected').attr('aria-checked', 'false');
        $(this).addClass('is-selected').attr('aria-checked', 'true');
        $('#gw-create-submit').prop('disabled', !slug);
    });

    $(document).on('shown.bs.offcanvas.gwPage', '#offcanvas-createGateway', function () {
        var inp = document.getElementById('gw-pick-search');
        if (inp) inp.focus();
    });

    $(document).on('hidden.bs.offcanvas.gwPage', '#offcanvas-createGateway', resetGatewayPicker);

    $(document).on('click.gwPage', '.modal-createItem-btn', function () {
        var gateway = ($('#gw-selected-module').val() || '').trim();

        if (!gateway) {
            showNotice('error', 'Select a Gateway', 'Please choose a payment gateway before creating.');
            return;
        }

        var btnEl = this;
        var origHtml = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Creating...';

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: { action: 'gateway-create', csrf_token: getCsrf(), gateway: gateway },
            dataType: 'json',
            success: function (res) {
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
                syncCsrf(res && res.csrf_token);

                var ocEl = document.getElementById('offcanvas-createGateway');
                if (ocEl && window.bootstrap && bootstrap.Offcanvas) {
                    var ocInst = bootstrap.Offcanvas.getInstance(ocEl);
                    if (ocInst) {
                        ocInst.hide();
                        if (res && res.status === 'true' && res.gateway_id) {
                            ocInst.dispose();
                        }
                    }
                }
                if (res && res.status === 'true' && res.gateway_id) {
                    document.querySelectorAll('.offcanvas-backdrop, .modal-backdrop').forEach(function (el) { el.remove(); });
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('padding-right');
                }

                if (res && res.status === 'true') {
                    showNotice('success', res.title, res.message);
                    if (res.gateway_id) {
                        load_content('Edit Gateway', EDIT_BASE_URL + encodeURIComponent(res.gateway_id), 'nav-item-gateways');
                    } else {
                        load_data_list(1);
                    }
                } else {
                    showNotice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
                showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    });

    window.load_data_list = load_data_list;
    window.deleteItem = deleteItem;
    window.toggleGatewayStatus = toggleGatewayStatus;
    window.initCheckboxTable = initCheckboxTable;

    applyColumnsState();
    load_data_list(1);
})(jQuery);
</script>
