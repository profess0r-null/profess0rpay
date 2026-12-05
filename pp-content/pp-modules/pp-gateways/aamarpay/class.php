<?php
    class AamarpayGateway
    {
        public function info()
        {
            return [
                'title'       => 'aamarPay Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#f39700',
                'text_color'        => '#504e52',
                'btn_color'        => '#f39700',
                'btn_text_color'        => '#504e52',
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
                    'name'  => 'signature_key',
                    'label' => 'Signature Key',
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

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://secure.aamarpay.com' : 'https://sandbox.aamarpay.com';

            $cus_name = trim((string) ($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string) ($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $payload = [
                'store_id' => (string) ($data['options']['store_id'] ?? ''),
                'tran_id' => (string) (time() . mt_rand(1000, 9999)),
                'success_url' => pp_callback_url(),
                'fail_url' => pp_checkout_address(),
                'cancel_url' => pp_checkout_address(),
                'amount' => (string) $data['transaction']['local_net_amount'],
                'currency' => (string) $data['transaction']['local_currency'],
                'signature_key' => (string) ($data['options']['signature_key'] ?? ''),
                'desc' => 'Payment',
                'cus_name' => $cus_name,
                'cus_email' => $cus_email,
                'cus_add1' => 'House B-158 Road 22',
                'cus_add2' => 'Mohakhali DOHS',
                'cus_city' => 'Dhaka',
                'cus_state' => 'Dhaka',
                'cus_postcode' => '1206',
                'cus_country' => 'Bangladesh',
                'cus_phone' => $cus_phone,
                'type' => 'json',
                'opt_a' => (string) ($data['transaction']['ref'] ?? ''),
            ];

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $base_url.'/jsonpost.php',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
                ),
            ));

            $response_curl_before = curl_exec($curl);

            curl_close($curl);

            $response_curl = json_decode((string) $response_curl_before, true);

            if(isset($response_curl['payment_url'])){
               echo '<script>location.href=' . json_encode($response_curl['payment_url'], JSON_HEX_TAG) . ';</script>';
            }else{
                echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars((string) $response_curl_before, ENT_QUOTES, 'UTF-8').'</div> <style>.loading-123412341234{display: none;}</style>';
            }
        }

        function callback($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://secure.aamarpay.com' : 'https://sandbox.aamarpay.com';

            $mer_txnid = trim((string) ($_POST['mer_txnid'] ?? ($_GET['mer_txnid'] ?? '')));
            if ($mer_txnid === '') {
                echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $query = http_build_query([
                'request_id' => $mer_txnid,
                'store_id' => (string) ($data['options']['store_id'] ?? ''),
                'signature_key' => (string) ($data['options']['signature_key'] ?? ''),
                'type' => 'json',
            ]);

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $base_url.'/api/v1/trxcheck/request.php?'.$query,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => array()
            ));

            $response = curl_exec($curl);

            curl_close($curl);

            $aamarpaydata = json_decode((string) $response, true);

            if (isset($aamarpaydata['pay_status']) && $aamarpaydata['pay_status'] == "Successful" && isset($aamarpaydata['status_code']) && $aamarpaydata['status_code'] == "2") {
                $expectedAmount = round((float) ($data['transaction']['local_net_amount'] ?? 0), 2);
                $expectedCurr = strtoupper((string) ($data['transaction']['local_currency'] ?? ''));
                $paidAmount = (isset($aamarpaydata['amount']) && is_numeric($aamarpaydata['amount'])) ? round((float) $aamarpaydata['amount'], 2) : -1.0;
                $paidCurr = strtoupper((string) ($aamarpaydata['currency'] ?? ''));
                if(($aamarpaydata['opt_a'] ?? '') == $data['transaction']['ref'] && $paidAmount >= 0 && abs($paidAmount - $expectedAmount) <= 0.01 && ($expectedCurr === '' || $paidCurr === '' || $paidCurr === $expectedCurr)){
                    $moreinfo = [
                        [
                            'label' => 'aamarPay Transaction ID',
                            'value' => $aamarpaydata['bank_trxid'] ?? ''
                        ],
                        [
                            'label' => 'Financial Entity',
                            'value' => $aamarpaydata['payment_processor'] ?? ''
                        ],
                        [
                            'label' => 'PG Transaction ID',
                            'value' => $aamarpaydata['pg_txnid'] ?? ''
                        ]
                    ];

                    pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $aamarpaydata['bank_trxid'] ?? $mer_txnid, $moreinfo);

                    echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                }else{
                    echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
                }
            }else{
                echo '<div class="alert alert-danger" role="alert">Transaction not valid or not found.</div><style>.loading-123412341234{display: none;}</style>';
            }
        }
    }
