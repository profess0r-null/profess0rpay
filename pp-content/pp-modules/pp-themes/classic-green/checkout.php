<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

if (!function_exists('pp_theme_safe_color')) {
    function pp_theme_safe_color($value, $default = '#006B4F') {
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

$offer_gateways = [];
foreach ($all_gateways as $gw) {
    $fd = (float)($gw['fixed_discount'] ?? 0);
    $pd = (float)($gw['percentage_discount'] ?? 0);
    if ($fd > 0 || $pd > 0) {
        $offer_gateways[] = $gw;
    }
}

$currency = strtoupper(trim((string)($data['transaction']['currency'] ?? 'BDT')));
$fmtAmt = function ($v) use ($currency) {
    $n = max(0, (float)money_round($v ?? 0, 2));
    return $currency . ' ' . number_format($n, 2, '.', '');
};

$subtotal = (float)($data['transaction']['amount'] ?? 0);
$fee      = (float)($data['transaction']['processing_fee'] ?? 0);
$discount = (float)($data['transaction']['discount_amount'] ?? 0);
$total    = max(0, $subtotal + $fee - $discount);

$subtotalStr = $fmtAmt($subtotal);
$feeStr      = $fmtAmt($fee);
$discountStr = $fmtAmt($discount);
$totalStr    = $fmtAmt($total);

$brandName = trim((string)($data['brand']['name'] ?? ''));
if ($brandName === '' || strtolower($brandName) === 'default') {
    $brandName = $data['brand']['identifyName'] ?? 'Merchant';
}
$brandLogo = !empty($data['brand']['favicon']) ? $data['brand']['favicon'] : ($data['brand']['logo'] ?? '');
$txRef     = (string)($data['transaction']['ref'] ?? '');
$custName  = trim((string)($data['transaction']['customer']['name'] ?? ''));
$custEmail = trim((string)($data['transaction']['customer']['email'] ?? ''));
$custPhone = trim((string)($data['transaction']['customer']['mobile'] ?? ''));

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

$cgLangMap = [
    'en' => [
        'support'        => 'Support',
        'faq'            => 'FAQ',
        'offers'         => 'Offers',
        'details'        => 'Details',
        'all'            => 'ALL',
        'mfs'            => 'WALLET',
        'bank'           => 'INTERNET BANK',
        'global'         => 'GLOBAL',
        'pay_prefix'     => 'PAY ',
        'pay_suffix'     => '',
        'terms_before'   => 'By clicking this pay button you agree our terms and conditions which is limited to facilitating your payment to the merchant mentioned above ',
        'terms_link'     => 'Terms of Service',
        'terms_end'      => ' .',
        'verified_by'    => 'Verified by',
        'order_details'  => 'Order Details',
        'subtotal'       => 'Subtotal',
        'charge'         => 'Processing Fee',
        'discount'       => 'Discount',
        'total'          => 'Total',
        'customer'       => 'Customer Details',
        'name'           => 'Name',
        'email'          => 'Email',
        'phone'          => 'Phone',
        'no_offers'      => 'No offers available for this transaction.',
        'faq_title'      => 'Frequently Asked Questions',
        'no_faq'         => 'No FAQs available right now.',
        'cancel_title'   => 'Cancel Payment?',
        'cancel_desc'    => 'Are you sure you want to cancel this payment and return to the merchant?',
        'go_back'        => 'Go Back',
        'yes_cancel'     => 'Yes, Cancel',
        'copied_trx'     => 'Transaction ID copied',
        'no_methods'     => 'No payment methods available right now.',
        'expired_title'  => 'Session Expired',
        'return_merchant'=> 'Return to Merchant',
        'select_hint'    => 'Select a payment method to continue',
        'off_label'      => 'OFF',
    ],
    'bn' => [
        'support'        => 'সাপোর্ট',
        'faq'            => 'তথ্যাদি',
        'offers'         => 'অফার',
        'details'        => 'বিস্তারিত',
        'all'            => 'সব পদ্ধতি',
        'mfs'            => 'ওয়ালেট',
        'bank'           => 'ইন্টারনেট ব্যাংক',
        'global'         => 'গ্লোবাল',
        'pay_prefix'     => 'পেমেন্ট ',
        'pay_suffix'     => '',
        'terms_before'   => 'এই পে বোতামটি ক্লিক করার মাধ্যমে, আপনি আমাদের শর্তাবলীতে সম্মতি প্রদান করছেন, যা উপরে উল্লেখিত ব্যবসায়ীর কাছে আপনার পেমেন্ট সম্পন্ন করার জন্য সীমিত। ',
        'terms_link'     => 'পরিষেবার শর্তাদির',
        'terms_end'      => ' প্রতি সম্মান জানাচ্ছেন।',
        'verified_by'    => 'Verified by',
        'order_details'  => 'অর্ডার বিবরণ',
        'subtotal'       => 'সাবটোটাল',
        'charge'         => 'সেবা ফি',
        'discount'       => 'ডিসকাউন্ট',
        'total'          => 'সর্বমোট',
        'customer'       => 'গ্রাহকের তথ্য',
        'name'           => 'নাম',
        'email'          => 'ইমেইল',
        'phone'          => 'ফোন',
        'no_offers'      => 'এই লেনদেনের জন্য কোনো অফার নেই।',
        'faq_title'      => 'সাধারণ প্রশ্নোত্তর',
        'no_faq'         => 'এই মুহূর্তে কোনো প্রশ্নোত্তর নেই।',
        'cancel_title'   => 'পেমেন্ট বাতিল করবেন?',
        'cancel_desc'    => 'আপনি কি নিশ্চিত যে এই পেমেন্ট বাতিল করে মার্চেন্টে ফিরে যেতে চান?',
        'go_back'        => 'ফিরে যান',
        'yes_cancel'     => 'হ্যাঁ, বাতিল করুন',
        'copied_trx'     => 'ট্রানজেকশন আইডি কপি হয়েছে',
        'no_methods'     => 'এই মুহূর্তে কোনো পেমেন্ট পদ্ধতি উপলব্ধ নেই।',
        'expired_title'  => 'সেশনের মেয়াদ শেষ',
        'return_merchant'=> 'মার্চেন্টে ফিরে যান',
        'select_hint'    => 'চালিয়ে যেতে একটি পেমেন্ট পদ্ধতি নির্বাচন করুন',
        'off_label'      => 'ছাড়',
    ],
];
$T = $cgLangMap[$curLangCode] ?? $cgLangMap['en'];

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

$cgBrandFaqs = [];
if (!empty($brandId) && function_exists('getData')) {
    global $db_prefix;
    $faqRes = json_decode(getData($db_prefix . 'faq', 'WHERE brand_id = :bid AND status = :st ORDER BY id ASC', '* FROM', [':bid' => $brandId, ':st' => 'active']), true);
    if (!empty($faqRes['status']) && !empty($faqRes['response']) && is_array($faqRes['response'])) {
        $cgBrandFaqs = $faqRes['response'];
    }
}

$accent = pp_theme_safe_color($data['options']['primary_color'] ?? ($data['options']['btn_color'] ?? ''), '#006B4F');
$btnText = pp_theme_safe_color($data['options']['text_color'] ?? ($data['options']['btn_text_color'] ?? ''), '#FFFFFF');
$watermark = trim((string)($data['options']['watermark_text'] ?? ''));
if ($watermark === '' || $watermark === '--') {
    $watermark = 'Profess0rPay';
}
$seoTitle = trim((string)($data['options']['seo_title'] ?? ''));
$seoDesc  = trim((string)($data['options']['seo_description'] ?? ''));
$seoKey   = trim((string)($data['options']['seo_keywords'] ?? ''));
$hasBgImage = (!empty($data['options']['enable_bg_image']) && $data['options']['enable_bg_image'] === 'enabled' && !empty($data['options']['background_image']));
$bgImage = $hasBgImage ? pp_theme_safe_bg_url($data['options']['background_image']) : '';

$defaultCat = $has_mfs ? 'mfs' : 'all';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($curLangCode, ENT_QUOTES, 'UTF-8') ?>">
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
            --cg-primary: <?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>;
            --cg-primary-text: <?= htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8') ?>;
            --cg-ink: #1F2937;
            --cg-muted: #555E68;
            --cg-subtle: #8B939C;
            --cg-line: #E5E7EB;
            --cg-line-soft: #F0F1F3;
        }
        html { scrollbar-gutter: stable; }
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
            background-color: #D5D5D5;
            <?php endif; ?>
            color: var(--cg-ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 14px;
            -webkit-font-smoothing: antialiased;
        }

        .cg-card {
            width: 100%;
            max-width: 470px;
            background: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.16), 0 2px 6px rgba(0, 0, 0, 0.06);
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        /* Top Merchant Box (floating elevated shadow) */
        .cg-top-box {
            background: #FFFFFF;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.10), 0 1px 3px rgba(0, 0, 0, 0.07);
            padding: 13px 13px 13px 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }
        .cg-brand-left {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            flex: 1;
        }
        .cg-logo {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: contain;
            background: #F9FAFB;
            border: 1px solid #F1F2F4;
            padding: 3px;
            flex: none;
        }
        .cg-logo-fallback {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: color-mix(in srgb, var(--cg-primary) 12%, #FFFFFF);
            color: var(--cg-primary);
            font-weight: 700;
            font-size: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }
        .cg-brand-meta { min-width: 0; flex: 1; }
        .cg-brand-name {
            font-size: 17.5px;
            font-weight: 500;
            color: #262B31;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cg-trx {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: #6B7280;
            margin-top: 3px;
            cursor: pointer;
            max-width: 100%;
            line-height: 1.3;
        }
        .cg-trx span {
            word-break: break-all;
        }
        .cg-trx:hover { color: var(--cg-primary); }

        .cg-top-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
            flex: none;
        }
        .cg-lang-toggle {
            display: inline-flex;
            border-radius: 4px;
            overflow: hidden;
            border: 1px solid #E5E7EB;
        }
        .cg-lang-pill {
            border: 0;
            background: #F3F4F6;
            color: #4B5563;
            font-family: inherit;
            font-size: 10.5px;
            font-weight: 600;
            padding: 3px 7px;
            cursor: pointer;
            line-height: 1.2;
            transition: background .15s, color .15s;
        }
        .cg-lang-pill.active {
            background: var(--cg-primary);
            color: var(--cg-primary-text);
        }
        .cg-close-btn {
            border: 0;
            background: transparent;
            color: #4B5563;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .cg-close-btn:hover { background: #FEE2E2; color: #DC2626; }

        /* 4-Icon Action Bar (floating elevated shadow) */
        .cg-actions-bar {
            margin-top: 12px;
            background: #FFFFFF;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.10), 0 1px 3px rgba(0, 0, 0, 0.07);
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            overflow: hidden;
        }
        .cg-act-btn {
            position: relative;
            border: 0;
            border-right: 1px solid #F0F1F3;
            background: #FFFFFF;
            height: 68px;
            padding: 8px 4px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
        }
        .cg-act-btn:last-child { border-right: 0; }
        .cg-act-btn:hover { background: #F4FBF8; }
        .cg-act-btn svg {
            width: 28px;
            height: 28px;
            color: var(--cg-primary);
            stroke-width: 1.6;
        }
        .cg-act-btn span {
            font-size: 12.5px;
            font-weight: 500;
            color: var(--cg-primary);
            line-height: 1.2;
        }
        .cg-offer-dot {
            position: absolute;
            top: 7px;
            right: 20px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #16A34A;
        }

        /* Individually Rounded Tabs with subtle gap */
        .cg-tabs {
            margin-top: 14px;
            display: flex;
            gap: 4px;
            background: transparent;
        }
        .cg-tab {
            flex: 1;
            height: 44px;
            border: 1px solid #DCDFE3;
            border-radius: 6px;
            background: #FFFFFF;
            color: var(--cg-primary);
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 0.02em;
            padding: 0 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: background .16s, color .16s, border-color .16s;
        }
        .cg-tab:hover:not(.active) { background: #F4FBF8; border-color: color-mix(in srgb, var(--cg-primary) 45%, #DCDFE3); }
        .cg-tab.active {
            background: var(--cg-primary);
            border-color: var(--cg-primary);
            color: var(--cg-primary-text);
            font-weight: 600;
        }

        /* Signature Grayscale-to-Color Gateway Grid */
        .cg-grid-wrap {
            position: relative;
            height: 286px;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 18px 12px 16px;
            background: #FFFFFF;
            border-left: 1px solid #F1F2F4;
            border-right: 1px solid #F1F2F4;
            scrollbar-width: thin;
            scrollbar-color: #9CA3AF #F3F4F6;
        }
        .cg-gw-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px 14px;
            align-items: center;
            justify-items: center;
        }
        .cg-gw-item {
            position: relative;
            width: 100%;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            border-radius: 8px;
            border: 1.5px solid transparent;
            cursor: pointer;
            overflow: hidden;
            transition: border-color .18s, background .18s, transform .15s;
        }
        .cg-gw-item img {
            max-width: 92%;
            max-height: 60px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
            filter: grayscale(100%);
            opacity: 0.72;
            transition: filter .2s ease, opacity .2s ease, transform .18s ease;
        }
        .cg-gw-item[data-gw-slug*="bkash"] img { transform: scale(1.16); }
        .cg-gw-item[data-gw-slug*="nagad"] img { transform: scale(1.20); }
        .cg-gw-item[data-gw-slug*="upay"] img { transform: scale(1.26); }
        .cg-gw-item[data-gw-slug*="visamastercard"] img { transform: scale(1.18); }
        .cg-gw-item:hover img,
        .cg-gw-item.selected img {
            filter: grayscale(0%);
            opacity: 1;
        }
        .cg-gw-item.selected {
            background: color-mix(in srgb, var(--cg-primary) 5%, #FFFFFF);
            border-color: color-mix(in srgb, var(--cg-primary) 28%, transparent);
        }
        .cg-gw-check {
            position: absolute;
            top: 2px;
            right: 4px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #22C55E;
            color: #FFFFFF;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(22, 163, 74, 0.35);
            z-index: 2;
        }
        .cg-gw-item.selected .cg-gw-check { display: inline-flex; }

        .cg-gw-badge {
            position: absolute;
            top: 0;
            left: 2px;
            font-size: 9px;
            font-weight: 700;
            padding: 1px 5px;
            border-radius: 999px;
            line-height: 1.3;
            pointer-events: none;
        }
        .cg-gw-badge.is-discount { background: #16A34A; color: #FFFFFF; }
        .cg-gw-badge.is-fee { background: #FFF7ED; color: #C2410C; border: 1px solid #FED7AA; }

        .cg-empty-gw {
            grid-column: 1 / -1;
            text-align: center;
            padding: 36px 12px;
            color: #6B7280;
            font-size: 13px;
        }

        .cg-selected-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            color: #6B7280;
            padding: 6px 2px 8px;
            min-height: 26px;
        }
        .cg-selected-name {
            font-weight: 600;
            color: var(--cg-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 68%;
        }
        .cg-timer {
            font-size: 11.5px;
            font-weight: 500;
            color: #6B7280;
            font-variant-numeric: tabular-nums;
            margin-left: auto;
        }
        .cg-timer.is-warn { color: #D97706; font-weight: 600; }
        .cg-timer.is-danger { color: #DC2626; font-weight: 600; }

        /* Emerald Green Pay Button */
        .cg-pay-btn {
            width: 100%;
            height: 48px;
            border: 0;
            border-radius: 5px;
            background: var(--cg-primary);
            color: var(--cg-primary-text);
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            opacity: 0.55;
            transition: opacity .18s, filter .15s;
            font-variant-numeric: tabular-nums;
        }
        .cg-pay-btn.ready {
            opacity: 1;
            cursor: pointer;
        }
        .cg-pay-btn.ready:hover { filter: brightness(0.94); }
        .cg-pay-btn:disabled { cursor: not-allowed; }

        .cg-terms {
            font-size: 11.5px;
            color: #4B5563;
            line-height: 1.5;
            margin-top: 10px;
            min-height: 52px;
        }
        .cg-terms .cg-tos { color: #0284C7; }

        .cg-footer {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1px solid #F1F2F4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .cg-sec-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 600;
            color: var(--cg-primary);
            background: color-mix(in srgb, var(--cg-primary) 8%, #FFFFFF);
            border: 1px solid color-mix(in srgb, var(--cg-primary) 24%, transparent);
            padding: 3px 8px;
            border-radius: 4px;
        }
        .cg-verified {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #4B5563;
        }
        .cg-verified strong {
            color: var(--cg-primary);
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        /* Modals */
        .cg-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(2px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .cg-overlay.open { display: flex; }
        .cg-modal {
            width: 100%;
            max-width: 376px;
            background: #FFFFFF;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.24);
        }
        .cg-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .cg-modal-head h3 { font-size: 15.5px; font-weight: 600; color: var(--cg-ink); }
        .cg-modal-close {
            width: 28px; height: 28px; border-radius: 6px; border: 0;
            background: transparent; color: #6B7280; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; font-size: 14px;
        }
        .cg-modal-close:hover { background: #F3F4F6; color: var(--cg-ink); }
        .cg-support-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 8px; text-decoration: none;
            margin-bottom: 8px; font-size: 13px; font-weight: 500;
            border: 1px solid #E5E7EB; color: var(--cg-ink);
        }
        .cg-support-item:hover { border-color: var(--cg-primary); }
        .cg-support-item small { display: block; font-size: 11.5px; color: #6B7280; }
        .cg-faq-list { display: flex; flex-direction: column; gap: 6px; max-height: 260px; overflow-y: auto; }
        .cg-faq-item { border: 1px solid #E5E7EB; border-radius: 8px; background: #F9FAFB; overflow: hidden; }
        .cg-faq-item summary { list-style: none; cursor: pointer; padding: 9px 12px; font-size: 13px; font-weight: 500; color: var(--cg-ink); display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .cg-faq-item summary::-webkit-details-marker { display: none; }
        .cg-faq-item summary::after { content: '+'; font-size: 15px; color: #6B7280; }
        .cg-faq-item[open] summary::after { content: '−'; color: var(--cg-primary); }
        .cg-faq-body { padding: 0 12px 10px; font-size: 12.5px; color: #4B5563; line-height: 1.5; }
        .cg-det-row {
            display: flex; justify-content: space-between; gap: 10px;
            font-size: 13.5px; padding: 6px 0;
        }
        .cg-det-row .k { color: #6B7280; }
        .cg-det-row .v { color: var(--cg-ink); font-weight: 500; font-variant-numeric: tabular-nums; text-align: right; word-break: break-all; }
        .cg-det-row.is-total { border-top: 1px solid #E5E7EB; margin-top: 4px; padding-top: 10px; font-weight: 700; }
        .cg-det-sub { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #9CA3AF; margin: 12px 0 4px; }
        .cg-offer-row {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 9px 11px; border-radius: 7px; border: 1px solid #D1FAE5;
            background: #ECFDF5; color: #065F46; font-size: 12.5px; margin-bottom: 7px; cursor: pointer;
        }
        .cg-offer-pill { background: var(--cg-primary); color: #FFFFFF; font-size: 10.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px; }
        .cg-modal-actions { display: flex; gap: 10px; margin-top: 16px; }
        .cg-modal-actions button {
            flex: 1; height: 38px; border-radius: 6px; border: 0;
            font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .cg-btn-muted { background: #F3F4F6; color: #374151; }
        .cg-btn-danger { background: #DC2626; color: #FFFFFF; }
        .cg-btn-primary { background: var(--cg-primary); color: var(--cg-primary-text); }

        /* BlockUI API Gateway Loader */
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
            background: #52525B;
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
            background: #FFFFFF;
        }
        @keyframes ppBlockSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @media (max-width: 540px) {
            body { padding: 12px 10px; background-color: #D5D5D5; }
            .cg-card { padding: 16px 14px; border-radius: 10px; }
            .cg-trx { display: flex; max-width: 100%; }
            .cg-trx span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; word-break: normal; min-width: 0; }
            .cg-grid-wrap { height: 300px; }
            .cg-gw-item { height: 74px; }
        }
    </style>
</head>
<body>
    <div class="cg-card">
        <!-- Merchant Header Box -->
        <div class="cg-top-box">
            <div class="cg-brand-left">
                <?php if ($brandLogo !== ''): ?>
                    <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>" class="cg-logo">
                <?php else: ?>
                    <div class="cg-logo-fallback"><?= htmlspecialchars(strtoupper(substr($brandName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <div class="cg-brand-meta">
                    <div class="cg-brand-name"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="cg-trx" id="cg-copy-trx" title="Copy Transaction ID">
                        <span>Trx ID: <?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="11" viewBox="0 0 448 512" fill="currentColor" style="flex-shrink:0;opacity:.75;"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"/></svg>
                    </div>
                </div>
            </div>
            <div class="cg-top-right">
                <div class="cg-lang-toggle" role="group" aria-label="Language">
                    <button type="button" class="cg-lang-pill <?= $curLangCode === 'en' ? 'active' : '' ?>" onclick="window.location.replace('?lang=en')">En</button>
                    <button type="button" class="cg-lang-pill <?= $curLangCode === 'bn' ? 'active' : '' ?>" onclick="window.location.replace('?lang=bn')">Bn</button>
                </div>
                <button type="button" class="cg-close-btn" id="cg-open-cancel" title="Cancel payment" aria-label="Cancel">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- 4-Icon Action Bar -->
        <div class="cg-actions-bar">
            <button type="button" class="cg-act-btn" data-open="cg-support-modal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2" y="13" width="4" height="6" rx="1.5"/><rect x="18" y="13" width="4" height="6" rx="1.5"/><path d="M20 19v1a2 2 0 0 1-2 2h-4"/></svg>
                <span><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" class="cg-act-btn" data-open="cg-faq-modal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><circle cx="12" cy="8.5" r="0.6" fill="currentColor"/></svg>
                <span><?= htmlspecialchars($T['faq'], ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" class="cg-act-btn" data-open="cg-offers-modal">
                <?php if (!empty($offer_gateways)): ?><span class="cg-offer-dot"></span><?php endif; ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/></svg>
                <span><?= htmlspecialchars($T['offers'], ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" class="cg-act-btn" data-open="cg-details-modal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12a1 1 0 0 1 1 1v17l-3-2-2 2-2-2-2 2-2-2-3 2V4a1 1 0 0 1 1-1Z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                <span><?= htmlspecialchars($T['details'], ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>

        <!-- Category Tabs -->
        <div class="cg-tabs" role="tablist">
            <button type="button" class="cg-tab <?= $defaultCat === 'all' ? 'active' : '' ?>" data-cat="all" role="tab"><?= htmlspecialchars($T['all'], ENT_QUOTES, 'UTF-8') ?></button>
            <?php if ($has_mfs): ?>
            <button type="button" class="cg-tab <?= $defaultCat === 'mfs' ? 'active' : '' ?>" data-cat="mfs" role="tab"><?= htmlspecialchars($T['mfs'], ENT_QUOTES, 'UTF-8') ?></button>
            <?php endif; ?>
            <?php if ($has_bank): ?>
            <button type="button" class="cg-tab" data-cat="bank" role="tab"><?= htmlspecialchars($T['bank'], ENT_QUOTES, 'UTF-8') ?></button>
            <?php endif; ?>
            <?php if ($has_global): ?>
            <button type="button" class="cg-tab" data-cat="global" role="tab"><?= htmlspecialchars($T['global'], ENT_QUOTES, 'UTF-8') ?></button>
            <?php endif; ?>
        </div>

        <!-- Grayscale-to-Color Gateway Grid -->
        <div class="cg-grid-wrap">
            <div class="cg-gw-grid" id="cg-gw-grid">
                <?php if (empty($all_gateways)): ?>
                    <div class="cg-empty-gw"><?= htmlspecialchars($T['no_methods'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php else: ?>
                    <?php foreach ($all_gateways as $gw):
                        $fixD = (float)($gw['fixed_discount'] ?? 0);
                        $pctD = (float)($gw['percentage_discount'] ?? 0);
                        $fixC = (float)($gw['fixed_charge'] ?? 0);
                        $pctC = (float)($gw['percentage_charge'] ?? 0);
                        $dParts = [];
                        if ($pctD > 0) $dParts[] = rtrim(rtrim(number_format($pctD, 2, '.', ''), '0'), '.') . '%';
                        if ($fixD > 0) $dParts[] = rtrim(rtrim(number_format($fixD, 2, '.', ''), '0'), '.');
                        $cParts = [];
                        if ($pctC > 0) $cParts[] = rtrim(rtrim(number_format($pctC, 2, '.', ''), '0'), '.') . '%';
                        if ($fixC > 0) $cParts[] = rtrim(rtrim(number_format($fixC, 2, '.', ''), '0'), '.');
                        $initVisible = ($defaultCat === 'all' || $gw['_cat'] === $defaultCat);
                    ?>
                        <div class="cg-gw-item"
                             style="<?= $initVisible ? '' : 'display:none;' ?>"
                             title="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>"
                             data-cat="<?= htmlspecialchars($gw['_cat'], ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-id="<?= htmlspecialchars($gw['gateway_id'], ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-slug="<?= htmlspecialchars((string)($gw['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                             data-gw-api="<?= (strtolower(trim((string)($gw['gateway_type'] ?? ''))) === 'api') ? '1' : '0' ?>"
                             data-gw-name="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>"
                             data-fix-disc="<?= htmlspecialchars((string)$fixD, ENT_QUOTES, 'UTF-8') ?>"
                             data-pct-disc="<?= htmlspecialchars((string)$pctD, ENT_QUOTES, 'UTF-8') ?>"
                             data-fix-chg="<?= htmlspecialchars((string)$fixC, ENT_QUOTES, 'UTF-8') ?>"
                             data-pct-chg="<?= htmlspecialchars((string)$pctC, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (!empty($dParts)): ?>
                                <span class="cg-gw-badge is-discount">-<?= htmlspecialchars(implode(' ', $dParts), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php elseif (!empty($cParts)): ?>
                                <span class="cg-gw-badge is-fee">+<?= htmlspecialchars(implode('+', $cParts), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <span class="cg-gw-check" aria-hidden="true">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <img src="<?= htmlspecialchars($gw['_logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="cg-selected-bar">
            <span class="cg-selected-name" id="cg-selected-name"><?= htmlspecialchars($T['select_hint'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($expiryMin > 0): ?>
                <span class="cg-timer <?= $isExpired ? 'is-danger' : ($remainingSec <= 60 ? 'is-danger' : ($remainingSec <= 120 ? 'is-warn' : '')) ?>" id="cg-timer">
                    <?= $isExpired ? '00:00' : sprintf('%02d:%02d', floor($remainingSec / 60), $remainingSec % 60) ?>
                </span>
            <?php endif; ?>
        </div>

        <!-- Emerald Green Pay Button -->
        <button type="button" class="cg-pay-btn" id="cg-pay-btn" disabled>
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M11.6 10.6a4.4 4.4 0 1 1 6.8 0"/>
                <path d="M9.6 12.6a7 7 0 1 1 10.8 0"/>
                <path d="M13.5 18.5V8.6a1.5 1.5 0 0 1 3 0v6.6"/>
                <path d="M16.5 13.6a1.5 1.5 0 0 1 3 0v2.6"/>
                <path d="M19.5 14.8a1.45 1.45 0 0 1 2.9 0v2.4"/>
                <path d="M22.4 16.5a1.35 1.35 0 0 1 2.6.3v3.7a6.5 6.5 0 0 1-6.5 6.5h-2.2a5.8 5.8 0 0 1-4.8-2.6l-2.8-4.2a1.45 1.45 0 0 1 2.3-1.7l2.5 2.4"/>
            </svg>
            <span id="cg-pay-label"><?= htmlspecialchars($T['pay_prefix'] . $totalStr . $T['pay_suffix'], ENT_QUOTES, 'UTF-8') ?></span>
        </button>

        <p class="cg-terms"><?= htmlspecialchars($T['terms_before'], ENT_QUOTES, 'UTF-8') ?><span class="cg-tos"><?= htmlspecialchars($T['terms_link'], ENT_QUOTES, 'UTF-8') ?></span><?= htmlspecialchars($T['terms_end'], ENT_QUOTES, 'UTF-8') ?></p>

        <div class="cg-footer">
            <span class="cg-sec-badge">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                SSL Secured
            </span>
            <span class="cg-verified">
                <span><?= htmlspecialchars($T['verified_by'], ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= htmlspecialchars($watermark, ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
        </div>
    </div>

    <!-- Support Modal -->
    <div class="cg-overlay" id="cg-support-modal">
        <div class="cg-modal">
            <div class="cg-modal-head">
                <h3><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cg-modal-close" data-close="cg-support-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($support['whatsapp']) && $support['whatsapp'] !== '--'): ?>
                <a class="cg-support-item" target="_blank" rel="noopener" href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $support['whatsapp']), ENT_QUOTES, 'UTF-8') ?>?text=<?= rawurlencode('Hello, I need help with payment ' . $txRef) ?>">
                    <div>WhatsApp<small><?= htmlspecialchars($support['whatsapp'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['telegram']) && $support['telegram'] !== '--' && $support['telegram'] !== 'https://t.me/--'): ?>
                <a class="cg-support-item" target="_blank" rel="noopener" href="<?= htmlspecialchars($support['telegram'], ENT_QUOTES, 'UTF-8') ?>">
                    <div>Telegram<small><?= htmlspecialchars(str_replace('https://t.me/', '@', $support['telegram']), ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['email']) && $support['email'] !== '--'): ?>
                <a class="cg-support-item" href="mailto:<?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Payment Help - ' . $txRef) ?>">
                    <div>Email<small><?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <p style="font-size:12px;color:#6B7280;margin-top:8px;text-align:center;">Ref: <strong><?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></strong></p>
        </div>
    </div>

    <!-- FAQ Modal -->
    <div class="cg-overlay" id="cg-faq-modal">
        <div class="cg-modal">
            <div class="cg-modal-head">
                <h3><?= htmlspecialchars($T['faq_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cg-modal-close" data-close="cg-faq-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($cgBrandFaqs)): ?>
                <div class="cg-faq-list">
                    <?php foreach ($cgBrandFaqs as $fq): ?>
                        <details class="cg-faq-item">
                            <summary><?= htmlspecialchars((string)($fq['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></summary>
                            <div class="cg-faq-body"><?= nl2br(htmlspecialchars((string)($fq['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="font-size:13px;color:#6B7280;text-align:center;padding:16px 0;"><?= htmlspecialchars($T['no_faq'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Offers Modal -->
    <div class="cg-overlay" id="cg-offers-modal">
        <div class="cg-modal">
            <div class="cg-modal-head">
                <h3><?= htmlspecialchars($T['offers'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cg-modal-close" data-close="cg-offers-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($offer_gateways)): ?>
                <?php foreach ($offer_gateways as $ogw):
                    $ofd = (float)($ogw['fixed_discount'] ?? 0);
                    $opd = (float)($ogw['percentage_discount'] ?? 0);
                    $oparts = [];
                    if ($opd > 0) $oparts[] = rtrim(rtrim(number_format($opd, 2, '.', ''), '0'), '.') . '%';
                    if ($ofd > 0) $oparts[] = $currency . ' ' . rtrim(rtrim(number_format($ofd, 2, '.', ''), '0'), '.');
                ?>
                    <div class="cg-offer-row" data-pick-gw="<?= htmlspecialchars($ogw['gateway_id'], ENT_QUOTES, 'UTF-8') ?>">
                        <span><?= htmlspecialchars($ogw['_label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="cg-offer-pill"><?= htmlspecialchars(implode(' + ', $oparts) . ' ' . $T['off_label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="font-size:13px;color:#6B7280;text-align:center;padding:16px 0;"><?= htmlspecialchars($T['no_offers'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order & Customer Details Modal -->
    <div class="cg-overlay" id="cg-details-modal">
        <div class="cg-modal">
            <div class="cg-modal-head">
                <h3><?= htmlspecialchars($T['order_details'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cg-modal-close" data-close="cg-details-modal" aria-label="Close">✕</button>
            </div>
            <div class="cg-det-row"><span class="k"><?= htmlspecialchars($T['subtotal'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($subtotalStr, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="cg-det-row"><span class="k"><?= htmlspecialchars($T['charge'], ENT_QUOTES, 'UTF-8') ?></span><span class="v" id="cg-fee-val"><?= htmlspecialchars($feeStr, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="cg-det-row" id="cg-disc-row" style="<?= $discount > 0 ? '' : 'display:none;' ?>"><span class="k"><?= htmlspecialchars($T['discount'], ENT_QUOTES, 'UTF-8') ?></span><span class="v" id="cg-disc-val" style="color:#16A34A;">-<?= htmlspecialchars($discountStr, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="cg-det-row is-total"><span class="k"><?= htmlspecialchars($T['total'], ENT_QUOTES, 'UTF-8') ?></span><span class="v" id="cg-total-val"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></span></div>

            <div class="cg-det-sub"><?= htmlspecialchars($T['customer'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="cg-det-row"><span class="k"><?= htmlspecialchars($T['name'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= $custName !== '' ? htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') : '—' ?></span></div>
            <div class="cg-det-row"><span class="k"><?= htmlspecialchars($T['email'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= $custEmail !== '' ? htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8') : '—' ?></span></div>
            <div class="cg-det-row"><span class="k"><?= htmlspecialchars($T['phone'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= $custPhone !== '' ? htmlspecialchars($custPhone, ENT_QUOTES, 'UTF-8') : '—' ?></span></div>
        </div>
    </div>

    <!-- Cancel Modal -->
    <div class="cg-overlay" id="cg-cancel-modal">
        <div class="cg-modal" style="text-align:center;">
            <h3 style="font-size:16px;font-weight:600;margin-bottom:8px;"><?= htmlspecialchars($T['cancel_title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p style="font-size:13px;color:#6B7280;line-height:1.55;"><?= htmlspecialchars($T['cancel_desc'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="cg-modal-actions">
                <button type="button" class="cg-btn-muted" data-close="cg-cancel-modal"><?= htmlspecialchars($T['go_back'], ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="cg-btn-danger" onclick="location.href='?cancel'"><?= htmlspecialchars($T['yes_cancel'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>

    <?php if ($expiryMin > 0): ?>
    <div class="cg-overlay <?= $isExpired ? 'open' : '' ?>" id="cg-expired-modal">
        <div class="cg-modal" style="text-align:center;">
            <div style="width:48px;height:48px;border-radius:50%;background:#FEE2E2;color:#DC2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </div>
            <h3 style="font-size:16px;font-weight:600;margin-bottom:8px;"><?= htmlspecialchars($T['expired_title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p style="font-size:13px;color:#6B7280;line-height:1.55;">This checkout session has expired after <?= (int)$expiryMin ?> minute<?= $expiryMin === 1 ? '' : 's' ?>. Please start a new payment.</p>
            <?php
                $cg_expired_return = '';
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
                        $cg_expired_return = $candUrl;
                        break;
                    }
                }
                if ($cg_expired_return === '') {
                    $cg_expired_return = rtrim((string)pp_site_address(), '/') . '/';
                }
            ?>
            <div class="cg-modal-actions">
                <button type="button" class="cg-btn-primary" onclick="window.location.replace(<?= htmlspecialchars(json_encode($cg_expired_return), ENT_QUOTES, 'UTF-8') ?>)"><?= htmlspecialchars($T['return_merchant'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div id="pp-block-loader" aria-hidden="true" role="status"><div class="pp-wc-spinner"></div></div>
    <script src="<?= htmlspecialchars($site_addr, ENT_QUOTES, 'UTF-8') ?>/assets/js/custom-toast.js?v=2.0"></script>

    <script>
    (function () {
        var CHECKOUT_URL = <?= json_encode($checkout_addr, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var TX_REF = <?= json_encode($txRef, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var COPIED_MSG = <?= json_encode($T['copied_trx']) ?>;
        var PAY_PREFIX = <?= json_encode($T['pay_prefix']) ?>;
        var PAY_SUFFIX = <?= json_encode($T['pay_suffix']) ?>;
        var BASE_SUBTOTAL = <?= json_encode($subtotal) ?>;
        var BASE_CURRENCY = <?= json_encode($currency) ?>;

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

        function fmtMoney(n) {
            var v = Math.max(0, Math.round(n * 100) / 100);
            return BASE_CURRENCY + ' ' + v.toFixed(2);
        }

        // Copy Trx ID with signature custom toast
        var copyTrx = document.getElementById('cg-copy-trx');
        if (copyTrx) {
            copyTrx.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(TX_REF).catch(function () {});
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = TX_REF;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(ta);
                }
                if (typeof window.createToast === 'function') {
                    window.createToast({ title: 'Copied!', description: COPIED_MSG, type: 'success', timeout: 2600 });
                }
            });
        }

        // Category tabs
        document.querySelectorAll('.cg-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                var cat = this.getAttribute('data-cat');
                document.querySelectorAll('.cg-tab').forEach(function (t) { t.classList.remove('active'); });
                this.classList.add('active');
                document.querySelectorAll('.cg-gw-item').forEach(function (item) {
                    item.style.display = (cat === 'all' || item.getAttribute('data-cat') === cat) ? 'flex' : 'none';
                });
            });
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
                requestAnimationFrame(function () { window.location.href = url; });
            } else {
                window.location.href = url;
            }
        }

        var payBtn = document.getElementById('cg-pay-btn');
        var payLbl = document.getElementById('cg-pay-label');
        var selNameEl = document.getElementById('cg-selected-name');
        var feeValEl = document.getElementById('cg-fee-val');
        var discRow = document.getElementById('cg-disc-row');
        var discValEl = document.getElementById('cg-disc-val');
        var totalValEl = document.getElementById('cg-total-val');

        function selectGwItem(item) {
            if (!item) return;
            document.querySelectorAll('.cg-gw-item').forEach(function (el) { el.classList.remove('selected'); });
            item.classList.add('selected');
            selectedGw = item.getAttribute('data-gw-id') || '';
            selectedGwSlug = item.getAttribute('data-gw-slug') || '';
            selectedGwApi = item.getAttribute('data-gw-api') === '1';
            var gwName = item.getAttribute('data-gw-name') || '';

            var fixD = parseFloat(item.getAttribute('data-fix-disc') || '0') || 0;
            var pctD = parseFloat(item.getAttribute('data-pct-disc') || '0') || 0;
            var fixC = parseFloat(item.getAttribute('data-fix-chg') || '0') || 0;
            var pctC = parseFloat(item.getAttribute('data-pct-chg') || '0') || 0;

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
            if (selNameEl && gwName) selNameEl.textContent = gwName;
            if (feeValEl) feeValEl.textContent = fmtMoney(calcChg);
            if (discRow && discValEl) {
                discRow.style.display = calcDisc > 0 ? '' : 'none';
                discValEl.textContent = '-' + fmtMoney(calcDisc);
            }
            if (totalValEl) totalValEl.textContent = totalLabel;
            if (payBtn && selectedGw) {
                payBtn.disabled = false;
                payBtn.classList.add('ready');
                if (payLbl) payLbl.textContent = PAY_PREFIX + totalLabel + PAY_SUFFIX;
            }
        }

        document.querySelectorAll('.cg-gw-item').forEach(function (item) {
            item.addEventListener('click', function () { selectGwItem(this); });
            item.addEventListener('dblclick', function () {
                var gw = this.getAttribute('data-gw-id');
                var slug = this.getAttribute('data-gw-slug') || '';
                var isApi = this.getAttribute('data-gw-api') === '1';
                if (gw) navigateToGateway(gw, slug, isApi);
            });
        });

        document.querySelectorAll('.cg-offer-row[data-pick-gw]').forEach(function (el) {
            el.addEventListener('click', function () {
                var gid = this.getAttribute('data-pick-gw');
                var om = document.getElementById('cg-offers-modal');
                if (om) om.classList.remove('open');
                var allTab = document.querySelector('.cg-tab[data-cat="all"]');
                if (allTab) allTab.click();
                var target = document.querySelector('.cg-gw-item[data-gw-id="' + gid + '"]');
                if (target) {
                    selectGwItem(target);
                    target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        });

        if (payBtn) {
            payBtn.addEventListener('click', function () {
                if (!selectedGw) return;
                navigateToGateway(selectedGw, selectedGwSlug, selectedGwApi);
            });
        }

        // Modals
        var cancelBtn = document.getElementById('cg-open-cancel');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                var m = document.getElementById('cg-cancel-modal');
                if (m) m.classList.add('open');
            });
        }
        document.querySelectorAll('[data-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var m = document.getElementById(this.getAttribute('data-open'));
                if (m) m.classList.add('open');
            });
        });
        document.querySelectorAll('[data-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var m = document.getElementById(this.getAttribute('data-close'));
                if (m) m.classList.remove('open');
            });
        });
        document.querySelectorAll('.cg-overlay').forEach(function (ov) {
            ov.addEventListener('click', function (e) {
                if (e.target === ov && ov.id !== 'cg-expired-modal') ov.classList.remove('open');
            });
        });

        <?php if ($expiryMin > 0): ?>
        var remaining = <?= (int)$remainingSec ?>;
        var timerEl = document.getElementById('cg-timer');
        var expModal = document.getElementById('cg-expired-modal');
        function pad(v) { return v < 10 ? '0' + v : String(v); }
        function renderTimer() {
            if (remaining <= 0) {
                if (timerEl) { timerEl.textContent = '00:00'; timerEl.className = 'cg-timer is-danger'; }
                if (expModal) expModal.classList.add('open');
                return false;
            }
            var m = Math.floor(remaining / 60);
            var s = remaining % 60;
            if (timerEl) {
                timerEl.textContent = pad(m) + ':' + pad(s);
                timerEl.classList.toggle('is-warn', remaining <= 120 && remaining > 60);
                timerEl.classList.toggle('is-danger', remaining <= 60);
            }
            return true;
        }
        if (renderTimer()) {
            var iv = setInterval(function () {
                remaining--;
                if (!renderTimer()) clearInterval(iv);
            }, 1000);
        }
        <?php endif; ?>
    })();
    </script>
</body>
</html>
