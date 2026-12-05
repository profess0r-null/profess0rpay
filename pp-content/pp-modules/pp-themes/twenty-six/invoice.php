<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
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

    $seoTitle      = trim($data['options']['seo_title'] ?? '');
    $seoDesc       = trim($data['options']['seo_description'] ?? '');
    $seoKey        = trim($data['options']['seo_keywords'] ?? '');

    $bgStyle = 'background-color:var(--pp-dark-soft, #f4f4f5);';
    if (!empty($data['options']['enable_bg_image']) && $data['options']['enable_bg_image'] === 'enabled' && !empty($data['options']['background_image'])) {
        $bgImage = ppSafeInvoiceBackground($data['options']['background_image']);
        $bgStyle = "background-image: url('{$bgImage}'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed;";
    }

    $invId         = (string)($data['invoice']['iid'] ?? $data['invoice']['invoice_id'] ?? '');
    $invStatus     = strtolower(trim((string)($data['invoice']['status'] ?? 'unpaid')));
    $invCurrency   = trim((string)($data['invoice']['currency'] ?? ''));
    $statusLabel   = $data['lang']['badge_' . $invStatus] ?? ucfirst($invStatus);
    $statusClass   = in_array($invStatus, ['paid', 'unpaid', 'refunded', 'canceled'], true) ? $invStatus : 'unpaid';

    $subtotal      = $data['totals']['subTotal'] ?? 0;
    $totalDiscount = $data['totals']['discount'] ?? 0;
    $totalVAT      = $data['totals']['vat'] ?? 0;
    $shippingFee   = $data['invoice']['shippingFee'] ?? 0;
    $grandTotal    = $data['totals']['grandTotal'] ?? 0;

    $cleanField = function ($v) {
        $s = trim((string)($v ?? ''));
        return ($s === '' || $s === '--') ? '' : $s;
    };

    $dueDate       = $cleanField($data['invoice']['due_date'] ?? '') ?: '—';
    $payMethod     = ($invStatus === 'paid') ? $cleanField($data['invoice']['gateway'] ?? '') : '';
    $brandEmail    = $cleanField($data['brand']['support']['email'] ?? '');
    $brandPhone    = $cleanField($data['brand']['support']['phone'] ?? '');
    $custName      = $cleanField($data['invoice']['customer']['name'] ?? '') ?: 'Customer';
    $custEmail     = $cleanField($data['invoice']['customer']['email'] ?? '');
    $custMobile    = $cleanField($data['invoice']['customer']['mobile'] ?? '');
    $invNote       = $cleanField($data['invoice']['note'] ?? '');

    $addrParts = array_filter([
        $cleanField($data['brand']['address']['street'] ?? ''),
        trim(implode(' - ', array_filter([
            $cleanField($data['brand']['address']['city'] ?? ''),
            $cleanField($data['brand']['address']['postal'] ?? ''),
        ]))),
        $cleanField($data['brand']['address']['country'] ?? ''),
    ]);
    $brandAddress = implode(', ', $addrParts);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($data['brand']['locale']['language'] ?? ($_SESSION['ui_language'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?>" dir="<?= pp_lang_dir($data['brand']['locale']['language'] ?? null) ?>">
<head>
    <?php pp_browser_error_script('invoice'); ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo htmlspecialchars(($seoTitle !== '' && $seoTitle !== '--') ? $seoTitle : ($data['lang']['invoice'] . ' - ' . $data['brand']['name']), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($data['brand']['favicon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    <?php echo pp_assets('head'); ?>
    <?php
        if ($seoTitle !== '' && $seoTitle !== '--') {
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

    ?>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--pp-dark-ink, #18181b);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .inv-wrap {
            max-width: 880px;
            margin: 32px auto 48px;
            padding: 0 16px;
        }

        .inv-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .inv-ref-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 9px;
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            font-size: 13px;
            font-weight: 500;
            color: var(--pp-dark-muted, #52525b);
            max-width: 100%;
        }
        .inv-ref-pill code {
            font-family: inherit;
            font-weight: 600;
            color: var(--pp-dark-ink, #09090b);
            background: transparent;
            padding: 0;
            word-break: break-all;
        }
        .inv-copy-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--pp-dark-muted, #71717a);
            cursor: pointer;
            padding: 0;
            flex: none;
            transition: background .15s, color .15s;
        }
        .inv-copy-btn:hover { background: var(--pp-dark-blue-bg, #eff6ff); color: var(--pp-dark-blue, #2563eb); }
        .inv-copy-btn svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
        .inv-topbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .inv-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            height: 38px;
            padding: 0 15px;
            border-radius: 9px;
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            background: var(--pp-dark-surface, #ffffff);
            color: var(--pp-dark-ink, #18181b);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
            transition: background .15s, border-color .15s, transform .1s;
        }
        .inv-btn:hover { background: var(--pp-dark-soft, #fafafa); border-color: var(--pp-dark-line-strong, #d4d4d8); color: var(--pp-dark-ink, #09090b); }
        .inv-btn svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .inv-btn.primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(37,99,235,.28);
        }
        .inv-btn.primary:hover { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }
        .inv-btn.icon-only { width: 38px; padding: 0; }
        .inv-btn:disabled { opacity: .65; cursor: not-allowed; }

        .inv-sheet {
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 16px;
            box-shadow: 0 12px 36px -12px rgba(9,9,11,.08), 0 2px 6px rgba(9,9,11,.03);
            overflow: hidden;
        }
        .inv-accent-bar {
            height: 4px;
            background: linear-gradient(90deg, #2563eb 0%, #3b82f6 100%);
        }
        .inv-header {
            padding: 32px 36px 26px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--pp-dark-line, #f1f5f9);
        }
        .inv-brand-logo {
            height: 42px;
            width: auto;
            max-width: 190px;
            object-fit: contain;
            display: block;
            margin-bottom: 10px;
        }
        .inv-brand-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--pp-dark-ink, #09090b);
            margin: 0;
        }
        .inv-brand-meta {
            margin: 3px 0 0;
            font-size: 13px;
            color: var(--pp-dark-muted, #71717a);
            line-height: 1.5;
            word-break: break-word;
        }
        .inv-head-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }
        .inv-doc-title {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -.02em;
            color: var(--pp-dark-ink, #09090b);
            line-height: 1.1;
        }
        .inv-doc-id {
            margin: 0;
            font-size: 13px;
            font-weight: 500;
            color: var(--pp-dark-muted, #71717a);
            word-break: break-all;
        }
        .inv-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 13px;
            border-radius: 9999px;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
            border: 1px solid transparent;
        }
        .inv-status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }
        .inv-status.paid     { background: var(--pp-dark-green-bg, #ecfdf5); border-color: var(--pp-dark-green-line, #bbf7d0); color: var(--pp-dark-green, #059669); }
        .inv-status.unpaid   { background: var(--pp-dark-amber-bg, #fffbeb); border-color: var(--pp-dark-amber-line, #fde68a); color: var(--pp-dark-amber, #b45309); }
        .inv-status.refunded { background: var(--pp-dark-blue-bg, #eff6ff); border-color: var(--pp-dark-blue-line, #bfdbfe); color: var(--pp-dark-blue, #2563eb); }
        .inv-status.canceled { background: var(--pp-dark-red-bg, #fff1f2); border-color: var(--pp-dark-red-line, #fecdd3); color: var(--pp-dark-red, #dc2626); }

        .inv-body { padding: 28px 36px 32px; }

        .inv-meta-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            padding: 16px 20px;
            border-radius: 12px;
            background: var(--pp-dark-soft, #fafafa);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            margin-bottom: 24px;
        }
        .inv-meta-strip.has-method {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .inv-meta-item { min-width: 0; }
        .inv-meta-label {
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--pp-dark-muted, #71717a);
            margin-bottom: 4px;
        }
        .inv-meta-val {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--pp-dark-ink, #09090b);
            word-break: break-word;
            font-variant-numeric: tabular-nums;
        }
        .inv-meta-val.is-total { color: var(--pp-dark-blue, #2563eb); font-weight: 700; }
        .inv-meta-val.is-paid  { color: var(--pp-dark-green, #059669); font-weight: 700; }

        .inv-parties {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .inv-party-card {
            padding: 18px 20px;
            border-radius: 12px;
            background: var(--pp-dark-surface, #ffffff);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            min-width: 0;
        }
        .inv-party-kicker {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--pp-dark-muted, #71717a);
            margin-bottom: 8px;
        }
        .inv-party-kicker svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .inv-party-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--pp-dark-ink, #09090b);
            margin: 0 0 6px;
            word-break: break-word;
        }
        .inv-party-detail {
            font-size: 13.5px;
            color: var(--pp-dark-muted, #52525b);
            line-height: 1.55;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .inv-table-wrap {
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 28px;
        }
        .inv-table-scroll { width: 100%; overflow-x: auto; }
        .inv-table {
            width: 100%;
            border-collapse: collapse;
            font-variant-numeric: tabular-nums;
        }
        .inv-table thead th {
            background: var(--pp-dark-soft, #fafafa);
            color: var(--pp-dark-muted, #71717a);
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            padding: 12px 16px;
            border-bottom: 1px solid var(--pp-dark-line, #e4e4e7);
            white-space: nowrap;
        }
        .inv-table tbody td {
            padding: 15px 16px;
            font-size: 14.5px;
            color: var(--pp-dark-ink, #27272a);
            border-bottom: 1px solid var(--pp-dark-line, #f1f5f9);
            vertical-align: middle;
        }
        .inv-table tbody tr:last-child td { border-bottom: 0; }
        .inv-table tbody tr:hover { background: var(--pp-dark-soft, #fafafa); }
        .inv-item-desc { font-weight: 600; color: var(--pp-dark-ink, #09090b); }
        .inv-num { text-align: right; white-space: nowrap; }
        .inv-center { text-align: center; }
        .inv-amount-cell { font-weight: 700; color: var(--pp-dark-ink, #09090b); }

        .inv-bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
            gap: 24px;
            align-items: start;
        }
        .inv-note-box {
            padding: 16px 18px;
            border-radius: 12px;
            background: var(--pp-dark-soft, #fafafa);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
        }
        .inv-note-title {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--pp-dark-muted, #71717a);
            margin: 0 0 6px;
        }
        .inv-note-text {
            margin: 0;
            font-size: 13.5px;
            color: var(--pp-dark-muted, #52525b);
            line-height: 1.6;
            white-space: pre-line;
            word-break: break-word;
        }
        .inv-totals-box {
            padding: 18px 20px;
            border-radius: 12px;
            background: var(--pp-dark-soft, #fafafa);
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            font-variant-numeric: tabular-nums;
        }
        .inv-t-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 6px 0;
            font-size: 14px;
            color: var(--pp-dark-muted, #52525b);
        }
        .inv-t-row strong { font-weight: 600; color: var(--pp-dark-ink, #18181b); }
        .inv-t-row.discount { color: var(--pp-dark-green, #059669); }
        .inv-t-row.discount strong { color: var(--pp-dark-green, #059669); }
        .inv-t-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            padding-top: 14px;
            border-top: 1px solid var(--pp-dark-line, #e4e4e7);
            font-size: 18px;
            font-weight: 800;
            color: var(--pp-dark-ink, #09090b);
        }
        .inv-t-total .val.paid   { color: var(--pp-dark-green, #059669); }
        .inv-t-total .val.unpaid { color: var(--pp-dark-blue, #2563eb); }

        .inv-footer {
            padding: 22px 36px;
            background: var(--pp-dark-soft, #fafafa);
            border-top: 1px solid var(--pp-dark-line, #e4e4e7);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .inv-footer-info {
            font-size: 13px;
            color: var(--pp-dark-muted, #71717a);
            line-height: 1.55;
        }
        .inv-footer-info strong { color: var(--pp-dark-ink, #18181b); font-weight: 600; }
        .inv-footer-note {
            margin: 6px 0 0;
            font-size: 12px;
            color: #a1a1aa;
        }
        .inv-footer-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        #modal-language .modal-dialog { max-width: 400px; }
        #modal-language .modal-content {
            border: 1px solid var(--pp-dark-line, #e4e4e7);
            border-radius: 14px;
            box-shadow: 0 24px 55px -14px rgba(9,9,11,.24);
            overflow: hidden;
        }
        #modal-language .modal-header { padding: 16px 20px; border-bottom: 1px solid var(--pp-dark-line, #e4e4e7); }
        #modal-language .modal-title { font-size: 15.5px; font-weight: 600; color: var(--pp-dark-ink, #09090b); }
        #modal-language .modal-body { padding: 18px 20px; }
        #modal-language .modal-footer { padding: 12px 20px; background: var(--pp-dark-soft, #fafafa); border-top: 1px solid var(--pp-dark-line, #e4e4e7); }
        #modal-language .form-select { height: 40px; border-radius: 8px; border-color: var(--pp-dark-line, #e4e4e7); font-size: 14px; }
        #modal-language .form-select:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.14); }

        @media screen and (max-width: 768px) {
            .inv-wrap { margin: 16px auto 32px; padding: 0 12px; }
            .inv-header { padding: 24px 20px 20px; }
            .inv-head-right { align-items: flex-start; text-align: left; }
            .inv-body { padding: 20px; }
            .inv-meta-strip, .inv-meta-strip.has-method { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .inv-parties, .inv-bottom-grid { grid-template-columns: 1fr; }
            .inv-footer { padding: 18px 20px; }
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            html, body { background: var(--pp-dark-surface, #ffffff) !important; margin: 0 !important; padding: 0 !important; }
            .inv-wrap { max-width: 100% !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .inv-sheet { border: 1px solid var(--pp-dark-line, #e4e4e7) !important; border-radius: 12px !important; box-shadow: none !important; break-inside: avoid; page-break-inside: avoid; }
            .no-print { display: none !important; }
            .inv-header { padding: 20px 24px 16px !important; }
            .inv-brand-logo { height: 34px !important; margin-bottom: 6px !important; }
            .inv-doc-title { font-size: 22px !important; }
            .inv-body { padding: 18px 24px 20px !important; }
            .inv-meta-strip { padding: 12px 16px !important; margin-bottom: 16px !important; grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
            .inv-meta-strip.has-method { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
            .inv-parties { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 14px !important; margin-bottom: 18px !important; break-inside: avoid; page-break-inside: avoid; }
            .inv-party-card { padding: 14px 16px !important; }
            .inv-table-wrap { margin-bottom: 18px !important; }
            .inv-table thead th { padding: 9px 12px !important; }
            .inv-table tbody td { padding: 11px 12px !important; font-size: 13.5px !important; }
            .inv-bottom-grid { grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr) !important; gap: 18px !important; break-inside: avoid; page-break-inside: avoid; }
            .inv-note-box, .inv-totals-box { padding: 14px 16px !important; break-inside: avoid; page-break-inside: avoid; }
            .inv-t-total { margin-top: 8px !important; padding-top: 10px !important; font-size: 16px !important; }
            .inv-footer { padding: 14px 24px !important; break-inside: avoid; page-break-inside: avoid; }
            .inv-accent-bar, .inv-status, .inv-meta-strip, .inv-table thead th, .inv-note-box, .inv-totals-box, .inv-footer {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars(pp_site_address(), ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
</head>
<body style="<?= htmlspecialchars($bgStyle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <div class="inv-wrap">

        <div class="inv-topbar no-print">
            <div class="inv-ref-pill">
                <span><?php echo htmlspecialchars($data['lang']['invoice'], ENT_QUOTES, 'UTF-8'); ?></span>
                <code>#<?php echo htmlspecialchars($invId, ENT_QUOTES, 'UTF-8'); ?></code>
                <button type="button" class="inv-copy-btn" id="inv-copy-id" data-copy="<?php echo htmlspecialchars($invId, ENT_QUOTES, 'UTF-8'); ?>" title="Copy Invoice ID" aria-label="Copy Invoice ID">
                    <svg viewBox="0 0 24 24"><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/></svg>
                </button>
            </div>
            <div class="inv-topbar-actions">
                <button type="button" class="inv-btn" onclick="window.print()">
                    <svg viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h2"/><path d="M17 9V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v4"/><rect x="7" y="13" width="10" height="8" rx="1"/></svg>
                    <?php echo htmlspecialchars($data['lang']['print_invoice'], ENT_QUOTES, 'UTF-8'); ?>
                </button>
                <?php if ($invStatus === 'unpaid'): ?>
                <form action="" method="POST" id="form" enctype="multipart/form-data" style="margin:0;">
                    <?php pp_renderFormFields('invoice', $data); ?>
                    <button type="submit" id="payButton" class="inv-btn primary">
                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h.01M11 15h2"/></svg>
                        <?php echo htmlspecialchars($data['lang']['pay_now'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="inv-sheet">
            <div class="inv-accent-bar"></div>

            <div class="inv-header">
                <div>
                    <?php if (!empty($data['brand']['logo'])): ?>
                        <img src="<?php echo htmlspecialchars($data['brand']['logo'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($data['brand']['name'], ENT_QUOTES, 'UTF-8'); ?>" class="inv-brand-logo">
                    <?php endif; ?>
                    <h2 class="inv-brand-name"><?php echo htmlspecialchars($data['brand']['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <?php if ($brandEmail !== '' || $brandPhone !== ''): ?>
                        <p class="inv-brand-meta">
                            <?php echo htmlspecialchars(implode(' · ', array_filter([$brandEmail, $brandPhone])), ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="inv-head-right">
                    <h1 class="inv-doc-title"><?php echo htmlspecialchars(strtoupper($data['lang']['invoice']), ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="inv-doc-id">#<?php echo htmlspecialchars($invId, ENT_QUOTES, 'UTF-8'); ?></p>
                    <span class="inv-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <div class="inv-body">

                <div class="inv-meta-strip<?php echo ($payMethod !== '') ? ' has-method' : ''; ?>">
                    <div class="inv-meta-item">
                        <div class="inv-meta-label"><?php echo htmlspecialchars($data['lang']['invoice_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-meta-val"><?php echo htmlspecialchars($data['invoice']['created_date'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="inv-meta-item">
                        <div class="inv-meta-label"><?php echo htmlspecialchars($data['lang']['due_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-meta-val"><?php echo htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <?php if ($payMethod !== ''): ?>
                    <div class="inv-meta-item">
                        <div class="inv-meta-label"><?php echo htmlspecialchars($data['lang']['payment_method'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-meta-val"><?php echo htmlspecialchars($payMethod, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="inv-meta-item">
                        <div class="inv-meta-label"><?php echo htmlspecialchars(($invStatus === 'paid') ? $data['lang']['total'] : $data['lang']['total_due'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-meta-val <?php echo ($invStatus === 'paid') ? 'is-paid' : 'is-total'; ?>"><?php echo money_round($grandTotal, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>

                <div class="inv-parties">
                    <div class="inv-party-card">
                        <div class="inv-party-kicker">
                            <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4"/><path d="M5 21V10.85M19 21V10.85"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>
                            <?php echo htmlspecialchars($data['lang']['bill_from'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="inv-party-name"><?php echo htmlspecialchars($data['brand']['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-party-detail">
                            <?php if ($brandEmail !== ''): ?><div><?php echo htmlspecialchars($brandEmail, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                            <?php if ($brandPhone !== ''): ?><div><?php echo htmlspecialchars($brandPhone, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                            <?php if ($brandAddress !== ''): ?><div><?php echo htmlspecialchars($brandAddress, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="inv-party-card">
                        <div class="inv-party-kicker">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/></svg>
                            <?php echo htmlspecialchars($data['lang']['bill_to'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="inv-party-name"><?php echo htmlspecialchars($custName, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="inv-party-detail">
                            <?php if ($custEmail !== ''): ?><div><?php echo htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                            <?php if ($custMobile !== ''): ?><div><?php echo htmlspecialchars($custMobile, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="inv-table-wrap">
                    <div class="inv-table-scroll">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th class="inv-center" style="width: 56px;">#</th>
                                    <th><?php echo htmlspecialchars($data['lang']['description'], ENT_QUOTES, 'UTF-8'); ?></th>
                                    <th class="inv-center" style="width: 84px;"><?php echo htmlspecialchars($data['lang']['qty'], ENT_QUOTES, 'UTF-8'); ?></th>
                                    <th class="inv-num" style="width: 150px;"><?php echo htmlspecialchars($data['lang']['unit_price'], ENT_QUOTES, 'UTF-8'); ?></th>
                                    <th class="inv-num" style="width: 150px;"><?php echo htmlspecialchars($data['lang']['amount'], ENT_QUOTES, 'UTF-8'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($data['items'])): $counter = 1; foreach ($data['items'] as $item): ?>
                                <tr>
                                    <td class="inv-center" style="color:var(--pp-dark-muted, #71717a);"><?php echo $counter; ?></td>
                                    <td class="inv-item-desc"><?php echo htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="inv-center"><?php echo htmlspecialchars($item['quantity'] ?? '1', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="inv-num"><?php echo money_round($item['unitPrice'] ?? 0, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="inv-num inv-amount-cell"><?php echo money_round($item['total'] ?? 0, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                                <?php $counter++; endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="inv-bottom-grid">
                    <div>
                        <?php if ($invNote !== ''): ?>
                        <div class="inv-note-box">
                            <h5 class="inv-note-title"><?php echo htmlspecialchars($data['lang']['note'], ENT_QUOTES, 'UTF-8'); ?></h5>
                            <p class="inv-note-text"><?php echo htmlspecialchars($invNote, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="inv-totals-box">
                        <div class="inv-t-row">
                            <span><?php echo htmlspecialchars($data['lang']['subtotal'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo money_round($subtotal, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <?php if ($shippingFee > 0): ?>
                        <div class="inv-t-row">
                            <span><?php echo htmlspecialchars($data['lang']['shipping'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo money_round($shippingFee, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <?php endif; ?>
                        <?php if ($totalVAT > 0): ?>
                        <div class="inv-t-row">
                            <span><?php echo htmlspecialchars($data['lang']['tax'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong><?php echo money_round($totalVAT, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <?php endif; ?>
                        <?php if ($totalDiscount > 0): ?>
                        <div class="inv-t-row discount">
                            <span><?php echo htmlspecialchars($data['lang']['discount'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <strong>-<?php echo money_round($totalDiscount, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="inv-t-total">
                            <span><?php echo htmlspecialchars(($invStatus === 'paid') ? $data['lang']['total'] : $data['lang']['total_due'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="val <?php echo ($invStatus === 'paid') ? 'paid' : 'unpaid'; ?>"><?php echo money_round($grandTotal, 2) . ' ' . htmlspecialchars($invCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="inv-footer">
                <div class="inv-footer-info">
                    <strong><?php echo htmlspecialchars($data['brand']['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <?php if ($brandAddress !== ''): ?>
                        <div><?php echo htmlspecialchars($brandAddress, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>
                    <p class="inv-footer-note"><?php echo htmlspecialchars($data['lang']['no_signature'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-language" data-bs-keyboard="false" tabindex="-1" aria-labelledby="invLangTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="invLangTitle"><?php echo htmlspecialchars($data['lang']['select_language'], ENT_QUOTES, 'UTF-8'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="model-languages" class="form-label" style="font-size:13.5px;font-weight:500;"><?php echo htmlspecialchars($data['lang']['language'], ENT_QUOTES, 'UTF-8'); ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="model-languages" onchange="hitLanguage()">
                        <option value="" selected><?php echo htmlspecialchars($data['lang']['select_a_language'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php foreach ($data['supported_languages'] ?? [] as $code => $language): ?>
                            <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="inv-btn" data-bs-dismiss="modal"><?php echo htmlspecialchars($data['lang']['close'], ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <?php echo pp_assets('footer'); ?>

    <script data-cfasync="false">
        function hitLanguage() {
            var language = document.querySelector('#model-languages').value;
            if (language !== '') {
                location.href = '?lang=' + encodeURIComponent(language);
            }
        }

        (function () {
            var copyBtn = document.getElementById('inv-copy-id');
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    var val = this.getAttribute('data-copy') || '';
                    if (!val) return;
                    var el = this, orig = el.innerHTML;
                    var done = function () {
                        el.innerHTML = '<svg viewBox="0 0 24 24" style="stroke:#059669;"><path d="M20 6 9 17l-5-5"/></svg>';
                        setTimeout(function () { el.innerHTML = orig; }, 1400);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(val).then(done);
                    } else {
                        var ta = document.createElement('textarea');
                        ta.value = val; ta.style.position = 'fixed'; ta.style.left = '-9999px';
                        document.body.appendChild(ta); ta.select();
                        try { document.execCommand('copy'); done(); } catch (e) {}
                        document.body.removeChild(ta);
                    }
                });
            }
        })();

        $(document).ready(function () {
            $('#form').on('submit', function (e) {
                e.preventDefault();
                var payButton = document.getElementById('payButton');
                if (!payButton || payButton.disabled) return;
                payButton.disabled = true;
                var payLabel = payButton.innerHTML;
                var formData = $(this).serialize();

                payButton.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

                $.ajax({
                    url: <?php echo json_encode(pp_site_address()); ?>,
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    complete: function () {
                        payButton.disabled = false;
                        payButton.innerHTML = payLabel;
                    },
                    success: function (res) {
                        if (res && res.status == 'true') {
                            location.href = res.redirect;
                        } else {
                            createToast({
                                title: (res && res.title) || <?php echo json_encode($data['lang']['something_wrong']); ?>,
                                description: (res && res.message) || <?php echo json_encode($data['lang']['support_contact_text']); ?>,
                                svg: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>',
                                timeout: 6000
                            });
                        }
                    },
                    error: function () {
                        createToast({
                            title: <?php echo json_encode($data['lang']['something_wrong']); ?>,
                            description: <?php echo json_encode($data['lang']['support_contact_text']); ?>,
                            svg: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>',
                            timeout: 6000
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
