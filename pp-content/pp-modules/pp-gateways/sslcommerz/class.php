<?php
    class SslcommerzGateway
    {
        public function info()
        {
            return [
                'title'       => 'SSLCommerz Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#295cab',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#295cab',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'store_id',
                    'label' => 'Store ID',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'store_password',
                    'label' => 'Store Password',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'product_category',
                    'label' => 'Product Category',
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

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';

            $url = $base_url."/gwprocess/v4/api.php";

            $tran_id = 'SSL' . time() . mt_rand(1000, 9999);

            $cus_name = trim((string) ($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string) ($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $data_ini = array(
                "store_id" => ($data['options']['store_id'] ?? ''),
                "store_passwd" => ($data['options']['store_password'] ?? ''),
                "total_amount" => $data['transaction']['local_net_amount'],
                "currency" => $data['transaction']['local_currency'],
                "tran_id" => $tran_id,
                "success_url" => pp_callback_url(),
                "fail_url" => pp_checkout_address(),
                "cancel_url" => pp_checkout_address(),
                "ipn_url" => pp_checkout_address(),
                "emi_option" => "0",
                "cus_name" => $cus_name,
                "cus_email" => $cus_email,
                "cus_phone" => $cus_phone,
                "cus_add1" => "Suite 101",
                "cus_add2" => "Suite 101",
                "cus_city" => "Dhaka",
                "cus_state" => "Dhaka",
                "cus_postcode" => "1207",
                "cus_country" => "Bangladesh",
                "cus_fax" => "",
                "shipping_method" => "NO",
                "num_of_item" => "1",
                "product_name" => ($data['options']['product_category'] ?? ''),
                "product_category" => ($data['options']['product_category'] ?? ''),
                "product_profile" => "general",
                "product_amount" => $data['transaction']['local_net_amount'],
                "vat" => "0.00",
                "discount_amount" => "0.00",
                "convenience_fee" => "0.00",
                "value_a" => $data['transaction']['ref']
            );

            $ch = curl_init($url);

            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data_ini));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

            $response_curl_before = curl_exec($ch);
            $response_curl = json_decode((string) $response_curl_before, true);

            curl_close($ch);

            if(($response_curl['status'] ?? '') === "SUCCESS" && !empty($response_curl['GatewayPageURL'])){
                echo '<script>location.href='.json_encode($response_curl['GatewayPageURL'], JSON_HEX_TAG).';</script>';
            }else{
                echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars((string) $response_curl_before, ENT_QUOTES, 'UTF-8').'</div> <style>.loading-123412341234{display: none;}</style>';
            }
        }

        function callback($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://securepay.sslcommerz.com' : 'https://sandbox.sslcommerz.com';

            $tran_id = trim((string) ($_POST['tran_id'] ?? ($_GET['tran_id'] ?? '')));
            if ($tran_id === '') {
                echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $query = http_build_query([
                'tran_id' => $tran_id,
                'store_id' => (string) ($data['options']['store_id'] ?? ''),
                'store_passwd' => (string) ($data['options']['store_password'] ?? ''),
                'format' => 'json',
            ]);
            $url = $base_url."/validator/api/merchantTransIDvalidationAPI.php?".$query;

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

            $response = curl_exec($ch);

            $data_verify = json_decode((string) $response, true);

            if (isset($data_verify['APIConnect']) && $data_verify['APIConnect'] === 'DONE' && isset($data_verify['no_of_trans_found']) && $data_verify['no_of_trans_found'] > 0 && isset($data_verify['element'][0]['status']) && in_array($data_verify['element'][0]['status'], ['VALID', 'VALIDATED'])){
                $transaction = $data_verify['element'][0];
                $expectedAmount = round((float) ($data['transaction']['local_net_amount'] ?? 0), 2);
                $expectedCurr = strtoupper((string) ($data['transaction']['local_currency'] ?? ''));
                $paidAmount = (isset($transaction['currency_amount']) && is_numeric($transaction['currency_amount']))
                    ? round((float) $transaction['currency_amount'], 2)
                    : ((isset($transaction['amount']) && is_numeric($transaction['amount'])) ? round((float) $transaction['amount'], 2) : -1.0);
                $paidCurr = strtoupper((string) ($transaction['currency_type'] ?? ($transaction['currency'] ?? '')));

                if(($transaction['value_a'] ?? '') == $data['transaction']['ref'] && $paidAmount >= 0 && abs($paidAmount - $expectedAmount) <= 0.01 && ($expectedCurr === '' || $paidCurr === '' || $paidCurr === $expectedCurr)){
                    $moreinfo = [
                        [
                            'label' => 'SSLCommerz TransactionId',
                            'value' => $transaction['val_id'] ?? ''
                        ],
                        [
                            'label' => 'Financial Entity',
                            'value' => $transaction['bank_gw'] ?? ''
                        ],
                        [
                            'label' => 'PG Transaction ID',
                            'value' => $transaction['bank_tran_id'] ?? ''
                        ]
                    ];

                    pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $transaction['tran_id'] ?? $tran_id, $moreinfo);

                    echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                }else{
                    echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
            }

            curl_close($ch);
        }
    }