<?php
    use Xenon\NagadApi\Base;
    use Xenon\NagadApi\Exception\NagadPaymentException;
    use Xenon\NagadApi\Helper;

    class NagadMerchantApiGateway
    {
        public function info()
        {
            return [
                'title'       => 'Nagad Merchant Api',
                'logo'        => 'assets/logo.jpg',
                'currency'        => 'BDT',
                'tab'        => 'mfs',

                'gateway_type'        => 'api',
            ];
        }

        public function color()
        {
            return [
                'primary_color'        => '#ed1c24',
                'text_color'        => '#FFFFFF',
                'btn_color'        => '#ed1c24',
                'btn_text_color'        => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'  => 'app_account',
                    'label' => 'App Account',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'merchant_id',
                    'label' => 'Merchant ID',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'private_key',
                    'label' => 'Private Key',
                    'type'  => 'text',
                    'required' => true,
                ],
                [
                    'name'  => 'public_key',
                    'label' => 'Public Key',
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

        private function nagad_config($data = [])
        {
            return [
                'NAGAD_APP_ENV' => ($data['options']['mode'] ?? 'sandbox') === 'sandbox' ? 'development' : 'production',
                'NAGAD_APP_LOG' => '1',
                'NAGAD_APP_ACCOUNT' => $data['options']['app_account'] ?? '',
                'NAGAD_APP_MERCHANTID' => $data['options']['merchant_id'] ?? '',
                'NAGAD_APP_MERCHANT_PRIVATE_KEY' => $data['options']['private_key'] ?? '',
                'NAGAD_APP_MERCHANT_PG_PUBLIC_KEY' => $data['options']['public_key'] ?? '',
                'NAGAD_APP_TIMEZONE' => 'Asia/Dhaka',
            ];
        }

        function process_payment($data = []){
            if(file_exists(__DIR__ . '/vendor/autoload.php')){
               require_once __DIR__ . '/vendor/autoload.php';
            }else{
                echo '<div class="alert alert-danger" role="alert">Nagad SDK not found</div><style>.loading-123412341234{display: none;}</style>';
                exit();
            }

            $url = pp_site_url();
            $parts = explode('?', $url, 2);
            $queryString = str_replace('/?', '&', $parts[1] ?? '');
            parse_str($queryString, $params);
            if (!empty($params['merchant']) && !empty($params['order_id']) && !empty($params['status'])) {
                $this->callback($data);
                return;
            }

            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $config = $this->nagad_config($data);

            try {
                $sess = (string) (time() . mt_rand(1000, 9999));

                set_env('nagad-merchant-api-pp_'.$sess, $data['transaction']['ref']);

                $nagad = new Base($config, [
                    'amount' => (string) round((float) $data['transaction']['local_net_amount'], 2),
                    'invoice' => $sess,
                    'merchantCallback' => pp_callback_url(),
                ]);

                $nagad->payNow($nagad);
            } catch (\Throwable $e) {
                echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8').'</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }
        }

        function callback($data = []){
            if(file_exists(__DIR__ . '/vendor/autoload.php')){
               require_once __DIR__ . '/vendor/autoload.php';
            }else{
                echo '<div class="alert alert-danger" role="alert">Nagad SDK not found</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            echo '<center><div class="spinner-border text-primary m-3 loading-123412341234" role="status"><span class="visually-hidden">Loading...</span></div></center>';

            $config = $this->nagad_config($data);
            $responseArray = Helper::successResponse(pp_site_url());
            $cbStatus = $responseArray['status'] ?? ($_GET['status'] ?? '');
            $paymentRefId = $responseArray['payment_ref_id'] ?? ($_GET['payment_ref_id'] ?? '');

            if ($cbStatus === 'Aborted') {
                echo '<div class="alert alert-danger" role="alert">Transaction Canceled</div><style>.loading-123412341234{display: none;}</style>';
                return;
            }

            if ($paymentRefId !== '' && $cbStatus === 'Success') {
                $helper = new Helper($config);
                try {
                    $response = $helper->verifyPayment($paymentRefId);
                    $buffer = json_decode((string) $response, true);

                    if (isset($buffer['status']) && $buffer['status'] === 'Success') {
                        $orderId = (string) ($buffer['orderId'] ?? '');
                        $transaction_id = ($orderId !== '' && get_env('nagad-merchant-api-pp_'.$orderId) != '') ? get_env('nagad-merchant-api-pp_'.$orderId) : '';
                        $expectedAmount = round((float) ($data['transaction']['local_net_amount'] ?? 0), 2);
                        $paidAmount = (isset($buffer['amount']) && is_numeric($buffer['amount'])) ? round((float) $buffer['amount'], 2) : -1.0;

                        if ($transaction_id !== '' && $transaction_id == $data['transaction']['ref'] && $paidAmount >= 0 && abs($paidAmount - $expectedAmount) <= 0.01) {
                            $moreinfo = [
                                [
                                    'label' => 'Client Mobile Number',
                                    'value' => $buffer['clientMobileNo'] ?? ''
                                ],
                                [
                                    'label' => 'Service Type',
                                    'value' => $buffer['serviceType'] ?? ''
                                ]
                            ];

                            pp_set_transaction_status($data['transaction']['ref'], 'completed', $data['gateway']['gateway_id'], $buffer['issuerPaymentRefNo'] ?? $paymentRefId, $moreinfo);

                            echo '<script>location.href='.json_encode(pp_checkout_address($data['transaction']['ref']), JSON_HEX_TAG).';</script>';
                        } else {
                            echo '<div class="alert alert-danger" role="alert">Invalid Transaction</div><style>.loading-123412341234{display: none;}</style>';
                        }
                    } else {
                        $st = htmlspecialchars((string) ($buffer['status'] ?? 'Failed'), ENT_QUOTES, 'UTF-8');
                        echo '<div class="alert alert-danger" role="alert">Transaction '.$st.'</div><style>.loading-123412341234{display: none;}</style>';
                    }
                } catch (\Throwable $e) {
                    echo '<div class="alert alert-danger" role="alert">'.htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8').'</div><style>.loading-123412341234{display: none;}</style>';
                }
            } else {
                $st = htmlspecialchars((string) ($cbStatus ?: 'Failed'), ENT_QUOTES, 'UTF-8');
                echo '<div class="alert alert-danger" role="alert">Transaction '.$st.'</div><style>.loading-123412341234{display: none;}</style>';
            }
        }
    }
