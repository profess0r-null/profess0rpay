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
        $status = strtolower(trim((string)($data['transaction']['status'] ?? '')));
        if ($status == 'initiated' || ($status == 'pending' && isset($_GET['pp_switch']))) {
            $file = isset($_GET['gateway'])
                ? __DIR__ . '/../twenty-six/gateway.php'
                : __DIR__ . '/checkout.php';
            if ($status == 'pending') {
                $this->renderPendingCheckout($file, $data);
            } else {
                include $file;
            }
        } else {
            include __DIR__ . '/../twenty-six/checkout-status.php';
        }
    }

    private function renderPendingCheckout($file, $data)
    {
        // Pending: previous submission is still being verified, but the
        // customer may still pay with another method (backend allows a
        // gateway switch from pending). Show checkout with a clear note
        // plus a link to the status page (?pp_status_check=1).
        if (isset($_GET['cancel']) || isset($_GET['lang'])) {
            include $file;
            return;
        }
        $statusUrl = function_exists('pp_checkout_address')
            ? strtok((string) pp_checkout_address(), '?')
            : strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
        $banner = '<div role="status" style="position:sticky;top:0;z-index:9998;'
            . 'background:#fffbeb;color:#92400e;border-bottom:1px solid #fde68a;'
            . 'padding:10px 16px;font:500 13px/1.5 Inter,system-ui,sans-serif;text-align:center;">'
            . 'Your previous payment is still <strong>pending verification</strong>. '
            . 'If you already paid, please wait and do not pay again &mdash; '
            . '<a href="' . htmlspecialchars($statusUrl, ENT_QUOTES, 'UTF-8') . '" style="color:#92400e;font-weight:700;text-decoration:underline;">check payment status</a>. '
            . 'If you have not paid yet, you can pay below with any method.'
            . '</div>';
        ob_start();
        include $file;
        $html = ob_get_clean();
        $count = 0;
        $html = preg_replace('/(<body[^>]*>)/i', '$1' . $banner, $html, 1, $count);
        echo $count ? $html : $banner . $html;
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
