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

    if(isset($_GET['lang'])){
        if($_GET['lang'] !== ""){
            pp_set_lang($_GET['lang']);
?>
            <script>
                location.href = <?php echo json_encode(pp_checkout_address().'?gateway='.urlencode((string)($_GET['gateway'] ?? '')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            </script>
<?php
            exit();
        }
    }

    if(isset($_GET['gateway'])){
        $gateway_info = pp_gateway_info($_GET['gateway'], $data);

        if($gateway_info['status'] == false){
            http_response_code(403);
            exit('Direct access not allowed');
        }
        if (isset($gateway_info['gateway']) && is_array($gateway_info['gateway'])) {
            $gateway_info['gateway']['primary_color'] = pp_theme_safe_color($gateway_info['gateway']['primary_color'] ?? '', '#2563eb');
            $gateway_info['gateway']['text_color'] = pp_theme_safe_color($gateway_info['gateway']['text_color'] ?? '', '#ffffff');
            if (isset($gateway_info['gateway']['btn_color'])) {
                $gateway_info['gateway']['btn_color'] = pp_theme_safe_color($gateway_info['gateway']['btn_color'], '#2563eb');
            }
            if (isset($gateway_info['gateway']['btn_text_color'])) {
                $gateway_info['gateway']['btn_text_color'] = pp_theme_safe_color($gateway_info['gateway']['btn_text_color'], '#ffffff');
            }
        }
    }else{
        http_response_code(403);
        exit('Direct access not allowed');
    }

    // Checkout Session Expiry Guard (matches Stripe / Paymently professional flow)
    $pp_gw_brand_id = $data['transaction']['brand_id'] ?? ($data['brand']['id'] ?? '');
    $pp_gw_expiry_min = intval(get_env('checkout_expiry_time', $pp_gw_brand_id, '15'));
    $pp_gw_remaining_sec = 0;
    $pp_gw_is_expired = false;
    if ($pp_gw_expiry_min > 0 && !empty($data['transaction']['created_date'])) {
        try {
            $dtGwCreated = new DateTime($data['transaction']['created_date'], new DateTimeZone('UTC'));
            $pp_gw_remaining_sec = ($dtGwCreated->getTimestamp() + ($pp_gw_expiry_min * 60)) - time();
            if ($pp_gw_remaining_sec <= 0) {
                $pp_gw_remaining_sec = 0;
                $pp_gw_is_expired = true;
            }
        } catch (Exception $e) {
            $pp_gw_remaining_sec = $pp_gw_expiry_min * 60;
        }
    }

    $pp_gw_return_url = '';
    foreach ([
        $data['transaction']['cancel_url'] ?? '',
        $data['transaction']['raw_return_url'] ?? '',
        $data['transaction']['return_url'] ?? '',
        $data['brand']['redirect_url'] ?? '',
        $data['brand']['website'] ?? '',
    ] as $candUrl) {
        $candUrl = trim((string)$candUrl);
        if ($candUrl !== '' && $candUrl !== '--') {
            if (!preg_match('#^https?://#i', $candUrl)) $candUrl = 'https://' . ltrim($candUrl, '/');
            $pp_gw_return_url = $candUrl;
            break;
        }
    }
    if ($pp_gw_return_url === '') {
        $pp_gw_return_url = rtrim((string)pp_site_address(), '/') . '/';
    }

    if (in_array($gateway_info['gateway']['slug'] ?? '', ['bkash-paystation', 'nagad-paystation', 'rocket-paystation', 'upay-paystation', 'pathaopay-paystation', 'tap-paystation'], true) && !isset($_GET['pp_callback']) && ($_GET['preview_loader'] ?? '') !== '1' && !$pp_gw_is_expired) {
        ob_start();
        pp_gateway_render($_GET['gateway'] ?? '', $data);
        $ppDirectOut = ob_get_clean();
        if (preg_match('/location\.replace\(("(?:[^"\\\\]|\\\\.)*")\)/', $ppDirectOut, $m)) {
            $ppTargetUrl = json_decode($m[1], true);
            if (is_string($ppTargetUrl) && preg_match('#^https?://#i', $ppTargetUrl)) {
                header('Location: ' . $ppTargetUrl, true, 302);
                exit;
            }
        }
    }

    if ($pp_gw_is_expired) {
        $expRef = htmlspecialchars((string)($data['transaction']['ref'] ?? ''), ENT_QUOTES, 'UTF-8');
        $expBrand = htmlspecialchars((string)($data['brand']['name'] ?? 'Merchant'), ENT_QUOTES, 'UTF-8');
        $expFav = htmlspecialchars((string)($data['brand']['favicon'] ?? ''), ENT_QUOTES, 'UTF-8');
        http_response_code(410);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Session Expired - <?php echo $expBrand; ?></title>
    <?php if ($expFav !== ''): ?><link rel="shortcut icon" href="<?php echo $expFav; ?>"><?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f1f5f9;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #0f172a;
        }
        .exp-card {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 34px 28px 28px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        .exp-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #fef2f2;
            border: 6px solid #fff5f5;
            color: #dc2626;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }
        .exp-title { font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 8px; letter-spacing: -0.02em; }
        .exp-desc { font-size: 13.5px; color: #64748b; line-height: 1.6; margin-bottom: 16px; }
        .exp-ref {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            margin-bottom: 22px;
        }
        .exp-btn {
            display: block;
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
            transition: transform 0.14s ease, box-shadow 0.14s ease;
        }
        .exp-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(37, 99, 235, 0.32); }
    </style>
</head>
<body>
    <div class="exp-card">
        <div class="exp-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
        </div>
        <h1 class="exp-title">Session Expired</h1>
        <p class="exp-desc">This checkout session has expired after <?php echo (int)$pp_gw_expiry_min; ?> minute<?php echo $pp_gw_expiry_min === 1 ? '' : 's'; ?>. For your security, please start a new payment from <?php echo $expBrand; ?>.</p>
        <?php if ($expRef !== ''): ?><div class="exp-ref">Ref: <?php echo $expRef; ?></div><?php endif; ?>
        <button type="button" class="exp-btn" onclick="window.location.replace(<?php echo htmlspecialchars(json_encode($pp_gw_return_url), ENT_QUOTES, 'UTF-8'); ?>)">Return to Merchant</button>
    </div>
</body>
</html>
<?php
        exit();
    }
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= pp_lang_dir($data['brand']['locale']['language'] ?? null) ?>">
<head>
    <?php pp_browser_error_script('gateway'); ?>
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo htmlspecialchars((string)($data['lang']['checkout'] ?? 'Checkout'), ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars((string)($data['brand']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars((string)($data['brand']['favicon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <?php
       echo pp_assets('head');
    ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        .container{
            max-width: 650px; 
            width: 100%;
        }
        .company-logo{
            margin-top: 15px;
            height: 50px;
            margin-bottom: 15px;
        }
        .btn-primary {
            --tblr-btn-border-color: transparent;
            --tblr-btn-hover-border-color: transparent;
            --tblr-btn-active-border-color: transparent;
            --tblr-btn-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            --tblr-btn-bg: <?php echo $gateway_info['gateway']['primary_color'];?>;
            --tblr-btn-hover-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            --tblr-btn-hover-bg: <?php echo pp_hexToRgba($gateway_info['gateway']['primary_color'], 0.80)?>;
            --tblr-btn-active-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            --tblr-btn-active-bg: <?php echo pp_hexToRgba($gateway_info['gateway']['primary_color'], 0.80)?>;
            --tblr-btn-disabled-bg: <?php echo $gateway_info['gateway']['primary_color'];?>;
            --tblr-btn-disabled-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            --tblr-btn-box-shadow: <?php echo $gateway_info['gateway']['text_color'];?>;
        }
        .form-control:focus{
            border-color: <?php echo $gateway_info['gateway']['primary_color'];?>;
            box-shadow: var(--tblr-shadow-input), 0 0 0 .25rem <?php echo pp_hexToRgba($gateway_info['gateway']['primary_color'], 0.25)?>;
        }

        .payment-instructions{
            background-color: <?php echo $gateway_info['gateway']['primary_color'];?>;
            color: <?php echo $gateway_info['gateway']['text_color'];?>;

            border-radius: 10px;
            padding-top: 5px;
            padding-bottom: 5px;
            padding-left: 20px;
            padding-right: 20px;
            margin: 0px;
        }
        .payment-instructions li {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 0;
            word-break: break-word;
            border-bottom: 1px solid <?php echo pp_hexToRgba($gateway_info['gateway']['text_color'], 0.25)?>;
        }

        .payment-instructions li .dot{
            width: 6px;
            height: 6px;
            border-radius: 100%;
            background-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            min-width: 6px;
        }
        .payment-instructions li p{
            margin: 0;
        }

        .payment-instructions li .dynamic-value{
            font-weight: 600;
        }

        .payment-instructions li svg{
            width: 17px;
            height: 17px;
        }
        .payment-instructions li .button-icon{
            padding: 5px;
            margin-left: 10px;
            background-color: <?php echo $gateway_info['gateway']['text_color'];?>;
            color: <?php echo $gateway_info['gateway']['primary_color'];?>;
            border-radius: 5px;
            cursor: pointer;
        }

        .payment-instructions li:last-child {
            border-bottom: none;
        }

        .bp-modal {
            position: fixed;
            inset: 0;
            background: rgb(86 85 85 / 13%);
            backdrop-filter: blur(6px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 15px;
        }

        .bp-modal-content {
            position: relative;
            background: var(--pp-dark-surface, #FFFFFF);
            border-radius: 5px;
            padding: 10px;
            max-width: 95vw;
            max-height: 95vh;
            box-shadow: 0 00px 5px rgb(157 145 145 / 60%);
            animation: bpZoomIn 0.25s ease-out;
        }

        .bp-model-image-b{
            margin: 20px;
        }

        #bp-modal-image {
            display: block;
            max-width: 300px;
            border-radius: 10px;
            width: 100%;
        }

        .bp-close {
            position: absolute;
            top: -12px;
            right: -12px;
            width: 36px;
            height: 36px;
            background: #ff4d4f;
            color: #fff;
            font-size: 22px;
            font-weight: bold;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 0px 5px rgba(0, 0, 0, 0.4);
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .bp-close:hover {
            background: #ff1f1f;
            transform: scale(1.1);
        }

        @keyframes bpZoomIn {
            from {
                transform: scale(0.92);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        @media (max-width: 576px) {
            .bp-close {
                top: -10px;
                right: -10px;
                width: 32px;
                height: 32px;
                font-size: 20px;
            }
        }
    </style>

    <?php
        $seoTitle = trim($data['options']['seo_title'] ?? '');
        $seoDesc  = trim($data['options']['seo_description'] ?? '');
        $seoKey   = trim($data['options']['seo_keywords'] ?? '');

        if ($seoTitle !== '' && $seoTitle !== '--') {
            echo '<title>' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '</title>' . PHP_EOL;
            echo '<meta name="title" content="' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
            echo '<meta property="og:title" content="' . htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }

        if ($seoDesc !== '' && $seoDesc !== '--') {
            echo '<meta name="description" content="' . htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
            echo '<meta property="og:description" content="' . htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }

        if ($seoKey !== '' && $seoKey !== '--') {
            echo '<meta name="keywords" content="' . htmlspecialchars($seoKey, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }

        $bgStyle = 'background-color:var(--pp-dark-soft, #f8f9fa);';
        if (!empty($data['options']['enable_bg_image']) &&$data['options']['enable_bg_image'] === 'enabled' &&!empty($data['options']['background_image'])) {
            $bgImage = pp_theme_safe_bg_url($data['options']['background_image']);
            $bgStyle = "
                background-image: url('{$bgImage}');
                background-size: cover;
                background-position: center;
                background-repeat: no-repeat;
                background-attachment: fixed;
            ";
        }
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(pp_site_address(), ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
</head>
<body style="<?= htmlspecialchars($bgStyle, ENT_QUOTES, 'UTF-8') ?>; font-family: 'Anek Bangla', 'Inter', sans-serif;" loading="lazy">
    <?php
        $isApiRedirectGw = (($gateway_info['gateway']['gateway_type'] ?? '') === 'api')
            && !in_array($gateway_info['gateway']['slug'] ?? '', ['binance-personal', 'bybit-personal', 'nowpayments'], true);
        $gwPrimaryColor = $gateway_info['gateway']['primary_color'] ?? '#2563eb';
        $gwDisplayTitle = $gateway_info['gateway']['name'] ?? 'Payment Gateway';
        $gwLogoUrl = $gateway_info['gateway']['logo'] ?? '';
        $isCallbackPhase = isset($_GET['pp_callback']);
    ?>
    <?php if ($isApiRedirectGw): ?>
        <style>
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                background: var(--pp-dark-soft, #f4f6fa) !important;
                background-image: radial-gradient(circle at 50% 0%, <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>14 0%, transparent 55%) !important;
                min-height: 100vh !important;
                min-height: 100dvh !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                font-family: 'Inter', 'Anek Bangla', sans-serif !important;
            }
            .loading-123412341234 { display: none !important; }
            .pp-api-loader-card {
                position: relative;
                width: calc(100% - 32px);
                max-width: 392px;
                margin: auto;
                background: var(--pp-dark-surface, #ffffff);
                border-radius: 18px;
                padding: 32px 28px 22px;
                text-align: center;
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.09), 0 2px 6px rgba(15, 23, 42, 0.04);
                border: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.07));
                overflow: hidden;
                box-sizing: border-box;
                animation: ppApiCardIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            }
            .pp-api-loader-card::before {
                content: '';
                position: absolute;
                top: 0; left: 0; right: 0;
                height: 3.5px;
                background: linear-gradient(90deg, <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>aa, <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>);
            }
            .pp-api-logo-wrap {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #ffffff;
                border: 1px solid rgba(15, 23, 42, 0.07);
                border-radius: 12px;
                padding: 10px 20px;
                margin: 0 auto 22px;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            }
            .pp-api-loader-logo {
                height: 30px;
                max-width: 140px;
                object-fit: contain;
                display: block;
            }
            .pp-api-spinner-wrap {
                position: relative;
                width: 54px;
                height: 54px;
                margin: 0 auto 18px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .pp-api-loader-ring {
                position: absolute;
                inset: 0;
                border-radius: 50%;
                border: 3px solid var(--pp-dark-line, #e2e8f0);
                border-top-color: <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>;
                animation: ppApiSpin 0.85s cubic-bezier(0.55, 0.2, 0.45, 0.8) infinite;
            }
            .pp-api-loader-lock {
                color: <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                opacity: 0.9;
            }
            .pp-api-loader-title {
                font-size: 16.5px;
                font-weight: 700;
                letter-spacing: -0.02em;
                color: var(--pp-dark-ink, #0f172a);
                margin: 0 0 6px;
            }
            .pp-api-loader-sub {
                font-size: 13px;
                color: var(--pp-dark-muted, #64748b);
                margin: 0 auto 22px;
                max-width: 280px;
                line-height: 1.5;
            }
            .pp-api-loader-bar {
                width: 100%;
                height: 4px;
                border-radius: 999px;
                background: var(--pp-dark-soft, #eef2f6);
                overflow: hidden;
                position: relative;
            }
            .pp-api-loader-bar::after {
                content: '';
                position: absolute;
                top: 0; left: 0; bottom: 0;
                width: 42%;
                border-radius: 999px;
                background: linear-gradient(90deg, transparent, <?= htmlspecialchars($gwPrimaryColor, ENT_QUOTES, 'UTF-8') ?>, transparent);
                animation: ppApiSlide 1.3s ease-in-out infinite;
            }
            .pp-api-loader-trust {
                margin-top: 18px;
                padding-top: 14px;
                border-top: 1px solid var(--pp-dark-line, #f1f5f9);
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                font-size: 11.5px;
                font-weight: 500;
                color: var(--pp-dark-muted, #64748b);
            }
            .pp-api-loader-trust svg {
                color: #10b981;
                flex-shrink: 0;
            }
            @keyframes ppApiCardIn {
                from { opacity: 0; transform: translateY(8px) scale(0.98); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
            @keyframes ppApiSpin { to { transform: rotate(360deg); } }
            @keyframes ppApiSlide {
                0% { left: -45%; }
                100% { left: 105%; }
            }
            .pp-api-output {
                width: calc(100% - 32px);
                max-width: 420px;
                margin: 16px auto 0;
            }
            .pp-api-output:empty { display: none; }
        </style>
        <div id="pp-api-loader-card" class="pp-api-loader-card">
            <?php if (!empty($gwLogoUrl) && $gwLogoUrl !== '--'): ?>
                <div class="pp-api-logo-wrap">
                    <img class="pp-api-loader-logo" src="<?= htmlspecialchars($gwLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gwDisplayTitle, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            <?php endif; ?>
            <div class="pp-api-spinner-wrap">
                <div class="pp-api-loader-ring"></div>
                <span class="pp-api-loader-lock">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </span>
            </div>
            <div class="pp-api-loader-title"><?= $isCallbackPhase ? 'Verifying Payment...' : 'Connecting to ' . htmlspecialchars($gwDisplayTitle, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="pp-api-loader-sub"><?= $isCallbackPhase ? 'Please wait while we confirm your transaction.' : 'Securing your checkout session. Do not close this window.' ?></div>
            <div class="pp-api-loader-bar"></div>
            <div class="pp-api-loader-trust">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a12 12 0 0 0 8.5 3A12 12 0 0 1 12 21 12 12 0 0 1 3.5 6 12 12 0 0 0 12 3"/><path d="M9 12l2 2 4-4"/></svg>
                <span>256-bit SSL Encrypted Checkout</span>
            </div>
        </div>
        <div class="pp-api-output" id="pp-api-output">
            <?php
                if (function_exists('ob_flush')) { @ob_flush(); }
                if (function_exists('flush')) { @flush(); }
                pp_gateway_render($_GET['gateway'] ?? '', $data);
            ?>
        </div>
        <script>
            (function(){
                var out = document.getElementById('pp-api-output');
                var card = document.getElementById('pp-api-loader-card');
                if (out && card && out.querySelector('.alert, .alert-danger, .alert-warning, .alert-info')) {
                    card.style.display = 'none';
                }
            })();
        </script>
    <?php elseif ($gateway_info['gateway']['tab'] == 'mfs'): ?>
        <style>
            
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                background: var(--pp-dark-raised, #e8e8e8) !important;
                background-color: var(--pp-dark-raised, #e8e8e8) !important;
                background-image: none !important;
                min-height: 100vh !important;
                overflow-x: hidden;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                box-sizing: border-box;
            }
        </style>
        <?php pp_gateway_render($_GET['gateway'] ?? '', $data); ?>
    <?php else: ?>
        <style>
            html {
                height: auto !important;
                overflow-y: auto !important;
            }
            body {
                background-color: var(--pp-dark-soft, #f4f6f8) !important;
                display: block !important;
                height: auto !important;
                min-height: 100vh;
                margin: 0 !important;
                padding: 28px 15px 24px !important;
                box-sizing: border-box;
                overflow-x: clip !important;
                overflow-y: visible !important;
            }
            .zini-gateway-card {
                max-width: 500px;
                width: 100%;
                background: var(--pp-dark-surface, #fff);
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0,0,0,0.06);
                margin: 0 auto;
                padding: 20px 20px 16px;
            }
        </style>
        <div class="zini-gateway-card">
            <div class="d-flex align-items-center mb-1" style="padding: 0 5px; margin-bottom: 15px;">
                <div onclick="location.replace('<?php echo htmlspecialchars(strtok((string)pp_checkout_address(), '?'), ENT_QUOTES, 'UTF-8'); ?>');" style="cursor: pointer; color: var(--pp-dark-muted, #555); transition: 0.2s;" onmouseover="this.style.color='var(--pp-dark-ink, #000)'" onmouseout="this.style.color='var(--pp-dark-muted, #555)'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0" /><path d="M5 12l6 6" /><path d="M5 12l6 -6" /></svg>
                </div>
            </div>

            <?php if ($gateway_info['gateway']['tab'] != 'bank'): ?>
            <center>
                <?php 
                $g_logo = $gateway_info['gateway']['logo'];
                if (isset($gateway_info['gateway']['slug']) && strpos(strtolower($gateway_info['gateway']['slug']), 'bkash') !== false) {
                    $g_logo = pp_site_address() . 'assets/images/bkash.png';
                }
                ?>
                <img src="<?php echo htmlspecialchars((string)$g_logo, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="company-logo" style="margin-bottom: 20px;">
            </center>
            <?php endif; ?>

            <?php
                pp_gateway_render($_GET['gateway'] ?? '', $data);
            ?>

            <center class="footer-branding" style="margin-top: 14px; font-size: 12px; color: var(--pp-dark-muted, #888);"><?php echo htmlspecialchars((string)($data['options']['watermark_text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></center>
        </div>

    <?php endif; ?>

    <div class="modal fade" id="modal-language" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel"><?php echo htmlspecialchars((string)($data['lang']['select_language'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h5> 
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"> 
                    <div class="form-group mt-1">
                        <label for="" class="form-label"><?php echo htmlspecialchars((string)($data['lang']['language'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> <span class="text-danger">*</span></label>
                        <div class="form-control-wrap">
                            <select class="form-select" id="model-languages" onchange="hitLanguage()">
                                <option value="" selected><?php echo htmlspecialchars((string)($data['lang']['select_a_language'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php
                                    foreach ($gateway_info['supported_languages'] ?? [] as $code => $language) {
                                ?>
                                            <option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars((string)$language, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                <?php
                                    }
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal"><?php echo htmlspecialchars((string)($data['lang']['close'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <?php
       echo pp_assets('footer');
    ?>

    <script data-cfasync="false">
        var ppLang = {
            copied:        <?php echo json_encode((string)($data['lang']['copied_successfully'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            copiedDesc:    <?php echo json_encode((string)($data['lang']['copy_content_copied'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            copyFailed:    <?php echo json_encode((string)($data['lang']['copy_failed'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            copyFailedDesc:<?php echo json_encode((string)($data['lang']['copy_failed_text'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            noContent:     <?php echo json_encode((string)($data['lang']['copy_no_content'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            somethingWrong:<?php echo json_encode((string)($data['lang']['something_wrong'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            supportText:   <?php echo json_encode((string)($data['lang']['support_contact_text'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        };

        function failed(title, message){
            createToast({
                title: title,
                description: message,
                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                timeout: 1500,
                top: 20
            });
        }

        function success(){
            location.href = <?php echo json_encode((string)pp_checkout_address(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Only buttons that should auto-activate
            const autoButtons = document.querySelectorAll('.btn-group .btn');

            // All buttons for click handling
            const allButtons = document.querySelectorAll('.btn-group .btn, .btns-group .btns');

            const rows = {};

            // Attach click events to all buttons
            allButtons.forEach(btn => {
                const tab = btn.dataset.tab;
                if (!tab) return; // skip buttons without data-tab

                // Store row element if exists
                const row = document.getElementById('gateways-' + tab);
                if (row) rows[tab] = row;

                btn.addEventListener('click', function() {
                    // Remove active from all buttons
                    allButtons.forEach(b => b.classList.remove('active'));

                    // Add active only to clicked button
                    this.classList.add('active');

                    // Hide all rows
                    Object.values(rows).forEach(r => r.style.display = 'none');

                    // Show selected row if it exists
                    if (rows[tab]) rows[tab].style.display = rows[tab].classList.contains('row') ? 'flex' : 'block';
                });
            });

            // ✅ Auto-enable first available tab ONLY from .btn-group .btn
            if (autoButtons.length > 0) {
                autoButtons[0].click();
            }
        });

        function hitLanguage(){
            var language = document.querySelector("#model-languages").value;

            if(language !== ""){
                location.href = <?php echo json_encode(pp_checkout_address().'?gateway='.urlencode((string)($_GET['gateway'] ?? '')).'&lang=', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>+language;
            }
        }

        $(document).ready(function() {
            // Form submission is now handled dynamically by pp-functions.php 
            // to support the new payment workflow and direct redirect.
        });
    </script>
    
    <style>
        @keyframes ppCancelPop {
            from { opacity: 0; transform: translateY(8px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        #zini-cancel-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.56);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        #zini-cancel-modal {
            position: relative;
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, rgba(15, 23, 42, 0.08));
            border-radius: 16px;
            width: 100%;
            max-width: 376px;
            padding: 28px 24px 22px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24), 0 4px 16px rgba(15, 23, 42, 0.08);
            font-family: 'Inter', 'Anek Bangla', sans-serif;
            animation: ppCancelPop 0.18s cubic-bezier(0.16, 1, 0.3, 1);
            box-sizing: border-box;
        }
        .pp-cm-close {
            position: absolute;
            top: 14px;
            right: 14px;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--pp-dark-muted, #94a3b8);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .pp-cm-close:hover {
            background: var(--pp-dark-soft, #f1f5f9);
            color: var(--pp-dark-ink, #0f172a);
        }
        .pp-cm-icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: var(--pp-dark-red-bg, #fef2f2);
            box-shadow: 0 0 0 7px rgba(239, 68, 68, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #dc2626;
        }
        .pp-cm-icon.solid {
            background: #dc2626;
            color: #ffffff;
        }
        .pp-cm-title {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--pp-dark-ink, #0f172a);
        }
        .pp-cm-desc {
            margin: 0 auto 22px;
            max-width: 290px;
            font-size: 13.5px;
            line-height: 1.55;
            color: var(--pp-dark-muted, #64748b);
        }
        .pp-cm-actions {
            display: flex;
            gap: 10px;
            padding-top: 16px;
            border-top: 1px solid var(--pp-dark-line, #f1f5f9);
        }
        .pp-cm-btn {
            flex: 1;
            height: 42px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            font-family: inherit;
        }
        .pp-cm-btn-back {
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #334155);
            border: 1px solid var(--pp-dark-line-strong, #e2e8f0);
        }
        .pp-cm-btn-back:hover {
            background: var(--pp-dark-soft, #f8fafc);
            border-color: var(--pp-dark-line-strong, #cbd5e1);
        }
        .pp-cm-btn-danger {
            background: #dc2626;
            color: #ffffff;
            border: 1px solid #dc2626;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        }
        .pp-cm-btn-danger:hover {
            background: #b91c1c;
            border-color: #b91c1c;
        }
    </style>

    <div id="zini-cancel-modal-overlay" onclick="if(event.target===this) closeCancelModal();">
        <div id="zini-cancel-modal">
            <button type="button" class="pp-cm-close" onclick="closeCancelModal()" aria-label="Close">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
            </button>
            <div id="zini-cancel-step1">
                <div class="pp-cm-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
                </div>
                <h3 class="pp-cm-title">Cancel Payment?</h3>
                <p class="pp-cm-desc">Are you sure you want to cancel this payment? You can choose another payment method.</p>
                <div class="pp-cm-actions">
                    <button type="button" class="pp-cm-btn pp-cm-btn-back" onclick="closeCancelModal()">Go Back</button>
                    <button type="button" class="pp-cm-btn pp-cm-btn-danger" onclick="processCancel()">Yes, Cancel</button>
                </div>
            </div>

            <div id="zini-cancel-step2" style="display:none;">
                <div class="pp-cm-icon solid">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
                </div>
                <h3 class="pp-cm-title">Payment Canceled</h3>
                <p class="pp-cm-desc" style="margin-bottom:18px;">Your payment process has been canceled.</p>
                <div style="margin-top:16px;">
                    <div style="font-size:12px; font-weight:500; color:var(--pp-dark-muted, #64748b); margin-bottom:8px;">Redirecting in <span id="zini-cancel-timer">4</span> seconds...</div>
                    <div style="width:100%; height:5px; background:var(--pp-dark-soft, #f1f5f9); border-radius:999px; overflow:hidden;">
                        <div id="zini-cancel-progress" style="width:0%; height:100%; background:linear-gradient(90deg, #ef4444, #dc2626); transition:width 1s linear; border-radius:999px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        let cancelIsInstant = false;
        function showCancelModal(instant = false) {
            cancelIsInstant = instant;
            document.getElementById('zini-cancel-modal-overlay').style.display = 'flex';
        }
        function closeCancelModal() {
            document.getElementById('zini-cancel-modal-overlay').style.display = 'none';
        }
        function processCancel() {
            if (cancelIsInstant) {
                if (window.history.length > 1) {
                    location.replace('<?php echo htmlspecialchars(strtok((string)pp_checkout_address(), '?'), ENT_QUOTES, 'UTF-8'); ?>');
                } else {
                    location.replace(<?php echo json_encode((string)pp_checkout_address(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
                }
                return;
            }
            document.getElementById('zini-cancel-step1').style.display = 'none';
            document.getElementById('zini-cancel-step2').style.display = 'block';
            
            let timeLeft = 4;
            const timerEl = document.getElementById('zini-cancel-timer');
            const progressEl = document.getElementById('zini-cancel-progress');
            
            setTimeout(() => { progressEl.style.width = '25%'; }, 50);
            
            const interval = setInterval(() => {
                timeLeft--;
                timerEl.innerText = timeLeft;
                progressEl.style.width = ((4 - timeLeft) * 25 + 25) + '%';
                
                if (timeLeft <= 0) {
                    clearInterval(interval);
                    location.href = <?php echo json_encode((string)pp_checkout_address(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                }
            }, 1000);
        }
    </script>
    <?php if (!empty($pp_gw_expiry_min) && $pp_gw_remaining_sec > 0): ?>
    <div id="pp-gw-expired-overlay" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,0.58);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:20px;">
        <div style="width:100%;max-width:390px;background:#ffffff;border-radius:20px;padding:30px 26px 24px;text-align:center;box-shadow:0 24px 60px rgba(15,23,42,0.28);font-family:'Inter',sans-serif;">
            <div style="width:54px;height:54px;border-radius:50%;background:#fef2f2;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </div>
            <h3 style="margin:0 0 8px;font-size:19px;font-weight:700;color:#0f172a;">Session Expired</h3>
            <p style="margin:0 0 20px;font-size:13.5px;color:#64748b;line-height:1.55;">This checkout session has expired after <?php echo (int)$pp_gw_expiry_min; ?> minute<?php echo $pp_gw_expiry_min === 1 ? '' : 's'; ?>. Please start a new payment from the merchant page.</p>
            <button type="button" onclick="window.location.replace(<?php echo htmlspecialchars(json_encode($pp_gw_return_url), ENT_QUOTES, 'UTF-8'); ?>)" style="width:100%;height:42px;border:none;border-radius:11px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:600;cursor:pointer;">Return to Merchant</button>
        </div>
    </div>
    <script>
    (function() {
        var expDeadline = Date.now() + (<?php echo (int)$pp_gw_remaining_sec; ?> * 1000);
        var t = setInterval(function() {
            if (Date.now() >= expDeadline) {
                clearInterval(t);
                var ov = document.getElementById('pp-gw-expired-overlay');
                if (ov) ov.style.display = 'flex';
            }
        }, 2000);
    })();
    </script>
    <?php endif; ?>
</body>
</html>
