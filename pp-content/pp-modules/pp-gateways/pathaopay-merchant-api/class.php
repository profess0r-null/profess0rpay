<?php
    class PathaopayMerchantApiGateway
    {
        public function info()
        {
            return [
                'title'       => 'PathaoPay Merchant Api',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#3b82de',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#3b82de',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'api_key',
                    'label' => 'Api Key',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'secret_key',
                    'label' => 'Secret Key',
                    'type'  => 'text',
                    'required' => true,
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

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://api.pathaopay.com' : 'https://api-stage.pathaopay.com';

            $amount = (int) round($data['transaction']['local_net_amount'] * 100);

            $refid = uniqid("ORDER_").'-BP-'.$data['transaction']['ref'];

            $payload = [
                "amount" => $amount, 
                "merchant_reference_id" => $refid,
                "force_otp" => false,
                "merchant_callback_url" => pp_callback_url()
            ];

            $ch = curl_init($base_url.'/api/v1/settlements/request-payment');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_POST => true,
                CURLOPT_HEADER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json",
                    "Application-Key: ".($data['options']['api_key'] ?? ''),
                    "Application-Secret: ".($data['options']['secret_key'] ?? '')
                ],
                CURLOPT_POSTFIELDS => json_encode($payload)
            ]);

            $full_response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $response_headers = is_string($full_response) ? substr($full_response, 0, $header_size) : '';
            $response_body = is_string($full_response) ? substr($full_response, $header_size) : '';

            curl_close($ch);

            $result = json_decode($response_body, true);

            if ($httpCode === 200 && isset($result['data']['redirect_url'])) {
                $headers_array = [];
                foreach (explode("\r\n", $response_headers) as $line) {
                    if (strpos($line, ':') !== false) {
                        list($key, $value) = explode(':', $line, 2);

                        $headers_array[strtolower(trim($key))] = trim($value);
                    }
                }

                $refToken = $headers_array['payment-reference-token'] ?? '';
                $invoiceId = (string) ($result['data']['invoice_id'] ?? '');
                $_SESSION['pp_pathaopay_reference_token'] = $refToken;
                $_SESSION['pp_pathaopay_invoice_id'] = $invoiceId;

                $txRef = (string) ($data['transaction']['ref'] ?? '');
                if ($txRef !== '' && $refToken !== '' && $invoiceId !== '') {
                    set_env('pathaopay-ctx-'.$txRef, json_encode(['token' => $refToken, 'invoice_id' => $invoiceId]));
                }

                echo '<script>location.href=' . json_encode($result['data']['redirect_url'], JSON_HEX_TAG) . ';</script>';
            } else {
                echo "<center>".htmlspecialchars($response_body ?: 'PathaoPay initialize error.', ENT_QUOTES, 'UTF-8')."</center> <style>.loading-123412341234{display: none;}</style>";
            }
        }

        function callback($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://api.pathaopay.com' : 'https://api-stage.pathaopay.com';

            $txRef = (string) ($data['transaction']['ref'] ?? '');
            $invoiceId = (string) ($_SESSION['pp_pathaopay_invoice_id'] ?? '');
            $refToken = (string) ($_SESSION['pp_pathaopay_reference_token'] ?? '');
            if (($invoiceId === '' || $refToken === '') && $txRef !== '') {
                $saved = json_decode((string) get_env('pathaopay-ctx-'.$txRef), true);
                if (is_array($saved)) {
                    $invoiceId = $invoiceId !== '' ? $invoiceId : (string) ($saved['invoice_id'] ?? '');
                    $refToken = $refToken !== '' ? $refToken : (string) ($saved['token'] ?? '');
                }
            }

            if ($invoiceId === '' || $refToken === '') {
                echo '<div class="alert alert-danger" role="alert">Missing PathaoPay payment session. Please retry from checkout.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $payload = [
                "invoice_id" => $invoiceId
            ];

            $ch = curl_init($base_url.'/api/v1/settlements/request-payment/capture');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_POST => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json",
                    "Application-Key: ".($data['options']['api_key'] ?? ''),
                    "Application-Secret: ".($data['options']['secret_key'] ?? ''),
                    "Payment-Reference-Token: ".$refToken
                ],
                CURLOPT_POSTFIELDS => json_encode($payload)
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $result = json_decode((string) $response, true);

            if ($httpCode === 200 && ($result['data']['status'] ?? '') === 'success') {
                $parts = explode('-BP-', (string) ($result['data']['merchant_reference_id'] ?? ''), 2);
                $expectedPaisa = (int) round(((float) ($data['transaction']['local_net_amount'] ?? 0)) * 100);
                $paidPaisa = (isset($result['data']['amount']) && is_numeric($result['data']['amount'])) ? (int) $result['data']['amount'] : -1;

                if(($parts[1] ?? '') == $data['transaction']['ref'] && $paidPaisa >= 0 && abs($paidPaisa - $expectedPaisa) <= 1){
                    $moreinfo = [
                        [
                            'label' => 'Invoice ID',
                            'value' => $result['data']['invoice_id'] ?? $invoiceId
                        ],
                        [
                            'label' => 'Merchant Reference ID',
                            'value' => $result['data']['merchant_reference_id'] ?? ''
                        ]
                    ];

                    pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $result['data']['transaction_id'] ?? $invoiceId, $moreinfo);

                    echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                }else{
                    echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                $errTitle = htmlspecialchars((string) ($result['title'] ?? ($result['message'] ?? 'Payment verification failed.')), ENT_QUOTES, 'UTF-8');
                echo '<div class="alert alert-danger" role="alert">'.$errTitle.'</div><style>.loading-123412341234{display: none;}</style>';
            }
        }
    }