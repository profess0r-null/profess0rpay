<?php
    class EpsGateway
    {
        public function info()
        {
            return [
                'title'       => 'EPS Gateway',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#ee2d42',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#ee2d42',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'merchant_id',
                    'label' => 'Merchant ID',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'store_id',
                    'label' => 'Store id',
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
                    'name'  => 'hashkey',
                    'label' => 'Hash key',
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

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://pgapi.eps.com.bd' : 'https://sandboxpgapi.eps.com.bd';

            $x_hash = base64_encode( hash_hmac( 'sha512', $data['options']['username'] ?? '', $data['options']['hashkey'] ?? '', true ));

            $ch = curl_init($base_url . '/v1/Auth/GetToken');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-hash: ' . $x_hash
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'userName' => $data['options']['username'] ?? '',
                    'password' => $data['options']['password'] ?? ''
                ])
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $tokenData = json_decode($response, true);

            if (empty($tokenData['token'])) {
                echo "<center>EPS Token Error</center> <style>.loading-123412341234{display: none;}</style>";
                exit();
            }

            $token = $tokenData['token'];

            $merchantTransactionId = time() . rand(1000, 9999);
            $x_hash = base64_encode( hash_hmac( 'sha512', $merchantTransactionId, $data['options']['hashkey'] ?? '', true ));

            $cus_name = trim((string) ($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string) ($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $payload = [
                'merchantId' => $data['options']['merchant_id'] ?? '',
                'storeId' => $data['options']['store_id'] ?? '',
                'CustomerOrderId' => (string) $merchantTransactionId,
                'merchantTransactionId' => $merchantTransactionId,
                'transactionTypeId' => 1, 
                'totalAmount' => $data['transaction']['local_net_amount'],
                'successUrl' => pp_callback_url(),
                'failUrl' => pp_checkout_address(),
                'cancelUrl' => pp_checkout_address(),
                'customerName' => $cus_name,
                'customerEmail' => $cus_email,
                'customerAddress' => 'N/A',
                'customerCity' => 'N/A',
                'customerState' => 'N/A',
                'customerPostcode' => '0000',
                'customerCountry' => 'BD',
                'customerPhone' => $cus_phone,
                'productName' => 'Digital Products',
                'ValueA' => (string) $data['transaction']['ref']
            ];

            $ch = curl_init($base_url . '/v1/EPSEngine/InitializeEPS');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token,
                    'x-hash: ' . $x_hash
                ],
                CURLOPT_POSTFIELDS => json_encode($payload)
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $initData = json_decode($response, true);

            if (empty($initData['RedirectURL'])) {
                echo "<center>EPS Initialize Error</center> <style>.loading-123412341234{display: none;}</style>";
                exit();
            }

            $redirectUrl = $initData['RedirectURL'];

            echo '<script>location.href="' . $redirectUrl . '";</script>';
        }

        function callback($data = []){
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live') ? 'https://pgapi.eps.com.bd' : 'https://sandboxpgapi.eps.com.bd';

            $merchantTransactionId = $_GET['MerchantTransactionId'] ?? '';
            $epsTransactionId = $_GET['EPSTransactionId'] ?? '';

            if (!$merchantTransactionId || !$epsTransactionId) {
                echo "<center>Invalid EPS response</center> <style>.loading-123412341234{display: none;}</style>";
                exit();
            }

            $x_hash = base64_encode( hash_hmac( 'sha512', $data['options']['username'] ?? '', $data['options']['hashkey'] ?? '', true ));

            $ch = curl_init($base_url . '/v1/Auth/GetToken');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-hash: ' . $x_hash
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'userName' => $data['options']['username'] ?? '',
                    'password' => $data['options']['password'] ?? ''
                ])
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $tokenData = json_decode($response, true);

            if (empty($tokenData['token'])) {
                echo "<center>EPS Token Error</center> <style>.loading-123412341234{display: none;}</style>";
                exit();
            }

            $token = $tokenData['token'];

            $url = $base_url . '/v1/EPSEngine/CheckMerchantTransactionStatus'. '?merchantTransactionId=' . urlencode($merchantTransactionId). '&EPSTransactionId=' . urlencode($epsTransactionId);

            $x_hash = base64_encode( hash_hmac( 'sha512', $merchantTransactionId, $data['options']['hashkey'] ?? '', true ));

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $token,
                    'x-hash: ' . $x_hash
                ]
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $resdata = json_decode((string) $response, true);

            $ValueA = (string) ($resdata['ValueA'] ?? '');
            $expectedAmount = round((float) ($data['transaction']['local_net_amount'] ?? 0), 2);
            $paidAmount = (isset($resdata['TotalAmount']) && is_numeric($resdata['TotalAmount'])) ? round((float) $resdata['TotalAmount'], 2) : -1.0;

            if (isset($resdata['Status']) && $resdata['Status'] === 'Success') {
                if($ValueA !== '' && $ValueA == $data['transaction']['ref'] && $paidAmount >= 0 && abs($paidAmount - $expectedAmount) <= 0.01){
                    $moreinfo = [
                        [
                            'label' => 'EPS TransactionId',
                            'value' => $resdata['EPSTransactionId'] ?? ''
                        ],
                        [
                            'label' => 'Financial Entity',
                            'value' => $resdata['FinancialEntity'] ?? ''
                        ]
                    ];

                    pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $resdata['MerchantTransactionId'] ?? $merchantTransactionId, $moreinfo);

                   echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                }else{
                    echo '
                    <center>
                        <div class="alert alert-important alert-danger alert-dismissible" role="alert" style=" text-align: left; ">
                        <div class="alert-icon">
                            <!-- Download SVG icon from http://tabler.io/icons/icon/alert-circle -->
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon alert-icon icon-2">
                            <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"></path>
                            <path d="M12 8v4"></path>
                            <path d="M12 16h.01"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="alert-heading">Payment Verification Failed</h4>
                            <div class="alert-description">
                                <p class="m-0">The transaction could not be verified with the payment provider.</p>
                                <hr class="m-2">
                                <p class="m-0">Reason: <strong>Invalid transaction.</strong></p>
                            </div>
                        </div>
                        </div>
                    </center> <style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                echo '
                <center>
                    <div class="alert alert-important alert-danger alert-dismissible" role="alert" style=" text-align: left; ">
                      <div class="alert-icon">
                        <!-- Download SVG icon from http://tabler.io/icons/icon/alert-circle -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon alert-icon icon-2">
                          <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"></path>
                          <path d="M12 8v4"></path>
                          <path d="M12 16h.01"></path>
                        </svg>
                      </div>
                      <div>
                        <h4 class="alert-heading">Payment Verification Failed</h4>
                        <div class="alert-description">
                            <p class="m-0">The transaction could not be verified with the payment provider.</p>
                            <hr class="m-2">
                            <p class="m-0">Reason: <strong>Invalid transaction.</strong></p>
                        </div>
                      </div>
                    </div>
                </center> <style>.loading-123412341234{display: none;}</style>';
            }
        }
    }
