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
                location.href = '?lang=';
            </script>
<?php
            exit();
        }
    }

    if(isset($_GET['cancel'])){
        pp_set_transaction_status($data['transaction']['ref'], 'canceled');

        global $db_prefix;
        $c_gateway_color = '#e2136e';
        $c_gateway_logo  = pp_site_address().'assets/images/bkash.png'; 
        $c_gateway_slug  = '';
        $c_gateway_id    = $data['transaction']['gateway_id'] ?? '';
        if(!empty($c_gateway_id)){
            $params_g = [':gateway_id' => $c_gateway_id];
            $res_g = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id','* FROM',$params_g),true);
            if(!empty($res_g['response'][0])){
                $c_gateway_color = pp_theme_safe_color($res_g['response'][0]['primary_color'] ?? '', '#e2136e');
                $c_gateway_logo  = $res_g['response'][0]['logo'] ?? $c_gateway_logo;
                $c_gateway_slug  = $res_g['response'][0]['slug'] ?? '';
                if($c_gateway_slug == 'bkash-personal'){
                    $c_gateway_logo  = pp_site_address().'assets/images/bkash.png';
                    $c_gateway_color = '#e2136e';
                }
            }
        }

        $c_amount   = money_round($data['transaction']['amount'] ?? 0, 2);
        if(floor($c_amount) == $c_amount) $c_amount = number_format($c_amount, 0, '.', '');
        $c_currency = $data['transaction']['currency'] ?? 'BDT';
        $c_amountStr = ($c_currency == 'BDT') ? '৳'.$c_amount : $c_amount.' '.$c_currency;
        $c_shopName = (string)($data['brand']['name'] ?? '');
        if(empty($c_shopName) || strtolower($c_shopName) === 'default')
            $c_shopName = (string)($data['site_name'] ?? 'Shop');
        $c_invoice = $data['transaction']['ref'];
        $c_favicon = $data['brand']['favicon'] ?? '';
        $c_logo    = $c_gateway_logo ?: ($data['brand']['logo'] ?? '');

        $c_support = [];
        if(isset($data['brand']['support']))
            $c_support = is_string($data['brand']['support']) ? json_decode($data['brand']['support'],true) : $data['brand']['support'];
        $c_wa = !empty($c_support['whatsapp']) ? preg_replace('/[^0-9]/','', $c_support['whatsapp']) : '';

        $return_url = trim($data['transaction']['raw_return_url'] ?? $data['transaction']['return_url'] ?? '');
        $has_return  = (!empty($return_url) && $return_url !== '--');

        if ($has_return) {

            $redirect_to = addQueryParams($return_url, [
                'pp_status'       => 'canceled',
                'transaction_ref' => $c_invoice,
            ]);
        } else {

            $brand_redir = trim($data['brand']['redirect_url'] ?? '');
            if (!empty($brand_redir) && $brand_redir !== '--') {
                $redirect_to = $brand_redir;
                $has_return  = true;
            } else {

                $brand_slug = $data['brand']['slug'] ?? '';
                $redirect_to = pp_site_address() . $brand_slug;
            }

            $has_return = true;
        }
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= pp_lang_dir($data['brand']['locale']['language'] ?? null) ?>">
<head>
    <?php pp_browser_error_script('checkout'); ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Invoice Canceled – <?php echo htmlspecialchars($c_shopName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars((string)$c_favicon, ENT_QUOTES, 'UTF-8'); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--pp-dark-soft, #f3f4f6);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }
        .cancel-card {
            background: var(--pp-dark-surface, #ffffff);
            border-radius: 12px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 40px 30px;
            text-align: center;
            border: 1px solid var(--pp-dark-line, #f3f4f6);
        }
        .cancel-icon-wrapper {
            width: 80px;
            height: 80px;
            background: rgba(239, 68, 68, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            box-shadow: 0 0 0 8px rgba(239, 68, 68, 0.05);
            animation: gentle-zoom 2.5s ease-in-out infinite;
        }

        @keyframes gentle-zoom {
            0% { transform: scale(1); }
            50% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }

        .cancel-icon {
            width: 52px;
            height: 52px;
            background: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3);
        }
        .cancel-icon svg {
            width: 26px;
            height: 26px;
            stroke: #ffffff;
            stroke-width: 5;
        }
        .cancel-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--pp-dark-ink, #1f2937);
            margin-bottom: 10px;
            letter-spacing: -0.3px;
        }
        .cancel-desc {
            font-size: 14px;
            color: var(--pp-dark-muted, #6b7280);
            line-height: 1.5;
            margin-bottom: 30px;
            padding: 0 10px;
        }

        .redirect-section {
            margin-top: 10px;
        }
        .redirect-text {
            font-size: 11px;
            color: var(--pp-dark-muted, #6b7280);
            margin-bottom: 8px;
            font-weight: 500;
        }
        .progress-track {
            width: 100%;
            height: 10px; 
            background: var(--pp-dark-soft, #f3f4f6);
            border-radius: 5px;
            overflow: hidden;
            position: relative;
        }
        .progress-fill {
            height: 100%;
            width: 100%;
            background: #ef4444;
            border-radius: 5px;
            transition: width 1s linear;
        }
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars(pp_site_address(), ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
</head>
<body>
    <div class="cancel-card">
        <div class="cancel-icon-wrapper">
            <div class="cancel-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                    <path d="M18 6l-12 12"/>
                    <path d="M6 6l12 12"/>
                </svg>
            </div>
        </div>

        <h2 class="cancel-title">Invoice Canceled</h2>
        <p class="cancel-desc">Your request to cancel the invoice has been processed successfully.</p>

        <?php if($has_return): ?>
        <div class="redirect-section">
            <div class="redirect-text">Redirecting in <span id="r-sec">5</span> seconds...</div>
            <div class="progress-track">
                <div class="progress-fill" id="r-fill"></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if($has_return): ?>
    <script>
        var zcUrl   = <?php echo json_encode($redirect_to); ?>;
        var zcLeft  = 5;
        var zcSecEl = document.getElementById('r-sec');
        var zcFill  = document.getElementById('r-fill');
        var zcTimer;

        function zcRedirect() { 
            clearInterval(zcTimer); 
            window.location.replace(zcUrl); 
        }

        // Start from 100% and shrink down to 0%
        // Initially the width is 100% in CSS.
        // We calculate width dynamically: at 5s = 100%, 4s = 80%, etc.

        zcTimer = setInterval(function() {
            zcLeft--;
            if (zcSecEl) zcSecEl.textContent = zcLeft;
            if (zcFill)  zcFill.style.width  = (zcLeft * 20) + '%';

            if (zcLeft <= 0) { 
                zcRedirect(); 
            }
        }, 1000);
 </script>
    <?php endif; ?>
    <style>
        #pp-top-progress {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 4.5px;
            z-index: 99999;
            pointer-events: none;
            opacity: 0;
            background: rgba(37, 99, 235, 0.12);
            transition: opacity 0.15s ease;
        }
        #pp-top-progress.is-active { opacity: 1; }
        #pp-top-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #2563eb, #3b82f6, #60a5fa);
            box-shadow: 0 0 8px rgba(37, 99, 235, 0.45);
            transition: width 3.8s cubic-bezier(0.1, 0.65, 0.25, 1);
        }
        #pp-top-progress.is-active #pp-top-progress-bar {
            width: 88%;
        }
        #pp-block-loader {
            position: fixed;
            inset: 0;
            z-index: 99998;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.62);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.16s ease, visibility 0.16s ease;
        }
        #pp-block-loader.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            cursor: wait;
        }
        .pp-wc-spinner {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #52525b;
            position: relative;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
            animation: ppBlockSpin 0.85s linear infinite;
        }
        .pp-wc-spinner::after {
            content: '';
            position: absolute;
            top: 6px;
            left: 50%;
            width: 8px;
            height: 8px;
            margin-left: -4px;
            border-radius: 50%;
            background: #ffffff;
        }
        @keyframes ppBlockSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
    <div id="pp-top-progress" aria-hidden="true"><div id="pp-top-progress-bar"></div></div>
    <div id="pp-block-loader" aria-hidden="true" role="status"><div class="pp-wc-spinner"></div></div>
    <script>
    (function () {
        var busy = false;
        var barWrap = document.getElementById('pp-top-progress');
        var bar = document.getElementById('pp-top-progress-bar');
        var blockLoader = document.getElementById('pp-block-loader');

        function resetBar() {
            busy = false;
            if (barWrap) barWrap.classList.remove('is-active');
            if (blockLoader) blockLoader.classList.remove('is-active');
            if (bar) {
                bar.style.transition = 'none';
                bar.style.width = '0%';
                void bar.offsetWidth;
                bar.style.transition = '';
            }
        }

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) resetBar();
        });

        window.ppGoGateway = function (url, slug, isApi) {
            if (busy) return;
            busy = true;
            if (isApi) {
                if (barWrap) barWrap.classList.add('is-active');
                if (blockLoader) {
                    blockLoader.classList.add('is-active');
                    void blockLoader.offsetWidth;
                }
            }
            if (slug === 'bkash-paystation' && !document.querySelector('link[rel="preconnect"][href="https://payment.bkash.com"]')) {
                var pc = document.createElement('link');
                pc.rel = 'preconnect';
                pc.href = 'https://payment.bkash.com';
                pc.crossOrigin = 'anonymous';
                document.head.appendChild(pc);
            }
            if (isApi && typeof requestAnimationFrame === 'function') {
                requestAnimationFrame(function () {
                    window.location.href = url;
                });
            } else {
                window.location.href = url;
            }
        };
    })();
    </script>
</body>
</html>
<?php
        exit();
    }

    $pp_gateways_mfs = pp_gateways('mfs', $data);
    $pp_gateways_bank = pp_gateways('bank', $data);
    $pp_gateways_global = pp_gateways('global', $data);

    if ($data['transaction']['currency'] === 'USDT' || $data['transaction']['currency'] === 'USD') {
        $pp_gateways_mfs['status'] = false;
        $pp_gateways_bank['status'] = false;

        if ($data['transaction']['currency'] === 'USDT' && $pp_gateways_global['status'] === true && !empty($pp_gateways_global['gateway'])) {
            $filtered_crypto = [];
            $crypto_slugs = ['binance-personal', 'bybit-personal', 'nowpayments', 'oxapay'];
            foreach ($pp_gateways_global['gateway'] as $gw) {
                if (in_array($gw['slug'], $crypto_slugs)) {
                    $filtered_crypto[] = $gw;
                }
            }
            $pp_gateways_global['gateway'] = $filtered_crypto;
            if (empty($filtered_crypto)) {
                $pp_gateways_global['status'] = false;
            }
        }
    }

    if(isset($_POST['action-v2']) && $_POST['action-v2'] == 'force-pending-status') {
        global $db_prefix;
        $trxid = escape_string($_POST['trxid'] ?? '');
        $ref = $data['transaction']['ref'];

        // Amount-audit: only initiated/pending, valid TrxID, no duplicate squatting.
        if ($trxid !== '' && preg_match('/\A[A-Za-z0-9]{6,30}\z/', $trxid)) {
            $db = connectDatabase();
            $dup = $db->prepare("SELECT COUNT(*) FROM {$db_prefix}transaction WHERE trx_id = ? AND ref <> ? AND status IN ('pending','completed')");
            $dup->execute([$trxid, $ref]);
            if ((int)$dup->fetchColumn() === 0) {
                $stmt = $db->prepare("UPDATE {$db_prefix}transaction SET status='pending', trx_id=?, updated_date=? WHERE ref=? AND status IN ('initiated','pending')");
                $stmt->execute([$trxid, getCurrentDatetime('Y-m-d H:i:s'), $ref]);
            }
        }

        $final_return_url = pp_checkout_address(); 
        echo json_encode(['status' => 'pending', 'redirect' => $final_return_url]);
        exit;
    }

    if (!function_exists('pp_gateway_corner_badge')) {
        function pp_gateway_corner_badge($row) {
            $fmt = function($n) {
                $v = round((float)$n, 2);
                return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
            };
            $cur = strtoupper(trim((string)($row['currency'] ?? 'BDT')));
            $sym = ($cur === 'BDT') ? '৳' : (($cur === 'USD' || $cur === 'USDT') ? '$' : ($cur . ' '));

            $fixDisc = (float)($row['fixed_discount'] ?? 0);
            $pctDisc = (float)($row['percentage_discount'] ?? 0);
            $fixChg  = (float)($row['fixed_charge'] ?? 0);
            $pctChg  = (float)($row['percentage_charge'] ?? 0);

            $discParts = [];
            if ($pctDisc > 0) $discParts[] = $fmt($pctDisc) . '%';
            if ($fixDisc > 0) $discParts[] = $sym . $fmt($fixDisc);

            $chgParts = [];
            if ($pctChg > 0) $chgParts[] = $fmt($pctChg) . '%';
            if ($fixChg > 0) $chgParts[] = $sym . $fmt($fixChg);

            $badges = '';
            if (!empty($discParts)) {
                $badges .= '<span class="gw-corner-badge is-discount">-' . htmlspecialchars(implode(' ', $discParts), ENT_QUOTES, 'UTF-8') . '</span>';
            }
            if (!empty($chgParts)) {
                $badges .= '<span class="gw-corner-badge is-fee">+' . htmlspecialchars(implode(' +', $chgParts), ENT_QUOTES, 'UTF-8') . '</span>';
            }
            return $badges !== '' ? '<div class="gw-corner-badges">' . $badges . '</div>' : '';
        }
    }

    if (!function_exists('pp_render_gateway_grid')) {
        function pp_render_gateway_grid($gateways, $checkout_addr, $site_addr, $type) {
            if (empty($gateways)) return;

            $grouped = [];
            $groupLogos = [];
            foreach ($gateways as $row) {
                $slugLower = strtolower((string)($row['slug'] ?? ''));
                $logo = (strpos($slugLower, 'bkash') !== false) ? rtrim($site_addr, '/') . '/assets/images/bkash.png?v='.(file_exists(__DIR__.'/../../../../assets/images/bkash.png') ? filemtime(__DIR__.'/../../../../assets/images/bkash.png') : time()) : $row['logo'];
                $gKey = $logo;
                foreach (['bkash', 'nagad', 'rocket', 'upay', 'cellfin', 'mcash', 'tap'] as $mfsPrefix) {
                    if (strpos($slugLower, $mfsPrefix) === 0) {
                        $gKey = 'mfs:' . $mfsPrefix;
                        break;
                    }
                }
                if (!isset($groupLogos[$gKey])) {
                    $groupLogos[$gKey] = $logo;
                }
                $grouped[$gKey][] = $row;
            }

            foreach ($grouped as $gKey => $items) {
                $logo = $groupLogos[$gKey];
                if (count($items) == 1) {
                    $row = $items[0];
                    $badgeHtml = pp_gateway_corner_badge($row);
                    ?>
                    <div class="gateway-card" onclick="ppGoGateway('<?php echo htmlspecialchars((string)$checkout_addr, ENT_QUOTES, 'UTF-8'); ?>?gateway=<?php echo htmlspecialchars(urlencode((string)($row['gateway_id'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars((string)($row['slug'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>', <?php echo (($row['gateway_type'] ?? '') === 'api') ? 'true' : 'false'; ?>)">
                        <?php echo $badgeHtml; ?>
                        <img src="<?php echo htmlspecialchars((string)$logo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($row['display'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="gateway-logo">
                    </div>
                    <?php
                } else {
                    $modal_id = 'modal-gateway-group-' . md5($logo . $type);
                    $groupBadge = '';
                    foreach ($items as $it) {
                        $b = pp_gateway_corner_badge($it);
                        if ($b !== '') { $groupBadge = $b; break; }
                    }
                    ?>
                    <div class="gateway-card" data-bs-toggle="modal" data-bs-target="#<?php echo htmlspecialchars((string)$modal_id, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo $groupBadge; ?>
                        <img src="<?php echo htmlspecialchars((string)$logo, ENT_QUOTES, 'UTF-8'); ?>" alt="Gateway" class="gateway-logo">
                    </div>
                    <?php
                }
            }
        }

        function pp_render_gateway_modals($gateways, $checkout_addr, $site_addr, $type) {
            if (empty($gateways)) return;

            $grouped = [];
            $groupLogos = [];
            foreach ($gateways as $row) {
                $slugLower = strtolower((string)($row['slug'] ?? ''));
                $logo = (strpos($slugLower, 'bkash') !== false) ? rtrim($site_addr, '/') . '/assets/images/bkash.png?v='.(file_exists(__DIR__.'/../../../../assets/images/bkash.png') ? filemtime(__DIR__.'/../../../../assets/images/bkash.png') : time()) : $row['logo'];
                $gKey = $logo;
                foreach (['bkash', 'nagad', 'rocket', 'upay', 'cellfin', 'mcash', 'tap'] as $mfsPrefix) {
                    if (strpos($slugLower, $mfsPrefix) === 0) {
                        $gKey = 'mfs:' . $mfsPrefix;
                        break;
                    }
                }
                if (!isset($groupLogos[$gKey])) {
                    $groupLogos[$gKey] = $logo;
                }
                $grouped[$gKey][] = $row;
            }

            foreach ($grouped as $gKey => $items) {
                $logo = $groupLogos[$gKey];
                if (count($items) > 1) {
                    $modal_id = 'modal-gateway-group-' . md5($logo . $type);
                    ?>
                    <div class="modal fade modal-invoice" id="<?php echo htmlspecialchars((string)$modal_id, ENT_QUOTES, 'UTF-8'); ?>" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" style="max-width: 384px;">
                            <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
                                <div class="modal-header" style="border-bottom: none; padding: 24px 24px 8px;">
                                    <h5 class="modal-title fw-bold" style="color: var(--pp-dark-ink, #1f2937); font-size: 1.125rem;">Select Payment Method</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body" style="padding: 8px 24px 24px;">
                                    <p class="text-muted mb-4" style="font-size: 0.875rem; color: var(--pp-dark-muted, #6b7280) !important; line-height: 1.5;">This merchant offers multiple options for this gateway. Please choose one to continue.</p>
                                    <?php foreach ($items as $item) { 
                                        $title = !empty($item['display']) ? $item['display'] : 'Payment Method';

                                        $subtitle = '';
                                        if (!empty($item['slug'])) {
                                            $parts = explode('-', $item['slug']);
                                            $subtitle = ucwords(str_replace('-', ' ', $item['slug']));
                                            if (count($parts) > 0) $subtitle = ucwords($parts[0]);
                                        }
                                    ?>
                                        <div class="gateway-option-card" onclick="ppGoGateway('<?php echo htmlspecialchars((string)$checkout_addr, ENT_QUOTES, 'UTF-8'); ?>?gateway=<?php echo htmlspecialchars(urlencode((string)($item['gateway_id'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars((string)($item['slug'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>', <?php echo (($item['gateway_type'] ?? '') === 'api') ? 'true' : 'false'; ?>)">
                                            <img src="<?php echo htmlspecialchars((string)$logo, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo">
                                            <div class="info">
                                                <div class="title"><?php echo htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="subtitle"><?php echo htmlspecialchars((string)$subtitle, ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= pp_lang_dir($data['brand']['locale']['language'] ?? null) ?>">
<head>
    <?php pp_browser_error_script('checkout'); ?>
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo htmlspecialchars((string)($data['lang']['checkout'] ?? 'Checkout'), ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars((string)($data['brand']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars((string)($data['brand']['favicon'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <?php
       echo pp_assets('head');
    ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --zini-blue: #0284c7; 
            --zini-blue-light: var(--pp-dark-blue-bg, #e0f2fe); 
            --zini-blue-border: var(--pp-dark-blue-line, #bae6fd); 
            --zini-bg: var(--pp-dark-page, #f0f9ff); 
            --zini-text-main: var(--pp-dark-ink, #1e293b); 
            --zini-text-muted: var(--pp-dark-muted, #64748b); 
        }

        body {
            background-color: var(--zini-bg) !important;
            font-family: 'Hind Siliguri', 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: flex-start;
            min-height: 100vh;
        }

        .container {
            max-width: 100%;
            width: 100%;
            margin: 0 auto;
            position: relative;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--zini-bg);
        }

        @media (min-width: 640px) {
            body {
                display: flex !important;
                flex-direction: column;
                min-height: 100vh;
                padding: 24px 20px !important;
                height: auto !important;
                overflow-y: auto !important;
            }
            .container {
                margin: auto !important;
                max-width: 672px; 
                min-height: auto;
                background: var(--pp-dark-soft, rgba(255, 255, 255, 0.4));
                backdrop-filter: blur(12px);
                border-radius: 24px;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
                border: 1px solid var(--pp-dark-line, rgba(255,255,255,0.6));
            }
        }

        .checkout-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 8px;
            padding: 8px;
            background: var(--pp-dark-soft, rgba(255, 255, 255, 0.65));
            backdrop-filter: blur(8px);
            border: 1px solid #e0f2fe;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(2, 132, 199, 0.08);
        }
        @media (min-width: 640px) {
            .checkout-header-bar {
                margin: 12px;
                padding: 12px;
            }
        }

        .header-icon-btn {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--pp-dark-muted, #475569);
            border-radius: 8px;
            transition: all 0.2s;
        }
        .header-icon-btn:hover { background: var(--pp-dark-hover, rgba(0,0,0,0.05)); }
        .header-icon-btn svg { width: 28px; height: 28px; stroke-width: 2.5px; }

        .brand-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            padding: 12px 12px 8px;
        }

        .company-logo {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 50% !important;
            border: 2px solid var(--pp-dark-line, #cbd5e1);
            background: var(--pp-dark-surface-2, #ffffff);
            box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.16), 0 6px 14px -3px rgba(15, 23, 42, 0.14);
            flex-shrink: 0;
        }

        .brand-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
        }

        .company-name {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--zini-text-main);
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: calc(100vw - 120px);
        }
        @media (max-width: 639px) {
            .company-name {
                font-size: 1.22rem;
            }
        }

        .view-details {
            font-size: 0.95rem;
            color: var(--zini-blue);
            background: var(--zini-blue-light);
            padding: 6px 18px;
            border-radius: 999px;
            cursor: pointer;
            font-weight: 600;
            border: 1px solid var(--zini-blue-border);
            transition: all 0.2s;
            margin-top: 4px;
        }
        @media (max-width: 639px) {
            .view-details {
                font-size: 0.78rem;
                padding: 4px 12px;
            }
        }
        .view-details:hover { background: var(--pp-dark-blue-bg, #dbeafe); }

        .support-row {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 12px;
        }
        @media (min-width: 640px) {
            .support-row {
                gap: 16px;
                margin-top: 20px;
            }
        }

        .support-icon {
            width: 56px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--pp-dark-surface, #fff);
            cursor: pointer;
            color: var(--pp-dark-blue, #4285f4);
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            border: 2.5px solid #bfdbfe;
        }
        @media (max-width: 639px) {
            .support-icon {
                width: 42px;
                height: 42px;
                border-radius: 13px;
            }
        }
        @media (min-width: 640px) {
            .support-icon {
                width: 60px;
                height: 60px;
                border-radius: 20px;
            }
        }
        .support-icon:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08); }
        .support-icon.whatsapp { 
            color: #25d366; 
            border-color: var(--pp-dark-green-line, #bbf7d0); 
        }
        .support-icon svg { width: 30px; height: 30px; }
        .support-icon.headphone svg { width: 27px; height: 27px; }
        @media (max-width: 639px) {
            .support-icon svg { width: 20px; height: 20px; }
            .support-icon.headphone svg { width: 18px; height: 18px; }
        }
        @media (min-width: 640px) {
            .support-icon svg { width: 32px; height: 32px; }
            .support-icon.headphone svg { width: 29px; height: 29px; }
        }

        .tabs-container {
            display: flex;
            gap: 10px;
            margin: 20px 18px 14px;
            overflow-x: auto;
            scrollbar-width: none; 
        }
        .tabs-container::-webkit-scrollbar { display: none; } 
        @media (min-width: 640px) {
            .tabs-container {
                justify-content: center;
                gap: 14px;
                margin: 24px 32px 16px;
                overflow: visible;
            }
        }

        .btn-tab {
            flex: 1;
            min-width: 0;
            padding: 11px 8px;
            background: var(--pp-dark-surface, #fff);
            color: var(--zini-text-muted);
            font-weight: 600;
            font-size: 13.5px;
            border-radius: 10px !important; 
            margin: 0 !important; 
            text-align: center;
            cursor: pointer;
            border: 1px solid var(--pp-dark-line, #e2e8f0);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            transition: all 0.2s;
            white-space: nowrap; 
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        @media (min-width: 640px) {
            .btn-tab {
                flex: 1 1 0;
                max-width: 182px;
                font-size: 15.5px;
                padding: 10px 12px;
            }
        }
        .btn-tab.active {
            background: var(--zini-blue);
            color: #fff;
            border-color: var(--zini-blue);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
        }

        .gateways-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            padding: 0 18px 112px; 
        }
        @media (min-width: 640px) {
            .gateways-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr); 
                gap: 16px;
                padding: 0 32px;
                margin-top: 32px;
            }
        }

        .gateway-card {
            position: relative;
            overflow: hidden;
            background: var(--pp-dark-surface, #fff);
            border: 1px solid var(--pp-dark-line, #f1f5f9);
            border-radius: 14px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            height: 70px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            transition: all 0.2s;
            width: 100%;
        }
        @media (max-width: 639px) {
            .gateway-card {
                height: 70px;
                border-radius: 12px;
                padding: 10px 12px;
            }
        }
        @media (min-width: 640px) {
            .gateway-card {
                width: 180px;
                height: 80px;
            }
        }
        .gateway-card:hover {
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.1);
            border-color: #e0f2fe;
            transform: translateY(-2px);
        }
        .gw-corner-badges {
            position: absolute;
            top: 0;
            right: 0;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            overflow: hidden;
            border-radius: 0 13px 0 10px;
            pointer-events: none;
        }
        .gw-corner-badge {
            padding: 3px 8px;
            font-family: 'Inter', 'Hind Siliguri', sans-serif;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }
        .gw-corner-badge.is-discount {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.28);
        }
        .gw-corner-badge.is-fee {
            background: #fff7ed;
            color: #c2410c;
            border-left: 1px solid #fed7aa;
            border-bottom: 1px solid #fed7aa;
        }
        [data-bs-theme="dark"] .gw-corner-badge.is-fee {
            background: rgba(234, 88, 12, 0.22);
            color: #fdba74;
            border-color: rgba(251, 146, 60, 0.35);
        }
        .gateway-logo {
            max-width: 90%;
            max-height: 56px;
            object-fit: contain;
        }
        @media (max-width: 639px) {
            .gateway-logo {
                max-height: 46px;
                max-width: 86%;
            }
        }

        .pay-btn-wrapper {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 16px;
            z-index: 20;

            background: linear-gradient(to top, var(--zini-bg) 70%, transparent);
            max-width: 100%;
            margin: 0 auto;
        }

        @media (min-width: 640px) {
            .pay-btn-wrapper {
                position: static;
                background: none;
                padding: 0;
                margin: 32px 32px 24px; 
            }
        }

        .pay-btn-bottom {
            background: var(--zini-blue-light);
            color: var(--pp-dark-blue, #0369a1); 
            font-weight: 700;
            font-size: 18px; 
            padding: 14px 0; 
            border-radius: 12px; 
            text-align: center;
            width: 100%;
            border: none;
            box-shadow: none;
            cursor: pointer;
            transition: all 0.2s;
            display: block;
        }
        .pay-btn-bottom:hover {
            background: var(--pp-dark-blue-bg, #bae6fd);
            transform: translateY(-1px);
        }

        .invoice-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: var(--zini-blue-light);
            border-radius: 999px;
            margin-bottom: 10px;
            font-size: 0.82rem;
        }
        .invoice-detail-row .label { color: var(--pp-dark-muted, #64748b); font-weight: 600; text-transform: uppercase; font-size: 0.72rem; }
        .invoice-detail-row .value { font-weight: 700; color: var(--pp-dark-ink, #1e293b); }
        .invoice-detail-row.amount-row { background: var(--pp-dark-blue-bg, #dbeafe); margin-top: 4px; }
        .modal-invoice .modal-content { border-radius: 16px; border: none; }
        .modal-invoice .modal-header { border-bottom: none; padding: 20px 20px 8px; }
        .modal-invoice .modal-body { padding: 8px 20px 20px; }
        .copy-invoice-btn {
            width: 100%; background: var(--zini-blue); color: #fff; border: none; border-radius: 10px;
            padding: 13px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;
        }
        .modal-support .modal-dialog { max-width: 400px; margin: 16px auto; }
        .modal-support .modal-content { border-radius: 22px; border: 1px solid var(--pp-dark-line, #e2e8f0); box-shadow: 0 24px 60px rgba(15, 23, 42, 0.16); overflow: hidden; }
        .modal-support .modal-header { border-bottom: 1px solid var(--pp-dark-line, #f1f5f9); padding: 18px 22px 14px; }
        .modal-support .modal-title { font-size: 16px; font-weight: 700; color: var(--pp-dark-ink, #0f172a); }
        .modal-support .modal-body { padding: 16px 22px 22px; }
        .support-card {
            border-radius: 14px; padding: 13px 15px; margin-bottom: 10px; display: flex; align-items: center; gap: 13px;
            cursor: pointer; text-decoration: none; transition: all 0.18s ease;
            border: 1px solid var(--pp-dark-line, #e2e8f0); background: var(--pp-dark-soft, #f8fafc);
        }
        .support-card:hover { transform: translateY(-1px); text-decoration: none; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06); }
        .support-card .icon-wrapper {
            width: 40px; height: 40px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .support-card.whatsapp { background: #f0fdf4; border-color: #bbf7d0; }
        .support-card.whatsapp .icon-wrapper { background: #22c55e; color: #ffffff; }
        .support-card.telegram { background: #f0f9ff; border-color: #bae6fd; }
        .support-card.telegram .icon-wrapper { background: #0ea5e9; color: #ffffff; }
        .support-card.email { background: #eff6ff; border-color: #bfdbfe; }
        .support-card.email .icon-wrapper { background: #2563eb; color: #ffffff; }
        .support-card .info { flex: 1; min-width: 0; }
        .support-card .info p { margin: 0; font-size: 13.5px; font-weight: 700; color: var(--pp-dark-ink, #0f172a); line-height: 1.25; }
        .support-card .info span { display: block; font-size: 12px; color: var(--pp-dark-muted, #64748b); margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .support-card .support-chevron { color: var(--pp-dark-muted, #94a3b8); flex-shrink: 0; }
        .support-inv-box {
            margin-top: 14px; padding: 10px 12px; border-radius: 12px;
            background: var(--pp-dark-soft, #f8fafc); border: 1px solid var(--pp-dark-line, #e2e8f0);
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .support-inv-meta { min-width: 0; }
        .support-inv-meta small { display: block; font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--pp-dark-muted, #94a3b8); }
        .support-inv-meta strong { display: block; font-size: 12px; font-family: ui-monospace, SFMono-Regular, monospace; color: var(--pp-dark-ink, #0f172a); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .support-inv-copy {
            border: 1px solid var(--pp-dark-line, #e2e8f0); background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #334155); border-radius: 8px; height: 30px; padding: 0 9px;
            display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 600; cursor: pointer; flex-shrink: 0;
        }
        .support-inv-copy:hover { border-color: #2563eb; color: #2563eb; }
        }
        .support-card:hover { transform: translateY(-2px); }
        .support-card.whatsapp { background: var(--pp-dark-green-bg, #e8f5e9); color: var(--pp-dark-green, #2e7d32); }
        .support-card.telegram { background: var(--pp-dark-blue-bg, #e3f2fd); color: var(--pp-dark-blue, #1565c0); }
        .support-card.email { background: var(--pp-dark-amber-bg, #fff3e0); color: var(--pp-dark-amber, #e65100); }
        .support-card .icon-wrapper { background: var(--pp-dark-surface, white); border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; }
        .support-card .info p { margin: 0; font-size: 0.95rem; font-weight: 600; }
        .support-card .info span { font-size: 0.8rem; opacity: 0.8; }

        .gateway-option-card {
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e5e7eb);
            border-radius: 12px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            gap: 16px;
            cursor: pointer;
            transition: all 0.2s;
            margin: 0 auto 12px auto;
            width: 100%;
            height: 71px;
        }
        .gateway-option-card:hover {
            background: var(--pp-dark-soft, #f9fafb);
            border-color: var(--pp-dark-line-strong, #d1d5db);
        }
        .gateway-option-card img {
            max-width: 65px;
            max-height: 40px;
            object-fit: contain;
        }
        .gateway-option-card .info {
            display: flex;
            flex-direction: column;
        }
        .gateway-option-card .title {
            font-weight: 600;
            color: var(--pp-dark-ink, #1f2937);
            font-size: 0.95rem;
        }
        .gateway-option-card .subtitle {
            font-size: 0.8rem;
            color: var(--pp-dark-muted, #6b7280);
            text-transform: capitalize;
        }

        .footer-branding { display: none !important; }

        .pp-header-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pp-expiry-pill {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #f1f5f9;
            border: none;
            color: #475569;
            font-size: 0.85rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            transition: 0.3s;
            user-select: none;
            white-space: nowrap;
        }
        .pp-expiry-pill svg {
            width: 14px;
            height: 14px;
            flex: none;
            color: currentColor;
        }
        .pp-expiry-pill.is-warn {
            background: #fef3c7;
            color: #b45309;
        }
        .pp-expiry-pill.is-danger {
            background: #fee2e2;
            color: #dc2626;
            animation: ppPulse 1.2s ease-in-out infinite;
        }
        @keyframes ppPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .65; }
        }
        #pp-expired-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .55);
            backdrop-filter: blur(4px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .pp-expired-card {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 400px;
            padding: 32px 26px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .22);
            font-family: 'Inter', 'Hind Siliguri', sans-serif;
        }
        .pp-expired-icon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: #fff1f2;
            color: #dc2626;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }
        .pp-expired-card h3 {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 700;
            color: #09090b;
        }
        .pp-expired-card p {
            margin: 0 0 22px;
            font-size: 14px;
            color: #64748b;
            line-height: 1.55;
        }
        .pp-expired-btn {
            width: 100%;
            height: 44px;
            border: 0;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .pp-expired-btn:hover { background: #1d4ed8; }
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

        $bgStyle = 'background-color:var(--pp-dark-blue-bg, #e8f2fa);';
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
<body style="font-family: 'Hind Siliguri', 'Inter', sans-serif;">
    <?php
        $support = is_array($data['brand']['support']) ? $data['brand']['support'] : json_decode($data['brand']['support'] ?? '[]', true);
        $wa_num = !empty($support['whatsapp']) ? preg_replace('/[^0-9]/', '', $support['whatsapp']) : '';

        $pp_brand_id = $data['transaction']['brand_id'] ?? ($data['brand']['id'] ?? '');
        $pp_expiry_min = intval(get_env('checkout_expiry_time', $pp_brand_id, '15'));
        $pp_remaining_sec = 0;
        $pp_is_expired = false;
        if ($pp_expiry_min > 0 && !empty($data['transaction']['created_date'])) {
            try {
                $dtCreated = new DateTime($data['transaction']['created_date'], new DateTimeZone('UTC'));
                $expiresAt = $dtCreated->getTimestamp() + ($pp_expiry_min * 60);
                $pp_remaining_sec = $expiresAt - time();
                if ($pp_remaining_sec <= 0) {
                    $pp_remaining_sec = 0;
                    $pp_is_expired = true;
                }
            } catch (Exception $e) {
                $pp_remaining_sec = $pp_expiry_min * 60;
            }
        }
    ?>
    <div class="container">

        <?php
            $pp_top_return = '';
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
                    $pp_top_return = $candUrl;
                    break;
                }
            }
            if ($pp_top_return === '') {
                $pp_top_return = rtrim((string)pp_site_address(), '/') . '/';
            }
        ?>
        <div class="checkout-header-bar">
            <div onclick="event.preventDefault(); event.stopPropagation(); window.location.replace(<?php echo htmlspecialchars(json_encode($pp_top_return), ENT_QUOTES, 'UTF-8'); ?>);" class="header-icon-btn" title="Back">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0" /><path d="M5 12l6 6" /><path d="M5 12l6 -6" /></svg>
            </div>
            <div class="pp-header-right">
                <?php if ($pp_expiry_min > 0): ?>
                <div class="pp-expiry-pill <?= $pp_is_expired ? 'is-danger' : ($pp_remaining_sec <= 60 ? 'is-danger' : ($pp_remaining_sec <= 120 ? 'is-warn' : '')) ?>" id="pp-expiry-pill" title="Checkout session time remaining">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span id="pp-expiry-text"><?= $pp_is_expired ? 'Expired' : sprintf('%02d:%02d remaining', floor($pp_remaining_sec / 60), $pp_remaining_sec % 60) ?></span>
                </div>
                <?php endif; ?>
                <div onclick="event.preventDefault(); event.stopPropagation(); showCancelModal();" class="header-icon-btn" title="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>
                </div>
            </div>
        </div>

        <div class="brand-row">
            <img src="<?php echo htmlspecialchars((string)(!empty($data['brand']['favicon']) ? $data['brand']['favicon'] : ($data['brand']['logo'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>" alt="" class="company-logo">
            <div class="brand-info">
                <div class="company-name"><?php echo htmlspecialchars((string)($data['brand']['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="view-details" data-bs-toggle="modal" data-bs-target="#modal-invoice-details">View Details</div>
            </div>
        </div>

        <div class="support-row">
            <div class="support-icon headphone" data-bs-toggle="modal" data-bs-target="#modal-contact-support" title="Contact Support">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-headphones"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>
            </div>
            <?php if($wa_num) { ?>
            <div class="support-icon whatsapp" onclick="window.open('https://wa.me/<?php echo $wa_num; ?>', '_blank')" title="WhatsApp">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
            </div>
            <?php } else { ?>
            <div class="support-icon whatsapp" onclick="window.open('https://wa.me/', '_blank')" title="WhatsApp">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
            </div>
            <?php } ?>
        </div>

        <?php
            $hasAnyActiveGateway = (
                ($pp_gateways_mfs['status'] === true && !empty($pp_gateways_mfs['gateway'])) ||
                ($pp_gateways_bank['status'] === true && !empty($pp_gateways_bank['gateway'])) ||
                ($pp_gateways_global['status'] === true && !empty($pp_gateways_global['gateway']))
            );
        ?>

        <?php if (!$hasAnyActiveGateway) { ?>
        <div style="text-align:center;padding:34px 20px 26px;border:1px dashed var(--pp-dark-line,#d4d4d8);border-radius:12px;margin:14px 0 6px;background:var(--pp-dark-soft,#f8fafc);">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:10px;"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            <div style="font-size:15px;font-weight:700;color:var(--pp-dark-ink,#0f172a);margin-bottom:4px;">No payment methods available</div>
            <div style="font-size:13px;color:var(--pp-dark-muted,#64748b);line-height:1.5;">No active payment gateways are configured for this checkout right now. Please contact the merchant for assistance.</div>
        </div>
        <?php } else { ?>
        <div class="tabs-container">
            <?php if ($pp_gateways_mfs['status'] === true && !empty($pp_gateways_mfs['gateway'])) { ?>
                <div class="btn-tab active" data-tab="mfs"><?php echo str_replace(' ', "\n", htmlspecialchars((string)($data['lang']['mobile_banking'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></div>
            <?php } ?>

            <?php if ($pp_gateways_bank['status'] === true && !empty($pp_gateways_bank['gateway'])) { ?>
                <div class="btn-tab" data-tab="bank"><?php echo str_replace(' ', "\n", htmlspecialchars((string)($data['lang']['net_banking'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></div>
            <?php } ?>

            <?php if ($pp_gateways_global['status'] === true && !empty($pp_gateways_global['gateway'])) { ?>
                <div class="btn-tab" data-tab="global">Global / Crypto</div>
            <?php } ?>
        </div>

        <div id="gateways-mfs" class="gateways-grid" style="display: none;">
            <?php 
                if ($pp_gateways_mfs['status'] === true) {
                    pp_render_gateway_grid($pp_gateways_mfs['gateway'], pp_checkout_address(), pp_site_address(), 'mfs');
                }
            ?>
        </div>

        <div id="gateways-bank" class="gateways-grid" style="display: none;">
            <?php 
                if ($pp_gateways_bank['status'] === true) {
                    pp_render_gateway_grid($pp_gateways_bank['gateway'], pp_checkout_address(), pp_site_address(), 'bank');
                }
            ?>
        </div>

        <div id="gateways-global" class="gateways-grid" style="display: none;">
            <?php 
                if ($pp_gateways_global['status'] === true) {
                    pp_render_gateway_grid($pp_gateways_global['gateway'], pp_checkout_address(), pp_site_address(), 'global');
                }
            ?>
        </div>

        <div class="pay-btn-wrapper">
            <button class="pay-btn-bottom">
                Pay <?php 
                $amt = money_round($data['transaction']['amount'] ?? 0, 2);
                if (floor($amt) == $amt) {
                    $amt = number_format($amt, 0, '.', '');
                }
                echo $amt.' '.htmlspecialchars((string)($data['transaction']['currency'] ?? ''), ENT_QUOTES, 'UTF-8');
                ?>
            </button>
        </div>
        <?php } ?>

    </div>

    <div class="modal fade modal-invoice" id="modal-invoice-details" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" style="color: var(--zini-blue);">Invoice Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="invoice-detail-row">
                        <span class="label">Invoice ID</span>
                        <span class="value" style="display:flex; align-items:center; gap:8px; max-width: 60vw;">
                            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($data['transaction']['ref']); ?></span>
                            <div style="cursor:pointer; color:var(--pp-dark-muted, #64748b); display:flex; flex-shrink: 0;" onclick="pp_copy('<?php echo htmlspecialchars($data['transaction']['ref']); ?>', 'Invoice ID copied!')" title="Copy">
                                <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="14px" width="14px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                            </div>
                        </span>
                    </div>
                    <div class="invoice-detail-row">
                        <span class="label">Fee</span>
                        <span class="value"><?php 
                            $fee = money_round($data['transaction']['processing_fee'] ?? 0, 2);
                            if(floor($fee) == $fee) $fee = number_format($fee, 0, '.', '');
                            echo $fee.' '.htmlspecialchars((string)($data['transaction']['currency'] ?? ''), ENT_QUOTES, 'UTF-8');
                        ?></span>
                    </div>
                    <div class="invoice-detail-row">
                        <span class="label">Customer Name</span>
                        <span class="value"><?php echo !empty($data['transaction']['customer']['name']) ? htmlspecialchars($data['transaction']['customer']['name']) : 'N/A'; ?></span>
                    </div>
                    <div class="invoice-detail-row">
                        <span class="label">Email</span>
                        <span class="value"><?php echo !empty($data['transaction']['customer']['email']) ? htmlspecialchars($data['transaction']['customer']['email']) : 'N/A'; ?></span>
                    </div>
                    <div class="invoice-detail-row amount-row">
                        <span class="label">Amount</span>
                        <span class="value"><?php 
                            $tot = money_round($data['transaction']['amount'] ?? 0, 2);
                            if(floor($tot) == $tot) $tot = number_format($tot, 0, '.', '');
                            echo $tot.' '.htmlspecialchars((string)($data['transaction']['currency'] ?? ''), ENT_QUOTES, 'UTF-8');
                        ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
        $rawSup = $data['brand']['support'] ?? [];
        $support = is_array($rawSup) ? $rawSup : (json_decode((string)$rawSup, true) ?: []);

        $supWaNum = !empty($support['whatsapp']) && $support['whatsapp'] !== '--'
            ? preg_replace('/[^0-9]/', '', (string)$support['whatsapp']) : '';

        $supTgRaw = !empty($support['telegram']) ? trim((string)$support['telegram']) : '';
        $supTgHandle = ltrim(preg_replace('#^https?://(?:www\.)?t\.me/#i', '', $supTgRaw), '@/');
        $supTgUrl = ($supTgHandle !== '' && $supTgHandle !== '--') ? 'https://t.me/' . $supTgHandle : '';
        $supTgLabel = ($supTgHandle !== '' && $supTgHandle !== '--') ? '@' . $supTgHandle : '';

        $supMsgRaw = !empty($support['messenger']) ? trim((string)$support['messenger']) : '';
        $supMsgHandle = ltrim(preg_replace('#^https?://(?:www\.)?m\.me/#i', '', $supMsgRaw), '/');
        $supMsgUrl = ($supMsgHandle !== '' && $supMsgHandle !== '--') ? 'https://m.me/' . $supMsgHandle : '';

        $supEmail = !empty($support['email']) && $support['email'] !== '--' ? trim((string)$support['email']) : '';
        $supPhone = !empty($support['phone']) && $support['phone'] !== '--' ? trim((string)$support['phone']) : '';

        $hasAnySupport = ($supWaNum !== '' || $supTgUrl !== '' || $supMsgUrl !== '' || $supEmail !== '' || $supPhone !== '');
    ?>
    <div class="modal fade modal-support" id="modal-contact-support" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2">
                        <span style="width:32px;height:32px;border-radius:9px;background:#eff6ff;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2l0 -3" /><path d="M15 15a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2l0 -3" /><path d="M4 15v-3a8 8 0 0 1 16 0v3" /></svg>
                        </span>
                        Contact Support
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" style="line-height:1.5;">Need help with your payment? Reach <strong><?php echo htmlspecialchars((string)$data['brand']['name'], ENT_QUOTES, 'UTF-8'); ?></strong> through any channel below:</p>

                    <?php if ($supWaNum !== ''): ?>
                        <a href="https://wa.me/<?php echo htmlspecialchars($supWaNum, ENT_QUOTES, 'UTF-8'); ?>?text=<?php echo rawurlencode('Hello, I need help with my payment (Invoice ID: ' . ($data['transaction']['ref'] ?? '') . ')'); ?>" target="_blank" rel="noopener noreferrer" class="support-card whatsapp">
                            <div class="icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9" /><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1" /></svg>
                            </div>
                            <div class="info">
                                <p>WhatsApp</p>
                                <span>+<?php echo htmlspecialchars($supWaNum, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <svg class="support-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($supTgUrl !== ''): ?>
                        <a href="<?php echo htmlspecialchars($supTgUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="support-card telegram">
                            <div class="icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 10l-4 4l6 6l4 -16l-18 7l4 2l2 6l3 -4" /></svg>
                            </div>
                            <div class="info">
                                <p>Telegram</p>
                                <span><?php echo htmlspecialchars($supTgLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <svg class="support-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($supMsgUrl !== ''): ?>
                        <a href="<?php echo htmlspecialchars($supMsgUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="support-card email">
                            <div class="icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20l1.3 -3.9a9 8 0 1 1 3.4 2.9l-4.7 1" /><path d="M8 13l3 -2l2 2l3 -2" /></svg>
                            </div>
                            <div class="info">
                                <p>Messenger</p>
                                <span>m.me/<?php echo htmlspecialchars($supMsgHandle, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <svg class="support-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($supPhone !== ''): ?>
                        <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $supPhone), ENT_QUOTES, 'UTF-8'); ?>" class="support-card whatsapp">
                            <div class="icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2" /></svg>
                            </div>
                            <div class="info">
                                <p>Phone</p>
                                <span><?php echo htmlspecialchars($supPhone, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <svg class="support-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if ($supEmail !== ''): ?>
                        <a href="mailto:<?php echo htmlspecialchars($supEmail, ENT_QUOTES, 'UTF-8'); ?>?subject=<?php echo rawurlencode('Payment Help - ' . ($data['transaction']['ref'] ?? '')); ?>" target="_blank" rel="noopener noreferrer" class="support-card email">
                            <div class="icon-wrapper">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10" /><path d="M3 7l9 6l9 -6" /></svg>
                            </div>
                            <div class="info">
                                <p>Email</p>
                                <span><?php echo htmlspecialchars($supEmail, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <svg class="support-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    <?php endif; ?>

                    <?php if (!$hasAnySupport): ?>
                        <div class="text-center py-3 text-muted small">No support channels configured yet.</div>
                    <?php endif; ?>

                    <?php
                        $tsBrandFaqs = [];
                        $tsFaqBid = $data['transaction']['brand_id'] ?? ($data['brand']['brand_id'] ?? ($data['brand']['id'] ?? ''));
                        if (!empty($tsFaqBid) && function_exists('getData')) {
                            global $db_prefix;
                            $tsFaqRes = json_decode(getData($db_prefix . 'faq', 'WHERE brand_id = :bid AND status = :st ORDER BY id ASC', '* FROM', [':bid' => $tsFaqBid, ':st' => 'active']), true);
                            if (!empty($tsFaqRes['status']) && !empty($tsFaqRes['response']) && is_array($tsFaqRes['response'])) {
                                $tsBrandFaqs = $tsFaqRes['response'];
                            }
                        }
                    ?>
                    <?php if (!empty($tsBrandFaqs)): ?>
                        <style>
                            .ts-faq-sec{margin-top:14px;padding-top:12px;border-top:1px solid var(--pp-dark-line,#e2e8f0)}
                            .ts-faq-title{font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--pp-dark-muted,#64748b);margin-bottom:8px}
                            .ts-faq-list{display:flex;flex-direction:column;gap:6px;max-height:220px;overflow-y:auto}
                            .ts-faq-item{border:1px solid var(--pp-dark-line,#e2e8f0);border-radius:10px;background:var(--pp-dark-soft,#f8fafc);overflow:hidden}
                            .ts-faq-item summary{list-style:none;cursor:pointer;padding:9px 12px;font-size:13px;font-weight:600;color:var(--pp-dark-ink,#0f172a);display:flex;align-items:center;justify-content:space-between;gap:8px}
                            .ts-faq-item summary::-webkit-details-marker{display:none}
                            .ts-faq-item summary::after{content:'+';font-size:15px;font-weight:600;color:var(--pp-dark-muted,#64748b);flex-shrink:0}
                            .ts-faq-item[open] summary::after{content:'−';color:#2563eb}
                            .ts-faq-body{padding:0 12px 10px;font-size:12.5px;color:var(--pp-dark-muted,#475569);line-height:1.55}
                        </style>
                        <div class="ts-faq-sec">
                            <div class="ts-faq-title">Frequently Asked Questions</div>
                            <div class="ts-faq-list">
                                <?php foreach ($tsBrandFaqs as $fq): ?>
                                    <details class="ts-faq-item">
                                        <summary><?php echo htmlspecialchars((string)($fq['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></summary>
                                        <div class="ts-faq-body"><?php echo nl2br(htmlspecialchars((string)($fq['description'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></div>
                                    </details>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="support-inv-box">
                        <div class="support-inv-meta">
                            <small>Invoice ID</small>
                            <strong><?php echo htmlspecialchars((string)($data['transaction']['ref'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <button type="button" class="support-inv-copy" onclick="navigator.clipboard?.writeText(<?php echo htmlspecialchars(json_encode((string)($data['transaction']['ref'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>);this.lastElementChild.textContent='Copied';setTimeout(()=>this.lastElementChild.textContent='Copy',1500);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                            <span>Copy</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
        if ($pp_gateways_mfs['status'] === true) pp_render_gateway_modals($pp_gateways_mfs['gateway'], pp_checkout_address(), pp_site_address(), 'mfs');
        if ($pp_gateways_bank['status'] === true) pp_render_gateway_modals($pp_gateways_bank['gateway'], pp_checkout_address(), pp_site_address(), 'bank');
        if ($pp_gateways_global['status'] === true) pp_render_gateway_modals($pp_gateways_global['gateway'], pp_checkout_address(), pp_site_address(), 'global');
    ?>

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
                                <?php foreach ($data['supported_languages'] ?? [] as $code => $language): ?>
                                    <option value="<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($language) ?></option>
                                <?php endforeach; ?>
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
        document.addEventListener('DOMContentLoaded', function() {
            const autoButtons = document.querySelectorAll('.tabs-container .btn-tab, .btn-group .btn, .btn-group .btn-tab');

            const allButtons = document.querySelectorAll('.tabs-container .btn-tab, .btn-group .btn, .btn-group .btn-tab, .btns-group .btns');

            const rows = {};

            allButtons.forEach(btn => {
                const tab = btn.dataset.tab;
                if (!tab) return; 

                const row = document.getElementById('gateways-' + tab);
                if (row) rows[tab] = row;

                btn.addEventListener('click', function() {
                    allButtons.forEach(b => b.classList.remove('active'));

                    this.classList.add('active');

                    Object.values(rows).forEach(r => r.style.display = 'none');

                    if (rows[tab]) {
                        if (rows[tab].classList.contains('gateways-grid')) {
                            rows[tab].style.display = 'grid';
                        } else if (rows[tab].classList.contains('row')) {
                            rows[tab].style.display = 'flex';
                        } else {
                            rows[tab].style.display = 'block';
                        }
                    }
                });
            });

            if (autoButtons.length > 0) {
                autoButtons[0].click();
            }
        });

        function hitLanguage(){
            var language = document.querySelector("#model-languages").value;

            if(language !== ""){
                location.href = '?lang='+language;
            }
        }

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
            font-family: 'Inter', 'Hind Siliguri', sans-serif;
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
                <p class="pp-cm-desc">Are you sure you want to cancel this payment? This action cannot be undone.</p>
                <div class="pp-cm-actions">
                    <button type="button" class="pp-cm-btn pp-cm-btn-back" onclick="closeCancelModal()">Go Back</button>
                    <button type="button" class="pp-cm-btn pp-cm-btn-danger" onclick="processCancel()">Yes, Cancel</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function showCancelModal() {
            document.getElementById('zini-cancel-modal-overlay').style.display = 'flex';
        }
        function closeCancelModal() {
            document.getElementById('zini-cancel-modal-overlay').style.display = 'none';
        }
        function processCancel() {
            location.href = '?cancel';
        }
    </script>

    <?php if ($pp_expiry_min > 0):
        $pp_expired_return = '';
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
                $pp_expired_return = $candUrl;
                break;
            }
        }
        if ($pp_expired_return === '') {
            $pp_expired_return = rtrim((string)pp_site_address(), '/') . '/';
        }
    ?>
    <div id="pp-expired-overlay" <?= $pp_is_expired ? 'style="display:flex;"' : '' ?>>
        <div class="pp-expired-card">
            <div class="pp-expired-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </div>
            <h3>Session Expired</h3>
            <p>This checkout session has expired after <?= (int)$pp_expiry_min ?> minute<?= $pp_expiry_min === 1 ? '' : 's' ?>. Please start a new payment from the merchant page.</p>
            <button type="button" class="pp-expired-btn" onclick="window.location.replace(<?= htmlspecialchars(json_encode($pp_expired_return), ENT_QUOTES, 'UTF-8') ?>)">Return to Merchant</button>
        </div>
    </div>
    <script>
    (function () {
        var remaining = <?= (int)$pp_remaining_sec ?>;
        var pill = document.getElementById('pp-expiry-pill');
        var text = document.getElementById('pp-expiry-text');
        var overlay = document.getElementById('pp-expired-overlay');
        if (!pill || !text) return;

        function fmt(sec) {
            var h = Math.floor(sec / 3600);
            var m = Math.floor((sec % 3600) / 60);
            var s = sec % 60;
            var mm = (m < 10 ? '0' : '') + m;
            var ss = (s < 10 ? '0' : '') + s;
            return h > 0 ? h + ':' + mm + ':' + ss : mm + ':' + ss;
        }

        function render() {
            if (remaining <= 0) {
                text.textContent = 'Expired';
                pill.classList.remove('is-warn');
                pill.classList.add('is-danger');
                if (overlay) overlay.style.display = 'flex';
                return false;
            }
            text.textContent = fmt(remaining) + ' remaining';
            pill.classList.toggle('is-warn', remaining <= 120 && remaining > 60);
            pill.classList.toggle('is-danger', remaining <= 60);
            return true;
        }

        if (render()) {
            var t = setInterval(function () {
                remaining--;
                if (!render()) clearInterval(t);
            }, 1000);
        }
    })();
    </script>
    <?php endif; ?>
    <style>
        #pp-top-progress {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 4.5px;
            z-index: 99999;
            pointer-events: none;
            opacity: 0;
            background: rgba(37, 99, 235, 0.12);
            transition: opacity 0.15s ease;
        }
        #pp-top-progress.is-active { opacity: 1; }
        #pp-top-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #2563eb, #3b82f6, #60a5fa);
            box-shadow: 0 0 8px rgba(37, 99, 235, 0.45);
            transition: width 3.8s cubic-bezier(0.1, 0.65, 0.25, 1);
        }
        #pp-top-progress.is-active #pp-top-progress-bar {
            width: 88%;
        }
        #pp-block-loader {
            position: fixed;
            inset: 0;
            z-index: 99998;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.62);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.16s ease, visibility 0.16s ease;
        }
        #pp-block-loader.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            cursor: wait;
        }
        .pp-wc-spinner {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #52525b;
            position: relative;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
            animation: ppBlockSpin 0.85s linear infinite;
        }
        .pp-wc-spinner::after {
            content: '';
            position: absolute;
            top: 6px;
            left: 50%;
            width: 8px;
            height: 8px;
            margin-left: -4px;
            border-radius: 50%;
            background: #ffffff;
        }
        @keyframes ppBlockSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
    <div id="pp-top-progress" aria-hidden="true"><div id="pp-top-progress-bar"></div></div>
    <div id="pp-block-loader" aria-hidden="true" role="status"><div class="pp-wc-spinner"></div></div>
    <script>
    (function () {
        var busy = false;
        var barWrap = document.getElementById('pp-top-progress');
        var bar = document.getElementById('pp-top-progress-bar');
        var blockLoader = document.getElementById('pp-block-loader');

        function resetBar() {
            busy = false;
            if (barWrap) barWrap.classList.remove('is-active');
            if (blockLoader) blockLoader.classList.remove('is-active');
            if (bar) {
                bar.style.transition = 'none';
                bar.style.width = '0%';
                void bar.offsetWidth;
                bar.style.transition = '';
            }
        }

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) resetBar();
        });

        window.ppGoGateway = function (url, slug, isApi) {
            if (busy) return;
            busy = true;
            if (isApi) {
                if (barWrap) barWrap.classList.add('is-active');
                if (blockLoader) {
                    blockLoader.classList.add('is-active');
                    void blockLoader.offsetWidth;
                }
            }
            if (slug === 'bkash-paystation' && !document.querySelector('link[rel="preconnect"][href="https://payment.bkash.com"]')) {
                var pc = document.createElement('link');
                pc.rel = 'preconnect';
                pc.href = 'https://payment.bkash.com';
                pc.crossOrigin = 'anonymous';
                document.head.appendChild(pc);
            }
            if (isApi && typeof requestAnimationFrame === 'function') {
                requestAnimationFrame(function () {
                    window.location.href = url;
                });
            } else {
                window.location.href = url;
            }
        };
    })();
    </script>
</body>
</html>
