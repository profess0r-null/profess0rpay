<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

// Auto-remove install/ folder on live servers after a completed fresh installation
$ppRootDir = dirname(__DIR__, 2);
$ppInstallDir = $ppRootDir . '/install';
if (is_file($ppRootDir . '/pp-config.php') && is_file($ppInstallDir . '/install.lock') && !is_dir($ppRootDir . '/.git')) {
    foreach (['database.sql', 'install.lock', '.installer-running', 'index.php'] as $instFile) {
        $f = $ppInstallDir . '/' . $instFile;
        if (is_file($f)) {
            @unlink($f);
        }
    }
    @rmdir($ppInstallDir);
}

if ($global_user_login == true) {
    ?>
    <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/dashboard";</script>
    <?php
    exit();
} else {
    if ($global_user_2fa == true) {
        ?>
        <script>location.href = "<?php echo rtrim($site_url, '/').'/'.$path_admin ?>/2fa";</script>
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
    <title>Sign in - Profess0rPay</title>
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
            margin: 0 0 28px;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -.02em;
            color: #09090b;
        }
        [data-bs-theme="dark"] .pp-auth-title {
            color: #fafafa;
        }

        .pp-field { margin-bottom: 18px; }
        .pp-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .pp-label {
            display: block;
            font-size: 13.5px;
            font-weight: 500;
            color: #18181b;
            margin: 0;
        }
        [data-bs-theme="dark"] .pp-label {
            color: #e4e4e7;
        }
        .pp-req {
            color: #ef4444;
            margin-left: 2px;
            font-size: 12px;
            vertical-align: super;
            line-height: 0;
        }
        .pp-forgot {
            font-size: 13px;
            font-weight: 500;
            color: #2563eb;
            text-decoration: none;
        }
        [data-bs-theme="dark"] .pp-forgot {
            color: #3b82f6;
        }
        .pp-forgot:hover { text-decoration: underline; }

        .pp-input {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            font-size: 14.5px;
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
            caret-color: #09090b;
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
            caret-color: #fafafa;
            filter: none !important;
        }

        .pp-pw-group {
            display: flex;
            align-items: stretch;
            border: 1px solid #d4d4d8;
            border-radius: 8px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .03);
            overflow: hidden;
            transition: border-color .15s, box-shadow .15s;
        }
        .pp-pw-group:focus-within {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, .18);
        }
        [data-bs-theme="dark"] .pp-pw-group {
            background: #27272a;
            border-color: #3f3f46;
            box-shadow: none;
        }
        [data-bs-theme="dark"] .pp-pw-group:focus-within {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, .22);
        }
        .pp-pw-group input {
            flex: 1 1 auto;
            min-width: 0;
            height: 42px;
            padding: 0 14px;
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 14.5px;
        }
        .pp-pw-group input:focus { outline: none; }
        .pp-eye-btn {
            width: 44px;
            flex: none;
            border: 0;
            border-left: 1px solid #e4e4e7;
            background: transparent;
            color: #71717a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color .14s, background .14s;
        }
        .pp-eye-btn:hover {
            color: #18181b;
            background: #f4f4f5;
        }
        [data-bs-theme="dark"] .pp-eye-btn {
            border-left-color: #3f3f46;
            color: #a1a1aa;
        }
        [data-bs-theme="dark"] .pp-eye-btn:hover {
            color: #fafafa;
            background: #3f3f46;
        }

        .pp-remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: #3f3f46;
            cursor: pointer;
            user-select: none;
            margin: 2px 0 22px;
        }
        [data-bs-theme="dark"] .pp-remember {
            color: #e4e4e7;
        }
        .pp-remember input {
            width: 16px;
            height: 16px;
            accent-color: #2563eb;
            cursor: pointer;
            margin: 0;
            border-radius: 4px;
        }

        .pp-submit {
            width: 100%;
            height: 44px;
            border-radius: 8px;
            border: 0;
            background: #2563eb;
            color: #ffffff;
            font-size: 14.5px;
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
            .pp-auth-card { padding: 28px 22px 26px; border-radius: 12px; }
        }
    </style>
</head>
<body>
    <div class="pp-auth-card">
        <div class="pp-auth-logo">
            <img src="<?= htmlspecialchars($display_logo, ENT_QUOTES, 'UTF-8') ?>" alt="Profess0rPay">
        </div>
        <h1 class="pp-auth-title">Sign in</h1>

        <form action="" class="form-method" autocomplete="on">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="pp-field">
                <div class="pp-label-row">
                    <label class="pp-label" for="login-username">Email or Username<span class="pp-req">*</span></label>
                </div>
                <input type="text" id="login-username" class="pp-input" name="username" value="<?php echo isset($pp_demo_mode) ? "demo@example.com" : ""; ?>" required autofocus>
            </div>

            <div class="pp-field">
                <div class="pp-label-row">
                    <label class="pp-label" for="login-password">Password<span class="pp-req">*</span></label>
                    <a href="forgot" class="pp-forgot">Forgot password?</a>
                </div>
                <div class="pp-pw-group">
                    <input type="password" id="login-password" class="password-input" name="password" value="<?php echo isset($pp_demo_mode) ? "12345678" : ""; ?>" required>
                    <button type="button" class="pp-eye-btn" onclick="togglePassword(this)" title="Show password" aria-label="Show password">
                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>
                    </button>
                </div>
            </div>

            <label class="pp-remember">
                <input type="checkbox" name="remember" value="1">
                <span>Remember me</span>
            </label>

            <button type="submit" class="pp-submit btn-primary">Sign in</button>
        </form>
    </div>

    <script src="<?php echo $site_url ?>assets/js/tabler.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/jquery-3.6.4.min.js"></script>
    <script src="<?php echo $site_url ?>assets/js/custom-toast.js?v=2.0"></script>

    <script data-cfasync="false">
        function togglePassword(btn) {
            var wrap = btn.closest('.pp-pw-group');
            var input = wrap ? wrap.querySelector('.password-input') : null;
            if (!input) return;
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.title = isHidden ? 'Hide password' : 'Show password';
            btn.setAttribute('aria-label', btn.title);
            btn.innerHTML = isHidden
                ? '<svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd"/><path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z"/></svg>'
                : '<svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>';
        }

        $('.form-method').submit(function (e) {
            e.preventDefault();
            var submitBtn = document.querySelector('.pp-submit');
            var origHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';

            $.ajax({
                type: 'POST',
                url: 'login',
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
                            title: (response && response.title) || 'Login Failed',
                            description: (response && response.message) || 'Invalid credentials. Please try again.',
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
