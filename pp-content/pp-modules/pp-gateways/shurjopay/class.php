<?php
    class ShurjopayGateway
    {
        public function info()
        {
            return [
                'title'       => 'shurjoPay Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#229454',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#229454',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'prefix',
                    'label' => 'Transaction Prefix',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'username',
                    'label' => 'Username',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'password',
                    'label' => 'Password',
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

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://engine.shurjopayment.com' : 'https://sandbox.shurjopayment.com';

            $data_token = [
                "username" => ($data['options']['username'] ?? ''),
                "password" => ($data['options']['password'] ?? '')
            ];

            $ch = curl_init($base_url."/api/get_token");

            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json"
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data_token));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);

            $response = curl_exec($ch);

            curl_close($ch);

            $response = json_decode((string) $response, true);
            $spToken = trim((string) ($response['token'] ?? ''));
            $spStoreId = trim((string) ($response['store_id'] ?? ''));
            if ($spToken === '' || $spStoreId === '') {
                echo '<div class="alert alert-danger" role="alert">Unable to authenticate with shurjoPay. Please check gateway credentials.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $cus_name = trim((string) ($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string) ($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $data_ini = [
                'prefix' => ($data['options']['prefix'] ?? 'bp'),
                'token' => $spToken,
                'return_url' => pp_ipn_url($data['gateway']['gateway_id']),
                'cancel_url' => pp_checkout_address(),
                'store_id' => $spStoreId,
                'amount' => $data['transaction']['local_net_amount'],
                'order_id' => rand().'-BP-'.$data['transaction']['ref'],
                'currency' => strtoupper((string) ($data['transaction']['local_currency'] ?? 'BDT')),
                'customer_name' => $cus_name,
                'customer_address' => 'dhaka',
                'customer_phone' => $cus_phone,
                'customer_city' => 'Dhaka',

                'client_ip' => '102.101.1.1',
                'discount_amount' => '0',
                'disc_percent' => '0',
                'customer_email' => $cus_email,
                'customer_state' => 'dhaka',
                'customer_postcode' => '2113',
                'customer_country' => 'BD',
                'shipping_address' => '',
                'shipping_city' => '',
                'shipping_country' => '',
                'received_person_name' => '',
                'shipping_phone_number' => $cus_phone
            ];

            $ch = curl_init($base_url."/api/secret-pay");

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data_ini);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $spToken
            ]);

            $response_curl_before = curl_exec($ch);

            curl_close($ch);

            $response_curl = json_decode((string) $response_curl_before, true);

            if(isset($response_curl['checkout_url'])){
                $providerRef = (string) ($response_curl['sp_order_id'] ?? '');
                if (!ppStoreGatewayIntent($data, $providerRef)) {
                    echo '<div class="alert alert-danger">Could not bind the shurjoPay order to this payment.</div>';
                    return;
                }
                echo '<script>location.href='.json_encode($response_curl['checkout_url'], JSON_HEX_TAG).';</script>';
            }else{
                echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars((string) $response_curl_before, ENT_QUOTES, 'UTF-8').'</div> <style>.loading-123412341234{display: none;}</style>';
            }
        }

        function ipn($data = []){
            $base_url = (($data['gateway']['options']['mode'] ?? 'sandbox') === 'live') ? 'https://engine.shurjopayment.com' : 'https://sandbox.shurjopayment.com';

            $order_id = is_string($_GET['order_id'] ?? null) ? $_GET['order_id'] : '';

            if (!preg_match('/^[A-Za-z0-9_.:-]{1,100}$/D', $order_id)) {
                echo 'Direct access detected!';
            }else{
                $data_token = [
                    "username" => ($data['gateway']['options']['username'] ?? ''),
                    "password" => ($data['gateway']['options']['password'] ?? '')
                ];

                $ch = curl_init($base_url."/api/get_token");

                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Content-Type: application/json"
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data_token));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);

                $response = curl_exec($ch);

                curl_close($ch);

                $response = json_decode($response, true);

                $data_ipn = [
                    "order_id" => $order_id
                ];

                $ch = curl_init($base_url."/api/verification");

                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . ($response['token'] ?? ''),
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data_ipn));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);

                $response = curl_exec($ch);

                curl_close($ch);

                $data_gateway = json_decode($response, true);

                $event = $data_gateway[0] ?? [];
                $ref = explode('-BP-', (string) ($event['customer_order_id'] ?? ''), 2)[1] ?? '';
                $payment = ppFindGatewayIntent($ref, $order_id, $data);
                $bankReference = (string) ($event['bank_trx_id'] ?? '');
                if ((string) ($event['sp_code'] ?? '') !== '1000' || strcasecmp((string) ($event['bank_status'] ?? ''), 'success') !== 0
                    || (string) ($event['order_id'] ?? '') !== $order_id || !$payment || $bankReference === ''
                    || !ppSettlementAmountMatches($payment, $event['received_amount'] ?? null, $event['currency'] ?? null)) {
                    http_response_code(409);
                    echo 'shurjoPay has not confirmed the expected payment.';
                    return;
                }
                $details = [['label' => 'shurjoPay Order ID', 'value' => $order_id]];
                if (!in_array($payment['status'], ['completed','refunded'], true) || (string) $payment['trx_id'] !== $bankReference) {
                    if (!pp_set_transaction_status($ref, 'completed', $data['gateway']['gateway_id'], $bankReference, $details, [$order_id], $payment)) {
                        http_response_code(409);
                        echo 'shurjoPay payment could not be applied.';
                        return;
                    }
                }
                echo '<script>location.href='.json_encode(pp_checkout_address($ref), JSON_HEX_TAG).';</script>';
            }
        }

    }
