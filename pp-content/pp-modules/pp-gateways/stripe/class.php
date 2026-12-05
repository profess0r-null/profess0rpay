<?php
    class StripeGateway
    {
        public function info()
        {
            return [
                'title'       => 'Stripe Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'USD',
                'tab'        => 'global',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#635bff',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#635bff',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'secret_key',
                    'label' => 'Stripe Secret Key',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'webhook_secret',
                    'label' => 'Stripe Webhook Secret',
                    'type'  => 'text',
                ],
            ];
        }

        function process_payment($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $success_url = pp_callback_url();

            $success_url .= (strpos($success_url, '?') === false ? '?' : '&') . "session_id={CHECKOUT_SESSION_ID}";

            $dataINT = [
                "line_items[0][price_data][currency]" => strtolower((string) ($data['transaction']['local_currency'] ?? 'usd')),
                "line_items[0][price_data][product_data][name]" => "Digital Product",
                "line_items[0][price_data][unit_amount]" => (int) round($data['transaction']['local_net_amount'] * 100), 
                "line_items[0][quantity]" => 1,
                "mode" => "payment",
                "success_url" => $success_url,
                "cancel_url" => pp_checkout_address(),

                "metadata[invoice_id]" => $data['transaction']['ref'],
            ];

            $ch = curl_init("https://api.stripe.com/v1/checkout/sessions");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_USERPWD, ($data['options']['secret_key'] ?? '') . ":"); 
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dataINT));

            $response = curl_exec($ch);
            curl_close($ch);

            $session = json_decode((string) $response, true);

            if (isset($session['id']) && !empty($session['url'])) {
                if (function_exists('ppStoreGatewayIntent')) {
                    ppStoreGatewayIntent($data, (string) $session['id']);
                }
                echo '<script>location.href=' . json_encode($session['url'], JSON_HEX_TAG) . ';</script>';
            } else {
                echo "<center>Error creating session: ".htmlspecialchars((string) $response, ENT_QUOTES, 'UTF-8')."</center> <style>.loading-123412341234{display: none;}</style>";
            }
        }

        function callback($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $session_id = trim((string) ($_GET['session_id'] ?? ''));
            if ($session_id === '' || !preg_match('/^cs_[A-Za-z0-9_]+$/D', $session_id)) {
                echo "<center>Payment not completed or failed!</center> <style>.loading-123412341234{display: none;}</style>";
                return;
            }

            $ch = curl_init("https://api.stripe.com/v1/checkout/sessions/" . rawurlencode($session_id));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_USERPWD, ($data['options']['secret_key'] ?? '') . ":"); 
            $response = curl_exec($ch);
            curl_close($ch);

            $session = json_decode((string) $response, true);

            if (isset($session['payment_status']) && $session['payment_status'] === 'paid') {
                $payment_intent_id = (string) ($session['payment_intent'] ?? '');

                if ($payment_intent_id !== '') {
                    $ch = curl_init("https://api.stripe.com/v1/payment_intents/" . rawurlencode($payment_intent_id));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                    curl_setopt($ch, CURLOPT_USERPWD, ($data['options']['secret_key'] ?? '') . ":");
                    $pi_response = curl_exec($ch);
                    curl_close($ch);

                    $payment_intent = json_decode((string) $pi_response, true);

                    if (isset($payment_intent['status']) && $payment_intent['status'] === 'succeeded') {
                        $expectedCents = (int) round(((float) ($data['transaction']['local_net_amount'] ?? 0)) * 100);
                        $expectedCurr = strtolower((string) ($data['transaction']['local_currency'] ?? 'usd'));
                        $paidCents = isset($payment_intent['amount_received']) && is_numeric($payment_intent['amount_received']) ? (int) $payment_intent['amount_received'] : -1;
                        $paidCurr = strtolower((string) ($payment_intent['currency'] ?? ($session['currency'] ?? '')));

                        if(($session['metadata']['invoice_id'] ?? '') == $data['transaction']['ref'] && $paidCents >= 0 && abs($paidCents - $expectedCents) <= 1 && ($paidCurr === '' || $paidCurr === $expectedCurr)){
                            $moreinfo = [
                                [
                                    'label' => 'Session ID',
                                    'value' => $session['id']
                                ]
                            ];

                            pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $payment_intent['id'], $moreinfo);

                            echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                        }else{
                            echo "<center>Payment not completed or failed!</center> <style>.loading-123412341234{display: none;}</style>";
                        }
                    } else {
                        echo "<center>Payment not completed or failed!</center> <style>.loading-123412341234{display: none;}</style>";
                    }
                } else {
                    echo "<center>Payment not completed or failed!</center> <style>.loading-123412341234{display: none;}</style>";
                }
            } else {
                echo "<center>Payment not completed or failed!</center> <style>.loading-123412341234{display: none;}</style>";
            }
        }

        function ipn($data = []){
            $raw = file_get_contents('php://input', false, null, 0, 262145);
            $sigHeader = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
            $webhookSecret = trim((string) ($data['gateway']['options']['webhook_secret'] ?? ($data['options']['webhook_secret'] ?? '')));

            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($raw) || strlen($raw) > 262144 || $sigHeader === '' || $webhookSecret === '' || $webhookSecret === '--') {
                http_response_code(400);
                echo 'Invalid Stripe webhook';
                return;
            }

            $timestamp = '';
            $signatures = [];
            foreach (explode(',', $sigHeader) as $part) {
                $kv = explode('=', trim($part), 2);
                if (count($kv) === 2) {
                    if ($kv[0] === 't') { $timestamp = $kv[1]; }
                    if ($kv[0] === 'v1') { $signatures[] = $kv[1]; }
                }
            }

            if ($timestamp === '' || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300 || empty($signatures)) {
                http_response_code(400);
                echo 'Invalid Stripe signature';
                return;
            }

            $expectedSig = hash_hmac('sha256', $timestamp . '.' . $raw, $webhookSecret);
            $valid = false;
            foreach ($signatures as $sig) {
                if (hash_equals($expectedSig, $sig)) { $valid = true; break; }
            }
            if (!$valid) {
                http_response_code(400);
                echo 'Invalid Stripe signature';
                return;
            }

            $event = json_decode($raw, true);
            if (is_array($event) && ($event['type'] ?? '') === 'checkout.session.completed') {
                $session = $event['data']['object'] ?? [];
                if (($session['payment_status'] ?? '') === 'paid') {
                    $ref = (string) ($session['metadata']['invoice_id'] ?? '');
                    $pi = (string) ($session['payment_intent'] ?? ($session['id'] ?? ''));
                    if ($ref !== '' && $pi !== '') {
                        $tx = function_exists('ppGatewayPayment') ? ppGatewayPayment($ref, $data) : null;
                        $amountOk = false;
                        if (is_array($tx) && isset($session['amount_total']) && is_numeric($session['amount_total'])) {
                            $localAmt = (float) ($tx['local_net_amount'] ?? 0);
                            $expectedAmt = $localAmt > 0 ? $localAmt : (float) ($tx['amount'] ?? 0);
                            $expectedCurr = strtolower((string) ($localAmt > 0 ? ($tx['local_currency'] ?? '') : ($tx['currency'] ?? '')));
                            $paidCurr = strtolower((string) ($session['currency'] ?? ''));
                            if ($expectedAmt > 0) {
                                $expectedCents = (int) round($expectedAmt * 100);
                                $currOk = ($expectedCurr === '' || $paidCurr === '' || $paidCurr === $expectedCurr);
                                $amountOk = $currOk && abs(((int) $session['amount_total']) - $expectedCents) <= 1;
                            }
                        }
                        if ($amountOk) {
                            $moreinfo = [['label' => 'Session ID', 'value' => (string) ($session['id'] ?? '')]];
                            pp_set_transaction_status($ref, 'completed', $data['gateway']['gateway_id'], $pi, $moreinfo);
                        }
                    }
                }
            }

            http_response_code(200);
            echo 'ok';
        }
    }
