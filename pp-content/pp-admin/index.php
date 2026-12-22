<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if ($global_user_login == true) {
        if (function_exists('pp_ensure_legacy_admin_roles') && ($global_user_response['response'][0]['role'] ?? '') === '') {
            pp_ensure_legacy_admin_roles();
            $global_user_response['response'][0]['role'] = 'admin';
        }
        if (isset($_GET['pp_plugin_dl'])) {
            if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied'); }
            $ppPluginMap = [
                'woocommerce' => 'profess0rpay-woocommerce.zip',
                'whmcs'       => 'profess0rpay-whmcs.zip',
                'smm'         => 'profess0rpay-smm.zip',
                'sdk'         => 'profess0rpay-sdk.zip',
            ];
            $ppPluginKey = strtolower(trim((string) $_GET['pp_plugin_dl']));
            if (!isset($ppPluginMap[$ppPluginKey])) {
                http_response_code(404);
                exit('Plugin not found');
            }
            $ppPluginFile = $ppPluginMap[$ppPluginKey];
            $ppPluginPath = realpath(__DIR__ . '/../../plugins/' . $ppPluginFile);
            $ppPluginsRoot = realpath(__DIR__ . '/../../plugins');
            if (!$ppPluginPath || !$ppPluginsRoot || strpos($ppPluginPath, $ppPluginsRoot) !== 0 || !is_file($ppPluginPath)) {
                http_response_code(404);
                exit('Plugin archive missing');
            }
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $ppPluginFile . '"');
            header('Content-Length: ' . filesize($ppPluginPath));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($ppPluginPath);
            exit();
        }
    } else {
        if ($global_user_2fa == true) {
?>
            <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/2fa";</script>
<?php
            exit();
        }else{
?>
            <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/login";</script>
<?php
            exit();
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>assets/js/pp-theme.js?v=1" data-admin-theme></script>
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="theme-color" content="#ffffff">
    <?php
        $has_custom_brand_favicon = (!empty($global_response_brand['response'][0]['favicon']) && $global_response_brand['response'][0]['favicon'] !== '--');
        $current_active_favicon = $has_custom_brand_favicon
            ? $global_response_brand['response'][0]['favicon']
            : ($professorpay_favicon ?? (rtrim($site_url, '/') . '/assets/images/default_favicon.png'));
        $pwa_icon_192 = $has_custom_brand_favicon ? $current_active_favicon : (rtrim($site_url, '/') . '/assets/images/pwa-icon-192.png?v=2');
        $pwa_icon_512 = $has_custom_brand_favicon ? $current_active_favicon : (rtrim($site_url, '/') . '/assets/images/pwa-icon-512.png?v=2');
        $pwa_app_name = (!empty($global_response_brand['response'][0]['name']) && $global_response_brand['response'][0]['name'] !== '--')
            ? $global_response_brand['response'][0]['name'] . ' Admin'
            : 'Profess0rPay Admin';
    ?>
    <link rel="shortcut icon" href="<?= htmlspecialchars($current_active_favicon, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" href="<?= htmlspecialchars($current_active_favicon, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($current_active_favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php
        $manifestData = [
            "name" => $pwa_app_name,
            "short_name" => "Admin Panel",
            "description" => "Profess0rPay Admin Dashboard",
            "start_url" => rtrim($site_url, '/').'/'.$path_admin,
            "display" => "standalone",
            "background_color" => "#ffffff",
            "theme_color" => "#ffffff",
            "icons" => [
                [
                    "src" => $pwa_icon_192,
                    "sizes" => "192x192",
                    "type" => "image/png",
                    "purpose" => "any"
                ],
                [
                    "src" => $pwa_icon_512,
                    "sizes" => "512x512",
                    "type" => "image/png",
                    "purpose" => "any"
                ]
            ]
        ];
        $manifestBase64 = base64_encode(json_encode($manifestData));
    ?>
    <link rel="manifest" href="data:application/manifest+json;base64,<?php echo $manifestBase64; ?>">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?php echo $site_url ?>sw.js');
            });
        }
    </script>
    <link rel="stylesheet" href="<?php echo $site_url ?>assets/css/tabler.min.css?v=1.7" />
    <link rel="stylesheet" href="<?php echo $site_url ?>assets/css/choices.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-flags.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-payments.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-socials.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-vendors.min.css" />

    <style>
      @import url("<?php echo $site_url ?>assets/css/inter.css");
    </style>
    <style>
        :root{
            --tblr-font-monospace: Monaco, Consolas, Liberation Mono, Courier New, monospace;
            --tblr-font-sans-serif: Inter Var, Inter, -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif;
            --tblr-font-serif: Georgia, Times New Roman, times, serif;
            --tblr-font-comic: Comic Sans MS, Comic Sans, Chalkboard SE, Comic Neue, sans-serif, cursive;
        }
        html {
            overflow-y: scroll;
            scrollbar-gutter: stable;
        }
        body, body.modal-open { padding-right: 0 !important; }
        /* Smooth, zero-shake SPA tab transitions & uniform workspace width */
        .root-print {
            transition: opacity .15s cubic-bezier(.16, 1, .3, 1);
        }
        .root-print.pp-nav-loading {
            opacity: .55;
            pointer-events: none;
        }
        .root-print.pp-nav-swapping {
            opacity: 0 !important;
            transition: none !important;
        }
        .root-print > [id$="-workspace"] {
            width: 100% !important;
            max-width: none !important;
            margin-inline: 0 !important;
            padding-top: 0 !important;
        }
        #ppNavProgress {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 2.5px;
            z-index: 2050;
            pointer-events: none;
            background: linear-gradient(90deg, #0151f9, #3b82f6, #06b6d4);
            transform-origin: left center;
            transform: scaleX(0);
            opacity: 0;
            transition: transform .28s cubic-bezier(.22, 1, .36, 1), opacity .18s ease;
        }
        #ppNavProgress.is-active {
            opacity: 1;
            transform: scaleX(.72);
        }
        #ppNavProgress.is-done {
            opacity: 0;
            transform: scaleX(1);
            transition: transform .14s ease-out, opacity .22s ease .12s;
        }
        
        .admin-sticky-header {
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        #sidebarMenu {
            max-width: 310px;
            width: 100%;
            scrollbar-width: thin;
            scrollbar-color: transparent transparent;
        }
        #sidebarMenu:hover {
            scrollbar-color: #d4d4d8 transparent;
        }
        #sidebarMenu::-webkit-scrollbar {
            width: 5px;
        }
        #sidebarMenu::-webkit-scrollbar-track {
            background: transparent;
        }
        #sidebarMenu::-webkit-scrollbar-thumb {
            background: transparent;
            border-radius: 9999px;
        }
        #sidebarMenu:hover::-webkit-scrollbar-thumb {
            background: #d4d4d8;
        }
        #sidebarMenu ul{
            padding: 12px 10px;
        }
        #sidebarMenu li.nav-item a.nav-link{
            height: 40px;
            padding: 0 11px;
            border-radius: 8px !important;
            color: var(--pp-dark-muted, #52525b);
            font-size: 15px;
            font-weight: 500;
            transition: background .15s, color .15s;
        }
        #sidebarMenu li.nav-item a.nav-link:hover{
            background: var(--pp-dark-soft, #f1f5f9) !important;
            color: var(--pp-dark-ink, #09090b) !important;
        }
        #sidebarMenu li.nav-item a.nav-link.active,
        #sidebarMenu li.nav-item.active > a.nav-link{
            background: var(--pp-dark-blue-bg, #eff6ff) !important;
            color: var(--pp-dark-blue, #2563eb) !important;
            font-weight: 600;
        }
        #sidebarMenu li.nav-item a.nav-link.active .nav-link-icon,
        #sidebarMenu li.nav-item.active > a.nav-link .nav-link-icon{
            color: var(--pp-dark-blue, #2563eb) !important;
        }
        #sidebarMenu li.nav-item a .nav-link-icon{
            width: 1.35rem;
            min-width: 1.35rem;
            height: 1.35rem;
            margin-right: .15rem;
            color: var(--pp-dark-muted, #71717a);
            transition: color .15s;
        }
        #sidebarMenu li.nav-item a.nav-link:hover .nav-link-icon{
            color: var(--pp-dark-ink, #18181b);
        }
        #sidebarMenu li.nav-item a .nav-link-icon svg{
            width: 20px;
            min-width: 20px;
            height: 20px;
            display: block;
            flex-shrink: 0;
        }
        #sidebarMenu .offcanvas-body > ul.nav{
            padding: 12px 10px 24px;
            gap: 2px !important;
        }
        #sidebarMenu .offcanvas-body > ul.nav > .nav-item.dropdown{
            margin-bottom: 14px !important;
            margin-top: 2px !important;
        }
        #sidebarMenu .pp-brand-switcher{
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 12px !important;
            padding: 8px 10px !important;
            height: auto !important;
            box-shadow: 0 1px 2px rgba(15,23,42,.04);
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
            gap: 10px;
        }
        #sidebarMenu .pp-brand-switcher:hover{
            border-color: var(--pp-dark-line-strong, #d4d4d8);
            background: var(--pp-dark-soft, #fafafa) !important;
        }
        #sidebarMenu .pp-brand-switcher[aria-expanded="true"]{
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }
        #sidebarMenu .pp-brand-avatar{
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 50%;
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            border: none;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            color: #ffffff;
            background-color: #2563eb;
            flex-shrink: 0;
        }
        #sidebarMenu .pp-brand-meta{
            min-width: 0;
            flex: 1 1 auto;
        }
        #sidebarMenu .pp-brand-name{
            font-size: 13.5px;
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }
        #sidebarMenu .pp-brand-sub{
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 2px;
            font-size: 11.5px;
            color: #64748b;
            line-height: 1.2;
        }
        #sidebarMenu .pp-brand-dot{
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #10b981;
            flex-shrink: 0;
        }
        #sidebarMenu .pp-brand-chev{
            width: 15px;
            height: 15px;
            color: var(--pp-dark-muted, #71717a);
            flex-shrink: 0;
            transition: transform .15s ease, color .15s ease;
        }
        #sidebarMenu .pp-brand-switcher[aria-expanded="true"] .pp-brand-chev{
            color: #2563eb;
        }
        #sidebarMenu .pp-brand-menu{
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            left: 0 !important;
            right: 0 !important;
            box-sizing: border-box;
            padding: 6px !important;
            margin-top: 6px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 14px !important;
            background: #ffffff !important;
            box-shadow: 0 14px 34px rgba(15,23,42,.12), 0 2px 8px rgba(15,23,42,.05) !important;
            overflow: hidden;
        }
        #sidebarMenu .pp-brand-menu-head{
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 4px 8px 6px;
        }
        #sidebarMenu .pp-brand-menu-label{
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }
        #sidebarMenu .pp-brand-count{
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            background: #f1f5f9;
            padding: 1px 7px;
            border-radius: 999px;
        }
        #sidebarMenu .pp-brand-search-wrap{
            position: relative;
            padding: 2px 4px 6px;
        }
        #sidebarMenu .pp-brand-search-icon{
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-60%);
            width: 13px;
            height: 13px;
            color: #94a3b8;
            pointer-events: none;
        }
        #sidebarMenu .pp-brand-search{
            width: 100%;
            height: 32px;
            padding: 0 10px 0 30px;
            font-size: 12.5px;
            color: #0f172a;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            outline: none;
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
        }
        #sidebarMenu .pp-brand-search:focus{
            background: #ffffff;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2.5px rgba(37,99,235,.12);
        }
        #sidebarMenu .pp-brand-list{
            max-height: 228px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 2px 0;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        #sidebarMenu .pp-brand-list::-webkit-scrollbar{ width: 4px; }
        #sidebarMenu .pp-brand-list::-webkit-scrollbar-thumb{ background: #cbd5e1; border-radius: 999px; }
        #sidebarMenu .pp-brand-item{
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 8px !important;
            border-radius: 9px !important;
            color: #1e293b;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: background .12s ease, color .12s ease;
            cursor: pointer;
        }
        #sidebarMenu .pp-brand-item:hover{
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }
        #sidebarMenu .pp-brand-item.is-active{
            background: rgba(37,99,235,.08) !important;
            color: #1d4ed8 !important;
            font-weight: 600;
            cursor: default;
        }
        #sidebarMenu .pp-brand-item-icon{
            width: 26px;
            height: 26px;
            min-width: 26px;
            border-radius: 7px;
            background-size: cover;
            background-position: center;
            border: 1px solid rgba(15,23,42,.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            color: #ffffff;
            background-color: #475569;
            flex-shrink: 0;
        }
        #sidebarMenu .pp-brand-item.is-active .pp-brand-item-icon{
            border-color: rgba(37,99,235,.25);
        }
        #sidebarMenu .pp-brand-item-info{
            min-width: 0;
            flex: 1 1 auto;
        }
        #sidebarMenu .pp-brand-item-title{
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }
        #sidebarMenu .pp-brand-item-sub{
            font-size: 11px;
            font-weight: 400;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
            margin-top: 1px;
        }
        #sidebarMenu .pp-brand-check{
            width: 15px;
            height: 15px;
            color: #2563eb;
            flex-shrink: 0;
        }
        #sidebarMenu .pp-brand-empty{
            padding: 16px 8px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }
        #sidebarMenu .pp-brand-footer{
            margin-top: 5px;
            padding-top: 5px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        #sidebarMenu .pp-brand-action{
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 8px !important;
            border-radius: 9px !important;
            font-size: 12.5px;
            font-weight: 500;
            color: #475569;
            text-decoration: none;
            transition: background .12s ease, color .12s ease;
        }
        #sidebarMenu .pp-brand-action:hover{
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }
        #sidebarMenu .pp-brand-action-ico{
            width: 24px;
            height: 24px;
            min-width: 24px;
            border-radius: 7px;
            background: #f1f5f9;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        #sidebarMenu .pp-brand-action.is-create .pp-brand-action-ico{
            background: rgba(37,99,235,.10);
            color: #2563eb;
        }
        #sidebarMenu .pp-brand-action.is-create:hover{
            color: #1d4ed8 !important;
        }
        #sidebarMenu .pp-tx-badge{
            background: var(--pp-dark-red-bg, #fff1f2) !important;
            color: var(--pp-dark-red, #dc2626) !important;
            border: 1px solid var(--pp-dark-red-line, #fecdd3);
            font-size: 11.5px;
            font-weight: 700;
            padding: 2px 7px;
            line-height: 1.3;
        }
        .page-wrapper > .root-print,
        .page-wrapper > footer.footer{
            max-width: none !important;
        }
        #sidebarMenu li.card-title{
            margin: 14px 0 4px 11px !important;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--pp-dark-muted, #71717a);
        }
        [data-bs-theme="dark"] #sidebarMenu:hover { scrollbar-color: #3f3f46 transparent; }
        [data-bs-theme="dark"] #sidebarMenu:hover::-webkit-scrollbar-thumb { background: #3f3f46; }
        [data-bs-theme="dark"] #sidebarMenu li.nav-item a.nav-link { color: #a1a1aa; }
        [data-bs-theme="dark"] #sidebarMenu li.nav-item a.nav-link:hover { background: var(--pp-dark-surface, #1f2937) !important; color: #f4f4f5 !important; }
        [data-bs-theme="dark"] #sidebarMenu li.nav-item a.nav-link.active,
        [data-bs-theme="dark"] #sidebarMenu li.nav-item.active > a.nav-link { background: rgba(37,99,235,.16) !important; color: #60a5fa !important; }
        [data-bs-theme="dark"] #sidebarMenu li.nav-item a.nav-link.active .nav-link-icon,
        [data-bs-theme="dark"] #sidebarMenu li.nav-item.active > a.nav-link .nav-link-icon { color: #60a5fa !important; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-switcher { background: #18181b; border-color: #27272a; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-switcher:hover { background: #202024 !important; border-color: #3f3f46; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-name { color: #f4f4f5; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-sub { color: #a1a1aa; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-menu { background: #18181b !important; border-color: #27272a !important; box-shadow: 0 16px 36px rgba(0,0,0,.45) !important; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-count { background: #27272a; color: #a1a1aa; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-search { background: #111113; border-color: #27272a; color: #f4f4f5; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-search:focus { background: #18181b; border-color: #3b82f6; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-list { scrollbar-color: #3f3f46 transparent; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-list::-webkit-scrollbar-thumb { background: #3f3f46; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-item { color: #d4d4d8; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-item:hover { background: #27272a !important; color: #ffffff !important; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-item.is-active { background: rgba(59,130,246,.16) !important; color: #60a5fa !important; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-item-sub { color: #71717a; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-check { color: #60a5fa; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-footer { border-top-color: #27272a; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-action { color: #a1a1aa; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-action:hover { background: #27272a !important; color: #f4f4f5 !important; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-action-ico { background: #27272a; color: #a1a1aa; }
        [data-bs-theme="dark"] #sidebarMenu .pp-brand-action.is-create .pp-brand-action-ico { background: rgba(59,130,246,.18); color: #60a5fa; }
        .page-wrapper{
            margin: 15px;
            min-height: calc(100vh - 88px);
            display: flex;
            flex-direction: column;
        }
        .page-wrapper > .root-print{
            flex: 1 0 auto;
        }
        /* Hide single-page pagination (< 1 >) globally across all admin tables */
        ul.pagination:has(> li.page-item:first-child.disabled):has(> li.page-item:last-child.disabled),
        [id$="-pagination"]:has(> button:first-child:disabled):has(> button:last-child:disabled),
        [id$="-pagination"]:has(> ul.pagination > li.page-item:first-child.disabled):has(> ul.pagination > li.page-item:last-child.disabled) {
            display: none !important;
        }
        
        [data-bs-theme="dark"] {
            --tblr-bg-surface: var(--pp-dark-surface, #1f2937);
            --tblr-bg-surface-secondary: var(--pp-dark-page, #111827);
            --tblr-bg-surface-tertiary: var(--pp-dark-page, #111827);
            --tblr-bg-forms: var(--pp-dark-input, #374151);
            --tblr-body-bg: var(--pp-dark-page, #111827);
            --tblr-body-color: var(--pp-dark-ink, #e5e7eb);
            --tblr-muted: var(--pp-dark-muted, #9ca3af);
            --tblr-border-color: var(--pp-dark-line, #374151);
            --tblr-card-bg: var(--pp-dark-surface, #1f2937);
            --tblr-navbar-bg: var(--pp-dark-page, #111827);
            --tblr-sidebar-bg: var(--pp-dark-page, #111827);
        }
        
        [data-bs-theme="dark"],
        [data-bs-theme="dark"] html,
        [data-bs-theme="dark"] body,
        [data-bs-theme="dark"] .page,
        [data-bs-theme="dark"] .page-wrapper,
        [data-bs-theme="dark"] .root-print,
        [data-bs-theme="dark"] .page-body,
        [data-bs-theme="dark"] .page-header,
        [data-bs-theme="dark"] footer {
            background-color: var(--pp-dark-page, #111827) !important;
        }

        .page-wrapper .form-control:not(.search_input),
        .page-wrapper .form-select:not(.show_limit),
        .modal .form-control,
        .modal .form-select,
        dialog .form-control,
        dialog .form-select {
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            transition: border-color .15s, box-shadow .15s;
        }
        .page-wrapper .form-control:not(.search_input):focus,
        .page-wrapper .form-select:not(.show_limit):focus,
        .modal .form-control:focus,
        .modal .form-select:focus,
        dialog .form-control:focus,
        dialog .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14), 0 1px 2px rgba(15, 23, 42, .05);
        }
        .page-wrapper .input-group,
        .modal .input-group,
        dialog .input-group {
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        }
        .page-wrapper .input-group > .form-control,
        .modal .input-group > .form-control,
        dialog .input-group > .form-control {
            box-shadow: none;
        }
        .page-wrapper .input-group > .input-group-text:first-child,
        .modal .input-group > .input-group-text:first-child,
        dialog .input-group > .input-group-text:first-child {
            border-color: var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 10px 0 0 10px;
        }
        .page-wrapper .input-group > .input-group-text:last-child,
        .modal .input-group > .input-group-text:last-child,
        dialog .input-group > .input-group-text:last-child {
            border-color: var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 0 10px 10px 0;
        }
        .page-wrapper .input-group > .form-control:not(:first-child),
        .modal .input-group > .form-control:not(:first-child),
        dialog .input-group > .form-control:not(:first-child) {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        .page-wrapper .input-group > .form-control:not(:last-child),
        .modal .input-group > .form-control:not(:last-child),
        dialog .input-group > .form-control:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        .page-wrapper label .req,
        .modal label .req,
        dialog label .req {
            color: #dc2626;
            margin-left: 1px;
            font-size: 12px;
            vertical-align: super;
            line-height: 0;
        }

        .choices {
            font-size: .875rem;
            font-weight: 400;
            margin-bottom: 0;
        }
        .choices__inner {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            width: 100%;
            min-height: 40px;
            background-color: var(--pp-dark-surface, #FFFFFF);
            padding: 4px 12px;
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 10px;
            font-size: 14px;
            font-weight: 400;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            overflow: hidden;
            transition: border-color .15s, box-shadow .15s;
        }
        .choices[data-type*=select-one] .choices__inner {
            padding-right: 36px;
        }
        .choices__list--single {
            padding: 2px 24px 2px 0;
        }
        .choices[data-type*=select-one]::after {
            content: "";
            border: 0 !important;
            width: 16px;
            height: 16px;
            right: 12px;
            top: 50%;
            margin-top: -8px !important;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2371717a' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 7.5L10 12.5L15 7.5'/%3E%3C/svg%3E") center/contain no-repeat;
            transition: transform .16s ease;
        }
        .choices[data-type*=select-one].is-open::after {
            margin-top: -8px !important;
            transform: rotate(180deg);
        }
        .choices[data-type*=select-one] .choices__button {
            right: 32px;
            top: 50%;
            margin-top: -8px;
            width: 16px;
            height: 16px;
            border: 0;
            opacity: .65;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2371717a' stroke-width='1.8' stroke-linecap='round'%3E%3Cpath d='M6 6l8 8M14 6l-8 8'/%3E%3C/svg%3E") center/14px no-repeat;
            transition: opacity .14s;
        }
        .choices[data-type*=select-one] .choices__button:hover {
            opacity: 1;
        }
        .choices__list--multiple .choices__item {
            display: inline-block;
            vertical-align: middle;
            border-radius: 15px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 400;
            margin-right: 3px;
            margin-bottom: 2px;
            background-color: var(--tblr-primary);
            border: 1px solid var(--tblr-primary);
            color: #fff;
            word-break: break-all;
            box-sizing: border-box;
        }
        .choices__input {
            display: inline-block;
            vertical-align: baseline;
            background-color: var(--pp-dark-surface, #FFFFFF);
            font-size: .875rem;
            font-weight: 400;
            margin-bottom: 0;
            border: 0;
            border-radius: 0;
            max-width: 100%;
            padding: 0;
        }
        .is-focused .choices__inner, .is-open .choices__inner {
            border: 1px solid #2563eb;
            border-radius: 10px;
            color: var(--tblr-body-color);
            background-color: var(--pp-dark-surface, #FFFFFF);
            outline: 0;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14), 0 1px 2px rgba(15, 23, 42, .05);
        }
        .choices.is-open {
            position: relative;
            z-index: 1055;
        }
        .is-open .choices__list--dropdown, .is-open .choices__list[aria-expanded] {
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 10px;
            margin-top: 4px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, .12), 0 4px 10px -4px rgba(15, 23, 42, .06);
            overflow: hidden;
        }
        .choices__list--dropdown, .choices__list[aria-expanded] {
            z-index: 1060 !important;
        }
        .choices__list--dropdown .choices__list, .choices__list[aria-expanded] .choices__list {
            max-height: 220px !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
        }

        @media (min-width: 768px) {
            #sidebarMenu {
                width: 240px;
                max-width: 240px;
                height: calc(100vh - 64px); 
                overflow-y: auto;          
                position: fixed;
                top: 64px;                  
                left: 0;
                background: var(--pp-dark-soft, #f8f9fa);
            }
            .page-wrapper{
                margin-left: 258px;
            }
        }

        
        [data-bs-theme="dark"] body, 
        [data-bs-theme="dark"] .page,
        [data-bs-theme="dark"] .page-body,
        [data-bs-theme="dark"] .page-header,
        [data-bs-theme="dark"] .modal-body,
        [data-bs-theme="dark"] .root-print,
        [data-bs-theme="dark"] .page-wrapper {
            background-color: var(--pp-dark-page, #111827) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .card,
        [data-bs-theme="dark"] .card-header,
        [data-bs-theme="dark"] .card-footer {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            border-color: var(--pp-dark-line, #374151) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .navbar,
        [data-bs-theme="dark"] .navbar-brand,
        [data-bs-theme="dark"] .offcanvas-header {
            background-color: var(--pp-dark-page, #111827) !important;
            border-bottom: 1px solid var(--pp-dark-line, #374151) !important;
        }
        [data-bs-theme="dark"] #sidebarMenu,
        [data-bs-theme="dark"] #sidebarMenu > .offcanvas-body,
        [data-bs-theme="dark"] #sidebarMenu > .offcanvas-header {
            background: var(--pp-dark-page, #000) !important;
        }
        [data-bs-theme="dark"] #sidebarMenu {
            border-right: 1px solid var(--pp-dark-line, #374151) !important;
        }
        [data-bs-theme="dark"] .table {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .table th {
            color: var(--pp-dark-muted, #9ca3af) !important;
            background-color: var(--pp-dark-surface, #1f2937) !important;
            border-bottom-color: var(--pp-dark-line, #374151) !important;
        }
        [data-bs-theme="dark"] .table td {
            border-bottom-color: var(--pp-dark-line, #374151) !important;
            background-color: var(--pp-dark-surface, #1f2937) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .dropdown-menu,
        [data-bs-theme="dark"] .modal-content, [data-bs-theme="dark"] .offcanvas {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            border-color: var(--pp-dark-line, #374151) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .dropdown-item {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .dropdown-item:hover {
            background-color: var(--pp-dark-raised, #374151) !important;
            color: #ffffff !important;
        }
        [data-bs-theme="dark"] .choices__inner,
        [data-bs-theme="dark"] .choices__input,
        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select {
            background-color: var(--pp-dark-input, #374151) !important;
            border-color: var(--pp-dark-line-strong, #4b5563) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .choices__list--dropdown,
        [data-bs-theme="dark"] .choices__list[aria-expanded] {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            border-color: var(--pp-dark-line-strong, #4b5563) !important;
        }
        [data-bs-theme="dark"] .btn-light {
            background-color: var(--pp-dark-raised, #374151) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
            border-color: var(--pp-dark-line-strong, #4b5563) !important;
        }
        [data-bs-theme="dark"] .btn-light:hover {
            background-color: var(--pp-dark-raised, #4b5563) !important;
            color: #ffffff !important;
        }
        [data-bs-theme="dark"] .font-weight-bold,
        [data-bs-theme="dark"] .form-label,
        [data-bs-theme="dark"] h1, [data-bs-theme="dark"] h2, [data-bs-theme="dark"] h3, 
        [data-bs-theme="dark"] h4, [data-bs-theme="dark"] h5, [data-bs-theme="dark"] h6 {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .text-dark,
        [data-bs-theme="dark"] p.text-dark,
        [data-bs-theme="dark"] span.text-dark,
        [data-bs-theme="dark"] div.text-dark {
            color: var(--pp-dark-text, #d1d5db) !important;
        }
        [data-bs-theme="dark"] .text-muted,
        [data-bs-theme="dark"] .text-secondary {
            color: var(--pp-dark-muted, #9ca3af) !important;
        }
        [data-bs-theme="dark"] .text-body {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .text-black {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .nav-link {
            color: var(--pp-dark-text, #d1d5db) !important;
        }
        [data-bs-theme="dark"] .nav-link.active {
            background-color: rgba(67, 97, 238, 0.15) !important;
            color: var(--pp-dark-blue, #4361ee) !important;
            border-radius: 8px;
            position: relative;
            font-weight: 600;
        }
        [data-bs-theme="dark"] .nav-link:hover {
            color: #ffffff !important;
        }
        [data-bs-theme="dark"] .bg-white,
        [data-bs-theme="dark"] .stat-icon-primary,
        [data-bs-theme="dark"] .stat-icon-warning,
        [data-bs-theme="dark"] .stat-icon-success,
        [data-bs-theme="dark"] .stat-icon-info,
        [data-bs-theme="dark"] .bg-light,
        [data-bs-theme="dark"] .bg-body {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .stat-icon-primary {
            background: rgba(99, 102, 241, 0.2) !important;
            color: #a5b4fc !important;
        }
        [data-bs-theme="dark"] .stat-icon-warning {
            background: rgba(217, 119, 6, 0.2) !important;
            color: #fcd34d !important;
        }
        [data-bs-theme="dark"] .stat-icon-success {
            background: rgba(22, 163, 74, 0.2) !important;
            color: #86efac !important;
        }
        [data-bs-theme="dark"] .stat-icon-info {
            background: rgba(2, 132, 199, 0.2) !important;
            color: #7dd3fc !important;
        }
        
        [data-bs-theme="dark"] .border,
        [data-bs-theme="dark"] .border-bottom,
        [data-bs-theme="dark"] .border-top {
            border-color: var(--pp-dark-line, #374151) !important;
        }
        
        [data-bs-theme="dark"] .badge.bg-secondary-lt {
            background-color: rgba(156, 163, 175, 0.15) !important;
            color: var(--pp-dark-muted, #9ca3af) !important;
        }
        
        [data-bs-theme="dark"] .form-selectgroup-label {
            background-color: var(--pp-dark-raised, #374151) !important;
            border-color: var(--pp-dark-line-strong, #4b5563) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .form-selectgroup-input:checked + .form-selectgroup-label {
            background-color: rgba(67, 97, 238, 0.2) !important;
            border-color: var(--pp-dark-blue, #4361ee) !important;
            color: #a5b4fc !important;
        }
        
        [data-bs-theme="dark"] .nav-tabs .nav-link {
            color: var(--pp-dark-muted, #9ca3af) !important;
            border-color: transparent !important;
        }
        [data-bs-theme="dark"] .nav-tabs .nav-link.active {
            background-color: var(--pp-dark-raised, #374151) !important;
            border-color: var(--pp-dark-line, #374151) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .offcanvas-body {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] #sidebarMenu,
        [data-bs-theme="dark"] #sidebarMenu .offcanvas-header,
        [data-bs-theme="dark"] #sidebarMenu .offcanvas-body {
            background-color: var(--pp-dark-page, #09090b) !important;
            color: var(--pp-dark-ink, #e4e4e7) !important;
        }
        #sidebarMenu .offcanvas-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        [data-bs-theme="dark"] #sidebarMenu .offcanvas-header {
            border-bottom-color: #27272a;
        }
        #sidebarMenu .offcanvas-header img {
            height: 40px !important;
            max-width: 195px;
            width: auto;
            object-fit: contain;
            display: block;
        }
        #sidebarMenu .pp-drawer-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-soft, #f4f4f5);
            color: var(--pp-dark-ink, #18181b);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        [data-bs-theme="dark"] #sidebarMenu .pp-drawer-close {
            background: #18181b;
            border-color: #27272a;
            color: #e4e4e7;
        }
        
        [data-bs-theme="dark"] pre {
            background-color: #0f172a !important;
            color: #10b981 !important;
            border-color: var(--pp-dark-line, #374151) !important;
        }
        
        [data-bs-theme="dark"] .breadcrumb-item,
        [data-bs-theme="dark"] .breadcrumb-item a {
            color: var(--pp-dark-muted, #9ca3af) !important;
        }
        [data-bs-theme="dark"] .breadcrumb-item.active {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .page-link {
            background-color: var(--pp-dark-surface, #1f2937) !important;
            border-color: var(--pp-dark-line, #374151) !important;
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] .page-item.active .page-link {
            background-color: #2563eb !important;
            border-color: var(--pp-dark-blue, #4361ee) !important;
        }
        
        [data-bs-theme="dark"] .font-weight-medium {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        [data-bs-theme="dark"] #summary-revenue,
        [data-bs-theme="dark"] #summary-successful,
        [data-bs-theme="dark"] #summary-pending,
        [data-bs-theme="dark"] #summary-failed {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        @media (max-width: 767px) {
            .mobile-center-logo {
                margin-right: auto;
                margin-left: 10px;
            }
            .notify-dropdown-mobile {
                position: fixed !important;
                top: 60px !important;
                left: 0 !important;
                right: 0 !important;
                width: 100vw !important;
                border-radius: 0;
                transform: none !important;
                margin: 0 !important;
            }
        }
        /* Unified modern breadcrumb / page-path across entire admin portal */
        .root-print .page-pretitle {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            margin: 0 0 10px !important;
            padding: 0;
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 1.45 !important;
            letter-spacing: 0 !important;
            text-transform: none !important;
            color: var(--pp-dark-muted, #64748b) !important;
        }
        .root-print .page-pretitle:not(:has(.breadcrumb)),
        .root-print .page-pretitle .breadcrumb,
        .root-print .breadcrumb.breadcrumb-arrow,
        .root-print .sms-breadcrumb,
        .root-print .pp-breadcrumb,
        .root-print [class$="-crumb"] {
            display: inline-flex !important;
            align-items: center !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            margin: 0 0 10px !important;
            padding: 6px 13px !important;
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 9px !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            text-transform: none !important;
            letter-spacing: 0 !important;
            color: var(--pp-dark-muted, #475569) !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .03) !important;
        }
        .root-print .page-pretitle .breadcrumb {
            margin: 0 !important;
            gap: 2px !important;
        }
        .root-print .breadcrumb .breadcrumb-item {
            display: inline-flex;
            align-items: center;
            padding: 0 !important;
            color: var(--pp-dark-muted, #64748b) !important;
        }
        .root-print .breadcrumb .breadcrumb-item + .breadcrumb-item::before {
            content: "" !important;
            display: inline-block !important;
            float: none !important;
            width: 14px !important;
            height: 14px !important;
            margin: 0 6px !important;
            padding: 0 !important;
            background-color: #94a3b8 !important;
            -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m9 18 6-6-6-6'/%3E%3C/svg%3E") no-repeat center / contain;
            mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m9 18 6-6-6-6'/%3E%3C/svg%3E") no-repeat center / contain;
            opacity: .75;
        }
        .root-print [class$="-crumb"] svg,
        .root-print .pp-breadcrumb svg,
        .root-print .sms-breadcrumb svg {
            width: 14px !important;
            height: 14px !important;
            color: #94a3b8 !important;
            opacity: .8;
            flex-shrink: 0;
        }
        .root-print .breadcrumb .breadcrumb-item a,
        .root-print .sms-breadcrumb a,
        .root-print .pp-breadcrumb a,
        .root-print [class$="-crumb"] a {
            display: inline-flex !important;
            align-items: center !important;
            padding: 2px 7px !important;
            margin: -2px -4px !important;
            border-radius: 6px !important;
            color: var(--pp-dark-muted, #475569) !important;
            text-decoration: none !important;
            transition: color .14s ease, background-color .14s ease !important;
        }
        .root-print .breadcrumb .breadcrumb-item a:hover,
        .root-print .sms-breadcrumb a:hover,
        .root-print .pp-breadcrumb a:hover,
        .root-print [class$="-crumb"] a:hover {
            color: #2563eb !important;
            background-color: rgba(37, 99, 235, .08) !important;
        }
        .root-print .breadcrumb .breadcrumb-item.active,
        .root-print .breadcrumb .breadcrumb-item.active a,
        .root-print [class$="-crumb"] > span:last-child,
        .root-print .pp-breadcrumb > span:last-child,
        .root-print .sms-breadcrumb-current,
        .root-print .pp-crumb-cur,
        .root-print .pp-bc-cur {
            color: var(--pp-dark-ink, #0f172a) !important;
            font-weight: 600 !important;
            background-color: transparent !important;
        }
        .root-print .breadcrumb .breadcrumb-item.active,
        .root-print .breadcrumb .breadcrumb-item.active a {
            pointer-events: none;
        }
        .root-print .pp-crumb-sep,
        .root-print .pp-bc-sep,
        .root-print .sms-breadcrumb-sep {
            padding: 0 4px;
            font-size: 14px;
            line-height: 1;
            color: #94a3b8;
            opacity: .75;
            user-select: none;
        }
        [data-bs-theme="dark"] .root-print .page-pretitle:not(:has(.breadcrumb)),
        [data-bs-theme="dark"] .root-print .page-pretitle .breadcrumb,
        [data-bs-theme="dark"] .root-print .breadcrumb.breadcrumb-arrow,
        [data-bs-theme="dark"] .root-print .sms-breadcrumb,
        [data-bs-theme="dark"] .root-print .pp-breadcrumb,
        [data-bs-theme="dark"] .root-print [class$="-crumb"] {
            background: rgba(255, 255, 255, .04) !important;
            border-color: #27272a !important;
            box-shadow: none !important;
        }
        [data-bs-theme="dark"] .root-print .page-pretitle,
        [data-bs-theme="dark"] .root-print .sms-breadcrumb,
        [data-bs-theme="dark"] .root-print .pp-breadcrumb,
        [data-bs-theme="dark"] .root-print [class$="-crumb"],
        [data-bs-theme="dark"] .root-print .breadcrumb .breadcrumb-item,
        [data-bs-theme="dark"] .root-print .breadcrumb .breadcrumb-item a,
        [data-bs-theme="dark"] .root-print .sms-breadcrumb a,
        [data-bs-theme="dark"] .root-print .pp-breadcrumb a,
        [data-bs-theme="dark"] .root-print [class$="-crumb"] a {
            color: #a1a1aa !important;
        }
        [data-bs-theme="dark"] .root-print .breadcrumb .breadcrumb-item a:hover,
        [data-bs-theme="dark"] .root-print .sms-breadcrumb a:hover,
        [data-bs-theme="dark"] .root-print .pp-breadcrumb a:hover,
        [data-bs-theme="dark"] .root-print [class$="-crumb"] a:hover {
            color: #60a5fa !important;
            background-color: rgba(96, 165, 250, .12) !important;
        }
        [data-bs-theme="dark"] .root-print .breadcrumb .breadcrumb-item.active,
        [data-bs-theme="dark"] .root-print .breadcrumb .breadcrumb-item.active a,
        [data-bs-theme="dark"] .root-print [class$="-crumb"] > span:last-child,
        [data-bs-theme="dark"] .root-print .pp-breadcrumb > span:last-child,
        [data-bs-theme="dark"] .root-print .sms-breadcrumb-current,
        [data-bs-theme="dark"] .root-print .pp-crumb-cur,
        [data-bs-theme="dark"] .root-print .pp-bc-cur {
            color: #f4f4f5 !important;
        }
        /* Unified right-side Filter Offcanvas Drawer across entire admin portal */
        .offcanvas.offcanvas-end {
            width: 360px !important;
            max-width: calc(100vw - 24px) !important;
            border-left: 1px solid var(--pp-dark-line, #e4e4e7) !important;
            background: var(--pp-dark-surface, #ffffff) !important;
            color: var(--pp-dark-ink, #0f172a) !important;
            box-shadow: -12px 0 36px rgba(15, 23, 42, .12) !important;
        }
        .offcanvas.offcanvas-end .offcanvas-header {
            padding: 18px 20px !important;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7) !important;
        }
        .offcanvas.offcanvas-end .offcanvas-title {
            font-size: 15.5px !important;
            font-weight: 700 !important;
            letter-spacing: -.01em;
            color: var(--pp-dark-ink, #09090b) !important;
        }
        .offcanvas.offcanvas-end .offcanvas-body {
            padding: 20px !important;
        }
        .offcanvas.offcanvas-end .form-label {
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: var(--pp-dark-muted, #475569) !important;
            margin-bottom: 6px !important;
        }
        .offcanvas.offcanvas-end .form-control,
        .offcanvas.offcanvas-end .form-select {
            height: 39px;
            border-radius: 9px !important;
            font-size: 13.5px !important;
            border-color: var(--pp-dark-line-strong, #d4d4d8) !important;
        }
        .offcanvas.offcanvas-end .form-control:focus,
        .offcanvas.offcanvas-end .form-select:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14) !important;
        }
        .offcanvas.offcanvas-end .btn {
            height: 39px;
            border-radius: 9px !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
        }
        [data-bs-theme="dark"] .offcanvas.offcanvas-end {
            background: #18181b !important;
            border-left-color: #27272a !important;
            color: #f4f4f5 !important;
        }
        [data-bs-theme="dark"] .offcanvas.offcanvas-end .offcanvas-header {
            border-bottom-color: #27272a !important;
        }
        [data-bs-theme="dark"] .offcanvas.offcanvas-end .offcanvas-title {
            color: #f4f4f5 !important;
        }
        [data-bs-theme="dark"] .offcanvas.offcanvas-end .btn-close {
            filter: invert(1);
            opacity: .7;
        }
        [data-bs-theme="dark"] .offcanvas.offcanvas-end .btn-light {
            background: #27272a !important;
            border-color: #3f3f46 !important;
            color: #e4e4e7 !important;
        }
        /* Hide filter count badge when 0 filters are active across all admin tabs */
        .root-print .sms-filter-icon > [id$="-filter-count"]:not(.has-active) {
            display: none !important;
        }
        /* Global mobile responsiveness polish across admin portal */
        .page-wrapper {
            overflow-x: clip;
        }
        @media (max-width: 640px) {
            .root-print .page-header .row {
                row-gap: 10px;
            }
            .root-print .page-header .col-auto.ms-auto {
                width: 100%;
                margin-left: 0 !important;
            }
            .root-print .page-header .btn-list {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }
            .root-print .sms-tabs {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                flex-wrap: nowrap !important;
                scrollbar-width: none;
                justify-content: flex-start;
            }
            .root-print .sms-tabs::-webkit-scrollbar {
                display: none;
            }
            .root-print .sms-tabs button {
                white-space: nowrap;
                flex-shrink: 0;
            }
            .root-print .sms-toolbar {
                flex-wrap: wrap !important;
                gap: 10px !important;
                padding: 12px 14px !important;
            }
            .root-print .sms-toolbar .sms-search {
                flex: 1 1 100% !important;
                width: 100% !important;
                max-width: none !important;
            }
            .root-print #sms-workspace .sms-toolbar {
                flex-wrap: nowrap !important;
                gap: 10px !important;
                padding: 10px 12px !important;
            }
            .root-print #sms-workspace .sms-toolbar .sms-search {
                flex: 1 1 auto !important;
                width: auto !important;
                min-width: 0 !important;
                max-width: none !important;
            }
            .root-print #sms-workspace .sms-toolbar .sms-tools {
                flex-shrink: 0 !important;
            }
            .root-print .sms-toolbar .sl-toolbar-left,
            .root-print .sms-toolbar .sl-toolbar-right,
            .root-print .sms-toolbar .aa-toolbar-right,
            .root-print .sms-toolbar .ls-toolbar-right {
                width: 100%;
                max-width: 100%;
                justify-content: space-between;
            }
            .root-print .ad-md {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .root-print .rp-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 12px;
            }
            .root-print .rp-header > div:last-child {
                width: 100%;
            }
            .root-print .rp-header > div:last-child .rp-button {
                flex: 1 1 0;
                justify-content: center;
            }
        }
        /* Shared modern bulk-action modal */
        .pp-bulk-modal .modal-dialog{max-width:440px}
        .pp-bulk-modal .modal-content{border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:16px;background:var(--pp-dark-surface,#fff);box-shadow:0 24px 60px rgba(15,23,42,.18);overflow:hidden}
        .pp-bulk-modal .modal-header{padding:16px 20px;border-bottom:1px solid var(--pp-dark-line,#f1f5f9);gap:10px}
        .pp-bulk-modal .pp-bulk-head-ic{width:34px;height:34px;border-radius:9px;background:#eff6ff;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex:none}
        .pp-bulk-modal .pp-bulk-head-ic svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .pp-bulk-modal .modal-title{font-size:15.5px;font-weight:700;color:var(--pp-dark-ink,#09090b);margin:0}
        .pp-bulk-modal .modal-body{padding:16px 20px}
        .pp-bulk-modal .pp-bulk-sub{margin:0 0 12px;font-size:12.5px;color:var(--pp-dark-muted,#64748b)}
        .pp-bulk-modal .pp-bulk-list{display:flex;flex-direction:column;gap:8px}
        .pp-bulk-modal .pp-bulk-opt{display:flex;align-items:center;gap:12px;padding:11px 13px;border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:11px;background:var(--pp-dark-surface,#fff);cursor:pointer;transition:all .15s;user-select:none}
        .pp-bulk-modal .pp-bulk-opt:hover{border-color:#cbd5e1;background:var(--pp-dark-soft,#f8fafc)}
        .pp-bulk-modal .pp-bulk-opt.is-selected{border-color:#2563eb;background:#eff6ff;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .pp-bulk-modal .pp-bulk-opt.is-danger.is-selected{border-color:#dc2626;background:#fef2f2;box-shadow:0 0 0 3px rgba(220,38,38,.1)}
        .pp-bulk-modal .pp-bulk-opt-ic{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none}
        .pp-bulk-modal .pp-bulk-opt-ic.blue{background:#eff6ff;color:#2563eb}
        .pp-bulk-modal .pp-bulk-opt-ic.green{background:#ecfdf5;color:#16a34a}
        .pp-bulk-modal .pp-bulk-opt-ic.amber{background:#fffbeb;color:#d97706}
        .pp-bulk-modal .pp-bulk-opt-ic.red{background:#fef2f2;color:#dc2626}
        .pp-bulk-modal .pp-bulk-opt-ic svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .pp-bulk-modal .pp-bulk-opt-text{flex:1;min-width:0}
        .pp-bulk-modal .pp-bulk-opt-title{display:block;font-size:13.5px;font-weight:600;color:var(--pp-dark-ink,#09090b);line-height:1.25}
        .pp-bulk-modal .pp-bulk-opt-desc{display:block;font-size:12px;color:var(--pp-dark-muted,#64748b);margin-top:2px}
        .pp-bulk-modal .pp-bulk-check{width:18px;height:18px;border-radius:999px;border:1.5px solid #cbd5e1;display:inline-flex;align-items:center;justify-content:center;flex:none;transition:all .15s}
        .pp-bulk-modal .pp-bulk-opt.is-selected .pp-bulk-check{border-color:#2563eb;background:#2563eb}
        .pp-bulk-modal .pp-bulk-opt.is-danger.is-selected .pp-bulk-check{border-color:#dc2626;background:#dc2626}
        .pp-bulk-modal .pp-bulk-opt.is-selected .pp-bulk-check::after{content:"";width:6px;height:6px;border-radius:999px;background:#fff}
        .pp-bulk-modal .modal-footer{padding:13px 20px;border-top:1px solid var(--pp-dark-line,#f1f5f9);background:var(--pp-dark-soft,#f8fafc);gap:10px}
        .pp-bulk-modal .pp-bulk-btn{height:36px;padding:0 16px;border-radius:9px;font-size:13px;font-weight:600;border:1px solid var(--pp-dark-line-strong,#cbd5e1);background:var(--pp-dark-surface,#fff);color:var(--pp-dark-ink,#1e293b);cursor:pointer;transition:all .15s}
        .pp-bulk-modal .pp-bulk-btn:hover{background:#f1f5f9}
        .pp-bulk-modal .pp-bulk-btn.is-primary{background:#2563eb;border-color:#2563eb;color:#fff}
        .pp-bulk-modal .pp-bulk-btn.is-primary:hover{background:#1d4ed8;border-color:#1d4ed8}
        .pp-bulk-modal .pp-bulk-btn.is-danger{background:#dc2626;border-color:#dc2626;color:#fff}
        .pp-bulk-modal .pp-bulk-btn.is-danger:hover{background:#b91c1c;border-color:#b91c1c}
        [data-bs-theme="dark"] .pp-bulk-modal .modal-content,[data-bs-theme="dark"] .pp-bulk-modal .pp-bulk-opt{background:#18181b;border-color:#27272a}
        [data-bs-theme="dark"] .pp-bulk-modal .modal-header{border-color:#27272a}
        [data-bs-theme="dark"] .pp-bulk-modal .modal-footer{background:#111114;border-color:#27272a}
        [data-bs-theme="dark"] .pp-bulk-modal .pp-bulk-opt:hover{background:#202024;border-color:#3f3f46}
        [data-bs-theme="dark"] .pp-bulk-modal .pp-bulk-opt.is-selected{background:rgba(37,99,235,.15);border-color:#3b82f6}
        [data-bs-theme="dark"] .pp-bulk-modal .pp-bulk-opt.is-danger.is-selected{background:rgba(220,38,38,.15);border-color:#ef4444}
        [data-bs-theme="dark"] .pp-bulk-modal .pp-bulk-btn:not(.is-primary):not(.is-danger){background:#18181b;border-color:#3f3f46;color:#f4f4f5}
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
    <?php
        if (!function_exists('pp_browser_error_script') && file_exists(__DIR__ . '/../pp-include/pp-browser-errors.php')) {
            require_once __DIR__ . '/../pp-include/pp-browser-errors.php';
        }
        if (function_exists('pp_browser_error_script')) {
            pp_browser_error_script('admin');
        }
    ?>
</head>
<body class="layout-fluid">
    <script>
        document.body.dataset.bsTheme = window.ppTheme?.get() || 'light';
    </script>
    <style>
        
        [data-bs-theme="dark"] [style*="color: #475569"],
        [data-bs-theme="dark"] [style*="color:#475569"],
        [data-bs-theme="dark"] [style*="color: #334155"],
        [data-bs-theme="dark"] [style*="color:#334155"],
        [data-bs-theme="dark"] [style*="color: #1f2937"],
        [data-bs-theme="dark"] [style*="color:#1f2937"],
        [data-bs-theme="dark"] [style*="color: #374151"],
        [data-bs-theme="dark"] [style*="color:#374151"] {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] .card-body,
        [data-bs-theme="dark"] .card-body * {
            color: inherit;
        }
        [data-bs-theme="dark"] .card-body {
            color: var(--pp-dark-ink, #e5e7eb) !important;
        }
        
        [data-bs-theme="dark"] body {
            background-color: var(--pp-dark-page, #111827) !important;
        }
    </style>
    
    <div class="page">
        
        <style>
          .pp-topbar {
            height: 64px;
            min-height: 64px;
            padding: 0 !important;
            background: var(--pp-dark-surface, #ffffff) !important;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7) !important;
            box-shadow: none !important;
          }
          .pp-topbar-inner {
            width: 100%;
            height: 100%;
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
          }
          .pp-topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
          }
          .pp-topbar .navbar-toggler {
            width: 36px;
            height: 36px;
            padding: 0;
            border-radius: 8px;
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #18181b);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: none !important;
          }
          .pp-topbar .navbar-toggler:hover {
            background: var(--pp-dark-soft, #f4f4f5);
            border-color: var(--pp-dark-line-strong, #d4d4d8);
          }
          .pp-topbar .pp-logo-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            padding: 4px 2px;
            border-radius: 8px;
            transition: opacity .15s ease;
          }
          .pp-topbar .pp-logo-link:hover {
            opacity: .86;
          }
          .pp-topbar .pp-logo-link img {
            height: 46px;
            max-height: 48px;
            width: auto;
            object-fit: contain;
            display: block;
          }
          .pp-topbar-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-left: auto;
          }

          
          .pp-cmd-trigger {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: 276px;
            height: 36px;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-muted, #71717a);
            font-size: 14px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            cursor: pointer;
            transition: border-color .15s ease, box-shadow .15s ease;
          }
          .pp-cmd-trigger:hover {
            border-color: var(--pp-dark-line-strong, #d4d4d8);
          }
          .pp-cmd-trigger:focus-visible {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
          }
          .pp-cmd-trigger svg {
            width: 18px;
            height: 18px;
            color: #a1a1aa;
            flex-shrink: 0;
          }
          .pp-cmd-placeholder {
            flex: 1;
            text-align: left;
            color: #a1a1aa;
            font-weight: 400;
            font-size: 14px;
            line-height: 1;
          }
          .pp-cmd-kbd {
            font-family: inherit;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.02em;
            color: var(--pp-dark-muted, #71717a);
            background: transparent;
            border: 0;
            padding: 0;
            line-height: 1;
          }

          
          .status-pill-btn,
          .status-pill-btn:hover,
          .status-pill-btn:focus,
          .status-pill-btn:active {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 30px;
            padding: 0 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none !important;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
            border: 1px solid transparent;
            white-space: nowrap;
          }
          .status-pill-btn.status-operational {
            background: var(--pp-dark-green-bg, #ecfdf5);
            color: var(--pp-dark-green, #059669);
            border-color: var(--pp-dark-green-line, #bbf7d0);
          }
          .status-pill-btn.status-operational:hover {
            background: var(--pp-dark-green-bg, #d1fae5);
            color: var(--pp-dark-green, #047857);
          }
          .status-pill-btn.status-warning {
            background: var(--pp-dark-amber-bg, #fffbeb);
            color: var(--pp-dark-amber, #b45309);
            border-color: var(--pp-dark-amber-line, #fde68a);
          }
          .status-pill-btn.status-warning:hover {
            background: var(--pp-dark-amber-bg, #fef3c7);
            color: var(--pp-dark-amber, #92400e);
          }
          .status-dot-pulse {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            position: relative;
            display: inline-block;
            flex-shrink: 0;
          }
          .status-dot-pulse.dot-green {
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65);
            animation: pulseGreen 2s infinite;
          }
          .status-dot-pulse.dot-orange {
            background: #f59e0b;
            box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.65);
            animation: pulseOrange 1.8s infinite;
          }
          @keyframes pulseGreen {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.65); }
            70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
          }
          @keyframes pulseOrange {
            0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.65); }
            70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
            100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
          }

          
          .notification-btn-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: transparent;
            border: 0;
            color: var(--pp-dark-muted, #71717a);
            transition: background .15s ease, color .15s ease;
            cursor: pointer;
            text-decoration: none !important;
          }
          .notification-btn-wrapper .bell-icon {
            width: 28px !important;
            height: 28px !important;
            flex-shrink: 0;
          }
          #notification-badge {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 10px;
            height: 10px;
            min-width: 0;
            padding: 0 !important;
            border-radius: 9999px;
            font-size: 0 !important;
            line-height: 0 !important;
            color: transparent !important;
            overflow: hidden;
            background: #dc2626 !important;
            border: 2px solid var(--pp-dark-line, #ffffff);
            display: block;
            pointer-events: none;
          }
          @media (hover: hover) {
            .notification-btn-wrapper:hover {
              background: var(--pp-dark-soft, #f4f4f5);
              color: var(--pp-dark-ink, #18181b);
            }
          }
          .notification-btn-wrapper.show {
            background: var(--pp-dark-blue-bg, #eff6ff);
            color: var(--pp-dark-blue, #2563eb);
          }

          
          .pp-user-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 50%;
            background: #09090b;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-decoration: none !important;
            background-size: cover;
            background-position: center;
            transition: box-shadow .15s ease;
            flex-shrink: 0;
            user-select: none;
          }
          .pp-user-btn.has-photo,
          .pp-user-menu-avatar.has-photo {
            background-color: var(--pp-dark-surface, #ffffff);
            border: 1.5px solid #d4d4d8;
            box-shadow: 0 1px 2px rgba(9, 9, 11, 0.06);
          }
          .pp-user-btn:hover {
            box-shadow: 0 0 0 3px #e4e4e7;
          }
          .pp-user-btn.show {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
          }

          
          .pp-user-menu {
            min-width: 236px;
            padding: 6px;
            margin-top: 10px !important;
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 12px;
            box-shadow: 0 12px 32px -8px rgba(9, 9, 11, 0.14), 0 2px 6px rgba(9, 9, 11, 0.04);
          }
          .pp-user-menu-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px 10px;
            margin-bottom: 4px;
            border-bottom: 1px solid var(--pp-dark-line, #f4f4f5);
          }
          .pp-user-menu-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #18181b;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
          }
          .pp-user-menu-info {
            min-width: 0;
            flex: 1;
          }
          .pp-user-menu-name {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--pp-dark-ink, #09090b);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
          }
          .pp-user-menu-sub {
            font-size: 12px;
            color: var(--pp-dark-muted, #71717a);
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
          }
          .pp-user-menu .dropdown-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 10px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--pp-dark-ink, #27272a);
            transition: background .12s ease, color .12s ease;
          }
          .pp-user-menu .dropdown-item svg {
            width: 16px;
            height: 16px;
            color: var(--pp-dark-muted, #71717a);
            flex-shrink: 0;
          }
          .pp-user-menu .dropdown-item:hover {
            background: var(--pp-dark-soft, #f4f4f5);
            color: var(--pp-dark-ink, #09090b);
          }
          .pp-user-menu .dropdown-item:hover svg {
            color: var(--pp-dark-blue, #2563eb);
          }
          .pp-user-menu .dropdown-divider {
            margin: 5px 4px;
            border-color: var(--pp-dark-line, #f4f4f5);
          }
          .pp-user-menu .dropdown-item.pp-logout-item {
            color: var(--pp-dark-red, #dc2626) !important;
          }
          .pp-user-menu .dropdown-item.pp-logout-item svg {
            color: var(--pp-dark-red, #dc2626) !important;
          }
          .pp-user-menu .dropdown-item.pp-logout-item:hover {
            background: var(--pp-dark-red-bg, #fff1f2) !important;
            color: var(--pp-dark-red, #b91c1c) !important;
          }

          
          #pp-cmd-dialog {
            padding: 0;
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 14px;
            background: var(--pp-dark-surface, #ffffff);
            width: min(520px, calc(100vw - 24px));
            max-width: 100%;
            box-shadow: 0 24px 55px -14px rgba(9, 9, 11, 0.25);
            overflow: hidden;
            margin: 12vh auto auto;
          }
          #pp-cmd-dialog::backdrop {
            background: rgba(9, 9, 11, 0.42);
            backdrop-filter: blur(2px);
          }
          .pp-cmd-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
          }
          .pp-cmd-head svg {
            width: 18px;
            height: 18px;
            color: var(--pp-dark-muted, #71717a);
            flex-shrink: 0;
          }
          .pp-cmd-head input {
            border: 0;
            outline: none;
            background: transparent;
            font-size: 14.5px;
            color: var(--pp-dark-ink, #09090b);
            flex: 1;
            min-width: 0;
          }
          .pp-cmd-esc {
            font-size: 11px;
            font-weight: 600;
            color: var(--pp-dark-muted, #71717a);
            background: var(--pp-dark-soft, #f4f4f5);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 6px;
            padding: 2px 6px;
            cursor: pointer;
          }
          .pp-cmd-list {
            max-height: 380px;
            overflow-y: auto;
            padding: 6px;
          }
          .pp-cmd-item {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 12px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: var(--pp-dark-ink, #18181b);
            font-size: 13.5px;
            font-weight: 500;
            text-align: left;
            cursor: pointer;
            transition: background .1s ease, color .1s ease;
          }
          .pp-cmd-item-main {
            display: flex;
            flex-direction: column;
            min-width: 0;
            flex: 1;
          }
          .pp-cmd-item-title {
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
          }
          .pp-cmd-item-sub {
            font-size: 11.5px;
            font-weight: 400;
            color: var(--pp-dark-muted, #71717a);
            line-height: 1.35;
            margin-top: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
          }
          .pp-cmd-item mark {
            background: rgba(37, 99, 235, 0.16);
            color: inherit;
            border-radius: 3px;
            padding: 0 2px;
          }
          .pp-cmd-item:hover,
          .pp-cmd-item.is-active {
            background: var(--pp-dark-blue-bg, #eff6ff);
            color: var(--pp-dark-blue, #2563eb);
          }
          .pp-cmd-item small {
            font-size: 11px;
            color: var(--pp-dark-muted, #71717a);
            font-weight: 600;
            background: var(--pp-dark-soft, #f4f4f5);
            padding: 2px 7px;
            border-radius: 6px;
            flex-shrink: 0;
          }
          .pp-cmd-item:hover small,
          .pp-cmd-item.is-active small {
            background: rgba(37, 99, 235, 0.12);
            color: var(--pp-dark-blue, #2563eb);
          }
          .pp-cmd-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 14px;
            border-top: 1px solid var(--pp-dark-line, #e4e4e7);
            font-size: 11px;
            color: var(--pp-dark-muted, #71717a);
            background: var(--pp-dark-soft, #fafafa);
          }
          .pp-cmd-empty {
            padding: 28px 16px;
            text-align: center;
            font-size: 13.5px;
            color: var(--pp-dark-muted, #71717a);
          }
          [data-bs-theme="dark"] .pp-cmd-item mark {
            background: rgba(96, 165, 250, 0.25);
            color: #eff6ff;
          }
          [data-bs-theme="dark"] .pp-cmd-item small {
            background: #27272a;
            color: #a1a1aa;
          }
          [data-bs-theme="dark"] .pp-cmd-item:hover small,
          [data-bs-theme="dark"] .pp-cmd-item.is-active small {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
          }
          [data-bs-theme="dark"] .pp-cmd-foot {
            background: #141417;
            border-color: #27272a;
            color: #a1a1aa;
          }

          
          [data-bs-theme="dark"] .pp-topbar {
            background: var(--pp-dark-page, #000) !important;
            border-bottom-color: #27272a !important;
          }
          [data-bs-theme="dark"] .pp-topbar .navbar-toggler,
          [data-bs-theme="dark"] .pp-cmd-trigger {
            background: #18181b;
            border-color: #27272a;
            color: #a1a1aa;
          }
          [data-bs-theme="dark"] .pp-cmd-trigger:hover {
            background: #202024;
            border-color: #3f3f46;
          }
          [data-bs-theme="dark"] .pp-cmd-kbd,
          [data-bs-theme="dark"] .pp-cmd-esc {
            background: #27272a;
            border-color: #3f3f46;
            color: #a1a1aa;
          }
          [data-bs-theme="dark"] .notification-btn-wrapper {
            color: #a1a1aa;
          }
          [data-bs-theme="dark"] .notification-btn-wrapper:hover {
            background: #27272a;
            color: #f4f4f5;
          }
          [data-bs-theme="dark"] .notification-btn-wrapper.show {
            background: rgba(37, 99, 235, 0.16);
            color: #60a5fa;
          }
          [data-bs-theme="dark"] .pp-user-btn {
            background-color: #2563eb;
          }
          [data-bs-theme="dark"] .pp-user-btn.has-photo,
          [data-bs-theme="dark"] .pp-user-menu-avatar.has-photo {
            background-color: #18181b;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            border-color: #3f3f46;
          }
          [data-bs-theme="dark"] .pp-user-btn:hover {
            box-shadow: 0 0 0 3px #27272a;
          }
          [data-bs-theme="dark"] .pp-user-menu-name,
          [data-bs-theme="dark"] .pp-cmd-head input {
            color: #f4f4f5;
          }
          [data-bs-theme="dark"] .pp-user-menu-sub {
            color: #a1a1aa;
          }
          [data-bs-theme="dark"] #notification-badge {
            background: #ef4444 !important;
            border-color: #111114;
          }
          [data-bs-theme="dark"] .pp-user-menu,
          [data-bs-theme="dark"] #pp-cmd-dialog {
            background: #18181b !important;
            border-color: #27272a !important;
          }
          [data-bs-theme="dark"] .pp-user-menu-head,
          [data-bs-theme="dark"] .pp-user-menu .dropdown-divider,
          [data-bs-theme="dark"] .pp-cmd-head {
            border-color: #27272a !important;
          }
          [data-bs-theme="dark"] .pp-user-menu .dropdown-item,
          [data-bs-theme="dark"] .pp-cmd-item {
            color: #e4e4e7 !important;
          }
          [data-bs-theme="dark"] .pp-user-menu .dropdown-item:hover {
            background: #27272a !important;
            color: #ffffff !important;
          }
          [data-bs-theme="dark"] .pp-cmd-item:hover,
          [data-bs-theme="dark"] .pp-cmd-item.is-active {
            background: rgba(37, 99, 235, 0.18) !important;
            color: #60a5fa !important;
          }
          [data-bs-theme="dark"] .pp-user-menu .dropdown-item.pp-logout-item:hover {
            background: rgba(220, 38, 38, 0.15) !important;
          }

          
          @media (max-width: 767.98px) {
            html, body, .page {
              overflow-x: clip !important;
              max-width: 100vw;
            }
            .pp-topbar {
              height: 58px;
              min-height: 58px;
            }
            .pp-topbar-inner {
              padding: 0 12px;
              gap: 8px;
            }
            .pp-topbar-left {
              gap: 0;
              flex: none;
            }
            .pp-topbar .navbar-toggler {
              width: 36px;
              height: 36px;
              flex: none;
              border: 0 !important;
              background: transparent !important;
              border-radius: 8px;
            }
            .pp-topbar .navbar-toggler:hover,
            .pp-topbar .navbar-toggler:active {
              background: var(--pp-dark-soft, #f4f4f5) !important;
            }
            [data-bs-theme="dark"] .pp-topbar .navbar-toggler:hover,
            [data-bs-theme="dark"] .pp-topbar .navbar-toggler:active {
              background: #27272a !important;
            }
            .pp-topbar .pp-logo-link {
              display: none !important;
            }
            .pp-topbar-actions {
              flex: 1 1 auto;
              min-width: 0;
              margin-left: 0;
              gap: 6px;
            }
            .pp-cmd-trigger {
              flex: 1 1 auto;
              width: auto;
              min-width: 0;
              height: 36px;
              padding: 0 11px;
              justify-content: flex-start;
              border-radius: 9px;
              gap: 7px;
            }
            .pp-cmd-trigger svg {
              width: 16px;
              height: 16px;
            }
            .pp-cmd-placeholder {
              display: block !important;
              font-size: 13.5px;
              white-space: nowrap;
              overflow: hidden;
              text-overflow: ellipsis;
            }
            .pp-cmd-kbd {
              display: none;
            }
            #status-pill-text { display: none !important; }
            .status-pill-btn,
            .status-pill-btn:hover,
            .status-pill-btn:focus,
            .status-pill-btn:active {
              padding: 0 !important;
              width: 32px;
              height: 32px;
              border-radius: 9px !important;
              justify-content: center;
              flex: none;
            }
            .notification-btn-wrapper {
              width: 34px;
              height: 34px;
              border-radius: 9px;
              flex: none;
            }
            .notification-btn-wrapper .bell-icon {
              width: 20px;
              height: 20px;
            }
            .pp-user-btn {
              width: 32px;
              height: 32px;
              font-size: 12px;
              flex: none;
            }
            .pp-user-menu {
              min-width: 176px !important;
              width: auto !important;
              max-width: calc(100vw - 20px) !important;
              padding: 4px !important;
              border-radius: 10px !important;
            }
            .pp-user-menu-head {
              padding: 6px 8px 8px !important;
              gap: 8px !important;
              margin-bottom: 3px !important;
            }
            .pp-user-menu-avatar {
              width: 28px !important;
              height: 28px !important;
              font-size: 11px !important;
            }
            .pp-user-menu .dropdown-item {
              padding: 7px 9px !important;
              font-size: 13px !important;
              gap: 8px !important;
            }
            .pp-user-menu .dropdown-divider {
              margin: 3px 4px !important;
            }
            #notification-center.show,
            .notify-dropdown-mobile.show {
              position: fixed !important;
              top: 62px !important;
              left: 10px !important;
              right: 10px !important;
              width: auto !important;
              max-width: none !important;
              border-radius: 14px !important;
              transform: none !important;
              margin: 0 !important;
              z-index: 1060 !important;
            }
            #sidebarMenu {
              width: 230px !important;
              max-width: 72vw !important;
              z-index: 1055 !important;
              border-right: 1px solid var(--pp-dark-line, #e4e4e7) !important;
              box-shadow: 8px 0 32px rgba(0, 0, 0, 0.25);
            }
            #sidebarMenu .offcanvas-header {
              padding: 12px 12px;
            }
            #sidebarMenu .offcanvas-header img {
              height: 40px !important;
              max-width: 195px;
              width: auto;
            }
            #sidebarMenu .offcanvas-body > ul.nav {
              padding: 10px 8px 20px;
            }
            #sidebarMenu li.nav-item a.nav-link {
              height: 36px;
              padding: 0 9px;
              font-size: 14px;
            }
            #sidebarMenu li.card-title {
              margin: 12px 0 3px 9px !important;
              font-size: 11px;
            }
            [data-bs-theme="dark"] #sidebarMenu {
              border-right-color: #27272a !important;
            }
            #sidebarMenu .offcanvas-body {
              overflow-y: auto;
              -webkit-overflow-scrolling: touch;
            }
            .page-wrapper {
              margin: 0 !important;
              padding: 28px 12px 16px !important;
              width: 100% !important;
              max-width: 100vw !important;
              min-height: calc(100vh - 58px);
              overflow-x: clip;
            }
            .page-wrapper .global-loaderSpinner:empty {
              display: none !important;
            }
            .page-wrapper .page-pretitle,
            .page-wrapper .breadcrumb,
            .page-wrapper [class*="crumb"],
            .page-wrapper [class*="breadcrumb"] {
              display: none !important;
            }
            .page-wrapper .page-header {
              margin-top: 0 !important;
              margin-bottom: 28px !important;
            }
            .page-wrapper .page-header .page-title,
            .page-wrapper .page-header h2 {
              font-size: 22px !important;
              font-weight: 700 !important;
              line-height: 1.25;
            }
            .page-wrapper .page-body {
              margin-top: 0 !important;
            }
            .page-wrapper .container-xl {
              padding-left: 6px;
              padding-right: 6px;
            }
            .page-wrapper .table-responsive {
              overflow-x: auto !important;
              -webkit-overflow-scrolling: touch;
              max-width: 100%;
            }
            .page-wrapper [id$="-workspace"] {
              padding-left: 4px !important;
              padding-right: 4px !important;
            }
            .page-wrapper .page-header .row {
              row-gap: 10px;
            }
            .page-wrapper .page-header .col-auto.ms-auto {
              width: 100%;
              margin-left: 0 !important;
            }
            .page-wrapper .page-header .btn-list,
            .page-wrapper .page-header .col-auto.ms-auto > .d-flex {
              flex-wrap: wrap !important;
              gap: 8px !important;
            }
            .page-wrapper .card-header {
              padding: 12px 14px !important;
              flex-wrap: wrap !important;
              gap: 8px !important;
            }
            .page-wrapper [class*="-card-head"] {
              padding: 12px 14px !important;
              gap: 10px !important;
            }
            .page-wrapper .card-body,
            .page-wrapper [class*="-card-body"] {
              padding: 14px !important;
            }
            .page-wrapper .card-footer {
              padding: 12px 14px !important;
              flex-wrap: wrap !important;
              gap: 8px !important;
            }
            .page-wrapper .card-table th,
            .page-wrapper .card-table td {
              font-size: 13px;
              padding: 9px 10px !important;
            }
            .page-wrapper .nav-tabs,
            .page-wrapper .nav-pills,
            .page-wrapper .nav-bordered {
              flex-wrap: nowrap !important;
              overflow-x: auto !important;
              overflow-y: hidden;
              -webkit-overflow-scrolling: touch;
              scrollbar-width: none;
            }
            .page-wrapper .nav-tabs::-webkit-scrollbar,
            .page-wrapper .nav-pills::-webkit-scrollbar,
            .page-wrapper .nav-bordered::-webkit-scrollbar {
              display: none;
            }
            .page-wrapper .nav-tabs .nav-link,
            .page-wrapper .nav-pills .nav-link,
            .page-wrapper .nav-bordered .nav-link {
              white-space: nowrap;
              flex: none;
            }
            .faq-radio-grid,
            #login-sessions-wrap .ls-detail-grid {
              grid-template-columns: 1fr !important;
            }
            .modal-dialog {
              margin: 10px auto !important;
              max-width: calc(100vw - 20px) !important;
            }
            .modal-header,
            .modal-body,
            .modal-footer {
              padding-left: 16px !important;
              padding-right: 16px !important;
            }
            dialog {
              max-width: calc(100vw - 16px) !important;
              max-height: calc(100vh - 24px) !important;
            }
          }
          @media (max-width: 420px) {
            #dash-workspace .dash-status-grid {
              grid-template-columns: 1fr !important;
            }
            #btn-my-account-two-factor-authentication .acct-otp-box,
            #model-my-two-step-verify .tsv-otp-box {
              width: 38px !important;
              height: 42px !important;
              font-size: 16px !important;
            }
          }
          .page-wrapper .page-header .page-title,
          .page-wrapper .page-header h1,
          .page-wrapper .page-header h2,
          .page-wrapper .plf-title,
          .page-wrapper .su-title {
            font-size: 30px !important;
            line-height: 36px !important;
            font-weight: 700 !important;
            letter-spacing: -0.02em;
            color: var(--pp-dark-ink, #09090b) !important;
          }
          @media (max-width: 767px) {
            .page-wrapper .page-header .page-title,
            .page-wrapper .page-header h1,
            .page-wrapper .page-header h2,
            .page-wrapper .plf-title,
            .page-wrapper .su-title {
              font-size: 24px !important;
              line-height: 30px !important;
            }
          }
          .page-wrapper .form-control,
          .page-wrapper .form-select {
            border-radius: 8px;
            border-color: rgba(15, 23, 42, 0.14);
            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.75);
            transition: border-color .15s ease, box-shadow .15s ease;
          }
          .page-wrapper .form-control:focus,
          .page-wrapper .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.06), 0 0 0 3px rgba(37, 99, 235, 0.14);
          }
          .page-wrapper .input-group {
            border-radius: 8px;
            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.06);
          }
          .page-wrapper .input-group .form-control,
          .page-wrapper .input-group .input-group-text {
            box-shadow: none;
            border-color: rgba(15, 23, 42, 0.14);
          }
          .page-wrapper .input-group:focus-within {
            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.06), 0 0 0 3px rgba(37, 99, 235, 0.14);
          }
          .page-wrapper .input-group:focus-within .form-control,
          .page-wrapper .input-group:focus-within .input-group-text {
            border-color: #2563eb;
          }
          [data-bs-theme="dark"] .page-wrapper .form-control,
          [data-bs-theme="dark"] .page-wrapper .form-select {
            border-color: rgba(255, 255, 255, 0.14);
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.05);
          }
          [data-bs-theme="dark"] .page-wrapper .input-group {
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.35);
          }
          [data-bs-theme="dark"] .page-wrapper .input-group .form-control,
          [data-bs-theme="dark"] .page-wrapper .input-group .input-group-text {
            border-color: rgba(255, 255, 255, 0.14);
          }
        </style>
        <header class="navbar navbar-expand-md admin-sticky-header pp-topbar d-print-none">
          <div class="pp-topbar-inner">
            <div class="pp-topbar-left">
              
              <button class="navbar-toggler d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="Toggle navigation">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
              </button>
              

              
              <a href="javascript:void(0)" class="pp-logo-link" aria-label="Profess0rPay Dashboard" onclick="load_content('Dashboard','<?php echo $site_url.$path_admin ?>/dashboard','nav-menu-dashboard')">
                <img src="<?= $professorpay_logo_light ?? '' ?>" alt="Profess0rPay">
              </a>
              
            </div>

            <div class="pp-topbar-actions">
              
              <button type="button" class="pp-cmd-trigger" id="pp-cmd-open" aria-label="Quick search (Ctrl+K)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <span class="pp-cmd-placeholder">Search</span>
                <kbd class="pp-cmd-kbd">CTRL+K</kbd>
              </button>

              
              <div class="d-flex align-items-center" id="system-status-indicator-container">
                <a href="javascript:void(0)" id="status-pill-badge" class="status-pill-btn status-operational" onclick="load_content('Devices','<?php echo $site_url.$path_admin ?>/devices','nav-item-devices')" title="System Healthy">
                  <span class="status-dot-pulse dot-green" id="status-dot-pulse"></span>
                  <span id="status-pill-text">System Live</span>
                </a>
              </div>

              
              <div class="d-flex align-items-center">
                <a href="#" id="nc-bell-trigger" class="notification-btn-wrapper" aria-label="Show notifications">
                  <svg xmlns="http://www.w3.org/2000/svg" class="bell-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                  </svg>
                  <span class="d-none" id="notification-badge"></span>
                </a>
                <?php require __DIR__.'/notification-panel.php'; ?>
              </div>

              
              <div class="dropdown">
                <?php 
                    $header_user_photo = '';
                    if (!empty($global_user_response['response'][0]['photo']) && $global_user_response['response'][0]['photo'] !== '--') {
                        $header_user_photo = $global_user_response['response'][0]['photo'];
                    } elseif (!empty($global_response_brand['response'][0]['favicon']) && $global_response_brand['response'][0]['favicon'] !== '--') {
                        $header_user_photo = $global_response_brand['response'][0]['favicon'];
                    }
                    $header_user_name  = trim((string)($global_user_response['response'][0]['full_name'] ?? 'User')) ?: 'User';
                    $header_user_role  = trim((string)($global_user_response['response'][0]['role'] ?? ''));
                    $header_user_init  = strtoupper(getNameChars($header_user_name, 2));
                    $avatar_img_style  = $header_user_photo !== ''
                        ? "background-image: url('" . htmlspecialchars($header_user_photo, ENT_QUOTES, 'UTF-8') . "');"
                        : '';
                    $avatar_photo_cls  = $header_user_photo !== '' ? ' has-photo' : '';
                ?>
                <a href="#" class="pp-user-btn<?php echo $avatar_photo_cls; ?>" data-bs-toggle="dropdown" aria-label="Open user menu" aria-expanded="false" title="<?php echo htmlspecialchars($header_user_name, ENT_QUOTES, 'UTF-8'); ?>"<?php if ($avatar_img_style !== ''): ?> style="<?php echo $avatar_img_style; ?>"<?php endif; ?>>
                  <?php if ($header_user_photo === ''): echo htmlspecialchars($header_user_init, ENT_QUOTES, 'UTF-8'); endif; ?>
                </a>
                <div class="dropdown-menu dropdown-menu-end pp-user-menu">
                  <div class="pp-user-menu-head">
                    <span class="pp-user-menu-avatar<?php echo $avatar_photo_cls; ?>"<?php if ($avatar_img_style !== ''): ?> style="<?php echo $avatar_img_style; ?>"<?php endif; ?>>
                      <?php if ($header_user_photo === ''): echo htmlspecialchars($header_user_init, ENT_QUOTES, 'UTF-8'); endif; ?>
                    </span>
                    <div class="pp-user-menu-info">
                      <div class="pp-user-menu-name"><?php echo htmlspecialchars($header_user_name, ENT_QUOTES, 'UTF-8'); ?></div>
                      <?php if ($header_user_role !== ''): ?>
                      <div class="pp-user-menu-sub"><?php echo htmlspecialchars(ucfirst($header_user_role), ENT_QUOTES, 'UTF-8'); ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <a href="javascript:void(0)" class="dropdown-item" onclick="load_content('My Account','<?php echo $site_url.$path_admin ?>/my-account','nav-menu-my-account')">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" /><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" /></svg>
                      My Account
                  </a>
                  <a href="javascript:void(0)" class="dropdown-item" onclick="load_content('Login & Sessions','<?php echo $site_url.$path_admin ?>/activities?view=sessions','nav-item-activities')">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3 8l4 -16l3 8h4" /></svg>
                      Login &amp; Sessions
                  </a>
                  <div class="dropdown-divider"></div>
                  <a href="javascript:void(0)" class="dropdown-item" onclick="toggleDarkMode()">
                      <svg id="theme-icon-light" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0" /><path d="M3 12h1m8 -9v1m8 8h1m-9 8v1m-6.4 -15.4l.7 .7m12.1 -.7l-.7 .7m0 11.4l.7 .7m-12.1 -.7l-.7 .7" /></svg>
                      <svg id="theme-icon-dark" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z" /></svg>
                      <span id="theme-text">Dark Mode</span>
                  </a>
                  <div class="dropdown-divider"></div>
                  <a href="<?php echo $site_url.$path_admin ?>/?logout" class="dropdown-item pp-logout-item">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" /><path d="M9 12h12l-3 -3" /><path d="M18 15l3 -3" /></svg>
                      Logout
                  </a>
                </div>
              </div>
            </div>
          </div>
        </header>

        
        <dialog id="pp-cmd-dialog" aria-label="Quick navigation search">
          <div class="pp-cmd-head">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="text" id="pp-cmd-input" placeholder="Search pages, settings, SMTP, Telegram, Cron, Gateways..." autocomplete="off">
            <button type="button" class="pp-cmd-esc" id="pp-cmd-close">ESC</button>
          </div>
          <div class="pp-cmd-list" id="pp-cmd-list"></div>
          <div class="pp-cmd-foot">
            <span>↑↓ Navigate · ↵ Open · ESC Close</span>
            <span id="pp-cmd-count"></span>
          </div>
        </dialog>
        <script data-cfasync="false">
        (function () {
          var base = <?= json_encode($site_url . $path_admin, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
          var items = [
            { label: 'Dashboard', group: 'Overview', desc: 'Today revenue, pending requests & summary', url: base + '/dashboard', nav: 'nav-menu-dashboard', kw: 'home overview stats revenue today pending summary quick' },
            { label: 'Reports', group: 'Overview', desc: 'Revenue analytics, charts & date filters', url: base + '/reports', nav: 'nav-item-reports', kw: 'analytics income sales chart graph export monthly daily' },

            { label: 'Gateways', group: 'Payments', desc: 'bKash, Nagad, Rocket, Upay, BanglaQR & Bank methods', url: base + '/gateways', nav: 'nav-item-gateways', kw: 'payment methods mfs bkash nagad rocket upay pathao cellfin banglaqr qr bank merchant personal agent fee discount rounding wallet' },
            { label: 'Add Bank Gateway', group: 'Payments', desc: 'Create a new bank transfer or proof-slip gateway', url: base + '/gateways/create-bank', nav: 'nav-item-gateways', kw: 'create bank manual transfer slip account routing branch city brac dbbl ibbl islami janata jbplc' },
            { label: 'Transactions', group: 'Payments', desc: 'View, approve, reject & search all payments', url: base + '/transaction', nav: 'nav-item-transaction', kw: 'payments orders trxid approve reject pending completed failed refund manual verify history' },
            { label: 'Invoices', group: 'Payments', desc: 'Manage customer invoices & billing status', url: base + '/invoice', nav: 'nav-item-invoice', kw: 'bills billing unpaid paid customer invoice list' },
            { label: 'Create Invoice', group: 'Payments', desc: 'Generate and send a new customer invoice', url: base + '/invoice/create', nav: 'nav-item-invoice', kw: 'new invoice generate bill send bill' },
            { label: 'Payment Links', group: 'Payments', desc: 'Default payment link, custom links & pause toggle', url: base + '/payment-link', nav: 'nav-item-payment-link', kw: 'checkout link default payment link share pay qr pause disable link' },
            { label: 'Create Payment Link', group: 'Payments', desc: 'Create a reusable or fixed-amount payment link', url: base + '/payment-link/create', nav: 'nav-item-payment-link', kw: 'new payment link custom link fixed amount' },
            { label: 'Customers', group: 'Payments', desc: 'Registered customer profiles, emails & phones', url: base + '/customers', nav: 'nav-item-customers', kw: 'users buyers clients contacts email mobile phone' },

            { label: 'Brand Settings', group: 'Brand Settings', desc: 'All brand configuration tiles in one hub', url: base + '/brand-setting', nav: 'nav-item-brand-setting', kw: 'brand configuration workspace setup settings hub' },
            { label: 'General Brand Settings', group: 'Brand Settings', desc: 'Brand name, logo, favicon, timezone, BanglaQR & receipts', url: base + '/brand-setting/general-setting', nav: 'nav-item-brand-setting', kw: 'general brand logo favicon timezone receipt support email phone address redirect timer banglaqr last 4 verification watermark checkout' },
            { label: 'API Settings', group: 'Brand Settings', desc: 'API key, webhook secret & integration credentials', url: base + '/brand-setting/api-setting', nav: 'nav-item-brand-setting', kw: 'api key secret webhook ipn header integration credentials token mh-profess0rpay-api-key' },
            { label: 'SMTP / Email Settings', group: 'Brand Settings', desc: 'Outgoing mail server, Gmail App Password & Test Email', url: base + '/brand-setting/smtp-setting', nav: 'nav-item-brand-setting', kw: 'smtp email mail gmail app password test email host port tls ssl mailer receipt' },
            { label: 'Telegram Alerts & Bot', group: 'Brand Settings', desc: 'Bot token, Chat IDs, webhook & approve/reject alerts', url: base + '/brand-setting/telegram-setting', nav: 'nav-item-brand-setting', kw: 'telegram tg bot token chat id webhook approve reject confirmation notification alert group' },
            { label: 'Checkout Themes', group: 'Brand Settings', desc: 'Switch between Classic Card & Split Pay checkout UI', url: base + '/brand-setting/themes', nav: 'nav-item-brand-setting', kw: 'themes appearance checkout design classic card split pay layout color style' },
            { label: 'FAQ Settings', group: 'Brand Settings', desc: 'Manage checkout frequently asked questions', url: base + '/brand-setting/faq-setting', nav: 'nav-item-brand-setting', kw: 'faq questions help checkout answers' },
            { label: 'Currency Settings', group: 'Brand Settings', desc: 'Currencies, BDT/USD exchange rates & symbols', url: base + '/brand-setting/currency-setting', nav: 'nav-item-brand-setting', kw: 'currency bdt usd taka exchange rate conversion symbol default' },

            { label: 'Plugins', group: 'Developers', desc: 'WooCommerce, WordPress, WHMCS & store integrations', url: base + '/plugins', nav: 'nav-item-plugins', kw: 'woocommerce wordpress whmcs shopify sdk download module integration' },
            { label: 'API Documentation', group: 'Developers', desc: 'REST endpoints, create charge, verify & webhook docs', url: base + '/brand-setting/api-docs', nav: 'nav-item-api-docs', kw: 'api docs documentation rest charge verify refund webhook curl php javascript firebase' },

            { label: 'SMS Data', group: 'MFS Automation', desc: 'Incoming synced MFS & bank SMS messages', url: base + '/sms-data', nav: 'nav-item-sms-data', kw: 'sms messages synced trxid bkash nagad rocket bank stored used error log' },
            { label: 'Devices & Companion App', group: 'MFS Automation', desc: 'Connect Android Companion App, QR pairing & status', url: base + '/devices', nav: 'nav-item-devices', kw: 'device companion app android apk pair qr otp online offline sync ios shortcut heartbeat' },

            { label: 'All Brands', group: 'Administration', desc: 'Manage multiple brands & workspaces', url: base + '/brands', nav: 'nav-item-brands', kw: 'brands workspaces multi brand switch store list' },
            { label: 'Create New Brand', group: 'Administration', desc: 'Add a new brand workspace', url: base + '/brands/create', nav: 'nav-item-brands', kw: 'add brand new workspace create store' },
            { label: 'Staff Management', group: 'Administration', desc: 'Team members, roles & page permissions', url: base + '/staff-management', nav: 'nav-item-staff-management', kw: 'staff team users roles permissions access moderators admin' },
            { label: 'Create Staff Member', group: 'Administration', desc: 'Invite a new staff member & assign permissions', url: base + '/staff-management/create', nav: 'nav-item-staff-management', kw: 'add staff create user invite team member role' },
            { label: 'Addons', group: 'Administration', desc: 'Install and manage Profess0rPay addons', url: base + '/addons', nav: 'nav-item-addons', kw: 'addons extensions modules extra' },
            { label: 'Domains', group: 'Administration', desc: 'Manage allowed custom domains & hostnames', url: base + '/domains', nav: 'nav-item-domains', kw: 'domains custom domain hostname whitelist cors' },

            { label: 'System Settings', group: 'System', desc: 'Core system configuration, cron, updates & import', url: base + '/system-settings', nav: 'nav-item-system-settings', kw: 'system settings core server global configuration hub' },
            { label: 'System General Settings', group: 'System', desc: 'Admin path, site title, maintenance & security options', url: base + '/system-settings/geneal', nav: 'nav-item-system-settings', kw: 'system general admin path maintenance mode demo security recaptcha site title' },
            { label: 'Cron Job', group: 'System', desc: 'Scheduled tasks & cPanel cron setup command', url: base + '/system-settings/cron-job', nav: 'nav-item-system-settings', kw: 'cron job schedule automation expire pending cleanup cpanel' },
            { label: 'System Update', group: 'System', desc: 'Check for latest Profess0rPay version & install updates', url: base + '/system-settings/update', nav: 'nav-item-system-settings', kw: 'update upgrade version latest release changelog check update patch' },
            { label: 'Update History', group: 'System', desc: 'View previous system updates & version logs', url: base + '/system-update/history', nav: 'nav-item-system-settings', kw: 'update history past versions backup changelog' },
            { label: 'Import / Export', group: 'System', desc: 'Import system packages, themes & backups', url: base + '/system-settings/import', nav: 'nav-item-system-settings', kw: 'import export backup restore zip package migration' },
            { label: 'System Logs', group: 'System', desc: 'Server logs, audit events & diagnostic records', url: base + '/system-logs', nav: 'nav-item-system-logs', kw: 'system logs errors debug audit webhook php log' },
            { label: 'Webhook Delivery Logs', group: 'System', desc: 'Inspect webhook payloads, HTTP codes & resend failed webhooks', url: base + '/system-logs/webhooks', nav: 'nav-item-system-logs', kw: 'webhook ipn delivery logs retry resend failed http callback' },
            { label: 'Activities & Audit Log', group: 'System', desc: 'Admin actions, payment approvals & audit trail', url: base + '/activities', nav: 'nav-item-system-logs', kw: 'activities activity audit log history who approved actions trail' },
            { label: 'Login & Active Sessions', group: 'System', desc: 'Active sign-in sessions, IP addresses & devices', url: base + '/activities?view=sessions', nav: 'nav-item-activities', kw: 'sessions login history active devices ip revoke sign in security' },

            { label: 'My Account', group: 'Profile', desc: 'Update profile, password & account security', url: base + '/my-account', nav: 'nav-menu-my-account', kw: 'profile account password 2fa two factor avatar email security' },
            { label: 'Toggle Dark / Light Mode', group: 'Quick Action', desc: 'Switch admin panel between Light and Dark theme', action: 'toggle-theme', kw: 'dark mode light mode theme switch night appearance' },
            { label: 'Support', group: 'Help', desc: 'Get help, community links & troubleshooting', url: base + '/support', nav: 'nav-item-support', kw: 'support help contact ticket github community' },
            { label: 'Donate Us', group: 'Help', desc: 'Support Profess0rPay open-source development', url: base + '/donate', nav: 'nav-item-donate-us', kw: 'donate sponsor coffee contribute support' }
          ];

          var dlg = document.getElementById('pp-cmd-dialog');
          var inp = document.getElementById('pp-cmd-input');
          var list = document.getElementById('pp-cmd-list');
          var countEl = document.getElementById('pp-cmd-count');
          var activeIdx = 0, filtered = items.slice();

          function escHtml(s) {
            return String(s || '').replace(/[&<>"']/g, function (c) {
              return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
          }
          function highlight(text, tokens) {
            var safe = escHtml(text);
            if (!tokens.length) return safe;
            var pat = tokens.map(function (t) { return t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|');
            return safe.replace(new RegExp('(' + pat + ')', 'gi'), '<mark>$1</mark>');
          }
          function scoreItem(it, q, tokens) {
            var lbl = it.label.toLowerCase();
            var grp = it.group.toLowerCase();
            var desc = (it.desc || '').toLowerCase();
            var kw = (it.kw || '').toLowerCase();
            var hay = lbl + ' ' + desc + ' ' + grp + ' ' + kw;
            for (var i = 0; i < tokens.length; i++) {
              if (hay.indexOf(tokens[i]) === -1) return 0;
            }
            var score = 10;
            if (lbl === q) score += 120;
            else if (lbl.indexOf(q) === 0) score += 90;
            else if (lbl.indexOf(q) !== -1) score += 65;
            if (kw.indexOf(q) !== -1) score += 35;
            if (desc.indexOf(q) !== -1) score += 20;
            if (grp.indexOf(q) !== -1) score += 15;
            tokens.forEach(function (t) {
              if (lbl.indexOf(t) === 0) score += 25;
              else if (lbl.indexOf(t) !== -1) score += 15;
              else if (kw.indexOf(t) !== -1) score += 10;
            });
            return score;
          }

          function render() {
            var raw = (inp.value || '').trim().toLowerCase();
            var tokens = raw ? raw.split(/\s+/).filter(Boolean) : [];
            if (!tokens.length) {
              filtered = items.slice();
            } else {
              filtered = items.map(function (it) {
                return { it: it, s: scoreItem(it, raw, tokens) };
              }).filter(function (x) { return x.s > 0; })
                .sort(function (a, b) { return b.s - a.s; })
                .map(function (x) { return x.it; });
            }
            activeIdx = 0;
            if (countEl) countEl.textContent = filtered.length + (filtered.length === 1 ? ' result' : ' results');
            if (!filtered.length) {
              list.innerHTML = '<div class="pp-cmd-empty">No matching pages or settings found for &ldquo;' + escHtml(inp.value.trim()) + '&rdquo;.</div>';
              return;
            }
            list.innerHTML = filtered.map(function (it, i) {
              return '<button type="button" class="pp-cmd-item' + (i === 0 ? ' is-active' : '') + '" data-idx="' + i + '">'
                + '<span class="pp-cmd-item-main">'
                + '<span class="pp-cmd-item-title">' + highlight(it.label, tokens) + '</span>'
                + (it.desc ? '<span class="pp-cmd-item-sub">' + highlight(it.desc, tokens) + '</span>' : '')
                + '</span>'
                + '<small>' + escHtml(it.group) + '</small>'
                + '</button>';
            }).join('');
          }
          function openCmd() {
            if (!dlg || dlg.open) return;
            inp.value = '';
            render();
            dlg.showModal();
            setTimeout(function () { inp.focus(); }, 20);
          }
          function pick(idx) {
            var it = filtered[idx];
            if (!it) return;
            if (dlg && dlg.open) dlg.close();
            if (it.action === 'toggle-theme') {
              var tBtn = document.getElementById('theme-toggle');
              if (tBtn) tBtn.click();
              return;
            }
            if (typeof load_content === 'function') load_content(it.label, it.url, it.nav);
          }

          var openBtn = document.getElementById('pp-cmd-open');
          var closeBtn = document.getElementById('pp-cmd-close');
          if (openBtn) openBtn.addEventListener('click', openCmd);
          if (closeBtn) closeBtn.addEventListener('click', function () { if (dlg && dlg.open) dlg.close(); });
          if (dlg) dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
          if (inp) {
            inp.addEventListener('input', render);
            inp.addEventListener('keydown', function (e) {
              if (!filtered.length) return;
              if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = (activeIdx + 1) % filtered.length; }
              else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = (activeIdx - 1 + filtered.length) % filtered.length; }
              else if (e.key === 'Enter') { e.preventDefault(); pick(activeIdx); return; }
              else return;
              var btns = list.querySelectorAll('.pp-cmd-item');
              btns.forEach(function (el, i) { el.classList.toggle('is-active', i === activeIdx); });
              if (btns[activeIdx]) btns[activeIdx].scrollIntoView({ block: 'nearest' });
            });
          }
          if (list) list.addEventListener('click', function (e) {
            var btn = e.target.closest('.pp-cmd-item');
            if (btn) pick(Number(btn.getAttribute('data-idx')));
          });
          document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openCmd(); }
          });
        })();
        </script>

        
        <div class="offcanvas-md offcanvas-start sidebar" tabindex="-1" id="sidebarMenu">
          <div class="offcanvas-header d-md-none">
              <a href="javascript:void(0)" aria-label="Profess0rPay" onclick="load_content('Dashboard','<?php echo $site_url.$path_admin ?>/dashboard','nav-menu-dashboard')">
                  <img src="<?= $professorpay_logo_light ?? '' ?>" alt="Profess0rPay">
              </a>
            <button type="button" class="pp-drawer-close" data-bs-dismiss="offcanvas" aria-label="Close menu">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
          </div>
          <div class="offcanvas-body p-0">
            <ul class="nav w-100 flex-column gap-2">

              <div class="nav-item dropdown mb-5 mt-2" id="ppBrandDropdownWrap">
                <?php 
                    $active_brand_row = $global_response_brand['response'][0] ?? [];
                    $active_brand_id = (string)($active_brand_row['brand_id'] ?? '');
                    $active_brand_name = (string)($active_brand_row['identify_name'] ?? 'Brand');
                    $active_brand_display = (string)($active_brand_row['name'] ?? '');
                    $sidebar_brand_avatar = (!empty($active_brand_row['favicon']) && $active_brand_row['favicon'] !== '--')
                        ? $active_brand_row['favicon']
                        : '';
                    $active_brand_initial = strtoupper(substr(trim($active_brand_name), 0, 1) ?: 'B');

                    $pp_brand_palette = ['#2563eb','#0891b2','#7c3aed','#059669','#d97706','#e11d48','#4f46e5'];
                    $pp_all_brands = [[
                        'brand_id' => $active_brand_id,
                        'identify_name' => $active_brand_name,
                        'name' => $active_brand_display,
                        'favicon' => $sidebar_brand_avatar,
                        'is_active' => true,
                    ]];

                    $response_permission = json_decode(getData($db_prefix.'permission','WHERE a_id = "'.$global_user_response['response'][0]['a_id'].'" AND status = "active" AND brand_id != "'.$global_response_permission['response'][0]['brand_id'].'"'),true);
                    if(!empty($response_permission['status']) && !empty($response_permission['response'])){
                        foreach($response_permission['response'] as $row){
                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$row['brand_id'].'"'),true);
                            if (empty($response_brand['status']) || empty($response_brand['response'][0])) continue;
                            $bRow = $response_brand['response'][0];
                            $pp_all_brands[] = [
                                'brand_id' => (string)$row['brand_id'],
                                'identify_name' => (string)($bRow['identify_name'] ?? 'Brand'),
                                'name' => (string)($bRow['name'] ?? ''),
                                'favicon' => (!empty($bRow['favicon']) && $bRow['favicon'] !== '--') ? $bRow['favicon'] : '',
                                'is_active' => false,
                            ];
                        }
                    }
                    $pp_total_brands = count($pp_all_brands);
                    $can_create_brand = hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', 'create', $global_user_response['response'][0]['role']);
                    $can_manage_brands = canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role']);
                ?>
                <a href="#" class="nav-link pp-brand-switcher d-flex align-items-center lh-1" id="ppBrandSwitcherBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Open brand menu" aria-expanded="false">
                  <?php if (!empty($sidebar_brand_avatar)): ?>
                    <span class="pp-brand-avatar" style="background-image: url('<?php echo htmlspecialchars($sidebar_brand_avatar); ?>'); background-color: transparent;"></span>
                  <?php else: ?>
                    <span class="pp-brand-avatar"><?php echo htmlspecialchars($active_brand_initial); ?></span>
                  <?php endif; ?>
                  <div class="pp-brand-meta">
                    <div class="pp-brand-name" title="<?php echo htmlspecialchars($active_brand_name); ?>"><?php echo htmlspecialchars($active_brand_name); ?></div>
                    <div class="pp-brand-sub">
                      <span class="pp-brand-dot"></span>
                      <span><?php echo $pp_total_brands > 1 ? ($pp_total_brands . ' brands') : 'Active brand'; ?></span>
                    </div>
                  </div>
                  <svg class="pp-brand-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                </a>
                <div class="dropdown-menu pp-brand-menu">
                  <div class="pp-brand-menu-head">
                    <span class="pp-brand-menu-label">Workspaces</span>
                    <span class="pp-brand-count"><?php echo $pp_total_brands; ?></span>
                  </div>
                  <?php if ($pp_total_brands >= 4): ?>
                    <div class="pp-brand-search-wrap">
                      <svg class="pp-brand-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                      <input type="text" class="pp-brand-search" id="ppBrandSearchInput" placeholder="Search brands..." autocomplete="off">
                    </div>
                  <?php endif; ?>
                  <div class="pp-brand-list" id="ppBrandList">
                    <?php foreach ($pp_all_brands as $bIdx => $bItem):
                        $bName = $bItem['identify_name'];
                        $bSub = ($bItem['name'] !== '' && $bItem['name'] !== '--' && strcasecmp($bItem['name'], $bName) !== 0) ? $bItem['name'] : ($bItem['is_active'] ? 'Active workspace' : '');
                        $bInitial = strtoupper(substr(trim($bName), 0, 1) ?: 'B');
                        $bColor = $pp_brand_palette[$bIdx % count($pp_brand_palette)];
                    ?>
                      <a href="javascript:void(0)"
                         class="dropdown-item pp-brand-item <?php echo $bItem['is_active'] ? 'is-active' : ''; ?>"
                         data-brand-search="<?php echo htmlspecialchars(strtolower($bName . ' ' . $bItem['name'])); ?>"
                         <?php if (!$bItem['is_active']): ?>onclick="set_brand('<?php echo htmlspecialchars($bItem['brand_id'], ENT_QUOTES); ?>')"<?php endif; ?>>
                        <?php if (!empty($bItem['favicon'])): ?>
                          <span class="pp-brand-item-icon" style="background-image: url('<?php echo htmlspecialchars($bItem['favicon']); ?>'); background-color: transparent;"></span>
                        <?php else: ?>
                          <span class="pp-brand-item-icon" style="background-color: <?php echo $bColor; ?>;"><?php echo htmlspecialchars($bInitial); ?></span>
                        <?php endif; ?>
                        <div class="pp-brand-item-info">
                          <div class="pp-brand-item-title"><?php echo htmlspecialchars($bName); ?></div>
                          <?php if ($bSub !== ''): ?>
                            <div class="pp-brand-item-sub"><?php echo htmlspecialchars($bSub); ?></div>
                          <?php endif; ?>
                        </div>
                        <?php if ($bItem['is_active']): ?>
                          <svg class="pp-brand-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <?php endif; ?>
                      </a>
                    <?php endforeach; ?>
                    <div class="pp-brand-empty d-none" id="ppBrandEmpty">No matching brand</div>
                  </div>
                  <?php if ($can_create_brand || $can_manage_brands): ?>
                    <div class="pp-brand-footer">
                      <a href="javascript:void(0)" class="dropdown-item pp-brand-action is-create <?= $can_create_brand ? '' : 'd-none' ?>" onclick="ppCloseBrandMenu(); load_content('Create New Brand','<?php echo $site_url.$path_admin ?>/brands/create','nav-item-brands')">
                        <span class="pp-brand-action-ico">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        </span>
                        <span>Create New Brand</span>
                      </a>
                      <a href="javascript:void(0)" class="dropdown-item pp-brand-action <?= $can_manage_brands ? '' : 'd-none' ?>" onclick="ppCloseBrandMenu(); load_content('Brands','<?php echo $site_url.$path_admin ?>/brands','nav-item-brands')">
                        <span class="pp-brand-action-ico">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9M3 7l2-4h14l2 4v1a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0V7Z"/></svg>
                        </span>
                        <span>Manage All Brands</span>
                      </a>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <script>
              function ppCloseBrandMenu() {
                var btn = document.getElementById('ppBrandSwitcherBtn');
                if (btn && window.bootstrap && bootstrap.Dropdown) {
                  var inst = bootstrap.Dropdown.getInstance(btn);
                  if (inst) inst.hide();
                }
              }
              (function () {
                var search = document.getElementById('ppBrandSearchInput');
                var list = document.getElementById('ppBrandList');
                var empty = document.getElementById('ppBrandEmpty');
                var btn = document.getElementById('ppBrandSwitcherBtn');
                if (search && list) {
                  search.addEventListener('input', function () {
                    var q = search.value.trim().toLowerCase();
                    var items = list.querySelectorAll('.pp-brand-item');
                    var shown = 0;
                    items.forEach(function (el) {
                      var hay = el.getAttribute('data-brand-search') || '';
                      var ok = !q || hay.indexOf(q) !== -1;
                      el.classList.toggle('d-none', !ok);
                      if (ok) shown++;
                    });
                    if (empty) empty.classList.toggle('d-none', shown > 0);
                  });
                  if (btn) {
                    btn.addEventListener('shown.bs.dropdown', function () {
                      search.value = '';
                      search.dispatchEvent(new Event('input'));
                      setTimeout(function () { search.focus(); }, 20);
                    });
                  }
                }
              })();
              </script>

              
              <li class="nav-item nav-item-dashboard <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'dashboard', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Dashboard','<?php echo $site_url.$path_admin ?>/dashboard','nav-item-dashboard')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-dashboard" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.8"/><rect x="14" y="3" width="7" height="7" rx="1.8"/><rect x="3" y="14" width="7" height="7" rx="1.8"/><rect x="14" y="14" width="7" height="7" rx="1.8"/></svg></span>
                  <span class="nav-link-title ms-2">Dashboard</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-reports <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'reports', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Reports','<?php echo $site_url.$path_admin ?>/reports','nav-item-reports')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-reports" aria-hidden="true" focusable="false"><path d="M4 4v14a2 2 0 0 0 2 2h14"/><path d="M9 15v-4m5 4V7m5 8v-5"/></svg></span>
                  <span class="nav-link-title ms-2">Reports</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-gateways <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Gateways','<?php echo $site_url.$path_admin ?>/gateways','nav-item-gateways')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-gateways" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3m4 0h3"/></svg></span>
                  <span class="nav-link-title ms-2">Gateways</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-customers <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Customers','<?php echo $site_url.$path_admin ?>/customers','nav-item-customers')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-customers" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2M16 5.5a3 3 0 0 1 0 5.5m2 3a4.5 4.5 0 0 1 3 4.2V20"/></svg></span>
                  <span class="nav-link-title ms-2">Customers</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-transaction <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Transaction','<?php echo $site_url.$path_admin ?>/transaction','nav-item-transaction')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-transaction" aria-hidden="true" focusable="false"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg></span>
                  <span class="nav-link-title ms-2">Transaction</span>
                  <?php
                      $count = 0;
                      $response_dashboard_info = json_decode(getData($db_prefix.'transaction',' WHERE brand_id = "'.$global_response_brand['response'][0]['brand_id'].'" AND status = "pending"'),true);
                      if($response_dashboard_info['status'] == true){
                          foreach($response_dashboard_info['response'] as $row){
                              $count++;
                          }
                      }
                  ?>
                  <span class="badge pp-tx-badge rounded-pill <?= ($count == 0) ? 'd-none' : '' ?> ms-auto"><?php echo number_format($count, 0);?></span>
                </a>
              </li>

              
              <li class="nav-item nav-item-invoice <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Invoice','<?php echo $site_url.$path_admin ?>/invoice','nav-item-invoice')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-invoice" aria-hidden="true" focusable="false"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 12h6m-6 4h6"/></svg></span>
                  <span class="nav-link-title ms-2">Invoice</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-payment-link <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Payment Link','<?php echo $site_url.$path_admin ?>/payment-link','nav-item-payment-link')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-payment-link" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07L11.3 4.6"/><path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.7-1.67"/></svg></span>
                  <span class="nav-link-title ms-2">Payment Link</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-brand-setting <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Brand Settings','<?php echo $site_url.$path_admin ?>/brand-setting','nav-item-brand-setting')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-brand-settings" aria-hidden="true" focusable="false"><path d="M3 21h8M5 21V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v5M9 7h1m4 0h1M9 11h1m-1 4h1"/><circle cx="17" cy="17" r="3"/><path d="M17 12.5V14m0 6v1.5M12.5 17H14m6 0h1.5m-7.7-3.2 1.1 1.1m4.2 4.2 1.1 1.1m0-6.4-1.1 1.1m-4.2 4.2-1.1 1.1"/></svg></span>
                  <span class="nav-link-title ms-2">Brand Settings</span>
                </a>
              </li>

              
              <li class="card-title pt-3">Developers</li>

              
              <li class="nav-item nav-item-plugins"
                  onclick="load_content('Plugins','<?php echo $site_url.$path_admin ?>/plugins','nav-item-plugins')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-plugins" aria-hidden="true" focusable="false"><path d="M5 7h4v-1a2 2 0 1 1 4 0v1h4a1 1 0 0 1 1 1v4h-1a2 2 0 1 0 0 4h1v4a1 1 0 0 1-1 1h-4v-1a2 2 0 1 0-4 0v1H5a1 1 0 0 1-1-1v-4H3a2 2 0 1 1 0-4h1V8a1 1 0 0 1 1-1Z"/></svg></span>
                  <span class="nav-link-title ms-2">Plugins</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-api-docs <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>"
                  onclick="load_content('API Documentation','<?php echo $site_url.$path_admin ?>/brand-setting/api-docs','nav-item-api-docs')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-api-docs" aria-hidden="true" focusable="false"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M9 8h6M9 12h4"/></svg></span>
                  <span class="nav-link-title ms-2">API Documentation</span>
                </a>
              </li>

              
              <li class="card-title pt-3">MFS Automation</li>

              
              <li class="nav-item nav-item-sms-data <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'sms_data', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('SMS Data','<?php echo $site_url.$path_admin ?>/sms-data','nav-item-sms-data')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-sms-data" aria-hidden="true" focusable="false"><path d="M20 14a3 3 0 0 1-3 3H8l-5 4V6a3 3 0 0 1 3-3h11a3 3 0 0 1 3 3v8Z"/><path d="M7 8h9m-9 4h6"/></svg></span>
                  <span class="nav-link-title ms-2">SMS Data</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-devices <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Devices','<?php echo $site_url.$path_admin ?>/devices','nav-item-devices')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-devices" aria-hidden="true" focusable="false"><rect x="6" y="2.5" width="12" height="19" rx="3"/><path d="M10 5h4m-3 13.5h2"/></svg></span>
                  <span class="nav-link-title ms-2">Devices</span>
                </a>
              </li>

              
              <li class="card-title pt-3">Administration</li>
              
              
              <li class="nav-item nav-item-addons <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Addons','<?php echo $site_url.$path_admin ?>/addons','nav-item-addons')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-addons" aria-hidden="true" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/><path d="M17.5 3v7M14 6.5h7"/></svg></span>
                  <span class="nav-link-title ms-2">Addons</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-domains <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Domains','<?php echo $site_url.$path_admin ?>/domains','nav-item-domains')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-domains" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18M4.5 7.5h15m-15 9h15"/></svg></span>
                  <span class="nav-link-title ms-2">Domains</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-staff-management <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('Staff Management','<?php echo $site_url.$path_admin ?>/staff-management','nav-item-staff-management')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-staff-management" aria-hidden="true" focusable="false"><circle cx="9" cy="7" r="3.5"/><path d="M2.5 20v-2a5 5 0 0 1 5-5h3a5 5 0 0 1 4 2m1-6 2 2 4-4"/></svg></span>
                  <span class="nav-link-title ms-2">Staff Management</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-system-settings <?= canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role']) ? '' : 'd-none' ?>" 
                  onclick="load_content('System Settings','<?php echo $site_url.$path_admin ?>/system-settings','nav-item-system-settings')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-system-settings" aria-hidden="true" focusable="false"><path d="M4 6h4m4 0h8M4 12h9m4 0h3M4 18h3m4 0h9"/><circle cx="10" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="9" cy="18" r="2"/></svg></span>
                  <span class="nav-link-title ms-2">System Settings</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-system-logs <?= ($global_user_response['response'][0]['role'] == 'admin' || empty($global_user_response['response'][0]['role'])) ? '' : 'd-none' ?>" 
                  onclick="load_content('System Logs','<?php echo $site_url.$path_admin ?>/system-logs','nav-item-system-logs')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-system-logs" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="m7 9 3 3-3 3m6 0h4"/></svg></span>
                  <span class="nav-link-title ms-2">System Logs</span>
                </a>
              </li>

              
              <li class="nav-item nav-item-support" onclick="load_content('Support','<?php echo $site_url.$path_admin ?>/support','nav-item-support')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-support" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M5.6 5.6l3.9 3.9m5 5l3.9 3.9m0-12.8l-3.9 3.9m-5 5l-3.9 3.9"/></svg></span>
                  <span class="nav-link-title ms-2">Support</span>
                </a>
              </li>

              <li class="nav-item nav-item-donate-us" onclick="load_content('Donate Us','<?php echo $site_url.$path_admin ?>/donate','nav-item-donate-us')">
                <a href="javascript:void(0)" class="nav-link d-flex align-items-center rounded">
                  <span class="nav-link-icon d-inline-flex align-items-center justify-content-center"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="pp-sidebar-icon pp-sidebar-icon-donate-us" aria-hidden="true" focusable="false"><path d="M20.5 5.5a5 5 0 0 0-7 0L12 7l-1.5-1.5a5 5 0 0 0-7 7L12 21l8.5-8.5a5 5 0 0 0 0-7Z"/></svg></span>
                  <span class="nav-link-title ms-2">Donate Us</span>
                </a>
              </li>

            </ul>
          </div>
        </div>

        <div class="page-wrapper">
            <style>
                .pp-top-notice {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    padding: 10px 14px;
                    margin-bottom: 14px;
                    border-radius: 12px;
                    border: 1px solid #bfdbfe;
                    background: linear-gradient(90deg, #eff6ff 0%, #f8fafc 100%);
                    color: #1e3a8a;
                    font-size: 13px;
                    line-height: 1.45;
                    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
                    transition: opacity .18s ease, transform .18s ease;
                }
                .pp-top-notice.pp-notice-warning {
                    border-color: #fde68a;
                    background: linear-gradient(90deg, #fffbeb 0%, #fefce8 100%);
                    color: #92400e;
                }
                .pp-top-notice.pp-notice-danger {
                    border-color: #fecaca;
                    background: linear-gradient(90deg, #fef2f2 0%, #fff1f2 100%);
                    color: #991b1b;
                }
                .pp-top-notice.pp-notice-success {
                    border-color: #bbf7d0;
                    background: linear-gradient(90deg, #ecfdf5 0%, #f0fdf4 100%);
                    color: #065f46;
                }
                .pp-top-notice-left {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    min-width: 0;
                    flex: 1 1 auto;
                }
                .pp-top-notice-ico {
                    width: 28px;
                    height: 28px;
                    min-width: 28px;
                    border-radius: 8px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    background: rgba(37, 99, 235, 0.12);
                    color: #2563eb;
                    flex-shrink: 0;
                }
                .pp-notice-warning .pp-top-notice-ico { background: rgba(217, 119, 6, 0.14); color: #d97706; }
                .pp-notice-danger .pp-top-notice-ico { background: rgba(220, 38, 38, 0.12); color: #dc2626; }
                .pp-notice-success .pp-top-notice-ico { background: rgba(5, 150, 105, 0.12); color: #059669; }
                .pp-top-notice-body {
                    display: flex;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 6px;
                    min-width: 0;
                }
                .pp-top-notice-badge {
                    font-size: 10px;
                    font-weight: 700;
                    letter-spacing: 0.05em;
                    text-transform: uppercase;
                    padding: 2px 7px;
                    border-radius: 999px;
                    background: #2563eb;
                    color: #ffffff;
                    flex-shrink: 0;
                }
                .pp-notice-warning .pp-top-notice-badge { background: #d97706; }
                .pp-notice-danger .pp-top-notice-badge { background: #dc2626; }
                .pp-notice-success .pp-top-notice-badge { background: #059669; }
                .pp-top-notice-title {
                    font-weight: 600;
                    color: inherit;
                }
                .pp-top-notice-msg {
                    opacity: 0.88;
                }
                .pp-top-notice-right {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    flex-shrink: 0;
                }
                .pp-top-notice-cta {
                    display: inline-flex;
                    align-items: center;
                    gap: 5px;
                    padding: 5px 12px;
                    border-radius: 8px;
                    font-size: 12px;
                    font-weight: 600;
                    text-decoration: none;
                    background: #2563eb;
                    color: #ffffff !important;
                    border: none;
                    cursor: pointer;
                    white-space: nowrap;
                    transition: filter .14s ease, transform .14s ease;
                }
                .pp-top-notice-cta:hover { filter: brightness(1.08); text-decoration: none; }
                .pp-notice-warning .pp-top-notice-cta { background: #d97706; }
                .pp-notice-danger .pp-top-notice-cta { background: #dc2626; }
                .pp-notice-success .pp-top-notice-cta { background: #059669; }
                .pp-top-notice-close {
                    width: 26px;
                    height: 26px;
                    border-radius: 7px;
                    border: none;
                    background: transparent;
                    color: inherit;
                    opacity: 0.55;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    padding: 0;
                    transition: opacity .14s ease, background .14s ease;
                }
                .pp-top-notice-close:hover { opacity: 1; background: rgba(15, 23, 42, 0.07); }

                [data-bs-theme="dark"] .pp-top-notice {
                    border-color: rgba(59, 130, 246, 0.35);
                    background: linear-gradient(90deg, rgba(37, 99, 235, 0.16) 0%, rgba(24, 24, 27, 0.9) 100%);
                    color: #dbeafe;
                }
                [data-bs-theme="dark"] .pp-top-notice.pp-notice-warning {
                    border-color: rgba(245, 158, 11, 0.35);
                    background: linear-gradient(90deg, rgba(217, 119, 6, 0.16) 0%, rgba(24, 24, 27, 0.9) 100%);
                    color: #fef3c7;
                }
                [data-bs-theme="dark"] .pp-top-notice.pp-notice-danger {
                    border-color: rgba(239, 68, 68, 0.35);
                    background: linear-gradient(90deg, rgba(220, 38, 38, 0.16) 0%, rgba(24, 24, 27, 0.9) 100%);
                    color: #fee2e2;
                }
                [data-bs-theme="dark"] .pp-top-notice.pp-notice-success {
                    border-color: rgba(16, 185, 129, 0.35);
                    background: linear-gradient(90deg, rgba(5, 150, 105, 0.16) 0%, rgba(24, 24, 27, 0.9) 100%);
                    color: #d1fae5;
                }
                [data-bs-theme="dark"] .pp-top-notice-close:hover { background: rgba(255, 255, 255, 0.08); }
                @media (max-width: 640px) {
                    .pp-top-notice {
                        position: relative;
                        flex-direction: column;
                        align-items: stretch;
                        gap: 8px;
                        padding: 12px 14px;
                        margin-bottom: 12px;
                        border-radius: 12px;
                        border-left-width: 3.5px;
                        border-left-color: #2563eb;
                        font-size: 12.5px;
                    }
                    .pp-top-notice.pp-notice-warning { border-left-color: #d97706; }
                    .pp-top-notice.pp-notice-danger  { border-left-color: #dc2626; }
                    .pp-top-notice.pp-notice-success { border-left-color: #059669; }
                    .pp-top-notice-left {
                        align-items: flex-start;
                        gap: 0;
                        padding-right: 26px;
                    }
                    .pp-top-notice-ico {
                        display: none;
                    }
                    .pp-top-notice-body {
                        gap: 4px 7px;
                    }
                    .pp-top-notice-title {
                        font-size: 13px;
                        line-height: 1.35;
                    }
                    .pp-top-notice-msg {
                        flex-basis: 100%;
                        font-size: 12px;
                        line-height: 1.45;
                        margin-top: 1px;
                    }
                    .pp-top-notice-right {
                        padding-left: 0;
                        margin-top: 2px;
                    }
                    .pp-top-notice-cta {
                        padding: 6px 13px;
                        font-size: 12px;
                        border-radius: 8px;
                    }
                    .pp-top-notice-right:not(:has(.pp-top-notice-cta)) {
                        display: contents;
                    }
                    .pp-top-notice-close {
                        position: absolute;
                        top: 9px;
                        right: 9px;
                    }
                }
            </style>
            <div id="ppTopNoticeBar" class="pp-top-notice d-none d-print-none" role="status" aria-live="polite"></div>
            <script>
            (function () {
                var bar = document.getElementById('ppTopNoticeBar');
                if (!bar) return;
                var currentVer = <?php echo json_encode((string)($professorpay_current_version['version_name'] ?? '2.0.2')); ?>;
                var siteUrl = <?php echo json_encode((string)$site_url); ?>;
                var adminBase = <?php echo json_encode((string)($site_url . $path_admin)); ?>;
                var isLocal = /^(localhost|127\.0\.0\.1|::1)$/i.test(window.location.hostname);
                var activeNotice = null;
                var noticeDismissed = false;

                function isDashboardRoute(cleanPath, navId) {
                    if (navId === 'nav-item-dashboard' || navId === 'nav-menu-dashboard') return true;
                    if (typeof cleanPath === 'string') {
                        var cp = cleanPath.replace(/^\/+|\/+$/g, '').toLowerCase();
                        return cp === '' || cp === 'dashboard';
                    }
                    var p = (window.location.pathname || '').replace(/\/+$/, '').toLowerCase();
                    return p === '' || /\/dashboard$/.test(p) || /\/(pp-admin|console|admin)$/.test(p);
                }
                function syncNoticeScope(cleanPath, navId) {
                    if (!activeNotice || noticeDismissed) {
                        bar.classList.add('d-none');
                        return;
                    }
                    var scope = String(activeNotice.scope || (activeNotice.type === 'danger' ? 'all' : 'dashboard')).toLowerCase();
                    var visible = (scope === 'all') || isDashboardRoute(cleanPath, navId);
                    bar.classList.toggle('d-none', !visible);
                }
                window.__ppNoticeSyncScope = syncNoticeScope;

                function esc(s) {
                    return String(s || '').replace(/[&<>"']/g, function (c) {
                        return ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[c];
                    });
                }
                function cmpVer(a, b) {
                    var pa = String(a || '').replace(/^v/i, '').split('.').map(Number);
                    var pb = String(b || '').replace(/^v/i, '').split('.').map(Number);
                    for (var i = 0; i < Math.max(pa.length, pb.length); i++) {
                        var da = pa[i] || 0, db = pb[i] || 0;
                        if (da !== db) return da > db ? 1 : -1;
                    }
                    return 0;
                }
                function iconFor(type) {
                    if (type === 'warning') return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
                    if (type === 'danger') return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>';
                    if (type === 'success') return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>';
                    return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>';
                }
                function renderNotice(n) {
                    if (!n || !n.active) return false;
                    var nid = String(n.id || 'default');
                    try {
                        var dismissedAt = Number(localStorage.getItem('pp_notice_dismiss_' + nid) || 0);
                        if (dismissedAt && (Date.now() - dismissedAt) < 24 * 3600 * 1000) return false;
                    } catch (e) {}

                    var type = ['info', 'warning', 'danger', 'success'].indexOf(n.type) !== -1 ? n.type : 'info';
                    activeNotice = n;
                    noticeDismissed = false;
                    bar.className = 'pp-top-notice pp-notice-' + type + ' d-none d-print-none';

                    var ctaHtml = '';
                    if (n.cta_text) {
                        if (n.cta_action === 'system-update') {
                            ctaHtml = '<button type="button" class="pp-top-notice-cta" id="ppNoticeCtaBtn">' + esc(n.cta_text) + ' <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></button>';
                        } else if (n.cta_url && /^https?:\/\//i.test(n.cta_url)) {
                            ctaHtml = '<a href="' + esc(n.cta_url) + '" target="_blank" rel="noopener" class="pp-top-notice-cta">' + esc(n.cta_text) + ' <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg></a>';
                        }
                    }
                    var closeHtml = (n.dismissible === false) ? '' : '<button type="button" class="pp-top-notice-close" id="ppNoticeCloseBtn" aria-label="Dismiss notice" title="Dismiss"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>';

                    bar.innerHTML =
                        '<div class="pp-top-notice-left">' +
                            '<span class="pp-top-notice-ico">' + iconFor(type) + '</span>' +
                            '<div class="pp-top-notice-body">' +
                                (n.badge ? '<span class="pp-top-notice-badge">' + esc(n.badge) + '</span>' : '') +
                                (n.title ? '<span class="pp-top-notice-title">' + esc(n.title) + '</span>' : '') +
                                (n.message ? '<span class="pp-top-notice-msg">' + esc(n.message) + '</span>' : '') +
                            '</div>' +
                        '</div>' +
                        '<div class="pp-top-notice-right">' + ctaHtml + closeHtml + '</div>';

                    var ctaBtn = document.getElementById('ppNoticeCtaBtn');
                    if (ctaBtn) {
                        ctaBtn.addEventListener('click', function () {
                            if (typeof load_content === 'function') {
                                load_content('System Update', adminBase + '/system-settings/update', 'nav-item-system-settings');
                            }
                        });
                    }
                    var closeBtn = document.getElementById('ppNoticeCloseBtn');
                    if (closeBtn) {
                        closeBtn.addEventListener('click', function () {
                            noticeDismissed = true;
                            bar.classList.add('d-none');
                            try { localStorage.setItem('pp_notice_dismiss_' + nid, String(Date.now())); } catch (e) {}
                        });
                    }
                    syncNoticeScope();
                    return true;
                }

                function checkAutoUpdate() {
                    var cacheKey = 'pp_latest_rel_cache_v1';
                    try {
                        var cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
                        if (cached && cached.ts && (Date.now() - cached.ts) < 6 * 3600 * 1000) {
                            if (cached.tag && cmpVer(cached.tag, currentVer) > 0) {
                                renderNotice({
                                    active: true,
                                    id: 'update-' + cached.tag,
                                    type: 'info',
                                    badge: 'NEW VERSION',
                                    title: 'Profess0rPay ' + cached.tag + ' is available',
                                    message: 'A newer version is ready with security and performance improvements.',
                                    cta_text: 'Update Now',
                                    cta_action: 'system-update',
                                    dismissible: true
                                });
                            }
                            return;
                        }
                    } catch (e) {}

                    fetch('https://api.github.com/repos/profess0r-null/profess0rpay/releases/latest', { cache: 'no-store' })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (rel) {
                            if (!rel || !rel.tag_name) return;
                            try { localStorage.setItem(cacheKey, JSON.stringify({ ts: Date.now(), tag: rel.tag_name })); } catch (e) {}
                            if (cmpVer(rel.tag_name, currentVer) > 0) {
                                renderNotice({
                                    active: true,
                                    id: 'update-' + rel.tag_name,
                                    type: 'info',
                                    badge: 'NEW VERSION',
                                    title: 'Profess0rPay ' + rel.tag_name + ' is available',
                                    message: 'A newer version is ready with security and performance improvements.',
                                    cta_text: 'Update Now',
                                    cta_action: 'system-update',
                                    dismissible: true
                                });
                            }
                        }).catch(function () {});
                }

                var noticeUrl = isLocal
                    ? (siteUrl.replace(/\/$/, '') + '/notice.json?t=' + Date.now())
                    : 'https://raw.githubusercontent.com/profess0r-null/profess0rpay/main/notice.json';

                fetch(noticeUrl, { cache: 'no-store' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!renderNotice(data)) checkAutoUpdate();
                    })
                    .catch(function () { checkAutoUpdate(); });
            })();
            </script>
            <div class="root-print" style="max-width: 1200px; width: 100%; margin: auto; margin-top: 0px;">
                <style>
                    @keyframes ppSkelShimmer {
                        0% { background-position: 200% 0; }
                        100% { background-position: -200% 0; }
                    }
                    .pp-skel-wrap { padding: 4px 2px 16px; }
                    .pp-skel-bar {
                        border-radius: 8px;
                        background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
                        background-size: 200% 100%;
                        animation: ppSkelShimmer 1.35s ease-in-out infinite;
                    }
                    .pp-skel-head {
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        gap: 12px;
                        margin-bottom: 18px;
                    }
                    .pp-skel-grid {
                        display: grid;
                        grid-template-columns: repeat(4, minmax(0, 1fr));
                        gap: 14px;
                        margin-bottom: 16px;
                    }
                    .pp-skel-card {
                        background: #ffffff;
                        border: 1px solid #e4e4e7;
                        border-radius: 12px;
                        padding: 16px;
                    }
                    .pp-skel-table-row {
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        gap: 12px;
                        padding: 12px 0;
                        border-top: 1px solid #f1f5f9;
                    }
                    [data-bs-theme="dark"] .pp-skel-bar {
                        background: linear-gradient(90deg, #27272a 25%, #323238 50%, #27272a 75%);
                        background-size: 200% 100%;
                    }
                    [data-bs-theme="dark"] .pp-skel-card {
                        background: #18181b;
                        border-color: #27272a;
                    }
                    [data-bs-theme="dark"] .pp-skel-table-row {
                        border-top-color: #27272a;
                    }
                    @media (max-width: 767.98px) {
                        .pp-skel-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
                        .pp-skel-card { padding: 13px; }
                        .pp-skel-head-actions { display: none; }
                    }
                </style>
                <div class="pp-skel-wrap" aria-busy="true" aria-label="Loading page">
                    <div class="pp-skel-head">
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div class="pp-skel-bar" style="width:110px;height:12px;"></div>
                            <div class="pp-skel-bar" style="width:170px;height:24px;"></div>
                        </div>
                        <div class="pp-skel-head-actions" style="display:flex;gap:8px;">
                            <div class="pp-skel-bar" style="width:112px;height:36px;border-radius:9px;"></div>
                            <div class="pp-skel-bar" style="width:94px;height:36px;border-radius:9px;"></div>
                        </div>
                    </div>
                    <div class="pp-skel-grid">
                        <div class="pp-skel-card"><div class="pp-skel-bar" style="width:60%;height:12px;margin-bottom:12px;"></div><div class="pp-skel-bar" style="width:45%;height:24px;margin-bottom:10px;"></div><div class="pp-skel-bar" style="width:72%;height:10px;"></div></div>
                        <div class="pp-skel-card"><div class="pp-skel-bar" style="width:65%;height:12px;margin-bottom:12px;"></div><div class="pp-skel-bar" style="width:38%;height:24px;margin-bottom:10px;"></div><div class="pp-skel-bar" style="width:55%;height:10px;"></div></div>
                        <div class="pp-skel-card"><div class="pp-skel-bar" style="width:58%;height:12px;margin-bottom:12px;"></div><div class="pp-skel-bar" style="width:42%;height:24px;margin-bottom:10px;"></div><div class="pp-skel-bar" style="width:68%;height:10px;"></div></div>
                        <div class="pp-skel-card"><div class="pp-skel-bar" style="width:62%;height:12px;margin-bottom:12px;"></div><div class="pp-skel-bar" style="width:35%;height:24px;margin-bottom:10px;"></div><div class="pp-skel-bar" style="width:60%;height:10px;"></div></div>
                    </div>
                    <div class="pp-skel-card">
                        <div class="pp-skel-bar" style="width:150px;height:16px;margin-bottom:14px;"></div>
                        <div class="pp-skel-table-row"><div class="pp-skel-bar" style="width:28%;height:13px;"></div><div class="pp-skel-bar" style="width:22%;height:13px;"></div><div class="pp-skel-bar" style="width:18%;height:13px;"></div></div>
                        <div class="pp-skel-table-row"><div class="pp-skel-bar" style="width:34%;height:13px;"></div><div class="pp-skel-bar" style="width:18%;height:13px;"></div><div class="pp-skel-bar" style="width:20%;height:13px;"></div></div>
                        <div class="pp-skel-table-row"><div class="pp-skel-bar" style="width:25%;height:13px;"></div><div class="pp-skel-bar" style="width:24%;height:13px;"></div><div class="pp-skel-bar" style="width:16%;height:13px;"></div></div>
                    </div>
                </div>
            </div>

            <style>
                .pp-admin-footer{width:100%;margin-top:auto;padding:40px 20px 10px;font-size:12.5px;color:var(--pp-dark-muted, #64748b)}
                .pp-admin-footer-inner{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
                .pp-admin-footer-left,.pp-admin-footer-links{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
                .pp-admin-footer a{color:inherit;text-decoration:none;transition:color .14s}
                .pp-admin-footer a:hover{color:var(--pp-dark-ink, #0f172a);text-decoration:none}
                .pp-admin-footer-sep{opacity:.45;user-select:none}
                @media (max-width: 640px){
                    .pp-admin-footer{padding:32px 12px 10px}
                    .pp-admin-footer-inner{flex-direction:column;align-items:center;text-align:center}
                    .pp-admin-footer-left,.pp-admin-footer-links{justify-content:center}
                }
            </style>
            <footer class="pp-admin-footer d-print-none">
                <div class="pp-admin-footer-inner">
                    <div class="pp-admin-footer-left">
                        <span>&copy; <?php echo date('Y'); ?> <a href="https://github.com/profess0r-null/profess0rpay" target="_blank" rel="noopener">Profess0rPay</a>. All rights reserved.</span>
                        <span class="pp-admin-footer-sep">&middot;</span>
                        <a href="https://github.com/profess0r-null/profess0rpay/releases/tag/<?php echo htmlspecialchars($professorpay_current_version['version_name'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($professorpay_current_version['version_name'], ENT_QUOTES, 'UTF-8'); ?></a>
                    </div>
                    <div class="pp-admin-footer-links">
                        <a href="javascript:void(0)" onclick="load_content('API Documentation','<?php echo $site_url.$path_admin ?>/brand-setting/api-docs','nav-item-api-docs')">API Docs</a>
                        <span class="pp-admin-footer-sep">&middot;</span>
                        <a href="https://github.com/profess0r-null/profess0rpay#readme" target="_blank" rel="noopener">Documentation</a>
                        <span class="pp-admin-footer-sep">&middot;</span>
                        <a href="https://github.com/profess0r-null/profess0rpay" target="_blank" rel="noopener">Modules</a>
                        <span class="pp-admin-footer-sep">&middot;</span>
                        <a href="https://t.me/profess0rpay" target="_blank" rel="noopener">Telegram</a>
                    </div>
                </div>
            </footer>

        </div>
    </div>

    <style>
        #model-my-two-step-verify .modal-dialog {
            max-width: 440px;
        }
        #model-my-two-step-verify .modal-content {
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 14px;
            box-shadow: 0 20px 45px -12px rgba(9, 9, 11, 0.22);
            overflow: hidden;
        }
        #model-my-two-step-verify .modal-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-surface, #ffffff);
            align-items: center;
            gap: 12px;
        }
        #model-my-two-step-verify .tsv-head-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        #model-my-two-step-verify .tsv-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: var(--pp-dark-blue-bg, #eff6ff);
            border: 1px solid var(--pp-dark-blue-line, #bfdbfe);
            color: var(--pp-dark-blue, #2563eb);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }
        #model-my-two-step-verify .tsv-icon svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.9;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        #model-my-two-step-verify .modal-title {
            font-size: 15.5px;
            font-weight: 600;
            color: var(--pp-dark-ink, #09090b);
            line-height: 20px;
        }
        #model-my-two-step-verify .modal-body {
            padding: 20px 22px;
        }
        #model-my-two-step-verify .tsv-desc {
            margin: 0 0 16px;
            font-size: 13.5px;
            line-height: 1.55;
            color: var(--pp-dark-muted, #52525b);
        }
        #model-my-two-step-verify .tsv-label {
            display: block;
            margin-bottom: 6px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--pp-dark-ink, #18181b);
        }
        #model-my-two-step-verify .tsv-input-wrap {
            position: relative;
        }
        #model-my-two-step-verify .tsv-input {
            width: 100%;
            height: 40px;
            padding: 8px 12px;
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            border-radius: 8px;
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #09090b);
            font-size: 14px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        #model-my-two-step-verify .tsv-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        #model-my-two-step-verify .tsv-input.is-otp {
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.14em;
        }
        #model-my-two-step-verify .tsv-input.has-toggle {
            padding-right: 40px;
        }
        #model-my-two-step-verify .tsv-eye-btn {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            border: 0;
            background: transparent;
            color: var(--pp-dark-muted, #71717a);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        #model-my-two-step-verify .tsv-eye-btn:hover {
            background: var(--pp-dark-soft, #f4f4f5);
            color: var(--pp-dark-ink, #09090b);
        }
        #model-my-two-step-verify .tsv-eye-btn svg {
            width: 17px;
            height: 17px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.85;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        #model-my-two-step-verify .modal-footer {
            padding: 14px 22px;
            background: var(--pp-dark-soft, #fafafa);
            border-top: 1px solid var(--pp-dark-line, #e4e4e7);
            gap: 10px;
        }
        #model-my-two-step-verify .tsv-btn {
            height: 36px;
            padding: 0 16px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #18181b);
            cursor: pointer;
            transition: background 0.15s, border-color 0.15s;
        }
        #model-my-two-step-verify .tsv-btn:hover {
            background: var(--pp-dark-soft, #f4f4f5);
        }
        #model-my-two-step-verify .tsv-btn.primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
        }
        #model-my-two-step-verify .tsv-btn.primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .modal-content,
        [data-bs-theme="dark"] #model-my-two-step-verify .modal-header {
            background: #18181b;
            border-color: #27272a;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .modal-title,
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-label {
            color: #f4f4f5;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-desc {
            color: #a1a1aa;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-icon {
            background: rgba(37, 99, 235, 0.16);
            border-color: rgba(59, 130, 246, 0.35);
            color: #60a5fa;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-input {
            background: #111114;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .modal-footer {
            background: #111114;
            border-color: #27272a;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-btn:not(.primary) {
            background: #18181b;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        .form-control:focus,
        .form-select:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14) !important;
        }
        .form-check-input:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14) !important;
        }
        .form-check-input:checked {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
        }
        #model-my-action-confirmation .modal-dialog {
            max-width: 420px;
        }
        #model-my-action-confirmation .modal-content {
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 14px;
            box-shadow: 0 20px 45px -12px rgba(9, 9, 11, 0.22);
            overflow: hidden;
        }
        #model-my-action-confirmation .modal-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-surface, #ffffff);
        }
        #model-my-action-confirmation .modal-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--pp-dark-ink, #09090b);
        }
        #model-my-action-confirmation .modal-body {
            padding: 18px 22px;
            color: var(--pp-dark-muted, #52525b);
            font-size: 14px;
            line-height: 1.5;
        }
        #model-my-action-confirmation .modal-body p {
            margin: 0;
        }
        #model-my-action-confirmation .modal-footer {
            padding: 14px 22px;
            background: var(--pp-dark-soft, #fafafa);
            border-top: 1px solid var(--pp-dark-line, #e4e4e7);
            gap: 10px;
        }
        #model-my-action-confirmation .modal-footer .btn {
            height: 36px;
            padding: 0 16px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
        }
        [data-bs-theme="dark"] #model-my-action-confirmation .modal-content,
        [data-bs-theme="dark"] #model-my-action-confirmation .modal-header {
            background: #18181b;
            border-color: #27272a;
        }
        [data-bs-theme="dark"] #model-my-action-confirmation .modal-title {
            color: #f4f4f5;
        }
        [data-bs-theme="dark"] #model-my-action-confirmation .modal-body {
            color: #a1a1aa;
        }
        [data-bs-theme="dark"] #model-my-action-confirmation .modal-footer {
            background: #111114;
            border-color: #27272a;
        }
        #model-my-two-step-verify .tsv-otp-grid {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
        }
        #model-my-two-step-verify .tsv-otp-sep {
            width: 8px;
            height: 2px;
            border-radius: 2px;
            background: var(--pp-dark-line-strong, #cbd5e1);
            flex: none;
        }
        #model-my-two-step-verify .tsv-otp-box {
            flex: none;
            width: 44px;
            height: 46px;
            padding: 0;
            text-align: center;
            font-size: 18px;
            font-weight: 700;
            border-radius: 9px;
            border: 1px solid var(--pp-dark-line-strong, #d4d4d8);
            background: var(--pp-dark-input, #ffffff);
            color: var(--pp-dark-ink, #09090b);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        #model-my-two-step-verify .tsv-otp-box:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-otp-box {
            background: #111114;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        [data-bs-theme="dark"] #model-my-two-step-verify .tsv-otp-sep {
            background: #3f3f46;
        }
    </style>

    <div class="modal fade" id="model-my-two-step-verify" data-bs-keyboard="false" tabindex="-1" aria-labelledby="tsvModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="tsv-head-wrap">
                        <div class="tsv-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3 4 7v5c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V7l-8-4Z"/><path d="m9.5 12.2 1.8 1.8 3.6-3.8"/></svg>
                        </div>
                        <h5 class="modal-title m-0" id="tsvModalTitle">Two-Step Verification</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="tsv-desc">To perform this action, please complete 2-step verification to protect your account from unauthorized access.</p>

                    <input type="hidden" id="my-two-step-verify-btn">

                    <?php if (($global_user_response['response'][0]['2fa_status'] ?? '') == "enable"): ?>
                        <div>
                            <label class="tsv-label">6-digit authenticator code <span class="text-danger">*</span></label>
                            <input type="hidden" id="my-two-step-verify-code" name="my-two-step-verify-code" value="">
                            <div class="tsv-otp-grid" id="tsv-otp-grid">
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" data-tsv-otp aria-label="Digit 1">
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-tsv-otp aria-label="Digit 2">
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-tsv-otp aria-label="Digit 3">
                                <span class="tsv-otp-sep" aria-hidden="true"></span>
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-tsv-otp aria-label="Digit 4">
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-tsv-otp aria-label="Digit 5">
                                <input type="text" class="tsv-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-tsv-otp aria-label="Digit 6">
                            </div>
                        </div>
                    <?php else: ?>
                        <div>
                            <label for="my-two-step-verify-code" class="tsv-label">Current Password <span class="text-danger">*</span></label>
                            <div class="tsv-input-wrap">
                                <input type="password" class="tsv-input has-toggle" id="my-two-step-verify-code" name="my-two-step-verify-code" autocomplete="current-password" placeholder="Enter your password" onkeydown="if(event.key==='Enter'){event.preventDefault();two_step_verify_tab_btn();}" required>
                                <button type="button" class="tsv-eye-btn" id="two-step-toggle-pw" aria-label="Show password" title="Show password" onclick="var i=document.getElementById('my-two-step-verify-code');var s=i.type==='text';i.type=s?'password':'text';this.setAttribute('aria-label',s?'Show password':'Hide password');this.innerHTML=s?'<svg viewBox=&quot;0 0 24 24&quot;><path d=&quot;M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z&quot;/><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;3&quot;/></svg>':'<svg viewBox=&quot;0 0 24 24&quot;><path d=&quot;M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a18.4 18.4 0 0 1 5.06-5.94&quot;/><path d=&quot;M9.9 4.24A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19&quot;/><path d=&quot;M1 1l22 22&quot;/></svg>';">
                                    <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="tsv-btn me-auto" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="tsv-btn primary" id="model-my-two-step-verify-btn" onclick="two_step_verify_tab_btn()">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="model-my-action-confirmation" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title model-my-action-confirmation-btn-title" id="scrollableLabel"></h5> 
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"> 
                    <p>Are you sure you would like to perform this action on the selected items?</p>             

                    <input type="hidden" id="my-action-confirmation-btn">

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="model-my-action-confirmation-btn" onclick="my_action_confirmation_btn()">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo $site_url ?>assets/js/tabler.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/jquery-3.6.4.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/custom-toast.js?v=2.0"></script>
    <script src="<?php echo $site_url ?>assets/js/apexcharts.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/choices.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/qrcode.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/pp-image-editor.js?v=1.1"></script>
    <script src="https://cdn.jsdelivr.net/npm/hugerte@1.0.15/hugerte.min.js" integrity="sha384-++SBz4ZNK6+Er6qC5+W/sGHuQz3OyR3PhHhoSCvXxuGruy5NYAaN4rkRfyZ1ne4o" crossorigin="anonymous"></script>
    
    <input type="hidden" name="csrf_token_default" value="<?= $csrf_token; ?>">
    
    <script data-cfasync="false">
        //all declaration#
        let chartTransactionStatistics = null;
        let chartGatewayStatistics = null;
        window.InvoiceCustomerChoices = null;

        (function () {
            const choicesInstances = new Map();

            window.initChoices = function (selector = '.js-select') {
                document.querySelectorAll(selector).forEach(select => {

                    // Prevent double init
                    if (choicesInstances.has(select)) return;

                    const isMultiple = select.hasAttribute('multiple');
                    if (select.hasAttribute('required')) {
                        select.dataset.wasRequired = '1';
                        select.removeAttribute('required');
                    }

                    const instance = new Choices(select, {
                        removeItemButton: select.dataset.remove === 'true' && isMultiple,
                        searchEnabled: select.dataset.search !== 'false',
                        shouldSort: false,
                        placeholder: true,
                        placeholderValue: select.dataset.placeholder || 'Select option',
                        searchPlaceholderValue: 'Search...',
                        allowHTML: false,
                    });

                    choicesInstances.set(select, instance);
                });
            };

            document.addEventListener('DOMContentLoaded', () => initChoices());
        })();

        function initInvoiceCustomer() {
            const el = document.querySelector('.customersList');
            if (!el) return;

            // ✅ already initialized? then STOP
            if (el.dataset.choicesInitialized === '1') return;

            window.InvoiceCustomerChoices = new Choices(el, {
                removeItemButton: true,
                searchEnabled: true,
                shouldSort: false,
            });

            el.dataset.choicesInitialized = '1';
        }

        function initTags() {
            const tagInputs = document.querySelectorAll('.js-tags');

            tagInputs.forEach(input => {

                // ✅ Prevent duplicate initialization
                if (input.dataset.tagsInitialized === "1") return;
                input.dataset.tagsInitialized = "1";

                let tags = [];

                // Read existing value
                if (input.value.trim() !== '') {
                    tags = input.value.split(',').map(t => t.trim()).filter(Boolean);
                }

                // Create container
                const container = document.createElement('div');
                container.className = 'tag-container d-flex flex-wrap gap-2';
                input.parentNode.insertBefore(container, input);
                container.appendChild(input);

                // Create hidden input ONLY ONCE
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = input.id; // or input.name
                container.appendChild(hidden);

                input.removeAttribute('name');
                input.value = '';

                renderTags();

                // Add tag on Enter
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();

                        const value = input.value.trim();
                        if (!value || tags.includes(value)) return;

                        tags.push(value);
                        input.value = '';
                        renderTags();
                    }
                });

                function renderTags() {
                    container.querySelectorAll('.tag-item').forEach(tag => tag.remove());

                    tags.forEach((tag, index) => {
                        const tagEl = document.createElement('span');
                        tagEl.className = 'badge bg-primary tag-item text-white d-flex align-items-center';
                        tagEl.style.fontWeight = '400';
                        tagEl.innerHTML = `
                            ${tag}
                            <span class="ms-2 cursor-pointer" data-index="${index}">×</span>
                        `;
                        container.insertBefore(tagEl, input);
                    });

                    hidden.value = tags.join(',');
                }

                // Remove tag
                container.addEventListener('click', function (e) {
                    if (e.target.dataset.index !== undefined) {
                        tags.splice(e.target.dataset.index, 1);
                        renderTags();
                    }
                });
            });
        }

        var myModalElTWOSTEPVERIFY = document.getElementById('model-my-action-confirmation');

        myModalElTWOSTEPVERIFY.addEventListener('hidden.bs.modal', function () {
            document.querySelector("#my-action-confirmation-btn").value = '';
        });

        function show_action_confirmation_tab(btnClass, title, btnTitle, btnColor) {
            var myModalEl = document.getElementById('model-my-action-confirmation');

            closeAllBootstrapModals();

            document.querySelector(".model-my-action-confirmation-btn-title").innerHTML = title;
            document.querySelector("#model-my-action-confirmation-btn").innerHTML = btnTitle;

            const btnClasss = document.getElementById('model-my-action-confirmation-btn');

            const keepClasses = ['btn', 'btn-sm'];

            btnClasss.classList.forEach(cls => {
                if (!keepClasses.includes(cls)) {
                    btnClasss.classList.remove(cls);
                }
            });

            document.querySelector("#model-my-action-confirmation-btn").classList.add(btnColor);

            var button = document.getElementById('model-my-action-confirmation-btn');

            document.querySelector("#my-action-confirmation-btn").value = '.'+btnClass;

            $('#model-my-action-confirmation').modal('show');
        }

        function my_action_confirmation_btn(){
            var btnClass = document.querySelector("#my-action-confirmation-btn").value;

            document.querySelector(btnClass).click();
            document.querySelector("#my-action-confirmation-btn").value = '';
        }

        var myModalElTWOSTEPVERIFY = document.getElementById('model-my-two-step-verify');

        myModalElTWOSTEPVERIFY.addEventListener('hidden.bs.modal', function () {
            document.querySelector("#my-two-step-verify-code").value = '';
        });

        function copyContent(content, title, description) {
            if (!content) {
                // Show error if URL is empty
                createToast({
                    title: 'Error!',
                    description: 'No content provided to copy.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
                return;
            }

            const copySuccess = () => {
                createToast({
                    title: title,
                    description: description,
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5f38f9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-circle-check"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M9 12l2 2l4 -4" /></svg>`,
                    timeout: 4000,
                    top: 70
                });
            };

            const copyFail = (err) => {
                createToast({
                    title: 'Failed!',
                    description: 'Unable to copy the content. Please try manually.',
                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                    timeout: 6000,
                    top: 70
                });
                console.error('Clipboard error:', err);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(content).then(copySuccess).catch(copyFail);
            } else {
                const textArea = document.createElement("textarea");
                textArea.value = content;
                textArea.style.position = "fixed";
                textArea.style.left = "-999999px";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    copySuccess();
                } catch (err) {
                    copyFail(err);
                }
                document.body.removeChild(textArea);
            }
        }

        function syncTsvOtp() {
            var boxes = document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]');
            if (!boxes.length) return;
            var code = '';
            boxes.forEach(function(b) { code += (b.value || '').replace(/\D/g, '').slice(0, 1); });
            var hidden = document.getElementById('my-two-step-verify-code');
            if (hidden) hidden.value = code;
        }

        function clearTsvOtp() {
            document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]').forEach(function(b) { b.value = ''; });
            var hidden = document.getElementById('my-two-step-verify-code');
            if (hidden) hidden.value = '';
        }

        $(document).on('input', '#tsv-otp-grid [data-tsv-otp]', function() {
            var boxes = Array.prototype.slice.call(document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]'));
            var idx = boxes.indexOf(this);
            this.value = (this.value || '').replace(/\D/g, '').slice(0, 1);
            syncTsvOtp();
            if (this.value.length === 1 && idx + 1 < boxes.length) {
                boxes[idx + 1].focus();
            }
        });

        $(document).on('keydown', '#tsv-otp-grid [data-tsv-otp]', function(e) {
            var boxes = Array.prototype.slice.call(document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]'));
            var idx = boxes.indexOf(this);
            if (e.key === 'Backspace' && this.value.length === 0 && idx > 0) {
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx + 1 < boxes.length) {
                boxes[idx + 1].focus();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                two_step_verify_tab_btn();
            }
        });

        $(document).on('paste', '#tsv-otp-grid [data-tsv-otp]', function(e) {
            var boxes = Array.prototype.slice.call(document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]'));
            var idx = boxes.indexOf(this);
            var cd = e.originalEvent ? e.originalEvent.clipboardData : e.clipboardData;
            var pasted = (cd || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, boxes.length);
            if (!pasted) return;
            e.preventDefault();
            for (var j = 0; j < pasted.length && (idx + j) < boxes.length; j++) {
                boxes[idx + j].value = pasted[j];
            }
            syncTsvOtp();
            boxes[Math.min(idx + pasted.length, boxes.length - 1)].focus();
        });

        $(document).on('shown.bs.modal', '#model-my-two-step-verify', function() {
            var firstBox = document.querySelector('#tsv-otp-grid [data-tsv-otp]');
            if (firstBox) {
                firstBox.focus();
            } else {
                var inp = document.getElementById('my-two-step-verify-code');
                if (inp) inp.focus();
            }
        });

        function show_two_step_verify_tab(btnClass) {
            var myModalEl = document.getElementById('model-my-two-step-verify');

            if (myModalEl && myModalEl.classList.contains('show')) {
                syncTsvOtp();
                var my_two_step_verify_code = document.querySelector("#my-two-step-verify-code").value;

                if(my_two_step_verify_code == ""){
                    var boxes = document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]');
                    if (boxes.length) {
                        for (var i = 0; i < boxes.length; i++) {
                            if (!boxes[i].value) { boxes[i].focus(); break; }
                        }
                    } else {
                        document.querySelector("#my-two-step-verify-code").reportValidity();
                    }
                }
            }else{
                closeAllBootstrapModals();

                var button = document.getElementById('model-my-two-step-verify-btn');

                document.querySelector("#my-two-step-verify-btn").value = '.'+btnClass;
                clearTsvOtp();
                document.querySelector("#my-two-step-verify-code").value = '';

                $('#model-my-two-step-verify').modal('show');
            }
        }

        function closeAllBootstrapModals() {
            $('.modal.show').each(function() {
                $(this).modal('hide');
            });
        }

        function two_step_verify_tab_btn(){
            syncTsvOtp();
            var boxes = document.querySelectorAll('#tsv-otp-grid [data-tsv-otp]');
            if (boxes.length) {
                var code = (document.querySelector("#my-two-step-verify-code").value || '').trim();
                if (code.length < 6) {
                    for (var i = 0; i < boxes.length; i++) {
                        if (!boxes[i].value) { boxes[i].focus(); break; }
                    }
                    return;
                }
            }
            var btnClass = document.querySelector("#my-two-step-verify-btn").value;

            document.querySelector(btnClass).click();
        }

        function isMobileDevice() {
            return window.innerWidth <= 768; 
        }

        function filter_hide_show(tab){
            var element = document.querySelector('.'+tab);

            if (element.classList.contains('d-none')) {
                element.classList.remove('d-none');
            } else {
                element.classList.add('d-none');
            }
        }

        function _ppEnsureProgressBar() {
            var el = document.getElementById('ppNavProgress');
            if (!el) {
                el = document.createElement('div');
                el.id = 'ppNavProgress';
                document.body.appendChild(el);
            }
            return el;
        }
        function showProgress() {
            var el = _ppEnsureProgressBar();
            el.classList.remove('is-done');
            el.style.transform = '';
            void el.offsetWidth;
            el.classList.add('is-active');
        }

        function hideProgress() {
            var el = document.getElementById('ppNavProgress');
            if (!el) return;
            el.classList.remove('is-active');
            el.classList.add('is-done');
        }

        function set_brand(brand_id){
            var csrf_token_default = $('input[name="csrf_token_default"]').val();

            if (window.innerWidth < 768 || isMobileDevice()) {
                const sidebar = document.getElementById('sidebarMenu');
                if (sidebar && sidebar.classList.contains('show')) {
                    const oc = (window.tabler && tabler.bootstrap && tabler.bootstrap.Offcanvas)
                        ? tabler.bootstrap.Offcanvas.getInstance(sidebar)
                        : (window.bootstrap && bootstrap.Offcanvas ? bootstrap.Offcanvas.getInstance(sidebar) : null);
                    if (oc) {
                        oc.hide();
                    } else {
                        const closeBtn = sidebar.querySelector('[data-bs-dismiss="offcanvas"]');
                        if (closeBtn) closeBtn.click();
                    }
                }
            }

            showProgress();

            $.ajax({
                type: 'POST',
                url: '<?php echo $site_url.$path_admin ?>/dashboard',
                data: {action: "set-default-brand", brand_id: brand_id, csrf_token: csrf_token_default},
                dataType: 'json',
                success: function (response) {
                    $('input[name="csrf_token_default"]').val(response.csrf_token);
                    
                    document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                        input.value = response.csrf_token;
                    });

                    if (response.status === 'true') {
                        location.reload();
                    } else {
                        hideProgress();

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
                    hideProgress();
                    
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

        function initHugeRTE(selector = '.hugerte-textArea') {
            // Get all textarea elements with the class
            const elements = document.querySelectorAll(selector);

            elements.forEach(el => {
                // Avoid initializing twice
                if (!el.dataset.hugerteInitialized) {
                    let options = {
                        target: el, // Initialize directly on the element
                        height: 250,
                        menubar: false,
                        statusbar: false,
                        plugins: [
                            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor',
                            'searchreplace', 'visualblocks', 'code', 'fullscreen',
                            'insertdatetime', 'media', 'table', 'code', 'help', 'wordcount'
                        ],
                        toolbar: 'undo redo | formatselect | ' +
                                'bold italic backcolor | alignleft aligncenter ' +
                                'alignright alignjustify | bullist numlist outdent indent | ' +
                                'removeformat',
                        content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; -webkit-font-smoothing: antialiased; }'
                    };

                    // Dark mode support
                    if (document.body.dataset.bsTheme === 'dark') {
                        options.skin = 'oxide-dark';
                        options.content_css = 'dark';
                    }

                    hugeRTE.init(options);

                    // Mark as initialized
                    el.dataset.hugerteInitialized = 'true';
                }
            });
        }

        // Run it on all .hugerte-textArea textareas
        initHugeRTE();

        function getAdminPath(url) {
            let cleanUrl = url.split('?')[0];
            let adminBase = '<?php echo rtrim($site_url, "/") . "/" . $path_admin ?>';
            
            if (cleanUrl === adminBase || cleanUrl === adminBase + '/') {
                return 'dashboard';
            }
            
            let index = cleanUrl.indexOf('<?php echo $path_admin?>/');
            if (index === -1) return '';
            
            return cleanUrl.substring(index + '<?php echo $path_admin?>/'.length).replace(/^\/+/, '');
        }

        function getQueryParams(url) {
            const params = {};
            const queryString = url.split('?')[1];
            if (!queryString) return params;

            const searchParams = new URLSearchParams(queryString);
            for (const [key, value] of searchParams.entries()) {
                params[key] = value === '' ? true : value;
            }
            return params;
        }

        function initToolTips(){
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                const existing = tabler.bootstrap.Tooltip.getInstance(el);
                if (existing) {
                    existing.dispose();
                }

                const config = {
                    html: el.dataset.bsHtml === 'true',
                    placement: el.dataset.bsPlacement || 'top',
                    trigger: el.dataset.bsTrigger || 'hover focus',
                    container: 'body',
                    delay: {
                        show: 100,
                        hide: 100
                    }
                };

                if (el.dataset.bsDelay) {
                    const delay = parseInt(el.dataset.bsDelay, 10);
                    if (!isNaN(delay)) {
                        config.delay = { show: delay, hide: delay };
                    }
                }

                new tabler.bootstrap.Tooltip(el, config);
            });
        }

        let __ppNavAbort = null;
        let __ppDimTimer = null;

        function load_content(page, url, nav_id, fromPopState = false) {
            const cleanPath = getAdminPath(url);
            const queryParams = getQueryParams(url);

            if (__ppNavAbort) {
                try { __ppNavAbort.abort(); } catch (e) {}
            }
            __ppNavAbort = (typeof AbortController !== 'undefined') ? new AbortController() : null;
            const currentAbort = __ppNavAbort;

            const rootEl = document.querySelector('.root-print');
            if (__ppDimTimer) clearTimeout(__ppDimTimer);
            __ppDimTimer = setTimeout(() => {
                if (rootEl && __ppNavAbort === currentAbort) {
                    rootEl.classList.add('pp-nav-loading');
                }
            }, 90);

            showProgress();
            
            if (window.innerWidth < 768 || isMobileDevice()) {
                const sidebar = document.getElementById('sidebarMenu');
                if (sidebar && sidebar.classList.contains('show')) {
                    const oc = (window.tabler && tabler.bootstrap && tabler.bootstrap.Offcanvas)
                        ? tabler.bootstrap.Offcanvas.getInstance(sidebar)
                        : (window.bootstrap && bootstrap.Offcanvas ? bootstrap.Offcanvas.getInstance(sidebar) : null);
                    if (oc) {
                        oc.hide();
                    } else {
                        const closeBtn = sidebar.querySelector('[data-bs-dismiss="offcanvas"]');
                        if (closeBtn) closeBtn.click();
                    }
                }
            }

            fetch('<?php echo $site_url ?>', {
                method: 'POST',
                signal: currentAbort ? currentAbort.signal : undefined,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    root: cleanPath,
                    params: JSON.stringify(queryParams)
                })
            })
            .then(res => res.text())
            .then(html => {
                if (__ppNavAbort !== currentAbort) return;
                if (__ppDimTimer) { clearTimeout(__ppDimTimer); __ppDimTimer = null; }

                // Clean up all page-scoped delegated listeners from the previous SPA view so stale modal/form handlers never fire across pages
                $(document).off('.adPage .aePage .apiPage .bfCreate .bfEdit .brPage .curPage .custPage .dashPage .domPage .faqPage .gcbPage .gsPage .gwPage .invFormPage .invPage .myAcctPage .plCreate .plEdit .plPage .ppColMenu .smtpPage .suPage .suhPage .sysGenPage .thPage .tsPage .txPage .txePage');
                $('.modal-backdrop').remove();
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
                document.body.style.removeProperty('overflow');

                // Hide during synchronous DOM + Choices/HugeRTE initialization to eliminate layout shake
                if (rootEl) {
                    rootEl.classList.remove('pp-nav-loading');
                    rootEl.classList.add('pp-nav-swapping');
                }

                if (typeof window.__ppNoticeSyncScope === 'function') {
                    window.__ppNoticeSyncScope(cleanPath, nav_id);
                }

                $('.root-print').html(html);

                initHugeRTE();

                initInvoiceCustomer();

                initToolTips();

                initChoices();             
                initChoices('.js-select');

                initTags();
                if (typeof window.ppInitImageEditors === 'function') window.ppInitImageEditors(document);

                if (window.scrollY > 0) {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }

                requestAnimationFrame(() => {
                    if (rootEl) {
                        void rootEl.offsetHeight;
                        rootEl.classList.remove('pp-nav-swapping');
                    }
                });

                hideProgress();
                
                if (!fromPopState) {
                    history.pushState({ 
                        page: page, 
                        path: url, 
                        nav_id: nav_id 
                    }, "", url);
                }
            })
            .catch(error => {
                if (error && error.name === 'AbortError') return;
                if (__ppDimTimer) { clearTimeout(__ppDimTimer); __ppDimTimer = null; }
                if (rootEl) rootEl.classList.remove('pp-nav-loading', 'pp-nav-swapping');
                hideProgress();
                console.error('Error:', error);
            });

            document.querySelectorAll('#sidebarMenu .nav-link').forEach(link => {
              link.classList.remove('active');
            });
            const activeLink = document.querySelector('#sidebarMenu .' + nav_id + ' .nav-link');
            if (activeLink) {
                activeLink.classList.add('active');
            }

            document.title = page + ' - Profess0rPay';
        }

        function resetPpBulkModal(modal) {
            if (!modal) return;
            const inp = modal.querySelector('#model-bulkActionID');
            if (inp) inp.value = '';
            modal.querySelectorAll('.pp-bulk-opt').forEach(o => {
                o.classList.remove('is-selected');
                o.setAttribute('aria-checked', 'false');
            });
            const btn = modal.querySelector('.model-bulkAction-btn');
            if (btn) {
                btn.classList.remove('is-danger');
                btn.classList.add('is-primary');
            }
        }
        $(document).on('click', '#model-bulkAction.pp-bulk-modal .pp-bulk-opt', function () {
            const modal = this.closest('.pp-bulk-modal');
            const val = this.getAttribute('data-bulk-val') || '';
            const inp = modal ? modal.querySelector('#model-bulkActionID') : null;
            if (inp) inp.value = val;
            modal.querySelectorAll('.pp-bulk-opt').forEach(o => {
                const active = o === this;
                o.classList.toggle('is-selected', active);
                o.setAttribute('aria-checked', active ? 'true' : 'false');
            });
            const btn = modal.querySelector('.model-bulkAction-btn');
            if (btn) {
                const danger = this.classList.contains('is-danger');
                btn.classList.toggle('is-danger', danger);
                btn.classList.toggle('is-primary', !danger);
            }
        });
        $(document).on('keydown', '#model-bulkAction.pp-bulk-modal .pp-bulk-opt', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });
        $(document).on('show.bs.modal', '#model-bulkAction.pp-bulk-modal', function () {
            resetPpBulkModal(this);
        });
        $(document).on('hidden.bs.modal', '#model-bulkAction.pp-bulk-modal', function () {
            const confirmEl = document.querySelector('#my-action-confirmation-btn');
            if (confirmEl && confirmEl.value) return;
            resetPpBulkModal(this);
        });

        window.addEventListener("popstate", function(event) {
            if (event.state) {
                load_content(event.state.page, event.state.path, event.state.nav_id, true);
            }
        });

        document.addEventListener("DOMContentLoaded", function() {
            let currentUrlV = window.location.href;
            let baseUrl = '<?php echo rtrim($site_url, "/") . "/" . $path_admin ?>';

            var currentUrl = currentUrlV;
            if (currentUrlV.split('?')[0] === baseUrl || currentUrlV.split('?')[0] === baseUrl + '/') {
                currentUrl = baseUrl + '/dashboard' + (window.location.search || '');
            }

            const cleanPath = getAdminPath(currentUrl);

            let pageTitle = cleanPath.split('/').map(segment => segment.replace(/-/g, ' ').replace(/\b\w/g, char => char.toUpperCase())).join(' - ') || 'Dashboard';

            let nav_id = 'nav-item-' + (cleanPath.split('/')[0] || 'dashboard');

            load_content(pageTitle, currentUrl, nav_id);

            // Notification System Fetch

        });

    </script>
    <?php
      if (empty($_SESSION['notification_token'])) $_SESSION['notification_token'] = bin2hex(random_bytes(32));
    ?>
    <script>
    window.ppNotifications = <?php echo json_encode([
      'url'=>rtrim($site_url,'/').'/'.$path_admin.'/notifications_ajax',
      'base'=>rtrim($site_url,'/').'/'.$path_admin,
      'token'=>$_SESSION['notification_token'],
      'maintenance'=>in_array($global_user_response['response'][0]['role'] ?? '', ['', 'admin'], true)
    ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
    <?php readfile(__DIR__.'/notifications.js'); ?>
    </script>
    <script>
        
        function toggleDarkMode() {
            const currentTheme = document.body.getAttribute("data-bs-theme");
            const newTheme = currentTheme === "dark" ? "light" : "dark";
            window.ppTheme.set(newTheme);
            updateThemeUI(newTheme);
        }
        function updateThemeUI(theme) {
            const lightIcon = document.getElementById('theme-icon-light');
            const darkIcon = document.getElementById('theme-icon-dark');
            const themeText = document.getElementById('theme-text');
            if(theme === 'dark') {
                if(lightIcon) lightIcon.style.display = 'inline-block';
                if(darkIcon) darkIcon.style.display = 'none';
                if(themeText) themeText.innerText = 'Light Mode';
            } else {
                if(lightIcon) lightIcon.style.display = 'none';
                if(darkIcon) darkIcon.style.display = 'inline-block';
                if(themeText) themeText.innerText = 'Dark Mode';
            }
        }
        document.addEventListener("DOMContentLoaded", function() {
            const theme = document.body.dataset.bsTheme || 'light';
            updateThemeUI(theme);
            
            
            if (typeof $ !== 'undefined') {
                $.ajaxSetup({
                    error: function(jqXHR, textStatus, errorThrown) {
                        try {
                            if (jqXHR.responseText) {
                                let res = JSON.parse(jqXHR.responseText);
                                if (res.message) {
                                    createToast({
                                        title: res.title || 'Error',
                                        description: res.message,
                                        type: 'danger',
                                        icon: 'alert-circle'
                                    });
                                    return;
                                }
                            }
                        } catch (e) {}

                        if (jqXHR.status >= 500) {
                            createToast({
                                title: 'System Error',
                                description: 'An internal error occurred. Please check the system logs.',
                                type: 'danger',
                                icon: 'alert-circle'
                            });
                        }
                    }
                });
            }
            const syncFilterBadge = function(el) {
                const n = parseInt((el.textContent || '').trim(), 10);
                el.classList.toggle('has-active', !isNaN(n) && n > 0);
            };
            document.querySelectorAll('.sms-filter-icon > [id$="-filter-count"]').forEach(function(el) {
                syncFilterBadge(el);
                if (typeof MutationObserver !== 'undefined') {
                    new MutationObserver(function() { syncFilterBadge(el); })
                        .observe(el, { childList: true, characterData: true, subtree: true });
                }
            });
        });
        </script>
</body>
</html>

