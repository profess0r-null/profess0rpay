<?php
    class DutchBanglaBankGateway
    {
        public function info()
        {
            return [
                'title'        => 'Dutch-Bangla Bank',
                'logo'         => 'assets/logo.png',
                'currency'     => 'BDT',
                'tab'          => 'bank',
                'gateway_type' => 'manual',
                'verify_by'    => 'trxid',
                'sender_key'   => 'dbbl_bank',
                'sender_type'  => 'Bank',
            ];
        }

        public function color()
        {
            return [
                'primary_color'  => '#006a4e',
                'text_color'     => '#FFFFFF',
                'btn_color'      => '#006a4e',
                'btn_text_color' => '#FFFFFF',
            ];
        }

        public function fields()
        {
            return [
                [
                    'name'       => 'verification_mode',
                    'label'      => 'Payment Verification Mode',
                    'type'       => 'bank_verification_radio',
                    'value'      => 'auto',
                    'required'   => true,
                    'full_width' => true,
                    'hint'       => 'Auto Verify matches incoming Dutch-Bangla Bank (16216) SMS (amount + masked account). If multiple identical pending orders exist at the same time, it safely holds them as Pending for manual review.',
                    '_tab'       => 'verification',
                ],
                ['name' => 'account_holder_name', 'label' => 'Account Holder Name', 'type' => 'text', 'required' => true,  'placeholder' => 'Enter account holder name', '_tab' => 'account'],
                ['name' => 'account_number',      'label' => 'Account Number',      'type' => 'text', 'required' => true,  'placeholder' => 'Enter account number',      '_tab' => 'account'],
                ['name' => 'branch_name',         'label' => 'Branch Name',         'type' => 'text', 'required' => true,  'placeholder' => 'Enter branch name',         '_tab' => 'account'],
                ['name' => 'routing_number',      'label' => 'Routing Number',      'type' => 'text', 'required' => true,  'placeholder' => 'Enter routing number',      '_tab' => 'account'],
                ['name' => 'swift_code',          'label' => 'SWIFT/BIC Code',      'type' => 'text', 'required' => false, 'placeholder' => 'Optional',                  '_tab' => 'account'],
            ];
        }

        public function supported_languages()
        {
            return [
                'en' => 'English',
                'bn' => 'বাংলা',
                'hi' => 'हिन्दी',
                'ur' => 'اردو',
                'ar' => 'العربية',
            ];
        }

        public function lang_text()
        {
            return [
                '1' => [
                    'en' => 'Open your banking app (NPSB / BEFTN / RTGS) or visit a Dutch-Bangla Bank branch',
                    'bn' => 'আপনার ব্যাংকিং অ্যাপ (NPSB / BEFTN / RTGS) খুলুন অথবা Dutch-Bangla Bank-এর শাখায় যান',
                    'hi' => 'अपना बैंकिंग ऐप (NPSB / BEFTN / RTGS) खोलें या Dutch-Bangla Bank शाखा में जाएं',
                    'ur' => 'اپنی بینکنگ ایپ (NPSB / BEFTN / RTGS) کھولیں یا Dutch-Bangla Bank برانچ جائیں',
                    'ar' => 'افتح تطبيق البنك الخاص بك أو قم بزيارة فرع Dutch-Bangla Bank',
                ],
                '2' => [
                    'en' => 'Account Name: {account_holder_name}',
                    'bn' => 'অ্যাকাউন্টের নাম: {account_holder_name}',
                    'hi' => 'खाते का नाम: {account_holder_name}',
                    'ur' => 'اکاؤنٹ کا نام: {account_holder_name}',
                    'ar' => 'اسم الحساب: {account_holder_name}',
                ],
                '3' => [
                    'en' => 'Account Number: {account_number}',
                    'bn' => 'অ্যাকাউন্ট নম্বর: {account_number}',
                    'hi' => 'खाता संख्या: {account_number}',
                    'ur' => 'اکاؤنٹ نمبر: {account_number}',
                    'ar' => 'رقم الحساب: {account_number}',
                ],
                '4' => [
                    'en' => 'Branch Name: {branch_name}',
                    'bn' => 'শাখার নাম: {branch_name}',
                    'hi' => 'शाखा का नाम: {branch_name}',
                    'ur' => 'برانچ کا نام: {branch_name}',
                    'ar' => 'اسم الفرع: {branch_name}',
                ],
                '5' => [
                    'en' => 'Routing Number: {routing_number}',
                    'bn' => 'রাউটিং নম্বর: {routing_number}',
                    'hi' => 'रूटिंग नंबर: {routing_number}',
                    'ur' => 'روٹنگ نمبر: {routing_number}',
                    'ar' => 'رقم التوجيه: {routing_number}',
                ],
                '6' => [
                    'en' => 'SWIFT/BIC Code: {swift_code}',
                    'bn' => 'সুইফট কোড: {swift_code}',
                    'hi' => 'स्विफ्ट कोड: {swift_code}',
                    'ur' => 'سوئفٹ کوڈ: {swift_code}',
                    'ar' => 'رمز السويفت: {swift_code}',
                ],
                '7' => [
                    'en' => 'Transfer exact amount: {amount} {currency}',
                    'bn' => 'সঠিক পরিমাণ ট্রান্সফার করুন: {amount} {currency}',
                    'hi' => 'सही राशि ट्रांसफर करें: {amount} {currency}',
                    'ur' => 'درست رقم ٹرانسفر کریں: {amount} {currency}',
                    'ar' => 'قم بتحويل المبلغ المحدد: {amount} {currency}',
                ],
                '8' => [
                    'en' => 'Enter the Transaction / Reference ID below and click Submit',
                    'bn' => 'নিচে ট্রানজেকশন / রেফারেন্স আইডি লিখে Submit চাপুন',
                    'hi' => 'नीचे ट्रांज़ैक्शन / रेफरेंस आईडी दर्ज करें और Submit दबाएं',
                    'ur' => 'نیچے ٹرانزیکشن / ریفرنس آئی ڈی درج کریں اور Submit دبائیں',
                    'ar' => 'أدخل رقم المعاملة / المرجع أدناه واضغط على إرسال',
                ],
            ];
        }

        public function instructions($data)
        {
            $opts = $data['options'] ?? [];
            $steps = [
                ['icon' => '', 'text' => '1', 'copy' => false],
                [
                    'icon'  => '',
                    'text'  => '2',
                    'copy'  => true,
                    'value' => $opts['account_holder_name'] ?? '',
                    'vars'  => ['{account_holder_name}' => $opts['account_holder_name'] ?? ''],
                ],
                [
                    'icon'  => '',
                    'text'  => '3',
                    'copy'  => true,
                    'value' => $opts['account_number'] ?? '',
                    'vars'  => ['{account_number}' => $opts['account_number'] ?? ''],
                ],
                [
                    'icon'  => '',
                    'text'  => '4',
                    'copy'  => true,
                    'value' => $opts['branch_name'] ?? '',
                    'vars'  => ['{branch_name}' => $opts['branch_name'] ?? ''],
                ],
                [
                    'icon'  => '',
                    'text'  => '5',
                    'copy'  => true,
                    'value' => $opts['routing_number'] ?? '',
                    'vars'  => ['{routing_number}' => $opts['routing_number'] ?? ''],
                ],
            ];

            if (!empty($opts['swift_code']) && $opts['swift_code'] !== '--') {
                $steps[] = [
                    'icon'  => '',
                    'text'  => '6',
                    'copy'  => true,
                    'value' => $opts['swift_code'],
                    'vars'  => ['{swift_code}' => $opts['swift_code']],
                ];
            }

            $steps[] = [
                'icon'  => '',
                'text'  => '7',
                'copy'  => true,
                'value' => money_round($data['transaction']['local_net_amount'] ?? $data['transaction']['amount'] ?? 0, 2),
                'vars'  => [
                    '{amount}'   => money_round($data['transaction']['local_net_amount'] ?? $data['transaction']['amount'] ?? 0, 2),
                    '{currency}' => $data['gateway']['currency'] ?? 'BDT',
                ],
            ];
            $steps[] = ['icon' => '', 'text' => '8', 'copy' => false];

            return $steps;
        }
    }