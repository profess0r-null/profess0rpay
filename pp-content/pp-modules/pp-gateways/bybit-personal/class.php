<?php
    class BybitPersonalGateway
    {
        public function info()
        {
            return [
                'title'        => 'Bybit Personal',
                'logo'         => 'assets/logo.png',
                'currency'     => 'USDT',
                'tab'          => 'global',
                'gateway_type' => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#f7a600',
                'text_color'     => '#121417',
                'btn_color'      => '#f7a600',
                'btn_text_color' => '#121417',
            ];
        }

        public function fields()
        {
            return [
                ['name' => 'bybit_uid',       'label' => 'Bybit UID',                                      'type' => 'text',  'required' => true,  'placeholder' => 'Enter your Bybit UID'],
                ['name' => 'api_key',         'label' => 'API Key (Read-Only)',                            'type' => 'text',  'required' => true,  'placeholder' => 'Enter Bybit V5 API Key'],
                ['name' => 'secret_key',      'label' => 'Secret Key',                                     'type' => 'text',  'required' => true,  'placeholder' => 'Enter Bybit V5 Secret Key'],
                ['name' => 'qr_code',         'label' => 'QR Code',                                        'type' => 'image', 'required' => false],
                ['name' => 'conversion_rate', 'label' => 'Conversion Rate (e.g. 130 = 130 BDT per 1 USDT)','type' => 'text',  'required' => true,  'placeholder' => '130'],
            ];
        }

        public function supported_languages()
        {
            return ['en' => 'English', 'bn' => 'বাংলা', 'hi' => 'हिन्दी', 'ur' => 'اردو', 'ar' => 'العربية'];
        }

        public function lang_text()
        {
            return [
                '1'              => ['en' => 'Open your Bybit App or Website',                        'bn' => 'আপনার Bybit অ্যাপ বা ওয়েবসাইট খুলুন'],
                '2'              => ['en' => 'Go to Withdraw → Internal Transfer (or Bybit Pay)',     'bn' => 'Withdraw → Internal Transfer (অথবা Bybit Pay) নির্বাচন করুন'],
                '3'              => ['en' => 'Enter the Bybit UID "{bybit_uid}"',                     'bn' => 'Bybit UID লিখুন "{bybit_uid}"'],
                '4'              => ['en' => 'Or scan the QR Code',                                   'bn' => 'অথবা QR কোড স্ক্যান করুন'],
                '5'              => ['en' => 'Enter exact amount: {amount} USDT',                     'bn' => 'সঠিক পরিমাণ লিখুন: {amount} USDT'],
                '6'              => ['en' => 'Confirm the internal transfer (0 fee)',                  'bn' => 'ট্রান্সফার নিশ্চিত করুন (০ ফি)'],
                '7'              => ['en' => 'Enter the Transaction / Order ID below and click Verify','bn' => 'নিচে Transaction / Order ID লিখুন এবং Verify চাপুন'],
                'order_id'       => ['en' => 'Transaction / Order ID', 'bn' => 'ট্রানজেকশন / অর্ডার আইডি'],
                'enter_order_id' => ['en' => 'Enter Bybit Transaction ID', 'bn' => 'Bybit Transaction ID লিখুন'],
                'verify'         => ['en' => 'Verify Payment', 'bn' => 'পেমেন্ট যাচাই করুন'],
            ];
        }

        public function instructions($data)
        {
            return [
                ['icon' => '', 'text' => '1', 'copy' => false],
                ['icon' => '', 'text' => '2', 'copy' => false],
                [
                    'icon'  => '', 'text' => '3', 'copy' => true,
                    'value' => $data['options']['bybit_uid'] ?? '',
                    'vars'  => ['{bybit_uid}' => $data['options']['bybit_uid'] ?? ''],
                ],
                [
                    'icon'   => '', 'text' => '4',
                    'action' => [
                        'type'  => 'image',
                        'label' => 'Show QR Code',
                        'value' => $data['options']['qr_code'] ?? '',
                    ],
                ],
                [
                    'icon'  => '', 'text' => '5', 'copy' => true,
                    'value' => '',
                    'vars'  => ['{amount}' => '', '{currency}' => 'USDT'],
                ],
                ['icon' => '', 'text' => '6', 'copy' => false],
                ['icon' => '', 'text' => '7', 'copy' => false],
            ];
        }

        private function calc_usdt($data)
        {
            $conversion_rate = floatval($data['options']['conversion_rate'] ?? 0);
            $txnCurrency     = strtoupper(trim((string)($data['transaction']['currency'] ?? '')));
            $baseAmt         = floatval($data['transaction']['amount'] ?? 0);
            $fee             = floatval($data['transaction']['processing_fee'] ?? 0);
            $discount        = floatval($data['transaction']['discount_amount'] ?? 0);
            $txnTotal        = max(0, $baseAmt + $fee - $discount);

            if ($txnCurrency === 'USDT' || $txnCurrency === 'USD') {
                return round($txnTotal, 2);
            }

            // Always honor the gateway's own conversion_rate first so Brand/System
            // pp_currency rates do not silently override the gateway setting.
            if ($conversion_rate > 0 && $txnTotal > 0) {
                return round($txnTotal / $conversion_rate, 2);
            }

            $local_amount   = floatval($data['transaction']['local_net_amount'] ?? 0);
            $local_currency = strtoupper(trim((string)($data['transaction']['local_currency'] ?? '')));
            if ($local_amount > 0 && ($local_currency === 'USDT' || $local_currency === 'USD')) {
                return round($local_amount, 2);
            }

            return round($txnTotal, 2);
        }

        function process_payment($data = [])
        {
            global $db_prefix;

            $bybit_amount = $this->calc_usdt($data);

            $ref = (string) ($data['transaction']['ref'] ?? '');
            $existingRow = json_decode(getData($db_prefix . 'transaction', 'WHERE ref = :ref', '* FROM', [':ref' => $ref]), true);
            if (!empty($existingRow['response'][0])) {
                $storedSender = $existingRow['response'][0]['sender'] ?? '';
                $storedVal = (strpos($storedSender, 'byb_expect:') === 0)
                    ? floatval(str_replace('byb_expect:', '', $storedSender))
                    : 0;
                if ($storedVal > 0) {
                    $bybit_amount = $storedVal;
                } elseif ($bybit_amount > 0) {
                    $safeRef = preg_replace('/[^A-Za-z0-9_-]/', '', $ref);
                    if ($safeRef !== '') {
                        updateData($db_prefix . 'transaction', ['sender'], ['byb_expect:' . $bybit_amount], "ref='" . $safeRef . "'");
                    }
                }
            }
            $bybit_amount_str = number_format($bybit_amount, 2, '.', '');

            $uid = $data['options']['bybit_uid'] ?? '';
            $qr  = $data['options']['qr_code']   ?? '';
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap');
.company-logo { display: none !important; }
.zini-gateway-card { border-radius: 12px !important; overflow: hidden !important; padding-top: 20px !important; }
.zini-byb-wrap { font-family: 'Anek Bangla', 'Inter', sans-serif; color: #1f2937; margin: 5px -20px 0px -20px; }
.zini-byb-header { background: #121417; padding: 24px 24px 26px 24px; text-align: center; border-bottom: 3px solid #f7a600; }
.zini-byb-header-title { font-weight: 800; font-size: 32px; line-height: 1.1; display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 0; color: #ffffff; letter-spacing: 0.05em; }
.zini-byb-badge { background: #f7a600; color: #121417; font-size: 12.5px; font-weight: 800; padding: 3px 10px; border-radius: 999px; letter-spacing: 0.06em; }
.zini-byb-header-sub { font-size: 13.5px; color: #9ca3af; font-weight: 500; margin-top: 8px; }
.zini-byb-body { padding: 30px 24px; }
.zini-byb-amount-row { display: flex; justify-content: space-between; align-items: center; background: #f9fafb; border-radius: 12px; padding: 16px; margin-bottom: 24px; border: 1px solid #e5e7eb; }
.zini-byb-amount-label { font-size: 13.5px; color: #6b7280; font-weight: 600; letter-spacing: 0.05em; }
.zini-byb-amount-val { font-size: 30px; font-weight: 700; color: #111827; display: flex; align-items: center; gap: 8px; }
.zini-byb-amount-val span { font-size: 18px; color: #4b5563; font-weight: 600; }
.zini-byb-copy { cursor: pointer; color: #6b7280; display: flex; align-items: center; justify-content: center; padding: 8px; transition: color 0.2s; font-size: 20px; margin-left: 6px; }
.zini-byb-copy:hover { color: #f7a600; }
.zini-byb-step { display: flex; gap: 16px; margin-bottom: 24px; }
.zini-byb-step-num { width: 28px; height: 28px; border-radius: 50%; background: #f7a600; color: #121417; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; flex-shrink: 0; margin-top: 2px; }
.zini-byb-step-content { flex-grow: 1; }
.zini-byb-step-title { font-weight: 600; font-size: 17px; margin-bottom: 4px; color: #1f2937; }
.zini-byb-step-desc { font-size: 14px; color: #4b5563; line-height: 1.5; margin-bottom: 14px; }
.zini-byb-box { background: #fff; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 16px; margin-top: 8px; }
.zini-byb-box-label { font-size: 13.5px; color: #6b7280; margin-bottom: 10px; }
.zini-byb-input-wrapper { display: flex; justify-content: space-between; align-items: center; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; padding: 11px 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
.zini-byb-input-readonly { font-family: monospace; font-size: 18px; letter-spacing: 0.05em; font-weight: 600; color: #111827; border: none; outline: none; background: transparent; width: 100%; }
.zini-byb-qr { margin-top: 16px; text-align: center; }
.zini-byb-qr img { width: 160px; height: 160px; border-radius: 8px; }
.zini-byb-form-group { margin-bottom: 16px; }
.zini-byb-form-group label { display: block; font-size: 14px; color: #4b5563; margin-bottom: 8px; font-weight: 500; }
.zini-byb-input { width: 100%; padding: 12px 16px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15.5px; outline: none; box-sizing: border-box; transition: 0.2s; color: #111827; }
.zini-byb-input:focus { border-color: #f7a600; box-shadow: 0 0 0 3px rgba(247,166,0,0.22); }
.zini-byb-btn { background: #f7a600; color: #121417; border: none; border-radius: 8px; padding: 13px 24px; font-size: 16px; font-weight: 700; cursor: pointer; width: 100%; transition: 0.2s; }
.zini-byb-btn:hover { background: #e09600; }
.zini-byb-btn:disabled { background: #f3f4f6; color: #9ca3af; cursor: not-allowed; }
.zini-byb-footer { background: transparent; padding: 0 24px 20px 24px; display: flex; align-items: center; justify-content: center; gap: 8px; }
.zini-byb-footer svg { color: #f7a600; width: 18px; height: 18px; flex-shrink: 0; }
.zini-byb-footer span { font-size: 13px; color: #6b7280; font-weight: 500; }
@media (max-width: 640px) {
    .zini-byb-body { padding: 20px 16px; }
    .zini-byb-amount-val { font-size: 26px; }
    .zini-byb-step { gap: 12px; }
    .zini-byb-box { padding: 12px; }
    .zini-byb-input-readonly { font-size: 16px; }
    .zini-byb-footer { padding: 0 16px 20px 16px; }
}
</style>

<div class="zini-byb-wrap">
    <div class="zini-byb-header">
        <div class="zini-byb-header-title">
            <span>BYB<span style="color:#f7a600;">I</span>T</span>
            <span class="zini-byb-badge">PAY</span>
        </div>
        <div class="zini-byb-header-sub">Instant & zero-fee Bybit Internal Transfer</div>
    </div>

    <div class="zini-byb-body">
        <div class="zini-byb-amount-row">
            <div class="zini-byb-amount-label">AMOUNT TO PAY</div>
            <div class="zini-byb-amount-val">
                <?php echo $bybit_amount_str; ?> <span>USDT</span>
                <div class="zini-byb-copy" onclick="pp_copy('<?php echo $bybit_amount_str; ?>', 'Amount Copied!')" title="Copy Amount">
                    <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="1em" width="1em" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                </div>
            </div>
        </div>

        <div class="zini-byb-step">
            <div class="zini-byb-step-num">1</div>
            <div class="zini-byb-step-content">
                <div class="zini-byb-step-title">Open Bybit App</div>
                <div class="zini-byb-step-desc">Go to your Bybit App or Website, tap <b>Withdraw</b> → <b>Internal Transfer</b> (or <b>Bybit Pay</b>).</div>
            </div>
        </div>

        <div class="zini-byb-step">
            <div class="zini-byb-step-num">2</div>
            <div class="zini-byb-step-content">
                <div class="zini-byb-step-title">Transfer Details</div>
                <div class="zini-byb-box">
                    <div class="zini-byb-box-label">Send exact USDT amount to this Bybit UID:</div>
                    <div class="zini-byb-input-wrapper">
                        <input type="text" class="zini-byb-input-readonly" value="<?php echo htmlspecialchars($uid, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                        <div class="zini-byb-copy" onclick="pp_copy('<?php echo htmlspecialchars($uid, ENT_QUOTES, 'UTF-8'); ?>', 'Bybit UID Copied!')" title="Copy UID">
                            <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="1em" width="1em" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                        </div>
                    </div>
                    <?php if (!empty($qr) && $qr !== '--'): ?>
                    <div class="zini-byb-qr">
                        <div class="zini-byb-box-label">Or scan QR Code to Pay</div>
                        <img src="<?php echo htmlspecialchars($qr, ENT_QUOTES, 'UTF-8'); ?>" alt="Bybit QR Code">
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="zini-byb-step" style="margin-bottom: 0;">
            <div class="zini-byb-step-num">3</div>
            <div class="zini-byb-step-content">
                <div class="zini-byb-step-title">Verify Payment</div>
                <div class="zini-byb-step-desc">After completing the transfer, enter the <b>Transaction ID / Internal Transfer ID</b> below to verify instantly.</div>
                <form class="payment-form-submit" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="bpid" value="<?php echo htmlspecialchars($data['transaction']['ref'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="bybit_amount_usdt" value="<?php echo $bybit_amount; ?>">

                    <div class="zini-byb-form-group">
                        <label>Bybit Transaction / Order ID</label>
                        <input type="text" name="order_id" class="zini-byb-input" placeholder="e.g. 202611250000123456" required autocomplete="off">
                    </div>

                    <button class="zini-byb-btn payment-form-btn" type="submit">Verify Payment</button>
                </form>
            </div>
        </div>
    </div>

    <div class="zini-byb-footer">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>
        <span>Use Bybit Internal Transfer (USDT) for instant zero-fee verification.</span>
    </div>
</div>

<script data-cfasync="false">
document.addEventListener("DOMContentLoaded", function() {
    var form = document.querySelector(".payment-form-submit");
    var btn = form.querySelector(".payment-form-btn");
    form.addEventListener("submit", function(e) {
        e.preventDefault();
        var fd = new FormData(form);
        var orig = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.disabled = true;
        fetch("<?php echo pp_ipn_url($data['gateway']['gateway_id']); ?>", { method: "POST", body: fd })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            btn.innerHTML = orig; btn.disabled = false;
            if (d.status === "true") {
                if (d.redirect && d.redirect !== '') { window.location.href = d.redirect; }
                else if (typeof success === 'function') { success(d); }
            } else {
                if (typeof failed === 'function') { failed(d.title, d.message); }
                else { alert(d.message || 'Verification failed'); }
            }
        })
        .catch(function() {
            btn.innerHTML = orig; btn.disabled = false;
            if (typeof failed === 'function') { failed("Error", "Connection error. Please try again."); }
        });
    });
});
</script>
<?php
        }

        function ipn($data = [])
        {
            error_reporting(0);
            if (ob_get_length()) { ob_clean(); }
            header('Content-Type: application/json');

            $bpid = is_string($_POST['bpid'] ?? null) ? trim($_POST['bpid']) : '';
            $order_id = is_string($_POST['order_id'] ?? null) ? trim($_POST['order_id']) : '';
            if (!preg_match('/^[A-Za-z0-9_.:-]{1,70}$/D', $order_id)) {
                echo json_encode(['status' => 'false', 'title' => 'Invalid Transaction ID', 'message' => 'Enter a valid Bybit Transaction / Order ID.']);
                return;
            }

            $tx = ppGatewayPayment($bpid, $data);
            if (!$tx || $tx['status'] !== 'initiated') {
                echo json_encode(['status' => 'false', 'title' => 'Invalid Request', 'message' => 'This payment is unavailable for verification.']);
                return;
            }

            $gateway_options = $data['gateway']['options'] ?? [];
            if (!is_array($gateway_options)) {
                $gateway_options = json_decode($gateway_options, true) ?? [];
            }
            $api_key    = trim($gateway_options['api_key']    ?? '');
            $secret_key = trim($gateway_options['secret_key'] ?? '');

            $stored_sender = $tx['sender'] ?? '';
            $expected_usdt = null;
            if (strpos($stored_sender, 'byb_expect:') === 0) {
                $expected_usdt = floatval(str_replace('byb_expect:', '', $stored_sender));
            }
            if ($expected_usdt === null) {
                echo json_encode(['status' => 'false', 'title' => 'Error', 'message' => 'System could not find the expected USDT amount for this invoice.']);
                return;
            }

            if (empty($api_key) || $api_key === '--' || empty($secret_key) || $secret_key === '--') {
                echo json_encode(['status' => 'false', 'title' => 'Configuration Error', 'message' => 'Bybit API Key or Secret Key is missing in admin panel.']);
                return;
            }

            $max_retries = 3;
            $attempt     = 0;
            $response    = false;
            $http_code   = 0;
            $curl_error  = '';
            $recv_window = '5000';

            while ($attempt < $max_retries) {
                $ts          = (string) round(microtime(true) * 1000);
                $queryString = http_build_query(['coin' => 'USDT', 'limit' => 50]);
                $signPayload = $ts . $api_key . $recv_window . $queryString;
                $sig         = hash_hmac('sha256', $signPayload, $secret_key);
                $url         = 'https://api.bybit.com/v5/asset/deposit/query-internal-record?' . $queryString;

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $url,
                    CURLOPT_HTTPGET        => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 15,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                    CURLOPT_HTTPHEADER     => [
                        'X-BAPI-API-KEY: ' . $api_key,
                        'X-BAPI-SIGN: ' . $sig,
                        'X-BAPI-TIMESTAMP: ' . $ts,
                        'X-BAPI-RECV-WINDOW: ' . $recv_window,
                        'Accept: application/json',
                    ],
                ]);

                $response  = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if ($response === false || $response === '' || $http_code === 0) {
                    $curl_error = curl_error($ch);
                    curl_close($ch);
                    $attempt++;
                    sleep(1);
                    continue;
                }

                curl_close($ch);
                break;
            }

            if ($response === false || $response === '' || $http_code === 0) {
                echo json_encode(['status' => 'false', 'title' => 'Network Error', 'message' => 'Bybit API connection failed after ' . $max_retries . ' attempts: ' . ($curl_error ?: 'Timeout')]);
                return;
            }

            $res      = json_decode($response, true);
            $ret_code = isset($res['retCode']) ? (int) $res['retCode'] : -1;
            $ret_msg  = $res['retMsg'] ?? 'Unknown Bybit API Error';

            if ($ret_code !== 0 || !isset($res['result']['rows']) || !is_array($res['result']['rows'])) {
                echo json_encode(['status' => 'false', 'title' => 'Bybit API Error', 'message' => 'Bybit error (' . $ret_code . '): ' . $ret_msg]);
                return;
            }

            $matched         = null;
            $received_amount = 0.0;
            $received_curr   = 'USDT';

            foreach ($res['result']['rows'] as $entry) {
                $entry_id     = trim((string)($entry['id']     ?? ''));
                $entry_txid   = trim((string)($entry['txID']   ?? ''));
                $entry_amount = floatval($entry['amount']      ?? 0);
                $entry_coin   = strtoupper(trim((string)($entry['coin'] ?? '')));
                $entry_status = (int)($entry['status']         ?? 0);

                if ($entry_amount <= 0) continue;
                if ($entry_txid !== $order_id && $entry_id !== $order_id) continue;

                if ($entry_status !== 2) {
                    echo json_encode(['status' => 'false', 'title' => 'Transfer Not Completed', 'message' => 'Bybit transfer is still processing or failed. Please wait a moment and try again.']);
                    return;
                }

                if ($entry_coin !== 'USDT') {
                    echo json_encode(['status' => 'false', 'title' => 'Wrong Currency', 'message' => 'Payment must be in USDT. Received: ' . $entry_coin]);
                    return;
                }

                if (bccomp(number_format($entry_amount, 2, '.', ''), number_format($expected_usdt, 2, '.', ''), 2) !== 0) {
                    echo json_encode([
                        'status'  => 'false',
                        'title'   => 'Amount Mismatch',
                        'message' => sprintf('Found transfer, but amount does not match. Expected: %.2f USDT, Received: %.2f %s.', $expected_usdt, $entry_amount, $entry_coin),
                    ]);
                    return;
                }

                $matched         = $entry;
                $received_amount = $entry_amount;
                $received_curr   = $entry_coin;
                break;
            }

            if ($matched === null) {
                echo json_encode([
                    'status'  => 'false',
                    'title'   => 'Transaction Not Found',
                    'message' => 'Transaction ID "' . htmlspecialchars($order_id, ENT_QUOTES, 'UTF-8') . '" not found in Bybit internal deposit history. Check carefully and try again.',
                ]);
                return;
            }

            $source_info = [
                ['label' => 'Bybit Transaction ID', 'value' => $order_id],
                ['label' => 'Amount Paid (USDT)',   'value' => number_format($received_amount, 2)],
                ['label' => 'Expected (USDT)',      'value' => number_format($expected_usdt, 2)],
            ];

            $transferId = !empty($matched['txID']) ? (string) $matched['txID'] : (string) $matched['id'];
            $aliases = array_values(array_filter([(string)($matched['id'] ?? ''), (string)($matched['txID'] ?? '')]));
            if (!pp_set_transaction_status($bpid, 'completed', $data['gateway']['gateway_id'], $transferId, $source_info, $aliases, $tx)) {
                echo json_encode(['status' => 'false', 'title' => 'Payment could not be applied', 'message' => 'Refresh the payment status or contact support.']);
                return;
            }

            echo json_encode([
                'status'   => 'true',
                'title'    => 'Payment Verified!',
                'message'  => 'Your Bybit payment of ' . number_format($received_amount, 2) . ' USDT verified successfully.',
                'redirect' => pp_checkout_address($bpid),
            ]);
        }
    }
