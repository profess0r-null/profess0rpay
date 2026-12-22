<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $txPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $txUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($txPermData, 'transaction', $txUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowEdit    = hasPermission($txPermData, 'transaction', 'edit',     $txUserRole);
    $allowDelete  = hasPermission($txPermData, 'transaction', 'delete',   $txUserRole);
    $allowApprove = hasPermission($txPermData, 'transaction', 'approve',  $txUserRole);
    $allowCancel  = hasPermission($txPermData, 'transaction', 'cancel',   $txUserRole);
    $allowRefund  = hasPermission($txPermData, 'transaction', 'refund',   $txUserRole);
    $allowIpn     = hasPermission($txPermData, 'transaction', 'send_ipn', $txUserRole);
?>

<style>
<?php
$txStyles = file_get_contents(__DIR__.'/../sms-data/style.css');
echo str_replace(
    ['#sms-workspace', '#sms-summary', '#sms-pagination', '#sms-filter-count'],
    ['#tx-workspace', '#tx-summary', '#tx-pagination', '#tx-filter-count'],
    $txStyles
);
?>
#tx-workspace{width:100%;max-width:none;margin-inline:0;padding:0 12px 28px;font-family:inherit}
#tx-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
#tx-workspace .tx-kpi-grid{margin-bottom:18px}
#tx-workspace .tx-kpi{background:var(--sms-surface);border:1px solid var(--sms-line);border-radius:12px;padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;box-shadow:0 1px 3px rgba(0,0,0,.04);height:100%}
#tx-workspace .tx-kpi-label{font-size:13px;font-weight:500;color:var(--sms-muted);margin-bottom:4px}
#tx-workspace .tx-kpi-val{font-size:22px;font-weight:700;line-height:1.2;color:var(--pp-dark-ink, #09090b);letter-spacing:-.02em}
#tx-workspace .tx-kpi-icon{width:42px;height:42px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
#tx-workspace .tx-kpi-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#tx-workspace .tx-kpi-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#tx-workspace .tx-kpi-icon.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#tx-workspace .tx-kpi-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
#tx-workspace .tx-kpi-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#tx-workspace .sms-tabs{margin-inline:auto;margin-bottom:18px;width:fit-content;max-width:100%}
#tx-workspace .sms-panel{width:100%;flex:1 1 auto}
#tx-workspace .sms-filter-strip{display:flex;align-items:center;justify-content:flex-end;padding:12px 20px;border-bottom:1px solid var(--sms-line)}
#tx-workspace .sms-toolbar{justify-content:space-between;gap:12px;padding:12px 20px}
#tx-workspace .tx-toolbar-left{display:flex;align-items:center;gap:10px;min-height:34px;flex-wrap:wrap}
#tx-workspace .tx-toolbar-right{display:flex;align-items:center;gap:10px;margin-left:auto}
#tx-workspace .bulk-action{height:34px;padding:0 13px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);box-shadow:none}
#tx-workspace .bulk-action:hover{background:var(--pp-dark-blue-bg, #dbeafe);border-color:var(--pp-dark-blue-line, #93c5fd);color:var(--pp-dark-blue, #1d4ed8)}
[data-bs-theme="dark"] #tx-workspace .bulk-action{background:rgba(37,99,235,.16);border-color:rgba(59,130,246,.35);color:#60a5fa}
#model-bulkAction .modal-dialog{max-width:460px}
#model-bulkAction .modal-content{background:var(--pp-dark-surface, #ffffff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
#model-bulkAction .modal-header{padding:17px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #ffffff);display:flex;align-items:center;justify-content:space-between;gap:10px}
#model-bulkAction .txb-head-left{display:flex;align-items:center;gap:11px}
#model-bulkAction .txb-head-icon{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#model-bulkAction .txb-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#model-bulkAction .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
#model-bulkAction .txb-count-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11.5px;font-weight:600}
#model-bulkAction .modal-body{padding:18px 22px;background:var(--pp-dark-surface, #ffffff)}
#model-bulkAction .txb-sub{margin:0 0 12px;font-size:13px;color:var(--pp-dark-muted, #71717a)}
#model-bulkAction .txb-list{display:flex;flex-direction:column;gap:8px}
#model-bulkAction .txb-option{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:10px;background:var(--pp-dark-surface, #ffffff);cursor:pointer;transition:border-color .15s,background .15s,box-shadow .15s;user-select:none}
#model-bulkAction .txb-option:hover{background:var(--pp-dark-soft, #fafafa);border-color:var(--pp-dark-line-strong, #d4d4d8)}
#model-bulkAction .txb-option.is-selected{border-color:#2563eb;background:var(--pp-dark-blue-bg, #eff6ff);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
#model-bulkAction .txb-option.is-selected.is-danger{border-color:#dc2626;background:var(--pp-dark-red-bg, #fff1f2);box-shadow:0 0 0 3px rgba(220,38,38,.12)}
#model-bulkAction .txb-opt-icon{width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid transparent}
#model-bulkAction .txb-opt-icon svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#model-bulkAction .txb-opt-icon.green{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#model-bulkAction .txb-opt-icon.cobalt{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#model-bulkAction .txb-opt-icon.amber{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #d97706)}
#model-bulkAction .txb-opt-icon.rose{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#model-bulkAction .txb-opt-text{display:flex;flex-direction:column;gap:1px;min-width:0;flex:1}
#model-bulkAction .txb-opt-title{font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);line-height:1.3}
#model-bulkAction .txb-opt-desc{font-size:12px;color:var(--pp-dark-muted, #71717a);line-height:1.35}
#model-bulkAction .txb-opt-check{width:18px;height:18px;border-radius:50%;border:1.5px solid #d4d4d8;background:var(--pp-dark-surface, #ffffff);display:inline-flex;align-items:center;justify-content:center;flex:none;color:transparent;transition:all .15s}
#model-bulkAction .txb-option.is-selected .txb-opt-check{border-color:#2563eb;background:#2563eb;color:#ffffff}
#model-bulkAction .txb-option.is-selected.is-danger .txb-opt-check{border-color:#dc2626;background:#dc2626;color:#ffffff}
#model-bulkAction .txb-opt-check svg{width:11px;height:11px;fill:none;stroke:currentColor;stroke-width:2.8;stroke-linecap:round;stroke-linejoin:round}
#model-bulkAction .modal-footer{padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;align-items:center;justify-content:space-between;gap:10px}
#model-bulkAction .txb-btn{height:36px;padding:0 16px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #ffffff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
#model-bulkAction .txb-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
#model-bulkAction .txb-btn.primary{background:#2563eb;border-color:#2563eb;color:#ffffff;box-shadow:0 1px 2px rgba(37,99,235,.25)}
#model-bulkAction .txb-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
#model-bulkAction .txb-btn.danger{background:#dc2626;border-color:#dc2626;color:#ffffff}
#model-bulkAction .txb-btn.danger:hover{background:#b91c1c;border-color:#b91c1c}
[data-bs-theme="dark"] #model-bulkAction .modal-content,
[data-bs-theme="dark"] #model-bulkAction .modal-header,
[data-bs-theme="dark"] #model-bulkAction .modal-body{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #model-bulkAction .modal-title,
[data-bs-theme="dark"] #model-bulkAction .txb-opt-title{color:#f4f4f5}
[data-bs-theme="dark"] #model-bulkAction .txb-option{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #model-bulkAction .txb-option:hover{background:#202024;border-color:#3f3f46}
[data-bs-theme="dark"] #model-bulkAction .txb-option.is-selected{background:rgba(37,99,235,.15);border-color:#3b82f6}
[data-bs-theme="dark"] #model-bulkAction .txb-option.is-selected.is-danger{background:rgba(220,38,38,.15);border-color:#ef4444}
[data-bs-theme="dark"] #model-bulkAction .txb-opt-check{background:#111114;border-color:#3f3f46}
[data-bs-theme="dark"] #model-bulkAction .modal-footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #model-bulkAction .txb-btn:not(.primary):not(.danger){background:#18181b;border-color:#3f3f46;color:#f4f4f5}
#tx-workspace .tx-filter-badge{position:relative;display:inline-flex;align-items:center;justify-content:center}
#tx-workspace #tx-filter-count{position:absolute;top:-7px;right:-9px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;line-height:1}
#tx-workspace #tx-filter-count.has-active{background:var(--sms-accent);border-color:var(--sms-accent);color:#fff}
#tx-workspace table{width:100%;margin:0;min-width:0}
#tx-workspace table th{text-transform:none;letter-spacing:normal;line-height:20px;font-size:14px;font-weight:600;color:var(--pp-dark-ink, #09090b);background:var(--pp-dark-soft, #fafafa);padding:12px 12px}
#tx-workspace table td{font-size:15px;font-weight:400;box-shadow:none;vertical-align:middle;padding:13px 12px}
#tx-workspace table tbody tr{height:auto}
#tx-workspace .sms-check{padding-left:18px!important;padding-right:6px!important}
#tx-workspace .sms-action-cell{padding-right:18px!important}
#tx-workspace .sms-search{font-weight:400}
#tx-workspace .sms-search input{box-shadow:none}
#tx-workspace .tx-cust-wrap{display:flex;align-items:center;gap:10px;min-width:130px}
#tx-workspace .tx-avatar{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:13px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none}
#tx-workspace .tx-cust-name{font-size:15px;font-weight:600;line-height:1.35;color:var(--tblr-body-color,#182433)}
#tx-workspace .tx-cust-sub{font-size:13px;color:var(--tblr-secondary,#667382);line-height:1.35}
#tx-workspace .tx-gw-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:6px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-ink, #27272a);font-size:13px;font-weight:600}
#tx-workspace .tx-gw-pill.tone-bkash{background:#fdf2f8;border-color:#fbcfe8;color:#be185d}
#tx-workspace .tx-gw-pill.tone-nagad{background:var(--pp-dark-amber-bg, #fff7ed);border-color:var(--pp-dark-amber-line, #fed7aa);color:var(--pp-dark-amber, #c2410c)}
#tx-workspace .tx-gw-pill.tone-rocket{background:var(--pp-dark-purple-bg, #f5f3ff);border-color:var(--pp-dark-purple-line, #ddd6fe);color:var(--pp-dark-purple, #6d28d9)}
#tx-workspace .tx-gw-pill.tone-upay{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #1d4ed8)}
#tx-workspace .tx-gw-pill.tone-cellfin{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #047857)}
#tx-workspace .tx-gw-pill.tone-bank{background:#eef2ff;border-color:var(--pp-dark-blue-line, #c7d2fe);color:#4338ca}
#tx-workspace .tx-temp-badge{display:inline-flex;align-items:center;margin-left:6px;padding:1px 6px;border-radius:5px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);font-size:11px;font-weight:600}
#tx-workspace .tx-amt{font-size:15px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
#tx-workspace .tx-net{font-size:15px;font-weight:600;color:var(--pp-dark-green, #059669)}
#tx-workspace .tx-trx-text{font-size:14.5px;font-weight:500;color:var(--tblr-body-color,#182433)}
#tx-workspace .tx-muted{color:#a1a1aa;font-size:15px}
#tx-workspace .tx-date{font-size:14px;color:var(--tblr-secondary,#667382)}
#tx-workspace .tx-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:13px;font-weight:600;border:1px solid transparent}
#tx-workspace .tx-status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
#tx-workspace .tx-status.completed{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#tx-workspace .tx-status.pending{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #b45309)}
#tx-workspace .tx-status.refunded{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#tx-workspace .tx-status.canceled{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#tx-workspace .tx-quick-btn{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:7px;border:1px solid transparent;cursor:pointer;padding:0;transition:background .15s,color .15s}
#tx-workspace .tx-quick-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2.3;stroke-linecap:round;stroke-linejoin:round}
#tx-workspace .tx-quick-btn.approve{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#tx-workspace .tx-quick-btn.approve:hover{background:#059669;border-color:#059669;color:#fff}
#tx-workspace .tx-quick-btn.reject{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#tx-workspace .tx-quick-btn.reject:hover{background:#dc2626;border-color:#dc2626;color:#fff}
#tx-workspace .sms-inline-actions{display:inline-flex;align-items:center;justify-content:flex-end;gap:12px;white-space:nowrap}
#tx-workspace .sms-inline-actions .sms-link{font-size:14px}
#tx-workspace .sms-columns-menu{z-index:1060}
#tx-workspace .sms-footer{border-radius:0 0 12px 12px}
#tx-workspace #tx-pagination ul{list-style:none;display:flex;gap:4px;padding:0;margin:0}
#tx-workspace #tx-pagination .page-link{border:0;border-radius:7px;min-width:30px;height:32px;font-size:13px;color:var(--sms-muted);background:transparent;box-shadow:none}
#tx-workspace #tx-pagination .active .page-link{background:var(--sms-accent);color:#fff}
#tx-workspace #tx-pagination .disabled{opacity:.55;pointer-events:none}
#tx-workspace .sms-confirm p{margin:0;color:var(--pp-dark-muted, #52525b);line-height:1.5}
#tx-workspace .sms-button.approve-btn{background:#059669;border-color:#059669;color:#fff}
#tx-workspace .sms-button.approve-btn:hover{background:#047857;border-color:#047857}
#tx-workspace.tx-hide-gateway [data-column="gateway"],
#tx-workspace.tx-hide-net_amount [data-column="net_amount"],
#tx-workspace.tx-hide-trx_id [data-column="trx_id"],
#tx-workspace.tx-hide-date [data-column="date"],
#tx-workspace.tx-hide-status [data-column="status"]{display:none}
[data-bs-theme="dark"] #tx-workspace .tx-kpi-val,
[data-bs-theme="dark"] #tx-workspace table th,
[data-bs-theme="dark"] #tx-workspace .tx-amt{color:#f4f4f5}
[data-bs-theme="dark"] #tx-workspace table th{background:#18181b}
[data-bs-theme="dark"] #tx-workspace .tx-net{color:#34d399}
[data-bs-theme="dark"] #tx-workspace .tx-avatar{background:rgba(37,99,235,.16);border-color:rgba(59,130,246,.35);color:#60a5fa}
[data-bs-theme="dark"] #tx-workspace .tx-gw-pill{background:#27272a;border-color:#3f3f46;color:#e4e4e7}
[data-bs-theme="dark"] #tx-workspace .tx-kpi-icon.green{background:rgba(5,150,105,.16);border-color:rgba(16,185,129,.35);color:#34d399}
[data-bs-theme="dark"] #tx-workspace .tx-kpi-icon.cobalt{background:rgba(37,99,235,.16);border-color:rgba(59,130,246,.35);color:#60a5fa}
[data-bs-theme="dark"] #tx-workspace .tx-kpi-icon.amber{background:rgba(217,119,6,.16);border-color:rgba(245,158,11,.35);color:#fbbf24}
[data-bs-theme="dark"] #tx-workspace .tx-kpi-icon.rose{background:rgba(225,29,72,.16);border-color:rgba(244,63,94,.35);color:#ef4444}
[data-bs-theme="dark"] #tx-workspace .sms-confirm p{color:#a1a1aa}

/* Unified Quick View Modal (#quickViewModal) */
#quickViewModal .modal-dialog{max-width:860px}
#quickViewModal .modal-content{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden;background:var(--pp-dark-surface, #ffffff)}
#quickViewModal .modal-header{background:var(--pp-dark-surface, #ffffff);border-bottom:1px solid var(--pp-dark-line, #e4e4e7);padding:16px 22px;align-items:center}
#quickViewModal .modal-title{display:flex;align-items:center;gap:11px;font-size:16px;font-weight:600;color:var(--pp-dark-ink, #09090b)}
#quickViewModal .txqv-head-icon{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg, #eff6ff);border:1px solid var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb);display:inline-flex;align-items:center;justify-content:center;flex:none}
#quickViewModal .txqv-head-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
#quickViewBody{background:var(--pp-dark-soft, #fafafa);padding:20px 22px}
#quickViewBody .txqv-hero{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 18px;margin-bottom:16px;background:var(--pp-dark-surface, #ffffff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px}
#quickViewBody .txqv-amount-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#quickViewBody .txqv-amount{font-size:24px;font-weight:700;color:var(--pp-dark-ink, #09090b);letter-spacing:-.02em;line-height:1.15}
#quickViewBody .txqv-curr{font-size:13px;font-weight:600;color:var(--pp-dark-muted, #71717a)}
#quickViewBody .txqv-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;border:1px solid transparent}
#quickViewBody .txqv-dot{width:6px;height:6px;border-radius:50%;background:currentColor}
#quickViewBody .txqv-status.completed{background:var(--pp-dark-green-bg, #ecfdf5);border-color:var(--pp-dark-green-line, #bbf7d0);color:var(--pp-dark-green, #059669)}
#quickViewBody .txqv-status.pending{background:var(--pp-dark-amber-bg, #fffbeb);border-color:var(--pp-dark-amber-line, #fde68a);color:var(--pp-dark-amber, #b45309)}
#quickViewBody .txqv-status.refunded{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#quickViewBody .txqv-status.canceled{background:var(--pp-dark-red-bg, #fff1f2);border-color:var(--pp-dark-red-line, #fecdd3);color:var(--pp-dark-red, #dc2626)}
#quickViewBody .txqv-sub-row{margin-top:5px;display:flex;align-items:center;gap:7px;flex-wrap:wrap;font-size:13px;color:var(--pp-dark-muted, #71717a)}
#quickViewBody .txqv-hero-right{display:flex;flex-direction:column;align-items:flex-end;gap:4px}
#quickViewBody .txqv-id-label{font-size:11.5px;font-weight:600;color:var(--pp-dark-muted, #71717a);text-transform:uppercase;letter-spacing:.04em}
#quickViewBody .txqv-id-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:8px;background:var(--pp-dark-soft, #f4f4f5);border:1px solid var(--pp-dark-line, #e4e4e7);font-size:12.5px;font-weight:600;color:var(--pp-dark-ink, #18181b);word-break:break-all}
#quickViewBody .txqv-card{background:var(--pp-dark-surface, #ffffff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;padding:15px 17px}
#quickViewBody .txqv-card-head{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--pp-dark-muted, #71717a);padding-bottom:10px;margin-bottom:12px;border-bottom:1px solid var(--pp-dark-line, #f4f4f5)}
#quickViewBody .txqv-kv-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
#quickViewBody .txqv-kv{display:flex;flex-direction:column;gap:2px;min-width:0}
#quickViewBody .txqv-kv-full{grid-column:1/-1}
#quickViewBody .txqv-k{font-size:12px;font-weight:500;color:var(--pp-dark-muted, #71717a)}
#quickViewBody .txqv-v{font-size:13.5px;font-weight:500;color:var(--pp-dark-ink, #09090b);word-break:break-word}
#quickViewBody .txqv-v-green{color:var(--pp-dark-green, #059669);font-weight:600}
#quickViewBody .txqv-v-inline{display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap}
#quickViewBody .txqv-url-list{display:flex;flex-direction:column;gap:11px}
#quickViewBody .txqv-url-row{display:flex;flex-direction:column;gap:2px}
#quickViewBody .txqv-url-text{font-size:13px;word-break:break-all}
#quickViewBody .txqv-copy{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border:0;border-radius:6px;background:transparent;color:var(--pp-dark-muted, #71717a);cursor:pointer;padding:0;flex:none}
#quickViewBody .txqv-copy:hover{background:var(--pp-dark-blue-bg, #eff6ff);color:var(--pp-dark-blue, #2563eb)}
#quickViewBody .txqv-pre{max-height:13rem;overflow:auto;border-radius:9px;background:var(--pp-dark-soft, #f8fafc);border:1px solid var(--pp-dark-line, #e4e4e7);padding:12px 14px;font-size:12px;color:var(--pp-dark-ink, #1e293b);margin:0}
#quickViewBody .txqv-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid var(--pp-dark-line, #e4e4e7)}
#quickViewBody .txqv-footer-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#quickViewBody .txqv-btn{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:8px;border:1px solid var(--pp-dark-line-strong, #d4d4d8);background:var(--pp-dark-surface, #ffffff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
#quickViewBody .txqv-btn:hover{background:var(--pp-dark-soft, #f4f4f5)}
#quickViewBody .txqv-btn.secondary{background:var(--pp-dark-blue-bg, #eff6ff);border-color:var(--pp-dark-blue-line, #bfdbfe);color:var(--pp-dark-blue, #2563eb)}
#quickViewBody .txqv-btn.secondary:hover{background:var(--pp-dark-blue-bg, #dbeafe)}
#quickViewBody .txqv-btn.primary{background:#2563eb;border-color:#2563eb;color:#ffffff;box-shadow:0 1px 2px rgba(37,99,235,.25)}
#quickViewBody .txqv-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8}
[data-bs-theme="dark"] #quickViewModal .modal-content,
[data-bs-theme="dark"] #quickViewModal .modal-header,
[data-bs-theme="dark"] #quickViewBody .txqv-hero,
[data-bs-theme="dark"] #quickViewBody .txqv-card{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #quickViewBody{background:#111114}
[data-bs-theme="dark"] #quickViewModal .modal-title,
[data-bs-theme="dark"] #quickViewBody .txqv-amount,
[data-bs-theme="dark"] #quickViewBody .txqv-v,
[data-bs-theme="dark"] #quickViewBody .txqv-id-chip{color:#f4f4f5}
[data-bs-theme="dark"] #quickViewBody .txqv-v-green{color:#34d399}
[data-bs-theme="dark"] #quickViewBody .txqv-id-chip,
[data-bs-theme="dark"] #quickViewBody .txqv-pre{background:#111114;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #quickViewBody .txqv-card-head,
[data-bs-theme="dark"] #quickViewBody .txqv-footer{border-color:#27272a}
[data-bs-theme="dark"] #quickViewBody .txqv-btn:not(.primary):not(.secondary){background:#18181b;border-color:#3f3f46;color:#f4f4f5}
@media (max-width: 767.98px){
    #tx-workspace .tx-kpi{padding:12px 11px;gap:8px}
    #tx-workspace .tx-kpi-label{font-size:11.5px;margin-bottom:3px}
    #tx-workspace .tx-kpi-val{font-size:17.5px;line-height:1.2}
    #tx-workspace .tx-kpi-icon{width:32px;height:32px;border-radius:8px;flex:none}
    #tx-workspace .tx-kpi-icon svg{width:16px;height:16px}
    #quickViewModal .modal-header{padding:12px 14px!important}
    #quickViewBody{padding:12px!important}
    #quickViewBody .txqv-hero{padding:13px 14px;gap:10px;margin-bottom:12px}
    #quickViewBody .txqv-amount{font-size:20px}
    #quickViewBody .txqv-hero-right{align-items:flex-start;width:100%}
    #quickViewBody .txqv-id-chip{width:100%;justify-content:space-between;font-size:12px;padding:6px 10px}
    #quickViewBody .txqv-card{padding:13px 14px}
    #quickViewBody .txqv-card-head{margin-bottom:10px;padding-bottom:8px;font-size:11.5px}
    #quickViewBody .txqv-kv-grid{gap:10px 12px}
    #quickViewBody .txqv-k{font-size:11.5px}
    #quickViewBody .txqv-v{font-size:13px}
    #quickViewBody .txqv-footer{flex-direction:column-reverse;align-items:stretch;gap:8px;margin-top:12px;padding-top:12px}
    #quickViewBody .txqv-footer-right{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%;gap:8px}
    #quickViewBody .txqv-btn{justify-content:center;width:100%;font-size:13px;height:36px}
}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">Overview<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Transactions</span></div>
                <h2 class="page-title">Transactions</h2>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="tx-workspace">
    <div class="container-xl">

        <div class="row g-2 g-md-3 tx-kpi-grid" id="transaction-summary-cards">
            <div class="col-6 col-xl-3">
                <div class="tx-kpi">
                    <div>
                        <div class="tx-kpi-label">Total Revenue</div>
                        <div class="tx-kpi-val" id="summary-revenue">৳ 0.00</div>
                    </div>
                    <div class="tx-kpi-icon green" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16.7 8a3 3 0 0 0 -2.7 -2h-4a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6h-4a3 3 0 0 1 -2.7 -2"/><path d="M12 3v3m0 12v3"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="tx-kpi">
                    <div>
                        <div class="tx-kpi-label">Successful</div>
                        <div class="tx-kpi-val" id="summary-successful">0</div>
                    </div>
                    <div class="tx-kpi-icon cobalt" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="tx-kpi">
                    <div>
                        <div class="tx-kpi-label">Pending</div>
                        <div class="tx-kpi-val" id="summary-pending">0</div>
                    </div>
                    <div class="tx-kpi-icon amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="tx-kpi">
                    <div>
                        <div class="tx-kpi-label">Failed / Canceled</div>
                        <div class="tx-kpi-val" id="summary-failed">0</div>
                    </div>
                    <div class="tx-kpi-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="sms-tabs" id="statusTabs" role="tablist" aria-label="Transaction status">
            <button type="button" role="tab" data-type="all" aria-pressed="true">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                All
            </button>
            <button type="button" role="tab" data-type="completed" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                Completed
            </button>
            <button type="button" role="tab" data-type="pending" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                Pending
            </button>
            <button type="button" role="tab" data-type="refunded" aria-pressed="false">
                <svg class="sms-outline-status-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                Refunded
            </button>
            <button type="button" role="tab" data-type="canceled" aria-pressed="false">
                <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd"/></svg>
                Canceled
            </button>
        </div>

        <div class="row row-cards">
            <div class="col-12">
                <div class="sms-panel">

                    <div class="sms-filter-strip">
                        <button type="button" class="sms-filter-icon tx-filter-badge" data-bs-toggle="offcanvas" data-bs-target="#filterOffcanvas" aria-controls="filterOffcanvas" title="Filter" aria-label="Filter transactions">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                            <span id="tx-filter-count">0</span>
                        </button>
                    </div>

                    <div class="sms-toolbar">
                        <div class="tx-toolbar-left">
                            <button type="button" class="btn btn-danger bulk-action d-none" data-bs-toggle="modal" data-bs-target="#model-bulkAction">Selected <span id="bulkActionBTN-count">(0)</span></button>
                        </div>

                        <div class="tx-toolbar-right">
                            <label class="sms-search">
                                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                                <input type="search" class="search_input" placeholder="Search" aria-label="Search transactions">
                            </label>
                            <div class="sms-tools">
                                <button type="button" class="sms-column-icon" id="tx-columns-btn" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="tx-columns-menu">
                                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive sms-table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-1 sms-check"><input class="form-check-input m-0 align-middle select-all" type="checkbox" aria-label="Select all transactions"></th>
                                    <th data-column="customer">Customer</th>
                                    <th data-column="gateway">Gateway</th>
                                    <th data-column="amount">Amount</th>
                                    <th data-column="net_amount">Net Amount</th>
                                    <th data-column="trx_id">Transaction ID</th>
                                    <th data-column="date">Date</th>
                                    <th data-column="status">Status</th>
                                    <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="table-data-list">

                            </tbody>
                        </table>
                    </div>

                    <div class="sms-footer">
                        <p class="m-0 table-data-list-entries" id="tx-summary" aria-live="polite"></p>
                        <label class="sms-per-page">Per page <select class="show_limit" aria-label="Transactions per page"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="">All</option></select></label>
                        <div class="table-data-list-pagination" id="tx-pagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="tx-columns-menu" class="sms-columns-menu" role="dialog" aria-label="Toggle columns" hidden>
        <div class="sms-columns-head">
            <span class="sms-columns-title">Columns</span>
            <button type="button" class="sms-columns-reset" id="tx-columns-reset">Reset</button>
        </div>
        <div class="sms-columns-list">
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="gateway" checked> Gateway</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="net_amount" checked> Net Amount</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="trx_id" checked> Transaction ID</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="date" checked> Date</label>
            <label class="sms-column-option"><input type="checkbox" data-col-toggle="status" checked> Status</label>
        </div>
    </div>

    <dialog id="tx-confirm" class="sms-dialog sms-confirm" aria-labelledby="tx-confirm-title">
        <form id="tx-confirm-form">
            <header><h3 id="tx-confirm-title">Confirm Action</h3></header>
            <div class="sms-dialog-body">
                <p id="tx-confirm-description">Are you sure you want to continue?</p>
                <div id="tx-confirm-error" class="sms-notice error" role="alert" hidden></div>
            </div>
            <footer>
                <button type="button" class="sms-button" data-action="close-tx-confirm">Cancel</button>
                <button type="submit" class="sms-button danger" id="tx-confirm-submit">Confirm</button>
            </footer>
        </form>
    </dialog>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="filterOffcanvas" aria-labelledby="filterOffcanvasLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title" id="filterOffcanvasLabel" style="font-size:16px;font-weight:600;">Filter Transactions</h2>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body filter-tab-data">
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="filter-status">
                <option value="">All Statuses</option>
                <option value="completed">Completed</option>
                <option value="pending">Pending</option>
                <option value="refunded">Refunded</option>
                <option value="canceled">Canceled</option>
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
            <button type="button" class="btn btn-primary" id="tx-apply-filters" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;border-radius:8px;font-weight:600;">Apply Filters</button>
            <button type="button" class="btn btn-light" id="tx-reset-filters" data-bs-dismiss="offcanvas" style="border-radius:8px;font-weight:600;">Reset</button>
        </div>
    </div>
</div>

<div class="modal fade" id="model-bulkAction" data-bs-keyboard="false" tabindex="-1" aria-labelledby="txBulkLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="txb-head-left">
                    <span class="txb-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </span>
                    <h5 class="modal-title model-bulkAction-title" id="txBulkLabel">Action for Selected Items</h5>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="txb-count-badge" id="tx-bulk-modal-count">0 selected</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <p class="txb-sub">Choose an action to apply to all selected transactions:</p>
                <input type="hidden" id="model-bulkActionID" value="">
                <div class="txb-list" role="radiogroup" aria-label="Bulk action options">
                    <?php if ($allowApprove): ?>
                    <div class="txb-option" data-bulk-val="approved" role="radio" aria-checked="false" tabindex="0">
                        <span class="txb-opt-icon green"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                        <div class="txb-opt-text">
                            <span class="txb-opt-title">Approve Selected</span>
                            <span class="txb-opt-desc">Mark selected transactions as completed</span>
                        </div>
                        <span class="txb-opt-check"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowIpn): ?>
                    <div class="txb-option" data-bulk-val="ipnsend" role="radio" aria-checked="false" tabindex="0">
                        <span class="txb-opt-icon cobalt"><svg viewBox="0 0 24 24"><path d="M4.876 13.61a4 4 0 1 0 6.124 3.39h6"/><path d="M15.066 20.502a4 4 0 1 0 1.934 -7.502c-.706 0 -1.424 .179 -2 .5l-3 -5.5"/><path d="M16 8a4 4 0 1 0 -8 0c0 1.506 .77 2.818 2 3.5l-3 5.5"/></svg></span>
                        <div class="txb-opt-text">
                            <span class="txb-opt-title">Trigger IPN for Selected</span>
                            <span class="txb-opt-desc">Resend webhook &amp; receipt notifications</span>
                        </div>
                        <span class="txb-opt-check"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowRefund): ?>
                    <div class="txb-option" data-bulk-val="refunded" role="radio" aria-checked="false" tabindex="0">
                        <span class="txb-opt-icon cobalt"><svg viewBox="0 0 24 24"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg></span>
                        <div class="txb-opt-text">
                            <span class="txb-opt-title">Refund Selected</span>
                            <span class="txb-opt-desc">Mark completed transactions as refunded</span>
                        </div>
                        <span class="txb-opt-check"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowCancel): ?>
                    <div class="txb-option" data-bulk-val="canceled" role="radio" aria-checked="false" tabindex="0">
                        <span class="txb-opt-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg></span>
                        <div class="txb-opt-text">
                            <span class="txb-opt-title">Cancel Selected</span>
                            <span class="txb-opt-desc">Cancel selected pending transactions</span>
                        </div>
                        <span class="txb-opt-check"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowDelete): ?>
                    <div class="txb-option is-danger" data-bulk-val="deleted" role="radio" aria-checked="false" tabindex="0">
                        <span class="txb-opt-icon rose"><svg viewBox="0 0 20 20" fill="currentColor" stroke="none" style="fill:currentColor;stroke:none;"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></span>
                        <div class="txb-opt-text">
                            <span class="txb-opt-title">Delete Selected</span>
                            <span class="txb-opt-desc">Permanently remove selected records</span>
                        </div>
                        <span class="txb-opt-check"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="txb-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="txb-btn primary model-bulkAction-btn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickViewModalLabel">
                    <span class="txqv-head-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/><path d="M9 7h1"/><path d="M9 13h6"/><path d="M13 17h2"/></svg>
                    </span>
                    Transaction Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="quickViewBody">
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-cfasync="false">
(function ($) {
    var ENDPOINT_URL    = <?= json_encode($site_url . $path_admin . '/dashboard'); ?>;
    var COL_STORAGE_KEY = 'profess0rpay_tx_columns_v1';
    var allowEdit       = <?= $allowEdit ? 'true' : 'false' ?>;
    var allowDelete     = <?= $allowDelete ? 'true' : 'false' ?>;
    var allowApprove    = <?= $allowApprove ? 'true' : 'false' ?>;

    var VIEW_ICON   = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>';
    var DELETE_ICON = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

    var currentPage   = 1;
    var searchTimer   = null;
    var pendingMode   = ''; // 'delete' | 'approved' | 'canceled'
    var pendingItemId = '';

    $(document).off('.txPage');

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

    function showNotice(type, title, description) {
        var isSuccess = type === 'success';
        var svg = isSuccess
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M9 12l2 2l4 -4"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>';
        if (typeof createToast === 'function') {
            createToast({
                title: title || (isSuccess ? 'Done' : 'Something Wrong!'),
                description: description || 'For further assistance, please contact our support team.',
                svg: svg,
                timeout: 5500,
                top: 70
            });
        }
    }

    function gatewayTone(name) {
        var s = String(name || '').toLowerCase();
        if (s.indexOf('bkash') !== -1) return 'bkash';
        if (s.indexOf('nagad') !== -1) return 'nagad';
        if (s.indexOf('rocket') !== -1) return 'rocket';
        if (s.indexOf('upay') !== -1) return 'upay';
        if (s.indexOf('cellfin') !== -1) return 'cellfin';
        if (s.indexOf('bank') !== -1 || s.indexOf('city') !== -1 || s.indexOf('brac') !== -1 || s.indexOf('dbbl') !== -1) return 'bank';
        return 'default';
    }

    function readHiddenCols() {
        try {
            var raw = localStorage.getItem(COL_STORAGE_KEY);
            if (!raw) return [];
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed.hidden) ? parsed.hidden : [];
        } catch (e) {
            return [];
        }
    }

    function writeHiddenCols(hidden) {
        try {
            localStorage.setItem(COL_STORAGE_KEY, JSON.stringify({ hidden: hidden }));
        } catch (e) {}
    }

    function applyColumnsState() {
        var workspace = document.getElementById('tx-workspace');
        if (!workspace) return;
        var hidden = readHiddenCols();
        ['gateway', 'net_amount', 'trx_id', 'date', 'status'].forEach(function (col) {
            workspace.classList.toggle('tx-hide-' + col, hidden.indexOf(col) !== -1);
            var cb = document.querySelector('#tx-columns-menu input[data-col-toggle="' + col + '"]');
            if (cb) cb.checked = hidden.indexOf(col) === -1;
        });
    }

    function closeColumnsMenu() {
        var menu = document.getElementById('tx-columns-menu');
        var btn  = document.getElementById('tx-columns-btn');
        if (menu) menu.hidden = true;
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }

    function positionColumnsMenu() {
        var btn  = document.getElementById('tx-columns-btn');
        var menu = document.getElementById('tx-columns-menu');
        if (!btn || !menu) return;
        var rect = btn.getBoundingClientRect();
        var w = menu.offsetWidth || 210;
        menu.style.left = Math.min(window.innerWidth - w - 12, Math.max(12, rect.right - w)) + 'px';
        menu.style.top  = (rect.bottom + 8) + 'px';
    }

    function updateFilterBadge() {
        var count = 0;
        if (($('#filter-status').val() || '') !== '') count++;
        if (($('#filter-created-from').val() || '') !== '') count++;
        if (($('#filter-created-until').val() || '') !== '') count++;
        var el = document.getElementById('tx-filter-count');
        if (el) {
            el.textContent = String(count);
            el.classList.toggle('has-active', count > 0);
        }
    }

    function updateSelectionState() {
        var boxes   = document.querySelectorAll('#tx-workspace .rowCheckbox');
        var checked = document.querySelectorAll('#tx-workspace .rowCheckbox:checked').length;
        var allCb   = document.querySelector('#tx-workspace .select-all');
        var bulkBtn = document.querySelector('#tx-workspace .bulk-action');
        var countEl = document.getElementById('bulkActionBTN-count');
        var modalCountEl = document.getElementById('tx-bulk-modal-count');
        if (allCb) allCb.checked = boxes.length > 0 && checked === boxes.length;
        if (countEl) countEl.textContent = '(' + checked + ')';
        if (modalCountEl) modalCountEl.textContent = checked + ' selected';
        if (bulkBtn) bulkBtn.classList.toggle('d-none', checked === 0);
    }

    function setBulkOption(val) {
        var input = document.getElementById('model-bulkActionID');
        if (input) input.value = val || '';
        document.querySelectorAll('#model-bulkAction .txb-option').forEach(function (opt) {
            var match = opt.getAttribute('data-bulk-val') === val;
            opt.classList.toggle('is-selected', match);
            opt.setAttribute('aria-checked', match ? 'true' : 'false');
        });
        var confirmBtn = document.querySelector('#model-bulkAction .model-bulkAction-btn');
        if (confirmBtn) {
            confirmBtn.classList.toggle('danger', val === 'deleted');
            confirmBtn.classList.toggle('primary', val !== 'deleted');
        }
    }

    function getActiveTabType() {
        var btn = document.querySelector('#tx-workspace #statusTabs button[aria-pressed="true"]');
        return btn ? (btn.getAttribute('data-type') || 'all') : 'all';
    }

    function renderEmptyPagination() {
        $('#tx-pagination').html(
            '<ul class="pagination m-0 ms-auto">' +
                '<li class="page-item disabled"><button type="button" class="page-link" disabled><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"><path d="M15 6l-6 6l6 6"></path></svg></button></li>' +
                '<li class="page-item active"><button type="button" class="page-link" data-page="1">1</button></li>' +
                '<li class="page-item disabled"><button type="button" class="page-link" disabled><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1"><path d="M9 6l6 6l-6 6"></path></svg></button></li>' +
            '</ul>'
        );
    }

    function renderRow(item) {
        var id       = esc(item.id);
        var rawName  = String(item.name || '').trim();
        var custName = (rawName && rawName !== '--') ? rawName : 'Guest';
        var initials = custName.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'GU';
        var contact  = (item.email && String(item.email).trim() !== '' && item.email !== '--') ? item.email : ((item.mobile && item.mobile !== '--') ? item.mobile : '');
        var gwRaw    = String(item.gateway || '').trim();
        var gwHtml   = (gwRaw && gwRaw !== '--')
            ? '<span class="tx-gw-pill tone-' + gatewayTone(gwRaw) + '">' + esc(gwRaw) + '</span>' + (item.is_temporary ? '<span class="tx-temp-badge">Temp Link</span>' : '')
            : '<span class="tx-muted">&mdash;</span>';
        var trxRaw   = String(item.trx_id || '').trim();
        var trxHtml  = (trxRaw && trxRaw !== '--') ? '<span class="tx-trx-text">' + esc(trxRaw) + '</span>' : '<span class="tx-muted">&mdash;</span>';
        var stRaw    = String(item.status || '').toLowerCase();
        var stLabel  = stRaw ? (stRaw.charAt(0).toUpperCase() + stRaw.slice(1)) : 'Unknown';
        var clickAttr = allowEdit ? ' class="tx-open-view" data-id="' + id + '" style="cursor:pointer;"' : '';

        var pendingBtns = (stRaw === 'pending' && allowApprove)
            ? '<button type="button" class="tx-quick-btn approve tx-quick-act" data-id="' + id + '" data-mode="approved" title="Approve" aria-label="Approve"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></button>' +
              '<button type="button" class="tx-quick-btn reject tx-quick-act" data-id="' + id + '" data-mode="canceled" title="Reject" aria-label="Reject"><svg viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>'
            : '';
        var viewBtn = allowEdit
            ? '<button type="button" class="sms-link tx-open-view" data-id="' + id + '">' + VIEW_ICON + 'View</button>'
            : '';
        var deleteBtn = allowDelete
            ? '<button type="button" class="sms-link sms-delete-link tx-delete-btn" data-id="' + id + '">' + DELETE_ICON + 'Delete</button>'
            : '';

        return '<tr data-id="' + id + '">' +
            '<td class="sms-check"><input class="form-check-input m-0 align-middle rowCheckbox" type="checkbox" aria-label="Select transaction"></td>' +
            '<td data-column="customer"' + clickAttr + '>' +
                '<div class="tx-cust-wrap">' +
                    '<span class="tx-avatar">' + esc(initials) + '</span>' +
                    '<div><div class="tx-cust-name">' + esc(custName) + '</div>' + (contact ? '<div class="tx-cust-sub">' + esc(contact) + '</div>' : '') + '</div>' +
                '</div>' +
            '</td>' +
            '<td data-column="gateway"' + clickAttr + '>' + gwHtml + '</td>' +
            '<td data-column="amount"' + clickAttr + '><span class="tx-amt">' + esc(item.amount) + '</span></td>' +
            '<td data-column="net_amount"' + clickAttr + '><span class="tx-net">' + esc(item.net_amount) + '</span></td>' +
            '<td data-column="trx_id"' + clickAttr + '>' + trxHtml + '</td>' +
            '<td data-column="date"' + clickAttr + '><span class="tx-date">' + esc(item.created_date) + '</span></td>' +
            '<td data-column="status"' + clickAttr + '><span class="tx-status ' + esc(stRaw) + '">' + esc(stLabel) + '</span></td>' +
            '<td class="sms-action-cell"><div class="sms-inline-actions">' + pendingBtns + viewBtn + deleteBtn + '</div></td>' +
        '</tr>';
    }

    function load_data_list(page) {
        currentPage = page || 1;
        updateFilterBadge();
        var tbody = $('#tx-workspace .table-data-list');
        tbody.html('<tr><td colspan="9" class="text-center text-muted"><div class="spinner-border text-primary" style="margin:48px;"><span class="visually-hidden">Loading...</span></div></td></tr>');

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: {
                action: 'transaction-list',
                csrf_token: getCsrf(),
                search_input: $('#tx-workspace .search_input').val() || '',
                show_limit: $('#tx-workspace .show_limit').val(),
                tabType: getActiveTabType(),
                page: currentPage,
                filter_status: $('#filter-status').val() || '',
                filter_start: $('#filter-created-from').val() || '',
                filter_end: $('#filter-created-until').val() || ''
            },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.summary) {
                    var elRev  = document.getElementById('summary-revenue');
                    var elSucc = document.getElementById('summary-successful');
                    var elPend = document.getElementById('summary-pending');
                    var elFail = document.getElementById('summary-failed');
                    if (elRev)  elRev.textContent  = res.summary.revenue;
                    if (elSucc) elSucc.textContent = res.summary.successful;
                    if (elPend) elPend.textContent = res.summary.pending;
                    if (elFail) elFail.textContent = res.summary.failed;
                }

                if (res && res.status === 'true' && Array.isArray(res.response) && res.response.length > 0) {
                    tbody.html(res.response.map(renderRow).join(''));
                    $('#tx-summary').html(res.datatableInfo || '');
                    $('#tx-pagination').html(res.pagination || '');
                } else {
                    var title = esc((res && res.title) || 'No transactions found');
                    var msg   = esc((res && res.message) || 'Try adjusting your search or status filter.');
                    tbody.html(
                        '<tr><td colspan="9"><div class="sms-empty">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;color:#a1a1aa;margin-bottom:8px;"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>' +
                            '<strong>' + title + '</strong><p class="m-0">' + msg + '</p>' +
                        '</div></td></tr>'
                    );
                    $('#tx-summary').html('Showing <strong>0 to 0</strong> of <strong>0 entries</strong>');
                    renderEmptyPagination();
                }

                var allCb = document.querySelector('#tx-workspace .select-all');
                if (allCb) allCb.checked = false;
                updateSelectionState();
            },
            error: function () {
                tbody.html('<tr><td colspan="9"><div class="sms-empty"><strong>Unable to load transactions</strong><p class="m-0">Please try again.</p></div></td></tr>');
                showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    }

    function openQuickView(id) {
        if (!id) return;
        $('#quickViewModal').modal('show');
        var body = document.getElementById('quickViewBody');
        if (body) body.innerHTML = '<div class="text-center my-5"><div class="spinner-border text-primary" role="status"></div></div>';

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: { action: 'transaction-quick-view', csrf_token: getCsrf(), t_id: id },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (body) {
                    body.innerHTML = (res && res.status === 'true')
                        ? res.html
                        : '<div class="p-4 text-center text-danger">' + esc((res && res.message) || 'Transaction not found.') + '</div>';
                }
            },
            error: function () {
                if (body) body.innerHTML = '<div class="p-4 text-center text-danger">Failed to load details.</div>';
            }
        });
    }

    function openConfirm(mode, itemId) {
        pendingMode   = mode;
        pendingItemId = itemId;
        var dialog = document.getElementById('tx-confirm');
        var title  = document.getElementById('tx-confirm-title');
        var desc   = document.getElementById('tx-confirm-description');
        var err    = document.getElementById('tx-confirm-error');
        var submit = document.getElementById('tx-confirm-submit');
        if (!dialog) return;

        if (mode === 'approved') {
            if (title) title.textContent = 'Approve transaction?';
            if (desc)  desc.textContent  = 'Mark this transaction as completed?';
            if (submit) { submit.className = 'sms-button approve-btn'; submit.textContent = 'Approve'; }
        } else if (mode === 'canceled') {
            if (title) title.textContent = 'Reject transaction?';
            if (desc)  desc.textContent  = 'Reject and cancel this transaction? This cannot be undone.';
            if (submit) { submit.className = 'sms-button danger'; submit.textContent = 'Reject'; }
        } else {
            if (title) title.textContent = 'Delete transaction?';
            if (desc)  desc.textContent  = 'Permanently delete this transaction record? This cannot be undone.';
            if (submit) { submit.className = 'sms-button danger'; submit.textContent = 'Delete transaction'; }
        }
        if (err) { err.hidden = true; err.textContent = ''; }
        if (submit) submit.disabled = false;
        dialog.showModal();
    }

    function closeConfirm() {
        var dialog = document.getElementById('tx-confirm');
        if (dialog && dialog.open) dialog.close();
        pendingMode = '';
        pendingItemId = '';
    }

    function pp_copy(text, msg, el) {
        if (el) {
            var orig = el.innerHTML;
            el.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#059669" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
            setTimeout(function () { el.innerHTML = orig; }, 1400);
        }
        if (!text) {
            showNotice('error', 'Error', 'No content to copy');
            return;
        }
        var ok = function () { showNotice('success', 'Copied', msg || 'Copied!'); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(ok);
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); ok(); } catch (e) {}
            document.body.removeChild(ta);
        }
    }

    function ipnItem(ItemID) {
        var btn = document.querySelector('.btnIpnItem-' + ItemID);
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';
        }
        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: { action: 'transaction-ipn', csrf_token: getCsrf(), ItemID: ItemID },
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && (res.status === 'true' || res.status === true)) {
                    showNotice('success', res.title || 'Webhook Sent', res.message);
                } else {
                    showNotice('error', res && res.title, res && res.message);
                }
                if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            },
            error: function () {
                showNotice('error', 'Error', 'Network error or server unavailable.');
                if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            }
        });
    }

    function filter_hide_show_reset(className) {
        var container = document.querySelector('.' + className);
        if (!container) return;
        container.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        container.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
        load_data_list(1);
    }

    $(document).on('click.txPage', '#tx-workspace #statusTabs button', function () {
        var btn = this;
        document.querySelectorAll('#tx-workspace #statusTabs button').forEach(function (b) {
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        load_data_list(1);
    });

    $(document).on('input.txPage search.txPage', '#tx-workspace .search_input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { load_data_list(1); }, 260);
    });

    $(document).on('change.txPage', '#tx-workspace .show_limit', function () {
        load_data_list(1);
    });

    $(document).on('click.txPage', '#tx-pagination button[data-page]', function () {
        var page = $(this).data('page');
        if (page) load_data_list(page);
    });

    $(document).on('click.txPage', '#tx-apply-filters', function () {
        load_data_list(1);
    });

    $(document).on('click.txPage', '#tx-reset-filters', function () {
        filter_hide_show_reset('filter-tab-data');
    });

    $(document).on('change.txPage', '#tx-workspace .select-all', function () {
        var checked = this.checked;
        document.querySelectorAll('#tx-workspace .rowCheckbox').forEach(function (cb) { cb.checked = checked; });
        updateSelectionState();
    });

    $(document).on('change.txPage', '#tx-workspace .rowCheckbox', function () {
        updateSelectionState();
    });

    $(document).on('click.txPage', '#tx-workspace .tx-open-view', function () {
        openQuickView(this.getAttribute('data-id'));
    });

    $(document).on('click.txPage', '#tx-workspace .tx-delete-btn', function () {
        openConfirm('delete', this.getAttribute('data-id'));
    });

    $(document).on('click.txPage', '#tx-workspace .tx-quick-act', function () {
        openConfirm(this.getAttribute('data-mode'), this.getAttribute('data-id'));
    });

    $(document).on('click.txPage', '[data-action="close-tx-confirm"]', function () {
        closeConfirm();
    });

    $(document).on('click.txPage', '#tx-columns-btn', function (e) {
        e.stopPropagation();
        var menu = document.getElementById('tx-columns-menu');
        if (!menu) return;
        if (menu.hidden) {
            menu.hidden = false;
            this.setAttribute('aria-expanded', 'true');
            positionColumnsMenu();
        } else {
            closeColumnsMenu();
        }
    });

    $(document).on('click.txPage', '#tx-columns-menu', function (e) { e.stopPropagation(); });

    $(document).on('change.txPage', '#tx-columns-menu input[data-col-toggle]', function () {
        var col = this.getAttribute('data-col-toggle');
        var hidden = readHiddenCols().filter(function (c) { return c !== col; });
        if (!this.checked) hidden.push(col);
        writeHiddenCols(hidden);
        applyColumnsState();
    });

    $(document).on('click.txPage', '#tx-columns-reset', function () {
        writeHiddenCols([]);
        applyColumnsState();
    });

    $(document).on('click.txPage', function (e) {
        var menu = document.getElementById('tx-columns-menu');
        var btn  = document.getElementById('tx-columns-btn');
        if (menu && !menu.hidden && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
            closeColumnsMenu();
        }
        var dialog = document.getElementById('tx-confirm');
        if (dialog && dialog.open && e.target === dialog) {
            closeConfirm();
        }
    });

    $(document).on('keydown.txPage', function (e) {
        if (e.key === 'Escape') closeColumnsMenu();
    });

    $(document).on('submit.txPage', '#tx-confirm-form', function (e) {
        e.preventDefault();
        if (!pendingItemId || !pendingMode) return;

        var err    = document.getElementById('tx-confirm-error');
        var submit = document.getElementById('tx-confirm-submit');
        if (err) { err.hidden = true; err.textContent = ''; }
        if (submit) { submit.disabled = true; submit.textContent = 'Processing...'; }

        var payload = pendingMode === 'delete'
            ? { action: 'transaction-delete', csrf_token: getCsrf(), ItemID: pendingItemId }
            : { action: 'transaction-bulk-action', csrf_token: getCsrf(), actionID: pendingMode, selected_ids: JSON.stringify([pendingItemId]) };

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: payload,
            dataType: 'json',
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    closeConfirm();
                    showNotice('success', res.title, res.message);
                    load_data_list(currentPage);
                } else {
                    if (err) { err.textContent = (res && res.message) || 'Action failed.'; err.hidden = false; }
                    if (submit) { submit.disabled = false; submit.textContent = 'Confirm'; }
                }
            },
            error: function () {
                if (err) { err.textContent = 'Network error. Please try again.'; err.hidden = false; }
                if (submit) { submit.disabled = false; submit.textContent = 'Confirm'; }
            }
        });
    });

    $(document).on('click.txPage', '#model-bulkAction .txb-option', function () {
        setBulkOption(this.getAttribute('data-bulk-val'));
    });

    $(document).on('keydown.txPage', '#model-bulkAction .txb-option', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            setBulkOption(this.getAttribute('data-bulk-val'));
        }
    });

    $(document).on('click.txPage', '.model-bulkAction-btn', function () {
        var confirmInput = document.querySelector('#my-action-confirmation-btn');
        var confirmVal   = confirmInput ? confirmInput.value : '';
        var actionID     = (document.querySelector('#model-bulkActionID') || {}).value || '';

        if (!actionID) {
            showNotice('error', 'Action Required', 'You haven’t selected any action. Please choose one to proceed.');
            return;
        }

        var selectedRows = Array.from(document.querySelectorAll('#tx-workspace .rowCheckbox:checked'))
            .map(function (cb) { return cb.closest('tr').dataset.id; })
            .filter(Boolean);

        if (confirmVal !== '') {
            var modalBtn = document.querySelector('#model-my-action-confirmation-btn');
            var origBtn  = modalBtn ? modalBtn.innerHTML : '';
            if (modalBtn) modalBtn.innerHTML = '<div class="spinner-border spinner-border-sm text-white" role="status"><span class="visually-hidden">Loading...</span></div>';

            $.ajax({
                type: 'POST',
                url: ENDPOINT_URL,
                data: { action: 'transaction-bulk-action', csrf_token: getCsrf(), actionID: actionID, selected_ids: JSON.stringify(selectedRows) },
                dataType: 'json',
                success: function (res) {
                    closeAllBootstrapModals();
                    if (confirmInput) confirmInput.value = '';
                    setBulkOption('');
                    if (modalBtn) modalBtn.innerHTML = origBtn;
                    syncCsrf(res && res.csrf_token);
                    if (res && res.status === 'true') {
                        showNotice('success', res.title, res.message);
                        load_data_list(1);
                    } else {
                        showNotice('error', res && res.title, res && res.message);
                    }
                },
                error: function () {
                    if (modalBtn) modalBtn.innerHTML = origBtn;
                    showNotice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
                }
            });
        } else {
            var btnTone = actionID === 'deleted' ? 'btn-danger' : 'btn-primary';
            show_action_confirmation_tab('model-bulkAction-btn', 'Confirm Bulk Action', 'Confirm', btnTone);
        }
    });

    window.load_data_list        = load_data_list;
    window.openQuickView         = openQuickView;
    window.deleteItem            = function (id) { openConfirm('delete', id); };
    window.quickActionItem       = function (id, mode) { openConfirm(mode, id); };
    window.pp_copy               = pp_copy;
    window.ipnItem               = ipnItem;
    window.filter_hide_show_reset = filter_hide_show_reset;

    applyColumnsState();
    load_data_list(1);
})(jQuery);
</script>
