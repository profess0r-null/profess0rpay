<?php

$r_amount      = $receiptData['amount'] ?? '0.00';
$r_currency    = strtoupper((string) ($receiptData['currency'] ?? 'BDT'));
$r_amountHero  = ($r_currency === 'BDT') ? ('৳' . $r_amount) : $r_amount;
$r_trxid       = trim((string) ($receiptData['trxid'] ?? '--'));
$r_invoice     = trim((string) ($receiptData['invoice'] ?? ''));
$r_date        = $receiptData['date'] ?? date('d M Y');
$r_time        = $receiptData['time'] ?? date('h:i A');
$r_method      = trim((string) ($receiptData['method'] ?? 'Payment Gateway'));
$r_methodLogo  = trim((string) ($receiptData['method_logo'] ?? ''));
$r_senderRaw   = trim((string) ($receiptData['sender'] ?? ''));
$r_sender      = ($r_senderRaw === '' || $r_senderRaw === '--' || strpos($r_senderRaw, 'bnc_expect:') === 0 || strpos($r_senderRaw, 'byb_expect:') === 0) ? '' : $r_senderRaw;
$r_merchant    = trim((string) ($receiptData['merchant'] ?? 'Profess0rPay Store'));
$r_status      = trim((string) ($receiptData['status'] ?? 'Completed'));
$r_feeVal      = (float) str_replace(',', '', (string) ($receiptData['fee'] ?? '0'));
$r_feeDisplay  = number_format($r_feeVal, 2) . ' ' . $r_currency;
$r_totalNum    = (float) str_replace(',', '', (string) $r_amount);
$r_receivedDisplay = (($r_currency === 'BDT' && floor($r_totalNum) == $r_totalNum) ? number_format($r_totalNum, 0) : number_format($r_totalNum, 2)) . ' ' . $r_currency;
$r_extraInfo   = is_array($receiptData['source_info'] ?? null) ? $receiptData['source_info'] : [];
$r_lang        = is_array($receiptData['lang'] ?? null) ? $receiptData['lang'] : [];
$r_dir         = ($receiptData['dir'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr';

$r_statusLower = strtolower($r_status);
$h_color    = '#16a34a';
$h_bg       = '#dcfce7';
$h_ring     = '#bbf7d0';
$h_pillText = mb_strtoupper((string) ($r_lang['approved'] ?? 'APPROVED'), 'UTF-8');
$h_title    = $r_lang['payment_completed'] ?? 'Payment Completed';
$h_subtitle = $r_lang['payment_completed_desc'] ?? 'Your payment has been verified and confirmed.';
$h_icon     = '<path d="M5 12l5 5l10 -10" />';

if ($r_statusLower === 'pending') {
    $h_color    = '#d97706';
    $h_bg       = '#fef3c7';
    $h_ring     = '#fde68a';
    $h_pillText = mb_strtoupper((string) ($r_lang['pending_label'] ?? 'PENDING'), 'UTF-8');
    $h_title    = $r_lang['payment_pending'] ?? 'Payment Pending';
    $h_subtitle = $r_lang['payment_pending_desc'] ?? 'Your payment has been received and is awaiting verification.';
    $h_icon     = '<circle cx="12" cy="12" r="9" /><polyline points="12 7 12 12 15 15" />';
} elseif (in_array($r_statusLower, ['canceled', 'failed', 'rejected'], true)) {
    $h_color    = '#dc2626';
    $h_bg       = '#fee2e2';
    $h_ring     = '#fecaca';
    $h_pillText = mb_strtoupper((string) ($r_lang['canceled_label'] ?? $r_status), 'UTF-8');
    $h_title    = $r_lang['payment_canceled'] ?? ('Payment ' . ucfirst($r_status));
    $h_subtitle = $r_lang['payment_canceled_desc'] ?? 'This payment request could not be completed.';
    $h_icon     = '<path d="M18 6l-12 12" /><path d="M6 6l12 12" />';
}
?>
<div id="pp-premium-receipt-container" dir="<?= $r_dir ?>" style="position: fixed; top: -99999px; left: -99999px; width: 680px; overflow: visible; opacity: 0; pointer-events: none; z-index: -1;">
    <div id="pp-premium-receipt" style="width: 680px; padding: 44px 38px; background: linear-gradient(160deg, #f8fafc 0%, #e9eff6 100%); font-family: 'Inter', 'Anek Bangla', sans-serif; box-sizing: border-box; position: relative;">

        <div style="width: 100%; background: #ffffff; border-radius: 26px; box-shadow: 0 24px 50px rgba(15, 23, 42, 0.09), 0 2px 6px rgba(15, 23, 42, 0.04); border: 1px solid rgba(15, 23, 42, 0.06); overflow: hidden; position: relative;">

            <div style="height: 8px; width: 100%; background: <?= $h_color ?>;"></div>

            <div style="padding: 26px 32px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f1f5f9;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 13px; background: <?= $h_bg ?>; color: <?= $h_color ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l2.1 9.2a2 2 0 0 0 1.9 1.4h9.2a2 2 0 0 0 1.9-1.4L22 6H7"></path><circle cx="9" cy="20" r="1"></circle><circle cx="20" cy="20" r="1"></circle></svg>
                    </div>
                    <div>
                        <div style="font-size: 19px; font-weight: 800; color: #0f172a; line-height: 1.2;"><?= htmlspecialchars($r_merchant) ?></div>
                        <div style="font-size: 12.5px; font-weight: 500; color: #64748b; margin-top: 3px;"><?= htmlspecialchars($r_date) ?> &bull; <?= htmlspecialchars($r_time) ?></div>
                    </div>
                </div>
                <div id="receipt-status-val" style="padding: 7px 15px; border-radius: 999px; background: <?= $h_bg ?>; color: <?= $h_color ?>; font-size: 12px; font-weight: 800; letter-spacing: 0.08em;">
                    <?= htmlspecialchars($h_pillText) ?>
                </div>
            </div>

            <div style="padding: 46px 32px 38px; text-align: center;">
                <div id="receipt-icon-container" style="width: 82px; height: 82px; background: <?= $h_bg ?>; border: 6px solid <?= $h_ring ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-sizing: border-box;">
                    <svg id="receipt-icon-svg" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="<?= $h_color ?>" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><?= $h_icon ?></svg>
                </div>

                <h1 id="receipt-title" style="color: #0f172a; font-size: 30px; font-weight: 800; margin: 0 0 8px; letter-spacing: -0.02em;"><?= htmlspecialchars($h_title) ?></h1>
                <div id="receipt-subtitle" style="color: #64748b; font-size: 15.5px; font-weight: 500; margin: 0 0 28px;"><?= htmlspecialchars($h_subtitle) ?></div>

                <div style="display: inline-block; padding: 14px 34px; border-radius: 50px; background: #f8fafc; border: 1.5px solid #e2e8f0; text-align: center;">
                    <span style="font-size: 42px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; line-height: 1.2; vertical-align: middle;"><?= htmlspecialchars($r_amountHero) ?></span><span style="font-size: 17px; font-weight: 700; color: #64748b; line-height: 1.2; vertical-align: middle; margin-left: 8px;"><?= htmlspecialchars($r_currency) ?></span>
                </div>
            </div>

            <div style="position: relative; height: 30px; display: flex; align-items: center;">
                <div style="position: absolute; left: -15px; width: 30px; height: 30px; border-radius: 50%; background: #eef2f7;"></div>
                <div style="position: absolute; right: -15px; width: 30px; height: 30px; border-radius: 50%; background: #eef2f7;"></div>
                <div style="width: 100%; margin: 0 28px; border-top: 2px dashed #e2e8f0;"></div>
            </div>

            <div style="padding: 20px 32px 38px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 18px; padding: 8px 22px;">

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500;"><?= htmlspecialchars($r_lang['payment_method'] ?? 'Payment Method', ENT_QUOTES, 'UTF-8') ?></span>
                        <span style="color: #0f172a; font-size: 15.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                            <?php if ($r_methodLogo !== '' && $r_methodLogo !== '--'): ?>
                                <img src="<?= htmlspecialchars($r_methodLogo, ENT_QUOTES, 'UTF-8') ?>" alt="" style="height: 21px; max-width: 84px; object-fit: contain; border-radius: 4px;">
                            <?php endif; ?>
                            <span><?= htmlspecialchars($r_method) ?></span>
                        </span>
                    </div>

                    <?php if ($r_invoice !== ''): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500; flex-shrink: 0;"><?= htmlspecialchars($r_lang['invoice_id'] ?? 'Invoice ID', ENT_QUOTES, 'UTF-8') ?></span>
                        <span style="color: #0f172a; font-size: 14px; font-weight: 600; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; word-break: break-all; text-align: right;"><?= htmlspecialchars($r_invoice) ?></span>
                    </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500; flex-shrink: 0;"><?= htmlspecialchars($r_lang['transaction_id'] ?? 'Transaction ID', ENT_QUOTES, 'UTF-8') ?></span>
                        <span id="receipt-trxid-val" style="color: #0f172a; font-size: 14px; font-weight: 700; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; word-break: break-all; text-align: right;"><?= htmlspecialchars($r_trxid) ?></span>
                    </div>

                    <?php if ($r_sender !== ''): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500; flex-shrink: 0;"><?= htmlspecialchars($r_lang['sender_account'] ?? 'Sender / Account', ENT_QUOTES, 'UTF-8') ?></span>
                        <span id="receipt-sender-val" style="color: #0f172a; font-size: 14px; font-weight: 600; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; text-align: right;"><?= htmlspecialchars($r_sender) ?></span>
                    </div>
                    <?php else: ?>
                    <span id="receipt-sender-val" style="display:none;">--</span>
                    <?php endif; ?>

                    <?php
                    foreach ($r_extraInfo as $eItem) {
                        $eLabel = trim((string) ($eItem['label'] ?? ''));
                        $eVal   = trim((string) ($eItem['value'] ?? ''));
                        if ($eLabel === '' || $eVal === '') continue;
                        if ($eLabel === 'Binance Order ID' || strtolower($eLabel) === 'payment id' || stripos($eLabel, 'expected') === 0) continue;
                        if ($r_trxid !== '' && $r_trxid !== '--' && strcasecmp($eVal, $r_trxid) === 0) continue;
                        $isMono = (bool) preg_match('/id|ref|trx|txn/i', $eLabel);
                    ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500; flex-shrink: 0;"><?= htmlspecialchars($eLabel) ?></span>
                        <span style="color: #0f172a; font-size: 14px; font-weight: 600;<?= $isMono ? ' font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;' : '' ?> word-break: break-all; text-align: right;"><?= htmlspecialchars($eVal) ?></span>
                    </div>
                    <?php } ?>

                    <?php if ($r_feeVal > 0): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #e2e8f0;">
                        <span style="color: #64748b; font-size: 14.5px; font-weight: 500;"><?= htmlspecialchars($r_lang['processing_fee'] ?? 'Processing Fee', ENT_QUOTES, 'UTF-8') ?></span>
                        <span style="color: #0f172a; font-size: 14.5px; font-weight: 600;"><?= htmlspecialchars($r_feeDisplay) ?></span>
                    </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px 0;">
                        <span style="color: #0f172a; font-size: 15.5px; font-weight: 700;"><?= htmlspecialchars($r_lang['total_paid'] ?? 'Total Paid', ENT_QUOTES, 'UTF-8') ?></span>
                        <span style="color: #0f172a; font-size: 18px; font-weight: 800;"><?= htmlspecialchars($r_receivedDisplay) ?></span>
                    </div>
                </div>
            </div>

            <div style="padding: 22px 32px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; gap: 8px; color: #64748b; font-size: 13.5px; font-weight: 600;">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="<?= $h_color ?>" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a12 12 0 0 0 8.5 3a12 12 0 0 1 -8.5 15a12 12 0 0 1 -8.5 -15a12 12 0 0 0 8.5 -3" /><path d="M9 12l2 2l4 -4" /></svg>
                <span><?= htmlspecialchars($r_lang['verified_digital_receipt'] ?? 'Verified Digital Receipt', ENT_QUOTES, 'UTF-8') ?> &bull; Powered by Profess0rPay</span>
            </div>
        </div>
    </div>
</div>
