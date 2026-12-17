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

    if (!hasPermission($apiPermData, 'api_settings', 'view', $apiUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($apiPermData, 'api_settings', 'create', $apiUserRole);
    $allowEdit   = hasPermission($apiPermData, 'api_settings', 'edit',   $apiUserRole);
    $allowDelete = hasPermission($apiPermData, 'api_settings', 'delete', $apiUserRole);

    $apiDocsUrl = 'https://github.com/profess0r-null/profess0rpay/blob/main/docs/API_DOCUMENTATION.md';
    $apiBaseUrl = rtrim($site_url, '/') . '/api';
    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
    $webhookSecret = trim((string) get_env('webhook-signing-secret', $activeBrandId));
    if ($allowEdit && $activeBrandId !== '' && ($webhookSecret === '' || $webhookSecret === '--')) {
        $webhookSecret = bin2hex(random_bytes(32));
        set_env('webhook-signing-secret', $webhookSecret, $activeBrandId);
    }
?>

<style>
<?php
$apiStyles = file_get_contents(__DIR__ . '/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#api-workspace', '#api-summary', '#api-pagination', '#api-filter-count'],
    $apiStyles
);
?>
#api-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#api-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
.api-head-btns{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.api-hbtn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 14px;border-radius:8px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s,color .15s}
.api-hbtn:hover{background:var(--pp-dark-soft, #f4f4f5);border-color:var(--pp-dark-line-strong, #d4d4d8);color:var(--pp-dark-ink, #09090b);text-decoration:none}
.api-hbtn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.api-hbtn.cobalt-soft{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
.api-hbtn.cobalt-soft:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
.api-hbtn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 3px rgba(37,99,235,.28)}
.api-hbtn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}

#api-workspace .sms-panel{width:100%;flex:1 1 auto}
#api-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#api-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#api-workspace .api-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#api-workspace .api-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#api-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#api-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
#api-workspace .api-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#api-workspace #api-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#api-workspace #api-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#api-workspace table{width:100%;margin:0;min-width:0}
#api-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#api-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#api-workspace table tbody tr{height:auto}
#api-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#api-workspace .sms-action-cell{padding-right:18px!important}
#api-workspace .sms-search input{box-shadow:none}
#api-workspace .api-name-wrap{display:flex;align-items:center;gap:10px;min-width:140px}
#api-workspace .api-key-tile{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#api-workspace .api-key-tile svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#api-workspace .api-name-text{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#api-workspace .api-key-box{display:inline-flex;align-items:stretch;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;background:var(--pp-dark-soft, #fafafa);overflow:hidden;max-width:280px;width:100%}
#api-workspace .api-key-box input{border:0;background:transparent;padding:0 10px;height:34px;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:var(--pp-dark-ink, #18181b);flex:1;min-width:0;outline:none}
#api-workspace .api-key-copy{border:0;border-left:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-muted, #52525b);width:36px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:none;transition:background .15s,color .15s}
#api-workspace .api-key-copy:hover{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb)}
#api-workspace .api-key-copy svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#api-workspace .api-date{font-size:14px;color:var(--tblr-secondary,#667382);font-variant-numeric:tabular-nums}
#api-workspace .api-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;margin:0;vertical-align:middle}
#api-workspace .api-switch.is-disabled{opacity:.55;cursor:not-allowed}
#api-workspace .api-switch input{position:absolute;opacity:0;width:0;height:0}
#api-workspace .api-switch-track{position:relative;width:40px;height:22px;border-radius:9999px;background:#d4d4d8;transition:background .18s ease,box-shadow .18s ease}
#api-workspace .api-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:var(--pp-dark-surface, #fff);box-shadow:0 1px 2px rgba(0,0,0,.18);transition:transform .18s ease}
#api-workspace .api-switch input:checked + .api-switch-track{background:#2563eb}
#api-workspace .api-switch input:checked + .api-switch-track::after{transform:translateX(18px)}
#api-workspace .api-switch input:focus-visible + .api-switch-track{box-shadow:0 0 0 3px rgba(37,99,235,.2)}
#api-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#api-workspace .sms-inline-actions .sms-link{font-size:14px}
#api-workspace .sms-columns-menu{z-index:1060}
#api-workspace .sms-footer{border-radius:0 0 12px 12px}
#api-workspace #api-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#api-workspace #api-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#api-workspace #api-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#api-workspace #api-pagination .disabled{opacity:.55;pointer-events:none}
#api-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#api-workspace .sms-button.primary{background:#2563eb;border-color:#2563eb;color:#fff}
#api-workspace .sms-button.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#api-workspace.api-hide-apikey [data-column="apikey"],
#api-workspace.api-hide-created [data-column="created"],
#api-workspace.api-hide-status [data-column="status"]{display:none}

/* Modals (Bulk, Endpoints, Create, Edit) */
.api-modal .modal-dialog{max-width:440px}
.api-modal.api-form-modal .modal-dialog{max-width:600px}
.api-modal.api-ep-modal .modal-dialog{max-width:640px}
.api-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.api-modal .modal-header{padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);display:flex;align-items:center;justify-content:space-between;gap:12px}
.api-modal .am-head-left{display:flex;align-items:center;gap:11px}
.api-modal .am-head-icon{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
.api-modal .am-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.api-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.api-modal .modal-body{padding:20px 22px;background:var(--pp-dark-surface, #fff)}
.api-modal .modal-footer{padding:13px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:space-between;align-items:center;gap:10px}
.api-modal .am-sub{margin:0 0 14px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
.api-modal .am-label{display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
.api-modal .am-input{width:100%;height:38px;padding:0 12px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #09090b);font-size:14px;transition:border-color .15s,box-shadow .15s}
.api-modal .am-input:hover{border-color:var(--pp-dark-line-strong, #d4d4d8)}
.api-modal .am-input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.api-modal .am-list{display:flex;flex-direction:column;gap:8px}
.api-modal .am-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.api-modal .am-scopes-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.api-modal .am-scope-card{display:flex;align-items:center;gap:9px;padding:10px 12px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:9px;background:var(--pp-dark-surface, #fff);cursor:pointer;margin:0;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.api-modal .am-scope-card:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.api-modal .am-scope-card:has(input:checked){border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff)}
.api-modal .am-scope-card input{margin:0;accent-color:#2563eb;width:15px;height:15px;cursor:pointer}
.api-modal .am-scope-text{font-size:13px;font-weight:600;color:var(--pp-dark-ink, #18181b);line-height:1.2}
.api-modal .am-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.api-modal .am-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.api-modal .am-option.is-selected{border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.api-modal .am-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.api-modal .am-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
.api-modal .am-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.api-modal .am-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
.api-modal .am-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
.api-modal .am-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
.api-modal .am-opt-body{flex:1;min-width:0}
.api-modal .am-title{display:block;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);line-height:1.3}
.api-modal .am-desc{display:block;font-size:12.5px;color:var(--pp-dark-muted, #71717a);line-height:1.35;margin-top:2px}
.api-modal .am-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #fff);flex:none}
.api-modal .am-option.is-selected .am-check{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3px #fff}
.api-modal .am-option.is-selected.is-danger .am-check{border-color:#dc2626;background:#dc2626}
.api-modal .am-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s}
.api-modal .am-btn:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #09090b);text-decoration:none}
.api-modal .am-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.api-modal .am-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
.api-modal .am-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.api-modal .am-btn:disabled{opacity:.65;cursor:not-allowed}

/* Endpoint Cards inside API Endpoints Modal */
.api-ep-list{display:flex;flex-direction:column;gap:12px}
.api-ep-card{padding:12px 14px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-soft, #fafafa)}
.api-ep-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}
.api-ep-meta{display:flex;align-items:center;gap:8px;min-width:0}
.api-ep-badge{display:inline-flex;align-items:center;padding:2px 7px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.03em;text-transform:uppercase;flex:none}
.api-ep-badge.base{background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
.api-ep-badge.post{background:var(--pp-dark-green-bg, #ecfdf5);border:1px solid var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
.api-ep-title{font-size:13.5px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
.api-ep-hint{font-size:12px;color:var(--pp-dark-muted, #71717a)}
.api-ep-url{display:flex;align-items:stretch;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;background:var(--pp-dark-surface, #fff);overflow:hidden}
.api-ep-url input{border:0;background:transparent;padding:0 11px;height:36px;font-size:12.5px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:var(--pp-dark-ink, #18181b);flex:1;min-width:0;outline:none}
.api-ep-copy{border:0;border-left:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-muted, #52525b);width:38px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:none;transition:background .15s,color .15s}
.api-ep-copy:hover{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb)}
.api-ep-copy svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.api-wh-card{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 20px;margin-bottom:16px;border-radius:12px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#fff);box-shadow:0 1px 3px rgba(15,23,42,.03)}
.api-wh-meta{flex:1 1 280px;min-width:0}
.api-wh-title{margin:0 0 3px;font-size:14px;font-weight:700;color:var(--pp-dark-ink,#09090b);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.api-wh-badge{font-size:11px;font-weight:600;padding:1px 7px;border-radius:999px;background:var(--pp-dark-blue-bg,#eff6ff);color:var(--pp-dark-blue,#2563eb);border:1px solid var(--pp-dark-blue-line,#bfdbfe)}
.api-wh-desc{margin:0;font-size:12.5px;color:var(--pp-dark-muted,#71717a);line-height:1.45}
.api-wh-controls{display:flex;align-items:center;gap:8px;flex:1 1 320px;min-width:0;max-width:460px}
.api-wh-input-wrap{display:flex;align-items:stretch;flex:1;min-width:0;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:9px;background:var(--pp-dark-soft,#f8fafc);overflow:hidden;height:36px}
.api-wh-input-wrap input{border:0;background:transparent;padding:0 11px;font-size:12.5px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:var(--pp-dark-ink,#18181b);flex:1;min-width:0;outline:none}
.api-wh-ico-btn{border:0;border-left:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#fff);color:var(--pp-dark-muted,#52525b);width:36px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:none;transition:background .15s,color .15s}
.api-wh-ico-btn:hover{background:var(--pp-dark-blue-bg,#eff6ff);color:var(--pp-dark-blue,#2563eb)}
.api-wh-ico-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.api-wh-rot{height:36px;padding:0 12px;border-radius:9px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#fff);color:var(--pp-dark-ink,#18181b);font-size:12.5px;font-weight:600;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;cursor:pointer;transition:all .15s}
.api-wh-rot:hover{background:var(--pp-dark-soft,#f4f4f5);border-color:#d4d4d8}
.api-wh-rot.is-confirm{background:#dc2626;border-color:#dc2626;color:#fff}
.api-wh-rot svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
[data-bs-theme="dark"] .api-wh-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .api-wh-input-wrap{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .api-wh-input-wrap input{color:#f4f4f5}
[data-bs-theme="dark"] .api-wh-ico-btn,[data-bs-theme="dark"] .api-wh-rot{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .api-wh-rot.is-confirm{background:#dc2626;border-color:#dc2626;color:#fff}
@media (max-width: 767.98px) {
    .api-wh-card{padding:14px;gap:12px}
    .api-wh-controls{width:100%;max-width:none;flex-wrap:wrap}
    .api-wh-rot{width:100%;justify-content:center}
}

@media (max-width: 767.98px) {
    .api-head-btns{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;width:100%}
    .api-head-btns .global-loaderSpinner:empty{display:none}
    .api-head-btns .api-hbtn{width:100%;height:34px;padding:0 6px;font-size:12px;gap:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .api-head-btns .api-hbtn svg{width:13.5px;height:13.5px}
}
@media (max-width: 576px) {
    .api-modal .am-grid-2,.api-modal .am-scopes-grid{grid-template-columns:1fr}
    .api-ep-top{flex-direction:column;align-items:flex-start}
}

[data-bs-theme="dark"] .api-hbtn{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .api-hbtn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] #api-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] #api-workspace .api-key-tile{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #api-workspace .api-key-box,[data-bs-theme="dark"] #api-workspace .api-key-copy{background:#111114;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #api-workspace .api-key-box input{color:#f4f4f5}
[data-bs-theme="dark"] #api-workspace .api-switch-track{background:#3f3f46}
[data-bs-theme="dark"] .api-modal .modal-content,[data-bs-theme="dark"] .api-modal .modal-header,[data-bs-theme="dark"] .api-modal .modal-body,[data-bs-theme="dark"] .api-modal .am-option,[data-bs-theme="dark"] .api-modal .am-scope-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .api-modal .modal-title,[data-bs-theme="dark"] .api-modal .am-title,[data-bs-theme="dark"] .api-modal .am-label,[data-bs-theme="dark"] .api-modal .am-scope-text,[data-bs-theme="dark"] .api-ep-title{color:#f4f4f5}
[data-bs-theme="dark"] .api-modal .am-sub,[data-bs-theme="dark"] .api-modal .am-desc,[data-bs-theme="dark"] .api-ep-hint{color:#a1a1aa}
[data-bs-theme="dark"] .api-modal .am-input,[data-bs-theme="dark"] .api-ep-url,[data-bs-theme="dark"] .api-ep-copy{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .api-ep-url input{color:#f4f4f5}
[data-bs-theme="dark"] .api-modal .modal-footer,[data-bs-theme="dark"] .api-ep-card{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .api-modal .am-btn{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .api-modal .am-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .api-modal .am-head-icon{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">Brand Settings</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">API Settings</a></li>
                    </ol>
                </div>
                <h2 class="page-title">API Settings</h2>
            </div>

            <div class="col-auto ms-auto d-print-none">
                <div class="api-head-btns">
                    <span class="global-loaderSpinner"></span>
                    <button type="button" class="api-hbtn" onclick="load_content('API Documentation','<?php echo htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8'); ?>/brand-setting/api-docs','nav-item-api-docs')">
                        <svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                        API Docs
                    </button>
                    <button type="button" class="api-hbtn cobalt-soft" data-bs-target="#modal-apiEndPoint" data-bs-toggle="modal">
                        <svg viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        API Endpoints
                    </button>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="api-hbtn primary" data-bs-target="#modal-createItem" data-bs-toggle="modal">
                        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        Create API Key
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="api-workspace">
    <div class="container-xl">
        <div class="row row-cards">
            <div class="col-12">
                <div class="api-wh-card">
                    <div class="api-wh-meta">
                        <div class="api-wh-title">
                            <span>Webhook Signing Secret</span>
                            <span class="api-wh-badge">HMAC-SHA256</span>
                        </div>
                        <p class="api-wh-desc">Verify outbound webhooks using <code>X-PP-Signature</code> (HMAC-SHA256 of <code>X-PP-Timestamp + "." + rawBody</code>).</p>
                    </div>
                    <div class="api-wh-controls">
                        <div class="api-wh-input-wrap">
                            <input type="password" id="pp-wh-secret-input" readonly placeholder="<?php echo $allowEdit ? '' : '•••••• (hidden)'; ?>" value="<?php echo $allowEdit ? htmlspecialchars($webhookSecret, ENT_QUOTES, 'UTF-8') : ''; ?>" aria-label="Webhook Signing Secret">
                            <button type="button" class="api-wh-ico-btn" id="pp-wh-secret-toggle" title="Reveal / Hide" aria-label="Toggle visibility">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                            <button type="button" class="api-wh-ico-btn" id="pp-wh-secret-copy" title="Copy secret" aria-label="Copy webhook signing secret">
                                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            </button>
                        </div>
                        <?php if ($allowEdit): ?>
                        <button type="button" class="api-wh-rot" id="pp-wh-secret-rotate">
                            <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
                            <span>Rotate</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon api-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#apiFilterOffcanvas" aria-controls="apiFilterOffcanvas" title="Filter" aria-label="Filter API keys">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="api-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="api-toolbar-left">
                            <?php if ($allowEdit || $allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="api-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search API keys">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="api-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="api-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all API keys"></th>
                                    <th data-column="name">Name</th>
                                    <th data-column="apikey">Api Key</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="api-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="API keys per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="api-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="api-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="api-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="apikey" checked> Api Key</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="api-confirm" class="sms-dialog sms-confirm" aria-labelledby="api-confirm-title">
        <form id="api-confirm-form">
            <header><h3 id="api-confirm-title">Delete API key?</h3></header>
            <div class="sms-dialog-body">
                <p id="api-confirm-description">Are you sure you want to continue?</p>
                <div id="api-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-api-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="api-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="apiFilterOffcanvas" aria-labelledby="apiFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="apiFilterLabel" style="font-size:16px;font-weight:600;">Filter API Keys</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Created From</label>
            <input type="date" class="form-control" id="filter-created-from">
        </div>
        <div class="mb-3">
            <label class="form-label">Created Until</label>
            <input type="date" class="form-control" id="filter-created-until">
        </div>
        <div class="mt-4 d-grid gap-2">
            <button type="button" class="btn btn-primary" id="api-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="api-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade api-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="am-sub">Choose an action to apply to all selected API keys:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="am-list" role="radiogroup">
                    <?php if ($allowEdit): ?>
                    <div class="am-option" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="am-icon green"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <span class="am-opt-body"><span class="am-title">Activate Selected</span></span>
                        <span class="am-check"></span>
                    </div>
                    <div class="am-option" data-bulk-val="inactivated" role="radio" aria-checked="false" tabindex="0">
                        <span class="am-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg></span>
                        <span class="am-opt-body"><span class="am-title">Deactivate Selected</span></span>
                        <span class="am-check"></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($allowDelete): ?>
                    <div class="am-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="am-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <span class="am-opt-body"><span class="am-title">Delete Selected</span></span>
                        <span class="am-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="am-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="am-btn primary" id="api-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade api-modal api-ep-modal" id="modal-apiEndPoint" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="am-head-left">
                    <span class="am-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    </span>
                    <h5 class="modal-title">API Endpoints</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="am-sub">Pass your API key in the <code>mh-profess0rpay-api-key</code> request header when calling these endpoints.</p>
                <div class="api-ep-list">
                    <div class="api-ep-card">
                        <div class="api-ep-top">
                            <div class="api-ep-meta">
                                <span class="api-ep-badge base">BASE</span>
                                <span class="api-ep-title">Base URL</span>
                            </div>
                            <span class="api-ep-hint">Root API endpoint</span>
                        </div>
                        <div class="api-ep-url">
                            <input type="text" value="<?php echo htmlspecialchars($apiBaseUrl, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            <button type="button" class="api-ep-copy" data-copy="<?php echo htmlspecialchars($apiBaseUrl, ENT_QUOTES, 'UTF-8'); ?>" data-label="Base URL" title="Copy Base URL" aria-label="Copy Base URL">
                                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="api-ep-card">
                        <div class="api-ep-top">
                            <div class="api-ep-meta">
                                <span class="api-ep-badge post">POST</span>
                                <span class="api-ep-title">Gateway Checkout</span>
                            </div>
                            <span class="api-ep-hint">Redirects to hosted checkout</span>
                        </div>
                        <div class="api-ep-url">
                            <input type="text" value="<?php echo htmlspecialchars($apiBaseUrl . '/checkout/redirect', ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            <button type="button" class="api-ep-copy" data-copy="<?php echo htmlspecialchars($apiBaseUrl . '/checkout/redirect', ENT_QUOTES, 'UTF-8'); ?>" data-label="Gateway checkout endpoint" title="Copy Gateway Checkout URL" aria-label="Copy Gateway Checkout URL">
                                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="api-ep-card">
                        <div class="api-ep-top">
                            <div class="api-ep-meta">
                                <span class="api-ep-badge post">POST</span>
                                <span class="api-ep-title">Verify Payment</span>
                            </div>
                            <span class="api-ep-hint">Checks payment status</span>
                        </div>
                        <div class="api-ep-url">
                            <input type="text" value="<?php echo htmlspecialchars($apiBaseUrl . '/verify-payment', ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            <button type="button" class="api-ep-copy" data-copy="<?php echo htmlspecialchars($apiBaseUrl . '/verify-payment', ENT_QUOTES, 'UTF-8'); ?>" data-label="Verify payment endpoint" title="Copy Verify Payment URL" aria-label="Copy Verify Payment URL">
                                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="api-ep-card">
                        <div class="api-ep-top">
                            <div class="api-ep-meta">
                                <span class="api-ep-badge post">POST</span>
                                <span class="api-ep-title">Refund Payment</span>
                            </div>
                            <span class="api-ep-hint">Use this to refund payment</span>
                        </div>
                        <div class="api-ep-url">
                            <input type="text" value="<?php echo htmlspecialchars($apiBaseUrl . '/refund-payment', ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            <button type="button" class="api-ep-copy" data-copy="<?php echo htmlspecialchars($apiBaseUrl . '/refund-payment', ENT_QUOTES, 'UTF-8'); ?>" data-label="Refund endpoint" title="Copy Refund Payment URL" aria-label="Copy Refund Payment URL">
                                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="am-btn" data-bs-dismiss="modal" onclick="load_content('API Documentation','<?php echo htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8'); ?>/brand-setting/api-docs','nav-item-api-docs')">
                    <svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                    Read API Docs
                </button>
                <button type="button" class="am-btn primary" data-bs-dismiss="modal">Done</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade api-modal api-form-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="am-head-left">
                    <span class="am-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                    </span>
                    <h5 class="modal-title">New API Key</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="am-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="am-input" name="api-name" placeholder="e.g. Storefront Production">
                    </div>
                    <div class="col-md-6">
                        <label class="am-label">Expire Date</label>
                        <input type="date" class="am-input" name="apiExpiryDate">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="am-label">API Scopes</label>
                    <div class="am-scopes-grid">
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="create_payment" checked>
                            <span class="am-scope-text">Create Payment</span>
                        </label>
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="verify_payment" checked>
                            <span class="am-scope-text">Verify Payment</span>
                        </label>
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="refund_payment" checked>
                            <span class="am-scope-text">Refund Payment</span>
                        </label>
                    </div>
                </div>

                <label class="am-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="api-status" value="active">
                <div class="am-grid-2" role="radiogroup">
                    <div class="am-option is-selected" data-api-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="am-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="am-opt-body">
                            <span class="am-title">Active</span>
                            <span class="am-desc">Can initiate payments</span>
                        </span>
                        <span class="am-check"></span>
                    </div>
                    <div class="am-option is-danger" data-api-status="inactive" role="radio" aria-checked="false" tabindex="0">
                        <span class="am-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="am-opt-body">
                            <span class="am-title">Inactive</span>
                            <span class="am-desc">Blocked from payments</span>
                        </span>
                        <span class="am-check"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="am-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="am-btn primary modal-createItem-btn">Create API Key</button>
            </div>
        </div>
    </div>
</div>

<div class="modal modal-blur fade api-modal api-form-modal" id="modal-editItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="am-head-left">
                    <span class="am-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                    </span>
                    <h5 class="modal-title">Edit API Key</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="api-id">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="am-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="am-input" name="api-name" placeholder="API key name">
                    </div>
                    <div class="col-md-6">
                        <label class="am-label">Expire Date</label>
                        <input type="date" class="am-input" name="apiExpiryDate">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="am-label">API Scopes</label>
                    <div class="am-scopes-grid">
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="create_payment" checked>
                            <span class="am-scope-text">Create Payment</span>
                        </label>
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="verify_payment" checked>
                            <span class="am-scope-text">Verify Payment</span>
                        </label>
                        <label class="am-scope-card">
                            <input type="checkbox" name="api_scopes[]" value="refund_payment" checked>
                            <span class="am-scope-text">Refund Payment</span>
                        </label>
                    </div>
                </div>

                <label class="am-label">Status <span class="text-danger">*</span></label>
                <input type="hidden" name="api-status" value="active">
                <div class="am-grid-2" role="radiogroup">
                    <div class="am-option is-selected" data-api-status="active" role="radio" aria-checked="true" tabindex="0">
                        <span class="am-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span>
                        <span class="am-opt-body">
                            <span class="am-title">Active</span>
                            <span class="am-desc">Can initiate payments</span>
                        </span>
                        <span class="am-check"></span>
                    </div>
                    <div class="am-option is-danger" data-api-status="inactive" role="radio" aria-checked="false" tabindex="0">
                        <span class="am-icon rose"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <span class="am-opt-body">
                            <span class="am-title">Inactive</span>
                            <span class="am-desc">Blocked from payments</span>
                        </span>
                        <span class="am-check"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="am-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="am-btn primary modal-editItem-btn">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var COL_KEY      = 'profess0rpay_api_columns_v1';
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_EDIT = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_DEL  = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '', pendingBulkAction = '';

    $(document).off('.apiPage');

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function getCsrf() { return $('input[name="csrf_token_default"]').val() || ''; }
    function syncCsrf(t) { if (!t) return; document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; }); }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }
    function copyVal(text, label) {
        if (typeof copyContent === 'function') {
            copyContent(text, 'Copied!', (label || 'Value') + ' copied successfully.');
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () { notice('success', 'Copied!', (label || 'Value') + ' copied successfully.'); });
        }
    }

    function readHidden() { try { var p = JSON.parse(localStorage.getItem(COL_KEY) || '{}'); return Array.isArray(p.hidden) ? p.hidden : []; } catch (e) { return []; } }
    function writeHidden(h) { try { localStorage.setItem(COL_KEY, JSON.stringify({ hidden: h })); } catch (e) {} }
    function applyCols() {
        var ws = document.getElementById('api-workspace'); if (!ws) return;
        var h = readHidden();
        ['apikey', 'created', 'status'].forEach(function (c) {
            ws.classList.toggle('api-hide-' + c, h.indexOf(c) !== -1);
            var cb = document.querySelector('#api-columns-menu input[data-col-toggle="' + c + '"]');
            if (cb) cb.checked = h.indexOf(c) === -1;
        });
    }
    function closeColsMenu() { var m = document.getElementById('api-columns-menu'), b = document.getElementById('api-columns-btn'); if (m) m.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }
    function posColsMenu() {
        var b = document.getElementById('api-columns-btn'), m = document.getElementById('api-columns-menu');
        if (!b || !m) return;
        var r = b.getBoundingClientRect(), w = m.offsetWidth || 210;
        m.style.left = Math.min(window.innerWidth - w - 12, Math.max(12, r.right - w)) + 'px';
        m.style.top = (r.bottom + 8) + 'px';
    }
    function updateBadge() {
        var n = 0;
        if (($('#filter-status').val() || '') !== '') n++;
        if (($('#filter-created-from').val() || '') !== '') n++;
        if (($('#filter-created-until').val() || '') !== '') n++;
        var el = document.getElementById('api-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#api-workspace .rowCheckbox');
        var c = document.querySelectorAll('#api-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#api-workspace .select-all');
        var bulk = document.querySelector('#api-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .am-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function setModalStatus(modalEl, val) {
        if (!modalEl) return;
        var st = val === 'inactive' ? 'inactive' : 'active';
        var hidden = modalEl.querySelector('input[name="api-status"]');
        if (hidden) hidden.value = st;
        modalEl.querySelectorAll('.am-option[data-api-status]').forEach(function (opt) {
            var m = opt.getAttribute('data-api-status') === st;
            opt.classList.toggle('is-selected', m);
            opt.setAttribute('aria-checked', m ? 'true' : 'false');
        });
    }
    function resetApiModal(modalId) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        modal.querySelectorAll('input[type="text"], input[type="date"]').forEach(function (i) { i.value = ''; });
        modal.querySelectorAll('input[name="api_scopes[]"]').forEach(function (cb) { cb.checked = true; });
        setModalStatus(modal, 'active');
    }
    function emptyPager() {
        $('#api-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }

    function renderRow(item) {
        var id = esc(item.id);
        var name = String(item.name || '').trim() || 'API Key';
        var apiKey = String(item.api_key || '');
        var st = String(item.status || '').toLowerCase();
        var isActive = (st === 'active');
        var click = allowEdit ? ' class="api-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';

        var acts = '';
        if (allowEdit) acts += '<button type="button" class="sms-link api-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
        if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link api-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';

        var switchHtml = '<label class="api-switch' + (allowEdit ? '' : ' is-disabled') + '" title="' + (isActive ? 'Active' : 'Inactive') + '">' +
            '<input type="checkbox" class="api-status-toggle" data-id="' + id + '"' + (isActive ? ' checked' : '') + (allowEdit ? '' : ' disabled') + ' aria-label="Toggle API key status">' +
            '<span class="api-switch-track"></span></label>';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select API key"></td>' +
            '<td data-column="name"' + click + '><div class="api-name-wrap"><span class="api-key-tile"><svg viewBox="0 0 24 24"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg></span><span class="api-name-text">' + esc(name) + '</span></div></td>' +
            '<td data-column="apikey"><div class="api-key-box"><input type="text" value="' + esc(apiKey) + '" readonly aria-label="API key"><button type="button" class="api-key-copy" data-copy="' + esc(apiKey) + '" data-label="API Key" title="Copy API Key" aria-label="Copy API Key"><svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg></button></div></td>' +
            '<td data-column="created"' + click + '><span class="api-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status">' + switchHtml + '</td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#api-workspace .table-data-list');
        tbody.html('<tr><td colspan="6" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'api-list', csrf_token: getCsrf(),
                search_input: $('#api-workspace .search_input').val() || '',
                show_limit: $('#api-workspace .show_limit').val(),
                page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#api-summary').html(res.datatableInfo || '');
                    $('#api-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="6"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg><strong>' + esc((res && res.title) || 'No API keys found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Create an API key or adjust your filters.') + '</p></div></td></tr>');
                    $('#api-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="6"><div class="sms-empty"><strong>Unable to load API keys</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }

    function openConfirm(mode, id, bulkAction) {
        pendingMode = mode; pendingId = id || ''; pendingBulkAction = bulkAction || '';
        var d = document.getElementById('api-confirm'); if (!d) return;
        var $sub = $('#api-confirm-submit');
        $sub.removeClass('danger primary').prop('disabled', false);
        if (mode === 'bulk') {
            if (bulkAction === 'activated') {
                $('#api-confirm-title').text('Activate selected API keys?');
                $('#api-confirm-description').text('All selected API keys will be enabled for payment requests.');
                $sub.addClass('primary').text('Activate');
            } else if (bulkAction === 'inactivated') {
                $('#api-confirm-title').text('Deactivate selected API keys?');
                $('#api-confirm-description').text('All selected API keys will be disabled and blocked from initiating payments.');
                $sub.addClass('danger').text('Deactivate');
            } else {
                $('#api-confirm-title').text('Delete selected API keys?');
                $('#api-confirm-description').text('Permanently delete all selected API keys? Integrations using them will stop working.');
                $sub.addClass('danger').text('Delete');
            }
        } else {
            $('#api-confirm-title').text('Delete API key?');
            $('#api-confirm-description').text('Permanently delete this API key? This cannot be undone.');
            $sub.addClass('danger').text('Delete');
        }
        $('#api-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() { var d = document.getElementById('api-confirm'); if (d && d.open) d.close(); pendingMode = ''; pendingId = ''; pendingBulkAction = ''; }

    function openEditModel(itemID) {
        var spinner = document.querySelector('.global-loaderSpinner');
        if (spinner) spinner.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'api-info-byID', csrf_token: getCsrf(), ItemID: itemID },
            success: function (res) {
                if (spinner) spinner.innerHTML = '';
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    var modal = document.getElementById('modal-editItem');
                    modal.querySelector('input[name="api-id"]').value = itemID || '';
                    modal.querySelector('input[name="api-name"]').value = res.name || '';
                    modal.querySelector('input[name="apiExpiryDate"]').value = res.expired_date || '';
                    setModalStatus(modal, res.astatus);
                    var scopes = Array.isArray(res.api_scopes) ? res.api_scopes : [];
                    modal.querySelectorAll('input[name="api_scopes[]"]').forEach(function (cb) {
                        cb.checked = scopes.indexOf(cb.value) !== -1;
                    });
                    $('#modal-editItem').modal('show');
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () {
                if (spinner) spinner.innerHTML = '';
                notice('error');
            }
        });
    }

    $(document).on('input.apiPage search.apiPage', '#api-workspace .search_input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260); });
    $(document).on('change.apiPage', '#api-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.apiPage', '#api-pagination button[data-page]', function () { var p = $(this).data('page'); if (p) load_data_list(p); });
    $(document).on('click.apiPage', '#api-apply-filters', function () { load_data_list(1); });
    $(document).on('click.apiPage', '#api-reset-filters', function () { $('.filter-tab-data input').val(''); $('.filter-tab-data select').prop('selectedIndex', 0); load_data_list(1); });
    $(document).on('change.apiPage', '#api-workspace .select-all', function () { var c = this.checked; document.querySelectorAll('#api-workspace .rowCheckbox').forEach(function (cb) { cb.checked = c; }); updateSelection(); });
    $(document).on('change.apiPage', '#api-workspace .rowCheckbox', updateSelection);

    $(document).on('click.apiPage', '#api-workspace .api-key-copy, #modal-apiEndPoint .api-ep-copy', function () {
        copyVal(this.getAttribute('data-copy') || '', this.getAttribute('data-label') || 'Value');
    });
    $(document).on('click.apiPage', '#api-workspace .api-open-edit', function () { openEditModel(this.getAttribute('data-id')); });
    $(document).on('click.apiPage', '#api-workspace .api-delete-btn', function () { openConfirm('delete', this.getAttribute('data-id')); });
    $(document).on('click.apiPage', '[data-action="close-api-confirm"]', closeConfirm);

    $(document).on('change.apiPage', '#api-workspace .api-status-toggle', function () {
        var el = this, id = el.getAttribute('data-id'), nextActive = el.checked;
        var wrap = el.closest('.api-switch');
        el.disabled = true;
        if (wrap) wrap.classList.add('is-disabled');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'api-bulk-action', csrf_token: getCsrf(), actionID: nextActive ? 'activated' : 'inactivated', selected_ids: JSON.stringify([id]) },
            success: function (res) {
                el.disabled = false;
                if (wrap) { wrap.classList.remove('is-disabled'); wrap.title = nextActive ? 'Active' : 'Inactive'; }
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { notice('success', res.title, res.message); }
                else { el.checked = !nextActive; if (wrap) wrap.title = el.checked ? 'Active' : 'Inactive'; notice('error', res && res.title, res && res.message); }
            },
            error: function () {
                el.disabled = false;
                el.checked = !nextActive;
                if (wrap) { wrap.classList.remove('is-disabled'); wrap.title = el.checked ? 'Active' : 'Inactive'; }
                notice('error');
            }
        });
    });

    $(document).on('click.apiPage', '#api-columns-btn', function (e) {
        e.stopPropagation();
        var m = document.getElementById('api-columns-menu'); if (!m) return;
        if (m.hidden) { m.hidden = false; this.setAttribute('aria-expanded', 'true'); posColsMenu(); } else { closeColsMenu(); }
    });
    $(document).on('click.apiPage', '#api-columns-menu', function (e) { e.stopPropagation(); });
    $(document).on('change.apiPage', '#api-columns-menu input[data-col-toggle]', function () {
        var c = this.getAttribute('data-col-toggle');
        var h = readHidden().filter(function (x) { return x !== c; });
        if (!this.checked) h.push(c);
        writeHidden(h); applyCols();
    });
    $(document).on('click.apiPage', '#api-columns-reset', function () { writeHidden([]); applyCols(); });
    $(document).on('click.apiPage', function (e) {
        var m = document.getElementById('api-columns-menu'), b = document.getElementById('api-columns-btn');
        if (m && !m.hidden && !m.contains(e.target) && (!b || !b.contains(e.target))) closeColsMenu();
        var d = document.getElementById('api-confirm');
        if (d && d.open && e.target === d) closeConfirm();
    });
    $(document).on('keydown.apiPage', function (e) { if (e.key === 'Escape') closeColsMenu(); });

    $(document).on('click.apiPage', '#model-bulkAction .am-option', function () { setBulk(this.getAttribute('data-bulk-val')); });
    $(document).on('click.apiPage', '.api-form-modal .am-option[data-api-status]', function () { setModalStatus(this.closest('.modal'), this.getAttribute('data-api-status')); });
    $(document).on('keydown.apiPage', '.api-modal .am-option', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });
    $(document).on('click.apiPage', '#api-bulk-confirm', function () {
        var act = $('#model-bulkActionID').val();
        if (!act) { notice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '', act);
    });

    $(document).on('submit.apiPage', '#api-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#api-confirm-error'), $btn = $('#api-confirm-submit'), origText = $btn.text();
        $err.prop('hidden', true); $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'api-bulk-action', csrf_token: getCsrf(), actionID: pendingBulkAction, selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#api-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'api-delete', csrf_token: getCsrf(), ItemID: pendingId };
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: payload, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { closeConfirm(); setBulk(''); notice('success', res.title, res.message); load_data_list(1); }
                else { $err.text((res && res.message) || 'Action failed.').prop('hidden', false); $btn.prop('disabled', false).text(origText); }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text(origText); }
        });
    });

    $(document).on('click.apiPage', '.modal-createItem-btn', function () {
        var modal = document.getElementById('modal-createItem');
        var api_name = modal.querySelector('input[name="api-name"]').value.trim();
        var apiExpiryDate = modal.querySelector('input[name="apiExpiryDate"]').value;
        var scopes = Array.from(modal.querySelectorAll('input[name="api_scopes[]"]:checked')).map(function (el) { return el.value; });
        var api_status = modal.querySelector('input[name="api-status"]').value;

        if (!api_name || !api_status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Creating...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'api-create', csrf_token: getCsrf(), api_name: api_name, apiExpiryDate: apiExpiryDate, scopes: scopes, api_status: api_status },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-createItem').modal('hide');
                    resetApiModal('modal-createItem');
                    notice('success', res.title, res.message);
                    load_data_list(1);
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    $(document).on('click.apiPage', '.modal-editItem-btn', function () {
        var modal = document.getElementById('modal-editItem');
        var api_id = modal.querySelector('input[name="api-id"]').value;
        var api_name = modal.querySelector('input[name="api-name"]').value.trim();
        var apiExpiryDate = modal.querySelector('input[name="apiExpiryDate"]').value;
        var scopes = Array.from(modal.querySelectorAll('input[name="api_scopes[]"]:checked')).map(function (el) { return el.value; });
        var api_status = modal.querySelector('input[name="api-status"]').value;

        if (!api_name || !api_status) {
            notice('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.');
            return;
        }
        var $btn = $(this), orig = $btn.text();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'api-edit', csrf_token: getCsrf(), api_id: api_id, api_name: api_name, apiExpiryDate: apiExpiryDate, scopes: scopes, api_status: api_status },
            success: function (res) {
                $btn.prop('disabled', false).text(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-editItem').modal('hide');
                    notice('success', res.title, res.message);
                    load_data_list(currentPage);
                } else {
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { $btn.prop('disabled', false).text(orig); notice('error'); }
        });
    });

    // Webhook Signing Secret controls (Reveal, Copy, 2-click Rotate)
    (function () {
        var inp = document.getElementById('pp-wh-secret-input');
        var tog = document.getElementById('pp-wh-secret-toggle');
        var cpy = document.getElementById('pp-wh-secret-copy');
        var rot = document.getElementById('pp-wh-secret-rotate');
        if (tog && inp) {
            tog.addEventListener('click', function () {
                inp.type = (inp.type === 'password') ? 'text' : 'password';
            });
        }
        if (cpy && inp) {
            cpy.addEventListener('click', function () {
                var val = inp.value || '';
                if (!val) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val).then(function () {
                        notice('success', 'Copied', 'Webhook signing secret copied to clipboard.');
                    });
                } else {
                    var origType = inp.type; inp.type = 'text'; inp.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    inp.type = origType;
                    notice('success', 'Copied', 'Webhook signing secret copied to clipboard.');
                }
            });
        }
        if (rot && inp) {
            var rotTimer = null;
            rot.addEventListener('click', function () {
                var span = rot.querySelector('span');
                if (!rot.classList.contains('is-confirm')) {
                    rot.classList.add('is-confirm');
                    if (span) span.textContent = 'Confirm?';
                    clearTimeout(rotTimer);
                    rotTimer = setTimeout(function () {
                        rot.classList.remove('is-confirm');
                        if (span) span.textContent = 'Rotate';
                    }, 3500);
                    return;
                }
                clearTimeout(rotTimer);
                rot.classList.remove('is-confirm');
                rot.disabled = true;
                if (span) span.textContent = 'Rotating...';
                $.ajax({
                    type: 'POST', url: ENDPOINT_URL, dataType: 'json',
                    data: { action: 'brand-rotate-webhook-secret', csrf_token: getCsrf() },
                    success: function (res) {
                        rot.disabled = false;
                        if (span) span.textContent = 'Rotate';
                        syncCsrf(res && res.csrf_token);
                        if (res && res.status === 'true' && res.secret) {
                            inp.value = res.secret;
                            inp.type = 'text';
                            notice('success', res.title || 'Secret Rotated', res.message || 'New webhook signing secret generated.');
                        } else {
                            notice('error', res && res.title, res && res.message);
                        }
                    },
                    error: function () {
                        rot.disabled = false;
                        if (span) span.textContent = 'Rotate';
                        notice('error');
                    }
                });
            });
        }
    })();

    window.load_data_list = load_data_list;
    window.openEditModel = openEditModel;
    window.deleteItem = function (id) { openConfirm('delete', id); };

    applyCols();
    load_data_list(1);
})(jQuery);
</script>
