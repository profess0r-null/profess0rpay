<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $plPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $plUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($plPermData, 'payment_link', $plUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowCreate = hasPermission($plPermData, 'payment_link', 'create', $plUserRole);
    $allowEdit   = hasPermission($plPermData, 'payment_link', 'edit',   $plUserRole);
    $allowDelete = hasPermission($plPermData, 'payment_link', 'delete', $plUserRole);

    $brandId          = $global_response_brand['response'][0]['brand_id'];
    $defaultLinkCode  = pp_get_default_payment_link_code($brandId);
    $defaultLinkUrl   = $site_url . $path_payment_link . '/default/' . $defaultLinkCode;
    $currentDefLogo   = get_env('payment-link-default-logo', $brandId);
    $hasCustomDefLogo = (!empty($currentDefLogo) && $currentDefLogo !== '--');
    $brandLogoRaw     = trim((string)($global_response_brand['response'][0]['logo'] ?? ''));
    $fallbackLogo     = ($brandLogoRaw !== '' && $brandLogoRaw !== '--') ? $brandLogoRaw : $professorpay_logo_light;
    $defaultCurrency  = get_env('payment-link-default-currency', $brandId);
    $activeCurrency   = (empty($defaultCurrency) || $defaultCurrency === '--') ? $global_brand_currency_code : $defaultCurrency;
    $defCollectName   = get_env('payment-link-default-collect-name', $brandId) === '1';
    $defCollectEmail  = get_env('payment-link-default-collect-email', $brandId) === '1';
    $defCollectPhone  = get_env('payment-link-default-collect-phone', $brandId) === '1';
    $defLinkActive    = (get_env('payment-link-default-status', $brandId, 'active') !== 'inactive');
    $currenciesRes    = json_decode(getData($db_prefix . 'currency', 'WHERE brand_id ="' . $brandId . '" ORDER BY 1 DESC'), true);
    $currencies       = (!empty($currenciesRes['status']) && !empty($currenciesRes['response'])) ? $currenciesRes['response'] : [];
?>

<style>
<?php
$plStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#pl-workspace', '#pl-summary', '#pl-pagination', '#pl-filter-count'],
    $plStyles
);
?>
#pl-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#pl-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
.pl-head-btns{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pl-hbtn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 14px;border-radius:8px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
.pl-hbtn:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #09090b)}
.pl-hbtn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pl-hbtn.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #b45309)}
.pl-hbtn.amber:hover{background:var(--pp-dark-amber-bg, #fef3c7);border-color:var(--pp-dark-amber-line, #fcd34d);color:var(--pp-dark-amber, #92400e)}
.pl-hbtn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 3px rgba(37,99,235,.28)}
.pl-hbtn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}

#pl-workspace .sms-panel{width:100%;flex:1 1 auto}
#pl-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#pl-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#pl-workspace .pl-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#pl-workspace .pl-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#pl-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#pl-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
#pl-workspace .pl-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#pl-workspace #pl-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#pl-workspace #pl-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#pl-workspace table{width:100%;margin:0;min-width:0}
#pl-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#pl-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#pl-workspace table tbody tr{height:auto}
#pl-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#pl-workspace .sms-action-cell{padding-right:18px!important}
#pl-workspace .sms-search input{box-shadow:none}
#pl-workspace .pl-prod-wrap{display:flex;align-items:center;gap:10px;min-width:160px}
#pl-workspace .pl-icon-tile{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#pl-workspace .pl-icon-tile svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#pl-workspace .pl-prod-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#pl-workspace .pl-prod-sub{font-size:13px;color:var(--tblr-secondary,#667382);line-height:1.35;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#pl-workspace .pl-qty-badge{display:inline-flex;align-items:center;padding:2px 9px;border-radius:6px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-ink, #27272a);font-size:13px;font-weight:600}
#pl-workspace .pl-qty-badge.unlimited{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#pl-workspace .pl-amt{font-size:15px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
#pl-workspace .pl-date{font-size:14px;color:var(--tblr-secondary,#667382)}
#pl-workspace .pl-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:13px;font-weight:600;border:1px solid transparent}
#pl-workspace .pl-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#pl-workspace .pl-status.active{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#pl-workspace .pl-status.inactive{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#pl-workspace .pl-switch{position:relative;display:inline-flex;align-items:center;cursor:pointer;margin:0;vertical-align:middle}
#pl-workspace .pl-switch.is-disabled{opacity:.55;cursor:not-allowed}
#pl-workspace .pl-switch input{position:absolute;opacity:0;width:0;height:0}
#pl-workspace .pl-switch-track{position:relative;width:40px;height:22px;border-radius:9999px;background:#d4d4d8;transition:background .18s ease,box-shadow .18s ease}
#pl-workspace .pl-switch-track::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:var(--pp-dark-surface, #fff);box-shadow:0 1px 2px rgba(0,0,0,.18);transition:transform .18s ease}
#pl-workspace .pl-switch input:checked + .pl-switch-track{background:#2563eb}
#pl-workspace .pl-switch input:checked + .pl-switch-track::after{transform:translateX(18px)}
#pl-workspace .pl-switch input:focus-visible + .pl-switch-track{box-shadow:0 0 0 3px rgba(37,99,235,.2)}
[data-bs-theme="dark"] #pl-workspace .pl-switch-track{background:#3f3f46}
#pl-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#pl-workspace .sms-inline-actions .sms-link{font-size:14px}
#pl-workspace .sms-columns-menu{z-index:1060}
#pl-workspace .sms-footer{border-radius:0 0 12px 12px}
#pl-workspace #pl-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#pl-workspace #pl-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#pl-workspace #pl-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#pl-workspace #pl-pagination .disabled{opacity:.55;pointer-events:none}
#pl-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#pl-workspace.pl-hide-quantity [data-column="quantity"],
#pl-workspace.pl-hide-created [data-column="created"],
#pl-workspace.pl-hide-status [data-column="status"]{display:none}

/* Shared Modals (Bulk, Status, Default Link) */
.pl-modal .modal-dialog{max-width:460px}
.pl-modal.pl-default-modal .modal-dialog{max-width:500px}
.pl-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.pl-modal .modal-header{padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);display:flex;align-items:center;justify-content:space-between;gap:12px}
.pl-modal .plm-head-left{display:flex;align-items:center;gap:11px}
.pl-modal .plm-head-icon{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
.pl-modal .plm-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.pl-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.pl-modal .modal-body{padding:18px 22px;background:var(--pp-dark-surface, #fff)}
.pl-modal .modal-footer{padding:13px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:flex-end;gap:10px}
.pl-modal .plm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 15px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
.pl-modal .plm-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
.pl-modal .plm-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pl-modal .plm-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
.pl-modal .plm-btn.primary:hover{background:#1d4ed8}
.pl-modal .plm-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
.pl-modal .plm-btn.soft-danger{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626);height:32px;padding:0 10px;font-size:12.5px}
.pl-modal .plm-btn.soft-danger:hover{background:#ffe4e6}
.pl-modal .plm-label{display:block;font-size:13px;font-weight:600;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
.pl-modal .plm-sub{margin:0 0 12px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
.pl-modal .plm-list{display:flex;flex-direction:column;gap:8px}
.pl-modal .plm-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #fff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
.pl-modal .plm-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
.pl-modal .plm-option.is-selected{border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.pl-modal .plm-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
.pl-modal .plm-opt-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
.pl-modal .plm-opt-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pl-modal .plm-opt-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
.pl-modal .plm-opt-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
.pl-modal .plm-opt-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
.pl-modal .plm-opt-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);flex:1}
.pl-modal .plm-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #fff);flex:none}
.pl-modal .plm-option.is-selected .plm-check{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3px #fff}
.pl-modal .plm-option.is-selected.is-danger .plm-check{border-color:#dc2626;background:#dc2626}

/* Default Link Modal specifics (2-column modern Cobalt layout) */
#modal-createItem{--tblr-modal-width:760px}
#modal-createItem .modal-dialog{max-width:760px !important;width:calc(100% - 24px)}
.pl-default-modal .modal-header{padding:16px 22px}
.pl-default-modal .plm-head-text{display:flex;flex-direction:column;gap:1px}
.pl-default-modal .plm-head-sub{font-size:12px;color:var(--pp-dark-muted, #71717a);font-weight:400}
.pl-default-modal .modal-body{padding:20px 22px}
.pl-def-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,.75fr);gap:20px;align-items:stretch}
.pl-def-col{min-width:0;display:flex;flex-direction:column;gap:14px}
.pl-def-col .mb-3{margin-bottom:0 !important}
.pl-logo-card{display:flex;align-items:center;gap:13px;padding:12px 14px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:11px;background:var(--pp-dark-soft, #fafafa)}
.pl-logo-thumb{width:52px;height:52px;border-radius:10px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);display:flex;align-items:center;justify-content:center;padding:5px;flex:none;overflow:hidden}
.pl-logo-thumb img{max-width:100%;max-height:100%;object-fit:contain}
.pl-logo-info{flex:1;min-width:0}
.pl-logo-actions{display:flex;align-items:center;gap:8px;flex-wrap:nowrap;margin-top:7px}
.pl-file-hidden{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
.pl-url-bar{margin-top:16px;padding-top:16px;border-top:1px solid var(--pp-dark-line, #e4e4e7)}
.pl-url-box{display:flex;align-items:center;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-soft, #f8fafc);padding:0 12px;height:40px;margin-bottom:10px}
.pl-url-box input{border:0;background:transparent;width:100%;font-size:12.5px;color:var(--pp-dark-ink, #18181b);outline:none;font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
.pl-url-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pl-url-act{height:34px;padding:0 12px;border-radius:9px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:12.5px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s,color .15s}
.pl-url-act svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.pl-url-act:hover{background:var(--pp-dark-soft, #f8fafc);border-color:var(--pp-dark-line-strong, #cbd5e1);color:var(--pp-dark-ink, #09090b);text-decoration:none}
.pl-url-act.is-primary{background:#2563eb;border-color:#2563eb;color:#fff}
.pl-url-act.is-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.pl-url-act.is-wa{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
.pl-url-act.is-wa:hover{background:#d1fae5;border-color:#86efac;color:#065f46}
.pl-url-act.is-regen{margin-left:auto;color:var(--pp-dark-muted, #64748b);background:transparent}
.pl-url-act.is-regen:hover{color:#dc2626;border-color:#fecaca;background:#fef2f2}
.pl-qr-panel{padding:20px 18px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;background:var(--pp-dark-soft, #fafafa);text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;height:100%;transition:opacity .2s ease}
.pl-qr-panel.is-paused{opacity:.68}
.pl-qr-panel.is-paused .pl-qr-badge{background:#fffbeb;color:#b45309}
.pl-qr-panel.is-paused .pl-qr-badge span.dot{background:#f59e0b}
.pl-status-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;margin-bottom:16px;border-radius:11px;border:1px solid #bbf7d0;background:#ecfdf5;transition:background .18s ease,border-color .18s ease}
.pl-status-bar.is-paused{border-color:#fde68a;background:#fffbeb}
.pl-status-left{display:flex;align-items:center;gap:10px;min-width:0}
.pl-status-dot{width:9px;height:9px;border-radius:999px;background:#10b981;flex:none;box-shadow:0 0 0 3px rgba(16,185,129,.18)}
.pl-status-bar.is-paused .pl-status-dot{background:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.18)}
.pl-status-title{font-size:13px;font-weight:700;color:#065f46;line-height:1.25}
.pl-status-bar.is-paused .pl-status-title{color:#92400e}
.pl-status-desc{font-size:11.5px;color:#047857;opacity:.88;margin-top:1px}
.pl-status-bar.is-paused .pl-status-desc{color:#b45309}
.pl-status-bar .form-check-input{width:40px;height:22px;margin:0;cursor:pointer;background-color:#cbd5e1;border-color:#cbd5e1}
.pl-status-bar .form-check-input:checked{background-color:#10b981;border-color:#10b981}
[data-bs-theme="dark"] .pl-status-bar{background:rgba(16,185,129,.12);border-color:rgba(16,185,129,.3)}
[data-bs-theme="dark"] .pl-status-bar.is-paused{background:rgba(245,158,11,.12);border-color:rgba(245,158,11,.3)}
[data-bs-theme="dark"] .pl-status-title{color:#34d399}
[data-bs-theme="dark"] .pl-status-desc{color:#6ee7b7}
[data-bs-theme="dark"] .pl-status-bar.is-paused .pl-status-title{color:#fbbf24}
[data-bs-theme="dark"] .pl-status-bar.is-paused .pl-status-desc{color:#fde68a}
.pl-qr-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;background:var(--pp-dark-blue-bg, #eff6ff);color:#2563eb;font-size:11.5px;font-weight:600;letter-spacing:.01em}
.pl-qr-badge span.dot{width:6px;height:6px;border-radius:50%;background:#10b981}
.pl-qr-frame{position:relative;display:inline-flex;align-items:center;justify-content:center;padding:12px;border-radius:14px;background:#fff;border:1px solid var(--pp-dark-line, #e4e4e7);box-shadow:0 4px 14px rgba(15,23,42,.05)}
.pl-qr-center-logo{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:38px;height:38px;border-radius:9px;background:#fff;padding:4px;border:2px solid #fff;box-shadow:0 2px 8px rgba(15,23,42,.16);display:flex;align-items:center;justify-content:center;pointer-events:none}
.pl-qr-center-logo img{width:100%;height:100%;object-fit:contain;border-radius:6px;display:block}
.pl-qr-caption{margin:0;font-size:12.5px;color:var(--pp-dark-muted, #71717a)}
.pl-qr-btns{display:grid;grid-template-columns:1fr 1fr;gap:8px;width:100%;margin-top:2px}
.pl-qr-btns .plm-btn{width:100%;height:35px;padding:0 10px;font-size:12.5px}
.pl-fields-card{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:11px;background:var(--pp-dark-soft, #fafafa);overflow:hidden}
.pl-field-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;cursor:pointer;user-select:none;transition:background .15s}
.pl-field-row+.pl-field-row{border-top:1px solid var(--pp-dark-line, #e4e4e7)}
.pl-field-row:hover{background:var(--pp-dark-surface, #fff)}
.pl-field-left{display:flex;align-items:center;gap:10px;min-width:0}
.pl-field-right{display:inline-flex;align-items:center;gap:9px;flex:none}
.pl-field-tag{font-size:10.5px;font-weight:600;padding:2px 7px;border-radius:999px;background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0;transition:all .15s}
.pl-field-tag.is-req{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
.pl-field-ico{width:32px;height:32px;border-radius:8px;background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #52525b);display:inline-flex;align-items:center;justify-content:center;flex:none}
.pl-field-ico svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.pl-field-meta{min-width:0}
.pl-field-name{font-size:13.5px;font-weight:600;color:var(--pp-dark-ink, #18181b);line-height:1.25}
.pl-field-desc{font-size:12px;color:var(--pp-dark-muted, #71717a);margin-top:1px}
.pl-field-row .form-check-input{width:38px;height:21px;margin:0;cursor:pointer;flex:none;background-color:#cbd5e1;border-color:#cbd5e1}
.pl-field-row .form-check-input:checked{background-color:#2563eb;border-color:#2563eb}
.pl-default-modal .modal-footer{justify-content:space-between;align-items:center}
.pl-autosave-hint{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--pp-dark-muted, #71717a);transition:color .15s}
.pl-autosave-hint svg{width:14px;height:14px;color:#10b981;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.pl-autosave-hint.is-saving{color:#2563eb}

@media (max-width: 767px) {
    #modal-createItem .modal-dialog{max-width:calc(100% - 20px) !important;margin:10px auto}
    #modal-createItem .modal-body{display:flex;flex-direction:column}
    #modal-createItem .pl-url-bar{order:1;margin-top:0 !important;margin-bottom:16px;padding-top:0 !important;border-top:0 !important}
    #modal-createItem .pl-def-grid{order:2;grid-template-columns:1fr;gap:16px}
    .pl-head-btns{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;width:100%}
    .pl-head-btns .global-loaderSpinner:empty{display:none}
    .pl-head-btns .pl-hbtn{width:100%;justify-content:center;font-size:13px;padding:0 10px}
    .pl-head-btns .pl-hbtn.primary{grid-column:1 / -1}
    .pl-url-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
    .pl-url-act{width:100%;margin-left:0 !important}
}

[data-bs-theme="dark"] #pl-workspace table th{background:#18181b;color:#f4f4f5}
[data-bs-theme="dark"] .pl-modal .modal-content,[data-bs-theme="dark"] .pl-modal .modal-header,[data-bs-theme="dark"] .pl-modal .modal-body,[data-bs-theme="dark"] .pl-modal .plm-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] .pl-modal .modal-title,[data-bs-theme="dark"] .pl-modal .plm-opt-title,[data-bs-theme="dark"] .pl-modal .plm-label,[data-bs-theme="dark"] .pl-field-name{color:#f4f4f5}
[data-bs-theme="dark"] .pl-modal .modal-footer,[data-bs-theme="dark"] .pl-logo-card,[data-bs-theme="dark"] .pl-qr-panel,[data-bs-theme="dark"] .pl-fields-card{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .pl-field-ico,[data-bs-theme="dark"] .pl-url-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .pl-url-act{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .pl-url-act.is-primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .pl-url-act.is-wa{background:rgba(16,185,129,.14);border-color:rgba(16,185,129,.3);color:#34d399}
[data-bs-theme="dark"] .pl-url-act.is-regen{background:transparent;color:#a1a1aa}
[data-bs-theme="dark"] .pl-field-tag{background:#27272a;border-color:#3f3f46;color:#a1a1aa}
[data-bs-theme="dark"] .pl-field-tag.is-req{background:rgba(37,99,235,.18);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] .pl-field-row+.pl-field-row,[data-bs-theme="dark"] .pl-url-bar{border-color:#27272a}
[data-bs-theme="dark"] .pl-field-row:hover{background:#18181b}
[data-bs-theme="dark"] .pl-field-row .form-check-input{background-color:#3f3f46;border-color:#3f3f46}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Payment Link</div>
                <h2 class="page-title">Payment Link</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="pl-head-btns">
                    <span class="global-loaderSpinner"></span>
                    <button type="button" class="pl-hbtn" data-bs-target="#modal-createItem" data-bs-toggle="modal" title="Your permanent reusable store payment link &amp; QR code">
                        <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        Default Link
                    </button>
                    <?php if ($allowCreate): ?>
                    <button type="button" class="pl-hbtn amber" onclick="load_content('Create Temp Link','<?php echo $site_url.$path_admin ?>/payment-link/create?type=temp','nav-item-payment-link')" title="Create a one-time or expiring link for a single customer payment">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Create Temp Link
                    </button>
                    <button type="button" class="pl-hbtn primary" onclick="load_content('Create Payment Link','<?php echo $site_url.$path_admin ?>/payment-link/create','nav-item-payment-link')" title="Create a custom reusable link for a product, service, or fixed amount">
                        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        Create Payment Link
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="pl-workspace">
    <div class="container-xl">
        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">
                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon pl-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#plFilterOffcanvas" aria-controls="plFilterOffcanvas" title="Filter" aria-label="Filter payment links">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="pl-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="pl-toolbar-left">
                            <?php if ($allowEdit || $allowDelete): ?>
                            <button type="button" class="btn bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                            <?php endif; ?>
                        </div>
                        <div class="pl-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search payment links">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="pl-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="pl-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all payment links"></th>
                                    <th data-column="product">Product</th>
                                    <th data-column="quantity">Quantity</th>
                                    <th data-column="amount">Amount</th>
                                    <th data-column="created">Created Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list"></tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="pl-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Payment links per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="pl-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="pl-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="pl-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="quantity" checked> Quantity</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="created" checked> Created Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="pl-confirm" class="sms-dialog sms-confirm" aria-labelledby="pl-confirm-title">
        <form id="pl-confirm-form">
            <header><h3 id="pl-confirm-title">Delete payment link?</h3></header>
            <div class="sms-dialog-body">
                <p id="pl-confirm-description">Are you sure you want to continue?</p>
                <div id="pl-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-pl-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="pl-confirm-submit">Delete</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="plFilterOffcanvas" aria-labelledby="plFilterLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="plFilterLabel" style="font-size:16px;font-weight:600;">Filter Payment Links</h2>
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
            <button type="button" class="btn btn-primary" id="pl-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="pl-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal modal-blur fade pl-modal pl-default-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="plm-head-left">
                    <span class="plm-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    </span>
                    <div class="plm-head-text">
                        <h5 class="modal-title">Default Payment Link</h5>
                        <span class="plm-head-sub">Configure branding, customer fields, and shareable QR code</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="pl-status-bar<?= $defLinkActive ? '' : ' is-paused' ?>" id="pl-def-status-bar" for="def-link-status">
                    <span class="pl-status-left">
                        <span class="pl-status-dot"></span>
                        <span>
                            <span class="pl-status-title d-block" id="pl-def-status-title"><?= $defLinkActive ? 'Default Payment Link is Active' : 'Default Payment Link is Paused' ?></span>
                            <span class="pl-status-desc d-block" id="pl-def-status-desc"><?= $defLinkActive ? 'Customers can open this link or scan the QR code to pay.' : 'Temporarily disabled — customers cannot open or pay via this link.' ?></span>
                        </span>
                    </span>
                    <span class="form-check form-switch m-0 p-0">
                        <input class="form-check-input" type="checkbox" id="def-link-status" <?= $defLinkActive ? 'checked' : '' ?> onchange="DefaultchangeStatus()">
                    </span>
                </label>

                <div class="pl-url-bar" style="margin-top:0;margin-bottom:18px;padding-top:0;padding-bottom:16px;border-top:0;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);">
                    <label class="plm-label">Shareable Payment Link</label>
                    <div class="pl-url-box">
                        <input type="text" class="DefaultPaymentLink" readonly onclick="this.select()" value="<?php echo htmlspecialchars($defaultLinkUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="pl-url-actions">
                        <button type="button" class="pl-url-act is-primary" onclick="copyDefaultPaymentLink()" title="Copy Payment Link" aria-label="Copy Payment Link">
                            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            <span>Copy Link</span>
                        </button>
                        <button type="button" class="pl-url-act is-wa" onclick="shareDefaultPaymentWhatsApp()" title="Share on WhatsApp" aria-label="Share on WhatsApp">
                            <svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                            <span>WhatsApp</span>
                        </button>
                        <a id="def-url-open" href="<?php echo htmlspecialchars($defaultLinkUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="pl-url-act" title="Open Payment Link" aria-label="Open Payment Link">
                            <svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            <span>Open</span>
                        </a>
                        <?php if ($allowEdit): ?>
                        <button type="button" class="pl-url-act is-regen" id="def-url-regen" onclick="regenerateDefaultPaymentLink()" title="Generate a new random link code (invalidates old QR)" aria-label="Regenerate URL">
                            <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
                            <span>Regenerate</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pl-def-grid">

                    <div class="pl-def-col">
                        <div>
                            <label class="plm-label">Default Link Logo</label>
                            <div class="pl-logo-card">
                                <div class="pl-logo-thumb">
                                    <img id="default-logo-img" src="<?php echo htmlspecialchars($hasCustomDefLogo ? $currentDefLogo : $fallbackLogo, ENT_QUOTES, 'UTF-8'); ?>" data-fallback="<?php echo htmlspecialchars($fallbackLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="Default Logo">
                                </div>
                                <div class="pl-logo-info">
                                    <div style="font-size:12px;color:var(--pp-dark-muted, #71717a);">Leave empty to use primary brand logo (Max 2 MB).</div>
                                    <div class="pl-logo-actions">
                                        <label for="default_link_logo" class="plm-btn" style="height:30px;padding:0 10px;font-size:12px;margin:0;">
                                            <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                            Upload Logo
                                        </label>
                                        <input type="file" class="pl-file-hidden" id="default_link_logo" name="default_link_logo" accept="image/*" onchange="DefaultchangeLogo(this)">
                                        <button type="button" id="default-logo-remove-btn" class="plm-btn soft-danger<?= $hasCustomDefLogo ? '' : ' d-none' ?>" style="height:30px;font-size:12px;" onclick="RemoveDefaultLogo()">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="plm-label">Currency <span class="text-danger">*</span></label>
                            <select class="js-select DefaultCurrency" data-search="true" data-remove="true" data-placeholder="Select currency" required onchange="DefaultchangeCurrency()">
                                <?php foreach ($currencies as $row): ?>
                                    <option value="<?php echo htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($activeCurrency === $row['code']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="plm-label">Collect Customer Info</label>
                            <div class="pl-fields-card">
                                <label class="pl-field-row" for="def-collect-name">
                                    <span class="pl-field-left">
                                        <span class="pl-field-ico" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        </span>
                                        <span class="pl-field-meta">
                                            <span class="pl-field-name d-block">Full Name</span>
                                            <span class="pl-field-desc d-block">Require customer name</span>
                                        </span>
                                    </span>
                                    <span class="pl-field-right">
                                        <span class="pl-field-tag<?= $defCollectName ? ' is-req' : '' ?>" id="tag-collect-name"><?= $defCollectName ? 'Required' : 'Optional' ?></span>
                                        <span class="form-check form-switch m-0 p-0">
                                            <input class="form-check-input" type="checkbox" id="def-collect-name" <?php echo $defCollectName ? 'checked' : ''; ?> onchange="DefaultchangeFields()">
                                        </span>
                                    </span>
                                </label>
                                <label class="pl-field-row" for="def-collect-email">
                                    <span class="pl-field-left">
                                        <span class="pl-field-ico" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                        </span>
                                        <span class="pl-field-meta">
                                            <span class="pl-field-name d-block">Email Address</span>
                                            <span class="pl-field-desc d-block">Require email address</span>
                                        </span>
                                    </span>
                                    <span class="pl-field-right">
                                        <span class="pl-field-tag<?= $defCollectEmail ? ' is-req' : '' ?>" id="tag-collect-email"><?= $defCollectEmail ? 'Required' : 'Optional' ?></span>
                                        <span class="form-check form-switch m-0 p-0">
                                            <input class="form-check-input" type="checkbox" id="def-collect-email" <?php echo $defCollectEmail ? 'checked' : ''; ?> onchange="DefaultchangeFields()">
                                        </span>
                                    </span>
                                </label>
                                <label class="pl-field-row" for="def-collect-phone">
                                    <span class="pl-field-left">
                                        <span class="pl-field-ico" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                        </span>
                                        <span class="pl-field-meta">
                                            <span class="pl-field-name d-block">Phone Number</span>
                                            <span class="pl-field-desc d-block">Require phone number</span>
                                        </span>
                                    </span>
                                    <span class="pl-field-right">
                                        <span class="pl-field-tag<?= $defCollectPhone ? ' is-req' : '' ?>" id="tag-collect-phone"><?= $defCollectPhone ? 'Required' : 'Optional' ?></span>
                                        <span class="form-check form-switch m-0 p-0">
                                            <input class="form-check-input" type="checkbox" id="def-collect-phone" <?php echo $defCollectPhone ? 'checked' : ''; ?> onchange="DefaultchangeFields()">
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="pl-def-col">
                        <div class="pl-qr-panel<?= $defLinkActive ? '' : ' is-paused' ?>" id="pl-def-qr-panel">
                            <span class="pl-qr-badge"><span class="dot"></span> <span id="pl-def-qr-badge-txt"><?= $defLinkActive ? 'Instant Payment QR' : 'Link Paused' ?></span></span>
                            <div class="pl-qr-frame">
                                <div id="qrcode"></div>
                                <span class="pl-qr-center-logo" aria-hidden="true">
                                    <img id="default-qr-logo-img" src="<?php echo htmlspecialchars($hasCustomDefLogo ? $currentDefLogo : $fallbackLogo, ENT_QUOTES, 'UTF-8'); ?>" crossorigin="anonymous" alt="">
                                </span>
                            </div>
                            <p class="pl-qr-caption DefaultPaymentLinkText">Scan to pay in <?php echo htmlspecialchars($activeCurrency, ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="pl-qr-btns">
                                <button type="button" class="plm-btn primary" onclick="downloadQR('png')">
                                    <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="M7 11l5 5 5-5"/><path d="M12 4v12"/></svg>
                                    PNG
                                </button>
                                <button type="button" class="plm-btn" onclick="downloadQR('svg')">
                                    <svg viewBox="0 0 24 24"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/><path d="M7 11l5 5 5-5"/><path d="M12 4v12"/></svg>
                                    SVG
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <span class="pl-autosave-hint" id="pl-autosave-hint">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    <span id="pl-autosave-text">Changes save automatically</span>
                </span>
                <button type="button" class="plm-btn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade pl-modal" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Action for Selected Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="plm-sub">Choose an action to apply to all selected payment links:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="plm-list" role="radiogroup">
                    <?php if ($allowEdit): ?>
                    <div class="plm-option" data-bulk-val="activated" role="radio" aria-checked="false" tabindex="0">
                        <span class="plm-opt-icon green"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <span class="plm-opt-title">Activate Selected</span>
                        <span class="plm-check"></span>
                    </div>
                    <div class="plm-option" data-bulk-val="inactivated" role="radio" aria-checked="false" tabindex="0">
                        <span class="plm-opt-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg></span>
                        <span class="plm-opt-title">Deactivate Selected</span>
                        <span class="plm-check"></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($allowDelete): ?>
                    <div class="plm-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="plm-opt-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <span class="plm-opt-title">Delete Selected</span>
                        <span class="plm-check"></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="plm-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="plm-btn primary" id="pl-bulk-confirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var PL_URL       = <?= json_encode($site_url . $path_payment_link . '/', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var DEF_URL      = <?= json_encode($defaultLinkUrl, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var ADMIN_URL    = <?= json_encode($site_url . $path_admin, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var COL_KEY      = 'profess0rpay_pl_columns_v1';
    var allowEdit    = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete  = <?= $allowDelete ? 'true' : 'false' ?>;

    var ICON_COPY   = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12A1.5 1.5 0 0 1 17 6.622V12.5a1.5 1.5 0 0 1-1.5 1.5h-1v-3.379a3 3 0 0 0-.879-2.121L10.5 5.379A3 3 0 0 0 8.379 4.5H7v-1Z"/><path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-5.879a1.5 1.5 0 0 0-.44-1.06L9.44 6.439A1.5 1.5 0 0 0 8.378 6H4.5Z"/></svg>';
    var ICON_EDIT   = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
    var ICON_DEL    = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage = 1, searchTimer = null, pendingMode = '', pendingId = '', pendingBulkAction = '';

    $(document).off('.plPage');

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function getCsrf() { return $('input[name="csrf_token_default"]').val() || ''; }
    function syncCsrf(t) { if (!t) return; document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; }); }
    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
    }

    function setAutosaveState(saving, msg) {
        var wrap = document.getElementById('pl-autosave-hint');
        var txt = document.getElementById('pl-autosave-text');
        if (!wrap || !txt) return;
        wrap.classList.toggle('is-saving', !!saving);
        txt.textContent = msg || (saving ? 'Saving changes…' : 'Saved just now');
    }

    function renderQR() {
        var qrEl = document.getElementById('qrcode');
        if (!qrEl || typeof QRCode === 'undefined') return;
        qrEl.innerHTML = '';
        var opts = { text: DEF_URL, width: 180, height: 180 };
        if (QRCode.CorrectLevel && QRCode.CorrectLevel.H) opts.correctLevel = QRCode.CorrectLevel.H;
        new QRCode(qrEl, opts);
    }

    function copyDefaultPaymentLink() {
        var val = (document.querySelector('.DefaultPaymentLink') || {}).value || DEF_URL;
        if (typeof copyContent === 'function') copyContent(val, 'Copied!', 'Payment Link copied successfully.');
    }

    function shareDefaultPaymentWhatsApp() {
        var val = (document.querySelector('.DefaultPaymentLink') || {}).value || DEF_URL;
        var curr = (document.querySelector('.DefaultCurrency') || {}).value || 'BDT';
        var text = 'Pay securely online (' + curr + '): ' + val;
        window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener,noreferrer');
    }
    window.shareDefaultPaymentWhatsApp = shareDefaultPaymentWhatsApp;

    var regenConfirmTimer = null;
    function regenerateDefaultPaymentLink() {
        var btn = document.getElementById('def-url-regen');
        if (!btn || btn.disabled) return;
        var span = btn.querySelector('span');
        if (btn.getAttribute('data-confirming') !== '1') {
            btn.setAttribute('data-confirming', '1');
            btn.style.color = '#dc2626';
            btn.style.borderColor = '#fca5a5';
            if (span) span.textContent = 'Confirm?';
            clearTimeout(regenConfirmTimer);
            regenConfirmTimer = setTimeout(function () {
                btn.removeAttribute('data-confirming');
                btn.style.color = '';
                btn.style.borderColor = '';
                if (span) span.textContent = 'Regenerate';
            }, 3500);
            return;
        }
        clearTimeout(regenConfirmTimer);
        btn.removeAttribute('data-confirming');
        btn.style.color = '';
        btn.style.borderColor = '';
        btn.disabled = true;
        if (span) span.textContent = 'Updating...';
        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            dataType: 'json',
            data: {
                action: 'payment-link-regenerate-code',
                csrf_token: getCsrf()
            }
        }).done(function (res) {
            syncCsrf(res && res.csrf_token);
            if (res && res.status === 'true' && res.url) {
                DEF_URL = res.url;
                var inp = document.querySelector('.DefaultPaymentLink');
                if (inp) inp.value = res.url;
                var openLink = document.getElementById('def-url-open');
                if (openLink) openLink.href = res.url;
                renderQR();
                notice('success', res.title || 'Link Regenerated', res.message || 'Default payment link updated.');
            } else {
                notice('error', (res && res.title) || 'Failed', (res && res.message) || 'Could not regenerate link.');
            }
        }).fail(function () {
            notice('error', 'Error', 'Network error while regenerating link.');
        }).always(function () {
            btn.disabled = false;
            if (span) span.textContent = 'Regenerate';
        });
    }
    window.regenerateDefaultPaymentLink = regenerateDefaultPaymentLink;
    window.copyDefaultPaymentLink = copyDefaultPaymentLink;

    function DefaultchangeCurrency() {
        var sel = document.querySelector('.DefaultCurrency');
        if (!sel) return;
        var curr = sel.value;
        var urlInput = document.querySelector('.DefaultPaymentLink');
        if (urlInput) urlInput.value = DEF_URL;
        var txt = document.querySelector('.DefaultPaymentLinkText');
        if (txt) txt.textContent = 'Scan to pay in ' + curr;
        renderQR();
        setAutosaveState(true, 'Saving currency…');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'paymentLink-defaultLinkCurrency', csrf_token: getCsrf(), DefaultCurrency: curr },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status !== 'true') {
                    setAutosaveState(false, 'Save failed');
                    notice('error', res.title, res.message);
                } else {
                    setAutosaveState(false, 'Saved just now');
                }
            },
            error: function () { setAutosaveState(false, 'Save failed'); notice('error'); }
        });
    }
    window.DefaultchangeCurrency = DefaultchangeCurrency;

    function syncFieldTags() {
        [['#def-collect-name', '#tag-collect-name'], ['#def-collect-email', '#tag-collect-email'], ['#def-collect-phone', '#tag-collect-phone']].forEach(function (pair) {
            var on = $(pair[0]).is(':checked');
            $(pair[1]).toggleClass('is-req', on).text(on ? 'Required' : 'Optional');
        });
    }

    function DefaultchangeStatus() {
        var active = $('#def-link-status').is(':checked');
        $('#pl-def-status-bar').toggleClass('is-paused', !active);
        $('#pl-def-status-title').text(active ? 'Default Payment Link is Active' : 'Default Payment Link is Paused');
        $('#pl-def-status-desc').text(active ? 'Customers can open this link or scan the QR code to pay.' : 'Temporarily disabled — customers cannot open or pay via this link.');
        $('#pl-def-qr-panel').toggleClass('is-paused', !active);
        $('#pl-def-qr-badge-txt').text(active ? 'Instant Payment QR' : 'Link Paused');
        setAutosaveState(true, active ? 'Enabling link…' : 'Pausing link…');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'paymentLink-defaultLinkStatus',
                csrf_token: getCsrf(),
                status: active ? 'active' : 'inactive'
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    setAutosaveState(false, 'Saved just now');
                    notice('success', res.title, res.message);
                } else {
                    setAutosaveState(false, 'Save failed');
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { setAutosaveState(false, 'Save failed'); notice('error'); }
        });
    }
    window.DefaultchangeStatus = DefaultchangeStatus;

    function DefaultchangeFields() {
        syncFieldTags();
        setAutosaveState(true, 'Saving fields…');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'paymentLink-defaultLinkFields',
                csrf_token: getCsrf(),
                collect_name: $('#def-collect-name').is(':checked') ? '1' : '0',
                collect_email: $('#def-collect-email').is(':checked') ? '1' : '0',
                collect_phone: $('#def-collect-phone').is(':checked') ? '1' : '0'
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    setAutosaveState(false, 'Saved just now');
                    notice('success', res.title, res.message);
                } else {
                    setAutosaveState(false, 'Save failed');
                    notice('error', res && res.title, res && res.message);
                }
            },
            error: function () { setAutosaveState(false, 'Save failed'); notice('error'); }
        });
    }
    window.DefaultchangeFields = DefaultchangeFields;

    function RemoveDefaultLogo() {
        setAutosaveState(true, 'Removing logo…');
        var fd = new FormData();
        fd.append('action', 'paymentLink-removeDefaultLogo');
        fd.append('csrf_token', getCsrf());
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: fd, contentType: false, processData: false, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    var img = document.getElementById('default-logo-img');
                    var fb = (img && img.getAttribute('data-fallback')) || '';
                    if (img) img.src = fb;
                    var qrImg = document.getElementById('default-qr-logo-img');
                    if (qrImg) qrImg.src = fb;
                    $('#default-logo-remove-btn').addClass('d-none');
                    setAutosaveState(false, 'Saved just now');
                    notice('success', res.title, res.message);
                } else { setAutosaveState(false, 'Save failed'); notice('error', res && res.title, res && res.message); }
            },
            error: function () { setAutosaveState(false, 'Save failed'); notice('error', 'Error', 'Failed to remove logo.'); }
        });
    }
    window.RemoveDefaultLogo = RemoveDefaultLogo;

    function DefaultchangeLogo(input) {
        if (!input.files || !input.files.length) return;
        var file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
            notice('error', 'Action required!', 'The selected file exceeds the maximum allowed size of 2MB.');
            input.value = '';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            var img = document.getElementById('default-logo-img');
            if (img) img.src = e.target.result;
            var qrImg = document.getElementById('default-qr-logo-img');
            if (qrImg) qrImg.src = e.target.result;
        };
        reader.readAsDataURL(file);

        setAutosaveState(true, 'Uploading logo…');
        var fd = new FormData();
        fd.append('action', 'paymentLink-defaultLinkLogo');
        fd.append('csrf_token', getCsrf());
        fd.append('logo_file', file);
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: fd, contentType: false, processData: false, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#default-logo-remove-btn').removeClass('d-none');
                    setAutosaveState(false, 'Saved just now');
                    notice('success', res.title, res.message);
                } else { setAutosaveState(false, 'Save failed'); notice('error', res && res.title, res && res.message); }
            },
            error: function () { setAutosaveState(false, 'Save failed'); notice('error'); }
        });
    }
    window.DefaultchangeLogo = DefaultchangeLogo;

    function buildBrandedQrCanvas(srcCanvas) {
        var pad = 20;
        var out = document.createElement('canvas');
        out.width = srcCanvas.width + pad * 2;
        out.height = srcCanvas.height + pad * 2;
        var ctx = out.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, out.width, out.height);
        ctx.drawImage(srcCanvas, pad, pad);
        try {
            var logoEl = document.getElementById('default-qr-logo-img');
            if (logoEl && logoEl.complete && logoEl.naturalWidth > 0) {
                var boxSize = Math.round(srcCanvas.width * 0.22);
                var bx = Math.round((out.width - boxSize) / 2);
                var by = Math.round((out.height - boxSize) / 2);
                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                if (ctx.roundRect) { ctx.roundRect(bx - 4, by - 4, boxSize + 8, boxSize + 8, 8); }
                else { ctx.rect(bx - 4, by - 4, boxSize + 8, boxSize + 8); }
                ctx.fill();
                ctx.drawImage(logoEl, bx, by, boxSize, boxSize);
            }
        } catch (e) {}
        return out;
    }

    function downloadQR(type) {
        var qrContainer = document.getElementById('qrcode');
        if (!qrContainer) return;
        var canvas = qrContainer.querySelector('canvas');
        var img = qrContainer.querySelector('img');
        var branded = canvas ? buildBrandedQrCanvas(canvas) : null;
        if (type === 'png') {
            var dataURL = branded ? branded.toDataURL('image/png') : (img ? img.src : '');
            if (!dataURL) return;
            var a = document.createElement('a'); a.href = dataURL; a.download = 'payment-link-qr.png';
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
        } else if (type === 'svg' && branded) {
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + branded.width + '" height="' + branded.height + '"><image href="' + branded.toDataURL('image/png') + '" width="' + branded.width + '" height="' + branded.height + '" /></svg>';
            var blob = new Blob([svg], { type: 'image/svg+xml;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var a2 = document.createElement('a'); a2.href = url; a2.download = 'payment-link-qr.svg';
            document.body.appendChild(a2); a2.click(); document.body.removeChild(a2);
            URL.revokeObjectURL(url);
        }
    }
    window.downloadQR = downloadQR;

    function readHidden() { try { var p = JSON.parse(localStorage.getItem(COL_KEY) || '{}'); return Array.isArray(p.hidden) ? p.hidden : []; } catch (e) { return []; } }
    function writeHidden(h) { try { localStorage.setItem(COL_KEY, JSON.stringify({ hidden: h })); } catch (e) {} }
    function applyCols() {
        var ws = document.getElementById('pl-workspace'); if (!ws) return;
        var h = readHidden();
        ['quantity', 'created', 'status'].forEach(function (c) {
            ws.classList.toggle('pl-hide-' + c, h.indexOf(c) !== -1);
            var cb = document.querySelector('#pl-columns-menu input[data-col-toggle="' + c + '"]');
            if (cb) cb.checked = h.indexOf(c) === -1;
        });
    }
    function closeColsMenu() { var m = document.getElementById('pl-columns-menu'), b = document.getElementById('pl-columns-btn'); if (m) m.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }
    function posColsMenu() {
        var b = document.getElementById('pl-columns-btn'), m = document.getElementById('pl-columns-menu');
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
        var el = document.getElementById('pl-filter-count');
        if (el) { el.textContent = String(n); el.classList.toggle('has-active', n > 0); }
    }
    function updateSelection() {
        var boxes = document.querySelectorAll('#pl-workspace .rowCheckbox');
        var c = document.querySelectorAll('#pl-workspace .rowCheckbox:checked').length;
        var all = document.querySelector('#pl-workspace .select-all');
        var bulk = document.querySelector('#pl-workspace .bulk-action');
        var cnt = document.getElementById('bulkActionBTN-count');
        if (all) all.checked = boxes.length > 0 && c === boxes.length;
        if (cnt) cnt.textContent = '(' + c + ')';
        if (bulk) bulk.classList.toggle('d-none', c === 0);
    }
    function setBulk(val) {
        $('#model-bulkActionID').val(val || '');
        $('#model-bulkAction .plm-option').each(function () {
            var m = this.getAttribute('data-bulk-val') === val;
            $(this).toggleClass('is-selected', m).attr('aria-checked', m ? 'true' : 'false');
        });
    }
    function emptyPager() {
        $('#pl-pagination').html('<ul class="pagination m-0 ms-auto"><li class="page-item disabled"><button type="button" class="page-link" disabled>&lsaquo;</button></li><li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li><li class="page-item disabled"><button type="button" class="page-link" disabled>&rsaquo;</button></li></ul>');
    }

    function renderRow(item) {
        var id = esc(item.id);
        var title = String(item.title || '').trim() || 'Untitled Link';
        var desc = (item.description && item.description !== '--') ? String(item.description).trim() : '';
        var qtyRaw = String(item.quantity == null ? '' : item.quantity).trim();
        var qtyHtml = (qtyRaw === '-1') ? '<span class="pl-qty-badge unlimited">Unlimited</span>' : '<span class="pl-qty-badge">' + esc(qtyRaw) + '</span>';
        var st = String(item.status || '').toLowerCase();
        var isActive = (st === 'active');
        var click = allowEdit ? ' class="pl-open-edit" data-id="' + id + '" style="cursor:pointer;"' : '';

        var acts = '<button type="button" class="sms-link pl-copy" data-id="' + id + '">' + ICON_COPY + 'Copy Link</button>';
        if (allowEdit) {
            acts += '<button type="button" class="sms-link pl-open-edit" data-id="' + id + '">' + ICON_EDIT + 'Edit</button>';
        }
        if (allowDelete) acts += '<button type="button" class="sms-link sms-delete-link pl-delete-btn" data-id="' + id + '">' + ICON_DEL + 'Delete</button>';

        var switchHtml = '<label class="pl-switch' + (allowEdit ? '' : ' is-disabled') + '" title="' + (isActive ? 'Active' : 'Inactive') + '">' +
            '<input type="checkbox" class="pl-status-toggle" data-id="' + id + '"' + (isActive ? ' checked' : '') + (allowEdit ? '' : ' disabled') + ' aria-label="Toggle payment link status">' +
            '<span class="pl-switch-track"></span></label>';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select payment link"></td>' +
            '<td data-column="product"' + click + '><div class="pl-prod-wrap"><span class="pl-icon-tile"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></span><div><div class="pl-prod-name">' + esc(title) + '</div>' + (desc ? '<div class="pl-prod-sub">' + esc(desc) + '</div>' : '') + '</div></div></td>' +
            '<td data-column="quantity"' + click + '>' + qtyHtml + '</td>' +
            '<td data-column="amount"' + click + '><span class="pl-amt">' + esc(item.amount) + '</span></td>' +
            '<td data-column="created"' + click + '><span class="pl-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status">' + switchHtml + '</td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + acts + '</div></td></tr>';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateBadge();
        var tbody = $('#pl-workspace .table-data-list');
        tbody.html('<tr><td colspan="7" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"></div></td></tr>');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: {
                action: 'paymentLink-list', csrf_token: getCsrf(),
                search_input: $('#pl-workspace .search_input').val() || '',
                show_limit: $('#pl-workspace .show_limit').val(),
                page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#pl-summary').html(res.datatableInfo || '');
                    $('#pl-pagination').html(res.pagination || '');
                } else {
                    tbody.html('<tr><td colspan="7"><div class="sms-empty"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg><strong>' + esc((res && res.title) || 'No payment links found') + '</strong><p class="m-0">' + esc((res && res.message) || 'Create a payment link or adjust your filters.') + '</p></div></td></tr>');
                    $('#pl-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    emptyPager();
                }
                updateSelection();
            },
            error: function () {
                tbody.html('<tr><td colspan="7"><div class="sms-empty"><strong>Unable to load payment links</strong><p class="m-0">Please try again.</p></div></td></tr>');
                notice('error');
            }
        });
    }

    function openConfirm(mode, id, bulkAction) {
        pendingMode = mode; pendingId = id || ''; pendingBulkAction = bulkAction || '';
        var d = document.getElementById('pl-confirm'); if (!d) return;
        var isDel = (mode === 'delete' || bulkAction === 'deleted');
        $('#pl-confirm-title').text(mode === 'bulk' ? 'Confirm bulk action?' : 'Delete payment link?');
        $('#pl-confirm-description').text(mode === 'bulk' ? 'Apply this action to all selected payment links?' : 'Permanently delete this payment link? This cannot be undone.');
        $('#pl-confirm-submit').prop('disabled', false).text(isDel ? 'Delete' : 'Confirm').toggleClass('danger', isDel).toggleClass('primary', !isDel);
        $('#pl-confirm-error').prop('hidden', true).text('');
        d.showModal();
    }
    function closeConfirm() { var d = document.getElementById('pl-confirm'); if (d && d.open) d.close(); pendingMode = ''; pendingId = ''; pendingBulkAction = ''; }

    $(document).on('shown.bs.modal.plPage', '#modal-createItem', renderQR);
    $(document).on('input.plPage search.plPage', '#pl-workspace .search_input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { load_data_list(1); }, 260); });
    $(document).on('change.plPage', '#pl-workspace .show_limit', function () { load_data_list(1); });
    $(document).on('click.plPage', '#pl-pagination button[data-page]', function () { var p = $(this).data('page'); if (p) load_data_list(p); });
    $(document).on('click.plPage', '#pl-apply-filters', function () { load_data_list(1); });
    $(document).on('click.plPage', '#pl-reset-filters', function () { $('.filter-tab-data input').val(''); $('.filter-tab-data select').prop('selectedIndex', 0); load_data_list(1); });
    $(document).on('change.plPage', '#pl-workspace .select-all', function () { var c = this.checked; document.querySelectorAll('#pl-workspace .rowCheckbox').forEach(function (cb) { cb.checked = c; }); updateSelection(); });
    $(document).on('change.plPage', '#pl-workspace .rowCheckbox', updateSelection);

    $(document).on('click.plPage', '#pl-workspace .pl-open-edit', function () { load_content('Edit Payment Link', ADMIN_URL + '/payment-link/edit?p_id=' + this.getAttribute('data-id'), 'nav-item-payment-link'); });
    $(document).on('click.plPage', '#pl-workspace .pl-copy', function () { copyContent(PL_URL + this.getAttribute('data-id'), 'Copied!', 'Payment Link copied successfully.'); });
    $(document).on('change.plPage', '#pl-workspace .pl-status-toggle', function () {
        var el = this, id = el.getAttribute('data-id'), nextActive = el.checked;
        var wrap = el.closest('.pl-switch');
        el.disabled = true;
        if (wrap) wrap.classList.add('is-disabled');
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, dataType: 'json',
            data: { action: 'paymentLink-bulk-action', csrf_token: getCsrf(), actionID: nextActive ? 'activated' : 'inactivated', selected_ids: JSON.stringify([id]) },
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
    $(document).on('click.plPage', '#pl-workspace .pl-delete-btn', function () { openConfirm('delete', this.getAttribute('data-id')); });
    $(document).on('click.plPage', '[data-action="close-pl-confirm"]', closeConfirm);

    $(document).on('click.plPage', '#pl-columns-btn', function (e) {
        e.stopPropagation();
        var m = document.getElementById('pl-columns-menu'); if (!m) return;
        if (m.hidden) { m.hidden = false; this.setAttribute('aria-expanded', 'true'); posColsMenu(); } else { closeColsMenu(); }
    });
    $(document).on('click.plPage', '#pl-columns-menu', function (e) { e.stopPropagation(); });
    $(document).on('change.plPage', '#pl-columns-menu input[data-col-toggle]', function () {
        var c = this.getAttribute('data-col-toggle');
        var h = readHidden().filter(function (x) { return x !== c; });
        if (!this.checked) h.push(c);
        writeHidden(h); applyCols();
    });
    $(document).on('click.plPage', '#pl-columns-reset', function () { writeHidden([]); applyCols(); });
    $(document).on('click.plPage', function (e) {
        var m = document.getElementById('pl-columns-menu'), b = document.getElementById('pl-columns-btn');
        if (m && !m.hidden && !m.contains(e.target) && (!b || !b.contains(e.target))) closeColsMenu();
        var d = document.getElementById('pl-confirm');
        if (d && d.open && e.target === d) closeConfirm();
    });
    $(document).on('keydown.plPage', function (e) { if (e.key === 'Escape') closeColsMenu(); });

    $(document).on('click.plPage', '#model-bulkAction .plm-option', function () { setBulk(this.getAttribute('data-bulk-val')); });
    $(document).on('click.plPage', '#pl-bulk-confirm', function () {
        var act = $('#model-bulkActionID').val();
        if (!act) { notice('error', 'Action Required', 'Please select an action to proceed.'); return; }
        $('#model-bulkAction').modal('hide');
        openConfirm('bulk', '', act);
    });

    $(document).on('submit.plPage', '#pl-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingMode) return;
        var $err = $('#pl-confirm-error'), $btn = $('#pl-confirm-submit');
        $err.prop('hidden', true); $btn.prop('disabled', true).text('Processing...');
        var payload = pendingMode === 'bulk'
            ? { action: 'paymentLink-bulk-action', csrf_token: getCsrf(), actionID: pendingBulkAction, selected_ids: JSON.stringify(Array.from(document.querySelectorAll('#pl-workspace .rowCheckbox:checked')).map(function (cb) { return cb.closest('tr').dataset.id; })) }
            : { action: 'paymentLink-delete', csrf_token: getCsrf(), ItemID: pendingId };
        $.ajax({
            type: 'POST', url: ENDPOINT_URL, data: payload, dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') { closeConfirm(); setBulk(''); notice('success', res.title, res.message); load_data_list(1); }
                else { $err.text((res && res.message) || 'Action failed.').prop('hidden', false); $btn.prop('disabled', false).text('Confirm'); }
            },
            error: function () { $err.text('Network error. Please try again.').prop('hidden', false); $btn.prop('disabled', false).text('Confirm'); }
        });
    });

    window.load_data_list = load_data_list;
    window.deleteItem = function (id) { openConfirm('delete', id); };

    applyCols();
    renderQR();
    load_data_list(1);
})(jQuery);
</script>
