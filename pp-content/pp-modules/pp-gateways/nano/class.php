<?php
    require_once __DIR__ . '/address.php';

    /**
     * Nano (XNO), paid straight into the merchant's own Nano account and
     * verified on a Nano node the merchant chooses. No processor and no API
     * key: the gateway only reads the account, it never holds a key.
     *
     * Each checkout asks for an exact amount: the price rounded up to whole
     * millionths of an XNO plus a small tag (below 0.000001 XNO) that makes it
     * unique among open checkouts. A payment counts only when the node reports
     * a confirmed send of exactly that amount to the merchant's account, made
     * after the checkout was created. The send block hash becomes the
     * transaction ID, so one transfer can never settle two payments.
     */
    class NanoGateway
    {
        const RAW_PER_XNO = '1000000000000000000000000000000';
        const MICRO_RAW   = '1000000000000000000000000';
        const TAG_STEP    = '1000000000000000000';
        const SENDER_KEY  = 'xno:';

        public function info()
        {
            return [
                'title'        => 'Nano (XNO)',
                'logo'         => 'assets/logo.svg',
                'currency'     => 'XNO',
                'tab'          => 'global',
                'gateway_type' => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#209ce9',
                'text_color'     => '#ffffff',
                'btn_color'      => '#209ce9',
                'btn_text_color' => '#ffffff',
            ];
        }

        public function fields()
        {
            return [
                ['name' => 'nano_address',    'label' => 'Your Nano address (nano_...)',                                     'type' => 'text', 'required' => true,  'placeholder' => 'nano_1...'],
                ['name' => 'node_url',        'label' => 'Nano node RPC URL (https)',                                         'type' => 'text', 'required' => true,  'placeholder' => 'https://your-node.example/rpc'],
                ['name' => 'node_auth',       'label' => 'Node Authorization header (optional)',                              'type' => 'text', 'required' => false, 'placeholder' => 'Bearer ...'],
                ['name' => 'conversion_rate', 'label' => 'Conversion Rate (e.g. 26 = 26 BDT per 1 XNO). Empty = the XNO rate under Currencies, which must exist either way', 'type' => 'text', 'required' => false, 'placeholder' => '26'],
            ];
        }

        public function supported_languages()
        {
            return ['en' => 'English'];
        }

        public function lang_text()
        {
            return [];
        }

        public function instructions($data)
        {
            return [];
        }

        /** The exact XNO amount for this checkout, in raw, before the tag. */
        public static function base_raw($data)
        {
            $options     = $data['options'] ?? [];
            $rate        = trim((string) ($options['conversion_rate'] ?? ''));
            $txnCurrency = strtoupper(trim((string) ($data['transaction']['currency'] ?? '')));
            $baseAmt     = (string) ($data['transaction']['amount'] ?? '0');
            $fee         = (string) ($data['transaction']['processing_fee'] ?? '0');
            $discount    = (string) ($data['transaction']['discount_amount'] ?? '0');

            if ($txnCurrency === 'XNO') {
                $xno = bcsub(bcadd(self::num($baseAmt), self::num($fee), 8), self::num($discount), 8);
            } elseif (is_numeric($rate) && bccomp($rate, '0', 8) > 0) {
                // Same order as the other personal gateways: the gateway's own rate first.
                $total = bcsub(bcadd(self::num($baseAmt), self::num($fee), 8), self::num($discount), 8);
                $xno   = bcdiv($total, $rate, 12);
            } else {
                // The checkout's own conversion, through the XNO rate under Currencies.
                $xno = self::num((string) ($data['transaction']['local_net_amount'] ?? '0'));
            }

            if (bccomp($xno, '0', 12) <= 0) {
                return '0';
            }

            return self::round_up_to_micro(bcmul($xno, self::RAW_PER_XNO, 0));
        }

        private static function num($value)
        {
            $value = trim((string) $value);
            return is_numeric($value) ? number_format((float) $value, 8, '.', '') : '0';
        }

        /** Rounds a raw amount up to whole millionths of an XNO, so the merchant never receives less. */
        public static function round_up_to_micro($raw)
        {
            $rest = bcmod($raw, self::MICRO_RAW);
            return bccomp($rest, '0') === 0 ? $raw : bcadd(bcsub($raw, $rest), self::MICRO_RAW);
        }

        /** "12.500000000000000123" style: raw to XNO with no trailing zeros. */
        public static function raw_to_xno($raw)
        {
            $raw = str_pad(ltrim((string) $raw, '0'), 31, '0', STR_PAD_LEFT);
            $whole = ltrim(substr($raw, 0, -30), '0');
            $fraction = rtrim(substr($raw, -30), '0');
            return ($whole === '' ? '0' : $whole) . ($fraction === '' ? '' : '.' . $fraction);
        }

        public static function normalize_account($account)
        {
            $account = strtolower(trim((string) $account));
            return preg_replace('/^xrb_/', 'nano_', $account);
        }

        function process_payment($data = [])
        {
            global $db_prefix;

            $address = self::normalize_account($data['options']['nano_address'] ?? '');
            $ref     = (string) ($data['transaction']['ref'] ?? '');
            $safeRef = preg_replace('/[^A-Za-z0-9_-]/', '', $ref);

            $expected = '';
            $existingRow = json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref', '* FROM', [':ref' => $ref]), true);
            $storedSender = (string) ($existingRow['response'][0]['sender'] ?? '');
            if (strpos($storedSender, self::SENDER_KEY) === 0 && ctype_digit(substr($storedSender, strlen(self::SENDER_KEY)))) {
                $expected = substr($storedSender, strlen(self::SENDER_KEY));
            }

            // The panel records every payment in the gateway currency through the
            // XNO rate under Currencies; without it no payment could be applied,
            // so nothing is quoted (the core leaves local_net_amount at 0).
            $recordable = strtoupper((string) ($data['transaction']['currency'] ?? '')) === 'XNO'
                || bccomp(self::num((string) ($data['transaction']['local_net_amount'] ?? '0')), '0', 8) > 0;

            $base = $recordable ? self::base_raw($data) : '0';
            if ($expected === '' && bccomp($base, '0') > 0 && $safeRef !== '') {
                // A tag below 0.000001 XNO that no other open checkout is using.
                for ($i = 0; $i < 25; $i++) {
                    $candidate = bcadd($base, bcmul(self::TAG_STEP, (string) random_int(1, 999999)));
                    $taken = json_decode(getData($db_prefix.'transaction', 'WHERE sender = :sender AND status = :status', '* FROM', [':sender' => self::SENDER_KEY.$candidate, ':status' => 'initiated']), true);
                    if (empty($taken['response'][0])) {
                        updateData($db_prefix.'transaction', ['sender'], [self::SENDER_KEY.$candidate], "ref='".$safeRef."'");
                        $expected = $candidate;
                        break;
                    }
                }
            }

            $ready   = $recordable && $expected !== '' && NanoGatewayAddress::isValid($address);
            $xno     = $ready ? self::raw_to_xno($expected) : '';
            $uri     = $ready ? 'nano:'.$address.'?amount='.$expected : '';
            $siteUrl = rtrim((string) pp_site_address(), '/');
            $ipnUrl  = pp_ipn_url($data['gateway']['gateway_id']);
?>
<script src="<?php echo htmlspecialchars($siteUrl.'/assets/js/qrcode.min.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<style>
.company-logo { display: none !important; }
.zini-gateway-card { border-radius: 12px !important; overflow: hidden !important; padding-top: 20px !important; }
.pp-nano-wrap { color: #1f2937; margin: 5px -20px 0 -20px; }
.pp-nano-header { background: #209ce9; color: #fff; padding: 18px 24px; text-align: center; }
.pp-nano-header-title { font-weight: 700; font-size: 20px; }
.pp-nano-header-sub { font-size: 14px; opacity: .9; margin-top: 4px; }
.pp-nano-body { padding: 24px; }
.pp-nano-qr { display: flex; justify-content: center; margin-bottom: 16px; }
.pp-nano-qr canvas, .pp-nano-qr img { border: 8px solid #fff; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.12); }
.pp-nano-row { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; margin-bottom: 12px; }
.pp-nano-label { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
.pp-nano-value { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 15px; word-break: break-all; display: flex; gap: 8px; align-items: flex-start; justify-content: space-between; }
.pp-nano-copy { cursor: pointer; color: #209ce9; font-size: 13px; white-space: nowrap; font-family: inherit; }
.pp-nano-btn { display: block; box-sizing: border-box; width: 100%; text-align: center; background: #209ce9; color: #fff !important; border: 0; border-radius: 10px; padding: 12px; font-weight: 600; text-decoration: none; margin-top: 8px; }
.pp-nano-btn.secondary { background: #fff; color: #209ce9 !important; border: 1px solid #209ce9; }
.pp-nano-note { font-size: 13px; color: #6b7280; margin-top: 12px; }
.pp-nano-status { font-size: 14px; margin-top: 12px; text-align: center; }
</style>

<div class="pp-nano-wrap">
    <div class="pp-nano-header">
        <div class="pp-nano-header-title">Pay with Nano (XNO)</div>
        <div class="pp-nano-header-sub">Usually confirmed in a few seconds</div>
    </div>
    <div class="pp-nano-body">
<?php if (!$ready): ?>
        <p>Nano payments are not available for this checkout right now. Please choose another payment method.</p>
<?php else: ?>
        <div class="pp-nano-qr" id="pp-nano-qr" data-uri="<?php echo htmlspecialchars($uri, ENT_QUOTES, 'UTF-8') ?>"></div>
        <div class="pp-nano-row">
            <div class="pp-nano-label">Send exactly</div>
            <div class="pp-nano-value"><span><?php echo htmlspecialchars($xno, ENT_QUOTES, 'UTF-8') ?> XNO</span>
                <span class="pp-nano-copy" onclick="pp_copy('<?php echo htmlspecialchars($xno, ENT_QUOTES, 'UTF-8') ?>', 'Amount Copied!')">Copy</span></div>
        </div>
        <div class="pp-nano-row">
            <div class="pp-nano-label">To</div>
            <div class="pp-nano-value"><span><?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="pp-nano-copy" onclick="pp_copy('<?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?>', 'Address Copied!')">Copy</span></div>
        </div>
        <a class="pp-nano-btn" href="<?php echo htmlspecialchars($uri, ENT_QUOTES, 'UTF-8') ?>">Open in a Nano wallet</a>
        <form class="payment-form-submit" method="POST">
            <input type="hidden" name="bpid" value="<?php echo htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') ?>">
            <button class="pp-nano-btn secondary payment-form-btn" type="submit">I have paid, check now</button>
        </form>
        <div class="pp-nano-status" id="pp-nano-status" aria-live="polite">Waiting for your payment...</div>
        <div class="pp-nano-note">Scan the code or use the wallet button so the exact amount is filled in. The last digits identify this payment; a different amount is not matched automatically.</div>
<?php endif; ?>
    </div>
</div>

<?php if ($ready): ?>
<script data-cfasync="false">
document.addEventListener("DOMContentLoaded", function () {
    var qr = document.getElementById("pp-nano-qr");
    if (qr && typeof QRCode !== "undefined") {
        new QRCode(qr, { text: qr.getAttribute("data-uri"), width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
    }
    var form = document.querySelector(".payment-form-submit");
    var btn = form.querySelector(".payment-form-btn");
    var statusEl = document.getElementById("pp-nano-status");
    var busy = false, done = false, started = Date.now();

    function check(manual) {
        if (busy || done) return;
        busy = true;
        if (manual) { btn.disabled = true; }
        fetch(<?php echo json_encode($ipnUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, { method: "POST", body: new FormData(form) })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                busy = false; btn.disabled = false;
                if (d.status === "true") {
                    done = true;
                    statusEl.textContent = d.message || "Payment received.";
                    if (d.redirect) { window.location.href = d.redirect; }
                    else if (typeof success === "function") { success(d); }
                    return;
                }
                statusEl.textContent = d.message || "Waiting for your payment...";
                if (manual && d.title !== "Waiting for payment" && typeof failed === "function") { failed(d.title, d.message); }
            })
            .catch(function () {
                busy = false; btn.disabled = false;
                if (manual && typeof failed === "function") { failed("Error", "Connection error. Please try again."); }
            });
    }

    form.addEventListener("submit", function (e) { e.preventDefault(); check(true); });
    var timer = setInterval(function () {
        if (done || Date.now() - started > 30 * 60 * 1000) { clearInterval(timer); return; }
        if (!document.hidden) { check(false); }
    }, 6000);
});
</script>
<?php endif; ?>
<?php
        }

        /**
         * Asks the node whether the exact amount has arrived. The customer only
         * presses "check" (and the page checks by itself every few seconds);
         * nothing they send is trusted.
         */
        function ipn($data = [])
        {
            error_reporting(0);
            if (ob_get_length()) { ob_clean(); }
            header('Content-Type: application/json');

            $bpid = is_string($_POST['bpid'] ?? null) ? trim($_POST['bpid']) : '';
            $tx = ppGatewayPayment($bpid, $data);
            if (!$tx || $tx['status'] !== 'initiated') {
                echo json_encode(['status' => 'false', 'title' => 'Invalid Request', 'message' => 'This payment is unavailable for verification.']);
                return;
            }

            $options = $data['gateway']['options'] ?? [];
            if (!is_array($options)) {
                $options = json_decode($options, true) ?? [];
            }

            $result = self::find_payment($tx, $options, [self::class, 'rpc']);
            if ($result['status'] !== 'paid') {
                echo json_encode(['status' => 'false', 'title' => $result['title'], 'message' => $result['message']]);
                return;
            }

            $source_info = [
                ['label' => 'Nano block', 'value' => $result['hash']],
                ['label' => 'From',       'value' => $result['sender']],
                ['label' => 'Amount (XNO)', 'value' => self::raw_to_xno($result['amount'])],
            ];

            if (!pp_set_transaction_status($bpid, 'completed', $data['gateway']['gateway_id'], $result['hash'], $source_info, [], $tx)) {
                echo json_encode(['status' => 'false', 'title' => 'Payment could not be applied', 'message' => 'Refresh the payment status or contact support.']);
                return;
            }

            echo json_encode([
                'status'   => 'true',
                'title'    => 'Payment Verified!',
                'message'  => 'Your Nano payment of '.self::raw_to_xno($result['amount']).' XNO was received.',
                'redirect' => pp_checkout_address($bpid),
            ]);
        }

        /**
         * Looks for a confirmed send of exactly the expected amount to the
         * merchant's account, made after the checkout was created.
         *
         * @param callable $rpc fn(string $url, ?string $auth, array $body): ?array
         * @return array{status: string, title: string, message: string, hash?: string, sender?: string, amount?: string}
         */
        public static function find_payment(array $tx, array $options, callable $rpc)
        {
            $waiting = ['status' => 'waiting', 'title' => 'Waiting for payment', 'message' => 'No confirmed payment of the exact amount yet. It usually takes a few seconds after you send.'];

            $sender = (string) ($tx['sender'] ?? '');
            $expected = strpos($sender, self::SENDER_KEY) === 0 ? substr($sender, strlen(self::SENDER_KEY)) : '';
            if ($expected === '' || !ctype_digit($expected)) {
                return ['status' => 'error', 'title' => 'Error', 'message' => 'The expected amount for this payment was not found.'];
            }

            $account = self::normalize_account($options['nano_address'] ?? '');
            $nodeUrl = trim((string) ($options['node_url'] ?? ''));
            $auth    = trim((string) ($options['node_auth'] ?? ''));
            if (!NanoGatewayAddress::isValid($account) || (!preg_match('#^https://#i', $nodeUrl) && !self::is_local_http($nodeUrl))) {
                return ['status' => 'error', 'title' => 'Configuration Error', 'message' => 'The Nano address or node URL in the gateway settings is not valid.'];
            }
            $auth = $auth === '' || $auth === '--' ? null : $auth;

            $created = strtotime((string) ($tx['created_date'] ?? '').' UTC');
            $notBefore = $created ? $created - 120 : 0;

            $receivable = $rpc($nodeUrl, $auth, ['action' => 'receivable', 'account' => $account, 'count' => '100', 'threshold' => $expected, 'source' => 'true']);
            $history    = $rpc($nodeUrl, $auth, ['action' => 'account_history', 'account' => $account, 'count' => '100', 'raw' => 'true']);
            if (!is_array($receivable) || !is_array($history) || isset($receivable['error']) || (isset($history['error']) && $history['error'] !== 'Account not found')) {
                return ['status' => 'error', 'title' => 'Node unavailable', 'message' => 'The Nano node could not be reached. Please try again in a moment.'];
            }

            $hashes = [];
            foreach ((is_array($receivable['blocks'] ?? null) ? $receivable['blocks'] : []) as $hash => $info) {
                if ((string) ($info['amount'] ?? '') === $expected) { $hashes[] = strtoupper((string) $hash); }
            }
            foreach ((is_array($history['history'] ?? null) ? $history['history'] : []) as $entry) {
                $subtype = (string) ($entry['subtype'] ?? $entry['type'] ?? '');
                if (in_array($subtype, ['receive', 'open'], true) && (string) ($entry['amount'] ?? '') === $expected) {
                    $hashes[] = strtoupper((string) ($entry['link'] ?? ''));
                }
            }
            $hashes = array_values(array_unique(array_filter($hashes, function ($h) { return preg_match('/^[0-9A-F]{64}$/D', $h) === 1; })));
            if ($hashes === []) {
                return $waiting;
            }

            $info = $rpc($nodeUrl, $auth, ['action' => 'blocks_info', 'hashes' => $hashes, 'json_block' => 'true', 'include_not_found' => 'true']);
            if (!is_array($info) || isset($info['error'])) {
                return ['status' => 'error', 'title' => 'Node unavailable', 'message' => 'The Nano node could not be reached. Please try again in a moment.'];
            }

            foreach ($hashes as $hash) {
                $block = $info['blocks'][$hash] ?? null;
                if (!is_array($block)) { continue; }
                $to = self::normalize_account($block['contents']['link_as_account'] ?? '');
                if (($block['confirmed'] ?? '') !== 'true'
                    || ($block['subtype'] ?? '') !== 'send'
                    || $to !== $account
                    || (string) ($block['amount'] ?? '') !== $expected
                    || (int) ($block['local_timestamp'] ?? 0) < $notBefore) {
                    continue;
                }
                return ['status' => 'paid', 'title' => 'Paid', 'message' => 'Paid', 'hash' => $hash,
                    'sender' => self::normalize_account($block['block_account'] ?? ''), 'amount' => $expected];
            }

            return $waiting;
        }

        /** Plain http only for a node on this machine or a private network. */
        public static function is_local_http($url)
        {
            $parts = parse_url((string) $url);
            if (!$parts || strtolower($parts['scheme'] ?? '') !== 'http' || empty($parts['host'])) {
                return false;
            }
            $host = trim($parts['host'], '[]');
            if ($host === 'localhost' || $host === '::1') {
                return true;
            }
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        public static function rpc($url, $auth, array $body)
        {
            $headers = ['Content-Type: application/json', 'Accept: application/json'];
            if ($auth !== null) { $headers[] = 'Authorization: '.$auth; }
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($body),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HTTPHEADER     => $headers,
            ]);
            $response = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($response === false || $code < 200 || $code >= 300) {
                return null;
            }
            $json = json_decode($response, true);
            return is_array($json) ? $json : null;
        }
    }
