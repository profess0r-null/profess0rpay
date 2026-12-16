<?php
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
error_reporting(E_ALL);
ini_set('display_errors', 0);

$install_lock = __DIR__ . '/install.lock';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

$config_file = dirname(__DIR__) . '/pp-config.php';
$showCompletion = $step === 4 && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_SESSION['install_base_url']);
if ((is_file($config_file) || file_exists($install_lock)) && !$showCompletion) {
    header("HTTP/1.0 404 Not Found");
    die('<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Not Found</title>
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: \'Inter\', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #1a202c;
            color: #a0aec0;
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .code {
            font-size: 24px;
            font-weight: 500;
            padding-right: 20px;
            border-right: 1px solid #4a5568;
            letter-spacing: 2px;
            color: #e2e8f0;
        }
        .message {
            font-size: 16px;
            font-weight: 400;
            padding-left: 20px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="code">404</div>
        <div class="message">Not Found</div>
    </div>
</body>
</html>');
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

function checkRequirements() {
    $req = [
        'php' => version_compare(PHP_VERSION, '8.3.0', '>=') && version_compare(PHP_VERSION, '8.5.0', '<'),
        'pdo' => extension_loaded('pdo_mysql'),
        'curl' => extension_loaded('curl'),
        'mbstring' => extension_loaded('mbstring'),
        'json' => extension_loaded('json'),
        'writable' => is_writable(dirname(__DIR__)),
    ];
    return $req;
}

function friendlyInstallerError(Throwable $e, string $stage = ''): string {
    $rawMsg = $e->getMessage();
    $mysqlCode = 0;
    if ($e instanceof PDOException && isset($e->errorInfo[1])) {
        $mysqlCode = (int) $e->errorInfo[1];
    } elseif (preg_match('/\[(\d{4})\]/', $rawMsg, $m)) {
        $mysqlCode = (int) $m[1];
    }

    if ($mysqlCode === 1045 || stripos($rawMsg, 'Access denied for user') !== false) {
        return "Incorrect database username or password. Please check your credentials and try again.";
    }
    if ($mysqlCode === 1049 || stripos($rawMsg, 'Unknown database') !== false) {
        return "Database not found. Please check the Database Name or create it first in cPanel.";
    }
    if ($mysqlCode === 1044) {
        return "This database user does not have permission to access this database. Please grant All Privileges in cPanel.";
    }
    if ($mysqlCode === 1142 || stripos($rawMsg, 'command denied') !== false) {
        return "Database user does not have permission to create or modify tables. Please grant All Privileges in cPanel.";
    }
    if (in_array($mysqlCode, [2002, 2003, 2005], true) || stripos($rawMsg, 'Connection refused') !== false || stripos($rawMsg, 'No such file') !== false || stripos($rawMsg, 'php_network_getaddresses') !== false) {
        return "Unable to reach the database server. Please verify the Database Host (usually localhost).";
    }
    if ($mysqlCode === 2006 || stripos($rawMsg, 'server has gone away') !== false || stripos($rawMsg, 'Lost connection') !== false) {
        return "Database server timed out during setup. Please try again or check your hosting timeout limits.";
    }
    if ($mysqlCode === 1050 || stripos($rawMsg, 'already exists') !== false) {
        return "This database already contains existing tables. Please select an empty database or clear it first.";
    }
    if ($mysqlCode === 1146 || stripos($rawMsg, "doesn't exist") !== false) {
        return "Database import was incomplete (a required table is missing). Please verify install/database.sql is uploaded properly.";
    }
    if ($mysqlCode === 1062 || stripos($rawMsg, 'Duplicate entry') !== false) {
        return "Duplicate data found in database. Please use a fresh, empty database for installation.";
    }
    if ($mysqlCode === 1114 || stripos($rawMsg, 'disk full') !== false || stripos($rawMsg, 'No space left') !== false) {
        return "Your hosting disk or database storage quota is full. Free up some space in cPanel and try again.";
    }
    if (stripos($rawMsg, 'database.sql') !== false) {
        return "Required file install/database.sql is missing. Please re-upload the install folder.";
    }
    if (stripos($rawMsg, 'configuration') !== false || stripos($rawMsg, 'Permission denied') !== false || stripos($rawMsg, 'failed to open stream') !== false) {
        return "Cannot write pp-config.php due to folder permissions. Set your site root folder permission to 0755 in cPanel.";
    }

    return $stage !== ''
        ? "Setup could not complete during {$stage}. Please verify your database details and server permissions, then try again."
        : "Could not complete this step. Please check your details and try again.";
}

function checkRewrite() {

    if (function_exists('apache_get_modules')) {
        return in_array('mod_rewrite', apache_get_modules());
    }

    $sw = strtolower($_SERVER['SERVER_SOFTWARE'] ?? '');
    if (strpos($sw, 'litespeed') !== false) {
        return true;
    }

    if (strpos($sw, 'nginx') !== false) {
        return false;
    }

    return null;
}

$_SESSION['installer_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['installer_csrf'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($_SESSION['installer_csrf'], $submittedToken)) {
        $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
        $error = "Your setup session expired. Please submit the form again.";
    } elseif ($step === 2) {

        $db_host = trim((string) ($_POST['db_host'] ?? 'localhost'));
        $db_name = trim((string) ($_POST['db_name'] ?? ''));
        $db_user = trim((string) ($_POST['db_user'] ?? ''));
        $db_pass = (string) ($_POST['db_pass'] ?? '');

        if ($db_host === '' || !preg_match('/\A[a-zA-Z0-9.-]+\z/', $db_host)) {
            $error = "Invalid Database Host. Usually this should be localhost.";
        } elseif ($db_name === '' || !preg_match('/\A[a-zA-Z0-9_-]+\z/', $db_name)) {
            $error = "Invalid Database Name. Use only letters, numbers, underscores (_), or hyphens (-).";
        } elseif ($db_user === '') {
            $error = "Please enter your Database Username.";
        } else {
            try {
                $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                $_SESSION['db_host'] = $db_host;
                $_SESSION['db_name'] = $db_name;
                $_SESSION['db_user'] = $db_user;
                $_SESSION['db_pass'] = $db_pass;

                header('Location: ?step=3');
                exit;
            } catch (PDOException $e) {
                $error = friendlyInstallerError($e, 'database connection');
            }
        }
    } elseif ($step === 3) {

        $admin_name = trim((string) ($_POST['admin_name'] ?? ''));
        $admin_email = trim((string) ($_POST['admin_email'] ?? ''));
        $admin_pass = (string) ($_POST['admin_pass'] ?? '');
        $admin_pass_confirm = (string) ($_POST['admin_pass_confirm'] ?? '');

        $db_host = $_SESSION['db_host'] ?? '';
        $db_name = $_SESSION['db_name'] ?? '';
        $db_user = $_SESSION['db_user'] ?? '';
        $db_pass = $_SESSION['db_pass'] ?? '';

        if ($db_name === '' || $db_user === '' || $db_host === '') {
            $error = "Your database session expired. Please go back to Step 2 and reconnect your database.";
        } elseif ($admin_name === '') {
            $error = "Please enter the Admin Full Name.";
        } elseif ($admin_email === '' || !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid Admin Email Address.";
        } elseif (strlen($admin_pass) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($admin_pass !== $admin_pass_confirm) {
            $error = "Passwords do not match. Please re-enter both password fields.";
        } else {
            $guard = @fopen(__DIR__.'/.installer-running', 'c');
            if (!$guard || !flock($guard, LOCK_EX | LOCK_NB) || is_file($config_file) || is_file($install_lock)) {
                $error = "Installation is already running or completed. If a previous attempt stopped, delete install/.installer-running and try again.";
            } else {
            $installation_stage = 'database connection';
            try {
                $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec("SET SESSION sql_mode = ''");
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

                $sql_file = __DIR__ . '/database.sql';
                if (file_exists($sql_file)) {
                    $sql = file_get_contents($sql_file);

                    $sql = preg_replace('/^--.*$/m', '', $sql);

                    $sql = preg_replace('/^\/\*(?!!).*?\*\/$/sm', '', $sql);

                    $queries = explode(';', $sql);
                    foreach ($queries as $query_index => $query) {
                        $query = trim($query);
                        if (!empty($query)) {
                            $installation_stage = 'database import, statement ' . ($query_index + 1);

                            if (preg_match('/^(?:INSERT\s+INTO|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|DROP\s+TABLE(?:\s+IF\s+EXISTS)?)\s+`?([a-zA-Z0-9_]+)`?/i', $query, $query_table)) {
                                $installation_stage .= ', table ' . $query_table[1];
                            }
                            $pdo->exec($query);
                        }
                    }

                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                    $tables_to_clean = ['pp_login_session_meta', 'pp_browser_log', 'pp_customer', 'pp_transaction', 'pp_sms_data', 'pp_api', 'pp_invoice', 'pp_invoice_items', 'pp_payment_link', 'pp_payment_link_field', 'pp_device', 'pp_webhook_log', 'pp_gateways', 'pp_gateways_parameter', 'pp_domain', 'pp_faq', 'pp_currency', 'pp_notifications', 'pp_system_logs', 'pp_admin_audit', 'pp_balance_verification'];
                    foreach ($tables_to_clean as $table) {
                        $installation_stage = 'clearing installation seed data, table ' . $table;
                        $pdo->exec('TRUNCATE TABLE `' . $table . '`');
                    }
                    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

                    $installation_stage = 'creating default currencies, table pp_currency';
                    $defaultCurrencies = [
                        ['BDT', '৳', 1.00000000],
                        ['USD', '$', 125.00000000],
                        ['USDT', '₮', 138.00000000],
                        ['EUR', '€', 135.00000000],
                        ['GBP', '£', 158.00000000],
                        ['INR', '₹', 1.45000000],
                        ['AED', 'د.إ', 34.00000000],
                    ];
                    $curStmt = $pdo->prepare("INSERT INTO pp_currency (brand_id, code, symbol, rate, created_date, updated_date) VALUES ('9675068878', ?, ?, ?, NOW(), NOW())");
                    foreach ($defaultCurrencies as $dc) {
                        $curStmt->execute($dc);
                    }

                    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
                    $protocol = $isHttps ? "https" : "http";
                    $domain = $_SERVER['HTTP_HOST'];
                    $dir = dirname($_SERVER['PHP_SELF']);

                    if (basename($dir) === 'install') {
                        $dir = dirname($dir);
                    }
                    $dir = rtrim($dir, '/\\');
                    $dynamic_site_url = $protocol . "://" . $domain . $dir . '/';

                    $default_favicon = $dynamic_site_url . 'assets/images/default_favicon.png';
                    $default_logo = $dynamic_site_url . 'assets/images/logo-light.png';

                    $installation_stage = 'configuring brand and application settings';
                    $pdo->exec("UPDATE pp_brands SET name='Profess0rPay', autoExchange='disabled', favicon='$default_favicon', logo='$default_logo', redirect_url='', support_email_address='--', support_phone_number='--', support_website='--', whatsapp_number='--', telegram='--', facebook_messenger='--', facebook_page='--'");
                    $default_link_logo = $dynamic_site_url . 'assets/images/default_link.png';
                    $pdo->exec("UPDATE pp_env SET value='$default_link_logo' WHERE option_name = 'payment-link-default-logo'");
                    $pdo->exec("UPDATE pp_env SET value='--' WHERE option_name IN ('last-auto-update-check', 'last-update-version-name', 'last-update-version')");
                    $verCheck = $pdo->query("SELECT COUNT(*) FROM pp_env WHERE option_name = 'pp_version'")->fetchColumn();
                    if ((int)$verCheck > 0) {
                        $pdo->exec("UPDATE pp_env SET value='2.0.0' WHERE option_name = 'pp_version'");
                    } else {
                        $pdo->exec("INSERT INTO pp_env (brand_id, option_name, value) VALUES ('0', 'pp_version', '2.0.0')");
                    }

                } else {
                    throw new Exception("database.sql file not found!");
                }

                $installation_stage = 'creating admin account, table pp_admin';
                $hashed_pass = password_hash($admin_pass, PASSWORD_BCRYPT); 
                $stmt = $pdo->prepare("DELETE FROM pp_admin"); 
                $stmt->execute();

                $a_id = "0242809184"; 
                $stmt = $pdo->prepare("INSERT INTO pp_admin (a_id, full_name, username, email, password, status, role, created_date, updated_date) VALUES (?, ?, 'admin', ?, ?, 'active', 'admin', NOW(), NOW())");
                $stmt->execute([$a_id, $admin_name, $admin_email, $hashed_pass]);

                $installation_stage = 'writing application configuration';
                $config_content = "<?php\n";
                foreach (['db_host' => $db_host, 'db_port' => '3306', 'db_user' => $db_user, 'db_pass' => $db_pass, 'db_name' => $db_name, 'db_prefix' => 'pp_'] as $name => $value) {
                    $config_content .= '$'.$name.' = '.var_export($value, true).";\n";
                }
                $temporaryConfig = dirname($config_file).'/.pp-config-'.bin2hex(random_bytes(12));
                try {
                    if (file_put_contents($temporaryConfig, $config_content, LOCK_EX) !== strlen($config_content)
                        || is_file($config_file) || !rename($temporaryConfig, $config_file)) {
                        throw new RuntimeException('Could not save the application configuration.');
                    }
                    @chmod($config_file, 0644);
                } finally {
                    if (is_file($temporaryConfig)) unlink($temporaryConfig);
                }

                $isHttpsDone = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
                $protocol_done = $isHttpsDone ? 'https' : 'http';
                $domain_done   = $_SERVER['HTTP_HOST'];
                $dir_done      = dirname($_SERVER['PHP_SELF']);
                if (basename($dir_done) === 'install') {
                    $dir_done = dirname($dir_done);
                }
                $dir_done = rtrim($dir_done, '/\\');
                $base_url_done = $protocol_done . '://' . $domain_done . $dir_done . '/';
                $_SESSION['install_base_url'] = $base_url_done;

                $installation_stage = 'locking installer';
                file_put_contents($install_lock, 'locked');
                if (!is_dir(dirname(__DIR__) . '/.git') && is_file($sql_file)) {
                    @unlink($sql_file);
                }

                header('Location: ?step=4');
                exit;

            } catch (Throwable $e) {
                $error = friendlyInstallerError($e, $installation_stage);
            } finally {
                if (is_resource($guard)) {
                    @flock($guard, LOCK_UN);
                    @fclose($guard);
                }
                if (is_file(__DIR__ . '/.installer-running')) {
                    @unlink(__DIR__ . '/.installer-running');
                }
            }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Profess0rPay v2.0</title>
    <?php
        $ppInstallRoot = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');
        $ppInstallFavicon = htmlspecialchars($ppInstallRoot . '/assets/images/default_favicon.png', ENT_QUOTES, 'UTF-8');
    ?>
    <link rel="icon" type="image/png" href="<?php echo $ppInstallFavicon; ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo $ppInstallFavicon; ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            background-image: radial-gradient(circle at 18% 15%, rgba(37, 99, 235, .07) 0, transparent 42%), radial-gradient(circle at 82% 85%, rgba(37, 99, 235, .06) 0, transparent 45%);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }
        .wiz-shell {
            width: 100%;
            max-width: 860px;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 18px;
            box-shadow: 0 20px 50px -15px rgba(15, 23, 42, .1), 0 4px 14px -4px rgba(15, 23, 42, .04);
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            overflow: hidden;
            min-height: 540px;
        }
        .wiz-side {
            background: #fafafa;
            border-right: 1px solid #e4e4e7;
            padding: 32px 26px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .wiz-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 34px;
        }
        .wiz-brand-ico {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #2563eb;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
        }
        .wiz-brand-name {
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -.02em;
            color: #09090b;
            line-height: 1.15;
        }
        .wiz-brand-ver {
            display: inline-block;
            margin-top: 2px;
            font-size: 11px;
            font-weight: 700;
            color: #2563eb;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 1px 7px;
            border-radius: 999px;
        }
        .wiz-steps {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .wiz-steps::before {
            content: "";
            position: absolute;
            left: 15px;
            top: 16px;
            bottom: 16px;
            width: 2px;
            background: #e4e4e7;
        }
        .wiz-step {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }
        .wiz-dot {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            border: 2px solid #d4d4d8;
            background: #ffffff;
            color: #71717a;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all .18s;
        }
        .wiz-step.is-active .wiz-dot {
            border-color: #2563eb;
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .15);
        }
        .wiz-step.is-done .wiz-dot {
            border-color: #16a34a;
            background: #16a34a;
            color: #ffffff;
        }
        .wiz-step-title {
            font-size: 13.5px;
            font-weight: 600;
            color: #71717a;
            line-height: 1.3;
            margin-top: 2px;
        }
        .wiz-step.is-active .wiz-step-title,
        .wiz-step.is-done .wiz-step-title { color: #09090b; }
        .wiz-step-sub {
            font-size: 11.5px;
            color: #a1a1aa;
            margin-top: 2px;
        }
        .wiz-side-foot {
            margin-top: 28px;
            padding-top: 16px;
            border-top: 1px solid #e4e4e7;
            font-size: 12px;
            color: #71717a;
            line-height: 1.5;
        }

        .wiz-main {
            padding: 36px 38px;
            display: flex;
            flex-direction: column;
        }
        .wiz-heading {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -.02em;
            color: #09090b;
        }
        .wiz-sub {
            margin: 0 0 24px;
            font-size: 13.5px;
            color: #64748b;
            line-height: 1.5;
        }
        .wiz-alert {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.5;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .wiz-alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
        .wiz-alert-warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .wiz-alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }

        .req-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 26px;
        }
        .req-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 15px;
            border-radius: 11px;
            border: 1px solid #e4e4e7;
            background: #ffffff;
        }
        .req-row.ok { border-color: #bbf7d0; background: #f0fdf4; }
        .req-row.bad { border-color: #fecaca; background: #fef2f2; }
        .req-row.warn { border-color: #fed7aa; background: #fff7ed; }
        .req-name { font-size: 13.5px; font-weight: 600; color: #18181b; }
        .req-note { font-size: 12px; color: #64748b; margin-top: 3px; }
        .req-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .req-badge.ok { background: #dcfce7; color: #15803d; }
        .req-badge.bad { background: #fee2e2; color: #b91c1c; }
        .req-badge.warn { background: #ffedd5; color: #c2410c; }
        .req-badge.info { background: #dbeafe; color: #1d4ed8; }

        .wiz-form { display: flex; flex-direction: column; gap: 16px; }
        .wiz-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .wiz-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #18181b;
            margin-bottom: 6px;
        }
        .wiz-label .req { color: #dc2626; margin-left: 1px; font-size: 12px; vertical-align: super; line-height: 0; }
        .wiz-input-wrap { position: relative; }
        .wiz-input {
            width: 100%;
            height: 41px;
            padding: 0 13px;
            border: 1px solid #d4d4d8;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: #09090b;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        .wiz-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14), 0 1px 2px rgba(15, 23, 42, .05);
        }
        .wiz-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #71717a;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .wiz-eye:hover { color: #09090b; }

        .wiz-actions {
            margin-top: auto;
            padding-top: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .wiz-actions.end { justify-content: flex-end; }
        .wiz-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 41px;
            padding: 0 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s, border-color .15s, transform .12s;
        }
        .wiz-btn-primary {
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .24);
        }
        .wiz-btn-primary:hover { background: #1d4ed8; border-color: #1d4ed8; }
        .wiz-btn-primary:disabled { background: #cbd5e1; border-color: #cbd5e1; color: #64748b; box-shadow: none; cursor: not-allowed; }
        .wiz-btn-ghost {
            border: 1px solid #d4d4d8;
            background: #ffffff;
            color: #3f3f46;
        }
        .wiz-btn-ghost:hover { background: #f4f4f5; color: #09090b; }

        .wiz-spinner {
            width: 30px;
            height: 30px;
            border: 3px solid #dbeafe;
            border-top-color: #2563eb;
            border-radius: 50%;
            margin: 0 auto 10px;
            animation: wizSpin .75s linear infinite;
        }
        @keyframes wizSpin { to { transform: rotate(360deg); } }

        .wiz-done { text-align: center; padding: 14px 0; }
        .wiz-done-ico {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: #dcfce7;
            color: #16a34a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 0 0 8px #f0fdf4;
        }
        .wiz-code {
            display: block;
            background: #1e293b;
            color: #e2e8f0;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 11.5px;
            margin-top: 8px;
            overflow-x: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        @media (max-width: 760px) {
            .wiz-shell { grid-template-columns: 1fr; }
            .wiz-side { border-right: 0; border-bottom: 1px solid #e4e4e7; padding: 22px 20px; }
            .wiz-brand { margin-bottom: 18px; }
            .wiz-steps { flex-direction: row; justify-content: space-between; gap: 8px; }
            .wiz-steps::before { display: none; }
            .wiz-step { flex-direction: column; align-items: center; text-align: center; gap: 6px; }
            .wiz-step-sub, .wiz-side-foot { display: none; }
            .wiz-main { padding: 24px 20px; }
            .wiz-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="wiz-shell">
        <aside class="wiz-side">
            <div>
                <div class="wiz-brand">
                    <span class="wiz-brand-ico">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                    </span>
                    <div>
                        <div class="wiz-brand-name">Profess0rPay</div>
                        <span class="wiz-brand-ver">v2.0</span>
                    </div>
                </div>

                <div class="wiz-steps">
                    <div class="wiz-step <?= $step > 1 ? 'is-done' : ($step == 1 ? 'is-active' : '') ?>">
                        <div class="wiz-dot"><?= $step > 1 ? '✓' : '1' ?></div>
                        <div>
                            <div class="wiz-step-title">Requirements</div>
                            <div class="wiz-step-sub">PHP &amp; extensions</div>
                        </div>
                    </div>
                    <div class="wiz-step <?= $step > 2 ? 'is-done' : ($step == 2 ? 'is-active' : '') ?>">
                        <div class="wiz-dot"><?= $step > 2 ? '✓' : '2' ?></div>
                        <div>
                            <div class="wiz-step-title">Database</div>
                            <div class="wiz-step-sub">MySQL credentials</div>
                        </div>
                    </div>
                    <div class="wiz-step <?= $step > 3 ? 'is-done' : ($step == 3 ? 'is-active' : '') ?>">
                        <div class="wiz-dot"><?= $step > 3 ? '✓' : '3' ?></div>
                        <div>
                            <div class="wiz-step-title">Admin Account</div>
                            <div class="wiz-step-sub">Owner login setup</div>
                        </div>
                    </div>
                    <div class="wiz-step <?= $step == 4 ? 'is-done' : '' ?>">
                        <div class="wiz-dot"><?= $step == 4 ? '✓' : '4' ?></div>
                        <div>
                            <div class="wiz-step-title">Finish</div>
                            <div class="wiz-step-sub">Ready to accept payments</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wiz-side-foot">
                Self-hosted payment gateway setup wizard. Takes under 2 minutes.
            </div>
        </aside>

        <main class="wiz-main">
            <?php if ($error): ?>
                <div class="wiz-alert wiz-alert-err">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($step == 1):
                $reqs = checkRequirements();
                $all_passed = !in_array(false, $reqs, true);
                $rewrite_status = checkRewrite();
            ?>
                <h1 class="wiz-heading">Server Requirements</h1>
                <p class="wiz-sub">Verify that your hosting environment meets all requirements before installing Profess0rPay v2.0.</p>

                <div class="req-list">
                    <div class="req-row <?= $reqs['php'] ? 'ok' : 'bad' ?>">
                        <div>
                            <div class="req-name">PHP Version (8.3 – 8.4)</div>
                            <div class="req-note">Detected PHP <?= htmlspecialchars(PHP_VERSION) ?></div>
                        </div>
                        <span class="req-badge <?= $reqs['php'] ? 'ok' : 'bad' ?>"><?= $reqs['php'] ? '✓ Passed' : '✗ Failed' ?></span>
                    </div>
                    <div class="req-row <?= $reqs['pdo'] ? 'ok' : 'bad' ?>">
                        <div class="req-name">PDO MySQL Extension</div>
                        <span class="req-badge <?= $reqs['pdo'] ? 'ok' : 'bad' ?>"><?= $reqs['pdo'] ? '✓ Enabled' : '✗ Missing' ?></span>
                    </div>
                    <div class="req-row <?= $reqs['curl'] ? 'ok' : 'bad' ?>">
                        <div class="req-name">cURL Extension</div>
                        <span class="req-badge <?= $reqs['curl'] ? 'ok' : 'bad' ?>"><?= $reqs['curl'] ? '✓ Enabled' : '✗ Missing' ?></span>
                    </div>
                    <div class="req-row <?= $reqs['mbstring'] ? 'ok' : 'bad' ?>">
                        <div class="req-name">Mbstring Extension</div>
                        <span class="req-badge <?= $reqs['mbstring'] ? 'ok' : 'bad' ?>"><?= $reqs['mbstring'] ? '✓ Enabled' : '✗ Missing' ?></span>
                    </div>
                    <div class="req-row <?= $reqs['writable'] ? 'ok' : 'bad' ?>">
                        <div>
                            <div class="req-name">Site Folder Writable</div>
                            <?php if (!$reqs['writable']): ?>
                                <div class="req-note">Set your site root folder permission to 0755 in cPanel so pp-config.php can be created.</div>
                            <?php endif; ?>
                        </div>
                        <span class="req-badge <?= $reqs['writable'] ? 'ok' : 'bad' ?>"><?= $reqs['writable'] ? '✓ Writable' : '✗ Not Writable' ?></span>
                    </div>
                    <div class="req-row <?= $rewrite_status === false ? 'warn' : ($rewrite_status === true ? 'ok' : '') ?>">
                        <div>
                            <div class="req-name">URL Rewriting (mod_rewrite)</div>
                            <?php if ($rewrite_status === false): ?>
                                <div class="req-note">Nginx detected — make sure rewrite rules are configured in nginx.conf.</div>
                            <?php elseif ($rewrite_status === null): ?>
                                <div class="req-note">Auto-detection unavailable on this SAPI (most cPanel hosts enable it by default).</div>
                            <?php endif; ?>
                        </div>
                        <span class="req-badge <?= $rewrite_status === false ? 'warn' : ($rewrite_status === true ? 'ok' : 'info') ?>">
                            <?= $rewrite_status === true ? '✓ Detected' : ($rewrite_status === false ? '⚠ Check' : 'ℹ Auto') ?>
                        </span>
                    </div>
                </div>

                <div class="wiz-actions end">
                    <?php if ($all_passed): ?>
                        <a href="?step=2" class="wiz-btn wiz-btn-primary">Continue &rarr;</a>
                    <?php else: ?>
                        <button type="button" class="wiz-btn wiz-btn-primary" disabled>Fix requirements to continue</button>
                    <?php endif; ?>
                </div>

            <?php elseif ($step == 2): ?>
                <h1 class="wiz-heading">Database Connection</h1>
                <p class="wiz-sub">Enter the MySQL database details created in your cPanel or server panel.</p>

                <form method="POST" action="?step=2" class="wiz-form" autocomplete="off" style="flex:1;">
                    <input type="hidden" name="installer_csrf" value="<?= htmlspecialchars($_SESSION['installer_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <div>
                        <label class="wiz-label">Database Host<span class="req">*</span></label>
                        <input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost', ENT_QUOTES, 'UTF-8') ?>" placeholder="localhost" autocomplete="off" class="wiz-input" required>
                    </div>
                    <div>
                        <label class="wiz-label">Database Name<span class="req">*</span></label>
                        <input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="profess0rpay_db" autocomplete="off" class="wiz-input" required>
                    </div>
                    <div class="wiz-grid-2">
                        <div>
                            <label class="wiz-label">Database User<span class="req">*</span></label>
                            <input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="profess0rpay_user" autocomplete="off" class="wiz-input" required>
                        </div>
                        <div>
                            <label class="wiz-label">Database Password</label>
                            <input type="password" name="db_pass" placeholder="Enter database password" autocomplete="new-password" class="wiz-input">
                        </div>
                    </div>

                    <div class="wiz-actions">
                        <a href="?step=1" class="wiz-btn wiz-btn-ghost">&larr; Back</a>
                        <button type="submit" class="wiz-btn wiz-btn-primary">Test &amp; Continue &rarr;</button>
                    </div>
                </form>

            <?php elseif ($step == 3): ?>
                <h1 class="wiz-heading">Create Admin Account</h1>
                <p class="wiz-sub">Set up the primary administrator credentials for your Profess0rPay dashboard.</p>

                <form method="POST" action="?step=3" class="wiz-form" id="adminForm" style="flex:1;">
                    <input type="hidden" name="installer_csrf" value="<?= htmlspecialchars($_SESSION['installer_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="wiz-grid-2">
                        <div>
                            <label class="wiz-label">Full Name<span class="req">*</span></label>
                            <input type="text" name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>" placeholder="Profess0rPay Admin" class="wiz-input" required>
                        </div>
                        <div>
                            <label class="wiz-label">Email Address<span class="req">*</span></label>
                            <input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="admin@profess0rpay.com" class="wiz-input" required>
                        </div>
                    </div>
                    <div>
                        <label class="wiz-label">Password<span class="req">*</span></label>
                        <div class="wiz-input-wrap">
                            <input type="password" name="admin_pass" id="admin_pass" class="wiz-input" style="padding-right:42px;" required minlength="6" placeholder="Minimum 6 characters">
                            <button type="button" class="wiz-eye" onclick="togglePassword('admin_pass', this)" aria-label="Toggle password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="wiz-label">Confirm Password<span class="req">*</span></label>
                        <div class="wiz-input-wrap">
                            <input type="password" name="admin_pass_confirm" id="admin_pass_confirm" class="wiz-input" style="padding-right:42px;" required minlength="6" placeholder="Re-enter password">
                            <button type="button" class="wiz-eye" onclick="togglePassword('admin_pass_confirm', this)" aria-label="Toggle password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div id="password-error" class="wiz-alert wiz-alert-err" style="display:none;margin-bottom:0;"></div>

                    <div id="installing-ui" style="display:none;text-align:center;padding:18px 0;">
                        <div class="wiz-spinner"></div>
                        <div style="font-size:13.5px;font-weight:600;color:#334155;">Importing database &amp; configuring Profess0rPay v2.0...</div>
                    </div>

                    <div class="wiz-actions" id="btn-group">
                        <a href="?step=2" class="wiz-btn wiz-btn-ghost">&larr; Back</a>
                        <button type="submit" class="wiz-btn wiz-btn-primary">Install Profess0rPay &rarr;</button>
                    </div>
                </form>
                <script>
                    function togglePassword(inputId, btn) {
                        var input = document.getElementById(inputId);
                        if (input.type === 'password') {
                            input.type = 'text';
                            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
                        } else {
                            input.type = 'password';
                            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
                        }
                    }
                    document.getElementById('adminForm').addEventListener('submit', function(e) {
                        var errDiv = document.getElementById('password-error');
                        errDiv.style.display = 'none';
                        if (document.getElementById('admin_pass').value !== document.getElementById('admin_pass_confirm').value) {
                            e.preventDefault();
                            errDiv.textContent = 'Passwords do not match. Please check and try again.';
                            errDiv.style.display = 'flex';
                        } else {
                            document.getElementById('installing-ui').style.display = 'block';
                            document.getElementById('btn-group').style.display = 'none';
                        }
                    });
                </script>

            <?php elseif ($step == 4):
                $base_url_done = $_SESSION['install_base_url'] ?? '';
                if (empty($base_url_done)) {
                    $isHttpsDone = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
                $protocol_done = $isHttpsDone ? 'https' : 'http';
                    $domain_done   = $_SERVER['HTTP_HOST'];
                    $dir_done      = dirname($_SERVER['PHP_SELF']);
                    if (basename($dir_done) === 'install') {
                        $dir_done = dirname($dir_done);
                    }
                    $dir_done = rtrim($dir_done, '/\\');
                    $base_url_done = $protocol_done . '://' . $domain_done . $dir_done . '/';
                }
                $admin_login_url = rtrim($base_url_done, '/') . '/admin/login';
                $rewrite_ok = checkRewrite();
            ?>
                <div class="wiz-done">
                    <div class="wiz-done-ico">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <h1 class="wiz-heading">Installation Complete!</h1>
                    <p class="wiz-sub" style="margin-bottom:20px;">Profess0rPay v2.0 has been installed and configured successfully.</p>

                    <?php if ($rewrite_ok === false): ?>
                    <div class="wiz-alert wiz-alert-warn" style="text-align:left;flex-direction:column;gap:4px;">
                        <strong>Nginx Rewrite Rule Required</strong>
                        <span>Add this rule inside your Nginx server block:</span>
                        <code class="wiz-code">location / { try_files $uri $uri/ /index.php?page=$uri&amp;$args; }</code>
                    </div>
                    <?php elseif ($rewrite_ok === null): ?>
                    <div class="wiz-alert wiz-alert-info" style="text-align:left;">
                        <span>If you see a 404 after login, ensure <strong>mod_rewrite</strong> is enabled in your hosting panel (enabled by default on cPanel).</span>
                    </div>
                    <?php endif; ?>

                    <div class="wiz-alert wiz-alert-info" style="text-align:left;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span><strong>Auto Cleanup:</strong> <code>install/database.sql</code> has been removed and the <code>install</code> folder will auto-delete as soon as you open the Admin Panel.</span>
                    </div>

                    <a href="<?= htmlspecialchars($admin_login_url) ?>" id="admin-link" class="wiz-btn wiz-btn-primary" style="width:100%;max-width:320px;">
                        Go to Admin Panel &rarr; (<span id="countdown">5</span>s)
                    </a>
                    <div style="margin-top:12px;font-size:12px;color:#71717a;">
                        Direct URL: <a href="<?= htmlspecialchars($admin_login_url) ?>" style="color:#2563eb;text-decoration:none;"><?= htmlspecialchars($admin_login_url) ?></a>
                    </div>
                </div>
                <script>
                    var timeLeft = 5;
                    var countdownEl = document.getElementById('countdown');
                    var adminUrl = document.getElementById('admin-link').href;
                    var timer = setInterval(function () {
                        timeLeft--;
                        if (countdownEl) countdownEl.textContent = timeLeft;
                        if (timeLeft <= 0) {
                            clearInterval(timer);
                            window.location.href = adminUrl;
                        }
                    }, 1000);
                </script>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
