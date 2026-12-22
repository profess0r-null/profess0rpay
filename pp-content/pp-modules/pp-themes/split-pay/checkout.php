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
    if ($_GET['lang'] !== '') {
        pp_set_lang($_GET['lang']);
        echo '<script>location.href = "?lang=";</script>';
        exit();
    }
}

if (isset($_GET['cancel'])) {
    include __DIR__ . '/../twenty-six/checkout.php';
    exit();
}

$pp_gateways_mfs    = pp_gateways('mfs', $data);
$pp_gateways_bank   = pp_gateways('bank', $data);
$pp_gateways_global = pp_gateways('global', $data);

if (($data['transaction']['currency'] ?? '') === 'USDT' || ($data['transaction']['currency'] ?? '') === 'USD') {
    $pp_gateways_mfs['status'] = false;
    $pp_gateways_bank['status'] = false;

    if (($data['transaction']['currency'] ?? '') === 'USDT' && !empty($pp_gateways_global['status']) && !empty($pp_gateways_global['gateway'])) {
        $filtered_crypto = [];
        $crypto_slugs = ['binance-personal', 'bybit-personal', 'nowpayments', 'oxapay'];
        foreach ($pp_gateways_global['gateway'] as $gw) {
            if (in_array($gw['slug'] ?? '', $crypto_slugs, true)) {
                $filtered_crypto[] = $gw;
            }
        }
        $pp_gateways_global['gateway'] = $filtered_crypto;
        if (empty($filtered_crypto)) {
            $pp_gateways_global['status'] = false;
        }
    }
}

if (isset($_POST['action-v2']) && $_POST['action-v2'] == 'force-pending-status') {
    global $db_prefix;
    $trxid = escape_string($_POST['trxid'] ?? '');
    $ref = $data['transaction']['ref'];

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

$all_gateways = [];
$has_mfs    = (!empty($pp_gateways_mfs['status']) && !empty($pp_gateways_mfs['gateway']));
$has_bank   = (!empty($pp_gateways_bank['status']) && !empty($pp_gateways_bank['gateway']));
$has_global = (!empty($pp_gateways_global['status']) && !empty($pp_gateways_global['gateway']));

$site_addr     = rtrim(pp_site_address(), '/');
$checkout_addr = pp_checkout_address();
$bkash_ver     = file_exists(__DIR__ . '/../../../../assets/images/bkash.png') ? filemtime(__DIR__ . '/../../../../assets/images/bkash.png') : time();

$collectGateways = function ($list, $cat) use (&$all_gateways, $site_addr, $bkash_ver) {
    if (empty($list) || !is_array($list)) return;
    foreach ($list as $gw) {
        $logo = $gw['logo'] ?? '';
        if (isset($gw['slug']) && strpos(strtolower($gw['slug']), 'bkash') !== false) {
            $logo = $site_addr . '/assets/images/bkash.png?v=' . $bkash_ver;
        }
        $gw['_logo'] = $logo;
        $gw['_cat']  = $cat;
        $gw['_label'] = !empty($gw['display']) ? $gw['display'] : (!empty($gw['name']) ? $gw['name'] : ucwords(str_replace('-', ' ', $gw['slug'] ?? 'Gateway')));
        $all_gateways[] = $gw;
    }
};
if ($has_mfs)    $collectGateways($pp_gateways_mfs['gateway'], 'mfs');
if ($has_bank)   $collectGateways($pp_gateways_bank['gateway'], 'bank');
if ($has_global) $collectGateways($pp_gateways_global['gateway'], 'global');

$currency = $data['transaction']['currency'] ?? 'BDT';
$fmtAmt = function ($v) {
    $n = money_round($v ?? 0, 2);
    return (floor($n) == $n) ? number_format($n, 0, '.', '') : number_format((float)$n, 2, '.', '');
};
$subtotal = (float)($data['transaction']['amount'] ?? 0);
$fee      = (float)($data['transaction']['processing_fee'] ?? 0);
$discount = (float)($data['transaction']['discount_amount'] ?? 0);
$total    = max(0, $subtotal + $fee - $discount);

$subtotalStr = $fmtAmt($subtotal) . ' ' . $currency;
$feeStr      = $fmtAmt($fee) . ' ' . $currency;
$discountStr = $fmtAmt($discount) . ' ' . $currency;
$totalStr    = $fmtAmt($total) . ' ' . $currency;

$brandName = trim((string)($data['brand']['name'] ?? ''));
if ($brandName === '' || strtolower($brandName) === 'default') {
    $brandName = $data['brand']['identifyName'] ?? 'Merchant';
}
$brandLogo = !empty($data['brand']['favicon']) ? $data['brand']['favicon'] : ($data['brand']['logo'] ?? '');
$txRef     = (string)($data['transaction']['ref'] ?? '');
$custName  = trim((string)($data['transaction']['customer']['name'] ?? ''));
$custEmail = trim((string)($data['transaction']['customer']['email'] ?? ''));
$custPhone = trim((string)($data['transaction']['customer']['mobile'] ?? ''));

$rawReturn = trim((string)($data['transaction']['raw_return_url'] ?? $data['transaction']['return_url'] ?? ''));
$hasReturn = ($rawReturn !== '' && $rawReturn !== '--');

$support = is_array($data['brand']['support'] ?? null)
    ? $data['brand']['support']
    : (json_decode($data['brand']['support'] ?? '[]', true) ?: []);

$supportedLangs = ['en' => 'English', 'bn' => 'বাংলা'];
if (!empty($_GET['lang']) && isset($supportedLangs[strtolower(trim((string)$_GET['lang']))])) {
    $curLangCode = strtolower(trim((string)$_GET['lang']));
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['pp_checkout_lang'] = $curLangCode;
} elseif (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['pp_checkout_lang']) && isset($supportedLangs[$_SESSION['pp_checkout_lang']])) {
    $curLangCode = $_SESSION['pp_checkout_lang'];
} else {
    $brandLang = strtolower(trim((string)($data['brand']['locale']['language'] ?? 'en')));
    $curLangCode = isset($supportedLangs[$brandLang]) ? $brandLang : 'en';
}
$curLangLabel = $supportedLangs[$curLangCode] ?? 'English';

$spLangMap = [
    'en' => [
        'payment_options'  => 'Payment Options',
        'all_options'      => 'All Options',
        'mfs'              => 'MFS',
        'bank'             => 'Bank',
        'global'           => 'Global / Crypto',
        'subtotal'         => 'Subtotal',
        'method'           => 'Method',
        'charge'           => 'Charge',
        'discount'         => 'Discount',
        'total'            => 'Total',
        'customer_details' => 'Customer Details',
        'name'             => 'Name',
        'email'            => 'Email',
        'phone'            => 'Phone',
        'order_details'    => 'Order Details',
        'support'          => 'Support',
        'pay_prefix'       => 'Pay ',
        'pay_suffix'       => '',
        'cancel_return'    => 'Cancel and return to merchant',
        'expires_prefix'   => 'Expires in ',
        'expires_suffix'   => '',
        'expired'          => 'Expired',
        'select_language'  => 'Select Language',
        'cancel_title'     => 'Cancel Payment?',
        'cancel_desc'      => 'Are you sure you want to cancel this payment and return to the merchant?',
        'go_back'          => 'Go Back',
        'yes_cancel'       => 'Yes, Cancel',
        'copied_trx'       => 'Transaction ID copied',
        'no_methods'       => 'No payment methods available right now.',
    ],
    'bn' => [
        'payment_options'  => 'পেমেন্ট পদ্ধতি',
        'all_options'      => 'সব পদ্ধতি',
        'mfs'              => 'মোবাইল ব্যাংকিং',
        'bank'             => 'ব্যাংক ট্রান্সফার',
        'global'           => 'গ্লোবাল / ক্রিপ্টো',
        'subtotal'         => 'মূল পরিমাণ',
        'method'           => 'পদ্ধতি',
        'charge'           => 'চার্জ',
        'discount'         => 'ডিসকাউন্ট',
        'total'            => 'মোট',
        'customer_details' => 'গ্রাহকের তথ্য',
        'name'             => 'নাম',
        'email'            => 'ইমেইল',
        'phone'            => 'ফোন',
        'order_details'    => 'অর্ডার ডিটেইলস',
        'support'          => 'সাপোর্ট',
        'pay_prefix'       => '',
        'pay_suffix'       => ' পেমেন্ট করুন',
        'cancel_return'    => 'বাতিল করে মার্চেন্টে ফিরে যান',
        'expires_prefix'   => '',
        'expires_suffix'   => ' পর মেয়াদ শেষ হবে',
        'expired'          => 'মেয়াদ শেষ',
        'select_language'  => 'ভাষা নির্বাচন করুন',
        'cancel_title'     => 'পেমেন্ট বাতিল করবেন?',
        'cancel_desc'      => 'আপনি কি নিশ্চিত যে এই পেমেন্ট বাতিল করে মার্চেন্টে ফিরে যেতে চান?',
        'go_back'          => 'ফিরে যান',
        'yes_cancel'       => 'হ্যাঁ, বাতিল করুন',
        'copied_trx'       => 'ট্রানজেকশন আইডি কপি হয়েছে',
        'no_methods'       => 'এই মুহূর্তে কোনো পেমেন্ট পদ্ধতি উপলব্ধ নেই।',
    ],
];
$T = $spLangMap[$curLangCode] ?? $spLangMap['en'];

$brandId = $data['transaction']['brand_id'] ?? ($data['brand']['id'] ?? '');
$expiryMin = intval(get_env('checkout_expiry_time', $brandId, '15'));
$remainingSec = 0;
$isExpired = false;
if ($expiryMin > 0 && !empty($data['transaction']['created_date'])) {
    try {
        $dtCreated = new DateTime($data['transaction']['created_date'], new DateTimeZone('UTC'));
        $expiresAt = $dtCreated->getTimestamp() + ($expiryMin * 60);
        $remainingSec = $expiresAt - time();
        if ($remainingSec <= 0) {
            $remainingSec = 0;
            $isExpired = true;
        }
    } catch (Exception $e) {
        $remainingSec = $expiryMin * 60;
    }
}

$accent = pp_theme_safe_color($data['options']['primary_color'] ?? ($data['options']['btn_color'] ?? ''), '#2563eb');
$btnText = pp_theme_safe_color($data['options']['text_color'] ?? ($data['options']['btn_text_color'] ?? ''), '#ffffff');
$seoTitle = trim((string)($data['options']['seo_title'] ?? ''));
$seoDesc  = trim((string)($data['options']['seo_description'] ?? ''));
$seoKey   = trim((string)($data['options']['seo_keywords'] ?? ''));
$hasBgImage = (!empty($data['options']['enable_bg_image']) && $data['options']['enable_bg_image'] === 'enabled' && !empty($data['options']['background_image']));
$bgImage = $hasBgImage ? pp_theme_safe_bg_url($data['options']['background_image']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php pp_browser_error_script('checkout'); ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php if ($seoTitle !== '' && $seoTitle !== '--'): ?>
        <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <meta name="title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
    <?php else: ?>
        <title><?= htmlspecialchars(($data['lang']['checkout'] ?? 'Checkout') . ' - ' . $brandName, ENT_QUOTES, 'UTF-8') ?></title>
    <?php endif; ?>
    <?php if ($seoDesc !== '' && $seoDesc !== '--'): ?>
        <meta name="description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
        <meta property="og:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if ($seoKey !== '' && $seoKey !== '--'): ?>
        <meta name="keywords" content="<?= htmlspecialchars($seoKey, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if (!empty($data['brand']['favicon'])): ?>
        <link rel="shortcut icon" href="<?= htmlspecialchars($data['brand']['favicon'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --sp-accent: <?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>;
            --sp-accent-text: <?= htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8') ?>;
            --sp-ink: #0f172a;
            --sp-muted: #64748b;
            --sp-subtle: #94a3b8;
            --sp-line: #e2e8f0;
            --sp-line-soft: #f1f5f9;
        }
        body {
            font-family: 'Inter', 'Hind Siliguri', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            <?php if ($hasBgImage): ?>
            background-image: url('<?= htmlspecialchars($bgImage, ENT_QUOTES, 'UTF-8') ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            <?php else: ?>
            background-color: #f1f5f9;
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.13) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.13) 1px, transparent 1px);
            background-size: 180px 180px;
            <?php endif; ?>
            color: var(--sp-ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
            -webkit-font-smoothing: antialiased;
        }

        .sp-card {
            width: 100%;
            max-width: 1180px;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04);
            display: grid;
            grid-template-columns: 450px 1fr;
            min-height: 700px;
            overflow: hidden;
        }

        /* LEFT SUMMARY PANEL */
        .sp-left {
            padding: 40px 38px 30px;
            border-right: 1px solid var(--sp-line-soft);
            display: flex;
            flex-direction: column;
            background: #ffffff;
        }
        .sp-merchant {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 28px;
        }
        .sp-merchant-left {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }
        .sp-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: contain;
            background: #f8fafc;
            border: 1px solid var(--sp-line-soft);
            padding: 4px;
            flex: none;
        }
        .sp-brand-name {
            font-size: 19px;
            font-weight: 600;
            color: var(--sp-ink);
            line-height: 1.25;
        }
        .sp-trx-id {
            font-size: 13px;
            color: var(--sp-subtle);
            margin-top: 3px;
            max-width: 220px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
        }
        .sp-trx-id:hover { color: var(--sp-accent); }
        .sp-expiry {
            font-size: 13px;
            color: var(--sp-muted);
            margin-top: 5px;
            font-variant-numeric: tabular-nums;
            font-weight: 500;
        }
        .sp-expiry.is-warn { color: #b45309; font-weight: 600; }
        .sp-expiry.is-danger { color: #dc2626; font-weight: 600; }
        .sp-top-amount {
            font-size: 20px;
            font-weight: 700;
            color: var(--sp-ink);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .sp-totals {
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding-bottom: 28px;
            margin-bottom: 26px;
            border-bottom: 1px solid var(--sp-line-soft);
        }
        .sp-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 16px;
            color: var(--sp-muted);
        }
        .sp-row .val {
            color: #334155;
            font-weight: 500;
            font-variant-numeric: tabular-nums;
        }
        .sp-row.total {
            padding-top: 14px;
            border-top: 1px solid var(--sp-line-soft);
            font-size: 17px;
            font-weight: 600;
            color: var(--sp-ink);
        }
        .sp-row.total .val {
            font-weight: 700;
            color: var(--sp-ink);
        }

        .sp-section-lbl {
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--sp-subtle);
            margin-bottom: 16px;
        }
        .sp-cust-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-bottom: 28px;
        }
        .sp-cust-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 14px;
            font-size: 15px;
        }
        .sp-cust-row .k { color: var(--sp-muted); flex: none; }
        .sp-cust-row .v {
            color: #1e293b;
            font-weight: 500;
            text-align: right;
            word-break: break-all;
            font-variant-numeric: tabular-nums;
        }

        .sp-left-foot {
            margin-top: auto;
            padding-top: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .sp-foot-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 0;
            background: transparent;
            font-family: inherit;
            font-size: 15px;
            font-weight: 500;
            color: var(--sp-muted);
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 8px;
            transition: background .15s, color .15s;
        }
        .sp-foot-btn:hover { background: #f8fafc; color: var(--sp-ink); }
        .sp-foot-btn.lang { color: var(--sp-accent); font-weight: 600; }
        .sp-foot-btn svg { width: 18px; height: 18px; flex: none; }

        /* RIGHT PAYMENT PANEL */
        .sp-right {
            padding: 40px 40px 30px;
            display: flex;
            flex-direction: column;
        }
        .sp-right-title {
            font-size: 21px;
            font-weight: 700;
            color: var(--sp-ink);
            margin-bottom: 20px;
        }

        .sp-cats {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .sp-cat-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            padding: 0 15px;
            border-radius: 11px;
            border: 1px solid var(--sp-line);
            background: #ffffff;
            color: #475569;
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: border-color .15s, background .15s, color .15s, box-shadow .15s;
        }
        .sp-cat-btn:hover { border-color: #cbd5e1; color: var(--sp-ink); }
        .sp-cat-btn.active {
            background: #eff6ff;
            border-color: #93c5fd;
            color: var(--sp-accent);
        }
        .sp-cat-btn svg { width: 20px; height: 20px; flex: none; }

        .sp-gw-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            grid-auto-rows: max-content;
            align-content: start;
            gap: 14px;
            margin-bottom: 20px;
            max-height: 455px;
            overflow-y: auto;
            padding: 2px 2px 6px;
            scrollbar-width: thin;
        }
        .sp-gw-card {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid #e9eef5;
            border-radius: 12px;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: space-between;
            cursor: pointer;
            text-align: center;
            transition: border-color .15s, box-shadow .15s, background .15s, transform .15s;
        }
        .sp-gw-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
            transform: translateY(-1px);
        }
        .sp-gw-card.selected {
            border-color: var(--sp-accent);
            background: #f8fbff;
            box-shadow: inset 0 0 0 1px var(--sp-accent), 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        .sp-gw-logo-wrap {
            height: 74px;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sp-gw-card img {
            max-width: 144px;
            max-height: 56px;
            object-fit: contain;
            display: block;
        }
        .sp-gw-name {
            width: 100%;
            border-top: 1px solid #eef2f6;
            padding: 9px 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: #333333;
            line-height: 1.3;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: break-word;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex: 1;
            box-sizing: border-box;
        }
        .sp-gw-card.selected .sp-gw-name {
            border-top-color: #dbeafe;
            color: #1d4ed8;
            font-weight: 600;
        }
        .sp-gw-card .sp-gw-check {
            position: absolute;
            top: 7px;
            left: 7px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--sp-accent);
            color: #fff;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }
        .sp-gw-card.selected .sp-gw-check { display: none; }
        .sp-gw-badges {
            position: absolute;
            top: 0;
            right: 0;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            overflow: hidden;
            border-radius: 0 12px 0 9px;
            pointer-events: none;
        }
        .sp-gw-badge {
            padding: 2.5px 7px;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
        }
        .sp-gw-badge.is-discount {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
        }
        .sp-gw-badge.is-fee {
            background: #fff7ed;
            color: #c2410c;
            border-left: 1px solid #fed7aa;
            border-bottom: 1px solid #fed7aa;
        }
        .sp-empty-gw {
            grid-column: 1 / -1;
            text-align: center;
            padding: 36px 16px;
            color: var(--sp-muted);
            font-size: 14px;
            border: 1px dashed var(--sp-line);
            border-radius: 12px;
        }

        .sp-pay-btn {
            width: 100%;
            height: 54px;
            border: 0;
            border-radius: 13px;
            background: #e2e8f0;
            color: #475569;
            font-family: inherit;
            font-size: 16.5px;
            font-weight: 600;
            cursor: not-allowed;
            transition: background .18s, color .18s, box-shadow .18s;
            font-variant-numeric: tabular-nums;
        }
        .sp-pay-btn.ready {
            background: var(--sp-accent);
            color: var(--sp-accent-text);
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
        }
        .sp-pay-btn.ready:hover { filter: brightness(0.95); }

        .sp-cancel-link {
            display: inline-block;
            margin: 15px auto 0;
            background: none;
            border: 0;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--sp-muted);
            text-decoration: underline;
            text-underline-offset: 3px;
            cursor: pointer;
        }
        .sp-cancel-link:hover { color: #dc2626; }

        /* Modals */
        .sp-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(3px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sp-overlay.open { display: flex; }
        .sp-modal {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 24px 55px rgba(15, 23, 42, 0.22);
        }
        .sp-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .sp-modal-head h3 { font-size: 16.5px; font-weight: 700; color: var(--sp-ink); }
        .sp-modal-close {
            width: 30px; height: 30px; border-radius: 8px; border: 0;
            background: transparent; color: var(--sp-muted); cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .sp-modal-close:hover { background: #f1f5f9; color: var(--sp-ink); }
        .sp-support-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 14px; border-radius: 10px; text-decoration: none;
            margin-bottom: 8px; font-size: 13.5px; font-weight: 600;
            transition: transform .15s;
        }
        .sp-support-item:hover { transform: translateY(-1px); }
        .sp-support-item.wa { background: #ecfdf5; color: #047857; }
        .sp-support-item.tg { background: #eff6ff; color: #1d4ed8; }
        .sp-support-item.em { background: #fffbeb; color: #b45309; }
        .sp-support-item small { display: block; font-size: 12px; font-weight: 400; opacity: .8; }
        .sp-faq-sec { margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0; }
        .sp-faq-heading { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #64748b; margin-bottom: 8px; }
        .sp-faq-list { display: flex; flex-direction: column; gap: 6px; max-height: 220px; overflow-y: auto; }
        .sp-faq-item { border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; overflow: hidden; }
        .sp-faq-item summary { list-style: none; cursor: pointer; padding: 9px 12px; font-size: 13px; font-weight: 600; color: #0f172a; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .sp-faq-item summary::-webkit-details-marker { display: none; }
        .sp-faq-item summary::after { content: '+'; font-size: 15px; font-weight: 600; color: #64748b; flex-shrink: 0; }
        .sp-faq-item[open] summary::after { content: '−'; color: #2563eb; }
        .sp-faq-body { padding: 0 12px 10px; font-size: 12.5px; color: #475569; line-height: 1.55; }
        [data-bs-theme="dark"] .sp-faq-sec { border-top-color: #27272a; }
        [data-bs-theme="dark"] .sp-faq-item { background: #18181b; border-color: #27272a; }
        [data-bs-theme="dark"] .sp-faq-item summary { color: #f4f4f5; }
        [data-bs-theme="dark"] .sp-faq-body { color: #a1a1aa; }
        .sp-lang-item {
            width: 100%; display: flex; align-items: center; justify-content: space-between;
            padding: 11px 14px; border-radius: 9px; border: 1px solid var(--sp-line-soft);
            background: #fff; font-family: inherit; font-size: 14px; font-weight: 500;
            color: var(--sp-ink); cursor: pointer; margin-bottom: 8px;
        }
        .sp-lang-item:hover { background: #f8fafc; border-color: #cbd5e1; }
        .sp-lang-item.active { background: #eff6ff; border-color: #93c5fd; color: var(--sp-accent); font-weight: 600; }
        .sp-modal-actions { display: flex; gap: 10px; margin-top: 20px; }
        .sp-modal-actions button {
            flex: 1; height: 42px; border-radius: 9px; border: 0;
            font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer;
        }
        .sp-btn-muted { background: #f1f5f9; color: #475569; }
        .sp-btn-danger { background: #dc2626; color: #fff; }
        .sp-btn-primary { background: var(--sp-accent); color: #fff; }

        .sp-toast {
            position: fixed;
            bottom: 22px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: #0f172a;
            color: #fff;
            padding: 9px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 500;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s, transform .2s;
            z-index: 10001;
        }
        .sp-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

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

        .sp-mob-details-toggle {
            display: none;
        }
        .sp-left-collapsible {
            display: block;
        }

        @media (max-width: 767px) {
            body { padding: 10px; align-items: flex-start; background-image: none; background-color: #f8fafc; }
            .sp-card { grid-template-columns: 1fr; min-height: auto; border-radius: 16px; box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06); }
            .sp-left { border-right: 0; border-bottom: 1px solid var(--sp-line-soft); padding: 16px 16px 12px; background: #fafcff; }
            .sp-merchant { margin-bottom: 12px; align-items: center; }
            .sp-logo { width: 38px; height: 38px; }
            .sp-brand-name { font-size: 15px; }
            .sp-trx-id { display: none; }
            .sp-top-amount { font-size: 17px; white-space: nowrap; }
            .sp-left-collapsible { display: none; padding-top: 12px; margin-top: 10px; border-top: 1px dashed var(--sp-line); }
            .sp-left.is-expanded .sp-left-collapsible { display: block; }
            .sp-left-foot { margin-top: 0; padding-top: 10px; border-top: 1px solid var(--sp-line-soft); gap: 8px; }
            .sp-mob-details-toggle {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                border: 1px solid var(--sp-line);
                background: #ffffff;
                color: var(--sp-ink);
                border-radius: 8px;
                padding: 5px 10px;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                margin-right: auto;
            }
            .sp-mob-details-toggle svg { width: 13px; height: 13px; transition: transform .18s ease; }
            .sp-left.is-expanded .sp-mob-details-toggle svg { transform: rotate(180deg); }
            .sp-foot-btn { font-size: 12px; padding: 5px 8px; }
            .sp-right { padding: 16px 16px 18px; }
            .sp-right-title { font-size: 16px; margin-bottom: 12px; }
            .sp-cats { gap: 8px; margin-bottom: 16px; }
            .sp-cat-btn { height: 42px; padding: 0 14px; font-size: 14px; gap: 7px; border-radius: 11px; }
            .sp-cat-btn svg { width: 19px; height: 19px; }
            .sp-gw-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .sp-gw-card { padding: 0; min-height: 0; border-radius: 12px; }
            .sp-gw-logo-wrap { height: 64px; padding: 6px 8px; }
            .sp-gw-card img { max-width: 120px; max-height: 48px; }
            .sp-gw-name { font-size: 12.5px; padding: 8px 6px; }
            .sp-pay-btn { height: 48px; font-size: 15px; }
        }
    </style>
</head>
<body>
    <div class="sp-card">

        <div class="sp-left" id="sp-left-panel">
            <div class="sp-merchant">
                <div class="sp-merchant-left">
                    <?php if ($brandLogo !== ''): ?>
                        <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>" class="sp-logo">
                    <?php else: ?>
                        <div class="sp-logo" style="display:flex;align-items:center;justify-content:center;font-weight:700;color:#2563eb;"><?= htmlspecialchars(strtoupper(substr($brandName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <div style="min-width:0;">
                        <div class="sp-brand-name"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="sp-trx-id" id="sp-copy-trx" title="Click to copy Transaction ID" style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">
                            <span>Trx ID: <?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;opacity:0.75;"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                        </div>
                        <?php if ($expiryMin > 0): ?>
                            <div class="sp-expiry <?= $isExpired ? 'is-danger' : ($remainingSec <= 60 ? 'is-danger' : ($remainingSec <= 120 ? 'is-warn' : '')) ?>" id="sp-expiry" style="display:inline-flex;align-items:center;gap:4px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                                <span id="sp-expiry-text"><?= $isExpired ? htmlspecialchars($T['expired'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($T['expires_prefix'] . floor($remainingSec / 60) . 'm ' . ($remainingSec % 60) . 's' . $T['expires_suffix'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sp-top-amount" id="sp-top-amount"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="sp-left-collapsible">
            <div class="sp-totals">
                <div class="sp-row">
                    <span><?= htmlspecialchars($T['subtotal'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="val"><?= htmlspecialchars($subtotalStr, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="sp-row" id="sp-method-row" style="display:none;">
                    <span><?= htmlspecialchars($T['method'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="val" id="sp-method-val" style="color:var(--sp-accent);">—</span>
                </div>
                <div class="sp-row" id="sp-fee-row" style="<?= $fee > 0 ? '' : 'display:none;' ?>">
                    <span><?= htmlspecialchars($T['charge'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="val" id="sp-fee-val" style="color:#c2410c;">+<?= htmlspecialchars($feeStr, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="sp-row" id="sp-disc-row" style="<?= $discount > 0 ? '' : 'display:none;' ?>">
                    <span><?= htmlspecialchars($T['discount'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="val" id="sp-disc-val" style="color:#16a34a;">-<?= htmlspecialchars($discountStr, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="sp-row total">
                    <span><?= htmlspecialchars($T['total'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="val" id="sp-total-val"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <div class="sp-section-lbl"><?= htmlspecialchars($T['customer_details'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="sp-cust-list">
                <div class="sp-cust-row">
                    <span class="k"><?= htmlspecialchars($T['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="v"><?= $custName !== '' ? htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') : '—' ?></span>
                </div>
                <div class="sp-cust-row">
                    <span class="k"><?= htmlspecialchars($T['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="v"><?= $custEmail !== '' ? htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8') : '—' ?></span>
                </div>
                <div class="sp-cust-row">
                    <span class="k"><?= htmlspecialchars($T['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="v"><?= $custPhone !== '' ? htmlspecialchars($custPhone, ENT_QUOTES, 'UTF-8') : '—' ?></span>
                </div>
            </div>
            </div>

            <div class="sp-left-foot">
                <button type="button" class="sp-mob-details-toggle" id="sp-mob-details-btn" onclick="document.getElementById('sp-left-panel').classList.toggle('is-expanded')">
                    <span><?= htmlspecialchars($T['order_details'], ENT_QUOTES, 'UTF-8') ?></span>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7.5L10 12.5L15 7.5"/></svg>
                </button>
                <button type="button" class="sp-foot-btn" id="sp-open-support">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>
                    <span><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <button type="button" class="sp-foot-btn lang" id="sp-open-lang" onclick="window.location.replace('?lang=<?= ($curLangCode === 'bn') ? 'en' : 'bn' ?>')" title="<?= ($curLangCode === 'bn') ? 'Switch to English' : 'বাংলায় দেখুন' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18M12.5 3a17 17 0 0 1 0 18"/></svg>
                    <span><?= htmlspecialchars($curLangLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>
        </div>

        <div class="sp-right">
            <h2 class="sp-right-title"><?= htmlspecialchars($T['payment_options'], ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="sp-cats" role="tablist" aria-label="Payment categories">
                <button type="button" class="sp-cat-btn active" data-cat="all" role="tab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.14"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.14"/><rect x="3" y="14" width="7" height="7" rx="2"/></svg>
                    <span><?= htmlspecialchars($T['all_options'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <?php if ($has_mfs): ?>
                <button type="button" class="sp-cat-btn" data-cat="mfs" role="tab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2.5" fill="currentColor" fill-opacity="0.12"/><path d="M10 5h4"/><circle cx="12" cy="18" r="1" fill="currentColor" stroke="none"/></svg>
                    <span><?= htmlspecialchars($T['mfs'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <?php endif; ?>
                <?php if ($has_bank): ?>
                <button type="button" class="sp-cat-btn" data-cat="bank" role="tab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18L12 3 3 10Z" fill="currentColor" fill-opacity="0.14"/><path d="M6 10v8M10 10v8M14 10v8M18 10v8"/><path d="M4 18h16"/><path d="M2 21h20"/></svg>
                    <span><?= htmlspecialchars($T['bank'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <?php endif; ?>
                <?php if ($has_global): ?>
                <button type="button" class="sp-cat-btn" data-cat="global" role="tab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5" fill="currentColor" fill-opacity="0.12"/><path d="M12 2.5a14.5 14.5 0 0 1 0 19 14.5 14.5 0 0 1 0-19"/><path d="M2.5 12h19"/></svg>
                    <span><?= htmlspecialchars($T['global'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <?php endif; ?>
            </div>

            <div class="sp-gw-grid" id="sp-gw-grid">
                <?php if (empty($all_gateways)): ?>
                    <div class="sp-empty-gw">No payment methods available right now.</div>
                <?php else: ?>
                    <?php foreach ($all_gateways as $gw):
                        $fixD = (float)($gw['fixed_discount'] ?? 0);
                        $pctD = (float)($gw['percentage_discount'] ?? 0);
                        $fixC = (float)($gw['fixed_charge'] ?? 0);
                        $pctC = (float)($gw['percentage_charge'] ?? 0);
                        $gCur = strtoupper(trim((string)($gw['currency'] ?? $currency)));
                        $gSym = ($gCur === 'BDT') ? '৳' : (($gCur === 'USD' || $gCur === 'USDT') ? '$' : ($gCur . ' '));
                        $dParts = [];
                        if ($pctD > 0) $dParts[] = rtrim(rtrim(number_format($pctD, 2, '.', ''), '0'), '.') . '%';
                        if ($fixD > 0) $dParts[] = $gSym . rtrim(rtrim(number_format($fixD, 2, '.', ''), '0'), '.');
                        $cParts = [];
                        if ($pctC > 0) $cParts[] = rtrim(rtrim(number_format($pctC, 2, '.', ''), '0'), '.') . '%';
                        if ($fixC > 0) $cParts[] = $gSym . rtrim(rtrim(number_format($fixC, 2, '.', ''), '0'), '.');
                    ?>
                        <div class="sp-gw-card"
                             data-cat="<?= htmlspecialchars($gw['_cat'], ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-id="<?= htmlspecialchars($gw['gateway_id'], ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-slug="<?= htmlspecialchars((string)($gw['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-api="<?= (strtolower(trim((string)($gw['gateway_type'] ?? ''))) === 'api') ? '1' : '0' ?>"
                             data-gw-name="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>"
                             data-fix-disc="<?= htmlspecialchars((string)$fixD, ENT_QUOTES, 'UTF-8') ?>"
                             data-pct-disc="<?= htmlspecialchars((string)$pctD, ENT_QUOTES, 'UTF-8') ?>"
                             data-fix-chg="<?= htmlspecialchars((string)$fixC, ENT_QUOTES, 'UTF-8') ?>"
                             data-pct-chg="<?= htmlspecialchars((string)$pctC, ENT_QUOTES, 'UTF-8') ?>">
                            <span class="sp-gw-check" aria-hidden="true">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <?php if (!empty($dParts) || !empty($cParts)): ?>
                            <div class="sp-gw-badges">
                                <?php if (!empty($dParts)): ?><span class="sp-gw-badge is-discount">-<?= htmlspecialchars(implode(' ', $dParts), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                <?php if (!empty($cParts)): ?><span class="sp-gw-badge is-fee">+<?= htmlspecialchars(implode(' +', $cParts), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <div class="sp-gw-logo-wrap">
                                <img src="<?= htmlspecialchars($gw['_logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <span class="sp-gw-name"><?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <button type="button" class="sp-pay-btn" id="sp-pay-btn" disabled><?= htmlspecialchars($T['pay_prefix'] . $totalStr . $T['pay_suffix'], ENT_QUOTES, 'UTF-8') ?></button>

            <button type="button" class="sp-cancel-link" id="sp-open-cancel"><?= htmlspecialchars($T['cancel_return'], ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>

    <div class="sp-overlay" id="sp-support-modal">
        <div class="sp-modal">
            <div class="sp-modal-head">
                <h3>Contact Support</h3>
                <button type="button" class="sp-modal-close" data-close="sp-support-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($support['whatsapp']) && $support['whatsapp'] !== '--'): ?>
                <a class="sp-support-item wa" target="_blank" rel="noopener" href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $support['whatsapp']), ENT_QUOTES, 'UTF-8') ?>?text=<?= rawurlencode('Hello, I need help with payment ' . $txRef) ?>">
                    <div>WhatsApp<small><?= htmlspecialchars($support['whatsapp'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['telegram']) && $support['telegram'] !== '--' && $support['telegram'] !== 'https://t.me/--'): ?>
                <a class="sp-support-item tg" target="_blank" rel="noopener" href="<?= htmlspecialchars($support['telegram'], ENT_QUOTES, 'UTF-8') ?>">
                    <div>Telegram<small><?= htmlspecialchars(str_replace('https://t.me/', '@', $support['telegram']), ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['email']) && $support['email'] !== '--'): ?>
                <a class="sp-support-item em" href="mailto:<?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Payment Help - ' . $txRef) ?>">
                    <div>Email<small><?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php
                $spBrandFaqs = [];
                if (!empty($brandId) && function_exists('getData')) {
                    global $db_prefix;
                    $faqRes = json_decode(getData($db_prefix . 'faq', 'WHERE brand_id = :bid AND status = :st ORDER BY id ASC', '* FROM', [':bid' => $brandId, ':st' => 'active']), true);
                    if (!empty($faqRes['status']) && !empty($faqRes['response']) && is_array($faqRes['response'])) {
                        $spBrandFaqs = $faqRes['response'];
                    }
                }
            ?>
            <?php if (!empty($spBrandFaqs)): ?>
                <div class="sp-faq-sec">
                    <div class="sp-faq-heading"><?= ($curLangCode === 'bn') ? 'সাধারণ প্রশ্নোত্তর (FAQ)' : 'Frequently Asked Questions' ?></div>
                    <div class="sp-faq-list">
                        <?php foreach ($spBrandFaqs as $fq): ?>
                            <details class="sp-faq-item">
                                <summary><?= htmlspecialchars((string)($fq['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></summary>
                                <div class="sp-faq-body"><?= nl2br(htmlspecialchars((string)($fq['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <p style="font-size:12px;color:#64748b;margin-top:10px;text-align:center;">Reference: <strong><?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></strong></p>
        </div>
    </div>

    <div class="sp-overlay" id="sp-lang-modal">
        <div class="sp-modal">
            <div class="sp-modal-head">
                <h3><?= htmlspecialchars($T['select_language'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="sp-modal-close" data-close="sp-lang-modal" aria-label="Close">✕</button>
            </div>
            <?php foreach ($supportedLangs as $code => $label): ?>
                <button type="button" class="sp-lang-item <?= ($code === $curLangCode) ? 'active' : '' ?>" onclick="location.href='?lang=<?= urlencode($code) ?>'">
                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($code === $curLangCode): ?><span>✓</span><?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="sp-overlay" id="sp-cancel-modal">
        <div class="sp-modal" style="text-align:center;">
            <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;"><?= htmlspecialchars($T['cancel_title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p style="font-size:13.5px;color:#64748b;line-height:1.55;"><?= htmlspecialchars($T['cancel_desc'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="sp-modal-actions">
                <button type="button" class="sp-btn-muted" data-close="sp-cancel-modal"><?= htmlspecialchars($T['go_back'], ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="sp-btn-danger" onclick="location.href='?cancel'"><?= htmlspecialchars($T['yes_cancel'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>

    <?php if ($expiryMin > 0): ?>
    <div class="sp-overlay <?= $isExpired ? 'open' : '' ?>" id="sp-expired-modal">
        <div class="sp-modal" style="text-align:center;">
            <div style="width:54px;height:54px;border-radius:50%;background:#fee2e2;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </div>
            <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;">Session Expired</h3>
            <p style="font-size:13.5px;color:#64748b;line-height:1.55;">This checkout session has expired after <?= (int)$expiryMin ?> minute<?= $expiryMin === 1 ? '' : 's' ?>. Please start a new payment.</p>
            <?php
                $sp_expired_return = '';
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
                        $sp_expired_return = $candUrl;
                        break;
                    }
                }
                if ($sp_expired_return === '') {
                    $sp_expired_return = rtrim((string)pp_site_address(), '/') . '/';
                }
            ?>
            <div class="sp-modal-actions">
                <button type="button" class="sp-btn-primary" onclick="window.location.replace(<?= htmlspecialchars(json_encode($sp_expired_return), ENT_QUOTES, 'UTF-8') ?>)">Return to Merchant</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="sp-toast" id="sp-toast">Copied!</div>
    <div id="pp-block-loader" aria-hidden="true" role="status"><div class="pp-wc-spinner"></div></div>

    <script>
    (function () {
        var CHECKOUT_URL = <?= json_encode($checkout_addr, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var TX_REF = <?= json_encode($txRef, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var selectedGw = '';
        var selectedGwSlug = '';
        var selectedGwApi = false;
        var navBusy = false;
        var blockLoader = document.getElementById('pp-block-loader');

        window.addEventListener('pageshow', function (e) {
            if (e.persisted || navBusy) {
                navBusy = false;
                if (blockLoader) blockLoader.classList.remove('is-active');
            }
        });

        function navigateToGateway(gwId, gwSlug, isApi) {
            if (!gwId || navBusy) return;
            navBusy = true;
            var url = CHECKOUT_URL + '?gateway=' + encodeURIComponent(gwId);
            if (isApi && blockLoader) {
                blockLoader.classList.add('is-active');
                void blockLoader.offsetWidth;
            }
            if (gwSlug === 'bkash-paystation' && !document.querySelector('link[rel="preconnect"][href="https://payment.bkash.com"]')) {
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
        }

        function showToast(msg) {
            var el = document.getElementById('sp-toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.add('show');
            setTimeout(function () { el.classList.remove('show'); }, 1800);
        }

        // Copy Trx ID
        var copyTrx = document.getElementById('sp-copy-trx');
        if (copyTrx) {
            copyTrx.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(TX_REF);
                }
                showToast('Transaction ID copied');
            });
        }

        // Category filter
        document.querySelectorAll('.sp-cat-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cat = this.getAttribute('data-cat');
                document.querySelectorAll('.sp-cat-btn').forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                document.querySelectorAll('.sp-gw-card').forEach(function (card) {
                    card.style.display = (cat === 'all' || card.getAttribute('data-cat') === cat) ? 'flex' : 'none';
                });
            });
        });

        // Select gateway + live update order summary
        var PAY_PREFIX = <?= json_encode($T['pay_prefix']) ?>;
        var PAY_SUFFIX = <?= json_encode($T['pay_suffix']) ?>;
        var EXP_PREFIX = <?= json_encode($T['expires_prefix']) ?>;
        var EXP_SUFFIX = <?= json_encode($T['expires_suffix']) ?>;
        var EXP_DONE   = <?= json_encode($T['expired']) ?>;
        var BASE_SUBTOTAL = <?= json_encode($subtotal) ?>;
        var BASE_CURRENCY = <?= json_encode($currency) ?>;
        var payBtn = document.getElementById('sp-pay-btn');
        var topAmtEl = document.getElementById('sp-top-amount');
        var totalValEl = document.getElementById('sp-total-val');
        var feeRow = document.getElementById('sp-fee-row');
        var feeValEl = document.getElementById('sp-fee-val');
        var discRow = document.getElementById('sp-disc-row');
        var discValEl = document.getElementById('sp-disc-val');
        var methodRow = document.getElementById('sp-method-row');
        var methodValEl = document.getElementById('sp-method-val');

        function fmtMoney(n) {
            var v = Math.max(0, Math.round(n * 100) / 100);
            return (Math.floor(v) === v ? String(v) : v.toFixed(2)) + ' ' + BASE_CURRENCY;
        }

        document.querySelectorAll('.sp-gw-card').forEach(function (card) {
            card.addEventListener('click', function () {
                document.querySelectorAll('.sp-gw-card').forEach(function (c) { c.classList.remove('selected'); });
                this.classList.add('selected');
                selectedGw = this.getAttribute('data-gw-id') || '';
                selectedGwSlug = this.getAttribute('data-gw-slug') || '';
                selectedGwApi = this.getAttribute('data-gw-api') === '1';

                var fixD = parseFloat(this.getAttribute('data-fix-disc') || '0') || 0;
                var pctD = parseFloat(this.getAttribute('data-pct-disc') || '0') || 0;
                var fixC = parseFloat(this.getAttribute('data-fix-chg') || '0') || 0;
                var pctC = parseFloat(this.getAttribute('data-pct-chg') || '0') || 0;
                var gwName = this.getAttribute('data-gw-name') || '';

                var calcDisc = fixD + (BASE_SUBTOTAL * pctD / 100);
                var calcChg  = fixC + (BASE_SUBTOTAL * pctC / 100);
                var calcTotal = Math.max(0, BASE_SUBTOTAL - calcDisc + calcChg);
                if (String(BASE_CURRENCY || '').toUpperCase() === 'BDT' && calcTotal > 0) {
                    var rounded2 = Math.round(calcTotal * 100) / 100;
                    var wholeBdt = Math.ceil(rounded2);
                    var delta = Math.round((wholeBdt - rounded2) * 100) / 100;
                    if (delta > 0) {
                        if (calcDisc > 0 && calcChg <= 0) {
                            if (calcDisc >= delta) { calcDisc -= delta; }
                            else { calcChg += (delta - calcDisc); calcDisc = 0; }
                        } else {
                            calcChg += delta;
                        }
                    }
                    calcTotal = wholeBdt;
                }
                var totalLabel = fmtMoney(calcTotal);

                if (methodRow && methodValEl && gwName) {
                    methodRow.style.display = '';
                    methodValEl.textContent = gwName;
                }
                if (feeRow && feeValEl) {
                    feeRow.style.display = calcChg > 0 ? '' : 'none';
                    feeValEl.textContent = '+' + fmtMoney(calcChg);
                }
                if (discRow && discValEl) {
                    discRow.style.display = calcDisc > 0 ? '' : 'none';
                    discValEl.textContent = '-' + fmtMoney(calcDisc);
                }
                if (topAmtEl) topAmtEl.textContent = totalLabel;
                if (totalValEl) totalValEl.textContent = totalLabel;
                if (payBtn && selectedGw) {
                    payBtn.disabled = false;
                    payBtn.classList.add('ready');
                    payBtn.textContent = PAY_PREFIX + totalLabel + PAY_SUFFIX;
                }
            });
            card.addEventListener('dblclick', function () {
                var gw = this.getAttribute('data-gw-id');
                var slug = this.getAttribute('data-gw-slug') || '';
                var isApi = this.getAttribute('data-gw-api') === '1';
                if (gw) navigateToGateway(gw, slug, isApi);
            });
        });

        if (payBtn) {
            payBtn.addEventListener('click', function () {
                if (!selectedGw) return;
                navigateToGateway(selectedGw, selectedGwSlug, selectedGwApi);
            });
        }

        // Modals
        function bindOpen(btnId, modalId) {
            var b = document.getElementById(btnId);
            var m = document.getElementById(modalId);
            if (b && m) b.addEventListener('click', function () { m.classList.add('open'); });
        }
        bindOpen('sp-open-support', 'sp-support-modal');
        bindOpen('sp-open-cancel', 'sp-cancel-modal');

        document.querySelectorAll('[data-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var m = document.getElementById(this.getAttribute('data-close'));
                if (m) m.classList.remove('open');
            });
        });
        document.querySelectorAll('.sp-overlay').forEach(function (ov) {
            ov.addEventListener('click', function (e) {
                if (e.target === ov && ov.id !== 'sp-expired-modal') ov.classList.remove('open');
            });
        });

        // Expiry Timer
        <?php if ($expiryMin > 0): ?>
        var remaining = <?= (int)$remainingSec ?>;
        var expEl = document.getElementById('sp-expiry');
        var expTextEl = document.getElementById('sp-expiry-text');
        var expModal = document.getElementById('sp-expired-modal');
        function renderExp() {
            if (remaining <= 0) {
                if (expTextEl) expTextEl.textContent = EXP_DONE;
                if (expEl) expEl.className = 'sp-expiry is-danger';
                if (expModal) expModal.classList.add('open');
                return false;
            }
            var h = Math.floor(remaining / 3600);
            var m = Math.floor((remaining % 3600) / 60);
            var s = remaining % 60;
            var txt = h > 0 ? (h + 'h ' + m + 'm ' + s + 's') : (m + 'm ' + s + 's');
            if (expTextEl) expTextEl.textContent = EXP_PREFIX + txt + EXP_SUFFIX;
            if (expEl) {
                expEl.classList.toggle('is-warn', remaining <= 120 && remaining > 60);
                expEl.classList.toggle('is-danger', remaining <= 60);
            }
            return true;
        }
        if (renderExp()) {
            var timer = setInterval(function () {
                remaining--;
                if (!renderExp()) clearInterval(timer);
            }, 1000);
        }
        <?php endif; ?>
    })();
    </script>
</body>
</html>
