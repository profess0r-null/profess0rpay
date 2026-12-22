<?php
    class VisamastercardPaystationGateway
    {
        public function info()
        {
            return [
                'title'        => 'Visa/Mastercard (PayStation)',
                'logo'         => 'assets/logo.png',
                'currency'     => 'BDT',
                'tab'          => 'mfs',
                'gateway_type' => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#1A1F71',
                'text_color'     => '#FFFFFF',
                'btn_color'      => '#1A1F71',
                'btn_text_color' => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'     => 'merchant_id',
                    'label'    => 'Merchant ID',
                    'type'     => 'text',
                    'required' => true,
                ],
                [
                    'name'     => 'merchant_password',
                    'label'    => 'Merchant Password',
                    'type'     => 'text',
                    'required' => true,
                ],
                [
                    'name'     => 'pay_with_charge',
                    'label'    => 'Who pay fees?',
                    'type'     => 'select',
                    'options'  => [
                        '0' => 'Customer',
                        '1' => 'Merchant',
                    ],
                    'value'    => '0',
                    'required' => true,
                    'multiple' => false,
                ],
                [
                    'name'     => 'mode',
                    'label'    => 'Mode',
                    'type'     => 'select',
                    'options'  => [
                        'live'    => 'Live',
                        'sandbox' => 'Sandbox',
                    ],
                    'value'    => 'live',
                    'required' => true,
                    'multiple' => false,
                ],
            ];
        }

        function process_payment($data = [])
        {
            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live')
                ? 'https://api.paystation.com.bd'
                : 'https://sandbox.paystation.com.bd';

            $curl = curl_init();

            $cus_name = trim((string)($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string)($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string)($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $invoice_number = time() . mt_rand(1000, 9999) . '-VM-' . $data['transaction']['ref'];
            $postFields = [
                'invoice_number'  => $invoice_number,
                'currency'        => 'BDT',
                'payment_amount'  => $data['transaction']['local_net_amount'],
                'reference'       => $data['transaction']['ref'],
                'cust_name'       => $cus_name,
                'cust_phone'      => $cus_phone,
                'cust_email'      => $cus_email,
                'cust_address'    => 'Bangladesh',
                'pay_with_charge' => ($data['options']['pay_with_charge'] ?? '0'),
                'callback_url'    => pp_callback_url(),
                'checkout_items'  => 'Order Payment',
                'merchantId'      => trim((string)($data['options']['merchant_id'] ?? '')),
                'password'        => trim((string)($data['options']['merchant_password'] ?? '')),
            ];

            curl_setopt_array($curl, [
                CURLOPT_URL            => $base_url . '/initiate-payment',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING       => '',
                CURLOPT_MAXREDIRS      => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST  => 'POST',
                CURLOPT_POSTFIELDS     => $postFields,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $response = curl_exec($curl);
            curl_close($curl);

            $response_curl = json_decode((string)$response, true);

            if (isset($response_curl['payment_url']) && is_string($response_curl['payment_url']) && $response_curl['payment_url'] !== '') {
                echo '<script>location.replace(' . json_encode($response_curl['payment_url'], JSON_HEX_TAG) . ');</script>';
            } else {
                echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string)$response, ENT_QUOTES, 'UTF-8') . '</div><style>.loading-123412341234{display: none;}</style>';
            }
        }

        function callback($data = [])
        {
            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live')
                ? 'https://api.paystation.com.bd'
                : 'https://sandbox.paystation.com.bd';

            $status = strtolower(trim((string)($_GET['status'] ?? '')));

            if ($status === 'canceled' || $status === 'cancelled' || $status === 'failed') {
                $backUrl = pp_checkout_address((string)($data['transaction']['ref'] ?? ''));
                $isFailed = ($status === 'failed');
                echo '<style>.pp-api-loader-card,.loading-123412341234{display:none!important}.pp-ps-overlay{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;background:#f8fafc;box-sizing:border-box}.pp-ps-cancel{width:100%;max-width:400px;padding:34px 28px 28px;border-radius:20px;background:#ffffff;border:1px solid #e2e8f0;box-shadow:0 20px 45px rgba(15,23,42,.08);text-align:center;font-family:Inter,system-ui,-apple-system,sans-serif;color:#0f172a;box-sizing:border-box}.pp-ps-ico{width:64px;height:64px;margin:0 auto 18px;border-radius:50%;background:#fee2e2;box-shadow:0 0 0 8px #fef2f2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;line-height:1}.pp-ps-cancel h4{margin:0 0 8px;font-size:20px;font-weight:700;color:#0f172a;letter-spacing:-.01em}.pp-ps-cancel p{margin:0 0 20px;font-size:13.5px;color:#64748b;line-height:1.55}.pp-ps-bar-wrap{width:100%;height:5px;border-radius:999px;background:#f1f5f9;overflow:hidden;margin-bottom:20px}.pp-ps-bar{height:100%;width:100%;background:linear-gradient(90deg,#ef4444,#dc2626);border-radius:999px;transform-origin:left center;animation:ppPsShrink 1.1s linear forwards}@keyframes ppPsShrink{from{transform:scaleX(1)}to{transform:scaleX(0)}}.pp-ps-btn{display:inline-flex;align-items:center;justify-content:center;width:100%;padding:12px 18px;border-radius:12px;background:#dc2626;color:#fff;font-size:14px;font-weight:600;text-decoration:none;box-sizing:border-box}</style>';
                echo '<div class="pp-ps-overlay"><div class="pp-ps-cancel"><div class="pp-ps-ico">&times;</div><h4>' . ($isFailed ? 'Payment Failed' : 'Payment Canceled') . '</h4><p>Returning to payment methods...</p><div class="pp-ps-bar-wrap"><div class="pp-ps-bar"></div></div><a class="pp-ps-btn" href="' . htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') . '">Choose Another Method</a></div></div>';
                echo '<script>setTimeout(function(){location.replace(' . json_encode($backUrl, JSON_HEX_TAG) . ');},900);</script>';
                return;
            }

            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $invoice_number = trim((string)($_GET['invoice_number'] ?? ''));
            if ($invoice_number === '') {
                echo '<div class="alert alert-danger" role="alert">Invalid PayStation callback.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $header = ['merchantId:' . trim((string)($data['options']['merchant_id'] ?? ''))];
            $body   = ['invoice_number' => $invoice_number];

            $url = curl_init($base_url . '/transaction-status');
            curl_setopt($url, CURLOPT_HTTPHEADER, $header);
            curl_setopt($url, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($url, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($url, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($url, CURLOPT_TIMEOUT, 20);
            curl_setopt($url, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($url, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($url, CURLOPT_POSTFIELDS, $body);
            curl_setopt($url, CURLOPT_FOLLOWLOCATION, 1);
            $responseData = curl_exec($url);
            curl_close($url);

            $decode_response = json_decode((string)$responseData, true);

            if (($decode_response['status_code'] ?? '') == '200' && ($decode_response['status'] ?? '') == 'success') {
                $trxStatus = strtolower((string)($decode_response['data']['trx_status'] ?? ''));
                if ($trxStatus === 'successful' || $trxStatus === 'success') {
                    $verified_order_id = (string)($decode_response['data']['invoice_number'] ?? '');
                    $verified_trx_id   = (string)($decode_response['data']['trx_id'] ?? '');
                    $payer_mobile_no   = (string)($decode_response['data']['payer_mobile_no'] ?? '');
                    $payment_method    = (string)($decode_response['data']['payment_method'] ?? '');

                    $orderParts     = explode('-VM-', $verified_order_id, 2);
                    $orderRef       = $orderParts[1] ?? '';
                    $expectedRef    = (string)($data['transaction']['ref'] ?? '');
                    $expectedAmount = round((float)($data['transaction']['local_net_amount'] ?? 0), 2);
                    $paidAmount     = (isset($decode_response['data']['payment_amount']) && is_numeric($decode_response['data']['payment_amount']))
                        ? round((float)$decode_response['data']['payment_amount'], 2)
                        : -1.0;

                    if ($orderRef === '' || $orderRef !== $expectedRef || $paidAmount < 0 || abs($paidAmount - $expectedAmount) > 0.01) {
                        echo '<div class="alert alert-danger" role="alert">Transaction reference or amount mismatch.</div><style>.loading-123412341234{display: none;}</style>';
                        return;
                    }

                    $moreinfo = [
                        [
                            'label' => 'Payer Mobile Number',
                            'value' => $payer_mobile_no,
                        ],
                        [
                            'label' => 'Financial Entity',
                            'value' => $payment_method,
                        ],
                    ];

                    $finalTrxId = $verified_trx_id !== '' ? $verified_trx_id : $verified_order_id;
                    pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $finalTrxId, $moreinfo);

                    $returnUrl = '';
                    foreach ([$data['transaction']['raw_return_url'] ?? '', $data['transaction']['return_url'] ?? ''] as $candUrl) {
                        $candUrl = trim((string)$candUrl);
                        if ($candUrl !== '' && $candUrl !== '--' && preg_match('#^https?://#i', $candUrl)) {
                            $returnUrl = $candUrl;
                            break;
                        }
                    }
                    $nextUrl = $returnUrl !== '' ? $returnUrl : pp_checkout_address($data['transaction']['ref']);
                    echo '<script>location.replace(' . json_encode($nextUrl, JSON_HEX_TAG) . ');</script>';
                } else {
                    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string)$responseData, ENT_QUOTES, 'UTF-8') . '</div><style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string)$responseData, ENT_QUOTES, 'UTF-8') . '</div><style>.loading-123412341234{display: none;}</style>';
            }
        }
    }
