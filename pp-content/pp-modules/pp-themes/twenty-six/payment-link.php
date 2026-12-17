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

    if (isset($_GET['lang'])) {
        if ($_GET['lang'] !== "") {
            pp_set_lang($_GET['lang']);
?>
            <script>
                location.href = '?lang=';
            </script>
<?php
            exit();
        }
    }

    $primaryColor  = pp_theme_safe_color($data['options']['primary_color'] ?? ($data['options']['btn_color'] ?? ''), '#2563eb');
    $primaryRgba12 = pp_hexToRgba($primaryColor, 0.12);
    $primaryRgba20 = pp_hexToRgba($primaryColor, 0.20);
    $primaryRgba30 = pp_hexToRgba($primaryColor, 0.30);

    $brandName = (empty($data['brand']['name']) || $data['brand']['name'] === '--')
        ? ($data['brand']['identifyName'] ?? 'Merchant')
        : $data['brand']['name'];
    $brandLogo = (!empty($data['brand']['logo']) && $data['brand']['logo'] !== '--') ? $data['brand']['logo'] : '';

    $productTitle = $data['paymentLink']['product']['title'] ?? ($data['lang']['payment_link'] ?? 'Payment Link');
    $productDesc  = trim((string)($data['paymentLink']['product']['description'] ?? ''));
    $productImage = trim((string)($data['paymentLink']['product']['image'] ?? ''));
    $currency     = $data['paymentLink']['currency'] ?? ($data['brand']['locale']['currency'] ?? 'BDT');
    $fixedAmount  = isset($data['paymentLink']['total']) && floatval($data['paymentLink']['total']) > 0
        ? $data['paymentLink']['total']
        : '';
    $payNowText   = $data['lang']['pay_now'] ?? 'Pay Now';
    $watermarkText = trim($data['options']['watermark_text'] ?? '');
    if ($watermarkText === '' || $watermarkText === '--') {
        $watermarkText = 'Secured by Profess0rPay';
    }

    $hasBgImage = (!empty($data['options']['enable_bg_image']) && $data['options']['enable_bg_image'] === 'enabled' && !empty($data['options']['background_image']));
    $bgImage    = $hasBgImage ? pp_theme_safe_bg_url($data['options']['background_image']) : '';
    $supportedLanguages = $data['supported_languages'] ?? [];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= pp_lang_dir($data['brand']['locale']['language'] ?? null) ?>">
<head>
    <?php pp_browser_error_script('payment-link'); ?>
    <meta charset="utf-8">
    <meta name="author" content="Profess0rPay">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php
        $seoTitle = trim($data['options']['seo_title'] ?? '');
        $seoDesc  = trim($data['options']['seo_description'] ?? '');
        $seoKey   = trim($data['options']['seo_keywords'] ?? '');

        if ($seoTitle !== '' && $seoTitle !== '--') {
            echo '<title>' . htmlspecialchars((string)$seoTitle, ENT_QUOTES, 'UTF-8') . '</title>' . PHP_EOL;
            echo '<meta name="title" content="' . htmlspecialchars((string)$seoTitle, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
            echo '<meta property="og:title" content="' . htmlspecialchars((string)$seoTitle, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        } else {
            echo '<title>' . htmlspecialchars((string)$productTitle . ' - ' . (string)$brandName, ENT_QUOTES, 'UTF-8') . '</title>' . PHP_EOL;
        }

        if ($seoDesc !== '' && $seoDesc !== '--') {
            echo '<meta name="description" content="' . htmlspecialchars((string)$seoDesc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
            echo '<meta property="og:description" content="' . htmlspecialchars((string)$seoDesc, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }

        if ($seoKey !== '' && $seoKey !== '--') {
            echo '<meta name="keywords" content="' . htmlspecialchars((string)$seoKey, ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }
    ?>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars((string)($data['brand']['favicon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php echo pp_assets('head'); ?>

    <style>
        :root {
            --pl-primary: <?php echo htmlspecialchars((string)$primaryColor, ENT_QUOTES, 'UTF-8'); ?>;
            --pl-primary-12: <?php echo $primaryRgba12; ?>;
            --pl-primary-20: <?php echo $primaryRgba20; ?>;
            --pl-primary-30: <?php echo $primaryRgba30; ?>;
            --pl-ink: #0f172a;
            --pl-muted: #64748b;
            --pl-subtle: #94a3b8;
            --pl-line: #e2e8f0;
            --pl-surface: #ffffff;
            --pl-soft: #f8fafc;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--pl-ink);
            -webkit-font-smoothing: antialiased;
        }

        body {
            <?php if ($hasBgImage): ?>
            background-image: url('<?php echo htmlspecialchars($bgImage, ENT_QUOTES, 'UTF-8'); ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            <?php else: ?>
            background-color: #f8fafc;
            background-image:
                linear-gradient(to right, rgba(226, 232, 240, 0.55) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(226, 232, 240, 0.55) 1px, transparent 1px);
            background-size: 96px 96px;
            background-position: center top;
            <?php endif; ?>
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .pl-shell {
            width: 100%;
            max-width: 460px;
            margin: 0 auto;
        }

        .pl-card {
            background: var(--pl-surface);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 22px;
            box-shadow:
                0 20px 50px -12px rgba(15, 23, 42, 0.08),
                0 4px 14px -4px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        /* Top Merchant Bar */
        .pl-topbar {
            padding: 16px 26px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #fcfdff;
        }

        .pl-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .pl-brand-logo {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            border: 1px solid var(--pl-line);
            background: #ffffff;
            padding: 3px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .pl-brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 6px;
        }

        .pl-brand-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--pl-ink);
            letter-spacing: -0.015em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .pl-lang-btn {
            appearance: none;
            border: 1px solid var(--pl-line);
            background: #ffffff;
            color: var(--pl-muted);
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.16s ease;
        }

        .pl-lang-btn:hover {
            border-color: var(--pl-primary);
            color: var(--pl-primary);
        }

        /* Product Header */
        .pl-product {
            padding: 24px 26px 22px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: flex-start;
            gap: 16px;
            background: linear-gradient(180deg, #ffffff 0%, #fafcff 100%);
        }

        .pl-product-thumb {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            border: 1px solid var(--pl-line);
            background: var(--pl-primary-12);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        }

        .pl-product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pl-product-thumb svg {
            width: 28px;
            height: 28px;
            color: var(--pl-primary);
        }

        .pl-product-info {
            min-width: 0;
            flex: 1;
        }

        .pl-product-title {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: var(--pl-ink);
            letter-spacing: -0.025em;
            line-height: 1.25;
            word-break: break-word;
        }

        .pl-product-desc {
            margin: 6px 0 0;
            font-size: 13.5px;
            color: var(--pl-muted);
            line-height: 1.55;
            word-break: break-word;
        }

        .pl-price-badge {
            margin-top: 10px;
            display: inline-flex;
            align-items: baseline;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 999px;
            background: var(--pl-primary-12);
            color: var(--pl-primary);
            font-size: 13.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        /* Form Section */
        .pl-body {
            padding: 24px 26px 26px;
        }

        #form .mb-3 {
            margin-bottom: 16px !important;
        }

        #form .form-label {
            font-size: 13px !important;
            font-weight: 600 !important;
            color: #334155 !important;
            margin-bottom: 7px !important;
            letter-spacing: -0.005em;
        }

        #form .input-group.input-group-lg {
            display: flex;
            align-items: stretch;
            border-radius: 14px;
            border: 1.5px solid var(--pl-line);
            background: var(--pl-soft);
            overflow: hidden;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        #form .input-group.input-group-lg:focus-within {
            background: #ffffff;
            border-color: var(--pl-primary);
            box-shadow: 0 0 0 4px var(--pl-primary-12);
        }

        #form .input-group.input-group-lg .input-group-text {
            background: transparent !important;
            border: none !important;
            border-right: 1px solid var(--pl-line) !important;
            color: #475569 !important;
            font-size: 14px !important;
            font-weight: 700 !important;
            padding: 0 16px !important;
            letter-spacing: 0.03em;
            display: flex;
            align-items: center;
        }

        #form .input-group.input-group-lg .form-control {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            color: var(--pl-ink) !important;
            font-size: 21px !important;
            font-weight: 700 !important;
            font-variant-numeric: tabular-nums;
            padding: 12px 16px !important;
            height: 52px;
            line-height: 1.2;
        }

        #form .form-control:not(.input-group .form-control),
        #form .form-select {
            background-color: var(--pl-soft) !important;
            border: 1.5px solid var(--pl-line) !important;
            color: var(--pl-ink) !important;
            border-radius: 12px !important;
            padding: 11px 14px !important;
            font-size: 14.5px !important;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        #form .form-control:not(.input-group .form-control):focus,
        #form .form-select:focus {
            background-color: #ffffff !important;
            border-color: var(--pl-primary) !important;
            box-shadow: 0 0 0 4px var(--pl-primary-12) !important;
            outline: none;
        }

        #form .form-check {
            margin-bottom: 6px;
        }

        #form .form-check-input:checked {
            background-color: var(--pl-primary);
            border-color: var(--pl-primary);
        }

        /* Primary CTA */
        .pl-cta-wrap {
            margin-top: 20px;
        }

        .pl-btn-pay {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 12px;
            background: var(--pl-primary);
            color: #ffffff;
            font-size: 15.5px;
            font-weight: 700;
            letter-spacing: -0.01em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 6px 18px -4px var(--pl-primary-30);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
        }

        .pl-btn-pay:hover:not(:disabled) {
            filter: brightness(0.95);
            transform: translateY(-1px);
            box-shadow: 0 10px 24px -6px var(--pl-primary-30);
        }

        .pl-btn-pay:active:not(:disabled) {
            transform: translateY(0);
        }

        .pl-btn-pay:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        /* Trust Bar */
        .pl-trust {
            padding: 14px 26px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: var(--pl-muted);
            font-weight: 500;
        }

        .pl-trust-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .pl-trust-item svg {
            width: 15px;
            height: 15px;
            color: #10b981;
            flex-shrink: 0;
        }

        /* Status Card (Expired / Inactive) */
        .pl-status-card {
            padding: 44px 28px;
            text-align: center;
        }

        .pl-status-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pl-status-title {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 800;
            color: var(--pl-ink);
        }

        .pl-status-desc {
            margin: 0;
            font-size: 14px;
            color: var(--pl-muted);
            line-height: 1.55;
        }

        /* Footer */
        .pl-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 12.5px;
            color: var(--pl-subtle);
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .pl-footer svg {
            width: 14px;
            height: 14px;
            color: #94a3b8;
        }

        @media (max-width: 480px) {
            body {
                padding: 20px 14px;
            }
            .pl-topbar, .pl-product, .pl-body {
                padding-left: 20px;
                padding-right: 20px;
            }
            .pl-trust {
                padding: 13px 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="pl-shell">
        <?php if (($data['paymentLink']['status'] ?? '') === 'expired_temp'): ?>
            <div class="pl-card pl-status-card">
                <div class="pl-status-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <h2 class="pl-status-title">Link Expired</h2>
                <p class="pl-status-desc">This payment link is no longer active. Please contact the merchant for a new link.</p>
            </div>
        <?php elseif (($data['paymentLink']['status'] ?? '') !== 'active'): ?>
            <div class="pl-card pl-status-card">
                <div class="pl-status-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                </div>
                <h2 class="pl-status-title"><?php echo htmlspecialchars($data['lang']['product_not_active'] ?? 'Link Unavailable'); ?></h2>
                <p class="pl-status-desc"><?php echo htmlspecialchars($data['lang']['product_not_active_text'] ?? 'This payment link is currently inactive.'); ?></p>
            </div>
        <?php else: ?>
            <div class="pl-card">
                <div class="pl-topbar">
                    <div class="pl-brand">
                        <?php if ($brandLogo !== ''): ?>
                            <div class="pl-brand-logo">
                                <img src="<?php echo htmlspecialchars((string)$brandLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)$brandName, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        <?php endif; ?>
                        <span class="pl-brand-name">
                            <span><?php echo htmlspecialchars((string)$brandName, ENT_QUOTES, 'UTF-8'); ?></span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="#2563eb" aria-label="Verified">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1.25 14.25-3.5-3.5 1.41-1.41 2.09 2.08 4.84-4.83 1.41 1.41-6.25 6.25z"/>
                            </svg>
                        </span>
                    </div>
                    <?php if (count($supportedLanguages) > 1): ?>
                        <button type="button" class="pl-lang-btn" data-bs-toggle="modal" data-bs-target="#modal-language">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            <span><?php echo htmlspecialchars($data['lang']['language'] ?? 'Language'); ?></span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="pl-product">
                    <div class="pl-product-thumb">
                        <?php if ($productImage !== ''): ?>
                            <img src="<?php echo htmlspecialchars((string)$productImage, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)$productTitle, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php else: ?>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                <path d="M16 10a4 4 0 0 1-8 0"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div class="pl-product-info">
                        <h1 class="pl-product-title"><?php echo htmlspecialchars((string)$productTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                        <?php if ($productDesc !== ''): ?>
                            <p class="pl-product-desc"><?php echo nl2br(htmlspecialchars((string)$productDesc, ENT_QUOTES, 'UTF-8')); ?></p>
                        <?php endif; ?>
                        <?php if ($fixedAmount !== ''): ?>
                            <div class="pl-price-badge">
                                <span><?php echo htmlspecialchars((string)$fixedAmount, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span><?php echo htmlspecialchars((string)$currency, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pl-body">
                    <form action="" method="POST" id="form" enctype="multipart/form-data">
                        <?php pp_renderFormFields('payment-link', $data); ?>

                        <div class="pl-cta-wrap">
                            <button type="submit" id="payButton" class="pl-btn-pay">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span id="payButtonText"><?php echo htmlspecialchars((string)$payNowText, ENT_QUOTES, 'UTF-8'); ?></span>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="pl-trust">
                    <span class="pl-trust-item">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                        <span>256-bit SSL Encrypted</span>
                    </span>
                    <span class="pl-trust-item">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"></path>
                        </svg>
                        <span>Instant Checkout</span>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <div class="pl-footer">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <span><?php echo htmlspecialchars((string)$watermarkText, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>

    <div class="modal fade" id="modal-language" data-bs-keyboard="false" tabindex="-1" aria-labelledby="scrollableLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius:16px;overflow:hidden;">
                <div class="modal-header">
                    <h5 class="modal-title" id="scrollableLabel"><?php echo htmlspecialchars($data['lang']['select_language'] ?? 'Select Language'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mt-1">
                        <label for="model-languages" class="form-label"><?php echo htmlspecialchars($data['lang']['language'] ?? 'Language'); ?> <span class="text-danger">*</span></label>
                        <select class="form-select" id="model-languages" onchange="hitLanguage()">
                            <option value="" selected><?php echo htmlspecialchars($data['lang']['select_a_language'] ?? 'Select a language'); ?></option>
                            <?php foreach ($supportedLanguages as $code => $language): ?>
                                <option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$language, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal"><?php echo htmlspecialchars($data['lang']['close'] ?? 'Close'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <?php echo pp_assets('footer'); ?>

    <script data-cfasync="false">
        function hitLanguage() {
            var language = document.querySelector("#model-languages").value;
            if (language !== "") {
                location.href = '?lang=' + encodeURIComponent(language);
            }
        }

        $(document).ready(function() {
            var $amountInput = $('input[name="amount"]');
            var $payBtn = $('#payButton');
            var basePayLabel = <?php echo json_encode($payNowText); ?>;
            var currencyCode = <?php echo json_encode($currency); ?>;

            function buildBtnContent(label) {
                return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg><span id="payButtonText">' + label + '</span>';
            }

            function syncAmountLabel() {
                var raw = $.trim($amountInput.val() || '');
                var num = parseFloat(raw);
                if (!isNaN(num) && num > 0) {
                    var formatted = Number.isInteger(num) ? num.toLocaleString('en-US') : num.toFixed(2);
                    $('#payButtonText').text('Pay ' + formatted + ' ' + currencyCode);
                } else {
                    $('#payButtonText').text(basePayLabel);
                }
            }

            if ($amountInput.length) {
                if (!$amountInput.prop('readonly')) {
                    $amountInput.attr('placeholder', '0.00');
                }
                $amountInput.on('input', function() {
                    if ($(this).val() === '0') $(this).val('');
                    syncAmountLabel();
                });
                syncAmountLabel();
            }

            $('#form').on('submit', function(e) {
                e.preventDefault();

                var formData = new FormData(this);
                var currentLabel = $('#payButtonText').text() || basePayLabel;

                $payBtn.prop('disabled', true).html('<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div><span>Processing...</span>');

                $.ajax({
                    url: window.location.href,
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        if (data.status == "true") {
                            location.href = data.redirect;
                        } else {
                            $payBtn.prop('disabled', false).html(buildBtnContent(currentLabel));
                            createToast({
                                title: data.title,
                                description: data.message,
                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                timeout: 6000
                            });
                        }
                    },
                    error: function() {
                        $payBtn.prop('disabled', false).html(buildBtnContent(currentLabel));
                        createToast({
                            title: <?php echo json_encode((string)($data['lang']['something_wrong'] ?? 'Something went wrong'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                            description: <?php echo json_encode((string)($data['lang']['support_contact_text'] ?? 'Please try again or contact support.'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                            svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                            timeout: 6000
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
