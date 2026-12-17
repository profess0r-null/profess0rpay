<?php
    class BanglaQrGateway
    {
        public function info()
        {
            return [
                'title'           => 'Bangla QR',
                'logo'            => 'assets/logo.svg',
                'currency'        => 'BDT',
                'tab'             => 'mfs',
                'gateway_type'    => 'manual',
                'verify_by'       => 'trxid',
                'custom_checkout' => true,
                'sender_key'      => 'banglaqr',
                'sender_type'     => 'Bank',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#006A4E',
                'text_color'     => '#FFFFFF',
                'btn_color'      => '#006A4E',
                'btn_text_color' => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'       => 'verification_mode',
                    'label'      => 'Payment Verification Mode',
                    'type'       => 'bank_verification_radio',
                    'value'      => 'auto',
                    'required'   => true,
                    'full_width' => true,
                    'hint'       => 'Auto Verify matches incoming settlement SMS (amount + account) from your selected Bank or MFS automatically. Manual Review holds payments as Pending until approved.',
                    '_tab'       => 'verification',
                ],
                [
                    'name'     => 'settlement_provider',
                    'label'    => 'Settlement Account Provider',
                    'type'     => 'select',
                    'value'    => '',
                    'required' => true,
                    'options'  => [
                        ''             => 'Select an option',
                        'ab_bank'      => 'AB Bank',
                        'bank_asia'    => 'Bank Asia',
                        'bkash'        => 'bKash',
                        'brac_bank'    => 'BRAC Bank',
                        'cellfin'      => 'CellFin',
                        'city_bank'    => 'City Bank',
                        'dgepay'       => 'DGePay',
                        'dhaka_bank'   => 'Dhaka Bank',
                        'eastern_bank' => 'EBL Bank',
                        'ipay'         => 'iPay',
                        'janata_bank'  => 'Janata Bank',
                        'nagad'        => 'Nagad',
                        'okwallet'     => 'OK Wallet',
                        'pathaopay'    => 'Pathao Pay',
                        'prime_bank'   => 'Prime Bank',
                        'rocket'       => 'Rocket',
                        'telecash'     => 'TallyPay',
                        'tap'          => 'Tap',
                        'ucb_bank'     => 'UCB Bank',
                        'upay'         => 'Upay',
                    ],
                    'hint'     => "The MFS or bank account that receives this QR's payments. Deposits are matched against that provider's SMS, so it must match the account the QR belongs to.",
                    '_tab'     => 'verification',
                ],
                [
                    'name'     => 'require_sender_last4',
                    'label'    => 'Verify Sender Last 4 Digits',
                    'type'     => 'select',
                    'value'    => 'disable',
                    'required' => false,
                    'options'  => [
                        'disable' => 'Disable (Default — Amount only)',
                        'enable'  => 'Enable (Ask customer last 4 digits before QR)',
                    ],
                    'hint'     => 'When enabled in Auto Verify mode, customers enter the last 4 digits of the wallet or bank account they will pay from before viewing the QR code. Incoming settlement SMS must match both amount and those 4 digits.',
                    '_tab'     => 'verification',
                ],
                [
                    'name'     => 'unique_amount',
                    'label'    => 'Unique Amount (Anti-Conflict)',
                    'type'     => 'select',
                    'value'    => 'enable',
                    'required' => false,
                    'options'  => [
                        'enable'  => 'Enable (Auto +0.15 to +0.99 on concurrent orders)',
                        'disable' => 'Disable (Exact order amount only)',
                    ],
                    'hint'     => 'When Dynamic Bangla QR and Auto Verify are active, concurrent checkouts for the same amount automatically get a unique paisa suffix (+0.15, +0.20, etc.) so every payment verifies instantly without conflict.',
                    '_tab'     => 'verification',
                ],
                [
                    'name'        => 'merchant_name',
                    'label'       => 'Merchant Display Name',
                    'type'        => 'text',
                    'required'    => true,
                    'placeholder' => 'e.g. Profess0r Shop',
                    'hint'        => 'Shown on the BanglaQR checkout card.',
                    '_tab'        => 'account',
                ],
                [
                    'name'        => 'account_number',
                    'label'       => 'Settlement Account / Mobile Number',
                    'type'        => 'text',
                    'required'    => false,
                    'placeholder' => 'Optional — Bank A/C or MFS number for Auto SMS matching',
                    'hint'        => 'Used to match masked account numbers in Bank SMS when Auto Verify is active.',
                    '_tab'        => 'account',
                ],
                [
                    'name'     => 'emv_payload',
                    'label'    => 'EMVCo Payload',
                    'type'     => 'hidden',
                    'required' => false,
                    '_tab'     => 'media',
                ],
                [
                    'name'     => 'qr_code',
                    'label'    => 'QR Code',
                    'type'     => 'image',
                    'required' => true,
                    'hint'     => 'Upload your BanglaQR image. Exact checkout amount is embedded automatically.',
                    '_tab'     => 'media',
                ],
            ];
        }

        public function supported_languages()
        {
            return [
                'en' => 'English',
                'bn' => 'বাংলা',
            ];
        }

        public function lang_text()
        {
            return [
                '1' => [
                    'en' => 'Open any BanglaQR supported app (bKash, Nagad, Rocket, Upay, Bank App)',
                    'bn' => 'যেকোনো BanglaQR সাপোর্টেড অ্যাপ (বিকাশ, নগদ, রকেট, উপায় বা ব্যাংক অ্যাপ) খুলুন',
                ],
                '2' => [
                    'en' => 'Scan the BanglaQR code below and confirm the exact amount',
                    'bn' => 'নিচের BanglaQR কোডটি স্ক্যান করে সঠিক পরিমাণ পেমেন্ট করুন',
                ],
                'enter_transaction_id' => [
                    'en' => 'Enter Transaction / Reference ID',
                    'bn' => 'ট্রানজেকশন / রেফারেন্স আইডি লিখুন',
                ],
            ];
        }

        /**
         * Compute standard EMVCo CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF).
         */
        public static function crc16Ccitt(string $payload): string
        {
            $crc = 0xFFFF;
            $len = strlen($payload);
            for ($i = 0; $i < $len; $i++) {
                $crc ^= (ord($payload[$i]) << 8);
                for ($b = 0; $b < 8; $b++) {
                    if ($crc & 0x8000) {
                        $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                    } else {
                        $crc = ($crc << 1) & 0xFFFF;
                    }
                }
            }
            return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
        }

        /**
         * Parse a raw EMVCo BanglaQR payload, inject Dynamic Point-of-Initiation (01=12),
         * exact checkout amount (Tag 54), BDT currency (53=050 if missing), and recalculate CRC (Tag 63).
         */
        public static function buildDynamicEmvPayload(string $rawPayload, float $amount): string
        {
            $raw = trim(preg_replace('/[\r\n]+/', '', $rawPayload));
            if ($raw === '' || strlen($raw) < 20 || strpos($raw, '000201') !== 0) {
                return '';
            }

            $fields = [];
            $pos = 0;
            $len = strlen($raw);
            while ($pos + 4 <= $len) {
                $tag = substr($raw, $pos, 2);
                $valLenStr = substr($raw, $pos + 2, 2);
                if (!ctype_digit($tag) || !ctype_digit($valLenStr)) {
                    return '';
                }
                $valLen = (int)$valLenStr;
                $pos += 4;
                if ($pos + $valLen > $len) {
                    return '';
                }
                $val = substr($raw, $pos, $valLen);
                $pos += $valLen;
                if ($tag === '63') {
                    // Strip existing CRC; we will compute a fresh CRC at the end
                    break;
                }
                $fields[$tag] = $val;
            }

            if (!isset($fields['00'])) {
                return '';
            }

            // Set Point of Initiation Method to Dynamic (12) when amount > 0
            if ($amount > 0) {
                $fields['01'] = '12';
            }
            if (!isset($fields['53'])) {
                $fields['53'] = '050'; // ISO 4217 BDT
            }

            $amtFormatted = number_format($amount, 2, '.', '');
            $out = '';
            $amtInjected = false;
            foreach ($fields as $tag => $val) {
                if ($tag === '54') {
                    if ($amount > 0) {
                        $out .= '54' . str_pad((string)strlen($amtFormatted), 2, '0', STR_PAD_LEFT) . $amtFormatted;
                        $amtInjected = true;
                    }
                    continue;
                }
                $out .= $tag . str_pad((string)strlen($val), 2, '0', STR_PAD_LEFT) . $val;
                if ($tag === '53' && $amount > 0 && !isset($fields['54']) && !$amtInjected) {
                    $out .= '54' . str_pad((string)strlen($amtFormatted), 2, '0', STR_PAD_LEFT) . $amtFormatted;
                    $amtInjected = true;
                }
            }
            if ($amount > 0 && !$amtInjected) {
                $out .= '54' . str_pad((string)strlen($amtFormatted), 2, '0', STR_PAD_LEFT) . $amtFormatted;
            }

            $out .= '6304';
            return $out . self::crc16Ccitt($out);
        }

        public function process_payment($data = [])
        {
            $primaryColor = '#006A4E';
            $accentRed    = '#F42A41';
            $siteUrl      = rtrim((string)pp_site_address(), '/');
            $logoUrl      = $siteUrl . '/pp-content/pp-modules/pp-gateways/banglaqr/assets/logo.svg';
            if (!empty($data['gateway']['logo']) && $data['gateway']['logo'] !== '--') {
                $logoUrl = $data['gateway']['logo'];
            }

            $rawAmtNum = (float)money_round($data['transaction']['local_net_amount'] ?? 0, 2);
            $emvRaw      = trim((string)($data['options']['emv_payload'] ?? ''));
            if ($emvRaw === '--') $emvRaw = '';
            $hasDynamicBase = ($emvRaw !== '');
            $gatewayIdRaw = (string)($data['gateway']['gateway_id'] ?? '');
            if ($hasDynamicBase && function_exists('pp_resolve_banglaqr_unique_amount')) {
                $rawAmtNum = pp_resolve_banglaqr_unique_amount($data['transaction'] ?? [], $gatewayIdRaw, $data['options'] ?? [], $rawAmtNum, true);
            }
            $amtDisplay = (floor($rawAmtNum) == $rawAmtNum)
                ? number_format($rawAmtNum, 0, '.', '')
                : number_format($rawAmtNum, 2, '.', '');
            $currency = htmlspecialchars((string)($data['transaction']['local_currency'] ?? 'BDT'), ENT_QUOTES, 'UTF-8');

            $merchantName = trim((string)($data['options']['merchant_name'] ?? ''));
            if ($merchantName === '' || $merchantName === '--') {
                $merchantName = trim((string)($data['brand']['name'] ?? 'Merchant'));
            }
            $brandFavicon = trim((string)($data['brand']['favicon'] ?? ''));
            if ($brandFavicon === '--') $brandFavicon = '';
            $brandLogo = trim((string)($data['brand']['logo'] ?? ''));
            if ($brandLogo === '--') $brandLogo = '';
            $brandIcon = $brandFavicon !== '' ? $brandFavicon : $brandLogo;

            $dynamicEmv  = $emvRaw !== '' ? self::buildDynamicEmvPayload($emvRaw, $rawAmtNum) : '';
            $staticQrUrl = trim((string)($data['options']['qr_code'] ?? ''));
            if ($staticQrUrl === '--') $staticQrUrl = '';
            $isDynamic   = ($dynamicEmv !== '');

            $isAutoMode  = (($data['options']['verification_mode'] ?? 'auto') === 'auto');
            $requireLast4 = ($isAutoMode && (($data['options']['require_sender_last4'] ?? 'disable') === 'enable'));

            $bqrBrandId = $data['transaction']['brand_id'] ?? ($data['brand']['id'] ?? '');
            $bqrExpiryMin = function_exists('get_env') ? intval(get_env('checkout_expiry_time', $bqrBrandId, '15')) : 15;
            if ($bqrExpiryMin <= 0) $bqrExpiryMin = 15;
            $bqrRemainingSec = $bqrExpiryMin * 60;
            if (!empty($data['transaction']['created_date'])) {
                try {
                    $dtCreated = new DateTime($data['transaction']['created_date'], new DateTimeZone('UTC'));
                    $bqrRemainingSec = max(0, ($dtCreated->getTimestamp() + ($bqrExpiryMin * 60)) - time());
                } catch (Exception $e) {
                    $bqrRemainingSec = $bqrExpiryMin * 60;
                }
            }
            $bqrInitMin = str_pad((string)floor($bqrRemainingSec / 60), 2, '0', STR_PAD_LEFT);
            $bqrInitSec = str_pad((string)($bqrRemainingSec % 60), 2, '0', STR_PAD_LEFT);
            $gatewayId   = htmlspecialchars((string)($data['gateway']['gateway_id'] ?? ''), ENT_QUOTES, 'UTF-8');
            $txnRef      = htmlspecialchars((string)($data['transaction']['ref'] ?? ''), ENT_QUOTES, 'UTF-8');
            $csrfToken   = htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
            $checkoutUrl = htmlspecialchars((string)pp_checkout_address(), ENT_QUOTES, 'UTF-8');
            $qrLibUrl    = $siteUrl . '/assets/js/qrcode.min.js';
            $jsQrLibUrl  = $siteUrl . '/assets/js/jsQR.min.js';
?>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="<?php echo htmlspecialchars($qrLibUrl, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php if (!$isDynamic && $staticQrUrl !== ''): ?>
<script src="<?php echo htmlspecialchars($jsQrLibUrl, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php endif; ?>
<style>
.company-logo { display: none !important; }
.bqr-shell {
    width: 100%;
    max-width: 480px;
    margin: 20px auto;
    padding: 20px 24px 20px;
    background: var(--pp-dark-surface, #ffffff);
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    border-radius: 28px;
    box-shadow: 0 10px 50px rgba(0, 0, 0, 0.06);
    font-family: 'Inter', 'Anek Bangla', sans-serif;
    color: var(--pp-dark-ink, #0f172a);
    box-sizing: border-box;
}
.bqr-wait-pill {
    position: relative;
    overflow: hidden;
    transition: background 0.3s ease, border-color 0.3s ease, transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease;
}
.bqr-wait-pill.is-received {
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important;
    border-color: #34d399 !important;
    box-shadow: 0 6px 20px -4px rgba(16, 185, 129, 0.25), 0 0 0 4px rgba(16, 185, 129, 0.12);
    animation: bqrPillPop 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
[data-bs-theme="dark"] .bqr-wait-pill.is-received {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.24) 100%) !important;
    border-color: rgba(52, 211, 153, 0.5) !important;
    box-shadow: 0 6px 22px -4px rgba(16, 185, 129, 0.3), 0 0 0 4px rgba(16, 185, 129, 0.14);
}
.bqr-wait-pill.is-received::before {
    content: "";
    position: absolute;
    left: 0;
    bottom: 0;
    height: 3px;
    width: 100%;
    background: linear-gradient(90deg, #10b981, #059669);
    animation: bqrPillProgress var(--bqr-redir-ms, 3500ms) linear forwards;
}
.bqr-wait-pill.is-received::after {
    content: "";
    position: absolute;
    top: 0;
    left: -60%;
    width: 45%;
    height: 100%;
    background: linear-gradient(100deg, transparent, rgba(255, 255, 255, 0.55), transparent);
    animation: bqrPillSheen 0.85s ease 0.15s forwards;
    pointer-events: none;
}
.bqr-check-badge {
    position: relative;
    width: 24px;
    height: 24px;
    border-radius: 999px;
    background: linear-gradient(135deg, #10b981, #059669);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.35);
    animation: bqrBadgePop 0.42s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
.bqr-check-badge::after {
    content: "";
    position: absolute;
    inset: -4px;
    border-radius: 999px;
    border: 2px solid rgba(16, 185, 129, 0.45);
    animation: bqrBadgeRipple 0.75s ease-out 0.12s forwards;
}
.bqr-check-badge svg {
    width: 13px;
    height: 13px;
    fill: none;
    stroke: currentColor;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.bqr-check-badge path {
    stroke-dasharray: 24;
    stroke-dashoffset: 24;
    animation: bqrDrawTick 0.36s cubic-bezier(0.25, 0.9, 0.35, 1) 0.14s forwards;
}
.bqr-redir-label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    color: #047857;
}
[data-bs-theme="dark"] .bqr-redir-label { color: #6ee7b7; }
.bqr-redir-spin {
    width: 12px;
    height: 12px;
    border-radius: 999px;
    border: 2px solid rgba(5, 150, 105, 0.25);
    border-top-color: #059669;
    animation: bqrSpin 0.7s linear infinite;
}
.bqr-qr-box.is-received {
    border-color: #6ee7b7 !important;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}
@keyframes bqrPillPop {
    0% { transform: scale(0.96); }
    55% { transform: scale(1.025); }
    100% { transform: scale(1); }
}
@keyframes bqrBadgePop {
    0% { transform: scale(0.45); opacity: 0; }
    70% { transform: scale(1.12); opacity: 1; }
    100% { transform: scale(1); opacity: 1; }
}
@keyframes bqrBadgeRipple {
    0% { transform: scale(0.85); opacity: 0.8; }
    100% { transform: scale(1.45); opacity: 0; }
}
@keyframes bqrDrawTick {
    to { stroke-dashoffset: 0; }
}
@keyframes bqrPillProgress {
    from { width: 100%; }
    to { width: 0%; }
}
@keyframes bqrPillSheen {
    to { left: 125%; }
}
@keyframes bqrSpin {
    to { transform: rotate(360deg); }
}
.bqr-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 4px 0 14px;
    border-bottom: 1px solid var(--pp-dark-line, #eef2f6);
}
.bqr-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.bqr-back-btn {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    background: var(--pp-dark-soft, #f8fafc);
    color: var(--pp-dark-ink, #334155);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    flex-shrink: 0;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
.bqr-back-btn:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #2563eb;
}
.bqr-brand-avatar {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--pp-dark-soft, #f8fafc);
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}
.bqr-brand-avatar img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 3px;
}
.bqr-kicker {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--pp-dark-muted, #94a3b8);
    line-height: 1.2;
}
.bqr-merchant {
    font-size: 15px;
    font-weight: 700;
    color: var(--pp-dark-ink, #0f172a);
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.bqr-head-right {
    text-align: right;
    flex-shrink: 0;
}
.bqr-total-amt {
    font-size: 17px;
    font-weight: 800;
    color: var(--pp-dark-ink, #0f172a);
    letter-spacing: -0.02em;
    line-height: 1.25;
}
.bqr-subbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid var(--pp-dark-line, #eef2f6);
}
.bqr-subbar-left {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--pp-dark-ink, #1e293b);
}
.bqr-subbar-left img {
    width: 24px;
    height: 24px;
    object-fit: contain;
    display: block;
}
.bqr-mode-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 999px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.bqr-mode-pill.is-static {
    background: #f1f5f9;
    color: #64748b;
    border-color: #e2e8f0;
}
.bqr-center {
    text-align: center;
    padding: 18px 0 14px;
}
.bqr-title {
    font-size: 15.5px;
    font-weight: 700;
    color: var(--pp-dark-ink, #0f172a);
    margin: 0 0 10px;
    letter-spacing: -0.01em;
}
.bqr-steps {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 500;
    color: var(--pp-dark-muted, #64748b);
    margin-bottom: 16px;
}
.bqr-step-arrow {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #2563eb;
    color: #ffffff;
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.bqr-qr-stage {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #eef2f6;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
}
#bqr-dynamic-canvas {
    width: 256px;
    height: 256px;
    position: relative;
    line-height: 0;
}
#bqr-dynamic-canvas canvas {
    display: block !important;
    width: 256px !important;
    height: 256px !important;
}
#bqr-dynamic-canvas img {
    display: none !important;
}
.bqr-static-img {
    width: 256px;
    height: 256px;
    object-fit: contain;
    display: block;
    border-radius: 6px;
}
.bqr-center-logo {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 54px;
    height: 54px;
    border-radius: 9px;
    background: #ffffff;
    padding: 4px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.14);
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    box-sizing: border-box;
}
.bqr-center-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}
.bqr-dl-fab {
    position: absolute;
    right: -10px;
    bottom: -10px;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 2px solid #ffffff;
    background: #2563eb;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
    transition: transform 0.15s ease, background 0.15s ease;
    padding: 0;
}
.bqr-dl-fab:hover {
    background: #1d4ed8;
    transform: scale(1.06);
}
.bqr-wait-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 14px;
    margin: 14px 0 10px;
    border-radius: 10px;
    background: var(--pp-dark-soft, #f8fafc);
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    font-size: 12.5px;
    color: var(--pp-dark-ink, #1e293b);
}
.bqr-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
    display: inline-block;
    animation: bqrPulse 1.5s ease-in-out infinite;
}
@keyframes bqrPulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.45; transform: scale(0.82); }
}
.bqr-wait-note {
    text-align: center;
    font-size: 12px;
    color: var(--pp-dark-muted, #64748b);
    line-height: 1.55;
    margin: 0 0 12px;
}
.bqr-proof-link {
    color: #2563eb;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
    font-size: 12px;
}
.bqr-proof-link:hover { color: #1d4ed8; }
.bqr-proof-box {
    margin: 4px 0 0;
    padding: 0;
    background: transparent;
    border: none;
    text-align: left;
    animation: bqrSlideIn 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.bqr-proof-box.is-hidden { display: none; }
.bqr-auto-section {
    animation: bqrSlideIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
}
.bqr-auto-section.is-hidden { display: none; }
@keyframes bqrSlideIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.bqr-field-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--pp-dark-ink, #334155);
    margin-bottom: 6px;
}
.bqr-dropzone {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    width: 100%;
    padding: 10px 12px;
    border-radius: 11px;
    border: 1.5px solid var(--pp-dark-line, #e2e8f0);
    background: var(--pp-dark-surface, #ffffff);
    cursor: pointer;
    box-sizing: border-box;
    transition: border-color 0.16s ease, background 0.16s ease;
}
.bqr-dropzone:hover, .bqr-dropzone.has-file {
    border-color: #2563eb;
    background: rgba(37, 99, 235, 0.03);
}
.bqr-dropzone-left {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 13px;
    color: var(--pp-dark-muted, #94a3b8);
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bqr-dropzone.has-file .bqr-dropzone-left {
    color: #059669;
    font-weight: 600;
}
.bqr-browse-pill {
    padding: 5px 12px;
    border-radius: 7px;
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    background: var(--pp-dark-soft, #f8fafc);
    color: var(--pp-dark-ink, #1e293b);
    font-size: 12.5px;
    font-weight: 600;
    flex-shrink: 0;
}
.bqr-drop-hint {
    font-size: 11.5px;
    color: var(--pp-dark-muted, #64748b);
    line-height: 1.45;
    margin: 6px 0 11px;
}
.bqr-input {
    width: 100%;
    height: 42px;
    padding: 0 13px;
    border-radius: 10px;
    border: 1.5px solid var(--pp-dark-line, #e2e8f0);
    background: var(--pp-dark-surface, #ffffff);
    color: var(--pp-dark-ink, #0f172a);
    font-size: 13.5px;
    outline: none;
    box-sizing: border-box;
    margin-bottom: 12px;
}
.bqr-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.bqr-submit-btn {
    width: 100%;
    height: 44px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28);
    transition: transform 0.14s ease, box-shadow 0.14s ease, opacity 0.14s ease;
}
.bqr-submit-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.34);
}
.bqr-submit-btn:disabled { opacity: 0.65; cursor: not-allowed; transform: none; }
.bqr-goback-row {
    text-align: center;
    margin-top: 12px;
    font-size: 12px;
    color: var(--pp-dark-muted, #64748b);
}
.bqr-apps-footer {
    text-align: center;
    padding-top: 10px;
    border-top: 1px solid var(--pp-dark-line, #eef2f6);
}
.bqr-apps-title {
    font-size: 11px;
    font-weight: 600;
    color: var(--pp-dark-muted, #94a3b8);
    margin-bottom: 8px;
}
.bqr-apps-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.bqr-app-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    padding: 0;
    border: none;
    background: transparent;
    overflow: hidden;
    border-radius: 6px;
    transition: transform 0.14s ease;
}
.bqr-app-badge:hover {
    transform: translateY(-1px) scale(1.08);
}
.bqr-app-badge img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transform: scale(1.12);
    display: block;
}
.bqr-app-more {
    font-size: 11px;
    font-weight: 600;
    color: var(--pp-dark-muted, #64748b);
    padding-left: 3px;
}
.bqr-last4-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    animation: bqrModalFade 0.2s ease-out;
}
.bqr-last4-backdrop.is-hidden {
    display: none;
}
.bqr-last4-modal {
    width: 100%;
    max-width: 370px;
    padding: 24px 22px 20px;
    border-radius: 18px;
    background: var(--pp-dark-surface, #ffffff);
    border: 1px solid var(--pp-dark-line, #e2e8f0);
    box-shadow: 0 24px 56px -12px rgba(15, 23, 42, 0.28);
    text-align: center;
    animation: bqrModalPop 0.24s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes bqrModalFade {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes bqrModalPop {
    from { opacity: 0; transform: scale(0.94) translateY(8px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.bqr-qr-flow-wrap.is-locked .bqr-qr-stage {
    filter: blur(8px);
    pointer-events: none;
    user-select: none;
}
.bqr-last4-ico {
    width: 46px;
    height: 46px;
    margin: 0 auto 12px;
    border-radius: 14px;
    background: rgba(37, 99, 235, 0.1);
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.bqr-last4-title {
    margin: 0 0 6px;
    font-size: 16.5px;
    font-weight: 700;
    color: var(--pp-dark-ink, #0f172a);
}
.bqr-last4-desc {
    margin: 0 auto 16px;
    max-width: 300px;
    font-size: 12.5px;
    line-height: 1.5;
    color: var(--pp-dark-muted, #64748b);
}
.bqr-last4-input {
    width: 100%;
    max-width: 230px;
    height: 50px;
    margin: 0 auto 14px;
    display: block;
    text-align: center;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 23px;
    font-weight: 700;
    letter-spacing: 0.38em;
    padding: 0 12px 0 20px;
    border-radius: 12px;
    border: 1.5px solid var(--pp-dark-line, #cbd5e1);
    background: var(--pp-dark-soft, #f8fafc);
    color: var(--pp-dark-ink, #0f172a);
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
}
.bqr-last4-input:focus {
    background: var(--pp-dark-surface, #ffffff);
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}
.bqr-last4-back {
    display: inline-block;
    margin-top: 12px;
    font-size: 12px;
    font-weight: 600;
    color: var(--pp-dark-muted, #64748b);
    text-decoration: none;
}
.bqr-last4-back:hover {
    color: var(--pp-dark-ink, #0f172a);
    text-decoration: underline;
}
.bqr-last4-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    margin: 0 auto 10px;
    border-radius: 999px;
    background: rgba(37, 99, 235, 0.08);
    border: 1px solid rgba(37, 99, 235, 0.22);
    font-size: 12px;
    font-weight: 600;
    color: #1d4ed8;
}
[data-bs-theme="dark"] .bqr-last4-chip {
    background: rgba(59, 130, 246, 0.15);
    border-color: rgba(96, 165, 250, 0.3);
    color: #93c5fd;
}
.bqr-last4-change {
    background: none;
    border: none;
    padding: 0;
    color: inherit;
    text-decoration: underline;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    opacity: 0.85;
}
.bqr-last4-change:hover { opacity: 1; }
.bqr-wn-guide{margin:0 auto 14px;width:100%;max-width:320px;text-align:left;font-size:12px;line-height:1.45;color:var(--pp-dark-ink,#0f172a);background:var(--pp-dark-soft,#f8fafc);border:1px solid var(--pp-dark-line,#e2e8f0);border-radius:12px;padding:8px;box-sizing:border-box;display:flex;flex-direction:column;gap:6px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
.bqr-wn-row{position:relative;display:flex;align-items:center;gap:9px;padding:7px 9px;border-radius:9px;border:1px solid transparent;border-left:3px solid transparent;background:transparent;transition:transform .25s ease}
.bqr-wn-row-ok{animation:bqrWnOk 5s ease-in-out infinite}
.bqr-wn-row-bad{animation:bqrWnBad 5s ease-in-out infinite}
@keyframes bqrWnOk{0%,44%{background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.22);border-left-color:#16a34a;transform:translateX(2px)}54%,94%{background:transparent;border-color:transparent;border-left-color:transparent;transform:translateX(0)}100%{background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.22);border-left-color:#16a34a;transform:translateX(2px)}}
@keyframes bqrWnBad{0%,44%{background:transparent;border-color:transparent;border-left-color:transparent;transform:translateX(0)}54%,94%{background:rgba(225,29,72,.08);border-color:rgba(225,29,72,.20);border-left-color:#e11d48;transform:translateX(2px)}100%{background:transparent;border-color:transparent;border-left-color:transparent;transform:translateX(0)}}
.bqr-wn-badge{flex:0 0 auto;width:20px;height:20px;border-radius:50%;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:800}
.bqr-wn-badge-ok{background:#16a34a;box-shadow:0 0 0 0 rgba(22,163,74,.35);animation:bqrWnPulseOk 5s ease-in-out infinite}
.bqr-wn-badge-bad{background:#e11d48;box-shadow:0 0 0 0 rgba(225,29,72,.35);animation:bqrWnPulseBad 5s ease-in-out infinite}
@keyframes bqrWnPulseOk{0%,44%{transform:scale(1.08);box-shadow:0 0 0 4px rgba(22,163,74,.16)}54%,94%{transform:scale(.95);box-shadow:0 0 0 0 rgba(22,163,74,0)}100%{transform:scale(1.08);box-shadow:0 0 0 4px rgba(22,163,74,.16)}}
@keyframes bqrWnPulseBad{0%,44%{transform:scale(.95);box-shadow:0 0 0 0 rgba(225,29,72,0)}54%,94%{transform:scale(1.08);box-shadow:0 0 0 4px rgba(225,29,72,.15)}100%{transform:scale(.95);box-shadow:0 0 0 0 rgba(225,29,72,0)}}
.bqr-wn-digits{display:inline-block;font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:700;font-size:11.5px;letter-spacing:.08em;padding:1px 6px;border-radius:5px;background:rgba(22,163,74,.14);color:#15803d;vertical-align:baseline}
@media (prefers-reduced-motion:reduce){.bqr-wn-row-ok,.bqr-wn-row-bad,.bqr-wn-badge-ok,.bqr-wn-badge-bad{animation:none}}
</style>

<div class="bqr-shell">
    <div class="bqr-head">
        <div class="bqr-head-left">
            <a href="<?php echo htmlspecialchars(strtok((string)pp_checkout_address(), '?'), ENT_QUOTES, 'UTF-8'); ?>" onclick="event.preventDefault(); window.location.replace(this.href);" class="bqr-back-btn" title="Back to payment methods" aria-label="Back">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            </a>
            <div class="bqr-brand-avatar">
                <?php if ($brandIcon !== ''): ?>
                    <img src="<?php echo htmlspecialchars($brandIcon, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                <?php else: ?>
                    <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="BanglaQR">
                <?php endif; ?>
            </div>
            <div style="min-width:0;">
                <div class="bqr-kicker">PAYING TO</div>
                <div class="bqr-merchant"><?php echo htmlspecialchars($merchantName, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
        <div class="bqr-head-right">
            <div class="bqr-kicker">TOTAL DUE</div>
            <div class="bqr-total-amt"><?php echo $amtDisplay . ' ' . $currency; ?></div>
        </div>
    </div>

    <div class="bqr-subbar">
        <div class="bqr-subbar-left">
            <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="BanglaQR">
            <span>Bangla QR</span>
        </div>
        <span class="bqr-mode-pill<?php echo $isDynamic ? '' : ' is-static'; ?>" id="bqr-mode-badge">
            <?php echo $isDynamic ? 'Auto Amount' : 'Static QR'; ?>
        </span>
    </div>

    <?php if ($requireLast4): ?>
    <div id="bqr-last4-gate" class="bqr-last4-backdrop" role="dialog" aria-modal="true" aria-labelledby="bqr-last4-title-el">
        <div class="bqr-last4-modal">
            <div class="bqr-last4-ico" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
            </div>
            <h3 class="bqr-last4-title" id="bqr-last4-title-el">Enter Last 4 Digits</h3>
            <p class="bqr-last4-desc">Enter the last 4 digits of the wallet or bank account you will pay from to unlock the QR code and verify automatically.</p>
            <div class="bqr-wn-guide" role="note" aria-label="Pay from the account ending with these digits">
                <div class="bqr-wn-row bqr-wn-row-ok"><span class="bqr-wn-badge bqr-wn-badge-ok" aria-hidden="true">&#10003;</span><span>Account ending <span class="bqr-wn-digits">&bull;&bull;&bull;&bull;1234</span> &mdash; auto-matched</span></div>
                <div class="bqr-wn-row bqr-wn-row-bad"><span class="bqr-wn-badge bqr-wn-badge-bad" aria-hidden="true">&#10007;</span><span><strong>Different account</strong> &mdash; cannot auto-match</span></div>
            </div>
            <input type="text" id="bqr-last4-input" class="bqr-last4-input" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="••••" autocomplete="off" aria-label="Last 4 digits of paying account" autofocus>
            <button type="button" id="bqr-last4-continue" class="bqr-submit-btn" disabled>Unlock QR Code &rarr;</button>
            <a href="<?php echo htmlspecialchars(strtok((string)pp_checkout_address(), '?'), ENT_QUOTES, 'UTF-8'); ?>" onclick="event.preventDefault(); window.location.replace(this.href);" class="bqr-last4-back">&larr; Choose another payment method</a>
        </div>
    </div>
    <?php endif; ?>

    <div id="bqr-qr-flow-wrap" class="bqr-qr-flow-wrap<?php echo $requireLast4 ? ' is-locked' : ''; ?>">
    <div class="bqr-center">
        <?php if ($requireLast4): ?>
        <div id="bqr-last4-chip-wrap" style="text-align:center; display:none;">
            <span class="bqr-last4-chip">
                <span>Paying from &bull;&bull;&bull;&bull; <strong id="bqr-last4-display"></strong></span>
                <button type="button" class="bqr-last4-change" id="bqr-last4-change-btn">Change</button>
            </span>
        </div>
        <?php endif; ?>
        <h3 class="bqr-title">Pay easily from any bank or MFS app</h3>
        <div class="bqr-steps">
            <span>Open App</span>
            <span class="bqr-step-arrow"><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
            <span>Scan QR</span>
            <span class="bqr-step-arrow"><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
            <span>Confirm</span>
        </div>

        <div>
            <div class="bqr-qr-stage">
                <?php if ($isDynamic): ?>
                    <div id="bqr-dynamic-canvas"></div>
                    <div class="bqr-center-logo" id="bqr-center-logo">
                        <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="BanglaQR">
                    </div>
                <?php elseif ($staticQrUrl !== ''): ?>
                    <div id="bqr-dynamic-canvas" style="display:none;"></div>
                    <div class="bqr-center-logo" id="bqr-center-logo" style="display:none;">
                        <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="BanglaQR">
                    </div>
                    <img src="<?php echo htmlspecialchars($staticQrUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="BanglaQR Code" class="bqr-static-img" id="bqr-static-img" crossorigin="anonymous">
                <?php else: ?>
                    <div style="padding:36px 20px;color:#64748b;font-size:13px;">BanglaQR is not configured yet.</div>
                <?php endif; ?>

                <?php if ($isDynamic || $staticQrUrl !== ''): ?>
                <button type="button" class="bqr-dl-fab" onclick="bqrDownloadQr()" title="Download QR Code" aria-label="Download QR Code">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="bqr-auto-section" class="bqr-auto-section">
        <?php if ($isAutoMode): ?>
        <div id="bqr-auto-wait" class="bqr-wait-pill">
            <span style="display:inline-flex; align-items:center; gap:8px; font-weight:600; color:#2563eb;">
                <span class="bqr-pulse-dot"></span>
                Waiting for your payment...
            </span>
            <span style="font-weight:700; font-family:'Inter', monospace; color:var(--pp-dark-muted, #64748b);" id="bqr-auto-countdown"><?php echo $bqrRemainingSec > 0 ? ($bqrInitMin . 'm ' . $bqrInitSec . 's left') : 'Expired'; ?></span>
        </div>
        <p class="bqr-wait-note">
            Please wait. Your payment will be verified automatically.<br>
            Taking too long to verify? <button type="button" class="bqr-proof-link" onclick="bqrToggleProof(true)">Submit your transaction proof</button>
        </p>
        <?php endif; ?>

        <div class="bqr-apps-footer" id="bqr-apps-footer">
            <div class="bqr-apps-title">Supported Apps:</div>
            <div class="bqr-apps-row">
                <?php
                    $bqrSupportedApps = [
                        'bkash'     => 'bKash',
                        'nagad'     => 'Nagad',
                        'rocket'    => 'Rocket',
                        'pathaopay' => 'Pathao Pay',
                        'cellfin'   => 'CellFin',
                        'ebl'       => 'EBL',
                        'city_bank' => 'City Bank',
                        'brac_bank' => 'BRAC Bank',
                        'dbbl'      => 'DBBL / NexusPay',
                    ];
                    foreach ($bqrSupportedApps as $appKey => $appLabel):
                ?>
                <span class="bqr-app-badge" title="<?php echo htmlspecialchars($appLabel, ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="<?php echo htmlspecialchars($siteUrl . '/assets/images/bqr-apps/' . $appKey . '.png', ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($appLabel, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                </span>
                <?php endforeach; ?>
                <span class="bqr-app-more">&amp; more</span>
            </div>
        </div>
    </div>

    <div id="bqr-proof-box" class="bqr-proof-box<?php echo $isAutoMode ? ' is-hidden' : ''; ?>">
        <form id="bqr-payment-form" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action-v2" value="transaction-verify">
            <input type="hidden" name="gateway-id" value="<?php echo $gatewayId; ?>">
            <input type="hidden" name="transaction-id" value="<?php echo $txnRef; ?>">
            <input type="hidden" name="sender_last4" id="bqr-sender-last4-val" value="">

            <label class="bqr-field-label">Attachments <span style="color:#ef4444;">*</span></label>
            <label class="bqr-dropzone" id="bqr-dropzone">
                <input type="file" name="slip" accept="image/*,.pdf" style="display:none;" onchange="if(this.files[0]){this.parentElement.classList.add('has-file'); this.parentElement.style.borderColor=''; this.parentElement.querySelector('.bqr-drop-text').textContent = this.files[0].name;}">
                <span class="bqr-dropzone-left">
                    <span style="width:28px;height:28px;border-radius:8px;background:#eff6ff;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    </span>
                    <span class="bqr-drop-text">Drop files here</span>
                </span>
                <span class="bqr-browse-pill">Browse</span>
            </label>
            <div class="bqr-drop-hint">A screenshot of your payment confirmation, or the PDF receipt your bank gives you. Supported: JPG, JPEG, PNG, PDF</div>

            <button type="submit" class="bqr-submit-btn">Submit</button>
        </form>

        <?php if ($isAutoMode): ?>
        <div class="bqr-goback-row">
            Want to wait for automatic verification? <button type="button" class="bqr-proof-link" onclick="bqrToggleProof(false)">Go back</button>
        </div>
        <?php endif; ?>
    </div>
    </div>
</div>

<script>
(function() {
    window.bqrToggleProof = function(showProof) {
        var box = document.getElementById("bqr-proof-box");
        var autoSec = document.getElementById("bqr-auto-section");
        if (!box) return;
        var open = (typeof showProof === "boolean") ? showProof : box.classList.contains("is-hidden");
        if (open) {
            if (autoSec) autoSec.classList.add("is-hidden");
            box.classList.remove("is-hidden");
        } else {
            box.classList.add("is-hidden");
            if (autoSec) autoSec.classList.remove("is-hidden");
        }
    };

    function renderQr(qrEl, text) {
        var levels = [QRCode.CorrectLevel.H, QRCode.CorrectLevel.Q, QRCode.CorrectLevel.M, QRCode.CorrectLevel.L];
        for (var i = 0; i < levels.length; i++) {
            try {
                qrEl.innerHTML = "";
                new QRCode(qrEl, {
                    text: text,
                    width: 256,
                    height: 256,
                    colorDark: "#111827",
                    colorLight: "#ffffff",
                    correctLevel: levels[i]
                });
                if (qrEl.querySelector("canvas") || qrEl.querySelector("img")) {
                    qrEl.removeAttribute("title");
                    return;
                }
            } catch (e) {}
        }
    }

    <?php if ($isDynamic): ?>
    var emvText = <?php echo json_encode($dynamicEmv); ?>;
    var qrEl = document.getElementById("bqr-dynamic-canvas");
    if (qrEl && typeof QRCode !== "undefined" && emvText) {
        renderQr(qrEl, emvText);
    }
    <?php elseif ($staticQrUrl !== ''): ?>
    (function autoUpgradeStaticQr() {
        var staticImg = document.getElementById("bqr-static-img");
        var qrEl = document.getElementById("bqr-dynamic-canvas");
        var centerLogo = document.getElementById("bqr-center-logo");
        var badgeEl = document.getElementById("bqr-mode-badge");
        var expectedAmt = <?php echo json_encode(number_format($rawAmtNum, 2, '.', '')); ?>;
        if (!staticImg || !qrEl || typeof jsQR !== "function" || typeof QRCode === "undefined") return;

        function crc16Ccitt(str) {
            var crc = 0xFFFF;
            for (var i = 0; i < str.length; i++) {
                crc ^= (str.charCodeAt(i) << 8);
                for (var b = 0; b < 8; b++) {
                    crc = (crc & 0x8000) ? (((crc << 1) ^ 0x1021) & 0xFFFF) : ((crc << 1) & 0xFFFF);
                }
            }
            return crc.toString(16).toUpperCase().padStart(4, "0");
        }

        function buildDynamicEmv(raw, amtStr) {
            raw = (raw || "").replace(/[\r\n]+/g, "").trim();
            if (raw.length < 20 || raw.indexOf("000201") !== 0) return "";
            var fields = [], pos = 0;
            while (pos + 4 <= raw.length) {
                var tag = raw.substr(pos, 2);
                var lenStr = raw.substr(pos + 2, 2);
                if (!/^\d{2}$/.test(tag) || !/^\d{2}$/.test(lenStr)) return "";
                var vLen = parseInt(lenStr, 10);
                pos += 4;
                if (pos + vLen > raw.length) return "";
                var val = raw.substr(pos, vLen);
                pos += vLen;
                if (tag === "63") break;
                fields.push([tag, val]);
            }
            var has53 = false, has54 = false;
            for (var i = 0; i < fields.length; i++) {
                if (fields[i][0] === "01" && parseFloat(amtStr) > 0) fields[i][1] = "12";
                if (fields[i][0] === "53") has53 = true;
                if (fields[i][0] === "54") { fields[i][1] = amtStr; has54 = true; }
            }
            if (!has53) fields.push(["53", "050"]);
            var out = "", injected = false;
            for (var j = 0; j < fields.length; j++) {
                var t = fields[j][0], v = fields[j][1];
                out += t + String(v.length).padStart(2, "0") + v;
                if (t === "53" && !has54 && !injected && parseFloat(amtStr) > 0) {
                    out += "54" + String(amtStr.length).padStart(2, "0") + amtStr;
                    injected = true;
                }
            }
            if (!has54 && !injected && parseFloat(amtStr) > 0) {
                out += "54" + String(amtStr.length).padStart(2, "0") + amtStr;
            }
            out += "6304";
            return out + crc16Ccitt(out);
        }

        function runDecode() {
            try {
                var w = staticImg.naturalWidth || staticImg.width;
                var h = staticImg.naturalHeight || staticImg.height;
                if (!w || !h) return;
                var tryScan = function(sx, sy, sw, sh, maxDim) {
                    var sc = Math.min(1, maxDim / Math.max(sw, sh));
                    var cw = Math.max(1, Math.round(sw * sc));
                    var ch = Math.max(1, Math.round(sh * sc));
                    var c = document.createElement("canvas");
                    c.width = cw; c.height = ch;
                    var ctx = c.getContext("2d", { willReadFrequently: true });
                    ctx.fillStyle = "#ffffff";
                    ctx.fillRect(0, 0, cw, ch);
                    ctx.drawImage(staticImg, sx, sy, sw, sh, 0, 0, cw, ch);
                    var d = ctx.getImageData(0, 0, cw, ch);
                    return jsQR(d.data, cw, ch, { inversionAttempts: "attemptBoth" });
                };
                var res = tryScan(0, 0, w, h, 1000)
                    || tryScan(w * 0.1, h * 0.1, w * 0.8, h * 0.8, 900)
                    || tryScan(w * 0.15, h * 0.2, w * 0.7, h * 0.6, 900);
                if (!res || !res.data) return;
                var dyn = buildDynamicEmv(res.data, expectedAmt);
                if (!dyn) return;
                qrEl.style.display = "block";
                renderQr(qrEl, dyn);
                staticImg.style.display = "none";
                if (centerLogo) centerLogo.style.display = "flex";
                if (badgeEl) {
                    badgeEl.classList.remove("is-static");
                    badgeEl.textContent = "Auto Amount";
                }
            } catch (err) {}
        }

        if (staticImg.complete && staticImg.naturalWidth > 0) {
            runDecode();
        } else {
            staticImg.addEventListener("load", runDecode);
        }
    })();
    <?php endif; ?>

    window.bqrDownloadQr = function() {
        var canvas = document.querySelector("#bqr-dynamic-canvas canvas");
        if (canvas) {
            var out = document.createElement("canvas");
            out.width = canvas.width + 24;
            out.height = canvas.height + 24;
            var ctx = out.getContext("2d");
            ctx.fillStyle = "#ffffff";
            ctx.fillRect(0, 0, out.width, out.height);
            ctx.drawImage(canvas, 12, 12);
            var a = document.createElement("a");
            a.href = out.toDataURL("image/png");
            a.download = "BanglaQR_<?php echo preg_replace('/[^0-9.]/', '', $amtDisplay); ?>BDT.png";
            a.click();
            return;
        }
        var img = document.getElementById("bqr-static-img");
        if (img && img.src) {
            var a2 = document.createElement("a");
            a2.href = img.src;
            a2.download = "BanglaQR.png";
            a2.click();
        }
    };

    var formEl = document.getElementById("bqr-payment-form");
    var waitBar = document.getElementById("bqr-auto-wait");
    var cdEl = document.getElementById("bqr-auto-countdown");
    var cdTimer = null, pollTimer = null, bqrRedirecting = false;

    window.bqrPreviewReceived = function(delayMs) {
        var ms = (typeof delayMs === "number" && delayMs > 0) ? delayMs : 3500;
        var autoSec = document.getElementById("bqr-auto-section");
        var proofBox = document.getElementById("bqr-proof-box");
        if (autoSec) autoSec.classList.remove("is-hidden");
        if (proofBox) proofBox.classList.add("is-hidden");
        var qrBox = document.querySelector(".bqr-qr-box");
        if (qrBox) qrBox.classList.add("is-received");
        var pill = document.getElementById("bqr-auto-wait");
        if (pill) {
            pill.style.setProperty("--bqr-redir-ms", ms + "ms");
            pill.classList.remove("is-received");
            void pill.offsetWidth;
            pill.classList.add("is-received");
            pill.innerHTML = '<span style="display:inline-flex;align-items:center;gap:9px;font-size:14px;font-weight:700;color:#065f46;"><span class="bqr-check-badge"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>Payment Received!</span><span class="bqr-redir-label"><span class="bqr-redir-spin"></span>Redirecting</span>';
        }
        var note = document.querySelector(".bqr-wait-note");
        if (note) note.textContent = "Your payment is confirmed. Taking you to the next page…";
    };

    function bqrShowSuccessAndRedirect(targetUrl) {
        if (bqrRedirecting) return;
        bqrRedirecting = true;
        if (cdTimer) clearInterval(cdTimer);
        if (pollTimer) clearInterval(pollTimer);
        var redirectDelay = 3500;
        window.bqrPreviewReceived(redirectDelay);
        setTimeout(function() {
            window.location.href = targetUrl;
        }, redirectDelay);
    }

    var requireLast4 = <?php echo $requireLast4 ? 'true' : 'false'; ?>;
    var last4StoreKey = "pp_bqr_last4_" + <?php echo json_encode((string)($data['transaction']['ref'] ?? '')); ?>;
    var bqrPollingStarted = false;

    function startBqrPolling() {
        if (bqrPollingStarted || !waitBar || !formEl) return;
        bqrPollingStarted = true;
        var expiresAt = Date.now() + (<?php echo (int)$bqrRemainingSec; ?> * 1000);
        function tickBqr() {
            var secs = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
            var m = String(Math.floor(secs / 60)).padStart(2, "0");
            var s = String(secs % 60).padStart(2, "0");
            if (cdEl) cdEl.textContent = secs > 0 ? (m + "m " + s + "s left") : "Expired";
            if (secs <= 0) { clearInterval(cdTimer); clearInterval(pollTimer); }
        }
        tickBqr();
        cdTimer = setInterval(tickBqr, 1000);
        pollTimer = setInterval(function() {
            if (bqrRedirecting) return;
            var fd = new FormData(formEl);
            fd.set("poll_only", "1");
            fetch("", { method: "POST", body: fd })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d && d.status === "true") {
                        try { sessionStorage.removeItem(last4StoreKey); } catch (e) {}
                        bqrShowSuccessAndRedirect(d.redirect || "<?php echo $checkoutUrl; ?>");
                    }
                })
                .catch(function() {});
        }, 5000);
    }

    if (requireLast4) {
        var gateEl = document.getElementById("bqr-last4-gate");
        var flowEl = document.getElementById("bqr-qr-flow-wrap");
        var inp4 = document.getElementById("bqr-last4-input");
        var contBtn = document.getElementById("bqr-last4-continue");
        var hidden4 = document.getElementById("bqr-sender-last4-val");
        var disp4 = document.getElementById("bqr-last4-display");
        var changeBtn = document.getElementById("bqr-last4-change-btn");

        function unlockBqrWithLast4(digits) {
            if (!/^\d{4}$/.test(digits)) return;
            if (hidden4) hidden4.value = digits;
            if (disp4) disp4.textContent = digits;
            var chipWrap = document.getElementById("bqr-last4-chip-wrap");
            if (chipWrap) chipWrap.style.display = "block";
            try { sessionStorage.setItem(last4StoreKey, digits); } catch (e) {}
            if (gateEl) gateEl.classList.add("is-hidden");
            if (flowEl) flowEl.classList.remove("is-locked");
            startBqrPolling();
        }

        if (inp4 && contBtn) {
            inp4.addEventListener("input", function() {
                var clean = this.value.replace(/\D+/g, "").slice(0, 4);
                if (this.value !== clean) this.value = clean;
                contBtn.disabled = (clean.length !== 4);
            });
            inp4.addEventListener("keydown", function(ev) {
                if (ev.key === "Enter" && !contBtn.disabled) {
                    ev.preventDefault();
                    unlockBqrWithLast4(inp4.value);
                }
            });
            contBtn.addEventListener("click", function() {
                unlockBqrWithLast4(inp4.value);
            });
        }
        if (changeBtn) {
            changeBtn.addEventListener("click", function() {
                if (flowEl) flowEl.classList.add("is-locked");
                if (gateEl) gateEl.classList.remove("is-hidden");
                if (inp4) { setTimeout(function(){ inp4.focus(); inp4.select(); }, 30); }
            });
        }
        try {
            var saved4 = sessionStorage.getItem(last4StoreKey) || "";
            if (/^\d{4}$/.test(saved4)) {
                if (inp4) { inp4.value = saved4; if (contBtn) contBtn.disabled = false; }
                unlockBqrWithLast4(saved4);
            }
        } catch (e) {}
    } else if (waitBar && formEl) {
        startBqrPolling();
    }

    if (formEl) {
        var dz = document.getElementById("bqr-dropzone");
        var slipInp = formEl.querySelector('input[name="slip"]');
        if (dz && slipInp) {
            ["dragenter", "dragover"].forEach(function(ev) {
                dz.addEventListener(ev, function(e) { e.preventDefault(); e.stopPropagation(); dz.style.borderColor = "#2563eb"; });
            });
            ["dragleave", "drop"].forEach(function(ev) {
                dz.addEventListener(ev, function(e) { e.preventDefault(); e.stopPropagation(); dz.style.borderColor = ""; });
            });
            dz.addEventListener("drop", function(e) {
                var files = e.dataTransfer && e.dataTransfer.files;
                if (files && files.length) {
                    try { var dt = new DataTransfer(); dt.items.add(files[0]); slipInp.files = dt.files; } catch (err) {}
                    dz.classList.add("has-file");
                    var txt = dz.querySelector(".bqr-drop-text");
                    if (txt) txt.textContent = files[0].name;
                }
            });
        }

        formEl.addEventListener("submit", function(e) {
            e.preventDefault();
            if (!slipInp || !slipInp.files || !slipInp.files.length) {
                if (dz) {
                    dz.style.borderColor = "#ef4444";
                    setTimeout(function() { dz.style.borderColor = ""; }, 2000);
                }
                if (typeof createToast === "function") {
                    createToast({ title: "Attachment Required", description: "Please upload your payment screenshot or PDF receipt first.", type: "warning", timeout: 3000 });
                }
                return;
            }
            var btn = formEl.querySelector(".bqr-submit-btn");
            var orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = "Verifying...";

            fetch("", { method: "POST", body: new FormData(formEl) })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d && d.status === "true") {
                        bqrShowSuccessAndRedirect(d.redirect || "<?php echo $checkoutUrl; ?>");
                    } else if (d && d.status === "pending") {
                        if (cdTimer) clearInterval(cdTimer);
                        if (pollTimer) clearInterval(pollTimer);
                        if (typeof createToast === "function") {
                            createToast({ title: d.title || "Submitted", description: d.message || "Payment submitted.", type: "success", timeout: 2500 });
                        }
                        setTimeout(function() {
                            window.location.href = d.redirect || "<?php echo $checkoutUrl; ?>";
                        }, 600);
                    } else {
                        btn.disabled = false;
                        btn.innerHTML = orig;
                        if (typeof createToast === "function") {
                            createToast({ title: (d && d.title) || "Error", description: (d && d.message) || "Could not verify payment.", type: "error", timeout: 3500 });
                        }
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    btn.innerHTML = orig;
                    if (typeof createToast === "function") {
                        createToast({ title: "Error", description: "Connection error. Please try again.", type: "error", timeout: 3000 });
                    }
                });
        });
    }
})();
</script>
<?php
        }
    }
?>
