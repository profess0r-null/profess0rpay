<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    // Stored-XSS guard for staff-writable theme/gateway values rendered on
    // public checkout pages. Colors are validated (not merely escaped,
    // because they land inside <style>/style="" where HTML-escaping does
    // not stop a `</style><script>` or `;}` breakout); anything that is
    // not a plain hex/rgb()/hsl()/named color falls back to a safe default.
    if (!function_exists('pp_theme_safe_color')) {
        function pp_theme_safe_color($value, $default = '#2563eb') {
            $v = trim((string)($value ?? ''));
            if ($v === '' || $v === '--') return $default;
            if (preg_match('/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v)) return $v;
            if (preg_match('/^(?:rgb|rgba|hsl|hsla)\(\s*-?[0-9.]+(?:%|deg)?(?:\s*[, ]\s*-?[0-9.]+%?){2}(?:\s*(?:,|\/)\s*[0-9.]+%?)?\s*\)$/i', $v)) return $v;
            static $named = null;
            if ($named === null) {
                $named = array_flip(explode(' ', 'aliceblue antiquewhite aqua aquamarine azure beige bisque black blanchedalmond blue blueviolet brown burlywood cadetblue chartreuse chocolate coral cornflowerblue cornsilk crimson cyan darkblue darkcyan darkgoldenrod darkgray darkgreen darkgrey darkkhaki darkmagenta darkolivegreen darkorange darkorchid darkred darksalmon darkseagreen darkslateblue darkslategray darkslategrey darkturquoise darkviolet deeppink deepskyblue dimgray dimgrey dodgerblue firebrick floralwhite forestgreen fuchsia gainsboro ghostwhite gold goldenrod gray green greenyellow grey honeydew hotpink indianred indigo ivory khaki lavender lavenderblush lawngreen lemonchiffon lightblue lightcoral lightcyan lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon lightseagreen lightskyblue lightslategray lightslategrey lightsteelblue lightyellow lime limegreen linen magenta maroon mediumaquamarine mediumblue mediumorchid mediumpurple mediumseagreen mediumslateblue mediumspringgreen mediumturquoise mediumvioletred midnightblue mintcream mistyrose moccasin navajowhite navy oldlace olive olivedrab orange orangered orchid palegoldenrod palegreen paleturquoise palevioletred papayawhip peachpuff peru pink plum powderblue purple rebeccapurple red rosybrown royalblue saddlebrown salmon sandybrown seagreen seashell sienna silver skyblue slateblue slategray slategrey snow springgreen steelblue tan teal thistle tomato transparent turquoise violet wheat white whitesmoke yellow yellowgreen'));
            }
            $lower = strtolower($v);
            return isset($named[$lower]) ? $lower : $default;
        }
    }
    // Background-image URL guard: reject quotes/parens/semicolons/angle
    // brackets/whitespace/backslashes and non-http(s) schemes so the value
    // cannot break out of url('...') inside <style> or style="...".
    if (!function_exists('pp_theme_safe_bg_url')) {
        function pp_theme_safe_bg_url($value) {
            $v = trim((string)($value ?? ''));
            if ($v === '' || $v === '--') return '';
            if (preg_match('/[\s\'"()<>;\\\\]/', $v)) return '';
            if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $v) && !preg_match('#^https?://#i', $v)) return '';
            return $v;
        }
    }

    if(isset($_GET['receipt'])){
        pp_downloadReceiptPDF($data);
        exit;
    }

    if(isset($_GET['lang'])){
        if($_GET['lang'] !== ""){
            pp_set_lang($_GET['lang']);
?>
            <script>
                location.href = '?lang=';
            </script>
<?php
            exit();
        }
    }

    $status = strtolower($data['transaction']['status'] ?? 'pending');

    if ($status === 'canceled' || $status === 'rejected') {
        if (!isset($_GET['cancel'])) {
            $_GET['cancel'] = '1';
        }
        include(__DIR__.'/checkout.php');
        exit();
    }

    $return_url = $data['transaction']['return_url'] ?? '';
    $redirect_url = (!empty($return_url) && $return_url !== '--') ? $return_url : '';
    $tx_brand_id = $data['transaction']['brand_id'] ?? ($data['brand']['id'] ?? '');
    $global_pending_redirect = ($tx_brand_id !== '' && get_env('pending_auto_redirect', $tx_brand_id, 'disabled') === 'enabled');
    $global_pending_delay = intval(get_env('pending_redirect_delay', $tx_brand_id, '3'));
    if ($global_pending_delay < 1 || $global_pending_delay > 60) $global_pending_delay = 3;
    $pending_auto_redirect = $global_pending_redirect;
    $pending_redirect_delay = $global_pending_delay;

    $support = [];
    if (isset($data['brand']['support'])) {
        $support = is_string($data['brand']['support']) ? json_decode($data['brand']['support'], true) : $data['brand']['support'];
    }

    $gateway_color = '#e2136e'; 
    $gateway_logo = '';
    $gateway_slug = '';

    global $db_prefix;

    if(in_array($status, ['completed', 'pending', 'canceled', 'rejected'])){
        $params = [ ':ref' => $data['transaction']['ref'] ];
        $response_transaction_temp = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref', '* FROM', $params),true);
        if($response_transaction_temp['status'] == true){
            $gateway_id = $response_transaction_temp['response'][0]['gateway_id'];
            $trx_id = $response_transaction_temp['response'][0]['trx_id'] ?? '';
            $source_info_raw = $response_transaction_temp['response'][0]['source_info'] ?? '--';
            $source_info_data = [];
            if ($source_info_raw !== '--') {
                $source_info_data = json_decode($source_info_raw, true) ?? [];
            }
            $params_g = [ ':gateway_id' => $gateway_id ];
            $response_gateway_temp = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id', '* FROM', $params_g),true);
            if ($gateway_id !== '' && $tx_brand_id !== '') {
                $gw_redir_res = json_decode(getData($db_prefix.'gateways_parameter', 'WHERE gateway_id = :gid AND brand_id = :bid AND option_name IN ("pending_auto_redirect", "pending_redirect_delay")', 'option_name, value FROM', [':gid' => $gateway_id, ':bid' => $tx_brand_id]), true);
                if (!empty($gw_redir_res['status']) && !empty($gw_redir_res['response'])) {
                    foreach ($gw_redir_res['response'] as $gwOpt) {
                        $optKey = $gwOpt['option_name'] ?? '';
                        $optVal = trim((string)($gwOpt['value'] ?? ''));
                        if ($optKey === 'pending_auto_redirect') {
                            if ($optVal === 'enabled') $pending_auto_redirect = true;
                            elseif ($optVal === 'disabled') $pending_auto_redirect = false;
                        } elseif ($optKey === 'pending_redirect_delay' && $optVal !== '' && $optVal !== '--' && is_numeric($optVal)) {
                            $gwDelay = intval($optVal);
                            if ($gwDelay >= 1 && $gwDelay <= 60) {
                                $pending_redirect_delay = $gwDelay;
                            }
                        }
                    }
                }
            }
            if($response_gateway_temp['status'] == true){
                $gateway_color = pp_theme_safe_color($response_gateway_temp['response'][0]['primary_color'] ?? '', '#e2136e');
                $gateway_logo = $response_gateway_temp['response'][0]['logo'] ?? '';
                $gateway_slug = $response_gateway_temp['response'][0]['slug'] ?? '';
                if (strpos(strtolower($gateway_slug), 'bkash') !== false) {
                    $gateway_logo = pp_site_address() . 'assets/images/bkash.png';
                }
            }
        }
    }

    $cartBg = 'var(--pp-dark-amber-bg, #fff3e0)';
    $cartColor = $gateway_color;
    $gwSlugLower = strtolower($gateway_slug);
    if (strpos($gwSlugLower, 'bkash') !== false) {
        $gateway_color = '#E1146D';
        $cartBg = 'var(--pp-dark-red-bg, #fce4ec)';
        $cartColor = '#E1146D';
    } elseif (strpos($gwSlugLower, 'rocket') !== false) {
        $gateway_color = '#7b2382';
        $cartBg = 'var(--pp-dark-purple-bg, #f4e7f7)';
        $cartColor = '#7b2382';
    } elseif (strpos($gwSlugLower, 'nagad') !== false) {
        $gateway_color = '#f76b2a';
        $cartBg = 'var(--pp-dark-amber-bg, #fff1e6)';
        $cartColor = '#f76b2a';
    }

    $amount = money_round($data['transaction']['amount'] ?? 0, 2);
    if (floor($amount) == $amount) {
        $amount = number_format($amount, 0, '.', '');
    }
    $currency = $data['transaction']['currency'] ?? 'BDT';
    $amountStr = $amount;
    if($currency == 'BDT') $amountStr = '<span style="margin-right: 3px; font-weight: 500 !important; font-size: 24px !important;">৳</span>'.$amount;
    else $amountStr = $amount.' '.$currency;

    $shopName = htmlspecialchars((string)($data['brand']['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    if (empty($shopName) || strtolower($shopName) === 'default') {
        $shopName = isset($data['site_name']) ? htmlspecialchars((string)$data['site_name'], ENT_QUOTES, 'UTF-8') : 'Profess0r Shop';
    }
    $invoice = $data['transaction']['ref'];

    $cartIconSVG = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l2.1 9.2a2 2 0 0 0 1.9 1.4h9.2a2 2 0 0 0 1.9-1.4L22 6H7"></path><path d="M9 20a1 1 0 1 0 0 -2 1 1 0 0 0 0 2z"></path><path d="M20 20a1 1 0 1 0 0 -2 1 1 0 0 0 0 2z"></path></svg>';
    $L = $data['lang'] ?? [];
    $pageLang = $data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en');
    $pageDir  = pp_lang_dir($pageLang);
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= $pageDir ?>">
<head>
    <?php pp_browser_error_script('checkout-status'); ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($L['status_label'] ?? 'Status', ENT_QUOTES, 'UTF-8') ?> - <?php echo htmlspecialchars((string)($data['brand']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars((string)($data['brand']['favicon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <?php echo pp_assets('head'); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">    
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', 'Hind Siliguri', sans-serif;
            background-color: var(--pp-dark-soft, #f1f5f9);
            margin: 0;
            padding: 20px 14px;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            overflow-y: auto;
            -webkit-font-smoothing: antialiased;
        }

        .pp-status-shell {
            width: 100%;
            max-width: 420px;
            margin: auto;
        }

        .pp-receipt-card {
            background: var(--pp-dark-surface, #ffffff);
            border-radius: 20px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04);
            border: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.06));
            overflow: hidden;
            position: relative;
        }

        /* Compact Top Bar */
        .pp-rc-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 18px;
            background: var(--pp-dark-surface, #ffffff);
            border-bottom: 1px solid var(--pp-dark-line, #f1f5f9);
        }
        .pp-rc-merchant {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1;
        }
        .pp-rc-merchant-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: <?= $cartBg ?>;
            color: <?= $cartColor ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pp-rc-merchant-icon svg { width: 20px; height: 20px; }
        .pp-rc-merchant-meta { min-width: 0; flex: 1; }
        .pp-rc-shop-name {
            font-size: 15px;
            font-weight: 700;
            color: var(--pp-dark-ink, #0f172a);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-family: 'Hind Siliguri', 'Inter', sans-serif;
        }
        .pp-rc-inv-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 2px;
            font-size: 11px;
            color: var(--pp-dark-muted, #64748b);
            line-height: 1.35;
        }
        .pp-rc-inv-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            word-break: break-all;
            white-space: normal;
        }
        .pp-rc-copy-mini {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: <?= $gateway_color ?>;
            cursor: pointer;
            padding: 2px;
            border-radius: 4px;
            flex-shrink: 0;
            transition: opacity 0.15s;
        }
        .pp-rc-copy-mini:hover { opacity: 0.75; }

        .pp-rc-top-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .pp-rc-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid var(--pp-dark-line, #e2e8f0);
            background: var(--pp-dark-soft, #f8fafc);
            color: var(--pp-dark-muted, #475569);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.15s, transform 0.12s;
            padding: 0;
        }
        .pp-rc-icon-btn:active { transform: scale(0.94); }
        .pp-rc-icon-btn.wa { color: #16a34a; border-color: var(--pp-dark-green-line, #bbf7d0); background: var(--pp-dark-green-bg, #f0fdf4); }
        .pp-rc-icon-btn.help { color: #2563eb; border-color: var(--pp-dark-blue-line, #bfdbfe); background: var(--pp-dark-blue-bg, #eff6ff); }

        /* Hero Section */
        .pp-rc-hero {
            padding: 24px 20px 18px;
            text-align: center;
        }
        .pp-rc-badge-icon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            animation: ppPopIn 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes ppPopIn {
            0% { transform: scale(0.75); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .pp-rc-title {
            font-size: 20px;
            font-weight: 800;
            margin: 0 0 6px;
            letter-spacing: -0.02em;
        }
        .pp-rc-desc {
            font-size: 13px;
            color: var(--pp-dark-muted, #64748b);
            line-height: 1.45;
            margin: 0 auto 14px;
            max-width: 300px;
        }
        .pp-rc-amount-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 6px 14px;
            margin-top: 2px;
            border-radius: 14px;
            background: transparent;
            border: none;
        }
        .pp-rc-amount-val {
            display: inline-flex;
            align-items: baseline;
            font-size: 36px;
            font-weight: 800;
            color: var(--pp-dark-ink, #0f172a);
            letter-spacing: -0.035em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .pp-rc-taka {
            font-family: 'Hind Siliguri', sans-serif;
            font-weight: 600;
            font-size: 0.76em;
            margin-right: 3px;
            color: var(--pp-dark-muted, #475569);
            letter-spacing: 0;
        }
        .pp-rc-amount-cur {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            padding: 3px 8px;
            border-radius: 7px;
            background: var(--pp-dark-soft, #f1f5f9);
            border: 1px solid var(--pp-dark-line, #e2e8f0);
            color: var(--pp-dark-muted, #475569);
            text-transform: uppercase;
            align-self: center;
        }
        .pp-rc-amount-pill.is-completed .pp-rc-amount-cur {
            background: #ecfdf5;
            border-color: #bbf7d0;
            color: #047857;
        }
        .pp-rc-amount-pill.is-pending .pp-rc-amount-cur {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }
        .pp-rc-amount-pill.is-canceled .pp-rc-amount-cur {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        [data-bs-theme="dark"] .pp-rc-amount-pill.is-completed .pp-rc-amount-cur {
            background: rgba(16, 185, 129, 0.14);
            border-color: rgba(16, 185, 129, 0.3);
            color: #34d399;
        }
        [data-bs-theme="dark"] .pp-rc-amount-pill.is-pending .pp-rc-amount-cur {
            background: rgba(245, 158, 11, 0.14);
            border-color: rgba(245, 158, 11, 0.3);
            color: #fbbf24;
        }
        [data-bs-theme="dark"] .pp-rc-amount-pill.is-canceled .pp-rc-amount-cur {
            background: rgba(239, 68, 68, 0.14);
            border-color: rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        /* Ticket Perforated Divider */
        .pp-rc-divider {
            position: relative;
            height: 20px;
            display: flex;
            align-items: center;
            margin: 2px 0;
        }
        .pp-rc-divider::before {
            content: '';
            position: absolute;
            left: -10px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--pp-dark-soft, #f1f5f9);
            border-right: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.06));
        }
        .pp-rc-divider::after {
            content: '';
            position: absolute;
            right: -10px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--pp-dark-soft, #f1f5f9);
            border-left: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.06));
        }
        .pp-rc-divider-line {
            width: 100%;
            margin: 0 18px;
            border-top: 1.5px dashed var(--pp-dark-line, #e2e8f0);
        }

        /* Details List */
        .pp-rc-details {
            padding: 8px 20px 18px;
        }
        .pp-rc-detail-box {
            background: var(--pp-dark-soft, #f8fafc);
            border: 1px solid var(--pp-dark-line, #eef2f6);
            border-radius: 14px;
            padding: 6px 14px;
        }
        .pp-rc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.05));
            font-size: 13px;
        }
        .pp-rc-row:last-child { border-bottom: none; }
        .pp-rc-label {
            color: var(--pp-dark-muted, #64748b);
            font-weight: 500;
            flex-shrink: 0;
        }
        .pp-rc-val {
            color: var(--pp-dark-ink, #0f172a);
            font-weight: 600;
            text-align: right;
            word-break: break-all;
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }
        .pp-rc-val.mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12.5px;
        }
        .pp-rc-gw-mini {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .pp-rc-gw-mini img {
            height: 18px;
            max-width: 72px;
            object-fit: contain;
            border-radius: 3px;
        }
        .pp-rc-status-pill {
            font-size: 12px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 999px;
            line-height: 1.2;
        }

        /* Action Buttons */
        .pp-rc-actions {
            padding: 0 20px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .pp-rc-btn {
            width: 100%;
            min-height: 46px;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: transform 0.12s, opacity 0.15s, box-shadow 0.15s;
            border: none;
        }
        .pp-rc-btn:hover, .pp-rc-btn:focus { text-decoration: none !important; }
        .pp-rc-btn:active { transform: scale(0.985); }
        .pp-rc-btn-primary {
            background: <?= $gateway_color ?>;
            color: #ffffff;
            box-shadow: 0 6px 16px <?= $gateway_color ?>33;
        }
        .pp-rc-btn-primary:hover { opacity: 0.94; color: #ffffff; }
        .pp-rc-btn-secondary {
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #1e293b);
            border: 1.5px solid var(--pp-dark-line, #e2e8f0);
        }
        .pp-rc-btn-secondary:hover { background: var(--pp-dark-soft, #f8fafc); color: var(--pp-dark-ink, #0f172a); }

        .pp-rc-redirect-card {
            background: var(--pp-dark-soft, #f8fafc);
            border: 1px solid var(--pp-dark-line, #e2e8f0);
            border-radius: 12px;
            padding: 12px 14px;
            text-align: left;
        }

        .zini-toast {
            position: fixed;
            top: 16px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--pp-dark-green-bg, #e6f6ec);
            color: var(--pp-dark-green, #047857);
            padding: 10px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            z-index: 10000;
            white-space: nowrap;
        }
        .zini-toast svg { width: 16px; height: 16px; color: var(--pp-dark-green, #059669); }

        @keyframes timer-spin { 100% { transform: rotate(360deg); } }
        @keyframes timer-shimmer { 0% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }

        @media (max-width: 480px) {
            body { padding: 12px 10px; }
            .pp-receipt-card { border-radius: 18px; }
            .pp-rc-topbar { padding: 12px 14px; }
            .pp-rc-hero { padding: 20px 16px 14px; }
            .pp-rc-amount-val { font-size: 24px; }
            .pp-rc-details { padding: 6px 14px 14px; }
            .pp-rc-actions { padding: 0 14px 16px; }
            .pp-rc-inv-row { font-size: 10.5px; }
        }
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars(pp_site_address(), ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
</head>
<body>

    <?php if (in_array($status, ['pending', 'completed', 'canceled', 'rejected'])) {
        $wa_num_status = '';
        if (!empty($support['whatsapp']) && $support['whatsapp'] !== '--') {
            $wa_num_status = preg_replace('/[^0-9]/', '', $support['whatsapp']);
        }
        $has_support_modal = (!empty($support['whatsapp']) && $support['whatsapp'] != '--')
            || (!empty($support['telegram']) && $support['telegram'] != '--')
            || (!empty($support['email']) && $support['email'] != '--')
            || (!empty($support['phone']) && $support['phone'] != '--');

        $pretty_provider = ucwords(trim(str_replace(['-personal', '-merchant', '-agent', '-api-tokenized', '-api', '-'], ['', '', '', '', '', ' '], (string) $gateway_slug)));
        if (strcasecmp($pretty_provider, 'Aamarpay') === 0) $pretty_provider = 'aamarPay';
        elseif (strcasecmp($pretty_provider, 'Sslcommerz') === 0) $pretty_provider = 'SSLCommerz';
        elseif (strcasecmp($pretty_provider, 'Shurjopay') === 0) $pretty_provider = 'shurjoPay';
        elseif (strcasecmp($pretty_provider, 'Bkash') === 0) $pretty_provider = 'bKash';
        elseif (strcasecmp($pretty_provider, 'Paystation') === 0) $pretty_provider = 'PayStation';
        elseif (strcasecmp($pretty_provider, 'Nowpayments') === 0) $pretty_provider = 'NOWPayments';
        elseif (strcasecmp($pretty_provider, 'Oxapay') === 0) $pretty_provider = 'OxaPay';
        elseif (strcasecmp($pretty_provider, 'Paypal') === 0) $pretty_provider = 'PayPal';
        elseif (strcasecmp($pretty_provider, 'Eps') === 0) $pretty_provider = 'EPS';
        elseif (strcasecmp($pretty_provider, 'Banglaqr') === 0) $pretty_provider = 'Bangla QR';
        elseif (strcasecmp($pretty_provider, 'Pathaopay') === 0) $pretty_provider = 'Pathao Pay';
    ?>
        <div class="pp-status-shell">
            <div class="pp-receipt-card">

                <div class="pp-rc-topbar">
                    <div class="pp-rc-merchant">
                        <div class="pp-rc-merchant-icon">
                            <?= $cartIconSVG ?>
                        </div>
                        <div class="pp-rc-merchant-meta">
                            <div class="pp-rc-shop-name"><?= $shopName ?></div>
                            <div class="pp-rc-inv-row">
                                <span>Inv:</span>
                                <span class="pp-rc-inv-code" title="<?= htmlspecialchars($invoice, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($invoice, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="pp-rc-copy-mini" onclick="pp_copy('<?= htmlspecialchars($invoice, ENT_QUOTES, 'UTF-8') ?>', 'Invoice Copied!', this)" title="Copy Invoice ID">
                                    <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="11" width="11" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="pp-rc-top-actions">
                        <?php if ($has_support_modal): ?>
                        <button type="button" class="pp-rc-icon-btn help" onclick="document.getElementById('status-support-modal').style.display='flex'" title="Contact Support" aria-label="Contact Support">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>
                        </button>
                        <?php endif; ?>
                        <?php if ($wa_num_status): ?>
                        <button type="button" class="pp-rc-icon-btn wa" onclick="window.open('https://wa.me/<?= $wa_num_status ?>', '_blank')" title="WhatsApp Support" aria-label="WhatsApp Support">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pp-rc-hero">
                    <div id="status-icon-box" class="pp-rc-badge-icon" style="background: <?= $status == 'completed' ? 'var(--pp-dark-green-bg, #dcfce7)' : (in_array($status, ['canceled', 'rejected']) ? 'var(--pp-dark-red-bg, #fee2e2)' : $cartBg) ?>;">
                        <?php if($status == 'completed') { ?>
                        <svg id="status-icon-svg" xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                        <?php } elseif(in_array($status, ['canceled', 'rejected'])) { ?>
                        <svg id="status-icon-svg" xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>
                        <?php } else { ?>
                        <svg id="status-icon-svg" xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="<?= $cartColor ?>" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="9" /><polyline points="12 7 12 12 15 15" /></svg>
                        <?php } ?>
                    </div>

                    <h2 id="status-title" class="pp-rc-title" style="color: <?= $status == 'completed' ? 'var(--pp-dark-green, #15803d)' : (in_array($status, ['canceled', 'rejected']) ? 'var(--pp-dark-red, #b91c1c)' : 'var(--pp-dark-ink, #0f172a)') ?>;">
                        <?= htmlspecialchars($status == 'completed' ? ($L['payment_completed'] ?? 'Payment Completed') : (in_array($status, ['canceled', 'rejected']) ? ($L['payment_canceled'] ?? 'Payment Canceled') : ($L['payment_pending'] ?? 'Payment Pending')), ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <p id="status-desc" class="pp-rc-desc">
                        <?= htmlspecialchars($status == 'completed' ? ($L['payment_completed_desc'] ?? 'Your payment has been verified and confirmed.') : (in_array($status, ['canceled', 'rejected']) ? ($L['payment_canceled_desc'] ?? 'Your payment request has been canceled or rejected.') : ($L['payment_pending_desc'] ?? 'Your payment details have been received. Waiting for verification.')), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php
                        $rcAmtClass = $status == 'completed' ? 'is-completed' : (in_array($status, ['canceled', 'rejected']) ? 'is-canceled' : 'is-pending');
                        $rcDisplayAmt = is_numeric($amount)
                            ? (floor((float)$amount) == (float)$amount ? number_format((float)$amount, 0) : number_format((float)$amount, 2))
                            : $amount;
                    ?>
                    <div class="pp-rc-amount-pill <?= $rcAmtClass ?>">
                        <span class="pp-rc-amount-val"><?= $currency === 'BDT' ? '<span class="pp-rc-taka">৳</span>' . htmlspecialchars($rcDisplayAmt, ENT_QUOTES, 'UTF-8') : htmlspecialchars($rcDisplayAmt, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="pp-rc-amount-cur"><?= htmlspecialchars($currency, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="pp-rc-divider">
                    <div class="pp-rc-divider-line"></div>
                </div>

                <div class="pp-rc-details">
                    <div class="pp-rc-detail-box">
                        <div class="pp-rc-row">
                            <span class="pp-rc-label"><?= htmlspecialchars($L['provider'] ?? 'Provider', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pp-rc-val">
                                <span class="pp-rc-gw-mini">
                                    <?php if ($gateway_logo): ?>
                                    <img src="<?= htmlspecialchars($gateway_logo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($pretty_provider, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars((string)($pretty_provider ?: 'Payment Gateway'), ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </span>
                        </div>

                        <?php if (!empty($trx_id) && $trx_id !== '--') { ?>
                        <div class="pp-rc-row">
                            <span class="pp-rc-label"><?= htmlspecialchars($L['transaction_id'] ?? 'Transaction ID', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pp-rc-val mono">
                                <span><?= htmlspecialchars((string)$trx_id, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="pp-rc-copy-mini" onclick="pp_copy('<?= htmlspecialchars($trx_id, ENT_QUOTES, 'UTF-8') ?>', 'Transaction ID Copied!', this)" title="Copy Transaction ID">
                                    <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="11" width="11" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                </span>
                            </span>
                        </div>
                        <?php } ?>

                        <?php if (!empty($source_info_data)) {
                            foreach ($source_info_data as $info) {
                                $infoLabel = trim((string) ($info['label'] ?? ''));
                                $infoVal = trim((string) ($info['value'] ?? ''));
                                if ($infoLabel === '' || $infoVal === '') continue;
                                if ($infoLabel === 'Binance Order ID' || strtolower($infoLabel) === 'payment id') continue;

                                if (!empty($trx_id) && $trx_id !== '--' && strcasecmp($infoVal, $trx_id) === 0) continue;
                                $isCodeLike = (bool) preg_match('/id|ref|trx|txn/i', $infoLabel);
                        ?>
                        <div class="pp-rc-row">
                            <span class="pp-rc-label"><?= htmlspecialchars((string)$infoLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pp-rc-val<?= $isCodeLike ? ' mono' : '' ?>"><?= htmlspecialchars((string)$infoVal, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <?php } } ?>

                        <?php
                            $txTimezone = $data['brand']['timezone'] ?? ($response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka');
                            $txRawDate = $response_transaction_temp['response'][0]['updated_date']
                                ?? ($data['transaction']['updated_date']
                                ?? ($response_transaction_temp['response'][0]['created_date']
                                ?? ($data['transaction']['created_date'] ?? '')));
                            $txDateOnly = '';
                            $txTimeOnly = '';
                            $txDateTimeStr = '--';
                            if (!empty($txRawDate) && $txRawDate !== '--') {
                                try {
                                    $dtObj = new DateTime($txRawDate, new DateTimeZone('UTC'));
                                    $dtObj->setTimezone(new DateTimeZone($txTimezone ?: 'Asia/Dhaka'));
                                    $txDateOnly = $dtObj->format('d M Y');
                                    $txTimeOnly = $dtObj->format('h:i A');
                                    $txDateTimeStr = $txDateOnly . ', ' . $txTimeOnly;
                                } catch (Exception $e) {
                                    $txTs = strtotime($txRawDate);
                                    if ($txTs) {
                                        $txDateOnly = date('d M Y', $txTs);
                                        $txTimeOnly = date('h:i A', $txTs);
                                        $txDateTimeStr = $txDateOnly . ', ' . $txTimeOnly;
                                    }
                                }
                            }
                        ?>
                        <div class="pp-rc-row">
                            <span class="pp-rc-label"><?= htmlspecialchars($L['date_time'] ?? 'Date & Time', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pp-rc-val"><?= htmlspecialchars($txDateTimeStr, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <div class="pp-rc-row">
                            <span class="pp-rc-label"><?= htmlspecialchars($L['status_label'] ?? 'Status', ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pp-rc-val">
                                <?php if($status == 'completed') { ?>
                                <span id="status-badge" class="pp-rc-status-pill" style="background: var(--pp-dark-green-bg, #dcfce7); color: var(--pp-dark-green, #16a34a);"><?= htmlspecialchars($L['approved'] ?? 'Approved', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php } elseif(in_array($status, ['canceled', 'rejected'])) { ?>
                                <span id="status-badge" class="pp-rc-status-pill" style="background: var(--pp-dark-red-bg, #fee2e2); color: var(--pp-dark-red, #ef4444);"><?= htmlspecialchars($L['canceled_label'] ?? 'Canceled', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php } else { ?>
                                <span id="status-badge" class="pp-rc-status-pill" style="background: var(--pp-dark-amber-bg, #fef3c7); color: var(--pp-dark-amber, #d97706);"><?= htmlspecialchars($L['pending_label'] ?? 'Pending', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php } ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pp-rc-actions">
                    <?php
                        $another_payment_url = pp_site_address();
                        $btn_text = $L['make_another_payment'] ?? "Make Another Payment";
                        $has_return_url = false;

                        if (!empty($redirect_url)) {
                            $another_payment_url = $redirect_url;
                            $btn_text = $L['return_to_merchant'] ?? "Return to Merchant";
                            $has_return_url = true;
                        }
                        $metadata_raw = $data['transaction']['metadata'] ?? '{}';
                        $metadata = is_string($metadata_raw) ? json_decode($metadata_raw, true) : $metadata_raw;
                        $is_temp_link = isset($metadata['is_temporary']) && $metadata['is_temporary'] == 1;

                        if (!$is_temp_link) {
                    ?>
                    <a href="<?= htmlspecialchars($another_payment_url, ENT_QUOTES, 'UTF-8') ?>" id="btn-make-another" class="pp-rc-btn pp-rc-btn-primary" style="display: <?= ($status == 'pending' && !($pending_auto_redirect && $has_return_url)) ? 'none' : 'inline-flex' ?>;"><?= htmlspecialchars($btn_text, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if (in_array($status, ['completed', 'pending'])) { ?>
                    <a href="javascript:void(0)" onclick="downloadReceiptPNG()" class="pp-rc-btn pp-rc-btn-secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2" /><path d="M7 11l5 5l5 -5" /><path d="M12 4l0 12" /></svg>
                        <?= htmlspecialchars($L['download_receipt_png'] ?? 'Download Receipt (PNG)', ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <?php } ?>
                    <?php if(in_array($status, ['completed', 'pending'], true) && $has_return_url):
                        $show_pending_redirect = ($status === 'pending' && $pending_auto_redirect);
                        $initial_redirect_secs = $show_pending_redirect ? $pending_redirect_delay : 5;
                    ?>
                    <div id="pp-rc-redirect-card" class="pp-rc-redirect-card"<?= ($status === 'pending' && !$show_pending_redirect) ? ' style="display:none;"' : '' ?>>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <svg style="animation: timer-spin 3s linear infinite; color: var(--pp-dark-muted, #64748b);" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="4.93" y1="4.93" x2="7.76" y2="7.76"/><line x1="16.24" y1="16.24" x2="19.07" y2="19.07"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/><line x1="4.93" y1="19.07" x2="7.76" y2="16.24"/><line x1="16.24" y1="7.76" x2="19.07" y2="4.93"/></svg>
                                <span style="font-size:12.5px; font-weight:600; color:var(--pp-dark-muted, #475569);"><?= htmlspecialchars($L['redirecting_to_merchant'] ?? 'Redirecting to Merchant', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div style="font-size:12px; font-weight:700; color:<?= $gateway_color ?>; background:<?= $gateway_color ?>1A; padding:2px 8px; border-radius:12px;">
                                <span id="auto-redirect-timer"><?= $initial_redirect_secs ?></span>s
                            </div>
                        </div>
                        <div style="width:100%; height:6px; background:var(--pp-dark-raised, #e2e8f0); border-radius:6px; overflow:hidden; position:relative;">
                            <div id="auto-redirect-progress" style="width:0%; height:100%; background:linear-gradient(90deg, <?= $gateway_color ?>CC, <?= $gateway_color ?>); transition:width 1s linear; border-radius:6px; position:relative; overflow:hidden;">
                                <div style="position:absolute; inset:0; background:linear-gradient(90deg, transparent, rgba(255,255,255,0.45), transparent); animation: timer-shimmer 2s infinite;"></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div id="status-support-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); backdrop-filter:blur(3px); z-index:9999; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this)this.style.display='none'">
            <div style="background:var(--pp-dark-surface, #fff); border-radius:18px; padding:22px; width:100%; max-width:360px; position:relative; box-shadow:0 20px 40px rgba(0,0,0,0.18);">
                <button type="button" onclick="document.getElementById('status-support-modal').style.display='none'" style="position:absolute; top:14px; right:14px; border:none; background:var(--pp-dark-soft, #f1f5f9); width:28px; height:28px; border-radius:8px; font-size:15px; cursor:pointer; color:var(--pp-dark-muted, #64748b);">✕</button>
                <h5 style="font-weight:700; margin:0 0 6px; font-size:16px; color:var(--pp-dark-ink, #0f172a);"><?= htmlspecialchars($L['contact_support'] ?? 'Contact Support', ENT_QUOTES, 'UTF-8') ?></h5>
                <p style="font-size:13px; color:var(--pp-dark-muted, #64748b); margin:0 0 16px;"><?= htmlspecialchars($L['contact_support_desc'] ?? 'Need help with your payment? Contact us below:', ENT_QUOTES, 'UTF-8') ?></p>
                <?php if(!empty($support['whatsapp']) && $support['whatsapp'] != '--'): ?>
                <a href="https://wa.me/<?= $wa_num_status ?>?text=Hello, I need help with my payment (Invoice: <?= urlencode($invoice) ?>)" target="_blank" style="display:flex; align-items:center; gap:12px; background:var(--pp-dark-green-bg, #f0fdf4); color:var(--pp-dark-green, #15803d); border-radius:12px; padding:12px 14px; margin-bottom:10px; text-decoration:none;">
                    <div style="background:var(--pp-dark-surface, #fff); border-radius:50%; width:34px; height:34px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
                    </div>
                    <div><p style="margin:0; font-weight:600; font-size:14px;">WhatsApp</p><span style="font-size:12px; opacity:0.85;">+<?= htmlspecialchars((string)$support['whatsapp'], ENT_QUOTES, 'UTF-8') ?></span></div>
                </a>
                <?php endif; ?>
                <?php if(!empty($support['telegram']) && $support['telegram'] != '--' && $support['telegram'] != 'https://t.me/--'): ?>
                <a href="<?= htmlspecialchars($support['telegram'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="display:flex; align-items:center; gap:12px; background:var(--pp-dark-blue-bg, #eff6ff); color:var(--pp-dark-blue, #1d4ed8); border-radius:12px; padding:12px 14px; margin-bottom:10px; text-decoration:none;">
                    <div style="background:var(--pp-dark-surface, #fff); border-radius:50%; width:34px; height:34px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M15 10l-4 4l6 6l4 -16l-18 7l4 2l2 6l3 -4" /></svg>
                    </div>
                    <div><p style="margin:0; font-weight:600; font-size:14px;">Telegram</p><span style="font-size:12px; opacity:0.85;"><?= htmlspecialchars(str_replace('https://t.me/', '@', (string)$support['telegram']), ENT_QUOTES, 'UTF-8') ?></span></div>
                </a>
                <?php endif; ?>
                <?php if(!empty($support['email']) && $support['email'] != '--'): ?>
                <a href="mailto:<?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?>?subject=Payment Help - <?= urlencode($invoice) ?>" style="display:flex; align-items:center; gap:12px; background:var(--pp-dark-amber-bg, #fffbeb); color:var(--pp-dark-amber, #b45309); border-radius:12px; padding:12px 14px; text-decoration:none;">
                    <div style="background:var(--pp-dark-surface, #fff); border-radius:50%; width:34px; height:34px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10" /><path d="M3 7l9 6l9 -6" /></svg>
                    </div>
                    <div><p style="margin:0; font-weight:600; font-size:14px;">Email</p><span style="font-size:12px; opacity:0.85;"><?= htmlspecialchars((string)$support['email'], ENT_QUOTES, 'UTF-8') ?></span></div>
                </a>
                <?php endif; ?>
                <p style="text-align:center; font-size:11px; color:var(--pp-dark-muted, #94a3b8); margin:14px 0 0;">Invoice ID: <strong><?= htmlspecialchars((string)$invoice, ENT_QUOTES, 'UTF-8') ?></strong></p>
            </div>
        </div>

        <?php if($status == 'completed' && isset($has_return_url) && $has_return_url) { ?>
        <script>
            let autoTimeLeft = 5;
            const autoTimerEl = document.getElementById('auto-redirect-timer');
            const autoProgressEl = document.getElementById('auto-redirect-progress');

            setTimeout(() => { if(autoProgressEl) autoProgressEl.style.width = '20%'; }, 50);

            const autoInterval = setInterval(() => {
                autoTimeLeft--;
                if(autoTimerEl) autoTimerEl.innerText = autoTimeLeft;
                if(autoProgressEl) autoProgressEl.style.width = Math.min(100, ((5 - autoTimeLeft) * 20 + 20)) + '%';

                if (autoTimeLeft <= 0) {
                    clearInterval(autoInterval);
                    window.location.href = <?= json_encode((string)$another_payment_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                }
            }, 1000);
        </script>
        <?php } ?>

    <?php } else { 

    ?>
        <?php $safeStatusLabel = htmlspecialchars(ucfirst((string)$status), ENT_QUOTES, 'UTF-8'); ?>
        <div style="background: var(--pp-dark-surface, #fff); padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
            <h2 style="color: var(--pp-dark-text, #333); margin-bottom: 10px;"><?= $safeStatusLabel ?></h2>
            <p style="color: var(--pp-dark-muted, #666); margin-bottom: 20px;">Current payment status: <?= $safeStatusLabel ?>.</p>
            <?php if($redirect_url) { ?>
                <a href="<?= htmlspecialchars((string)$redirect_url, ENT_QUOTES, 'UTF-8') ?>" style="display: inline-block; background: #2563eb; color: #fff; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 500;">Return to Merchant</a>
            <?php } ?>
        </div>

    <?php } ?>

        <?php if ($status === 'pending') { ?>
        <script>
            let currentStatus = 'pending';
            let pendingRedirIv = null;
            const pollUrl = window.location.href.split('?')[0] + window.location.search;
            function buildUpdatedReturnUrl(baseUrl, newStatus) {
                try {
                    const u = new URL(baseUrl, window.location.origin);
                    u.searchParams.set('pp_status', newStatus);
                    return u.toString();
                } catch (e) {
                    return baseUrl.replace(/([?&])pp_status=[^&]*/i, '$1pp_status=' + encodeURIComponent(newStatus));
                }
            }
            <?php if ($pending_auto_redirect && !empty($has_return_url) && !empty($another_payment_url)): ?>
            (function() {
                const pendingRedirectUrl = <?= json_encode($another_payment_url) ?>;
                const timerEl = document.getElementById('auto-redirect-timer');
                const progEl = document.getElementById('auto-redirect-progress');
                const totalSecs = <?= (int)$pending_redirect_delay ?>;
                let left = totalSecs;
                if (timerEl) timerEl.textContent = left;
                setTimeout(() => { if (progEl) progEl.style.width = Math.round((1 / totalSecs) * 100) + '%'; }, 50);
                pendingRedirIv = setInterval(() => {
                    left--;
                    if (timerEl && left >= 0) timerEl.textContent = left;
                    if (progEl) progEl.style.width = Math.min(100, Math.round(((totalSecs - left + 1) / totalSecs) * 100)) + '%';
                    if (left <= 0) {
                        clearInterval(pendingRedirIv);
                        pendingRedirIv = null;
                        window.location.href = pendingRedirectUrl;
                    }
                }, 1000);
            })();
            <?php endif; ?>
            const statusPoll = setInterval(() => {
                const body = new URLSearchParams();
                body.append('action-v2', 'check-status');
                body.append('ref', '<?= htmlspecialchars($invoice, ENT_QUOTES) ?>');
                fetch(pollUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status && data.status !== currentStatus) {
                        currentStatus = data.status;

                        const titleEl = document.getElementById('status-title');
                        const descEl = document.getElementById('status-desc');
                        const boxEl = document.getElementById('status-icon-box');
                        const badgeEl = document.getElementById('status-badge');
                        const btnEl = document.getElementById('btn-make-another');

                        if (currentStatus === 'completed') {
                            if (pendingRedirIv) { clearInterval(pendingRedirIv); pendingRedirIv = null; }
                            if(titleEl) { titleEl.innerText = <?= json_encode($L['payment_completed'] ?? 'Payment Completed') ?>; titleEl.style.color = 'var(--pp-dark-green, #15803d)'; }
                            if(descEl) descEl.innerText = <?= json_encode($L['payment_completed_desc'] ?? 'Your payment has been verified and confirmed.') ?>;
                            if(boxEl) {
                                boxEl.style.background = 'var(--pp-dark-green-bg, #dcfce7)';
                                boxEl.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>';
                            }
                            if(badgeEl) { badgeEl.innerText = <?= json_encode($L['approved'] ?? 'Approved') ?>; badgeEl.style.background = 'var(--pp-dark-green-bg, #dcfce7)'; badgeEl.style.color = 'var(--pp-dark-green, #16a34a)'; }
                            <?php if (!empty($has_return_url) && !empty($another_payment_url)): ?>
                            const completedUrl = buildUpdatedReturnUrl(<?= json_encode($another_payment_url) ?>, 'completed');
                            if(btnEl) { btnEl.href = completedUrl; btnEl.style.display = 'inline-flex'; }
                            <?php else: ?>
                            if(btnEl) btnEl.style.display = 'inline-flex';
                            <?php endif; ?>
                            clearInterval(statusPoll);
                            <?php if (!empty($has_return_url) && !empty($another_payment_url)): ?>
                            (function() {
                                const redirectUrl = completedUrl;
                                const cardEl = document.getElementById('pp-rc-redirect-card');
                                const timerEl = document.getElementById('auto-redirect-timer');
                                const progEl = document.getElementById('auto-redirect-progress');
                                if (cardEl) cardEl.style.display = 'block';
                                let left = 5;
                                if (timerEl) timerEl.textContent = left;
                                if (progEl) progEl.style.width = '0%';
                                setTimeout(() => { if (progEl) progEl.style.width = '20%'; }, 50);
                                const redirIv = setInterval(() => {
                                    left--;
                                    if (timerEl && left >= 0) timerEl.textContent = left;
                                    if (progEl) progEl.style.width = Math.min(100, ((5 - left) / 5) * 100) + '%';
                                    if (left <= 0) {
                                        clearInterval(redirIv);
                                        window.location.href = redirectUrl;
                                    }
                                }, 1000);
                            })();
                            <?php endif; ?>
                        } else if (currentStatus === 'canceled' || currentStatus === 'rejected') {
                            if (pendingRedirIv) { clearInterval(pendingRedirIv); pendingRedirIv = null; }
                            const cardEl = document.getElementById('pp-rc-redirect-card');
                            if (cardEl) cardEl.style.display = 'none';
                            if(titleEl) { titleEl.innerText = <?= json_encode($L['payment_canceled'] ?? 'Payment Canceled') ?>; titleEl.style.color = 'var(--pp-dark-red, #b91c1c)'; }
                            if(descEl) descEl.innerText = <?= json_encode($L['payment_canceled_desc'] ?? 'Your payment request has been canceled or rejected.') ?>;
                            if(boxEl) {
                                boxEl.style.background = 'var(--pp-dark-red-bg, #fee2e2)';
                                boxEl.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>';
                            }
                            if(badgeEl) { badgeEl.innerText = <?= json_encode($L['canceled_label'] ?? 'Canceled') ?>; badgeEl.style.background = 'var(--pp-dark-red-bg, #fee2e2)'; badgeEl.style.color = 'var(--pp-dark-red, #ef4444)'; }
                            <?php if (!empty($has_return_url) && !empty($another_payment_url)): ?>
                            if(btnEl) { btnEl.href = buildUpdatedReturnUrl(<?= json_encode($another_payment_url) ?>, currentStatus); btnEl.style.display = 'inline-flex'; }
                            <?php else: ?>
                            if(btnEl) btnEl.style.display = 'inline-flex';
                            <?php endif; ?>
                            clearInterval(statusPoll);
                        }
                    }
                })
                .catch(e => console.error(e));
            }, 3000);
        </script>
        <?php } ?>

    <?php if (in_array($status, ['completed', 'pending'])) {
        $r_slug = strtolower($gateway_slug);
        $r_logo = $gateway_logo ?: '';
        if ($r_logo === '') {
            if (strpos($r_slug, 'bkash') !== false) $r_logo = pp_site_address() . 'assets/images/bkash.png';
            elseif (strpos($r_slug, 'nagad') !== false) $r_logo = pp_site_address() . 'assets/images/nagad.png';
            elseif (strpos($r_slug, 'rocket') !== false) $r_logo = pp_site_address() . 'assets/images/rocket.png';
            elseif (strpos($r_slug, 'upay') !== false) $r_logo = pp_site_address() . 'assets/images/upay_logo.svg';
        }

        $timezone = $data['brand']['timezone'] ?? ($response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka');
        date_default_timezone_set($timezone);

        $receiptData = [
            'amount'      => $amount,
            'currency'    => $currency,
            'invoice'     => $invoice,
            'trxid'       => empty($trx_id) ? '--' : $trx_id,
            'date'        => !empty($txDateOnly) ? $txDateOnly : date('d M Y'),
            'time'        => !empty($txTimeOnly) ? $txTimeOnly : date('h:i A'),
            'method'      => !empty($pretty_provider) ? $pretty_provider : ucwords(trim(str_replace(['-', 'personal', 'merchant', 'agent'], [' ', '', '', ''], $gateway_slug))),
            'method_logo' => $r_logo,
            'sender'      => $response_transaction_temp['response'][0]['sender'] ?? '--',
            'merchant'    => $shopName,
            'status'      => ucfirst($status),
            'fee'         => money_round($data['transaction']['processing_fee'] ?? 0, 2),
            'source_info' => $source_info_data ?? [],
            'lang'        => $L,
            'dir'         => $pageDir,
        ];
        include __DIR__ . '/../../../pp-template/receipt-template.php';
    ?>
    <script data-cfasync="false">
        window.downloadReceiptPNG = function() {
            const doCapture = () => {
                const container = document.getElementById("pp-premium-receipt-container");
                const el = document.getElementById("pp-premium-receipt");
                if (!el) {
                    console.error("Receipt template container missing.");
                    alert("Unable to generate your receipt right now. Please refresh and try again.");
                    return;
                }

                // Temporarily make it visible but fixed out of viewport for html2canvas
                container.style.opacity = "1";
                container.style.zIndex = "9999";

                html2canvas(el, {
                    backgroundColor: null,
                    useCORS: true,
                    scale: window.devicePixelRatio || 2, // High DPI support
                    logging: false
                }).then(canvas => {
                    // Hide it again
                    container.style.opacity = "0";
                    container.style.zIndex = "-1";

                    let link = document.createElement("a");
                    link.download = "Profess0rPay_Receipt_" + <?= json_encode((string)($trx_id ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + ".png";
                    link.href = canvas.toDataURL("image/png");
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }).catch(err => {
                    container.style.opacity = "0";
                    container.style.zIndex = "-1";
                    console.error("Receipt error:", err);
                    alert("Failed to generate receipt. Please try again.");
                });
            };

            if (typeof html2canvas === "undefined") {
                const script = document.createElement("script");
                script.src = "https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js";
                script.onload = doCapture;
                script.onerror = () => alert("Failed to load receipt generator.");
                document.head.appendChild(script);
            } else {
                doCapture();
            }
        };
    </script>
    <?php } ?>

    <script>
    (function () {
        var merchantReturn = <?= json_encode($redirect_url ?? '', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var isFinal = <?= in_array($status, ['completed', 'canceled', 'rejected'], true) ? 'true' : 'false' ?>;
        if (isFinal && window.history && window.history.replaceState) {
            try {
                window.history.replaceState({ ppFinal: true }, '', window.location.href);
                window.history.pushState({ ppGuard: true }, '', window.location.href);
                window.addEventListener('popstate', function () {
                    if (merchantReturn && /^https?:\/\//i.test(merchantReturn)) {
                        window.location.replace(merchantReturn);
                    } else {
                        window.history.pushState({ ppGuard: true }, '', window.location.href);
                    }
                });
            } catch (_) {}
        }
    })();
    </script>

    <?php echo pp_assets('footer'); ?>
</body>
</html>
