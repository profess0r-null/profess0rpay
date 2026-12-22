<?php
    class BkashPaystationGateway
    {
        private const PAYSTATION_METHOD_ID = 1; // 1 = bKash on PayStation checkout

        public function info()
        {
            return [
                'title'        => 'bKash (PayStation)',
                'logo'         => 'assets/logo.jpg',
                'currency'     => 'BDT',
                'tab'          => 'mfs',
                'gateway_type' => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#E2136E',
                'text_color'     => '#FFFFFF',
                'btn_color'      => '#E2136E',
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

        /**
         * Converts PayStation's hosted checkout URL
         *   https://api.paystation.com.bd/checkout/{id}/{token}
         * into the direct bKash channel URL
         *   https://api.paystation.com.bd/checkout/pay/1/{token}
         * Falls back to the original URL if the format changes.
         */
        private function resolve_direct_url(string $paymentUrl, int $methodId = self::PAYSTATION_METHOD_ID): string
        {
            $parts = @parse_url(trim($paymentUrl));
            if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || empty($parts['path'])) {
                return $paymentUrl;
            }
            $path = rtrim((string) $parts['path'], '/');
            if (preg_match('#^/checkout/(?!pay/)[^/]+/([^/]+)$#', $path, $matches)) {
                $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
                return strtolower((string) $parts['scheme']) . '://' . strtolower((string) $parts['host']) . $port
                    . '/checkout/pay/' . $methodId . '/' . rawurlencode(rawurldecode($matches[1]));
            }
            return $paymentUrl;
        }

        /**
         * Resolves the 302 Location header from PayStation's direct channel URL
         * so the browser jumps straight to payment.bkash.com in a single hop.
         * Falls back safely to $directUrl on any non-redirect or timeout.
         */
        private function resolve_provider_redirect(string $directUrl): string
        {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $directUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER         => true,
                CURLOPT_NOBODY         => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
            ]);
            $raw = curl_exec($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
            curl_close($curl);

            if (!is_string($raw) || $httpCode < 300 || $httpCode >= 400 || $headerSize <= 0) {
                return $directUrl;
            }
            $headers = substr($raw, 0, $headerSize);
            if (preg_match('/^Location:\s*(https:\/\/[^\r\n]+)/im', $headers, $m)) {
                $location = trim($m[1]);
                $host = strtolower((string) (@parse_url($location, PHP_URL_HOST) ?? ''));
                if ($host !== '' && (str_ends_with($host, 'bkash.com') || str_ends_with($host, 'bka.sh'))) {
                    return $location;
                }
            }
            return $directUrl;
        }

        function process_payment($data = [])
        {
            if (($_GET['preview_loader'] ?? '') === '1') {
                echo '<link rel="preconnect" href="https://api.paystation.com.bd" crossorigin>';
                echo '<link rel="preconnect" href="https://payment.bkash.com" crossorigin>';
                echo '<style>.pp-api-loader-card,.loading-123412341234{display:none!important}.pp-ps-circle-loader{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:var(--pp-dark-bg,#ffffff)}.pp-ps-circle-spinner{width:40px;height:40px;border-radius:50%;border:3px solid rgba(226,19,110,.16);border-top-color:#E2136E;animation:ppPsSpin .7s linear infinite}@keyframes ppPsSpin{to{transform:rotate(360deg)}}</style>';
                echo '<div class="pp-ps-circle-loader" aria-label="Loading"><div class="pp-ps-circle-spinner"></div></div>';
                return;
            }

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live')
                ? 'https://api.paystation.com.bd'
                : 'https://sandbox.paystation.com.bd';

            $cus_name = trim((string) ($data['transaction']['customer']['name'] ?? ''));
            if ($cus_name === '' || $cus_name === '--') { $cus_name = 'Customer'; }
            $cus_email = trim((string) ($data['transaction']['customer']['email'] ?? ''));
            if ($cus_email === '' || $cus_email === '--' || !filter_var($cus_email, FILTER_VALIDATE_EMAIL)) { $cus_email = 'customer@example.com'; }
            $cus_phone = trim((string) ($data['transaction']['customer']['mobile'] ?? ''));
            if ($cus_phone === '' || $cus_phone === '--') { $cus_phone = '01700000000'; }

            $checkoutItems = trim((string) ($data['options']['checkout_items'] ?? ''));
            if ($checkoutItems === '' || $checkoutItems === '--') { $checkoutItems = 'Order Payment'; }

            $invoice_number = time() . mt_rand(1000, 9999) . '-BP-' . $data['transaction']['ref'];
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
                'checkout_items'  => $checkoutItems,
                'merchantId'      => trim((string)($data['options']['merchant_id'] ?? '')),
                'password'        => trim((string)($data['options']['merchant_password'] ?? '')),
            ];

            $curl = curl_init();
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

            $response_curl = json_decode((string) $response, true);

            if (!empty($response_curl['payment_url']) && is_string($response_curl['payment_url'])) {
                $targetUrl = $this->resolve_direct_url($response_curl['payment_url'], self::PAYSTATION_METHOD_ID);
                echo '<script>location.replace(' . json_encode($targetUrl, JSON_HEX_TAG) . ');</script>';
            } else {
                echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string) $response, ENT_QUOTES, 'UTF-8') . '</div> <style>.loading-123412341234{display: none;}</style>';
            }
        }

        function callback($data = [])
        {
            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $base_url = (($data['options']['mode'] ?? 'sandbox') === 'live')
                ? 'https://api.paystation.com.bd'
                : 'https://sandbox.paystation.com.bd';

            $status = strtolower(trim((string) ($_GET['status'] ?? '')));

            if ($status === 'canceled' || $status === 'cancelled' || $status === 'failed') {
                $backUrl = pp_checkout_address((string) ($data['transaction']['ref'] ?? ''));
                $isFailed = ($status === 'failed');
                echo '<style>.pp-api-loader-card,.loading-123412341234{display:none!important}.pp-ps-overlay{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;background:var(--pp-dark-bg,#f8fafc);box-sizing:border-box}.pp-ps-cancel{width:100%;max-width:400px;padding:38px 28px 30px;border-radius:18px;background:var(--pp-dark-card,#ffffff);border:1px solid var(--pp-dark-line,#e2e8f0);box-shadow:0 18px 45px rgba(15,23,42,.08);text-align:center;font-family:Inter,system-ui,sans-serif;color:var(--pp-dark-ink,#0f172a);box-sizing:border-box;animation:ppPsCardIn .2s cubic-bezier(.16,1,.3,1)}.pp-ps-ico{width:56px;height:56px;margin:0 auto 22px;border-radius:50%;background:#ef4444;color:#fff;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;box-shadow:0 0 0 8px rgba(239,68,68,.12),0 0 0 16px rgba(239,68,68,.05)}.pp-ps-cancel h4{margin:0 0 8px;font-size:19px;font-weight:700}.pp-ps-cancel p{margin:0 0 22px;font-size:13.5px;color:var(--pp-dark-muted,#64748b);line-height:1.55}.pp-ps-redir{margin:0 0 8px;font-size:11.5px;color:var(--pp-dark-muted,#64748b)}.pp-ps-prog{width:100%;height:6px;border-radius:999px;background:rgba(15,23,42,.08);overflow:hidden}.pp-ps-prog-bar{height:100%;width:100%;border-radius:999px;background:#ef4444;animation:ppPsProg 2s linear forwards}@keyframes ppPsProg{to{width:0%}}@keyframes ppPsCardIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}</style>';
                echo '<div class="pp-ps-overlay"><div class="pp-ps-cancel"><div class="pp-ps-ico">&times;</div><h4>Transaction ' . ($isFailed ? 'Failed' : 'Canceled') . '</h4><p>' . ($isFailed ? 'Your payment could not be completed. Please try again or choose another method.' : 'Your payment was canceled. Returning to payment methods.') . '</p><div class="pp-ps-redir">Returning to payment methods...</div><div class="pp-ps-prog"><div class="pp-ps-prog-bar"></div></div></div></div>';
                echo '<script>location.replace(' . json_encode($backUrl, JSON_HEX_TAG) . ');</script>';
                return;
            }

            $invoice_number = trim((string) ($_GET['invoice_number'] ?? ''));
            if ($invoice_number === '') {
                echo '<div class="alert alert-danger" role="alert">Invalid PayStation callback.</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            $header = ['merchantId:' . trim((string)($data['options']['merchant_id'] ?? ''))];
            $body = ['invoice_number' => $invoice_number];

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

            $decode_response = json_decode((string) $responseData, true);

            if (($decode_response['status_code'] ?? '') == '200' && ($decode_response['status'] ?? '') == 'success') {
                $trxStatus = strtolower((string) ($decode_response['data']['trx_status'] ?? ''));
                if ($trxStatus === 'successful' || $trxStatus === 'success') {
                    $verified_order_id = (string) ($decode_response['data']['invoice_number'] ?? '');
                    $verified_trx_id = (string) ($decode_response['data']['trx_id'] ?? '');
                    $payer_mobile_no = (string) ($decode_response['data']['payer_mobile_no'] ?? '');
                    $payment_method = (string) ($decode_response['data']['payment_method'] ?? 'bKash');

                    $orderParts = explode('-BP-', $verified_order_id, 2);
                    $orderRef = $orderParts[1] ?? '';
                    $expectedRef = (string) ($data['transaction']['ref'] ?? '');
                    $expectedAmount = round((float) ($data['transaction']['local_net_amount'] ?? 0), 2);
                    $paidAmount = (isset($decode_response['data']['payment_amount']) && is_numeric($decode_response['data']['payment_amount']))
                        ? round((float) $decode_response['data']['payment_amount'], 2)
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
                        $candUrl = trim((string) $candUrl);
                        if ($candUrl !== '' && $candUrl !== '--' && preg_match('#^https?://#i', $candUrl)) {
                            $returnUrl = $candUrl;
                            break;
                        }
                    }
                    $nextUrl = ($returnUrl !== '' && $returnUrl !== '--' && preg_match('#^https?://#i', $returnUrl))
                        ? $returnUrl
                        : pp_checkout_address($data['transaction']['ref']);
                    echo '<script>location.replace(' . json_encode($nextUrl, JSON_HEX_TAG) . ');</script>';
                } else {
                    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string) $responseData, ENT_QUOTES, 'UTF-8') . '</div><style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars((string) $responseData, ENT_QUOTES, 'UTF-8') . '</div><style>.loading-123412341234{display: none;}</style>';
            }
        }
    }
