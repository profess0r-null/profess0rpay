<?php
class SplitPayTheme
{
    public function info()
    {
        return [
            'title' => 'Split Pay (Modern)',
            'logo'  => 'assets/logo.svg',
        ];
    }

    public function fields()
    {
        return [
            [
                'name'     => 'enable_bg_image',
                'label'    => 'Background Image',
                'type'     => 'select',
                'options'  => [
                    'enabled'  => 'Enable',
                    'disabled' => 'Disable',
                ],
                'value'    => 'disabled',
                'required' => false,
                'multiple' => false,
            ],
            [
                'name'     => 'background_image',
                'label'    => 'Background Image',
                'required' => false,
                'type'     => 'image',
            ],
            [
                'name'        => 'watermark_text',
                'label'       => 'Footer Branding Text',
                'type'        => 'text',
                'value'       => 'Powered by Profess0rPay',
                'required'    => false,
                'placeholder' => 'e.g. Powered by Profess0rPay',
            ],
            [
                'name'        => 'seo_title',
                'label'       => 'SEO Title',
                'type'        => 'text',
                'required'    => false,
                'placeholder' => 'Enter SEO title (max 60 characters)',
            ],
            [
                'name'        => 'seo_description',
                'label'       => 'SEO Description',
                'type'        => 'textarea',
                'required'    => false,
                'placeholder' => 'Enter SEO description (max 160 characters)',
            ],
            [
                'name'        => 'seo_keywords',
                'label'       => 'SEO Keywords',
                'type'        => 'text',
                'required'    => false,
                'placeholder' => 'e.g. billing, invoicing, payments',
            ],
            [
                'name'     => 'primary_color',
                'label'    => 'Primary Accent Color',
                'type'     => 'color',
                'value'    => '#2563eb',
                'required' => false,
            ],
            [
                'name'     => 'text_color',
                'label'    => 'Button Text Color',
                'type'     => 'color',
                'value'    => '#FFFFFF',
                'required' => false,
            ],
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
        $baseFile = __DIR__ . '/../twenty-six/class.php';
        if (file_exists($baseFile)) {
            require_once $baseFile;
            if (class_exists('TwentySixTheme')) {
                $base = new TwentySixTheme();
                return $base->lang_text();
            }
        }
        return [];
    }

    public function renderCheckout($data = [])
    {
        if (($data['transaction']['status'] ?? '') == 'initiated') {
            if (isset($_GET['gateway'])) {
                include __DIR__ . '/../twenty-six/gateway.php';
            } else {
                include __DIR__ . '/checkout.php';
            }
        } else {
            include __DIR__ . '/../twenty-six/checkout-status.php';
        }
    }

    public function renderInvoice($data = [])
    {
        include __DIR__ . '/../twenty-six/invoice.php';
    }

    public function renderPaymentLink($data = [])
    {
        include __DIR__ . '/../twenty-six/payment-link.php';
    }

    public function renderPaymentLinkDefault($data = [])
    {
        include __DIR__ . '/../twenty-six/payment-link-default.php';
    }
}
