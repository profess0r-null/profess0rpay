<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

if ($global_user_2fa == true) {
    ?>
    <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/2fa";</script>
    <?php
    exit();
} elseif ($global_user_login == true) {
    ?>
    <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/dashboard";</script>
    <?php
    exit();
}

$display_logo = (!empty($global_response_brand['response'][0]['logo']) && $global_response_brand['response'][0]['logo'] !== '--') ? $global_response_brand['response'][0]['logo'] : ($professorpay_logo_light ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>assets/js/pp-theme.js?v=2" data-default-light></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Forgot Password - Profess0rPay</title>
    <link rel="shortcut icon" href="<?= htmlspecialchars($professorpay_favicon ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="manifest" href="<?php echo $site_url ?>manifest.json">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?php echo $site_url ?>sw.js');
            });
        }
    </script>
    <link rel="stylesheet" href="<?php echo $site_url ?>assets/css/tabler.min.css?v=1.5" />
    <style>
      @import url("<?php echo $site_url ?>assets/css/inter.css");
    </style>
    <link rel="stylesheet" href="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>assets/css/pp-dark-mode.css?v=1">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: Inter Var, Inter, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif;
            background-color: #f9fafb;
            color: #09090b;
            -webkit-font-smoothing: antialiased;
        }
        [data-bs-theme="dark"] html,
        [data-bs-theme="dark"] body {
            background-color: #09090b !important;
            color: #f4f4f5;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .pp-auth-card {
            width: 100%;
            max-width: 484px;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06), 0 1px 2px rgba(0, 0, 0, .04);
            padding: 44px 40px 42px;
        }
        [data-bs-theme="dark"] .pp-auth-card {
            background: #18181b;
            border-color: #27272a;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .35);
        }

        .pp-auth-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
        }
        .pp-auth-logo img {
            height: 50px;
            max-width: 240px;
            width: auto;
            object-fit: contain;
        }
        .pp-auth-title {
            text-align: center;
            margin: 0 0 8px;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -.02em;
            color: #09090b;
        }
        [data-bs-theme="dark"] .pp-auth-title { color: #fafafa; }
        .pp-auth-sub {
            text-align: center;
            margin: 0 0 24px;
            font-size: 13.5px;
            line-height: 1.5;
            color: #71717a;
        }
        [data-bs-theme="dark"] .pp-auth-sub { color: #a1a1aa; }

        .pp-field { margin-bottom: 20px; }
        .pp-label {
            display: block;
            font-size: 13.5px;
            font-weight: 500;
            color: #18181b;
            margin-bottom: 6px;
        }
        [data-bs-theme="dark"] .pp-label { color: #e4e4e7; }
        .pp-req {
            color: #ef4444;
            margin-left: 2px;
            font-size: 12px;
            vertical-align: super;
            line-height: 0;
        }
        .pp-input {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            font-size: 14px;
            border: 1px solid #d4d4d8;
            border-radius: 8px;
            background: #ffffff;
            color: #09090b;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .03);
            transition: border-color .15s, box-shadow .15s;
        }
        .pp-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, .18);
        }
        [data-bs-theme="dark"] .pp-input {
            background: #27272a;
            border-color: #3f3f46;
            color: #fafafa;
            box-shadow: none;
        }
        [data-bs-theme="dark"] .pp-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, .22);
        }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:autofill {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #09090b !important;
            filter: none !important;
            transition: background-color 9999s ease-in-out 0s;
        }
        [data-bs-theme="dark"] input:-webkit-autofill,
        [data-bs-theme="dark"] input:-webkit-autofill:hover,
        [data-bs-theme="dark"] input:-webkit-autofill:focus,
        [data-bs-theme="dark"] input:autofill {
            -webkit-box-shadow: 0 0 0 1000px #27272a inset !important;
            box-shadow: 0 0 0 1000px #27272a inset !important;
            -webkit-text-fill-color: #fafafa !important;
            filter: none !important;
        }

        .pp-submit {
            width: 100%;
            height: 40px;
            border-radius: 8px;
            border: 0;
            background: #2563eb;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background .15s;
        }
        .pp-submit:hover { background: #1d4ed8; color: #ffffff; }
        .pp-submit:disabled { opacity: .65; cursor: not-allowed; }

        .pp-back-row {
            margin-top: 18px;
            text-align: center;
            font-size: 13px;
            color: #71717a;
        }
        [data-bs-theme="dark"] .pp-back-row { color: #a1a1aa; }
        .pp-back-row a {
            font-weight: 500;
            color: #2563eb;
            text-decoration: none;
        }
        [data-bs-theme="dark"] .pp-back-row a { color: #3b82f6; }
        .pp-back-row a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            .pp-auth-card { padding: 28px 22px 26px; border-radius: 12px; }
        }
    </style>
</head>
<body>
    <div class="pp-auth-card">
        <div class="pp-auth-logo">
            <img src="<?= htmlspecialchars($display_logo, ENT_QUOTES, 'UTF-8') ?>" alt="Profess0rPay">
        </div>
        <h1 class="pp-auth-title">Forgot password</h1>
        <p class="pp-auth-sub">Enter your email address to receive a 15-minute single-use sign-in code.</p>

        <form action="" class="form-method">
            <input type="hidden" name="action" value="forgot-password">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="pp-field">
                <label class="pp-label" for="forgot-email">Email address<span class="pp-req">*</span></label>
                <input type="email" id="forgot-email" class="pp-input" name="email-address" required autofocus>
            </div>

            <button type="submit" class="pp-submit btn-primary">Send sign-in code</button>
        </form>

        <div class="pp-back-row">
            <a href="login">Back to sign in</a>
        </div>
    </div>

    <script src="<?php echo $site_url ?>assets/js/tabler.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/jquery-3.6.4.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/custom-toast.js?v=2.0"></script>

    <script data-cfasync="false">
        $('.form-method').submit(function (e) {
            e.preventDefault();
            var submitBtn = document.querySelector('.pp-submit');
            var origHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

            $.ajax({
                type: 'POST',
                url: 'forgot',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (response) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                    if (response && response.csrf_token) {
                        $('input[name="csrf_token"]').val(response.csrf_token);
                    }
                    if (response && response.status === 'true') {
                        createToast({
                            title: response.title || 'Code Sent',
                            description: response.message || 'Check your inbox for your single-use sign-in code.',
                            svg: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M9 12l2 2l4 -4"/></svg>',
                            timeout: 6000
                        });
                    } else {
                        createToast({
                            title: (response && response.title) || 'Request Failed',
                            description: (response && response.message) || 'Could not send recovery code.',
                            svg: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>',
                            timeout: 6000
                        });
                    }
                },
                error: function () {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                    createToast({
                        title: 'Something Wrong!',
                        description: 'For further assistance, please contact our support team.',
                        svg: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M12 9v4"/><path d="M12 16v.01"/></svg>',
                        timeout: 6000
                    });
                }
            });
        });
    </script>
</body>
</html>
