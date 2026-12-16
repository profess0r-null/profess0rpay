<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

if ($global_user_2fa != true) {
    if ($global_user_login == true) {
        ?>
        <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/dashboard";</script>
        <?php
        exit();
    } else {
        ?>
        <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/login";</script>
        <?php
        exit();
    }
}

$display_logo = (!empty($global_response_brand['response'][0]['logo']) && $global_response_brand['response'][0]['logo'] !== '--') ? $global_response_brand['response'][0]['logo'] : ($professorpay_logo_light ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>assets/js/pp-theme.js?v=2" data-default-light></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Two-Factor Authentication - Profess0rPay</title>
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

        .pp-otp-grid {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 0 0 24px;
        }
        .pp-otp-sep {
            width: 8px;
            height: 2px;
            border-radius: 2px;
            background: #cbd5e1;
            flex: none;
        }
        [data-bs-theme="dark"] .pp-otp-sep { background: #3f3f46; }
        .pp-otp-input {
            width: 44px;
            height: 48px;
            padding: 0;
            text-align: center;
            font-size: 19px;
            font-weight: 700;
            border: 1px solid #d4d4d8;
            border-radius: 8px;
            background: #ffffff;
            color: #09090b;
            transition: border-color .15s, box-shadow .15s;
        }
        .pp-otp-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, .18);
        }
        [data-bs-theme="dark"] .pp-otp-input {
            background: #27272a;
            border-color: #3f3f46;
            color: #fafafa;
        }
        [data-bs-theme="dark"] .pp-otp-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, .22);
        }

        .pp-actions {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            gap: 10px;
        }
        .pp-btn-sec {
            height: 40px;
            border-radius: 8px;
            border: 1px solid #d4d4d8;
            background: #ffffff;
            color: #18181b;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s;
        }
        .pp-btn-sec:hover { background: #f4f4f5; color: #09090b; text-decoration: none; }
        [data-bs-theme="dark"] .pp-btn-sec {
            background: #27272a;
            border-color: #3f3f46;
            color: #fafafa;
        }
        [data-bs-theme="dark"] .pp-btn-sec:hover { background: #3f3f46; color: #ffffff; }

        .pp-submit {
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

        @media (max-width: 480px) {
            .pp-auth-card { padding: 28px 20px 26px; border-radius: 12px; }
            .pp-otp-input { width: 40px; height: 44px; font-size: 17px; }
        }
    </style>
</head>
<body>
    <div class="pp-auth-card">
        <div class="pp-auth-logo">
            <img src="<?= htmlspecialchars($display_logo, ENT_QUOTES, 'UTF-8') ?>" alt="Profess0rPay">
        </div>
        <h1 class="pp-auth-title">Two-Factor Verification</h1>
        <p class="pp-auth-sub">Enter the 6-digit code from Google Authenticator to continue.</p>

        <form class="form-method" autocomplete="off">
            <input type="hidden" name="action" value="2fa-verify">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="pp-otp-grid">
                <input type="text" name="code_one" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="" autofocus>
                <input type="text" name="code_two" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="">
                <input type="text" name="code_three" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="">
                <span class="pp-otp-sep" aria-hidden="true"></span>
                <input type="text" name="code_four" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="">
                <input type="text" name="code_five" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="">
                <input type="text" name="code_six" class="pp-otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" data-code-input="">
            </div>

            <div class="pp-actions">
                <a href="?logout" class="pp-btn-sec">Sign out</a>
                <button type="submit" class="pp-submit btn-primary">Verify</button>
            </div>
        </form>
    </div>

    <script src="<?php echo $site_url ?>assets/js/tabler.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/jquery-3.6.4.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/custom-toast.js?v=2.0"></script>

    <script data-cfasync="false">
        document.addEventListener('DOMContentLoaded', function () {
            var inputs = document.querySelectorAll('[data-code-input]');
            for (let i = 0; i < inputs.length; i++) {
                inputs[i].addEventListener('input', function (e) {
                    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 1);
                    if (e.target.value.length === 1 && i + 1 < inputs.length) {
                        inputs[i + 1].focus();
                    }
                });
                inputs[i].addEventListener('keydown', function (e) {
                    if (e.target.value.length === 0 && e.key === 'Backspace' && i > 0) {
                        inputs[i - 1].focus();
                    }
                });
                inputs[i].addEventListener('paste', function (e) {
                    var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, inputs.length);
                    if (!pasted) return;
                    e.preventDefault();
                    for (var j = 0; j < pasted.length && (i + j) < inputs.length; j++) {
                        inputs[i + j].value = pasted[j];
                    }
                    var nextIdx = Math.min(i + pasted.length, inputs.length - 1);
                    inputs[nextIdx].focus();
                });
            }
        });

        $('.form-method').submit(function (e) {
            e.preventDefault();
            var submitBtn = document.querySelector('.pp-submit');
            var origHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

            $.ajax({
                type: 'POST',
                url: '2fa',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (response) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                    if (response && response.csrf_token) {
                        $('input[name="csrf_token"]').val(response.csrf_token);
                    }
                    if (response && response.status === 'true') {
                        var targetStr = response.target || 'dashboard';
                        if (targetStr.indexOf('/') !== -1) targetStr = targetStr.split('/').pop();
                        location.href = '<?php echo rtrim($site_url, "/") . "/" . $path_admin ?>/' + targetStr;
                    } else {
                        createToast({
                            title: (response && response.title) || 'Verification Failed',
                            description: (response && response.message) || 'Invalid authentication code.',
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
