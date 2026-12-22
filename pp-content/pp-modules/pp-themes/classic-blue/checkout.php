<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

if (!function_exists('pp_theme_safe_color')) {
    function pp_theme_safe_color($value, $default = '#0074D4') {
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
$curSymbol = ($currency === 'BDT') ? '৳' : (($currency === 'USD' || $currency === 'USDT') ? '$' : ($currency . ' '));

$fmtMoney = function ($v) use ($curSymbol) {
    $n = max(0, (float)money_round($v ?? 0, 2));
    return $curSymbol . number_format($n, 2, '.', ',');
};

$subtotal = (float)($data['transaction']['amount'] ?? 0);
$fee      = (float)($data['transaction']['processing_fee'] ?? 0);
$discount = (float)($data['transaction']['discount_amount'] ?? 0);
$total    = max(0, $subtotal + $fee - $discount);

$subtotalStr = $fmtMoney($subtotal);
$feeStr      = $fmtMoney($fee);
$discountStr = $fmtMoney($discount);
$totalStr    = $fmtMoney($total);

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
$curLangLabel = $supportedLangs[$curLangCode] ?? 'English';

$cbLangMap = [
    'en' => [
        'welcome'          => 'Welcome!',
        'you_are_paying'   => 'You are paying',
        'subtotal'         => 'Subtotal',
        'charge'           => 'Convenience Charge',
        'discount'         => 'Discount',
        'total_amount'     => 'Total amount',
        'special_offers'   => 'Special Offers and Savings',
        'offers_sub'       => 'Automatically Applied with Eligible Payments',
        'no_offers'        => 'No offers available for this transaction',
        'customer_details' => 'Customer Details',
        'name'             => 'Name',
        'email'            => 'Email',
        'phone'            => 'Phone',
        'support'          => 'Support',
        'faq'              => 'FAQ',
        'offers_btn'       => 'Offers',
        'all'              => 'All',
        'mfs'              => 'Mobile Banking',
        'bank'             => 'Net Banking',
        'global'           => 'More',
        'pay_all'          => 'All Payment Options',
        'pay_mfs'          => 'Pay with Mobile Banking',
        'pay_bank'         => 'Pay with Net Banking',
        'pay_global'       => 'More Payment Options',
        'pay_prefix'       => 'Pay ',
        'pay_suffix'       => '',
        'terms_before'     => 'By clicking the "Pay" button you agree to our ',
        'terms_link'       => 'Terms of Service',
        'terms_after'      => ' which is limited to facilitating your payment to ',
        'terms_end'        => '.',
        'powered_by'       => 'Powered by',
        'secured_by'       => 'Secured by',
        'cancel_title'     => 'Cancel Payment?',
        'cancel_desc'      => 'Are you sure you want to cancel this payment and return to the merchant?',
        'go_back'          => 'Go Back',
        'yes_cancel'       => 'Yes, Cancel',
        'copied_trx'       => 'Transaction ID copied',
        'no_methods'       => 'No payment methods available right now.',
        'expired_title'    => 'Session Expired',
        'return_merchant'  => 'Return to Merchant',
        'faq_title'        => 'Frequently Asked Questions',
        'no_faq'           => 'No FAQs available right now.',
        'off_label'        => 'OFF',
    ],
    'bn' => [
        'welcome'          => 'স্বাগতম!',
        'you_are_paying'   => 'আপনি পেমেন্ট করছেন',
        'subtotal'         => 'সর্বমোট',
        'charge'           => 'সেবা ফি',
        'discount'         => 'ডিসকাউন্ট',
        'total_amount'     => 'সর্বমোট',
        'special_offers'   => 'বিশেষ অফার এবং সঞ্চয়',
        'offers_sub'       => 'যোগ্য পেমেন্টের সাথে স্বয়ংক্রিয়ভাবে প্রয়োগ করা হবে',
        'no_offers'        => 'এই লেনদেনের জন্য কোনো অফার নেই',
        'customer_details' => 'গ্রাহকের তথ্য',
        'name'             => 'নাম',
        'email'            => 'ইমেইল',
        'phone'            => 'ফোন',
        'support'          => 'সাপোর্ট',
        'faq'              => 'তথ্যাদি',
        'offers_btn'       => 'অফার',
        'all'              => 'সব পদ্ধতি',
        'mfs'              => 'মোবাইল ব্যাংকিং',
        'bank'             => 'নেট ব্যাংকিং',
        'global'           => 'আরও',
        'pay_all'          => 'সব পেমেন্ট পদ্ধতি',
        'pay_mfs'          => 'মোবাইল ব্যাংকিং এর মাধ্যমে পেমেন্ট করুন',
        'pay_bank'         => 'নেট ব্যাংকিং এর মাধ্যমে পেমেন্ট করুন',
        'pay_global'       => 'আরও পেমেন্ট পদ্ধতি',
        'pay_prefix'       => 'পে ',
        'pay_suffix'       => '',
        'terms_before'     => 'পে বাটনে ক্লিক করার মাধ্যমে আপনি আমাদের ',
        'terms_link'       => 'পরিষেবার শর্তাদির',
        'terms_after'      => ' প্রতি সম্মতি জানাচ্ছেন যা আপনার দেয়া এই পেমেন্ট ',
        'terms_end'        => ' কে পাঠানোর মাঝে সীমাবদ্ধ।',
        'powered_by'       => 'পরিচালনায়',
        'secured_by'       => 'সুরক্ষায়',
        'cancel_title'     => 'পেমেন্ট বাতিল করবেন?',
        'cancel_desc'      => 'আপনি কি নিশ্চিত যে এই পেমেন্ট বাতিল করে মার্চেন্টে ফিরে যেতে চান?',
        'go_back'          => 'ফিরে যান',
        'yes_cancel'       => 'হ্যাঁ, বাতিল করুন',
        'copied_trx'       => 'ট্রানজেকশন আইডি কপি হয়েছে',
        'no_methods'       => 'এই মুহূর্তে কোনো পেমেন্ট পদ্ধতি উপলব্ধ নেই।',
        'expired_title'    => 'সেশনের মেয়াদ শেষ',
        'return_merchant'  => 'মার্চেন্টে ফিরে যান',
        'faq_title'        => 'সাধারণ প্রশ্নোত্তর (তথ্যাদি)',
        'no_faq'           => 'এই মুহূর্তে কোনো প্রশ্নোত্তর নেই।',
        'off_label'        => 'ছাড়',
    ],
];
$T = $cbLangMap[$curLangCode] ?? $cbLangMap['en'];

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

$cbBrandFaqs = [];
if (!empty($brandId) && function_exists('getData')) {
    global $db_prefix;
    $faqRes = json_decode(getData($db_prefix . 'faq', 'WHERE brand_id = :bid AND status = :st ORDER BY id ASC', '* FROM', [':bid' => $brandId, ':st' => 'active']), true);
    if (!empty($faqRes['status']) && !empty($faqRes['response']) && is_array($faqRes['response'])) {
        $cbBrandFaqs = $faqRes['response'];
    }
}

$accent = pp_theme_safe_color($data['options']['primary_color'] ?? ($data['options']['btn_color'] ?? ''), '#0074D4');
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

// Default active category: MFS if available, else All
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
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --data-color-primary: <?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>;
            --data-color-primary-text: <?= htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8') ?>;
            --data-color-tertiary: color-mix(in srgb, var(--data-color-primary) 8%, transparent);
            --data-color-secondary: #2A313A;
            --data-color-neutral-500: #64748B;
            --data-color-neutral-300: #97A2B1;
            --data-color-gray-light: #5B6167;
            --data-color-disable-gray: #CFD4DB;
            --text-color-disable-gray: #8390A2;
            --border-color-primary-gray: #E0E0E0;
            --border-color-secondary-gray: #EEEEEE;
            --border-color-tertiary-gray: #CFD4DB;
        }
        body {
            font-family: 'Rubik', 'Hind Siliguri', ui-sans-serif, system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            <?php if ($hasBgImage): ?>
            background-image: url('<?= htmlspecialchars($bgImage, ENT_QUOTES, 'UTF-8') ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            <?php else: ?>
            background-color: #F3F4F6;
            <?php endif; ?>
            color: var(--data-color-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            -webkit-font-smoothing: antialiased;
        }

        /* Exact container-4xl (56rem = 896px) width, py-8 (32px 0) */
        .cb-shell {
            width: 100%;
            max-width: 896px;
            background: #FFFFFF;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            display: flex;
            padding: 32px 0;
        }

        /* LEFT COLUMN */
        .cb-left {
            width: 50%;
            padding: 0 32px;
            border-right: 1px solid var(--border-color-secondary-gray);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }
        .cb-left-top {
            display: flex;
            flex-direction: column;
            gap: 28px;
            margin-bottom: 12px;
            overflow: hidden;
        }
        .cb-left-upper {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        /* Header row */
        .cb-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 8px;
        }
        .cb-head-left {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 4px;
            flex: 1;
            min-width: 0;
        }
        .cb-back-btn {
            border: 0;
            background: transparent;
            color: #4B5563;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 2px;
            flex: none;
            transition: color .15s;
        }
        .cb-back-btn:hover { color: #1F2937; }
        .cb-logo {
            width: 36px;
            height: 36px;
            object-fit: contain;
            flex: none;
            border-radius: 4px;
        }
        .cb-logo-fallback {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            background: var(--data-color-tertiary);
            color: var(--data-color-primary);
            font-weight: 600;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }
        .cb-brand-meta {
            margin: 0 8px;
            min-width: 0;
        }
        .cb-brand-name {
            font-size: 16px;
            font-weight: 500;
            color: var(--data-color-secondary);
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 240px;
        }
        .cb-trx-row {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 2px;
        }
        .cb-trx {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            color: var(--data-color-neutral-500);
            cursor: pointer;
            transition: color .2s;
            line-height: 1.35;
        }
        .cb-trx span {
            word-break: break-all;
        }
        .cb-trx:hover { color: var(--data-color-primary); }
        .cb-timer {
            font-size: 15px;
            color: var(--data-color-neutral-500);
            flex-shrink: 0;
            font-variant-numeric: tabular-nums;
        }
        .cb-timer.is-warn { color: #D97706; font-weight: 500; }
        .cb-timer.is-danger { color: #DC2626; font-weight: 600; }

        /* Blue-tinted Amount Box: bg-[var(--data-color-tertiary)] p-4 rounded-lg */
        .cb-amount-wrap {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .cb-paying-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: var(--data-color-tertiary);
            padding: 16px;
            border-radius: 0.5rem;
            border: 0;
            width: 100%;
            font-family: inherit;
        }
        .cb-paying-label {
            font-size: 13.5px;
            color: var(--data-color-neutral-500);
            text-align: center;
        }
        .cb-paying-amt-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .cb-paying-amt {
            font-size: 26px;
            font-weight: 600;
            color: var(--data-color-secondary);
            text-align: center;
            font-variant-numeric: tabular-nums;
            line-height: 1.25;
        }
        .cb-mob-chevron {
            display: none;
            color: var(--data-color-primary);
            transition: transform .2s ease;
        }

        /* Breakdown: gap-18px */
        .cb-details-wrap { display: block; }
        .cb-breakdown {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .cb-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 15.5px;
        }
        .cb-row .k { color: var(--data-color-neutral-500); }
        .cb-row .val { color: var(--data-color-secondary); font-variant-numeric: tabular-nums; }
        .cb-hr {
            background: #E5E7EB;
            height: 1px;
            border: 0;
            width: 100%;
        }

        /* Special Offers and Savings */
        .cb-offers {
            background: #FFFFFF;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .cb-offers-head {
            border-bottom: 0.5px solid var(--border-color-tertiary-gray);
            padding: 8px 0;
        }
        .cb-offers-title {
            font-size: 17px;
            font-weight: 500;
            color: var(--data-color-secondary);
            line-height: 1.35;
        }
        .cb-offers-sub {
            font-size: 12px;
            color: var(--data-color-neutral-300);
            margin-top: 2px;
        }
        .cb-offers-body {
            width: 100%;
            min-height: 135px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .cb-offers-empty {
            font-size: 14.5px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: var(--data-color-neutral-300);
            padding: 20px 8px;
        }
        .cb-offer-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 12px 0;
            max-height: 175px;
            overflow-y: auto;
        }
        .cb-offer-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 11px;
            border-radius: 6px;
            border: 1px solid #D1FAE5;
            background: #ECFDF5;
            font-size: 12.5px;
            color: #065F46;
            cursor: pointer;
            transition: background .15s;
        }
        .cb-offer-item:hover { background: #D1FAE5; }
        .cb-offer-badge {
            background: #059669;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .cb-cust {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid var(--border-color-secondary-gray);
        }
        .cb-cust-title {
            font-size: 11px;
            font-weight: 500;
            color: var(--data-color-neutral-300);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        .cb-cust-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            font-size: 12.5px;
            margin-bottom: 4px;
        }
        .cb-cust-row .k { color: var(--data-color-neutral-500); }
        .cb-cust-row .v { color: var(--data-color-secondary); text-align: right; word-break: break-all; }

        /* Left Footer */
        .cb-left-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 24px;
            gap: 8px;
        }
        .cb-foot-links {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .cb-link-btn {
            background: transparent;
            border: 0;
            padding: 0;
            font-family: inherit;
            font-size: 13px;
            color: var(--data-color-primary);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .cb-link-btn:hover { text-decoration: underline; }
        .cb-lang-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .cb-lang-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: transparent;
            border: 0;
            padding: 2px 4px;
            color: var(--data-color-primary);
            font-family: inherit;
            font-size: 13px;
            font-weight: 400;
            cursor: pointer;
            border-radius: 4px;
        }
        .cb-lang-btn:hover .cb-lang-txt {
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .cb-lang-chev {
            transition: transform .18s ease;
        }
        .cb-lang-wrap.open .cb-lang-chev {
            transform: rotate(180deg);
        }
        .cb-lang-menu {
            display: none;
            position: absolute;
            bottom: calc(100% + 4px);
            right: 0;
            min-width: 72px;
            background: #FFFFFF;
            border: 1px solid #767676;
            border-radius: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
            padding: 0;
            z-index: 900;
        }
        .cb-lang-wrap.open .cb-lang-menu {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        .cb-lang-opt {
            width: 100%;
            text-align: left;
            background: #FFFFFF;
            border: 0;
            border-radius: 0;
            padding: 4px 8px;
            font-family: 'Rubik', 'Hind Siliguri', sans-serif;
            font-size: 12.5px;
            font-weight: 400;
            color: var(--data-color-primary);
            cursor: pointer;
            display: block;
            line-height: 1.35;
        }
        .cb-lang-opt.active,
        .cb-lang-opt:hover {
            background: #1967D2;
            color: #FFFFFF;
        }
        .cb-lang-menu:hover .cb-lang-opt.active:not(:hover) {
            background: #FFFFFF;
            color: var(--data-color-primary);
        }

        /* RIGHT COLUMN: w-1/2 px-8 flex flex-col justify-between */
        .cb-right {
            width: 50%;
            padding: 0 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }
        .cb-right-top {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding-bottom: 4px;
            flex: 1;
        }
        .cb-welcome-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 36px;
        }
        .cb-welcome-text {
            font-size: 15px;
            font-weight: 400;
            color: var(--data-color-neutral-500);
        }

        /* Quick Pay Row + Or Divider (exact 48px height, gap 8px) */
        .cb-quick-row {
            display: flex;
            flex-direction: row;
            gap: 8px;
            width: 100%;
        }
        .cb-quick-btn {
            flex: 1;
            min-width: 0;
            height: 48px;
            border-radius: 0.5rem;
            border: 1px solid var(--border-color-primary-gray);
            background: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 12px;
            cursor: pointer;
            font-family: 'Rubik', 'Hind Siliguri', sans-serif;
            font-size: 15px;
            font-weight: 500;
            line-height: 20px;
            color: var(--data-color-secondary);
            transition: border-color .2s, box-shadow .2s, transform .15s;
        }
        .cb-quick-btn:hover {
            border-color: var(--data-color-primary);
            box-shadow: 0 2px 6px rgba(0, 116, 212, 0.12);
        }
        .cb-quick-btn.is-primary-quick {
            background: #FFD140;
            border-color: #FFD140;
            color: #2A313A;
        }
        .cb-quick-btn.is-primary-quick:hover {
            filter: brightness(0.97);
            border-color: #F5C324;
        }
        .cb-quick-btn.is-dark-quick {
            background: #0F172A;
            border-color: #0F172A;
            color: #FFFFFF;
        }
        .cb-quick-btn.is-dark-quick:hover {
            background: #1E293B;
        }
        .cb-quick-btn img {
            max-height: 36px;
            max-width: 78px;
            object-fit: contain;
        }
        .cb-quick-btn.is-primary-quick img {
            mix-blend-mode: multiply;
        }
        .cb-quick-btn.is-dark-quick img {
            background: #FFFFFF;
            padding: 2px 6px;
            border-radius: 4px;
            max-height: 24px;
        }
        .cb-or-divider {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: -4px 0;
        }
        .cb-or-line {
            flex: 1;
            border-top: 1px solid #D1D5DB;
        }
        .cb-or-text {
            flex-shrink: 0;
            padding: 0 14px;
            font-size: 13px;
            color: #6B7280;
            background: #FFFFFF;
        }

        /* Type Selection 4 Square Cards */
        .cb-cats {
            display: flex;
            flex-direction: row;
            gap: 8px;
            justify-content: space-between;
        }
        .cb-cat-tile {
            --cb-cut: #FFFFFF;
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 12px;
            border-radius: 0.5rem;
            justify-content: center;
            align-items: flex-start;
            border: 1px solid var(--border-color-primary-gray);
            background: #FFFFFF;
            cursor: pointer;
            font-family: inherit;
            text-align: left;
            overflow: hidden;
            white-space: nowrap;
            transition: all .25s ease-out;
        }
        .cb-cat-tile:hover {
            border-color: var(--data-color-primary);
        }
        .cb-cat-tile svg {
            width: 32px;
            height: 32px;
            color: var(--data-color-gray-light);
            flex: none;
            transition: color .2s;
        }
        .cb-cat-tile.is-compact {
            flex: 0 0 auto;
            min-width: 60px;
        }
        .cb-cat-tile span {
            font-size: 13px;
            font-weight: 400;
            color: var(--data-color-gray-light);
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .cb-cat-tile.active {
            --cb-cut: var(--data-color-primary);
            background: var(--data-color-primary);
            border-color: var(--data-color-primary);
            box-shadow: 0px 2px 5px 0px rgba(0, 0, 0, 0.1);
        }
        .cb-cat-tile.active svg { color: var(--data-color-primary-text); }
        .cb-cat-tile.active span { color: var(--data-color-primary-text); font-weight: 700; }

        .cb-section-heading {
            font-size: 15px;
            font-weight: 400;
            color: var(--data-color-gray-light);
        }

        /* Gateway Grid: 3 full rows (3*76 + 2*8 + 8 padding = 252px) without clipping */
        .cb-gw-scroll {
            min-height: 192px;
            max-height: 256px;
            overflow-y: auto;
            padding: 4px;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: #CBD5E1 transparent;
        }
        .cb-gw-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }
        .cb-gw-tile {
            position: relative;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            border: 1px solid var(--border-color-primary-gray);
            border-radius: 0.5rem;
            background: #FFFFFF;
            cursor: pointer;
            overflow: hidden;
            transition: border-color .25s, box-shadow .2s, background .2s;
        }
        .cb-gw-tile:hover {
            border-color: var(--data-color-primary);
        }
        .cb-gw-tile.selected {
            border-color: var(--data-color-primary);
            background: var(--data-color-tertiary);
            box-shadow: inset 0 0 0 1px var(--data-color-primary);
        }
        .cb-gw-tile img {
            max-width: 84%;
            max-height: 60px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .cb-gw-tile[data-gw-slug*="bkash"] img { transform: scale(1.18); }
        .cb-gw-tile[data-gw-slug*="nagad"] img { transform: scale(1.22); }
        .cb-gw-tile[data-gw-slug*="upay"] img { transform: scale(1.28); }
        .cb-gw-tile[data-gw-slug*="visamastercard"] img { transform: scale(1.20); }
        .cb-gw-tile[data-gw-slug*="rocket"] img { transform: scale(1.16); }
        .cb-gw-badges {
            position: absolute;
            top: 0;
            right: 0;
            display: inline-flex;
            border-radius: 0 7px 0 5px;
            overflow: hidden;
            pointer-events: none;
        }
        .cb-gw-badge {
            padding: 1px 4px;
            font-size: 8.5px;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
        }
        .cb-gw-badge.is-discount { background: #059669; color: #FFFFFF; }
        .cb-gw-badge.is-fee { background: #FFF7ED; color: #C2410C; border-left: 1px solid #FED7AA; border-bottom: 1px solid #FED7AA; }

        .cb-empty-gw {
            grid-column: 1 / -1;
            text-align: center;
            padding: 36px 12px;
            color: var(--data-color-neutral-500);
            font-size: 13px;
            border: 1px dashed var(--border-color-primary-gray);
            border-radius: 0.5rem;
        }

        /* Pay Button + Terms */
        .cb-pay-section {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: auto;
        }
        .cb-pay-btn {
            width: 100%;
            padding: 13px;
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 500;
            border: 0;
            border-radius: 0.5rem;
            background: var(--data-color-disable-gray);
            color: var(--text-color-disable-gray);
            cursor: not-allowed;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all .15s;
            font-variant-numeric: tabular-nums;
        }
        .cb-pay-btn.ready {
            background: var(--data-color-primary);
            color: var(--data-color-primary-text);
            cursor: pointer;
        }
        .cb-pay-btn.ready:hover { filter: brightness(0.94); }

        .cb-terms {
            text-align: center;
            color: var(--data-color-gray-light);
            font-size: 12.5px;
            line-height: 1.45;
            margin-bottom: 12px;
        }
        .cb-terms .cb-tos { color: #5B9BD5; }

        /* Right Footer */
        .cb-right-foot {
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .cb-powered {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #6B7280;
        }
        .cb-powered-badge {
            background: var(--data-color-primary);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 3px;
            letter-spacing: 0.02em;
        }
        .cb-secured {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #6B7280;
        }
        .cb-sec-pill {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 10px;
            font-weight: 600;
            color: #059669;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            padding: 1.5px 6px;
            border-radius: 4px;
        }

        /* Modals */
        .cb-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .cb-overlay.open { display: flex; }
        .cb-modal {
            width: 100%;
            max-width: 400px;
            background: #FFFFFF;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }
        .cb-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .cb-modal-head h3 { font-size: 16px; font-weight: 600; color: var(--data-color-secondary); }
        .cb-modal-close {
            width: 28px; height: 28px; border-radius: 6px; border: 0;
            background: transparent; color: var(--data-color-neutral-500); cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; font-size: 14px;
        }
        .cb-modal-close:hover { background: #F3F4F6; color: var(--data-color-secondary); }
        .cb-support-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: 8px; text-decoration: none;
            margin-bottom: 8px; font-size: 13.5px; font-weight: 500;
            border: 1px solid var(--border-color-primary-gray);
            color: var(--data-color-secondary);
            transition: box-shadow .15s, border-color .15s;
        }
        .cb-support-item:hover { border-color: var(--data-color-primary); box-shadow: 0 2px 6px rgba(0,0,0,0.06); }
        .cb-support-item small { display: block; font-size: 12px; color: var(--data-color-neutral-500); margin-top: 1px; }
        .cb-faq-list { display: flex; flex-direction: column; gap: 6px; max-height: 280px; overflow-y: auto; }
        .cb-faq-item { border: 1px solid var(--border-color-primary-gray); border-radius: 8px; background: #FAFAFA; overflow: hidden; }
        .cb-faq-item summary { list-style: none; cursor: pointer; padding: 10px 12px; font-size: 13px; font-weight: 500; color: var(--data-color-secondary); display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .cb-faq-item summary::-webkit-details-marker { display: none; }
        .cb-faq-item summary::after { content: '+'; font-size: 15px; color: var(--data-color-neutral-500); }
        .cb-faq-item[open] summary::after { content: '−'; color: var(--data-color-primary); }
        .cb-faq-body { padding: 0 12px 10px; font-size: 12.5px; color: var(--data-color-gray-light); line-height: 1.55; }
        .cb-modal-actions { display: flex; gap: 10px; margin-top: 18px; }
        .cb-modal-actions button {
            flex: 1; height: 40px; border-radius: 8px; border: 0;
            font-family: inherit; font-size: 13.5px; font-weight: 500; cursor: pointer;
        }
        .cb-btn-muted { background: #F3F4F6; color: #374151; }
        .cb-btn-danger { background: #DC2626; color: #FFFFFF; }
        .cb-btn-primary { background: var(--data-color-primary); color: var(--data-color-primary-text); }

        .cb-toast {
            position: fixed;
            bottom: 22px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: rgba(0, 0, 0, 0.8);
            color: #FFFFFF;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 400;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s, transform .2s;
            z-index: 10001;
        }
        .cb-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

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

        .cb-mob-foot { display: none; }
        .cb-mob-sheet-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9990;
            background: rgba(15, 23, 42, 0.45);
            opacity: 0;
            transition: opacity .22s ease;
        }
        .cb-mob-sheet-overlay.open {
            display: block;
            opacity: 1;
        }
        .cb-mob-sheet {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9991;
            background: #FFFFFF;
            border-radius: 0 0 14px 14px;
            padding: 16px 20px 14px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.22);
            transform: translateY(-110%);
            transition: transform .26s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .cb-mob-sheet.open {
            transform: translateY(0);
            pointer-events: auto;
        }
        .cb-mob-sheet-top {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 14px;
        }
        .cb-mob-sheet-close {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: transparent;
            border: 0;
            border-bottom: 1px dashed var(--data-color-secondary);
            padding: 0 0 2px;
            font-family: inherit;
            font-size: 12.5px;
            color: var(--data-color-secondary);
            cursor: pointer;
        }
        .cb-mob-sheet-handle {
            width: 52px;
            height: 4px;
            border-radius: 999px;
            background: #D1D5DB;
            margin: 18px auto 0;
        }

        /* MOBILE LAYOUT (< 768px) */
        @media (max-width: 767px) {
            body {
                padding: 0;
                background: #FFFFFF;
                background-image: none;
                align-items: flex-start;
            }
            .cb-shell {
                max-width: 100%;
                border-radius: 0;
                box-shadow: none;
                flex-direction: column;
                padding: 14px 16px 24px;
                min-height: 100vh;
            }
            .cb-left {
                width: 100%;
                padding: 0;
                border-right: 0;
            }
            .cb-left-top { gap: 12px; margin-bottom: 14px; }
            .cb-left-upper { gap: 12px; }
            .cb-logo, .cb-logo-fallback { width: 32px; height: 32px; }
            .cb-trx span { word-break: break-all; }
            .cb-paying-box { cursor: pointer; padding: 14px 16px; }
            .cb-mob-chevron { display: inline-flex; }
            .cb-left.is-expanded .cb-mob-chevron { transform: rotate(180deg); }
            .cb-details-wrap { display: none; }
            .cb-offers { display: none; }
            .cb-left-foot { display: none; }

            .cb-right {
                width: 100%;
                padding: 0;
                flex: 1;
                display: flex;
                flex-direction: column;
            }
            .cb-welcome-row { display: none; }
            .cb-right-top { gap: 14px; flex: 0 0 auto; }
            .cb-cat-tile { padding: 10px 8px; }
            .cb-cat-tile svg { width: 28px; height: 28px; }
            .cb-gw-scroll { max-height: none; overflow-y: visible; min-height: 0; padding: 2px; }
            .cb-gw-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
            .cb-gw-tile { height: 74px; padding: 4px; }
            .cb-gw-tile img { max-width: 86%; max-height: 54px; }
            .cb-right-foot {
                height: auto;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                margin-top: 8px;
            }
            .cb-mob-foot {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding-top: 20px;
                margin-top: auto;
                border-top: 0;
            }
        }
        @media (max-width: 374px) {
            .cb-gw-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <div class="cb-shell">
        <!-- LEFT COLUMN -->
        <div class="cb-left" id="cb-left-panel">
            <div class="cb-left-top">
                <div class="cb-left-upper">
                    <div class="cb-head">
                        <div class="cb-head-left">
                            <button type="button" class="cb-back-btn" id="cb-open-cancel" title="Go back" aria-label="Go back">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                            </button>
                            <?php if ($brandLogo !== ''): ?>
                                <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>" class="cb-logo">
                            <?php else: ?>
                                <div class="cb-logo-fallback"><?= htmlspecialchars(strtoupper(substr($brandName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="cb-brand-meta">
                                <h2 class="cb-brand-name"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="cb-trx-row">
                                    <div class="cb-trx" id="cb-copy-trx" title="Copy transaction ID">
                                        <span>Trx ID: <?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="11" viewBox="0 0 448 512" fill="currentColor" style="flex-shrink:0;opacity:.8;"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"/></svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if ($expiryMin > 0): ?>
                            <span class="cb-timer <?= $isExpired ? 'is-danger' : ($remainingSec <= 60 ? 'is-danger' : ($remainingSec <= 120 ? 'is-warn' : '')) ?>" id="cb-timer">
                                <?= $isExpired ? '00:00' : sprintf('%02d:%02d', floor($remainingSec / 60), $remainingSec % 60) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="cb-amount-wrap">
                        <button type="button" class="cb-paying-box" id="cb-paying-toggle">
                            <p class="cb-paying-label"><?= htmlspecialchars($T['you_are_paying'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="cb-paying-amt-row">
                                <p class="cb-paying-amt" id="cb-top-amount"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></p>
                                <span class="cb-mob-chevron" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </span>
                            </div>
                        </button>

                        <div class="cb-details-wrap">
                            <div class="cb-breakdown">
                                <div class="cb-row">
                                    <span class="k"><?= htmlspecialchars($T['subtotal'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="val"><?= htmlspecialchars($subtotalStr, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="cb-row" id="cb-fee-row">
                                    <span class="k"><?= htmlspecialchars($T['charge'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="val" id="cb-fee-val"><?= htmlspecialchars($feeStr, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="cb-row" id="cb-disc-row" style="<?= $discount > 0 ? '' : 'display:none;' ?>">
                                    <span class="k"><?= htmlspecialchars($T['discount'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="val" id="cb-disc-val" style="color:#059669;">-<?= htmlspecialchars($discountStr, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <hr class="cb-hr">
                                <div class="cb-row">
                                    <span class="k"><?= htmlspecialchars($T['total_amount'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="val" id="cb-total-val"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>

                            <?php if ($custName !== '' || $custEmail !== '' || $custPhone !== ''): ?>
                            <div class="cb-cust">
                                <div class="cb-cust-title"><?= htmlspecialchars($T['customer_details'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($custName !== ''): ?>
                                <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['name'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') ?></span></div>
                                <?php endif; ?>
                                <?php if ($custEmail !== ''): ?>
                                <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['email'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8') ?></span></div>
                                <?php endif; ?>
                                <?php if ($custPhone !== ''): ?>
                                <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['phone'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custPhone, ENT_QUOTES, 'UTF-8') ?></span></div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="cb-offers">
                    <div class="cb-offers-head">
                        <h3 class="cb-offers-title"><?= htmlspecialchars($T['special_offers'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="cb-offers-sub"><?= htmlspecialchars($T['offers_sub'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="cb-offers-body">
                        <?php if (!empty($offer_gateways)): ?>
                            <div class="cb-offer-list">
                                <?php foreach ($offer_gateways as $ogw):
                                    $ofd = (float)($ogw['fixed_discount'] ?? 0);
                                    $opd = (float)($ogw['percentage_discount'] ?? 0);
                                    $oparts = [];
                                    if ($opd > 0) $oparts[] = rtrim(rtrim(number_format($opd, 2, '.', ''), '0'), '.') . '%';
                                    if ($ofd > 0) $oparts[] = $curSymbol . rtrim(rtrim(number_format($ofd, 2, '.', ''), '0'), '.');
                                ?>
                                    <div class="cb-offer-item" data-pick-gw="<?= htmlspecialchars($ogw['gateway_id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span><?= htmlspecialchars($ogw['_label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="cb-offer-badge"><?= htmlspecialchars(implode(' + ', $oparts) . ' ' . $T['off_label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="cb-offers-empty">
                                <svg width="36" height="36" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 14l12-6 12 6-12 6-12-6Z"/><path d="M6 14v10l12 6 12-6V14"/><path d="M18 20v10"/><path d="M3 10l3 4M33 10l-3 4"/></svg>
                                <span><?= htmlspecialchars($T['no_offers'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <footer class="cb-left-foot">
                <div class="cb-foot-links">
                    <button type="button" class="cb-link-btn" data-open="cb-support-modal"><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="button" class="cb-link-btn" data-open="cb-faq-modal"><?= htmlspecialchars($T['faq'], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
                <div class="cb-lang-wrap">
                    <button type="button" class="cb-lang-btn" aria-haspopup="listbox" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="2.2" y="2.2" width="10.2" height="10.2" rx="2" stroke="currentColor" stroke-width="1.6" fill="#FFFFFF"/>
                            <text x="7.3" y="10.2" text-anchor="middle" font-size="8.2" font-weight="600" font-family="Hind Siliguri,sans-serif" fill="currentColor">অ</text>
                            <rect x="11.2" y="11.2" width="10.6" height="10.6" rx="2.2" fill="currentColor"/>
                            <text x="16.5" y="19.3" text-anchor="middle" font-size="8.6" font-weight="600" font-family="Rubik,sans-serif" fill="#FFFFFF">A</text>
                            <path d="M15.2 3.2c2.8.3 5 2.4 5.4 5.2m0 0-1.6-1.3m1.6 1.3 1-1.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8.8 20.8c-2.8-.3-5-2.4-5.4-5.2m0 0 1.6 1.3m-1.6-1.3-1 1.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="cb-lang-txt"><?= htmlspecialchars($curLangLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        <svg class="cb-lang-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="cb-lang-menu" role="listbox">
                        <button type="button" class="cb-lang-opt <?= $curLangCode === 'en' ? 'active' : '' ?>" onclick="window.location.replace('?lang=en')">English</button>
                        <button type="button" class="cb-lang-opt <?= $curLangCode === 'bn' ? 'active' : '' ?>" onclick="window.location.replace('?lang=bn')">বাংলা</button>
                    </div>
                </div>
            </footer>
        </div>

        <!-- RIGHT COLUMN -->
        <div class="cb-right">
            <div class="cb-right-top">
                <div class="cb-welcome-row">
                    <span class="cb-welcome-text"><?= htmlspecialchars($T['welcome'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <?php if (count($all_gateways) >= 1):
                    $q1 = $all_gateways[0];
                    foreach ($all_gateways as $candGw) {
                        $candHay = ($candGw['slug'] ?? '') . ' ' . ($candGw['name'] ?? '') . ' ' . ($candGw['display'] ?? '');
                        if (preg_match('/bangla[\s\-_]*qr/i', $candHay)) {
                            $q1 = $candGw;
                            break;
                        }
                    }
                ?>
                <div class="cb-quick-row">
                    <button type="button" class="cb-quick-btn is-primary-quick" data-quick-gw="<?= htmlspecialchars($q1['gateway_id'], ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($q1['_label'], ENT_QUOTES, 'UTF-8') ?>">
                        <span><?= ($curLangCode === 'bn') ? 'ওয়ান ট্যাপ' : 'One Tap' ?></span>
                        <img src="<?= htmlspecialchars($q1['_logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($q1['_label'], ENT_QUOTES, 'UTF-8') ?>">
                    </button>
                </div>
                <div class="cb-or-divider">
                    <div class="cb-or-line"></div>
                    <span class="cb-or-text"><?= ($curLangCode === 'bn') ? 'অথবা' : 'Or' ?></span>
                    <div class="cb-or-line"></div>
                </div>
                <?php endif; ?>

                <div class="cb-cats" role="tablist" aria-label="Payment categories">
                    <button type="button" class="cb-cat-tile <?= $defaultCat === 'all' ? 'active' : '' ?>" data-cat="all" role="tab">
                        <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="6" width="22" height="16" rx="2.5" fill="currentColor"/><rect x="3" y="10" width="22" height="2.6" fill="var(--cb-cut)"/><rect x="6" y="16.5" width="6" height="2" rx="1" fill="var(--cb-cut)"/></svg>
                        <span><?= htmlspecialchars($T['all'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <?php if ($has_mfs): ?>
                    <button type="button" class="cb-cat-tile <?= $defaultCat === 'mfs' ? 'active' : '' ?>" data-cat="mfs" role="tab">
                        <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="7" y="2.5" width="14" height="23" rx="2.8" fill="currentColor"/><circle cx="14" cy="5.4" r="0.9" fill="var(--cb-cut)"/><rect x="11.5" y="22.4" width="5" height="1.3" rx="0.65" fill="var(--cb-cut)"/><circle cx="14" cy="14" r="4.8" fill="var(--cb-cut)"/><text x="14" y="17.1" text-anchor="middle" font-size="8.6" font-weight="700" font-family="Rubik,Hind Siliguri,sans-serif" fill="currentColor">৳</text></svg>
                        <span><?= htmlspecialchars($T['mfs'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <?php endif; ?>
                    <?php if ($has_bank): ?>
                    <button type="button" class="cb-cat-tile" data-cat="bank" role="tab">
                        <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 4L3.5 10.2C3.1 10.45 3.28 11 3.75 11H24.25C24.72 11 24.9 10.45 24.5 10.2L14 4Z" fill="currentColor"/><circle cx="14" cy="8.4" r="1.15" fill="var(--cb-cut)"/><rect x="6.5" y="13" width="3.2" height="7.5" rx="0.8" fill="currentColor"/><rect x="12.4" y="13" width="3.2" height="7.5" rx="0.8" fill="currentColor"/><rect x="18.3" y="13" width="3.2" height="7.5" rx="0.8" fill="currentColor"/><rect x="4" y="22" width="20" height="2.4" rx="1.2" fill="currentColor"/></svg>
                        <span><?= htmlspecialchars($T['bank'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <?php endif; ?>
                    <?php if ($has_global): ?>
                    <button type="button" class="cb-cat-tile is-compact" data-cat="global" role="tab">
                        <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="4.5" y="4.5" width="8.2" height="8.2" rx="2.2" fill="currentColor"/><rect x="15.3" y="4.5" width="8.2" height="8.2" rx="2.2" fill="currentColor"/><rect x="4.5" y="15.3" width="8.2" height="8.2" rx="2.2" fill="currentColor"/><rect x="15.5" y="15.6" width="2" height="7.6" rx="1" fill="currentColor"/><rect x="18.6" y="15.6" width="2" height="7.6" rx="1" fill="currentColor"/><rect x="21.7" y="15.6" width="2" height="7.6" rx="1" fill="currentColor"/></svg>
                        <span><?= htmlspecialchars($T['global'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <?php endif; ?>
                </div>

                <h3 class="cb-section-heading" id="cb-section-heading"><?= htmlspecialchars($defaultCat === 'mfs' ? $T['pay_mfs'] : $T['pay_all'], ENT_QUOTES, 'UTF-8') ?></h3>

                <div class="cb-gw-scroll">
                    <div class="cb-gw-grid" id="cb-gw-grid">
                        <?php if (empty($all_gateways)): ?>
                            <div class="cb-empty-gw"><?= htmlspecialchars($T['no_methods'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php else: ?>
                            <?php foreach ($all_gateways as $gw):
                                $fixD = (float)($gw['fixed_discount'] ?? 0);
                                $pctD = (float)($gw['percentage_discount'] ?? 0);
                                $fixC = (float)($gw['fixed_charge'] ?? 0);
                                $pctC = (float)($gw['percentage_charge'] ?? 0);
                                $dParts = [];
                                if ($pctD > 0) $dParts[] = rtrim(rtrim(number_format($pctD, 2, '.', ''), '0'), '.') . '%';
                                if ($fixD > 0) $dParts[] = $curSymbol . rtrim(rtrim(number_format($fixD, 2, '.', ''), '0'), '.');
                                $cParts = [];
                                if ($pctC > 0) $cParts[] = rtrim(rtrim(number_format($pctC, 2, '.', ''), '0'), '.') . '%';
                                if ($fixC > 0) $cParts[] = $curSymbol . rtrim(rtrim(number_format($fixC, 2, '.', ''), '0'), '.');
                                $initVisible = ($defaultCat === 'all' || $gw['_cat'] === $defaultCat);
                            ?>
                                <div class="cb-gw-tile"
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
                                    <?php if (!empty($dParts) || !empty($cParts)): ?>
                                    <div class="cb-gw-badges">
                                        <?php if (!empty($dParts)): ?><span class="cb-gw-badge is-discount">-<?= htmlspecialchars(implode(' ', $dParts), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                        <?php if (!empty($cParts)): ?><span class="cb-gw-badge is-fee">+<?= htmlspecialchars(implode('+', $cParts), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <img src="<?= htmlspecialchars($gw['_logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gw['_label'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="cb-pay-section">
                    <button type="button" class="cb-pay-btn" id="cb-pay-btn" disabled><?= htmlspecialchars($T['pay_prefix'] . $totalStr . $T['pay_suffix'], ENT_QUOTES, 'UTF-8') ?></button>
                    <p class="cb-terms"><?= htmlspecialchars($T['terms_before'], ENT_QUOTES, 'UTF-8') ?><span class="cb-tos"><?= htmlspecialchars($T['terms_link'], ENT_QUOTES, 'UTF-8') ?></span><?= htmlspecialchars($T['terms_after'] . $brandName . ($T['terms_end'] ?? '.'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <footer class="cb-right-foot">
                <div class="cb-powered">
                    <span><?= htmlspecialchars($T['powered_by'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="cb-powered-badge"><?= htmlspecialchars($watermark, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="cb-secured">
                    <span><?= htmlspecialchars($T['secured_by'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="cb-sec-pill">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        SSL
                    </span>
                </div>
            </footer>

            <div class="cb-mob-foot">
                <div class="cb-foot-links">
                    <button type="button" class="cb-link-btn" data-open="cb-support-modal"><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="button" class="cb-link-btn" data-open="cb-faq-modal"><?= htmlspecialchars($T['faq'], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
                <div class="cb-lang-wrap">
                    <button type="button" class="cb-lang-btn" aria-haspopup="listbox" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="2.2" y="2.2" width="10.2" height="10.2" rx="2" stroke="currentColor" stroke-width="1.6" fill="#FFFFFF"/>
                            <text x="7.3" y="10.2" text-anchor="middle" font-size="8.2" font-weight="600" font-family="Hind Siliguri,sans-serif" fill="currentColor">অ</text>
                            <rect x="11.2" y="11.2" width="10.6" height="10.6" rx="2.2" fill="currentColor"/>
                            <text x="16.5" y="19.3" text-anchor="middle" font-size="8.6" font-weight="600" font-family="Rubik,sans-serif" fill="#FFFFFF">A</text>
                            <path d="M15.2 3.2c2.8.3 5 2.4 5.4 5.2m0 0-1.6-1.3m1.6 1.3 1-1.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8.8 20.8c-2.8-.3-5-2.4-5.4-5.2m0 0 1.6 1.3m-1.6-1.3-1 1.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="cb-lang-txt"><?= htmlspecialchars($curLangLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        <svg class="cb-lang-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="cb-lang-menu" role="listbox">
                        <button type="button" class="cb-lang-opt <?= $curLangCode === 'en' ? 'active' : '' ?>" onclick="window.location.replace('?lang=en')">English</button>
                        <button type="button" class="cb-lang-opt <?= $curLangCode === 'bn' ? 'active' : '' ?>" onclick="window.location.replace('?lang=bn')">বাংলা</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Top Slide-Down Order Details Sheet -->
    <div class="cb-mob-sheet-overlay" id="cb-mob-sheet-overlay"></div>
    <div class="cb-mob-sheet" id="cb-mob-sheet" aria-hidden="true">
        <div class="cb-mob-sheet-top">
            <button type="button" class="cb-mob-sheet-close" id="cb-mob-sheet-close">
                <span><?= ($curLangCode === 'bn') ? 'বন্ধ করুন' : 'Close' ?></span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <div class="cb-breakdown">
            <div class="cb-row">
                <span class="k"><?= htmlspecialchars($T['subtotal'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="val"><?= htmlspecialchars($subtotalStr, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="cb-row">
                <span class="k"><?= htmlspecialchars($T['charge'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="val" id="cb-mob-fee-val"><?= htmlspecialchars($feeStr, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="cb-row" id="cb-mob-disc-row" style="<?= $discount > 0 ? '' : 'display:none;' ?>">
                <span class="k"><?= htmlspecialchars($T['discount'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="val" id="cb-mob-disc-val" style="color:#059669;">-<?= htmlspecialchars($discountStr, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <hr class="cb-hr">
            <div class="cb-row">
                <span class="k"><?= htmlspecialchars($T['total_amount'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="val" id="cb-mob-total-val"><?= htmlspecialchars($totalStr, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
        <?php if ($custName !== '' || $custEmail !== '' || $custPhone !== ''): ?>
        <div class="cb-cust">
            <div class="cb-cust-title"><?= htmlspecialchars($T['customer_details'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php if ($custName !== ''): ?>
            <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['name'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php endif; ?>
            <?php if ($custEmail !== ''): ?>
            <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['email'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php endif; ?>
            <?php if ($custPhone !== ''): ?>
            <div class="cb-cust-row"><span class="k"><?= htmlspecialchars($T['phone'], ENT_QUOTES, 'UTF-8') ?></span><span class="v"><?= htmlspecialchars($custPhone, ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="cb-mob-sheet-handle" aria-hidden="true"></div>
    </div>

    <!-- Support Modal -->
    <div class="cb-overlay" id="cb-support-modal">
        <div class="cb-modal">
            <div class="cb-modal-head">
                <h3><?= htmlspecialchars($T['support'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cb-modal-close" data-close="cb-support-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($support['whatsapp']) && $support['whatsapp'] !== '--'): ?>
                <a class="cb-support-item" target="_blank" rel="noopener" href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $support['whatsapp']), ENT_QUOTES, 'UTF-8') ?>?text=<?= rawurlencode('Hello, I need help with payment ' . $txRef) ?>">
                    <div>WhatsApp<small><?= htmlspecialchars($support['whatsapp'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['telegram']) && $support['telegram'] !== '--' && $support['telegram'] !== 'https://t.me/--'): ?>
                <a class="cb-support-item" target="_blank" rel="noopener" href="<?= htmlspecialchars($support['telegram'], ENT_QUOTES, 'UTF-8') ?>">
                    <div>Telegram<small><?= htmlspecialchars(str_replace('https://t.me/', '@', $support['telegram']), ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <?php if (!empty($support['email']) && $support['email'] !== '--'): ?>
                <a class="cb-support-item" href="mailto:<?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Payment Help - ' . $txRef) ?>">
                    <div>Email<small><?= htmlspecialchars($support['email'], ENT_QUOTES, 'UTF-8') ?></small></div>
                </a>
            <?php endif; ?>
            <p style="font-size:12px;color:#64748B;margin-top:10px;text-align:center;">Reference: <strong><?= htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') ?></strong></p>
        </div>
    </div>

    <!-- FAQ Modal -->
    <div class="cb-overlay" id="cb-faq-modal">
        <div class="cb-modal">
            <div class="cb-modal-head">
                <h3><?= htmlspecialchars($T['faq_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <button type="button" class="cb-modal-close" data-close="cb-faq-modal" aria-label="Close">✕</button>
            </div>
            <?php if (!empty($cbBrandFaqs)): ?>
                <div class="cb-faq-list">
                    <?php foreach ($cbBrandFaqs as $fq): ?>
                        <details class="cb-faq-item">
                            <summary><?= htmlspecialchars((string)($fq['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></summary>
                            <div class="cb-faq-body"><?= nl2br(htmlspecialchars((string)($fq['description'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="font-size:13px;color:#64748B;text-align:center;padding:16px 0;"><?= htmlspecialchars($T['no_faq'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancel Modal -->
    <div class="cb-overlay" id="cb-cancel-modal">
        <div class="cb-modal" style="text-align:center;">
            <h3 style="font-size:16.5px;font-weight:600;margin-bottom:8px;"><?= htmlspecialchars($T['cancel_title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p style="font-size:13.5px;color:#64748B;line-height:1.55;"><?= htmlspecialchars($T['cancel_desc'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="cb-modal-actions">
                <button type="button" class="cb-btn-muted" data-close="cb-cancel-modal"><?= htmlspecialchars($T['go_back'], ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="cb-btn-danger" onclick="location.href='?cancel'"><?= htmlspecialchars($T['yes_cancel'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>

    <?php if ($expiryMin > 0): ?>
    <div class="cb-overlay <?= $isExpired ? 'open' : '' ?>" id="cb-expired-modal">
        <div class="cb-modal" style="text-align:center;">
            <div style="width:52px;height:52px;border-radius:50%;background:#FEE2E2;color:#DC2626;display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
            </div>
            <h3 style="font-size:16.5px;font-weight:600;margin-bottom:8px;"><?= htmlspecialchars($T['expired_title'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p style="font-size:13px;color:#64748B;line-height:1.55;">This checkout session has expired after <?= (int)$expiryMin ?> minute<?= $expiryMin === 1 ? '' : 's' ?>. Please start a new payment.</p>
            <?php
                $cb_expired_return = '';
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
                        $cb_expired_return = $candUrl;
                        break;
                    }
                }
                if ($cb_expired_return === '') {
                    $cb_expired_return = rtrim((string)pp_site_address(), '/') . '/';
                }
            ?>
            <div class="cb-modal-actions">
                <button type="button" class="cb-btn-primary" onclick="window.location.replace(<?= htmlspecialchars(json_encode($cb_expired_return), ENT_QUOTES, 'UTF-8') ?>)"><?= htmlspecialchars($T['return_merchant'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="cb-toast" id="cb-toast">Copied!</div>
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
        var CUR_SYMBOL = <?= json_encode($curSymbol) ?>;
        var HEADINGS = {
            all: <?= json_encode($T['pay_all']) ?>,
            mfs: <?= json_encode($T['pay_mfs']) ?>,
            bank: <?= json_encode($T['pay_bank']) ?>,
            global: <?= json_encode($T['pay_global']) ?>
        };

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

        function showToast(msg) {
            if (typeof window.createToast === 'function') {
                window.createToast({
                    title: 'Copied!',
                    description: msg,
                    type: 'success',
                    timeout: 2600
                });
                return;
            }
            var el = document.getElementById('cb-toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.add('show');
            setTimeout(function () { el.classList.remove('show'); }, 1800);
        }

        function fmtMoney(n) {
            var v = Math.max(0, Math.round(n * 100) / 100);
            var parts = v.toFixed(2).split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return CUR_SYMBOL + parts.join('.');
        }

        var payingToggle = document.getElementById('cb-paying-toggle');
        var leftPanel = document.getElementById('cb-left-panel');
        var mobSheet = document.getElementById('cb-mob-sheet');
        var mobOverlay = document.getElementById('cb-mob-sheet-overlay');
        var mobClose = document.getElementById('cb-mob-sheet-close');

        function setMobSheet(open) {
            if (!mobSheet || !mobOverlay) return;
            mobSheet.classList.toggle('open', open);
            mobSheet.setAttribute('aria-hidden', open ? 'false' : 'true');
            mobOverlay.classList.toggle('open', open);
            if (leftPanel) leftPanel.classList.toggle('is-expanded', open);
        }
        if (payingToggle) {
            payingToggle.addEventListener('click', function () {
                if (window.innerWidth <= 767) {
                    setMobSheet(!mobSheet.classList.contains('open'));
                }
            });
        }
        if (mobClose) mobClose.addEventListener('click', function () { setMobSheet(false); });
        if (mobOverlay) mobOverlay.addEventListener('click', function () { setMobSheet(false); });

        // Custom upward language dropdown
        document.querySelectorAll('.cb-lang-wrap').forEach(function (wrap) {
            var btn = wrap.querySelector('.cb-lang-btn');
            if (!btn) return;
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var willOpen = !wrap.classList.contains('open');
                document.querySelectorAll('.cb-lang-wrap.open').forEach(function (w) {
                    w.classList.remove('open');
                    var b = w.querySelector('.cb-lang-btn');
                    if (b) b.setAttribute('aria-expanded', 'false');
                });
                if (willOpen) {
                    wrap.classList.add('open');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        });
        document.addEventListener('click', function () {
            document.querySelectorAll('.cb-lang-wrap.open').forEach(function (w) {
                w.classList.remove('open');
                var b = w.querySelector('.cb-lang-btn');
                if (b) b.setAttribute('aria-expanded', 'false');
            });
        });

        var copyTrx = document.getElementById('cb-copy-trx');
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
                showToast(COPIED_MSG);
            });
        }

        var headingEl = document.getElementById('cb-section-heading');
        document.querySelectorAll('.cb-cat-tile').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cat = this.getAttribute('data-cat');
                document.querySelectorAll('.cb-cat-tile').forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                if (headingEl && HEADINGS[cat]) headingEl.textContent = HEADINGS[cat];
                document.querySelectorAll('.cb-gw-tile').forEach(function (tile) {
                    tile.style.display = (cat === 'all' || tile.getAttribute('data-cat') === cat) ? 'flex' : 'none';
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
                requestAnimationFrame(function () {
                    window.location.href = url;
                });
            } else {
                window.location.href = url;
            }
        }

        var payBtn = document.getElementById('cb-pay-btn');
        var topAmtEl = document.getElementById('cb-top-amount');
        var totalValEl = document.getElementById('cb-total-val');
        var feeValEl = document.getElementById('cb-fee-val');
        var discRow = document.getElementById('cb-disc-row');
        var discValEl = document.getElementById('cb-disc-val');
        var mobFeeEl = document.getElementById('cb-mob-fee-val');
        var mobDiscRow = document.getElementById('cb-mob-disc-row');
        var mobDiscEl = document.getElementById('cb-mob-disc-val');
        var mobTotalEl = document.getElementById('cb-mob-total-val');

        function selectGatewayTile(tile) {
            if (!tile) return;
            document.querySelectorAll('.cb-gw-tile').forEach(function (c) { c.classList.remove('selected'); });
            tile.classList.add('selected');
            selectedGw = tile.getAttribute('data-gw-id') || '';
            selectedGwSlug = tile.getAttribute('data-gw-slug') || '';
            selectedGwApi = tile.getAttribute('data-gw-api') === '1';

            var fixD = parseFloat(tile.getAttribute('data-fix-disc') || '0') || 0;
            var pctD = parseFloat(tile.getAttribute('data-pct-disc') || '0') || 0;
            var fixC = parseFloat(tile.getAttribute('data-fix-chg') || '0') || 0;
            var pctC = parseFloat(tile.getAttribute('data-pct-chg') || '0') || 0;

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
            if (feeValEl) feeValEl.textContent = fmtMoney(calcChg);
            if (mobFeeEl) mobFeeEl.textContent = fmtMoney(calcChg);
            if (discRow && discValEl) {
                discRow.style.display = calcDisc > 0 ? '' : 'none';
                discValEl.textContent = '-' + fmtMoney(calcDisc);
            }
            if (mobDiscRow && mobDiscEl) {
                mobDiscRow.style.display = calcDisc > 0 ? '' : 'none';
                mobDiscEl.textContent = '-' + fmtMoney(calcDisc);
            }
            if (topAmtEl) topAmtEl.textContent = totalLabel;
            if (totalValEl) totalValEl.textContent = totalLabel;
            if (mobTotalEl) mobTotalEl.textContent = totalLabel;
            if (payBtn && selectedGw) {
                payBtn.disabled = false;
                payBtn.classList.add('ready');
                payBtn.textContent = PAY_PREFIX + totalLabel + PAY_SUFFIX;
            }
        }

        document.querySelectorAll('.cb-gw-tile').forEach(function (tile) {
            tile.addEventListener('click', function () {
                selectGatewayTile(this);
            });
            tile.addEventListener('dblclick', function () {
                var gw = this.getAttribute('data-gw-id');
                var slug = this.getAttribute('data-gw-slug') || '';
                var isApi = this.getAttribute('data-gw-api') === '1';
                if (gw) navigateToGateway(gw, slug, isApi);
            });
        });

        document.querySelectorAll('.cb-offer-item[data-pick-gw]').forEach(function (el) {
            el.addEventListener('click', function () {
                var gid = this.getAttribute('data-pick-gw');
                var allTab = document.querySelector('.cb-cat-tile[data-cat="all"]');
                if (allTab) allTab.click();
                var target = document.querySelector('.cb-gw-tile[data-gw-id="' + gid + '"]');
                if (target) {
                    selectGatewayTile(target);
                    target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        });

        document.querySelectorAll('.cb-quick-btn[data-quick-gw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var gid = this.getAttribute('data-quick-gw');
                var target = document.querySelector('.cb-gw-tile[data-gw-id="' + gid + '"]');
                if (target) {
                    selectGatewayTile(target);
                    navigateToGateway(selectedGw, selectedGwSlug, selectedGwApi);
                }
            });
        });

        if (payBtn) {
            payBtn.addEventListener('click', function () {
                if (!selectedGw) return;
                navigateToGateway(selectedGw, selectedGwSlug, selectedGwApi);
            });
        }

        var cancelBtn = document.getElementById('cb-open-cancel');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                var m = document.getElementById('cb-cancel-modal');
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
        document.querySelectorAll('.cb-overlay').forEach(function (ov) {
            ov.addEventListener('click', function (e) {
                if (e.target === ov && ov.id !== 'cb-expired-modal') ov.classList.remove('open');
            });
        });

        <?php if ($expiryMin > 0): ?>
        var remaining = <?= (int)$remainingSec ?>;
        var timerEl = document.getElementById('cb-timer');
        var expModal = document.getElementById('cb-expired-modal');
        function pad(v) { return v < 10 ? '0' + v : String(v); }
        function renderTimer() {
            if (remaining <= 0) {
                if (timerEl) {
                    timerEl.textContent = '00:00';
                    timerEl.className = 'cb-timer is-danger';
                }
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
