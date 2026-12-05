<?php
    class OxapayGateway
    {
        public function info()
        {
            return [
                'title'       => 'OxaPay Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'USD',
                'tab'        => 'global',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#1a34c2',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#1a34c2',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'api_key',
                    'label' => 'Merchant Api Key',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'fee_paid_by_payer',
                    'label' => 'Fee Paid By',
                    'type'  => 'select',
                    'options' => [
                        '0'  => 'Merchant',
                        '1' => 'Payer',
                    ],
                    'value' => '1',
                    'required' => true,
                    'multiple' => false,
                ],
                [
                    'name'  => 'under_paid_coverage',
                    'label' => 'Under Paid Coverage',
                    'type'  => 'text',
                    'value' => '0',
                ],
                [
                    'name'  => 'mixed_payment',
                    'label' => 'Mixed Payment',
                    'type'  => 'select',
                    'options' => [
                        'allow'  => 'Allow',
                        'disallow' => 'Disallow',
                    ],
                    'value' => 'disallow',
                    'required' => true,
                    'multiple' => false,
                ],
                [
                    'name'  => 'mode',
                    'label' => 'Mode',
                    'type'  => 'select',
                    'options' => [
                        'live'  => 'Live',
                        'sandbox' => 'Sandbox',
                    ],
                    'value' => 'live',
                    'required' => true,
                    'multiple' => false,
                ],
            ];
        }

        function process_payment($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $url = "https://api.oxapay.com/v1/payment/invoice";

            $customerEmail = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            $datas = [
                "amount" => (float) ($data['transaction']['local_net_amount'] ?? 0),
                "currency" => (string) ($data['transaction']['local_currency'] ?? 'USD'),
                "lifetime" => 30,
                "fee_paid_by_payer" => (int) ($data['options']['fee_paid_by_payer'] ?? 0),
                "under_paid_coverage" => (float) ($data['options']['under_paid_coverage'] ?? 0),
                "to_currency" => "USDT",
                "auto_withdrawal" => false,
                "mixed_payment" => (($data['options']['mixed_payment'] ?? 'disallow') === 'allow') ? true : false,
                "callback_url" => pp_ipn_url($data['gateway']['gateway_id']),
                "return_url" => pp_callback_url(),
                "order_id" => rand().'-BP-'.$data['transaction']['ref'],
                "sandbox" => (($data['options']['mode'] ?? 'sandbox') === 'live') ? false : true
            ];
            if ($customerEmail !== '' && $customerEmail !== '--' && filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                $datas['email'] = $customerEmail;
            }

            $ch = curl_init($url);

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($datas),
                CURLOPT_HTTPHEADER => [
                    "merchant_api_key: ".($data['options']['api_key'] ?? ''),
                    "Content-Type: application/json"
                ],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $response = curl_exec($ch);

            curl_close($ch);

            $response_de = json_decode((string) $response, true);

            if(isset($response_de['data']['payment_url'])){
                $providerRef = (string) ($response_de['data']['track_id'] ?? '');
                if (!ppStoreGatewayIntent($data, $providerRef)) {
                    echo '<div class="alert alert-danger">Could not bind the OxaPay invoice to this payment.</div>';
                    return;
                }
                set_env('oxapay-gateway-pp_'.$data['transaction']['ref'], $providerRef, $data['brand']['id']);
                echo '<script>location.href='.json_encode($response_de['data']['payment_url'], JSON_HEX_TAG).';</script>';
            }else{
                echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars((string) $response, ENT_QUOTES, 'UTF-8').'</div> <style>.loading-123412341234{display: none;}</style>';
            }
        }

        function callback($data = []){
            $ref = (string) ($data['transaction']['ref'] ?? '');
            $brand = (string) ($data['brand']['id'] ?? '');
            $track = (string) get_env('oxapay-gateway-pp_'.$ref, $brand);
            $key = (string) ($data['options']['api_key'] ?? ($data['gateway']['options']['api_key'] ?? ''));
            if (!preg_match('/^[0-9]{1,40}$/D', $track) || $key === '' || $key === '--') {
                echo 'Payment reference unavailable.';
                return;
            }
            $ch = curl_init('https://api.oxapay.com/v1/payment/'.$track);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['merchant_api_key: '.$key, 'Content-Type: application/json'],
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
            $body = curl_exec($ch);
            $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $reply = $httpStatus === 200 && is_string($body) ? json_decode($body, true) : null;
            if ($this->settle($data, $reply['data'] ?? [], $track, $ref)) {
                echo '<script>location.href='.json_encode(pp_checkout_address($ref), JSON_HEX_TAG).';</script>';
                return;
            }
            echo '<div class="alert alert-warning">OxaPay has not confirmed this payment.</div>';
        }

        function ipn($data = []){
            $raw = file_get_contents('php://input', false, null, 0, 65537);
            $secret = (string) ($data['gateway']['options']['api_key'] ?? ($data['options']['api_key'] ?? ''));
            $signature = (string) ($_SERVER['HTTP_HMAC'] ?? '');
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($raw) || strlen($raw) > 65536 || $secret === '' || $secret === '--'
                || !hash_equals(hash_hmac('sha512', $raw, $secret), strtolower($signature))) {
                http_response_code(400);
                echo 'Invalid OxaPay callback';
                return;
            }
            $event = json_decode($raw, true);
            if (!is_array($event) || ($event['type'] ?? '') !== 'invoice') {
                http_response_code(400);
                return;
            }
            if (strtolower((string) ($event['status'] ?? '')) === 'paid') {
                $track = (string) ($event['track_id'] ?? '');
                $ref = explode('-BP-', (string) ($event['order_id'] ?? ''), 2)[1] ?? '';
                if (!$this->settle($data, $event, $track, $ref)) {
                    http_response_code(409);
                    echo 'OxaPay payment could not be applied';
                    return;
                }
            }
            http_response_code(200);
            echo 'ok';
        }

        private function settle(array $context, array $event, string $track, string $ref): bool
        {
            if (strtolower((string) ($event['status'] ?? '')) !== 'paid' || (string) ($event['track_id'] ?? '') !== $track
                || (explode('-BP-', (string) ($event['order_id'] ?? ''), 2)[1] ?? '') !== $ref) return false;
            $payment = ppFindGatewayIntent($ref, $track, $context);
            if (!$payment || !ppSettlementAmountMatches($payment, $event['amount'] ?? null, $event['currency'] ?? null)) return false;
            if (in_array($payment['status'], ['completed','refunded'], true)) return (string) $payment['trx_id'] === $track;
            return pp_set_transaction_status($ref, 'completed', $context['gateway']['gateway_id'], $track, [], [], $payment);
        }

    }
