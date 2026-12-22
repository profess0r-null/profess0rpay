<?php
    declare(strict_types=1);

    error_reporting(E_ALL);
    ini_set('display_errors', 0);

    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    require_once __DIR__.'/pp-device-info.php';
    require_once __DIR__.'/pp-login-sessions.php';
    require_once __DIR__.'/pp-admin-audit.php';

    require_once __DIR__.'/pp-security.php';
    // Audit round 2: cross-brand (IDOR) guards. Admin role = all brands;
    // staff = only brands they hold an active permission row for.
    if (!function_exists('ppAuditCallerBrandIds')) {
        function ppAuditCallerBrandIds($callerUser, $db_prefix) {
            if (!is_array($callerUser) || ($callerUser['role'] ?? '') === 'admin') return null;
            $aid = escape_string((string)($callerUser['a_id'] ?? ''));
            if ($aid === '') return [];
            $res = json_decode(getData($db_prefix.'permission', 'WHERE a_id = "'.$aid.'" AND status = "active"'), true);
            $ids = [];
            foreach (($res['response'] ?? []) as $row) $ids[] = (string)$row['brand_id'];
            return array_values(array_unique($ids));
        }
        function ppAuditCanAccessBrand($callerUser, $db_prefix, $brandId) {
            $ids = ppAuditCallerBrandIds($callerUser, $db_prefix);
            return $ids === null || in_array((string)$brandId, $ids, true);
        }
        function ppAuditCanManageStaff($callerUser, $db_prefix, $targetAid) {
            // Strict: account-level actions need full coverage (see
            // pp_can_manage_staff_account). Defined in pp-functions.php,
            // loaded before actions run.
            if (is_array($callerUser) && ($callerUser['role'] ?? '') === 'admin') return true;
            return function_exists('pp_can_manage_staff_account')
                && pp_can_manage_staff_account($callerUser, $db_prefix, $targetAid);
        }
        function ppAuditCanAdminBrand($callerUser, $db_prefix, $brandId, $module, $act) {
            if (is_array($callerUser) && ($callerUser['role'] ?? '') === 'admin') return true;
            if (!function_exists('pp_caller_permission_for_brand')) return false;
            $perm = pp_caller_permission_for_brand($callerUser, $db_prefix, $brandId);
            return $perm !== null && hasPermission($perm, $module, $act, 'staff');
        }
        function ppAuditCanAccessDevice($callerUser, $db_prefix, $deviceId, $currentBrandId) {
            if (is_array($callerUser) && ($callerUser['role'] ?? '') === 'admin') return true;
            $dev = json_decode(getData($db_prefix.'device', 'WHERE device_id = "'.escape_string((string)$deviceId).'"'), true);
            if (!empty($dev['response'][0]['brand_id']) && (string)$dev['response'][0]['brand_id'] === (string)$currentBrandId) return true;
            try {
                $devRowId = (int)($dev['response'][0]['id'] ?? 0);
                if ($devRowId <= 0) return false;
                $db = connectDatabase();
                $stmt = $db->prepare("SELECT brand_id FROM {$db_prefix}companion_review_devices WHERE device_row = ? LIMIT 1");
                $stmt->execute([$devRowId]);
                $linked = $stmt->fetchColumn();
                return $linked !== false && (string)$linked === (string)$currentBrandId;
            } catch (Throwable $e) { return false; }
        }
    }

    require_once __DIR__.'/pp-companion-payments.php';

    ini_set('session.use_strict_mode', '1');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);

    if (date_default_timezone_get() !== 'UTC') {
        date_default_timezone_set('UTC');
    }

    $phpVersion = PHP_VERSION;

    $requirements = [
        [
            'name'     => 'PHP Version',
            'required' => '8.3.x - 8.4.x',
            'current'  => PHP_VERSION,
            'check'    => version_compare(PHP_VERSION, '8.3.0', '>=') && version_compare(PHP_VERSION, '8.5.0', '<')
        ],
        [
            'name'     => 'cURL',
            'required' => 'Enabled',
            'current'  => function_exists('curl_init') ? 'Enabled' : 'Disabled',
            'check'    => function_exists('curl_init')
        ],
        [
            'name'     => 'cURL Multi',
            'required' => 'Enabled',
            'current'  => function_exists('curl_multi_init') ? 'Enabled' : 'Disabled',
            'check'    => function_exists('curl_multi_init')
        ],
        [
            'name'     => 'PDO',
            'required' => 'Enabled',
            'current'  => extension_loaded('pdo') && class_exists('PDO') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('pdo') && class_exists('PDO')
        ],
        [
            'name'     => 'GD Extension',
            'required' => 'Enabled',
            'current'  => 'Enabled',
            'check'    => true
        ],
        [
            'name'     => 'Fileinfo',
            'required' => 'Enabled',
            'current'  => function_exists('finfo_open') ? 'Enabled' : 'Disabled',
            'check'    => function_exists('finfo_open')
        ],
        [
            'name'     => 'Imagick Extension',
            'required' => 'Enabled',
            'current'  => 'Enabled',
            'check'    => true
        ],
        [
            'name'     => 'OpenSSL',
            'required' => 'Enabled',
            'current'  => extension_loaded('openssl') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('openssl')
        ],
        [
            'name'     => 'ZipArchive',
            'required' => 'Enabled',
            'current'  => (extension_loaded('zip') && class_exists('ZipArchive')) ? 'Enabled' : 'Disabled',
            'check'    => (extension_loaded('zip') && class_exists('ZipArchive'))
        ],
        [
            'name'     => 'Mbstring',
            'required' => 'Enabled',
            'current'  => extension_loaded('mbstring') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('mbstring')
        ],
        [
            'name'     => 'Tokenizer',
            'required' => 'Enabled',
            'current'  => extension_loaded('tokenizer') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('tokenizer')
        ],
        [
            'name'     => 'JSON',
            'required' => 'Enabled',
            'current'  => extension_loaded('json') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('json')
        ],
        [
            'name'     => 'file_uploads',
            'required' => 'Enabled',
            'current'  => ini_get('file_uploads') ? 'Enabled' : 'Disabled',
            'check'    => ini_get('file_uploads')
        ],
        [
            'name'     => 'bcmath',
            'required' => 'Enabled',
            'current'  => extension_loaded('bcmath') ? 'Enabled' : 'Disabled',
            'check'    => extension_loaded('bcmath')
        ]
    ];

    $requriemntnoneedchecked = true;

    foreach ($requirements as $req) {
        if (!$req['check']) {
            $requriemntnoneedchecked = false;
        }
    }

    $path_payment = 'checkout';
    $path_invoice = 'invoice';
    $path_payment_link = 'payment';
    $path_admin = 'admin';
    $path_cron = 'cron';
    $path_homepageRedirect = '';
    $default_payment_link_enabled = 'enabled';

    if(file_exists(__DIR__ . '/pp-functions.php')){
        if (isset($pp_functions_loaded)) {

        }else{
            require __DIR__ . '/pp-functions.php';

            if (isset($pp_functions_loaded)) {

            }else{
                if(file_exists(__DIR__ . '/../../pp-404.php')){
                    http_response_code(404);
                    require __DIR__ . '/../../pp-404.php';
                    exit();
                }else{
                    http_response_code(403);
                    exit('Direct access not allowed');
                }
            }
        }
    }else{
        if(file_exists(__DIR__ . '/../../pp-404.php')){
            http_response_code(404);
            require __DIR__ . '/../../pp-404.php';
            exit();
        }else{
            http_response_code(403);
            exit('Direct access not allowed');
        }
    }

    if(file_exists(__DIR__ . '/../../pp-config.php')){
        require __DIR__ . '/../../pp-config.php';

        if($requriemntnoneedchecked == true){
            $path_payment = ($value = get_env('geneal-application-settings-paymentPath')) && $value !== '--' ? $value : 'checkout';
            $path_invoice = ($value = get_env('geneal-application-settings-invoicePath')) && $value !== '--' ? $value : 'invoice';
            $path_payment_link = ($value = get_env('geneal-application-settings-paymentLinkPath')) && $value !== '--' ? $value : 'payment';
            $path_admin = ($value = get_env('geneal-application-settings-adminPath')) && $value !== '--' ? $value : 'admin';
            $path_cron = ($value = get_env('geneal-application-settings-cronPath')) && $value !== '--' ? $value : 'cron';
            $path_homepageRedirect = ($value = get_env('geneal-application-settings-homepageRedirect')) && $value !== '--' ? $value : '';
            $default_payment_link_enabled = ($value = get_env('geneal-application-settings-defaultPaymentLink')) && $value !== '--' ? $value : 'enabled';

            $response_addonLoader = json_decode(getData($db_prefix.'addon',' WHERE status = "active" ORDER BY 1 DESC '),true);
            foreach ($response_addonLoader['response'] as $row) {
                $addonPath = __DIR__ . '/../pp-modules/pp-addons/' . $row['slug'] . '/';

                if (!is_dir($addonPath)) {
                    continue;
                }

                if(file_exists($addonPath . 'class.php')){
                    require_once $addonPath . 'class.php';

                    $slug = str_replace(['-', '_'], ' ', strtolower($row['slug']));
                    $slug = str_replace(' ', '', ucwords($slug));

                    $className = $slug . 'Addon';

                    if (class_exists($className)) {
                        $options = [];

                        $response_addonOptionLoader = json_decode(getData($db_prefix.'addon_parameter',' WHERE addon_id = "'.$row['addon_id'].'"'),true);
                        foreach ($response_addonOptionLoader['response'] as $rowOption) {
                            $value = $rowOption['value'];
                            if (in_array($value[0] ?? '', ['[','{'])) {
                                $decoded = json_decode($value, true);
                                if ($decoded !== null) $value = $decoded;
                            }

                            $options[$rowOption['option_name']] = $value;
                        }

                        new $className($options);
                    }
                }
            }
        }
    }else{
        if(file_exists(__DIR__ . '/../../pp-temp-config.php')){
            require __DIR__ . '/../../pp-temp-config.php';
        }
    }

    if(file_exists(__DIR__ . '/../../pp-media/sdk/GoogleAuthenticator.php')){
        require __DIR__ . '/../../pp-media/sdk/GoogleAuthenticator.php';
    }else{
        http_response_code(403);
        exit('SDK Missing');
    }

    if(file_exists(__DIR__ . '/../../pp-media/sdk/fpdf/fpdf.php')){
        require __DIR__ . '/../../pp-media/sdk/fpdf/fpdf.php';
    }else{
        http_response_code(403);
        exit('SDK Missing');
    }

    $pp_adapter_loaded = true;

    $dynVersion = '2.0.3';
    try {
        if (function_exists('connectDatabase')) {
            $pdo = connectDatabase();
            $stmt = $pdo->prepare("SELECT `value` FROM `{$db_prefix}env` WHERE `option_name` = 'pp_version'");
            $stmt->execute();
            if($val = $stmt->fetchColumn()) {
                if (version_compare($val, '2.0.3', '<')) {
                    $updVer = $pdo->prepare("UPDATE `{$db_prefix}env` SET `value` = '2.0.3' WHERE `option_name` = 'pp_version'");
                    $updVer->execute();
                    $dynVersion = '2.0.3';
                } else {
                    $dynVersion = $val;
                }
            }
            
            
            $checkColStmt = $pdo->query("SHOW COLUMNS FROM `{$db_prefix}gateways` LIKE 'sort_order'");
            if ($checkColStmt && $checkColStmt->rowCount() == 0) {
                $pdo->exec("ALTER TABLE `{$db_prefix}gateways` ADD COLUMN `sort_order` INT(11) DEFAULT 0 AFTER `status`");
            }
        }
    } catch(\Throwable $e) {}

    $professorpay_current_version = [
        'version_name' => 'v' . $dynVersion,
        'version_code' => $dynVersion,
        'version_hash' => '6b6f7c62e34e3680398387720dbd44a036d1a574860d5f90a3bd5d9b6280bea1
c9515853f1fbf61175dd3dbce6eb011e4cf29fc43949ed4b562f6421b88c8773
c0dc07a71b29a9da279310f2247affb16089334cc3da60fa0b4b4f06f78594cb
29668acba982d4706c0b8827b5cb9c85ecd24ba899f62116a5dcb7dea121d451
83bfac44e905e37a7ff65776b378988011d407fe308d57af204d1d88093ba733
3ef016b79259331703a1a3db6d1b886e38226d9d619673c81ab13d6ee53bdd99
46e4e9bd74065d7e87ad545cba46957bc5d695290c6b2a4786710de8785bbb48
46cc094590e12b359b3f8c429b75c7771164d64b4ee77c3783b304a6757f1dcb
aa021689e729dc2302b47e9bdc7d1a9f8b72f95f01530da35bf3b848b188d5b1
09a03d6d70021d1c0dd64cefd6e400b18d0e43d00d821b8f52e2e9370908779e',
        'version_channel' => 'stable'
    ];

    $directory = ltrim(pp_application_base_path($_SERVER), '/');
    $site_url = pp_site_url('fulldomain') . '/' . $directory;

    $temp_brand_query = json_decode(getData($db_prefix.'brands', 'LIMIT 1'), true);
    $default_brand = $temp_brand_query['status'] == true ? $temp_brand_query['response'][0] : null;

    $professorpay_favicon = (isset($default_brand['favicon']) && !empty($default_brand['favicon']) && $default_brand['favicon'] !== '--') ? $default_brand['favicon'] : $site_url . 'assets/images/default_favicon.png';
    $professorpay_logo_light = (isset($default_brand['logo']) && !empty($default_brand['logo']) && $default_brand['logo'] !== '--') ? $default_brand['logo'] : $site_url . 'assets/images/logo-light.png';
    $professorpay_logo_dark = $site_url . 'assets/images/logo-dark.png';

    if(isset($_GET['logout'])){
        try {
            if (file_exists(__DIR__.'/../../pp-config.php')) ppEndCurrentLoginSession((string)(getCookie('pp_admin') ?? getCookie('pp_2fa') ?? ''));
        } catch (Throwable $error) { error_log('Could not expire login session: '.$error->getMessage()); }
        logoutCookie();
?>
        <script>
           location.href = '<?php echo rtrim($site_url, "/")."/".$path_admin."/login" ?>';
        </script>
<?php
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['csrf_token'];

    $global_user_login = false;
    $global_user_2fa = false;
    $global_two_fector_validate = false;

    if(file_exists(__DIR__ . '/../../pp-config.php')){
        if(getCookie('pp_admin') !== null){
            $pp_admin = escape_string(getCookie('pp_admin'));

            $params = [ ':cookie' => $pp_admin, ':status' => 'active' ];

            $global_cookie_response = json_decode(getData($db_prefix.'browser_log', 'WHERE cookie= :cookie AND status= :status', '* FROM', $params), true);
            if($global_cookie_response['status'] == true
                && empty(($loginSessionMeta = ppLoginSessionMeta((int)$global_cookie_response['response'][0]['id']))['pending'])){
                $params = [ ':a_id' => $global_cookie_response['response'][0]['a_id'] ];

                $global_user_response = json_decode(getData($db_prefix.'admin', 'WHERE a_id= :a_id', '* FROM', $params), true);
                if($global_user_response['status'] == true){
                    if($global_user_response['response'][0]['status'] == "active"){
                        if (($global_user_response['response'][0]['role'] ?? '') === '' && function_exists('pp_ensure_legacy_admin_roles')) {
                            pp_ensure_legacy_admin_roles();
                            $global_user_response['response'][0]['role'] = 'admin';
                        }
                        if(getCookie('pp_brand') !== null){
                            $pp_brand = escape_string(getCookie('pp_brand'));

                            $params = [ ':a_id' => $global_user_response['response'][0]['a_id'], ':status' => 'active', ':brand_id' => $pp_brand ];

                            $global_response_permission = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status AND brand_id = :brand_id', '* FROM', $params),true);
                            if($global_response_permission['status'] == true){
                                $params = [ ':brand_id' => $global_response_permission['response'][0]['brand_id'] ];
                                
                                $global_response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                                if($global_response_brand['status'] == true){
                                    $global_user_login = true;

                                    $global_permissions = json_decode($global_response_permission['response'][0]['permission'], true);
                                }else{
                                    $global_user_login = false;
                                }
                            }else{
                                $params = [ ':a_id' => $global_user_response['response'][0]['a_id'], ':status' => 'active' ];

                                $global_response_permission = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status LIMIT 1', '* FROM', $params),true);
                                if($global_response_permission['status'] == true){
                                    $params = [ ':brand_id' => $global_response_permission['response'][0]['brand_id'] ];

                                    $global_response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                                    if($global_response_brand['status'] == true){
                                        setsCookie('pp_brand', $global_response_permission['response'][0]['brand_id']);
                                        $global_user_login = true;

                                        $global_permissions = json_decode($global_response_permission['response'][0]['permission'], true);
                                    }else{
                                        $global_user_login = false;
                                    }
                                }else{
                                    $global_user_login = false;
                                }
                            }

                        }else{
                            $global_user_login = false;
                        }
                    }else{
                        // Suspended/inactive accounts must not keep access.
                        $global_user_login = false;
                    }
                }else{
                    $global_user_login = false;
                }
            }else{
                $global_user_login = false;
            }
        }else{
            if(getCookie('pp_2fa') !== null){
                $params = [ ':cookie' => getCookie('pp_2fa'), ':status' => 'active' ];

                $global_cookie_response = json_decode(getData($db_prefix.'browser_log', 'WHERE cookie= :cookie AND status= :status', '* FROM', $params), true);
                if($global_cookie_response['status'] == true
                    && (!($pendingSessionMeta = ppLoginSessionMeta((int)$global_cookie_response['response'][0]['id'])) || !empty($pendingSessionMeta['pending']))){
                    $params = [ ':a_id' => $global_cookie_response['response'][0]['a_id'], ':2fa_status' => 'enable' ];

                    $global_user_response = json_decode(getData($db_prefix.'admin', 'WHERE a_id= :a_id AND 2fa_status= :2fa_status', '* FROM', $params), true);
                    if($global_user_response['status'] == true){
                        if($global_user_response['response'][0]['status'] == "active"){
                        if (($global_user_response['response'][0]['role'] ?? '') === '' && function_exists('pp_ensure_legacy_admin_roles')) {
                            pp_ensure_legacy_admin_roles();
                            $global_user_response['response'][0]['role'] = 'admin';
                        }
                            if(getCookie('pp_brand') !== null){
                                $pp_brand = escape_string(getCookie('pp_brand'));

                                $params = [ ':a_id' => $global_user_response['response'][0]['a_id'], ':status' => 'active', ':brand_id' => $pp_brand ];

                                $global_response_permission = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status AND brand_id = :brand_id', '* FROM', $params),true);
                                if($global_response_permission['status'] == true){
                                    $params = [ ':brand_id' => $global_response_permission['response'][0]['brand_id'] ];

                                    $global_response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                                    if($global_response_brand['status'] == true){
                                        $global_user_2fa = true;
                                    }else{
                                        $global_user_2fa = false;
                                    }
                                }else{
                                    $params = [ ':a_id' => $global_user_response['response'][0]['a_id'], ':status' => 'active' ];

                                    $global_response_permission = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status LIMIT 1', '* FROM', $params),true);
                                    if($global_response_permission['status'] == true){
                                        $params = [ ':brand_id' => $global_response_permission['response'][0]['brand_id'] ];

                                        $global_response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                                        if($global_response_brand['status'] == true){
                                            setsCookie('pp_brand', $global_response_permission['response'][0]['brand_id']);
                                            $global_user_2fa = true;
                                        }else{
                                            $global_user_2fa = false;
                                        }
                                    }else{
                                        $global_user_2fa = false;
                                    }
                                }

                            }else{
                                $global_user_2fa = false;
                            }
                        }else{
                            $global_user_2fa = false;
                        }
                    }else{
                        $global_user_2fa = false;
                    }
                }else{
                    $global_user_2fa = false;
                }
            }else{
                $global_user_login = false;
            }
        }
    }

    if($global_user_login == true){
        $sessionRoute = pp_resolve_page($_GET, $_SERVER);
        if (!empty($pp_admin) && $global_user_response['response'][0]['status'] === 'active'
            && $sessionRoute !== $path_admin.'/notifications_ajax'
            && ($sessionRoute === $path_admin || str_starts_with($sessionRoute, $path_admin.'/') || isset($_POST['root']))) {
            try { ppMarkLoginSessionSeen($global_cookie_response['response'][0], $loginSessionMeta ?? []); }
            catch (Throwable $error) { error_log('Could not update session activity: '.$error->getMessage()); }
        }
        $global_brand_currency_code = $global_response_brand['response'][0]['currency_code'];
        $global_brand_currency_symbol = $global_response_brand['response'][0]['currency_code'];
        $global_brand_currency_rate = 1;
        $params = [ ':brand_id' => $global_response_brand['response'][0]['brand_id'], ':code' => $global_brand_currency_code ];

        $global_response_currency_symbol = json_decode(getData($db_prefix.'currency','WHERE brand_id = :brand_id AND code = :code', '* FROM', $params),true);
        if($global_response_currency_symbol['status'] == true){
            $global_brand_currency_symbol = $global_response_currency_symbol['response'][0]['symbol'];
        }
    }

    if(isset($_POST['action'])){
        $action = escape_string($_POST['action'] ?? '');

        if($action == ""){
            echo json_encode(['status' => "false", 'title' => 'Oops! Something went wrong', 'message' => 'Your request could not be processed. Please try again.']);
        }else{
        $submittedCsrf = $_POST['csrf_token'] ?? null;
        if (!is_string($submittedCsrf) || !hash_equals($_SESSION['csrf_token'], $submittedCsrf)) {
            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request token', 'csrf_token' => $_SESSION['csrf_token']]);
            exit;
        }

            
            $new_csrf_token = $_SESSION['csrf_token'];
            if ($global_user_login && is_string($action) && isset(PP_ADMIN_AUDIT_ACTIONS[$action])) {
                $ppAdminAuditWriteState = ['changed' => 0, 'failed' => false];
            }
            
            if ($action === 'activities-sign-out-session' && (!$global_user_login || empty($pp_admin))) {
                echo json_encode(['status' => 'false', 'message' => 'Sign in again to manage your sessions.', 'csrf_token' => $new_csrf_token]);
                exit;
            }

            if(isset($_POST['my-two-step-verify-code'])){
                $auth_code = escape_string($_POST['my-two-step-verify-code'] ?? '');

                if($global_user_response['response'][0]['2fa_status'] == "enable"){
                    $ga = new PHPGangsta_GoogleAuthenticator();

                    $check = $ga->verifyCode($global_user_response['response'][0]['2fa_secret'], $auth_code, 2);

                    if ($check) {
                        $global_two_fector_validate = true;
                    } else {
                        echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The code you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    if (password_verify($auth_code, $global_user_response['response'][0]['password'])) {
                        $global_two_fector_validate = true;
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The password you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }
            }
            
            if($action == "login"){
                $email_username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                if (strlen($email_username) > 254 || strlen($password) > 4096 || !ppAuthThrottle('login-ip', $ip, 40, 900)
                    || !ppAuthThrottle('login-account', $email_username, 10, 900)) {
                    http_response_code(429);
                    echo json_encode(['status' => 'false', 'title' => 'Login unavailable', 'message' => 'Wait before trying again.', 'csrf_token' => $new_csrf_token]);
                    exit;
                }
        
                if($email_username == "" || $password == ""){
                    echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                }else{
                    if (filter_var($email_username, FILTER_VALIDATE_EMAIL)) {
                        $params = [ ':email' => $email_username ];

                        $sql_email_username = 'email = :email';
                    }else{
                        $params = [ ':username' => $email_username ];

                        $sql_email_username = 'username = :username';
                    }
                    
                    $response = json_decode(getData($db_prefix.'admin','WHERE '.$sql_email_username, '* FROM', $params),true);
        
                    if($response['status'] == true){
                        if ((password_verify($password, $response['response'][0]['password']) || password_verify(escape_string($password), $response['response'][0]['password']))) {
                            if ($response['response'][0]['status'] == "active") {
                                session_regenerate_id(true);
                                $cookie = bin2hex(random_bytes(16)); 

                                $params = [ ':a_id' => $response['response'][0]['a_id'], ':status' => 'active' ];

                                $response_brand = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status LIMIT 1', '* FROM', $params),true);
                                if($response_brand['status'] == true){
                                    setsCookie('pp_brand', $response_brand['response'][0]['brand_id']);
                                }else{
                                    echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'You don’t have permission to manage brands. Contact your admin.', 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }

                                try {
                                    ppRegisterLoginSession((string)$response['response'][0]['a_id'], $cookie, $response['response'][0]['2fa_status'] === 'enable');
                                } catch (Throwable $error) {
                                    error_log('Could not register login session: '.$error->getMessage());
                                    echo json_encode(['status' => 'false', 'title' => 'Login failed', 'message' => 'Could not create the login session. Try again.', 'csrf_token' => $new_csrf_token]);
                                    exit;
                                }
                                if($response['response'][0]['2fa_status'] == "enable"){
                                    setsCookie('pp_2fa', $cookie);

                                    $target = "2fa";
                                }else{
                                    setsCookie('pp_admin', $cookie);

                                    $target = $path_admin."/dashboard";
                                }

                                if($response['response'][0]['2fa_secret'] == '--' || $response['response'][0]['2fa_secret'] == ''){
                                    $ga = new PHPGangsta_GoogleAuthenticator();
                                    $secret = $ga->createSecret();

                                    $columns = ['2fa_secret'];
                                    $values = [$secret];
                                    $condition = "id = '".$response['response'][0]['id']."'"; 
                                    
                                    updateData($db_prefix.'admin', $columns, $values, $condition);
                                }
                                
                                echo json_encode(['status' => "true", 'target' => $target, 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'Your account has been suspended. Please contact with your admin.', 'csrf_token' => $new_csrf_token]);
                            }
                        }else{
                            if ($response['response'][0]['status'] === 'active' && ppConsumeTemporaryLogin((string) $response['response'][0]['a_id'], $password)) {
                                if ($response['response'][0]['status'] == "active") {
                                    session_regenerate_id(true);
                                $cookie = bin2hex(random_bytes(16)); 

                                    $params = [ ':a_id' => $response['response'][0]['a_id'], ':status' => 'active' ];

                                    $response_brand = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status LIMIT 1', '* FROM', $params),true);
                                    if($response_brand['status'] == true){
                                        setsCookie('pp_brand', $response_brand['response'][0]['brand_id']);
                                    }else{
                                        echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'You don’t have permission to manage brands. Contact your admin.', 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }

                                    try {
                                        ppRegisterLoginSession((string)$response['response'][0]['a_id'], $cookie, $response['response'][0]['2fa_status'] === 'enable');
                                    } catch (Throwable $error) {
                                        error_log('Could not register login session: '.$error->getMessage());
                                        echo json_encode(['status' => 'false', 'title' => 'Login failed', 'message' => 'Could not create the login session. Try again.', 'csrf_token' => $new_csrf_token]);
                                        exit;
                                    }
                                    if($response['response'][0]['2fa_status'] == "enable"){
                                        setsCookie('pp_2fa', $cookie);

                                        $target = "2fa";
                                    }else{
                                        setsCookie('pp_admin', $cookie);

                                        $target = $path_admin."/dashboard";
                                    }

                                    if($response['response'][0]['2fa_secret'] == '--' || $response['response'][0]['2fa_secret'] == ''){
                                        $ga = new PHPGangsta_GoogleAuthenticator();
                                        $secret = $ga->createSecret();

                                        $columns = ['2fa_secret'];
                                        $values = [$secret];
                                        $condition = "id = '".$response['response'][0]['id']."'"; 
                                        
                                        updateData($db_prefix.'admin', $columns, $values, $condition);
                                    }
                                    
                                    echo json_encode(['status' => "true", 'target' => $target, 'csrf_token' => $new_csrf_token]);
                                }else{
                                    echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'Your account has been suspended. Please contact with your admin.', 'csrf_token' => $new_csrf_token]);
                                }
                            }else{
                                if (!isset($_SESSION['failed_login'])) $_SESSION['failed_login'] = 0;
                                $_SESSION['failed_login']++;
                                if ($_SESSION['failed_login'] >= 3) {
                                    if (function_exists('addNotification')) addNotification("Security Alert", "Multiple failed login attempts for: $email_username", "error");
                                    $_SESSION['failed_login'] = 0;
                                }
                                echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'The email or password you entered is incorrect.', 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }else{
                        if (!isset($_SESSION['failed_login'])) $_SESSION['failed_login'] = 0;
                        $_SESSION['failed_login']++;
                        if ($_SESSION['failed_login'] >= 3) {
                            if (function_exists('addNotification')) addNotification("Security Alert", "Multiple failed login attempts for: $email_username", "error");
                            $_SESSION['failed_login'] = 0;
                        }
                        echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'The email or password you entered is incorrect.', 'csrf_token' => $new_csrf_token]);
                    }
                }
            }

            if($action == "2fa-verify"){
                $code_one = escape_string($_POST['code_one'] ?? '');
                $code_two = escape_string($_POST['code_two'] ?? '');
                $code_three = escape_string($_POST['code_three'] ?? '');
                $code_four = escape_string($_POST['code_four'] ?? '');
                $code_five = escape_string($_POST['code_five'] ?? '');
                $code_six = escape_string($_POST['code_six'] ?? '');

                if($code_one == "" || $code_two == "" || $code_three == "" || $code_four == "" || $code_five == "" || $code_six == ""){
                    echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                }else{
                    if($global_user_2fa == true){
                        if (!ppAuthThrottle('2fa-account', (string) $global_user_response['response'][0]['a_id'], 5, 300)) {
                            http_response_code(429);
                            echo json_encode(['status' => 'false', 'title' => 'Verification unavailable', 'message' => 'Wait before trying again.', 'csrf_token' => $new_csrf_token]);
                            exit;
                        }
                        $params = [ ':a_id' => $global_user_response['response'][0]['a_id'] ];

                        $response = json_decode(getData($db_prefix.'admin','WHERE a_id = :a_id', '* FROM', $params),true);
            
                        if($response['status'] == true){
                            $ga = new PHPGangsta_GoogleAuthenticator();

                            $check = $ga->verifyCode($response['response'][0]['2fa_secret'], $code_one.$code_two.$code_three.$code_four.$code_five.$code_six, 2);

                            if ($check) {
                                if (!ppCompleteLoginSession($global_cookie_response['response'][0])) {
                                    echo json_encode(['status' => 'false', 'title' => 'Session ended', 'message' => 'Sign in again to continue.', 'csrf_token' => $new_csrf_token]);
                                    exit;
                                }
                                logoutCookie();

                                setsCookie('pp_brand', $global_response_brand['response'][0]['brand_id']);
                                setsCookie('pp_admin', $global_cookie_response['response'][0]['cookie']);

                                echo json_encode(['status' => "true", 'target' => $path_admin.'/dashboard', 'csrf_token' => $new_csrf_token]);
                            } else {
                                echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The code you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                            }
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Login Failed', 'message' => 'You do not have access to this account. Please check your credentials.', 'csrf_token' => $new_csrf_token]);
                        }
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Oops! Something went wrong', 'message' => 'Your request could not be processed. Please try again.', 'csrf_token' => $new_csrf_token]);
                    }
                }
            }

            if ($action === 'forgot-password') {
                $email = is_string($_POST['email-address'] ?? null) ? trim($_POST['email-address']) : '';
                $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                try {
                    if (strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
                        && ppAuthThrottle('reset-ip', $ip, 10, 900) && ppAuthThrottle('reset-account', $email, 1, 900)) {
                        $response = json_decode(getData($db_prefix.'admin', "WHERE email = :email AND status = 'active'", '* FROM', [':email' => $email]), true);
                        if (!empty($response['response'][0])) {
                            $account = $response['response'][0];
                            $token = ppIssueTemporaryLogin((string) $account['a_id']);
                            ppDeliverTemporaryLogin($account, $token);
                        }
                    }
                } catch (Throwable $error) {
                    error_log('Account recovery could not be processed.');
                }
                echo json_encode(['status' => 'true', 'title' => 'Password reset requested', 'message' => 'If the account exists, check your email for a single-use sign-in code. It expires in 15 minutes.', 'csrf_token' => $new_csrf_token]);
            }

            if($action == "set-default-brand"){
                if($global_user_login == true){
                    $brand_id = escape_string($_POST['brand_id'] ?? '');

                    if($brand_id == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $params = [ ':a_id' => $global_user_response['response'][0]['a_id'], ':status' => 'active', ':brand_id' => $brand_id ];

                        $response = json_decode(getData($db_prefix.'permission','WHERE a_id = :a_id AND status = :status AND brand_id = :brand_id', '* FROM', $params),true);
                        if($response['status'] == true){
                            setsCookie('pp_brand', $brand_id);

                            echo ppAdminAuditJson(['status' => "true", 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Brand Access Failed', 'message' => 'You don’t have permission to manage brands. Contact your admin.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "my-account-profile-information"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $fullname = escape_string($_POST['fullname'] ?? '');
                        $username = escape_string($_POST['username'] ?? '');
                        $email_address = escape_string($_POST['email-address'] ?? '');
                        $password = escape_string($_POST['password'] ?? '');

                        if($fullname == "" || $username == "" || $email_address == ""){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            if (filter_var($email_address, FILTER_VALIDATE_EMAIL)) {
                                if($global_two_fector_validate == false){
                                    echo ppAdminAuditJson(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The code/password you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }

                                if($fullname == ""){
                                    $fullname = $global_user_response['response'][0]['full_name'];
                                }

                                if($username !== $global_user_response['response'][0]['username']){
                                    $params = [ ':username' => $username ];

                                    $response = json_decode(getData($db_prefix.'admin','WHERE username = :username', '* FROM', $params),true);
                                    if($response['status'] == true){
                                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Username already exits.', 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                if($email_address !== $global_user_response['response'][0]['email']){
                                    $params = [ ':email' => $email_address ];

                                    $response = json_decode(getData($db_prefix.'admin','WHERE email = :email', '* FROM', $params),true);
                                    if($response['status'] == true){
                                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Email Address already exits.', 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                if($password == ""){
                                    $password = $global_user_response['response'][0]['password'];
                                    $temp_password = '--';
                                }else{
                                    $password = password_hash($password, PASSWORD_BCRYPT);
                                    $temp_password = '--';
                                }

                                $columns = ['full_name', 'username', 'email', 'password', 'temp_password', 'updated_date'];
                                $values = [$fullname, $username, $email_address, $password, $temp_password, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "id = '".$global_user_response['response'][0]['id']."'"; 
                                
                                updateData($db_prefix.'admin', $columns, $values, $condition);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Profile Updated', 'message' => 'Your profile information has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.', 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "my-account-account-browser-sessions"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if($global_two_fector_validate == false){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The code/password you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        ppAdminAuditWriteResult(ppEndOtherLoginSessions((string)$global_user_response['response'][0]['a_id'], (string)$pp_admin));

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Logged Out Successfully', 'message' => 'You have been logged out of all other browser sessions.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "my-account-account-two-factor-authentication"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $auth_code = escape_string($_POST['auth-code'] ?? '');

                        if($auth_code == ""){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            $ga = new PHPGangsta_GoogleAuthenticator();

                            $check = $ga->verifyCode($global_user_response['response'][0]['2fa_secret'], $auth_code, 2);

                            if ($check) {
                                if($global_user_response['response'][0]['2fa_status'] == "enable"){
                                    $fa_status = 'disable';
                                }else{
                                    $fa_status = 'enable';
                                }

                                $columns = ['2fa_status', 'updated_date'];
                                $values = [$fa_status, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "a_id = '".$global_user_response['response'][0]['a_id']."'"; 
                                
                                updateData($db_prefix.'admin', $columns, $values, $condition);

                                if($fa_status == "disable"){
                                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Two-Factor Authentication Disabled', 'message' => 'Two-factor authentication has been successfully disabled for your account.', 'csrf_token' => $new_csrf_token]);
                                }else{
                                   echo ppAdminAuditJson(['status' => 'true', 'title' => 'Two-Factor Authentication Enabled', 'message' => 'Two-factor authentication has been successfully enabled for your account.', 'csrf_token' => $new_csrf_token]);
                                }
                            } else {
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Verification Failed', 'message' => 'The code you entered is incorrect. Please try again.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if ($action === 'admin-audit-list') {
                $auditActor = $global_user_response['response'][0] ?? [];
                $auditResult = ['status' => 'false', 'csrf_token' => $new_csrf_token];
                if (!$global_user_login || empty($auditActor['a_id']) || ($auditActor['status'] ?? '') !== 'active') {
                    $auditResult['message'] = 'Sign in to view activity.';
                } else {
                    try {
                        $auditTimezone = (string)($global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka');
                        $auditResult += ppAdminAuditList($auditActor, $_POST, $auditTimezone);
                        $auditResult['status'] = 'true';
                    } catch (InvalidArgumentException $error) {
                        $auditResult['message'] = $error->getMessage();
                    } catch (Throwable $error) {
                        error_log('Admin audit list failed: '.$error->getMessage());
                        $auditResult['message'] = 'Could not load activities.';
                    }
                }
                echo json_encode($auditResult, JSON_INVALID_UTF8_SUBSTITUTE);
                exit;
            }

            if (in_array($action, ['activities-list', 'activities-sign-out-session'], true)) {
                $result = ['status' => 'false', 'csrf_token' => $new_csrf_token];
                if (!$global_user_login || empty($pp_admin) || ($global_user_response['response'][0]['status'] ?? '') !== 'active') {
                    $result['message'] = 'Sign in again to manage your sessions.';
                } else {
                    $account = (string)$global_user_response['response'][0]['a_id'];
                    try {
                        if ($action === 'activities-list') {
                            $timezone = (string)($global_response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka');
                            $result += ppListLoginSessions($account, $pp_admin, $_POST, $timezone);
                            $result['status'] = 'true';
                        } elseif (!empty($pp_demo_mode)) {
                            $result['message'] = 'Session sign-out is disabled in the demo.';
                        } elseif (!$global_two_fector_validate) {
                            $result['message'] = 'Confirm your identity to sign out other sessions.';
                        } else {
                            $target = $_POST['session'] ?? '';
                            $id = $target === 'other' ? null : filter_var($target, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                            if ($id === false) throw new InvalidArgumentException('Select a valid session.');
                            $ended = ppEndOtherLoginSessions($account, $pp_admin, $id);
                            ppAdminAuditWriteResult($ended);
                            $result['status'] = $ended || $id === null ? 'true' : 'false';
                            $result['message'] = $ended
                                ? ($ended === 1 ? 'Session signed out.' : "$ended sessions signed out.")
                                : ($id === null ? 'There are no other sessions to sign out.' : 'This session is already signed out or unavailable.');
                        }
                    } catch (InvalidArgumentException $error) {
                        $result['message'] = $error->getMessage();
                    } catch (Throwable $error) {
                        error_log('Login sessions: '.$error->getMessage());
                        $result['message'] = 'Could not complete the session request. Try again.';
                    }
                }
                echo ppAdminAuditJson($result, JSON_INVALID_UTF8_SUBSTITUTE);
                exit;
            }

            if($action == "staff-management-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( full_name LIKE '%$search_input%' OR email LIKE '%$search_input%' OR username LIKE '%$search_input%')";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'admin','WHERE '.$where_sql.'  role = "staff" AND a_id NOT IN ("'.$global_user_response['response'][0]['a_id'].'") '.$sql_query.' ORDER BY 1 DESC'),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            if (!ppAuditCanManageStaff($global_user_response['response'][0], $db_prefix, $row['a_id'])) continue;
                            $response[] = [
                                "id"   => $row['a_id'],
                                "name"   => $row['full_name'],
                                "username"   => $row['username'],
                                "email"     => $row['email'],
                                "status"     => $row['status'],
                                "role"     => $row['role'],
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $total_records = count($response);
                        $response = array_slice($response, $offset, $show_limit);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$itemID.'" '),true);
                            if($response_staff['status'] == true && ppAuditCanManageStaff($global_user_response['response'][0], $db_prefix, $itemID)){
                                if($itemID == $global_user_response['response'][0]['a_id']){

                                }else{
                                    if($actionID == "deleted"){
                                        if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'delete', $global_user_response['response'][0]['role'])) {
                        
                                            $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                                            
                                            deleteData($db_prefix.'permission', $condition);

                                            $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                                            
                                            deleteData($db_prefix.'browser_log', $condition);

                                            $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                                            
                                            deleteData($db_prefix.'admin', $condition);

                                        }
                                    }

                                    if($actionID == "activated"){
                                        if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit', $global_user_response['response'][0]['role'])) {
                                                
                                            $columns = ['status', 'updated_date'];
                                            $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                            $condition = "a_id = '".$itemID."'"; 
                                            
                                            updateData($db_prefix.'admin', $columns, $values, $condition);

                                        }
                                    }

                                    if($actionID == "suspended"){
                                        if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit', $global_user_response['response'][0]['role'])) {
                                                
                                            $columns = ['status', 'updated_date'];
                                            $values = ['suspend', getCurrentDatetime('Y-m-d H:i:s')];
                                            $condition = "a_id = '".$itemID."'"; 
                                            
                                            updateData($db_prefix.'admin', $columns, $values, $condition);

                                        }
                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff '.$actionID, 'message' => 'The selected staff members have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No Staff selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$ItemID.'" '),true);
                    if($response_staff['status'] == true && !ppAuditCanManageStaff($global_user_response['response'][0], $db_prefix, $ItemID)){
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this staff member.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if($response_staff['status'] == true){
                        if($ItemID == $global_user_response['response'][0]['a_id']){
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'You cannot delete your own account.' , 'csrf_token' => $new_csrf_token]);
                        }else{
                            $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                            
                            deleteData($db_prefix.'permission', $condition);

                            $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                            
                            deleteData($db_prefix.'browser_log', $condition);

                            $condition = "id = '".$response_staff['response'][0]['id']."'"; 
                            
                            deleteData($db_prefix.'admin', $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff Deleted', 'message' => 'The staff member have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                        }
                    }else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No Staff selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $fullname = escape_string($_POST['full-name'] ?? '');
                    $username = escape_string($_POST['username'] ?? '');
                    $email_address = escape_string($_POST['email-address'] ?? '');
                    $password = escape_string($_POST['password'] ?? '');
                    $brands = $_POST['brands'] ?? [];

                    if($fullname == "" || $username == "" || $email_address == "" || $password == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (filter_var($email_address, FILTER_VALIDATE_EMAIL)) {

                            $count_brand = 0;

                            foreach ($brands as $count) {
                                    $count_brand = $count_brand+1;
                            }

                            if($count_brand == 0){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'You need to allow minimum 1 brand to create a staff', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            $response = json_decode(getData($db_prefix.'admin','WHERE username = "'.$username.'"'),true);
                            if($response['status'] == true){
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Username already exits.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            $response = json_decode(getData($db_prefix.'admin','WHERE email = "'.$email_address.'"'),true);
                            if($response['status'] == true){
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Email Address already exits.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            $callerPerms = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
                            $callerRole = $global_user_response['response'][0]['role'] ?? 'staff';
                            $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
                            $allowedBrands = [];
                            foreach ((array)$brands as $rawBrandId) {
                                $bId = escape_string((string)$rawBrandId);
                                if ($bId === '') continue;
                                if ($managedBrandIds !== null && !in_array($bId, $managedBrandIds, true)) {
                                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You can only assign brands that you manage.', 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                                $allowedBrands[] = $bId;
                            }
                            if (empty($allowedBrands)) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'You need to allow minimum 1 brand to create a staff account.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $password = password_hash($password, PASSWORD_BCRYPT);
                            $temp_password = '--';

                            $a_id = generateItemID();

                            $columns = ['a_id', 'full_name', 'username', 'email', 'password', 'temp_password', 'role', 'created_date', 'updated_date'];
                            $values = [$a_id, $fullname, $username, $email_address, $password, $temp_password, 'staff', getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                            insertData($db_prefix.'admin', $columns, $values);

                            $schema = permissionSchema();

                            $inputPermissions = json_decode($_POST['permissions_json'] ?? '{}', true);

                            $newPermissions = [
                                'resources' => [],
                                'pages' => []
                            ];

                            foreach ($schema['resources'] as $module => $actions) {
                                foreach ($actions as $action => $_) {
                                    $newPermissions['resources'][$module][$action] =
                                        !empty($inputPermissions['resources'][$module][$action]);
                                }
                            }

                            foreach ($schema['pages'] as $page => $_) {
                                $newPermissions['pages'][$page] =
                                    !empty($inputPermissions['pages'][$page]);
                            }

                            foreach ($allowedBrands as $brand_id) {
                                $brandPermissions = pp_clamp_permissions_for_brand($newPermissions, $global_user_response['response'][0], $db_prefix, $brand_id);
                                $permission_json = json_encode($brandPermissions);
                                $response = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$brand_id.'"'),true);
                                if($response['status'] == true){

                                    $columns = ['brand_id', 'a_id', 'permission', 'created_date', 'updated_date'];
                                    $values = [$brand_id, $a_id, $permission_json, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                    insertData($db_prefix.'permission', $columns, $values);

                                }
                            }

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff Created', 'message' => 'The staff account has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-update"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $fullname = escape_string($_POST['full-name'] ?? '');
                    $username = escape_string($_POST['username'] ?? '');
                    $email_address = escape_string($_POST['email-address'] ?? '');
                    $password = escape_string($_POST['password'] ?? '');
                    $itemID = escape_string($_POST['itemID'] ?? '');

                    $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$itemID.'"'),true);
                    if($response_staff['status'] == true && !ppAuditCanManageStaff($global_user_response['response'][0], $db_prefix, $itemID)){
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this staff member.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if($response_staff['status'] == true){
                        if($global_user_response['response'][0]['a_id'] == $itemID){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Edit Staff Failed', 'message' => 'You are not allowed to edit your own staff information.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if($fullname == "" || $username == "" || $email_address == ""){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            if (filter_var($email_address, FILTER_VALIDATE_EMAIL)) {
                                if($fullname == ""){
                                    $fullname = $response_staff['response'][0]['full_name'];
                                }

                                if($username !== $response_staff['response'][0]['username']){
                                    $response = json_decode(getData($db_prefix.'admin','WHERE username = "'.$username.'"'),true);
                                    if($response['status'] == true){
                                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Username already exits.', 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                if($email_address !== $response_staff['response'][0]['email']){
                                    $response = json_decode(getData($db_prefix.'admin','WHERE email = "'.$email_address.'"'),true);
                                    if($response['status'] == true){
                                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Email Address already exits.', 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                if($password == ""){
                                    $password = $response_staff['response'][0]['password'];
                                    $temp_password = '--';
                                }else{
                                    $password = password_hash($password, PASSWORD_BCRYPT);
                                    $temp_password = '--';
                                }

                                $columns = ['full_name', 'username', 'email', 'password', 'temp_password', 'updated_date'];
                                $values = [$fullname, $username, $email_address, $password, $temp_password, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "a_id = '".$response_staff['response'][0]['a_id']."'"; 
                                
                                updateData($db_prefix.'admin', $columns, $values, $condition);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff Profile Updated', 'message' => 'Staff profile information has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.', 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-permissions"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'view_permission_list', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $show_limit = escape_string($_POST['show_limit'] ?? 5);
                    $a_id = escape_string($_POST['a_id'] ?? '');

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_staff = json_decode(getData($db_prefix.'admin','WHERE a_id = "'.$a_id.'" AND id NOT IN ("'.$global_user_response['response'][0]['id'].'") AND role = "staff"'),true);
                    if($response_staff['status'] == true){
                        if($global_user_response['response'][0]['a_id'] == $a_id){
                            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => "You can't edit your info" , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => "Invalid Staff ID" , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
                    $brandScopeSql = '';
                    if ($managedBrandIds !== null) {
                        if (empty($managedBrandIds)) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'No managed brands available.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $quotedBrands = array_map(static fn($id) => '"' . escape_string($id) . '"', $managedBrandIds);
                        $brandScopeSql = 'brand_id IN (' . implode(',', $quotedBrands) . ') AND ';
                    }

                    $response_result = json_decode(getData($db_prefix.'permission','WHERE '.$brandScopeSql.$where_sql.' a_id = "'.$response_staff['response'][0]['a_id'].'" ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$row['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                $response[] = [
                                    "id"   => $row['id'],
                                    "identify_name"   => $response_brand['response'][0]['identify_name'],
                                    "brandname"   => $response_brand['response'][0]['name'],
                                    "status"     => $row['status'],
                                    "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                    "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                ];
                            }
                        }

                        $count_data = json_decode(getData($db_prefix.'permission','WHERE '.$brandScopeSql.' a_id = "'.$response_staff['response'][0]['a_id'].'"'),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-permission-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'permission','WHERE id = "'.$itemID.'"'),true);
                            if($response_brand['status'] == true){
                                if($managedBrandIds !== null && !in_array((string)$response_brand['response'][0]['brand_id'], $managedBrandIds, true)){
                                    continue;
                                }
                                if($response_brand['response'][0]['a_id'] == $global_user_response['response'][0]['a_id']){

                                }else{
                                    $response_admin = json_decode(getData($db_prefix.'admin','WHERE role = "admin" AND a_id = "'.$response_brand['response'][0]['a_id'].'" '),true);
                                    if($response_admin['status'] == true){

                                    }else{
                                        if($actionID == "deleted"){
                                            if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'delete_permission_of', $global_user_response['response'][0]['role'])) {
                                                $condition = "id = '".$itemID."'"; 
                                                
                                                deleteData($db_prefix.'permission', $condition);
                                            }
                                        }

                                        if($actionID == "activated"){
                                            if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit_permission', $global_user_response['response'][0]['role'])) {
                                                $columns = ['status', 'updated_date'];
                                                $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                                $condition = "id = '".$itemID."'"; 
                                                
                                                updateData($db_prefix.'permission', $columns, $values, $condition);
                                            }
                                        }

                                        if($actionID == "suspended"){
                                            if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit_permission', $global_user_response['response'][0]['role'])) {
                                                $columns = ['status', 'updated_date'];
                                                $values = ['suspend', getCurrentDatetime('Y-m-d H:i:s')];
                                                $condition = "id = '".$itemID."'"; 
                                                
                                                updateData($db_prefix.'permission', $columns, $values, $condition);
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff Permissions '.$actionID, 'message' => 'The selected staff permissions have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No Staff selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-permission-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'delete_permission_of', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
                    $response_permision = json_decode(getData($db_prefix.'permission','WHERE id = "'.$ItemID.'"'),true);
                    if($response_permision['status'] == true){
                        if ($managedBrandIds !== null && !in_array((string)$response_permision['response'][0]['brand_id'], $managedBrandIds, true)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have permission to manage this brand.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$response_permision['response'][0]['a_id'].'" '),true);
                        if($response_staff['status'] == true){
                            if($response_staff['response'][0]['id'] == $global_user_response['response'][0]['id']){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'You cannot delete your own permission.' , 'csrf_token' => $new_csrf_token]);
                            }else{
                                $condition = "id = '".$ItemID."'"; 
                                
                                deleteData($db_prefix.'permission', $condition);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Staff Permission Deleted', 'message' => 'The staff member permission have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                            }
                        }else {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No Staff selected.' , 'csrf_token' => $new_csrf_token]);
                        }
                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Permission ID' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-brand-add"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'assign_brand_to', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $staffID = escape_string($_POST['staff_id'] ?? '');
                    $brands =  $_POST['brands'] ?? [];

                    $count_brand = 0;

                    foreach ($brands as $count) {
                            $count_brand = $count_brand+1;
                    }

                    if($count_brand == 0){
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'You need to allow minimum 1 brand to create a permission', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$staffID.'"'),true);
                    if($response_staff['status'] == true){
                        if($global_user_response['response'][0]['a_id'] == $staffID){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Edit Staff Failed', 'message' => 'You are not allowed to edit your own permissions.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!ppAuditCanManageStaff($global_user_response['response'][0], $db_prefix, $staffID)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this staff member.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);

                        foreach ($brands as $brandid) {
                            $brandid = escape_string((string)$brandid);
                            if ($brandid === '') continue;
                            if ($managedBrandIds !== null && !in_array($brandid, $managedBrandIds, true)) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You can only assign brands that you manage.' , 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $response_brand = json_decode(getData($db_prefix . 'brands', ' WHERE brand_id = "'.$brandid.'"'), true);
                            if ($response_brand['status'] == true) {
                                foreach ($response_brand['response'] as $row) {
                                    $response_permission = json_decode(getData($db_prefix . 'permission', ' WHERE a_id = "'.$response_staff['response'][0]['a_id'].'" AND brand_id = "'.$row['brand_id'].'"'), true);
                                    
                                    if($response_permission['status'] == true){

                                    }else{

                                        $seedPerms = json_encode(pp_clamp_permissions_for_brand(permissionSchema(), $global_user_response['response'][0], $db_prefix, $brandid));
                                        $columns = ['brand_id', 'a_id', 'permission', 'created_date', 'updated_date'];
                                        $values = [$brandid, $response_staff['response'][0]['a_id'], $seedPerms, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        insertData($db_prefix.'permission', $columns, $values);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brand Assigned Successfully', 'message' => 'The brand has been successfully assigned to the staff member.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "staff-update-permission"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'staff_management', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'staff', 'edit_permission', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $permission_id = escape_string($_POST['staff_id'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');

                    $schema = permissionSchema();

                    $inputPermissions = json_decode($_POST['permissions_json'] ?? '{}', true);

                    $newPermissions = [
                        'resources' => [],
                        'pages' => []
                    ];

                    foreach ($schema['resources'] as $module => $actions) {
                        foreach ($actions as $action => $_) {
                            $newPermissions['resources'][$module][$action] =
                                !empty($inputPermissions['resources'][$module][$action]);
                        }
                    }

                    foreach ($schema['pages'] as $page => $_) {
                        $newPermissions['pages'][$page] =
                            !empty($inputPermissions['pages'][$page]);
                    }

                    $managedBrandIds = pp_caller_managed_brand_ids($global_user_response['response'][0], $db_prefix);
                    $response = json_decode(getData($db_prefix.'permission','WHERE id = "'.$permission_id.'"'),true);
                    if($response['status'] == true){
                        $newPermissions = pp_clamp_permissions_for_brand($newPermissions, $global_user_response['response'][0], $db_prefix, (string)$response['response'][0]['brand_id']);
                    }
                    $permission_json = json_encode($newPermissions);
                    if($response['status'] == true){
                        if ($managedBrandIds !== null && !in_array((string)$response['response'][0]['brand_id'], $managedBrandIds, true)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have permission to edit staff permissions for this brand.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $response_staff = json_decode(getData($db_prefix.'admin','WHERE role = "staff" AND a_id = "'.$response['response'][0]['a_id'].'"'),true);
                        if($response_staff['status'] == true){
                            if($global_user_response['response'][0]['a_id'] == $response['response'][0]['a_id']){
                                echo ppAdminAuditJson(['status' => "false", 'title' => 'Edit Staff Failed', 'message' => 'You are not allowed to edit your own permissions.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            $columns = ['permission', 'updated_date', 'status'];
                            $values = [$permission_json, getCurrentDatetime('Y-m-d H:i:s'), $status];

                            $condition = "id = '".$permission_id."'"; 
                            
                            updateData($db_prefix.'permission', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Permissions Updated', 'message' => 'The staff brand permissions has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);                            
                        }
                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "create-new-brand"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brand_name = escape_string($_POST['brand-name'] ?? '');

                    if($brand_name == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'brands','WHERE identify_name = "'.$brand_name.'"'),true);
                        if($response['status'] == false){
                            $brand_id = generateItemID();

                            $nowDt = getCurrentDatetime('Y-m-d H:i:s');
                            $columns = ['brand_id', 'identify_name', 'name', 'logo', 'favicon', 'created_date', 'updated_date'];
                            $values = [$brand_id, $brand_name, $brand_name, '--', '--', $nowDt, $nowDt];

                            insertData($db_prefix.'brands', $columns, $values);

                            $creatorAid = $global_user_response['response'][0]['a_id'];
                            $columns = ['brand_id', 'a_id', 'permission', 'created_date', 'updated_date'];
                            $values = [$brand_id, $creatorAid, json_encode(pp_clamp_staff_permissions(permissionSchema(), json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true), $global_user_response['response'][0]['role'] ?? 'staff')), $nowDt, $nowDt];

                            insertData($db_prefix.'permission', $columns, $values);

                            $columns = ['brand_id', 'code', 'symbol', 'rate', 'created_date', 'updated_date'];
                            $values = [$brand_id, 'BDT', '৳', '1', $nowDt, $nowDt];

                            insertData($db_prefix.'currency', $columns, $values);

                            set_env('checkout_expiry_time', '15', $brand_id);
                            set_env('sms_data_validity', '1', $brand_id);

                            // Grant all existing admin accounts access to the new brand
                            $response_admin = json_decode(getData($db_prefix.'admin','WHERE role = "admin"'),true);
                            foreach(($response_admin['response'] ?? []) as $admins){
                                if ((string)($admins['a_id'] ?? '') === (string)$creatorAid) {
                                    continue;
                                }
                                $columns = ['brand_id', 'a_id', 'permission', 'created_date', 'updated_date'];
                                $values = [$brand_id, $admins['a_id'], json_encode(permissionSchema()), $nowDt, $nowDt];

                                insertData($db_prefix.'permission', $columns, $values);
                            }

                            setsCookie('pp_brand', $brand_id);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brand Created', 'message' => 'The brand has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Brand', 'message' => 'A brand with this name already exists. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "all-brand-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( identify_name LIKE '%$search_input%' OR name LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $ppCallerBrands = ppAuditCallerBrandIds($global_user_response['response'][0], $db_prefix);
                    if ($ppCallerBrands !== null) {
                        $ppBrandIn = $ppCallerBrands === [] ? '""' : '"'.implode('","', array_map('escape_string', $ppCallerBrands)).'"';
                        $sql_query .= ' AND brand_id IN ('.$ppBrandIn.')';
                    }
                    $response_result = json_decode(getData($db_prefix.'brands',' WHERE '.$where_sql.' identify_name NOT IN ("") '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $isPrimary = ((int)$row['id'] === 1);
                            $isActive  = ((string)$row['brand_id'] === (string)$global_response_brand['response'][0]['brand_id']);
                            $deleteable = ($isPrimary || $isActive) ? 'false' : 'true';

                            $response[] = [
                                "id"            => $row['brand_id'],
                                "deleteable"    => $deleteable,
                                "is_primary"    => $isPrimary,
                                "is_active"     => $isActive,
                                "identify_name" => $row['identify_name'],
                                "name"          => $row['name'],
                                "created_date"  => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"  => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'brands',' WHERE '.$where_sql.' identify_name NOT IN ("") '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "brand-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$itemID.'"'),true);
                            if($response_brand['status'] == true && ppAuditCanAdminBrand($global_user_response['response'][0], $db_prefix, $itemID, 'brands', 'delete')){
                                if($actionID == "deleted"){
                                    if($response_brand['response'][0]['id'] == 1 || $response_brand['response'][0]['brand_id'] == $global_response_brand['response'][0]['brand_id']){

                                    }else{
                                        if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', 'delete', $global_user_response['response'][0]['role'])) {
                                        
                                            $condition = "brand_id = '".$itemID."'"; 
                                            
                                            deleteData($db_prefix.'brands', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'api', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'currency', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'customer', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'env', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'faq', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'gateways', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'gateways_parameter', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'invoice', $condition);

                                            $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                            
                                            deleteData($db_prefix.'invoice_items', $condition);

                                            $delBid = $response_brand['response'][0]['brand_id'];
                                            $response_payment_link_filed = json_decode(getData($db_prefix.'payment_link','WHERE brand_id = "'.$delBid.'"'),true);
                                            foreach(($response_payment_link_filed['response'] ?? []) as $row_paymentfiled){
                                                $condition = "paymentLinkID = '".$row_paymentfiled['ref']."'";
                                                deleteData($db_prefix.'payment_link_field', $condition);
                                            }

                                            foreach (['payment_link', 'permission', 'transaction', 'webhook_log', 'brand_domain', 'companion_review_devices', 'notification_meta', 'payment_push_events', 'payment_push_devices'] as $delTbl) {
                                                @deleteData($db_prefix.$delTbl, "brand_id = '".$delBid."'");
                                            }
                                            @deleteData($db_prefix.'env', "option_name LIKE '%".$delBid."%'");
                                        }
                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brands '.$actionID, 'message' => 'The selected brands have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No brands selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "brand-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$ItemID.'" '),true);
                    if($response_brand['status'] == true && !ppAuditCanAdminBrand($global_user_response['response'][0], $db_prefix, $ItemID, 'brands', 'delete')){
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this brand.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if($response_brand['status'] == true){
                        if($response_brand['response'][0]['id'] == 1 || $response_brand['response'][0]['brand_id'] == $global_response_brand['response'][0]['brand_id']){
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }else{
                            if($response_brand['response'][0]['id'] == 1 || $response_brand['response'][0]['brand_id'] == $global_response_brand['response'][0]['brand_id']){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                            }else{
                                $condition = "brand_id = '".$ItemID."'"; 
                                
                                deleteData($db_prefix.'brands', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'api', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'currency', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'customer', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'env', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'faq', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'gateways', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'gateways_parameter', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'invoice', $condition);

                                $condition = "brand_id = '".$response_brand['response'][0]['brand_id']."'"; 
                                
                                deleteData($db_prefix.'invoice_items', $condition);

                                $delBid = $response_brand['response'][0]['brand_id'];
                                $response_payment_link_filed = json_decode(getData($db_prefix.'payment_link','WHERE brand_id = "'.$delBid.'"'),true);
                                foreach(($response_payment_link_filed['response'] ?? []) as $row_paymentfiled){
                                    $condition = "paymentLinkID = '".$row_paymentfiled['ref']."'";
                                    deleteData($db_prefix.'payment_link_field', $condition);
                                }

                                foreach (['payment_link', 'permission', 'transaction', 'webhook_log', 'brand_domain', 'companion_review_devices', 'notification_meta', 'payment_push_events', 'payment_push_devices'] as $delTbl) {
                                    @deleteData($db_prefix.$delTbl, "brand_id = '".$delBid."'");
                                }
                                @deleteData($db_prefix.'env', "option_name LIKE '%".$delBid."%'");

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brands Deleted', 'message' => 'The selected brand have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "edit-brand"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brands', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brand_name = escape_string($_POST['brand-name'] ?? '');
                    $brand_id = escape_string($_POST['b_id'] ?? '');

                    if($brand_name == "" || $brand_id == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'brands','WHERE brand_id = "'.$brand_id.'"'),true);
                        if($response['status'] == true && !ppAuditCanAdminBrand($global_user_response['response'][0], $db_prefix, $brand_id, 'brands', 'edit')){
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this brand.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        if($response['status'] == true){
                            if($response['response'][0]['id'] == 1 || $response['response'][0]['brand_id'] == $global_response_brand['response'][0]['brand_id']){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            if($response['response'][0]['identify_name'] !== $brand_name){
                                $responseNameCheck = json_decode(getData($db_prefix.'brands','WHERE identify_name = "'.$brand_name.'"'),true);
                                if($responseNameCheck['status'] == true){
                                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Brand', 'message' => 'A brand with this name already exists. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                            }

                            $columns = ['identify_name', 'updated_date'];
                            $values = [$brand_name, getCurrentDatetime('Y-m-d H:i:s')];
                            $condition = "brand_id = '".$brand_id."'"; 
                            
                            updateData($db_prefix.'brands', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brand Updated', 'message' => 'The brand has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid brand id' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "all-domain-list"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [$brandDomainScope];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= "AND ( domain LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($brandDomainTable,' WHERE '.$where_sql.' status NOT IN ("") '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $response[] = [
                                "id"   => $row['id'],
                                "domain"   => $row['domain'],
                                "status"   => $row['status'],
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($brandDomainTable,' WHERE '.$where_sql.' status NOT IN ("") '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "domains-info-byID"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($brandDomainTable, 'WHERE id = :id AND brand_id = :brand', '* FROM', [':id' => $ItemID, ':brand' => $domainBrand]),true);
                    if($response_brand['status'] == true){
                        echo json_encode(['status' => 'true', 'domain' => $response_brand['response'][0]['domain'], 'istatus' => $response_brand['response'][0]['status'], 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "create-domains"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'whitelist', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $domain_name = escape_string($_POST['domain_name'] ?? '');
                    $domain_status = escape_string($_POST['domain_status'] ?? '');

                    if($domain_name == "" || $domain_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $domain_name = getDomainValue($domain_name);

                        if ($domain_name === false) {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Domain', 'message' => 'Please enter a valid domain or domain URL.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            $response = json_decode(getData($brandDomainTable, 'WHERE domain = :domain AND brand_id = :brand', '* FROM', [':domain' => $domain_name, ':brand' => $domainBrand]),true);
                            if($response['status'] == false){
                                $columns = ['brand_id', 'domain', 'status', 'created_date', 'updated_date'];
                                $values = [$domainBrand, $domain_name, $domain_status, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                insertData($brandDomainTable, $columns, $values);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Domain Whitelisted', 'message' => 'The domain has been whitelisted successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Domain', 'message' => 'A domain with this name already exists. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "domains-edit"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $domain_id = escape_string($_POST['domain_id'] ?? '');
                    $domain_name = escape_string($_POST['domain_name'] ?? '');
                    $domain_status = escape_string($_POST['domain_status'] ?? '');

                    if($domain_id == "" || $domain_name == "" || $domain_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $domain_name = getDomainValue($domain_name);

                        if ($domain_name === false) {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Domain', 'message' => 'Please enter a valid domain or domain URL.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            $response = json_decode(getData($brandDomainTable, 'WHERE id = :id AND brand_id = :brand', '* FROM', [':id' => $domain_id, ':brand' => $domainBrand]),true);
                            if($response['status'] == false){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                            }else{
                                $response = json_decode(getData($brandDomainTable, 'WHERE domain = :domain AND brand_id = :brand', '* FROM', [':domain' => $domain_name, ':brand' => $domainBrand]),true);
                                if($response['status'] == true){
                                    if($response['response'][0]['id'] == $domain_id){

                                    }else{
                                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Domain', 'message' => 'A domain with this name already exists. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                $columns = ['domain', 'status', 'updated_date'];
                                $values = [$domain_name, $domain_status, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "id = ".(int) $domain_id.' AND '.$brandDomainScope; 
                                
                                updateData($brandDomainTable, $columns, $values, $condition);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Domain Updated', 'message' => 'The domain has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                            }
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "domains-delete"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($brandDomainTable, 'WHERE id = :id AND brand_id = :brand', '* FROM', [':id' => $ItemID, ':brand' => $domainBrand]),true);
                    if($response_brand['status'] == true){
                        $condition = "id = ".(int) $ItemID.' AND '.$brandDomainScope; 
                        
                        deleteData($brandDomainTable, $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Domain Deleted', 'message' => 'The selected domain have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "domain-bulk-action"){
                if($global_user_login == true){
                    $domainDb = connectDatabase();
                    $domainBrand = (string) ($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($domainBrand === '') {
                        echo json_encode(['status' => 'false', 'message' => 'Select a brand before managing domains.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $brandDomainTable = ppBrandDomainTable($domainDb, $db_prefix);
                    $brandDomainScope = 'brand_id = '.$domainDb->quote($domainBrand);

                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($brandDomainTable, 'WHERE id = :id AND brand_id = :brand', '* FROM', [':id' => $itemID, ':brand' => $domainBrand]),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "id = ".(int) $itemID.' AND '.$brandDomainScope; 
                                        
                                        deleteData($brandDomainTable, $condition);

                                    }
                                }
                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = ".(int) $itemID.' AND '.$brandDomainScope; 
                                        
                                        updateData($brandDomainTable, $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactive"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'domains', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = ".(int) $itemID.' AND '.$brandDomainScope; 
                                        
                                        updateData($brandDomainTable, $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Domains '.$actionID, 'message' => 'The selected domains have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No domains selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "cron-job-command-generate"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_cron', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $cron_command = bin2hex(random_bytes(32)); 

                    set_env('cron-job', $cron_command);

                    echo json_encode(['status' => 'true', 'title' => 'Cron Command Generated', 'message' => 'Your cron command has been updated. You can now copy it or use it immediately.', 'cron_command' => $cron_command, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "cron-dashboard-warning-toggle"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])
                        || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_cron', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $enabled = (isset($_POST['enabled']) && ($_POST['enabled'] === '1' || $_POST['enabled'] === 'enabled' || $_POST['enabled'] === 'true'));
                    set_env('cron-dashboard-warning', $enabled ? 'enabled' : 'disabled');

                    echo json_encode([
                        'status'     => 'true',
                        'enabled'    => $enabled,
                        'title'      => $enabled ? 'Dashboard Warning Enabled' : 'Dashboard Warning Disabled',
                        'message'    => $enabled ? 'Dashboard will alert you if the cron job stops running.' : 'Cron warning banner is now hidden from Dashboard.',
                        'csrf_token' => $new_csrf_token
                    ]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "dashboard-transaction-statistics"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'dashboard', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $date  = escape_string($_POST['date'] ?? 'this_year');
                    $start = escape_string($_POST['start'] ?? '');
                    $end   = escape_string($_POST['end'] ?? '');

                    $labels = [];
                    $keys   = [];

                    
                    if ($start || $end) {

                        
                        if (!$start) $start = $end;
                        if (!$end) $end = $start;

                        $start_ts = strtotime($start);
                        $end_ts   = strtotime($end);

                        
                        for ($ts = $start_ts; $ts <= $end_ts; $ts = strtotime('+1 day', $ts)) {
                            $labels[] = date('d M', $ts);       
                            $keys[]   = date('Y-m-d', $ts);     
                        }

                    } else {

                        
                        switch ($date) {
                            case 'today':
                                for ($i = 6; $i >= 0; $i--) {
                                    $labels[] = date('h A', strtotime("-$i hour"));
                                    $keys[]   = date('Y-m-d H', strtotime("-$i hour"));
                                }
                                break;

                            case 'yesterday':
                                for ($i = 0; $i < 7; $i++) {
                                    $labels[] = date('h A', strtotime("yesterday +$i hour"));
                                    $keys[]   = date('Y-m-d H', strtotime("yesterday +$i hour"));
                                }
                                break;

                            case 'this_week':
                            case 'last_week':
                                $start = ($date === 'this_week') ? strtotime('monday this week') : strtotime('monday last week');
                                for ($i = 0; $i < 7; $i++) {
                                    $labels[] = date('D', strtotime("+$i day", $start));
                                    $keys[]   = date('Y-m-d', strtotime("+$i day", $start));
                                }
                                break;

                            case 'this_month':
                            case 'last_month':
                                $start = ($date === 'this_month') ? strtotime(date('Y-m-01')) : strtotime('first day of last month');
                                $days = date('t', $start);
                                for ($i = 0; $i < $days; $i++) {
                                    $labels[] = date('d', strtotime("+$i day", $start));
                                    $keys[]   = date('Y-m-d', strtotime("+$i day", $start));
                                }
                                break;

                            case 'previous_year':
                                for ($i = 11; $i >= 0; $i--) {
                                    $labels[] = date('M', strtotime("-$i month", strtotime('first day of january last year')));
                                    $keys[]   = date('Y-m', strtotime("-$i month", strtotime('first day of january last year')));
                                }
                                break;

                            case 'this_year':
                            default:
                                for ($i = 11; $i >= 0; $i--) {
                                    $labels[] = date('M', strtotime("-$i month"));
                                    $keys[]   = date('Y-m', strtotime("-$i month"));
                                }
                                break;
                        }

                    }

                    
                    $total    = array_fill(0, count($keys), 0);
                    $complete = array_fill(0, count($keys), 0);
                    $pending  = array_fill(0, count($keys), 0);

                    $keyMap = array_flip($keys);

                    
                    $response_transaction = json_decode(getData($db_prefix.'transaction',' WHERE brand_id = "'.$global_response_brand['response'][0]['brand_id'].'" AND status NOT IN ("initiated")'), true);

                    foreach ($response_transaction['response'] as $row) {

                        if ($start || $end) {
                            
                            $trxKey = date('Y-m-d', strtotime($row['created_date']));
                        } elseif (in_array($date, ['today','yesterday'])) {
                            $trxKey = date('Y-m-d H', strtotime($row['created_date']));
                        } elseif (in_array($date, ['this_week','last_week','this_month','last_month'])) {
                            $trxKey = date('Y-m-d', strtotime($row['created_date']));
                        } else {
                            $trxKey = date('Y-m', strtotime($row['created_date']));
                        }

                        if (isset($keyMap[$trxKey])) {
                            $i = $keyMap[$trxKey];
                            $total[$i]++;

                            if ($row['status'] === 'completed') $complete[$i]++;
                            if ($row['status'] === 'pending')   $pending[$i]++;
                        }
                    }

                    echo json_encode([
                        'status'   => 'true',
                        'labels'   => $labels,
                        'total'    => $total,
                        'complete' => $complete,
                        'pending'  => $pending,
                        'csrf_token' => $new_csrf_token
                    ]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "dashboard-gateway-statistics"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'dashboard', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $date = escape_string($_POST['date'] ?? 'this_year');
                    $start = escape_string($_POST['start'] ?? '');
                    $end   = escape_string($_POST['end'] ?? '');

                    $labels = [];
                    $keys   = [];

                    $isCustomRange = (!empty($start) && !empty($end));

                    if ($isCustomRange) {

                        $startTs = strtotime($start);
                        $endTs   = strtotime($end);

                        
                        if ($startTs > $endTs) {
                            [$startTs, $endTs] = [$endTs, $startTs];
                        }

                        $labels = [];
                        $keys   = [];

                        while ($startTs <= $endTs) {
                            $labels[] = date('d M', $startTs);   
                            $keys[]   = date('Y-m-d', $startTs); 
                            $startTs = strtotime('+1 day', $startTs);
                        }

                    } else {
                        switch ($date) {

                            case 'today':
                                for ($i = 6; $i >= 0; $i--) {
                                    $labels[] = date('h A', strtotime("-$i hour"));
                                    $keys[]   = date('Y-m-d H', strtotime("-$i hour"));
                                }
                                break;

                            case 'yesterday':
                                for ($i = 0; $i < 7; $i++) {
                                    $labels[] = date('h A', strtotime("yesterday +$i hour"));
                                    $keys[]   = date('Y-m-d H', strtotime("yesterday +$i hour"));
                                }
                                break;

                            case 'this_week':
                            case 'last_week':
                                $start = ($date === 'this_week') ? strtotime('monday this week') : strtotime('monday last week');
                                for ($i = 0; $i < 7; $i++) {
                                    $labels[] = date('D', strtotime("+$i day", $start));
                                    $keys[]   = date('Y-m-d', strtotime("+$i day", $start));
                                }
                                break;

                            case 'this_month':
                            case 'last_month':
                                $start = ($date === 'this_month') ? strtotime(date('Y-m-01')) : strtotime('first day of last month');
                                $days = date('t', $start);
                                for ($i = 0; $i < $days; $i++) {
                                    $labels[] = date('d', strtotime("+$i day", $start));
                                    $keys[]   = date('Y-m-d', strtotime("+$i day", $start));
                                }
                                break;

                            case 'previous_year':
                                for ($i = 11; $i >= 0; $i--) {
                                    $labels[] = date('M', strtotime("-$i month", strtotime('first day of january last year')));
                                    $keys[]   = date('Y-m', strtotime("-$i month", strtotime('first day of january last year')));
                                }
                                break;

                            case 'this_year':
                            default:
                                for ($i = 6; $i >= 0; $i--) {
                                    $labels[] = date('M', strtotime("-$i month"));
                                    $keys[]   = date('Y-m', strtotime("-$i month"));
                                }
                                break;
                        }
                    }

                    $keyMap = array_flip($keys);

                    
                    $gatewayData = []; 
                    $gatewayLabels = []; 

                    
                    $response_transaction = json_decode(getData($db_prefix.'transaction',' WHERE brand_id = "'.$global_response_brand['response'][0]['brand_id'].'" AND status ="completed"'), true);

                    foreach($response_transaction['response'] as $row){

                        
                        if ($isCustomRange) {
                            $trxKey = date('Y-m-d', strtotime($row['created_date']));
                        }
                        elseif (in_array($date, ['today','yesterday'])) {
                            $trxKey = date('Y-m-d H', strtotime($row['created_date']));
                        }
                        elseif (in_array($date, ['this_week','last_week','this_month','last_month'])) {
                            $trxKey = date('Y-m-d', strtotime($row['created_date']));
                        }
                        else {
                            $trxKey = date('Y-m', strtotime($row['created_date']));
                        }

                        if (!isset($keyMap[$trxKey])) continue;
                        $i = $keyMap[$trxKey];

                        
                        $gateway_id = $row['gateway_id'];
                        if (!isset($gatewayLabels[$gateway_id])) {
                            $resGateway = json_decode(getData($db_prefix.'gateways', ' WHERE brand_id = "'.$global_response_brand['response'][0]['brand_id'].'"  AND gateway_id = "'.$gateway_id.'" LIMIT 1'), true);
                            $gatewayName = "Unknown"; 
                            $gatewayColor = '#d3d3d3'; 
                            if ($resGateway['status'] && isset($resGateway['response'][0]['name']) && !empty($resGateway['response'][0]['name'])) {
                                $gatewayRow = $resGateway['response'][0];
                                if (!empty($gatewayRow['name'])) {
                                    $gatewayName = $gatewayRow['name'];
                                }
                                if (!empty($gatewayRow['primary_color'])) {
                                    $gatewayColor = $gatewayRow['primary_color']; 
                                }
                            }

                            $gatewayLabels[$gateway_id] = $gatewayName;
                            $gatewayColors[$gatewayName] = $gatewayColor;
                            $gatewayData[$gatewayName] = array_fill(0, count($keys), 0);
                        }

                        $gatewayData[$gatewayLabels[$gateway_id]][$i]++;
                    }

                    if(empty($gatewayData)) {
                        $gatewayData['No Data'] = [1]; 
                        $gatewayLabels = ['No Data'];
                        $gatewayColors['No Data'] = '#f0f0f0'; 
                    }

                    echo json_encode([ 'status' => 'true', 'labels' => $labels, 'keys' => $keys, 'gateway_labels' => array_values($gatewayLabels), 'data' => $gatewayData, 'colors' => array_values($gatewayColors), 'csrf_token' => $new_csrf_token ]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if ($action === 'reports') {
                if (!$global_user_login || !canAccessPage(
                    json_decode($global_response_permission['response'][0]['permission'], true),
                    'reports',
                    $global_user_response['response'][0]['role']
                )) {
                    echo json_encode(['status' => 'false', 'message' => 'You do not have access to reports.', 'csrf_token' => $new_csrf_token]);
                    exit;
                }

                $today = new DateTimeImmutable('today');
                $period = $_POST['date'] ?? 'this_year';
                $rawStart = $_POST['start'] ?? '';
                $rawEnd = $_POST['end'] ?? '';
                $parseDate = static function ($value) {
                    if (!is_string($value) || $value === '' || strpos($value, chr(0)) !== false) {
                        return null;
                    }
                    foreach (['Y-m-d', 'm/d/Y'] as $format) {
                        $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
                        if ($date && $date->format($format) === $value && (int)$date->format('Y') >= 1000) {
                            return $date;
                        }
                    }
                    return null;
                };

                if ($period === 'custom' || $rawStart !== '' || $rawEnd !== '') {
                    $start = $parseDate($rawStart);
                    $end = $parseDate($rawEnd);
                    if (($rawStart !== '' && !$start) || ($rawEnd !== '' && !$end) || (!$start && !$end)
                        || ($start && $start > ($end ?? $today))) {
                        echo json_encode(['status' => 'false', 'message' => 'Enter a valid date range with the end on or after the start.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }
                    $start = $start ?? $end;
                    $end = $end ?? $today;
                    $days = $start->diff($end)->days + 1;
                    $previousStart = $start->modify("-$days days");
                    $previousEnd = $start->modify('-1 day');
                } else {
                    switch ($period) {
                        case 'today':
                        case 'yesterday':
                            $start = $period === 'today' ? $today : $today->modify('-1 day');
                            $end = $start;
                            $previousStart = $previousEnd = $start->modify('-1 day');
                            break;
                        case 'this_week':
                        case 'last_week':
                            $start = $today->modify($period === 'this_week' ? 'monday this week' : 'monday last week');
                            $end = $start->modify('+6 days');
                            $previousStart = $start->modify('-7 days');
                            $previousEnd = $start->modify('-1 day');
                            break;
                        case 'this_month':
                        case 'last_month':
                            $start = $today->modify($period === 'this_month' ? 'first day of this month' : 'first day of last month');
                            $end = $start->modify('last day of this month');
                            $previousStart = $start->modify('-1 month');
                            $previousEnd = $start->modify('-1 day');
                            break;
                        default:
                            $start = $today->modify('first day of january this year');
                            if ($period === 'previous_year') {
                                $start = $start->modify('-1 year');
                            }
                            $end = $start->modify('+1 year -1 day');
                            $previousStart = $start->modify('-1 year');
                            $previousEnd = $start->modify('-1 day');
                    }
                }

                $brand = $global_response_brand['response'][0];
                $currencyCode = $brand['currency_code'];
                $currencyRows = json_decode(getData($db_prefix.'currency', 'WHERE brand_id = ?', 'code, rate FROM', [$brand['brand_id']]), true);
                $currencyRates = array_column($currencyRows['response'], 'rate', 'code');
                $rangeWhere = "WHERE brand_id = ? AND status NOT IN ('initiated', 'expired') AND created_date >= ? AND DATE(created_date) <= ?";
                $rangeParams = static function ($from, $to) use ($brand) {
                    return [$brand['brand_id'], $from->format('Y-m-d'), $to->format('Y-m-d')];
                };

                $days = $start->diff($end)->days + 1;
                $grouping = $days <= 31 ? 'Daily' : ($days <= 731 ? 'Monthly' : 'Yearly');
                $bucketFormat = ['Daily' => 'Y-m-d', 'Monthly' => 'Y-m', 'Yearly' => 'Y'][$grouping];
                $bucketStart = ['Daily' => $start, 'Monthly' => $start->modify('first day of this month'), 'Yearly' => $start->setDate((int)$start->format('Y'), 1, 1)][$grouping];
                $bucketStep = ['Daily' => '+1 day', 'Monthly' => '+1 month', 'Yearly' => '+1 year'][$grouping];
                $buckets = [];
                for ($date = $bucketStart; $date <= $end; $date = $date->modify($bucketStep)) {
                    $buckets[$date->format($bucketFormat)] = ['period' => $date->format($bucketFormat), 'revenue' => '0', 'completed' => 0];
                }

                $transactions = json_decode(getData(
                    $db_prefix.'transaction', $rangeWhere, 'status, amount, currency, created_date FROM', $rangeParams($start, $end)
                ), true)['response'];
                $statuses = array_fill_keys(['completed', 'pending', 'refunded', 'canceled', 'failed', 'other'], 0);
                $revenue = '0';
                $missingRates = 0;
                foreach ($transactions as $transaction) {
                    $status = $transaction['status'];
                    $statuses[array_key_exists($status, $statuses) ? $status : 'other']++;
                    if ($status !== 'completed') {
                        continue;
                    }
                    $bucket = substr($transaction['created_date'], 0, strlen($bucketStart->format($bucketFormat)));
                    $buckets[$bucket]['completed']++;
                    $currency = $transaction['currency'];
                    $rate = $currency === $currencyCode ? '1' : ($currencyRates[$currency] ?? 0);
                    if (!is_numeric($rate) || $rate <= 0) {
                        $missingRates++;
                        continue;
                    }
                    $amount = money_mul($transaction['amount'], $rate);
                    $revenue = money_add($revenue, $amount);
                    $buckets[$bucket]['revenue'] = money_add($buckets[$bucket]['revenue'], $amount);
                }
                foreach ($buckets as &$bucket) {
                    $bucket['revenue'] = money_round($bucket['revenue'], 2);
                }
                unset($bucket);

                $total = count($transactions);
                $completed = $statuses['completed'];
                $priced = $completed - $missingRates;
                $comparison = json_decode(getData(
                    $db_prefix.'transaction', $rangeWhere, "COUNT(*) AS total, COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed FROM",
                    $rangeParams($previousStart, $previousEnd)
                ), true)['response'][0] ?? [];
                $previousTotal = (int)($comparison['total'] ?? 0);
                $successRate = $total ? money_div((string)($completed * 100), (string)$total, 2) : '0';
                $previousRate = $previousTotal ? money_div((string)((int)$comparison['completed'] * 100), (string)$previousTotal, 2) : '0';
                $difference = bccomp($successRate, $previousRate, 2);

                echo json_encode([
                    'status' => 'true',
                    'date_range' => $start->format('M d, Y').' – '.$end->format('M d, Y'),
                    'start_date' => $start->format('Y-m-d'),
                    'end_date' => $end->format('Y-m-d'),
                    'currency' => $currencyCode,
                    'revenue' => money_round($revenue, 2),
                    'completed' => $completed,
                    'total' => $total,
                    'success_rate' => money_round($successRate, 2),
                    'prev_success_rate' => money_round($previousRate, 2),
                    'previous_total' => $previousTotal,
                    'success_trend' => $difference > 0 ? 'up' : ($difference < 0 ? 'down' : 'same'),
                    'average' => $priced ? money_round(money_div($revenue, (string)$priced, 2), 2) : '0.00',
                    'missing_rates' => $missingRates,
                    'statuses' => $statuses,
                    'grouping' => $grouping,
                    'buckets' => array_values($buckets),
                    'csrf_token' => $new_csrf_token
                ]);
                exit;
            }

            if($action == "customer-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    $tabType = escape_string($_POST['tabType'] ?? '');

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($tabType !== "all") {
                        $where[] = "inserted_via = '{$tabType}'";
                    }

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( name LIKE '%$search_input%' OR email LIKE '%$search_input%' OR mobile LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'customer',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $response[] = [
                                "id"   => $row['ref'],
                                "name"   => $row['name'],
                                "email"   => $row['email'],
                                "mobile"   => $row['mobile'],
                                "status"   => $row['status'],
                                'suspend_reason' => ($row['suspend_reason'] == "--") ? '' : $row['suspend_reason'],
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'customer',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "customers-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $name = escape_string($_POST['name'] ?? '');
                    $email = escape_string($_POST['email'] ?? '');
                    $mobile = escape_string($_POST['mobile'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');
                    $suspend_reason = escape_string($_POST['suspend_reason'] ?? '');

                    if($name == "" || $email == "" || $mobile == "" || $status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if($status == "active" || $status == "suspend"){

                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if($suspend_reason == ""){
                            $suspend_reason == "--";
                        }

                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $response = json_decode(getData($db_prefix.'customer','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND email ="'.$email.'"'),true);
                            if($response['status'] == false){
                                $ref = generateItemID();

                                $columns = ['ref', 'brand_id', 'name', 'email', 'mobile', 'status', 'suspend_reason', 'created_date', 'updated_date'];
                                $values = [$ref, $global_response_brand['response'][0]['brand_id'], $name, $email, $mobile, $status, $suspend_reason, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                insertData($db_prefix.'customer', $columns, $values);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Customer Created', 'message' => 'The customer has been created successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Customer', 'message' => 'A customer with this email address already exists. Please choose a different email address.' , 'csrf_token' => $new_csrf_token]);
                            }
                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "customers-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'customer','WHERE ref = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'customer', $condition);

                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'customer', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "suspended"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['suspend', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'customer', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Customers '.$actionID, 'message' => 'The selected customers have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No customers selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "customers-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'customer','WHERE ref = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        $condition = "ref = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'customer', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Customer Deleted', 'message' => 'The selected customer have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "customers-info-byID"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'customer','WHERE ref = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        echo json_encode(['status' => 'true', 'name' => $response_brand['response'][0]['name'], 'email' => $response_brand['response'][0]['email'], 'mobile' => $response_brand['response'][0]['mobile'], 'istatus' => $response_brand['response'][0]['status'], 'suspend_reason' => ($response_brand['response'][0]['suspend_reason'] === "--") ? "" : $response_brand['response'][0]['suspend_reason'], 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "customers-edit"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'customers', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $customer_id = escape_string($_POST['customer_id'] ?? '');
                    $name = escape_string($_POST['name'] ?? '');
                    $email = escape_string($_POST['email'] ?? '');
                    $mobile = escape_string($_POST['mobile'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');
                    $suspend_reason = escape_string($_POST['suspend_reason'] ?? '');

                    if($suspend_reason == ""){
                        $suspend_reason = "--";
                    }

                    if($status == "active" || $status == "suspend"){

                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if($customer_id == "" || $name == "" || $email == "" || $mobile == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $response = json_decode(getData($db_prefix.'customer','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND ref ="'.$customer_id.'"'),true);
                            if($response['status'] == true){
                                if($response['response'][0]['email'] == $email){

                                }else{
                                    $responseCheck = json_decode(getData($db_prefix.'customer','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND email ="'.$email.'"'),true);
                                    if($responseCheck['status'] == false){
                                        
                                    }else{
                                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Customer', 'message' => 'A customer with this email address already exists. Please choose a different email address.' , 'csrf_token' => $new_csrf_token]);
                                        exit();
                                    }
                                }

                                $columns = ['name', 'email', 'mobile', 'status', 'suspend_reason', 'updated_date'];
                                $values = [$name, $email, $mobile, $status, $suspend_reason, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "ref = '".$customer_id."'"; 
                                
                                updateData($db_prefix.'customer', $columns, $values, $condition);

                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Customer Updated', 'message' => 'The customer has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Customer ID' , 'csrf_token' => $new_csrf_token]);
                            }
                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "invoice-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $where = ['brand_id = ?'];
                    $params = [$global_response_brand['response'][0]['brand_id']];
                    foreach (['tabType', 'filter_status'] as $field) {
                        $status = $_POST[$field] ?? '';
                        if (in_array($status, ['paid', 'unpaid', 'refunded', 'canceled'], true)) {
                            $where[] = 'status = ?';
                            $params[] = $status;
                        }
                    }
                    foreach (['filter_start' => '>=', 'filter_end' => '<='] as $field => $operator) {
                        $date = $_POST[$field] ?? '';
                        if (is_string($date) && dateformat($date, 'Y-m-d')) {
                            $where[] = "created_date $operator ?";
                            $params[] = $date.($field === 'filter_start' ? ' 00:00:00' : ' 23:59:59');
                        }
                    }
                    $search = is_string($_POST['search_input'] ?? null) ? trim($_POST['search_input']) : '';
                    if ($search !== '') {
                        $where[] = '(customer_info LIKE ? OR currency LIKE ? OR ref LIKE ?)';
                        array_push($params, "%$search%", "%$search%", "%$search%");
                    }
                    $show_limit = min(100, max(1, (int)($_POST['show_limit'] ?? 8) ?: 8));
                    $from = " FROM `{$db_prefix}invoice` WHERE ".implode(' AND ', $where);
                    try {
                        $invoiceDb = connectDatabase();
                        $count = $invoiceDb->prepare('SELECT COUNT(*)'.$from);
                        $count->execute($params);
                        $total_records = (int)$count->fetchColumn();
                        $total_pages = max(1, (int)ceil($total_records / $show_limit));
                        $page = min($total_pages, max(1, (int)($_POST['page'] ?? 1)));
                        $offset = ($page - 1) * $show_limit;
                        $list = $invoiceDb->prepare('SELECT *'.$from." ORDER BY id DESC LIMIT $show_limit OFFSET $offset");
                        $list->execute($params);
                        $invoiceRows = $list->fetchAll(PDO::FETCH_ASSOC);
                    } catch (PDOException $error) {
                        error_log('Invoice list: '.$error->getMessage());
                        echo json_encode(['status'=>'false','title'=>'Could not load invoices','message'=>'Please retry loading the invoice list.','csrf_token'=>$new_csrf_token]);
                        exit;
                    }
                    $response_result = ['status'=>!empty($invoiceRows),'response'=>$invoiceRows];
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $customer_info = json_decode($row['customer_info'], true);

                            $response_currency = json_decode(getData($db_prefix.'currency',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND code = "'.$row['currency'].'"'),true);

                            $total = "0";
                            $items_count = 0;

                            $response_items = json_decode(getData($db_prefix.'invoice_items', ' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND invoice_id = "'.$row['ref'].'"'), true);

                            if (!empty($response_items['response']) && is_array($response_items['response'])) {
                                foreach ($response_items['response'] as $items) {
                                    $items_count++;

                                    $item_cost = money_mul($items['amount'], $items['quantity']);

                                    $item_total_cost = money_sub($item_cost, $items['discount']);

                                    $vat_amount = money_div(money_mul($item_total_cost, $items['vat']), "100");

                                    $item_total_cost_with_vat = money_add($item_total_cost, $vat_amount);

                                    $total = money_add($total, $item_total_cost_with_vat);
                                }
                            }

                            $total = money_add($total, $row['shipping']);

                            $currency = $response_currency['response'][0]['symbol'] ?? '';

                            $response[] = [
                                "id"    => $row['ref'],
                                "c_id"   => $customer_info['id']     ?? 'N/A',
                                "name"   => $customer_info['name']   ?? 'Unknown',
                                "email"   => $customer_info['email']  ?? '',
                                "mobile"  => $customer_info['mobile'] ?? '',
                                "status"  => $row['status'],
                                "items"  => $items_count,
                                "amount"  => $currency.money_round($total, 2),
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "invoice-create"){
                $invoiceDb = connectDatabase();
                try {
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    $requestKey = $_POST['invoice_request_id'] ?? '';
                    if (!is_string($requestKey) || !preg_match('/^[a-f0-9]{32}$/D', $requestKey)) {
                        throw new InvalidArgumentException('Reload the invoice form before submitting.');
                    }
                    $requestFields = array_intersect_key($_POST, array_flip(['customers', 'currency', 'due_date', 'status', 'shipping', 'note', 'private-note-content', 'item-description', 'item-quantity', 'item-amount', 'item-discount', 'item-vat']));
                    ksort($requestFields);
                    $invoiceRequestTable = ppSecurityTable($invoiceDb, $db_prefix);
                    $requestScope = $global_response_brand['response'][0]['brand_id']."\0".$global_user_response['response'][0]['a_id'];
                    $invoiceDb->beginTransaction();
                    if (!ppClaimSecurityRequest($invoiceDb, $invoiceRequestTable, 'invoice', hash('sha256', $requestScope."\0".$requestKey), hash('sha256', serialize($requestFields)))) {
                        $invoiceDb->rollBack();
                        echo json_encode(['status' => 'true', 'title' => 'Invoice already created', 'message' => 'This invoice was saved by the original submission.', 'csrf_token' => $new_csrf_token]);
                        exit;
                    }

                    $customer = $_POST['customers'] ?? [];
                    $currency = escape_string($_POST['currency'] ?? '');
                    $due_date = escape_string($_POST['due_date'] ?? '');
                    $status = $_POST['status'] ?? '';
                    if (!in_array($status, ['unpaid','paid','refunded','canceled'], true)) {
                        throw new InvalidArgumentException('Select a valid invoice status.');
                    }
                    $shipping = escape_string($_POST['shipping'] ?? '');
                    $note = is_string($_POST['note'] ?? null) ? trim($_POST['note']) : '';
                    $private_note_content = ppSafeInvoiceNote($_POST['private-note-content'] ?? '');

                    $item_description = $_POST['item-description'] ?? [];
                    $item_quantity    = $_POST['item-quantity'] ?? [];
                    $item_amount      = $_POST['item-amount'] ?? [];
                    $item_discount    = $_POST['item-discount'] ?? [];
                    $item_vat         = $_POST['item-vat'] ?? [];

                    $item_description = (array) $item_description;
                    $item_quantity    = (array) $item_quantity;
                    $item_amount      = (array) $item_amount;
                    $item_discount    = (array) $item_discount;
                    $item_vat         = (array) $item_vat;

                    if (!$item_description) throw new InvalidArgumentException('Add at least one invoice item.');
                    if (!preg_match('/^\d{1,12}(?:\.\d{1,8})?$/D', (string)$shipping)) {
                        throw new InvalidArgumentException('Enter a valid shipping amount.');
                    }
                    foreach ($item_description as $i => $description) {
                        if (!is_string($description) || trim($description)==='' ||
                            !preg_match('/^[1-9]\d{0,8}$/D', (string)($item_quantity[$i] ?? ''))) {
                            throw new InvalidArgumentException('Each item needs a description and positive whole quantity.');
                        }
                        foreach ([$item_amount[$i] ?? '', $item_discount[$i] ?? '', $item_vat[$i] ?? ''] as $number) {
                            if (!is_scalar($number) || !preg_match('/^\d{1,12}(?:\.\d{1,8})?$/D', (string)$number)) {
                                throw new InvalidArgumentException('Enter valid item prices, discounts and VAT rates.');
                            }
                        }
                        if (bccomp((string)$item_discount[$i], bcmul((string)$item_amount[$i], (string)$item_quantity[$i], 8), 8)>0 ||
                            bccomp((string)$item_vat[$i], '100', 8)>0) {
                            throw new InvalidArgumentException('Check item discounts and VAT rates.');
                        }
                    }

                    if($note == ""){
                        $note = '--';
                    }
                    if($private_note_content == ""){
                        $private_note_content = '--';
                    }

                    if($due_date !== ""){
                        if (dateformat($due_date, 'Y-m-d')) {

                        } else {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid due date format', 'message' => 'Please select a valid due date.', 'csrf_token' => $new_csrf_token]);
                            if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                        }
                    }else{
                        $due_date = "--";
                    }

                    if($currency == "" || $status == "" || $shipping == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $insert_result = false;

                        $all_invoices = [];

                        foreach (array_unique(array_filter((array)$customer, 'is_string')) as $customer_id) {
                            if (!is_string($customer_id)) throw new InvalidArgumentException('Select a valid customer.');
                            $customer_id = escape_string($customer_id);
                            $response = json_decode(getData($db_prefix.'customer','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND ref ="'.$customer_id.'" OR brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND email ="'.$customer_id.'"'),true);
                            if($response['status'] != true) throw new InvalidArgumentException('A selected customer is unavailable.');
                            if($response['status'] == true){
                                $invoice_id = generateItemID(27, 27);

                                $customer_info = json_encode([
                                    'id' => $response['response'][0]['ref'],
                                    'name' => $response['response'][0]['name'],
                                    'email' => $response['response'][0]['email'],
                                    'mobile' => $response['response'][0]['mobile']
                                ]);

                                $invoice_items_array = [];

                                if (count($item_description) > 0) {
                                    for ($i = 0; $i < count($item_description); $i++) {
                                        $descriptions = trim($item_description[$i] ?? '');
                                        $quantities   = escape_string($item_quantity[$i] ?? '');
                                        $amounts      = escape_string($item_amount[$i] ?? '');
                                        $discounts    = escape_string($item_discount[$i] ?? '');
                                        $vats         = escape_string($item_vat[$i] ?? '');

                                        $columns = ['invoice_id', 'brand_id', 'description', 'amount', 'quantity', 'discount', 'vat', 'created_date', 'updated_date'];
                                        $values = [$invoice_id, $global_response_brand['response'][0]['brand_id'], $descriptions, money_sanitize($amounts), money_sanitize($quantities), money_sanitize($discounts), money_sanitize($vats), getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        if (!insertData($db_prefix.'invoice_items', $columns, $values)) throw new RuntimeException('Invoice write failed.');

                                        $invoice_items_array[] = [
                                            'description' => $descriptions,
                                            'amount'      => money_round($amounts),
                                            'quantity'    => money_round($quantities),
                                            'discount'    => money_round($discounts),
                                            'vat'         => money_round($vats)
                                        ];
                                    }

                                    $insert_result = true;
                                }else{
                                    echo ppAdminAuditJson(['status' => "false", 'title' => 'Add Item Required', 'message' => 'Please add at least 1 item to create an invoice.', 'csrf_token' => $new_csrf_token]);
                                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                                }

                                $columns = ['ref', 'brand_id', 'customer_info', 'currency', 'due_date', 'shipping', 'status', 'note', 'private_note', 'created_date', 'updated_date'];
                                $values = [$invoice_id, $global_response_brand['response'][0]['brand_id'], $customer_info, $currency, $due_date, money_sanitize($shipping), $status, $note, $private_note_content, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                if (!insertData($db_prefix.'invoice', $columns, $values)) throw new RuntimeException('Invoice write failed.');

                                $all_invoices['invoice_'.$invoice_id] = [
                                    'customer_info'  => $customer_info,
                                    'invoice_info'   => [
                                        'invoice_id'   => $invoice_id,
                                        'brand_id'     => $global_response_brand['response'][0]['brand_id'],
                                        'currency'     => $currency,
                                        'due_date'     => $due_date,
                                        'shipping'     => money_round($shipping),
                                        'status'       => $status,
                                        'note'         => $note,
                                        'private_note' => $private_note_content,
                                        'created_date' => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s') , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                        'updated_date' => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s') , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                    ],
                                    'invoice_items'  => $invoice_items_array
                                ];
                            }
                        }

                        if($insert_result == true){
                            if(!empty($all_invoices)){
                                $invoiceHook = ['invoices.created', $all_invoices];
                            }

                            $invoiceDb->commit();
                            if (isset($invoiceHook) && function_exists('do_action')) {
                                try { do_action(...$invoiceHook); }
                                catch (Throwable $error) { error_log('Invoice hook: '.$error->getMessage()); }
                            }
                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Invoice Created', 'message' => 'The invoice has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
                } catch (Throwable $error) {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                    error_log('Invoice request: '.$error->getMessage());
                    echo ppAdminAuditJson(['status'=>'false','title'=>'Invoice request failed','message'=>$error instanceof InvalidArgumentException ? $error->getMessage() : 'The invoice could not be saved. Please retry.','csrf_token'=>$new_csrf_token]);
                } finally {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                }
            }

            if($action == "invoice-edit"){
                $invoiceDb = connectDatabase();
                try {
                    $invoiceDb->beginTransaction();
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    $invoiceID = escape_string($_POST['invoiceID'] ?? '');
                    $currency = escape_string($_POST['currency'] ?? '');
                    $due_date = escape_string($_POST['due_date'] ?? '');
                    $status = $_POST['status'] ?? '';
                    if (!in_array($status, ['unpaid','paid','refunded','canceled'], true)) {
                        throw new InvalidArgumentException('Select a valid invoice status.');
                    }
                    $shipping = escape_string($_POST['shipping'] ?? '');
                    $note = is_string($_POST['note'] ?? null) ? trim($_POST['note']) : '';
                    $private_note_content = ppSafeInvoiceNote($_POST['private-note-content'] ?? '');
                    $deletedItems = explode(',', (string)($_POST['deleted_items'] ?? ''));

                    $item_description = $_POST['item-description'] ?? [];
                    $item_quantity    = $_POST['item-quantity'] ?? [];
                    $item_amount      = $_POST['item-amount'] ?? [];
                    $item_discount    = $_POST['item-discount'] ?? [];
                    $item_vat         = $_POST['item-vat'] ?? [];
                    $item_id         = $_POST['item-id'] ?? [];

                    $item_description = (array) $item_description;
                    $item_quantity    = (array) $item_quantity;
                    $item_amount      = (array) $item_amount;
                    $item_discount    = (array) $item_discount;
                    $item_vat         = (array) $item_vat;
                    $item_id          = (array) $item_id;

                    if (!$item_description) throw new InvalidArgumentException('Add at least one invoice item.');
                    if (!preg_match('/^\d{1,12}(?:\.\d{1,8})?$/D', (string)$shipping)) {
                        throw new InvalidArgumentException('Enter a valid shipping amount.');
                    }
                    foreach ($item_description as $i => $description) {
                        if (!is_string($description) || trim($description)==='' ||
                            !preg_match('/^[1-9]\d{0,8}$/D', (string)($item_quantity[$i] ?? ''))) {
                            throw new InvalidArgumentException('Each item needs a description and positive whole quantity.');
                        }
                        foreach ([$item_amount[$i] ?? '', $item_discount[$i] ?? '', $item_vat[$i] ?? ''] as $number) {
                            if (!is_scalar($number) || !preg_match('/^\d{1,12}(?:\.\d{1,8})?$/D', (string)$number)) {
                                throw new InvalidArgumentException('Enter valid item prices, discounts and VAT rates.');
                            }
                        }
                        if (bccomp((string)$item_discount[$i], bcmul((string)$item_amount[$i], (string)$item_quantity[$i], 8), 8)>0 ||
                            bccomp((string)$item_vat[$i], '100', 8)>0) {
                            throw new InvalidArgumentException('Check item discounts and VAT rates.');
                        }
                    }

                    if($note == ""){
                        $note = '--';
                    }
                    if($private_note_content == ""){
                        $private_note_content = '--';
                    }

                    if($due_date !== ""){
                        if (dateformat($due_date, 'Y-m-d')) {

                        } else {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid due date format', 'message' => 'Please select a valid due date.', 'csrf_token' => $new_csrf_token]);
                            if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                        }
                    }else{
                        $due_date = "--";
                    }

                    if($currency == "" || $status == "" || $shipping == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'invoice','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND ref ="'.$invoiceID.'" FOR UPDATE'),true);
                        if($response['status'] == true){
                            $columns = ['currency', 'due_date', 'shipping', 'status', 'note', 'private_note', 'updated_date'];
                            $values = [$currency, $due_date, money_sanitize($shipping), $status, $note, $private_note_content, getCurrentDatetime('Y-m-d H:i:s')];

                            $condition = "ref = '".$invoiceID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                            
                            if (!updateData($db_prefix.'invoice', $columns, $values, $condition)) throw new RuntimeException('Invoice write failed.');

                            foreach ($deletedItems as $itemId) {
                                if ($itemId === '') continue;
                                if (!ctype_digit($itemId)) throw new InvalidArgumentException('Invalid invoice item.');
                                $condition = "id = '".$itemId."' AND invoice_id = '".$invoiceID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                                
                                if (!deleteData($db_prefix.'invoice_items', $condition)) throw new RuntimeException('Invoice write failed.');
                            }

                            $invoice_items_array = [];

                            if (count($item_description) > 0) {
                                for ($i = 0; $i < count($item_description); $i++) {
                                    $descriptions = trim($item_description[$i] ?? '');
                                    $quantities   = escape_string($item_quantity[$i] ?? '');
                                    $amounts      = escape_string($item_amount[$i] ?? '');
                                    $discounts    = escape_string($item_discount[$i] ?? '');
                                    $vats         = escape_string($item_vat[$i] ?? '');
                                    $itemidS         = escape_string($item_id[$i] ?? '');

                                    if($itemidS !== ""){
                                        if (!ctype_digit($itemidS)) throw new InvalidArgumentException('Invalid invoice item.');
                                        $itemScope = "id = '".$itemidS."' AND invoice_id = '".$invoiceID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'";
                                        if (!json_decode(getData($db_prefix.'invoice_items', 'WHERE '.$itemScope), true)['status']) {
                                            throw new InvalidArgumentException('An item does not belong to this invoice.');
                                        }
                                        $columns = ['description', 'amount', 'quantity', 'discount', 'vat', 'updated_date'];
                                        $values = [$descriptions, money_sanitize($amounts), money_sanitize($quantities), money_sanitize($discounts), money_sanitize($vats), getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = $itemScope; 
                                        
                                        if (!updateData($db_prefix.'invoice_items', $columns, $values, $condition)) throw new RuntimeException('Invoice write failed.');
                                    }else{
                                        $columns = ['invoice_id', 'brand_id', 'description', 'amount', 'quantity', 'discount', 'vat', 'created_date', 'updated_date'];
                                        $values = [$invoiceID, $global_response_brand['response'][0]['brand_id'], $descriptions, money_sanitize($amounts), money_sanitize($quantities), money_sanitize($discounts), money_sanitize($vats), getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        if (!insertData($db_prefix.'invoice_items', $columns, $values)) throw new RuntimeException('Invoice write failed.');
                                    }

                                    $invoice_items_array[] = [
                                        'description' => $descriptions,
                                        'amount'      => money_round($amounts),
                                        'quantity'    => money_round($quantities),
                                        'discount'    => money_round($discounts),
                                        'vat'         => money_round($vats)
                                    ];
                                }
                            }

                            $all_invoices= [
                                'customer_info'  => $response['response'][0]['customer_info'],
                                'invoice_info'   => [
                                    'invoice_id'   => $invoiceID,
                                    'brand_id'     => $global_response_brand['response'][0]['brand_id'],
                                    'currency'     => $currency,
                                    'due_date'     => $due_date,
                                    'shipping'     => money_round($shipping),
                                    'status'       => $status,
                                    'note'         => $note,
                                    'private_note' => $private_note_content,
                                    'created_date' => convertUTCtoUserTZ($response['response'][0]['created_date'] , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                    'updated_date' => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s') , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                ],
                                'invoice_items'  => $invoice_items_array
                            ];
                            if(!empty($all_invoices)){
                                $invoiceHook = ['invoices.updated', $all_invoices];
                            }

                            $invoiceDb->commit();
                            if (isset($invoiceHook) && function_exists('do_action')) {
                                try { do_action(...$invoiceHook); }
                                catch (Throwable $error) { error_log('Invoice hook: '.$error->getMessage()); }
                            }
                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Invoice Updated', 'message' => 'The invoice has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
                } catch (Throwable $error) {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                    error_log('Invoice request: '.$error->getMessage());
                    echo ppAdminAuditJson(['status'=>'false','title'=>'Invoice request failed','message'=>$error instanceof InvalidArgumentException ? $error->getMessage() : 'The invoice could not be saved. Please retry.','csrf_token'=>$new_csrf_token]);
                } finally {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                }
            }

            if($action == "invoice-manageStatus"){
                $invoiceDb = connectDatabase();
                try {
                    $invoiceDb->beginTransaction();
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    $invoiceID = escape_string($_POST['invoice-id'] ?? '');
                    $status = $_POST['status'] ?? '';
                    if (!in_array($status, ['unpaid','paid','refunded','canceled'], true)) {
                        throw new InvalidArgumentException('Select a valid invoice status.');
                    }

                    $response = json_decode(getData($db_prefix.'invoice','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND ref ="'.$invoiceID.'" FOR UPDATE'),true);
                    if($response['status'] == true){
                        $columns = ['status', 'updated_date'];
                        $values = [$status, getCurrentDatetime('Y-m-d H:i:s')];

                        $condition = "ref = '".$invoiceID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                        
                        if (!updateData($db_prefix.'invoice', $columns, $values, $condition)) throw new RuntimeException('Invoice write failed.');

                        $invoice_items_array = [];

                        $response_items = json_decode(getData($db_prefix.'invoice_items','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND invoice_id ="'.$invoiceID.'"'),true);
                        foreach($response_items['response'] as $rowItem){
                            $invoice_items_array[] = [
                                'description' => $rowItem['description'],
                                'amount'      => money_round($rowItem['amount']),
                                'quantity'    => money_round($rowItem['quantity']),
                                'discount'    => money_round($rowItem['discount']),
                                'vat'         => money_round($rowItem['vat'])
                            ];
                        }

                        $all_invoices= [
                            'customer_info'  => $response['response'][0]['customer_info'],
                            'invoice_info'   => [
                                'invoice_id'   => $invoiceID,
                                'brand_id'     => $global_response_brand['response'][0]['brand_id'],
                                'currency'     => $response['response'][0]['currency'],
                                'due_date'     => $response['response'][0]['due_date'],
                                'shipping'     => money_round($response['response'][0]['shipping']),
                                'status'       => $status,
                                'note'         => $response['response'][0]['note'],
                                'private_note' => $response['response'][0]['private_note'],
                                'created_date' => convertUTCtoUserTZ($response['response'][0]['created_date'] , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                'updated_date' => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s') , ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ],
                            'invoice_items'  => $invoice_items_array
                        ];
                        if(!empty($all_invoices)){
                            $invoiceHook = ['invoices.updated.status', $all_invoices];
                        }

                        $invoiceDb->commit();
                        if (isset($invoiceHook) && function_exists('do_action')) {
                            try { do_action(...$invoiceHook); }
                            catch (Throwable $error) { error_log('Invoice hook: '.$error->getMessage()); }
                        }
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Invoice Updated', 'message' => 'The invoice has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
                } catch (Throwable $error) {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                    error_log('Invoice request: '.$error->getMessage());
                    echo ppAdminAuditJson(['status'=>'false','title'=>'Invoice request failed','message'=>$error instanceof InvalidArgumentException ? $error->getMessage() : 'The invoice could not be saved. Please retry.','csrf_token'=>$new_csrf_token]);
                } finally {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                }
            }

            if($action == "invoice-bulk-action"){
                $invoiceDb = connectDatabase();
                try {
                    $invoiceDb->beginTransaction();
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    $actionID = $_POST['actionID'] ?? '';
                    if ($actionID !== 'deleted' || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'delete', $global_user_response['response'][0]['role'])) {
                        throw new InvalidArgumentException('You do not have permission for this action.');
                    }
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            if (!is_string($id) || !ctype_digit($id)) throw new InvalidArgumentException('Invalid invoice reference.');
                            $itemID = $id;

                            $response_brand = json_decode(getData($db_prefix.'invoice','WHERE ref = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" FOR UPDATE'),true);
                            if($response_brand['status'] != true) throw new InvalidArgumentException('A selected invoice is unavailable.');
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'delete', $global_user_response['response'][0]['role'])) {
                                        $condition = "invoice_id = '".$itemID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                                        
                                        if (!deleteData($db_prefix.'invoice_items', $condition)) throw new RuntimeException('Invoice write failed.');

                                        $condition = "ref = '".$itemID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                                        
                                        if (!deleteData($db_prefix.'invoice', $condition)) throw new RuntimeException('Invoice write failed.');
                                    }
                                }
                            }
                        }

                        $invoiceDb->commit();
                        if (isset($invoiceHook) && function_exists('do_action')) {
                            try { do_action(...$invoiceHook); }
                            catch (Throwable $error) { error_log('Invoice hook: '.$error->getMessage()); }
                        }
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Invoices '.$actionID, 'message' => 'The selected invoices have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invoices Failed', 'message' => 'No invoices selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
                } catch (Throwable $error) {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                    error_log('Invoice request: '.$error->getMessage());
                    echo ppAdminAuditJson(['status'=>'false','title'=>'Invoice request failed','message'=>$error instanceof InvalidArgumentException ? $error->getMessage() : 'The invoice could not be saved. Please retry.','csrf_token'=>$new_csrf_token]);
                } finally {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                }
            }

            if($action == "invoice-delete"){
                $invoiceDb = connectDatabase();
                try {
                    $invoiceDb->beginTransaction();
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'invoice', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                        exit;
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'invoice','WHERE ref = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" FOR UPDATE'),true);
                    if($response_brand['status'] != true) throw new InvalidArgumentException('Invoice not found.');
                    if($response_brand['status'] == true){
                        $condition = "invoice_id = '".$ItemID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                        
                        if (!deleteData($db_prefix.'invoice_items', $condition)) throw new RuntimeException('Invoice write failed.');

                        $condition = "ref = '".$ItemID."' AND brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                        
                        if (!deleteData($db_prefix.'invoice', $condition)) throw new RuntimeException('Invoice write failed.');
                    }

                    $invoiceDb->commit();
                    if (isset($invoiceHook) && function_exists('do_action')) {
                        try { do_action(...$invoiceHook); }
                        catch (Throwable $error) { error_log('Invoice hook: '.$error->getMessage()); }
                    }
                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Invoice Deleted', 'message' => 'The selected invoice have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
                } catch (Throwable $error) {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                    error_log('Invoice request: '.$error->getMessage());
                    echo ppAdminAuditJson(['status'=>'false','title'=>'Invoice request failed','message'=>$error instanceof InvalidArgumentException ? $error->getMessage() : 'The invoice could not be saved. Please retry.','csrf_token'=>$new_csrf_token]);
                } finally {
                    if ($invoiceDb->inTransaction()) ppAdminAuditRollback($invoiceDb);
                }
            }

            if($action == "paymentLink-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( product_info LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'payment_link',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $product_info = json_decode($row['product_info'], true);

                            $response_currency = json_decode(getData($db_prefix.'currency',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND code = "'.$row['currency'].'"'),true);

                            $currency = $response_currency['response'][0]['symbol'] ?? '';

                            if($row['expired_date'] == "--"){
                                $status = $row['status'];
                            }else{
                                if (isExpired($row['expired_date'])) {
                                    $status = 'expired';
                                } else {
                                    $status = $row['status'];
                                }
                            }

                            $response[] = [
                                "id"    => $row['ref'],
                                "title"   => $product_info['title'] ?? 'N/A',
                                "description"   => $product_info['description'] ?? 'N/A',
                                "status"  => $status,
                                "quantity"  => $row['quantity'],
                                "amount"  => $currency.money_round($row['amount'], 2),
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'payment_link',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'payment_link','WHERE ref = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "paymentLinkID = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'payment_link_field', $condition);

                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'payment_link', $condition);

                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'payment_link', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "ref = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'payment_link', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Payment Links '.$actionID, 'message' => 'The selected payment links have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Payment Links Failed', 'message' => 'No payment links selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'payment_link','WHERE ref = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                    if($response_brand['status'] == true){
                        $condition = "paymentLinkID = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'payment_link_field', $condition);

                        $condition = "ref = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'payment_link', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Payment Links Deleted', 'message' => 'The selected payment link have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $title = escape_string($_POST['title'] ?? '');
                    $quantity = escape_string($_POST['quantity'] ?? '');
                    if ($quantity === '') {
                        $quantity = -1;
                    }
                    $description = escape_string($_POST['description'] ?? '');
                    $currency = escape_string($_POST['currency'] ?? '');
                    $amount = escape_string($_POST['amount'] ?? '');
                    $expiry_date = escape_string($_POST['expiry_date'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');
                    $return_url = escape_string($_POST['return_url'] ?? '');
                    
                    $is_temporary = isset($_POST['is_temporary']) && $_POST['is_temporary'] == '1' ? 1 : 0;
                    $allowed_gateways = isset($_POST['allowed_gateways']) && is_array($_POST['allowed_gateways']) ? $_POST['allowed_gateways'] : [];

                    if ($is_temporary) {
                        $quantity = 1;
                    }

                    $items = $_POST['items'] ?? [];

                    if($expiry_date !== ""){
                        if (dateformat($expiry_date, 'Y-m-d')) {

                        } else {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid expiry date format', 'message' => 'Please enter the expiry date in the correct format (DD/MM/YYYY).', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }else{
                        $expiry_date = "--";
                    }

                    if($title == "" || $currency == "" || $amount == "" || $status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $paymentLinkID = generateOrderID(7);
                        for ($plAttempt = 0; $plAttempt < 10; $plAttempt++) {
                            if (strtolower($paymentLinkID) === 'default') {
                                $paymentLinkID = generateOrderID(7);
                                continue;
                            }
                            $plCheck = json_decode(getData($db_prefix.'payment_link', 'WHERE ref = :ref LIMIT 1', 'id FROM', [':ref' => $paymentLinkID]), true);
                            if (empty($plCheck['status'])) {
                                break;
                            }
                            $paymentLinkID = generateOrderID(7);
                        }

                        $image_url = '';
                        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                            $allowedExts  = ['jpg', 'jpeg', 'png', 'webp'];
                            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                            $ext = strtolower(pathinfo((string)$_FILES['image']['name'], PATHINFO_EXTENSION));
                            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
                            $mime  = $finfo ? finfo_file($finfo, $_FILES['image']['tmp_name']) : (@mime_content_type($_FILES['image']['tmp_name']) ?: '');
                            if ($finfo) finfo_close($finfo);

                            if (in_array($ext, $allowedExts, true) && in_array($mime, $allowedMimes, true) && ($_FILES['image']['size'] ?? 0) <= 5 * 1024 * 1024 && @getimagesize($_FILES['image']['tmp_name']) !== false) {
                                $storage = __DIR__ . '/../../pp-media/storage/payment-links/';
                                if (!is_dir($storage)) @mkdir($storage, 0755, true);
                                $filename = 'pl_' . bin2hex(random_bytes(8)) . '.' . $ext;
                                $destination = $storage . $filename;
                                if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                                    $image_url = $site_url . 'pp-media/storage/payment-links/' . $filename;
                                }
                            }
                        }

                        $product_info = json_encode([
                            'title' => $title,
                            'description' => $description,
                            'image' => $image_url,
                            'is_temporary' => $is_temporary,
                            'allowed_gateways' => $allowed_gateways
                        ]);

                        $columns = ['ref', 'brand_id', 'product_info', 'amount', 'quantity', 'currency', 'expired_date', 'status', 'return_url', 'created_date', 'updated_date'];
                        $values = [$paymentLinkID, $global_response_brand['response'][0]['brand_id'], $product_info, money_sanitize($amount), money_sanitize($quantity), $currency, $expiry_date, $status, $return_url, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'payment_link', $columns, $values);

                        foreach ($items as $uniqueId => $item) {
                            $formType = $item['formType'] ?? '';
                            $fieldName = $item['fieldName'] ?? '';
                            $required = $item['required'] ?? '';
                            $fileExtensions = $item['fileExtensions'] ?? []; 
                            $addOptions = $item['addOptions'] ?? [];         

                            $value = '--';

                            if ($formType === 'file') {
                                $value = implode(', ', $fileExtensions);
                            }
                            if ($formType === 'select' || $formType === 'checkbox' || $formType === 'radio') {
                                $value = implode(', ', $addOptions);
                            }

                            $columns = ['paymentLinkID', 'formType', 'fieldName', 'required', 'value', 'created_date', 'updated_date'];
                            $values = [$paymentLinkID, $formType, $fieldName, $required, $value, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                            insertData($db_prefix.'payment_link_field', $columns, $values);
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Payment Link Created', 'message' => 'The payment link has been created successfully.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-edit"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $paymentLinkID = escape_string($_POST['paymentLinkID'] ?? '');
                    $title = escape_string($_POST['title'] ?? '');
                    $quantity = escape_string($_POST['quantity'] ?? '');
                    if ($quantity === '') {
                        $quantity = -1;
                    }
                    $description = escape_string($_POST['description'] ?? '');
                    $currency = escape_string($_POST['currency'] ?? '');
                    $amount = escape_string($_POST['amount'] ?? '');
                    $expiry_date = escape_string($_POST['expiry_date'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');
                    $return_url = escape_string($_POST['return_url'] ?? '');
                    $deletedItems = explode(',', $_POST['deleted_items'] ?? []);

                    $is_temporary = isset($_POST['is_temporary']) && $_POST['is_temporary'] == '1' ? 1 : 0;
                    $allowed_gateways = isset($_POST['allowed_gateways']) && is_array($_POST['allowed_gateways']) ? $_POST['allowed_gateways'] : [];

                    if ($is_temporary) {
                        $quantity = 1;
                    }

                    $items = $_POST['items'] ?? [];

                    if($expiry_date !== ""){
                        if (dateformat($expiry_date, 'Y-m-d')) {

                        } else {
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid expiry date format', 'message' => 'Please enter the expiry date in the correct format (DD/MM/YYYY).', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }else{
                        $expiry_date = "--";
                    }

                    if($paymentLinkID == "" || $title == "" || $currency == "" || $amount == "" || $status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $activePlBrandId = escape_string((string)($global_response_brand['response'][0]['brand_id'] ?? ''));
                        $response_pl = json_decode(getData($db_prefix.'payment_link','WHERE ref = "'.$paymentLinkID.'" AND brand_id = "'.$activePlBrandId.'"'),true);
                        if (empty($response_pl['status']) || empty($response_pl['response'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access Denied', 'message' => 'Payment link not found for the active brand.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $existing_info = json_decode($response_pl['response'][0]['product_info'] ?? '{}', true);
                        $image_url = $existing_info['image'] ?? '';

                        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                            $allowedExts  = ['jpg', 'jpeg', 'png', 'webp'];
                            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                            $ext = strtolower(pathinfo((string)$_FILES['image']['name'], PATHINFO_EXTENSION));
                            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
                            $mime  = $finfo ? finfo_file($finfo, $_FILES['image']['tmp_name']) : (@mime_content_type($_FILES['image']['tmp_name']) ?: '');
                            if ($finfo) finfo_close($finfo);

                            if (in_array($ext, $allowedExts, true) && in_array($mime, $allowedMimes, true) && ($_FILES['image']['size'] ?? 0) <= 5 * 1024 * 1024 && @getimagesize($_FILES['image']['tmp_name']) !== false) {
                                $storage = __DIR__ . '/../../pp-media/storage/payment-links/';
                                if (!is_dir($storage)) @mkdir($storage, 0755, true);
                                $filename = 'pl_' . bin2hex(random_bytes(8)) . '.' . $ext;
                                $destination = $storage . $filename;
                                if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                                    $image_url = $site_url . 'pp-media/storage/payment-links/' . $filename;
                                }
                            }
                        }

                        $product_info = json_encode([
                            'title' => $title,
                            'description' => $description,
                            'image' => $image_url,
                            'is_temporary' => $is_temporary,
                            'allowed_gateways' => $allowed_gateways
                        ]);

                        $columns = ['product_info', 'amount', 'quantity', 'currency', 'expired_date', 'status', 'return_url', 'updated_date'];
                        $values = [$product_info, money_sanitize($amount), money_sanitize($quantity), $currency, $expiry_date, $status, $return_url, getCurrentDatetime('Y-m-d H:i:s')];

                        $condition = "ref = '".$paymentLinkID."' AND brand_id = '".$activePlBrandId."'";
                        
                        updateData($db_prefix.'payment_link', $columns, $values, $condition);

                        foreach ($deletedItems as $itemId) {
                            $safeItemId = escape_string((string)$itemId);
                            $condition = "id = '".$safeItemId."' AND paymentLinkID = '".$paymentLinkID."'";
                            
                            deleteData($db_prefix.'payment_link_field', $condition);
                        }

                        foreach ($items as $uniqueId => $item) {
                            $fieldID = $item['fieldID'] ?? '';
                            $formType = $item['formType'] ?? '';
                            $fieldName = $item['fieldName'] ?? '';
                            $required = $item['required'] ?? '';
                            $fileExtensions = $item['fileExtensions'] ?? []; 
                            $addOptions = $item['addOptions'] ?? [];         

                            $value = '--';

                            if ($formType === 'file') {
                                $value = implode(', ', $fileExtensions);
                            }
                            if ($formType === 'select' || $formType === 'checkbox' || $formType === 'radio') {
                                $value = implode(', ', $addOptions);
                            }

                            if($fieldID == ""){
                                $columns = ['paymentLinkID', 'formType', 'fieldName', 'required', 'value', 'created_date', 'updated_date'];
                                $values = [$paymentLinkID, $formType, $fieldName, $required, $value, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                insertData($db_prefix.'payment_link_field', $columns, $values);
                            }else{
                                $columns = ['formType', 'fieldName', 'required', 'value', 'updated_date'];
                                $values = [$formType, $fieldName, $required, $value, getCurrentDatetime('Y-m-d H:i:s')];

                                $safeFieldId = escape_string((string)$fieldID);
                                $condition = "id = '".$safeFieldId."' AND paymentLinkID = '".$paymentLinkID."'";
                                
                                updateData($db_prefix.'payment_link_field', $columns, $values, $condition);
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Payment Link Updated', 'message' => 'The payment link has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( code LIKE '%$search_input%' OR symbol LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'currency',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY (code = "'.$global_brand_currency_code.'") DESC, id ASC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            if($global_brand_currency_code == $row['code']){
                                $rate = '1.00 '.$global_brand_currency_code.' = 1.00 '.$row['code'];
                            }else{
                                $rate = '1.00 '.$row['code'].' = '.money_round($row['rate'], 4).' '.$global_brand_currency_code;
                            }

                            if($global_brand_currency_code == $row['code']){
                                $default = 'true';
                            }else{
                                $default = 'false';
                            }

                            $response[] = [
                                "default" => $default,
                                "id"    => $row['id'],
                                "code"   => $row['code'],
                                "symbol"   => $row['symbol'],
                                "rate"  => $rate,
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'currency',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-edit"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $currency_id = escape_string($_POST['currency_id'] ?? '');
                    $currency_symbol = escape_string($_POST['currency_symbol'] ?? '');
                    $currency_rate = escape_string($_POST['currency_rate'] ?? '');

                    if($currency_id == "" || $currency_symbol == "" || $currency_rate == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'currency','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND id ="'.$currency_id.'"'),true);
                        if($response['status'] == true){
                            $columns = ['symbol', 'rate', 'updated_date'];
                            $values = [$currency_symbol, money_sanitize($currency_rate), getCurrentDatetime('Y-m-d H:i:s')];
                            $condition = "id = '".$currency_id."'"; 
                            
                            updateData($db_prefix.'currency', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Currency Updated', 'message' => 'The currency has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Currency ID' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-info-byID"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'currency','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        echo json_encode(['status' => 'true', 'code' => $response_brand['response'][0]['code'], 'symbol' => $response_brand['response'][0]['symbol'], 'rate' => money_sanitize($response_brand['response'][0]['rate']), 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-bulkImport"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'import', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brandId = $global_response_brand['response'][0]['brand_id'];
                    $baseUpper = strtoupper(trim((string) $global_brand_currency_code));
                    $now = getCurrentDatetime('Y-m-d H:i:s');

                    
                    $defaults = [
                        'BDT'  => ['symbol' => '৳',   'rate' => '1'],
                        'USD'  => ['symbol' => '$',   'rate' => '125'],
                        'USDT' => ['symbol' => '₮',   'rate' => '138'],
                        'EUR'  => ['symbol' => '€',   'rate' => '135'],
                        'GBP'  => ['symbol' => '£',   'rate' => '158'],
                        'INR'  => ['symbol' => '₹',   'rate' => '1.45'],
                        'AED'  => ['symbol' => 'د.إ', 'rate' => '34'],
                    ];

                    $added = 0;
                    foreach ($defaults as $codeUpper => $details) {
                        $response = json_decode(getData($db_prefix.'currency','WHERE brand_id = :brand_id AND code = :code', '* FROM', [':brand_id' => $brandId, ':code' => $codeUpper]), true);
                        if ($response['status'] == false) {
                            $initRate = ($codeUpper === $baseUpper) ? '1' : $details['rate'];
                            insertData(
                                $db_prefix.'currency',
                                ['brand_id', 'code', 'symbol', 'rate', 'created_date', 'updated_date'],
                                [$brandId, $codeUpper, $details['symbol'], $initRate, $now, $now]
                            );
                            $added++;
                        }
                    }

                    $msg = $added > 0
                        ? $added . ' default currencies added. You can edit any rate manually anytime.'
                        : 'All 7 default currencies are already present.';

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Default Currencies Ready', 'message' => $msg, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-add"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role']) || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $code = strtoupper(trim((string) ($_POST['currency_code'] ?? '')));
                    $symbol = trim((string) ($_POST['currency_symbol'] ?? ''));
                    $rate = trim((string) ($_POST['currency_rate'] ?? ''));

                    if (!preg_match('/^[A-Z0-9]{2,12}$/', $code)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Code', 'message' => 'Currency code must be 2–12 letters or digits (e.g. USD, USDT, EUR).', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if ($symbol === '' || $rate === '' || !is_numeric($rate) || (float) $rate <= 0) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Input', 'message' => 'Please enter a valid symbol and positive exchange rate.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brandId = $global_response_brand['response'][0]['brand_id'];
                    $exists = json_decode(getData($db_prefix.'currency', 'WHERE brand_id = :brand_id AND code = :code', '* FROM', [':brand_id' => $brandId, ':code' => $code]), true);
                    if (!empty($exists['status']) && $exists['status'] == true) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Already Exists', 'message' => $code . ' already exists in this brand.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $now = getCurrentDatetime('Y-m-d H:i:s');
                    $sanitizedRate = ($code === strtoupper($global_brand_currency_code)) ? '1' : money_sanitize($rate);
                    insertData($db_prefix.'currency', ['brand_id', 'code', 'symbol', 'rate', 'created_date', 'updated_date'], [$brandId, $code, $symbol, $sanitizedRate, $now, $now]);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Currency Added', 'message' => $code . ' has been added successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role']) || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = (int) ($_POST['ItemID'] ?? 0);
                    $brandId = $global_response_brand['response'][0]['brand_id'];
                    $curRow = json_decode(getData($db_prefix.'currency', 'WHERE id = :id AND brand_id = :brand_id', '* FROM', [':id' => $ItemID, ':brand_id' => $brandId]), true);

                    if (empty($curRow['status']) || $curRow['status'] != true) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Not Found', 'message' => 'Currency record not found.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (strtoupper($curRow['response'][0]['code']) === strtoupper($global_brand_currency_code)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Cannot Delete Base Currency', 'message' => 'Change your Default Currency in General Settings before deleting this currency.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $db = connectDatabase();
                    $stmt = $db->prepare("DELETE FROM `{$db_prefix}currency` WHERE id = :id AND brand_id = :brand_id");
                    $stmt->execute([':id' => $ItemID, ':brand_id' => $brandId]);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Currency Deleted', 'message' => $curRow['response'][0]['code'] . ' has been removed.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-rateSync"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'sync_rate', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'currency','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                    if($response_brand['status'] == true){
                        $syncRes = pp_sync_brand_currencies($global_response_brand['response'][0]['brand_id'], $global_brand_currency_code, $response_brand['response'][0]['code']);
                        if (!$syncRes['status']) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Sync Failed', 'message' => $syncRes['error'], 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        if ($syncRes['updated'] === 0) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Rate Unavailable', 'message' => 'No live rate was returned for ' . $response_brand['response'][0]['code'] . '. Please edit it manually.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Currency Rate Updated', 'message' => 'The selected currency rate has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "currency-bulk-rateSync"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'currency_settings', 'sync_rate', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $syncRes = pp_sync_brand_currencies($global_response_brand['response'][0]['brand_id'], $global_brand_currency_code);
                    if (!$syncRes['status']) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Sync Failed', 'message' => $syncRes['error'], 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Currencies Rate Updated', 'message' => 'Live rates synced via ' . $syncRes['source'] . ' (' . $syncRes['updated'] . ' rates processed).', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "geneal-application-settings"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_general', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $homepageRedirect = escape_string($_POST['homepageRedirect'] ?? '');
                    $adminPath = escape_string($_POST['adminPath'] ?? '');
                    $invoicePath = escape_string($_POST['invoicePath'] ?? '');
                    $paymentLinkPath = escape_string($_POST['paymentLinkPath'] ?? '');
                    $paymentPath = escape_string($_POST['paymentPath'] ?? '');
                    $cronPath = escape_string($_POST['cronPath'] ?? '');
                    $default_timezone = escape_string($_POST['default_timezone'] ?? '');
                    $webhook_attempts_limit = escape_string($_POST['webhook_attempts_limit'] ?? '');

                    
                    $paths = [
                        'Admin path' => $adminPath,
                        'Invoice path' => $invoicePath,
                        'Payment Link path' => $paymentLinkPath,
                        'Checkout path' => $paymentPath,
                        'Cron path' => $cronPath
                    ];

                    foreach ($paths as $name => $pathValue) {
                        if (!empty($pathValue) && !preg_match('/^[a-z0-9-]+$/', $pathValue)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Validation Failed', 'message' => $name . ' must contain only lowercase letters, numbers, and dashes.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }

                    if (!empty($homepageRedirect) && !filter_var('http://' . $homepageRedirect, FILTER_VALIDATE_URL)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Validation Failed', 'message' => 'Homepage Redirect must be a valid domain or URL.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    set_env('geneal-application-settings-homepageRedirect', $homepageRedirect);
                    $defaultPaymentLink = (($_POST['defaultPaymentLink'] ?? 'disabled') === 'enabled') ? 'enabled' : 'disabled';
                    set_env('geneal-application-settings-defaultPaymentLink', $defaultPaymentLink);
                    set_env('geneal-application-settings-adminPath', $adminPath);
                    set_env('geneal-application-settings-invoicePath', $invoicePath);
                    set_env('geneal-application-settings-paymentLinkPath', $paymentLinkPath);
                    set_env('geneal-application-settings-paymentPath', $paymentPath);
                    set_env('geneal-application-settings-cronPath', $cronPath);
                    set_env('geneal-application-settings-default_timezone', $default_timezone);
                    set_env('geneal-application-settings-webhook_attempts_limit', $webhook_attempts_limit);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Settings Updated', 'message' => 'The application settings has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( title LIKE '%$search_input%' OR description LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'faq',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $response[] = [
                                "id"    => $row['id'],
                                "title"   => $row['title'],
                                "description"   => $row['description'],
                                "status"   => $row['status'],
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'faq',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $faq_title = escape_string($_POST['faq_title'] ?? '');
                    $faq_description = escape_string($_POST['faq_description'] ?? '');
                    $faq_status = escape_string($_POST['faq_status'] ?? '');

                    if($faq_title == "" || $faq_description == "" || $faq_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $columns = ['brand_id', 'title', 'description', 'status', 'created_date', 'updated_date'];
                        $values = [$global_response_brand['response'][0]['brand_id'], $faq_title, $faq_description, $faq_status, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'faq', $columns, $values);

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'FAQ Created', 'message' => 'The faq has been created successfully.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-info-byID"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'faq','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        echo json_encode(['status' => 'true', 'title' => $response_brand['response'][0]['title'], 'description' => $response_brand['response'][0]['description'], 'fstatus' => $response_brand['response'][0]['status'], 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-edit"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $faq_id = escape_string($_POST['faq_id'] ?? '');
                    $faq_title = escape_string($_POST['faq_title'] ?? '');
                    $faq_description = escape_string($_POST['faq_description'] ?? '');
                    $faq_status = escape_string($_POST['faq_status'] ?? '');

                    if($faq_id == "" || $faq_title == "" || $faq_description == "" || $faq_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response_faq = json_decode(getData($db_prefix.'faq','WHERE id = "'.$faq_id.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                        if($response_faq['status'] == true){

                            $columns = [ 'title', 'description', 'status', 'updated_date'];
                            $values = [$faq_title, $faq_description, $faq_status, getCurrentDatetime('Y-m-d H:i:s')];

                            $condition = "id = '".$faq_id."'"; 
                            
                            updateData($db_prefix.'faq', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'FAQ Updated', 'message' => 'The faq has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'faq','WHERE id = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'delete', $global_user_response['response'][0]['role'])) {
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'faq', $condition);
                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'faq', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'faq', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'FAQ '.$actionID, 'message' => 'The selected faqs have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'FAQ Failed', 'message' => 'No faqs selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "faq-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'faq_settings', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'faq','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                    if($response_brand['status'] == true){
                        $condition = "id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'faq', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'FAQ Deleted', 'message' => 'The selected faq have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'create', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $api_name = escape_string($_POST['api_name'] ?? '');
                    $apiExpiryDate = escape_string($_POST['apiExpiryDate'] ?? '');
                    $api_status = escape_string($_POST['api_status'] ?? '');
                    $scopes = $_POST['scopes'] ?? [];

                    if($api_name == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'api','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND name ="'.$api_name.'"'),true);
                        if($response['status'] == true){
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'API Name Already Exists', 'message' => 'This API name is already in use. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                        }else{
                            if($apiExpiryDate !== ""){
                                if (dateformat($apiExpiryDate, 'Y-m-d')) {

                                } else {
                                    echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid expiry date format', 'message' => 'Please enter the expiry date in the correct format (DD/MM/YYYY).', 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                            }else{
                                $apiExpiryDate = "--";
                            }

                            $api_key = bin2hex(random_bytes(25));
                            $scopes_json = json_encode($scopes);

                            $columns = ['brand_id', 'name', 'api_key', 'expired_date', 'status', 'api_scopes', 'created_date', 'updated_date'];
                            $values = [$global_response_brand['response'][0]['brand_id'], $api_name, $api_key, $apiExpiryDate, $api_status, $scopes_json, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                            insertData($db_prefix.'api', $columns, $values);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Api Created', 'message' => 'The api has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( name LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'api',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            if($row['expired_date'] == "--"){
                                $status = $row['status'];
                            }else{
                                if (isExpired($row['expired_date'])) {
                                    $status = 'expired';
                                } else {
                                    $status = $row['status'];
                                }
                            }

                            $response[] = [
                                "id"    => $row['id'],
                                "name"  => $row['name'],
                                "api_key" => (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'edit', $global_user_response['response'][0]['role']) ? $row['api_key'] : '••••••••'),
                                "expired_date"  => $row['expired_date'],
                                "status"  => $status,
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'api',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-info-byID"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'api','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        echo json_encode(['status' => 'true', 'name' => $response_brand['response'][0]['name'], 'expired_date' => $response_brand['response'][0]['expired_date'], 'api_scopes' => json_decode($response_brand['response'][0]['api_scopes'], true), 'astatus' => $response_brand['response'][0]['status'], 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'api','WHERE id = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'api', $condition);

                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'api', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'api', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Api Key '.$actionID, 'message' => 'The selected api key have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Api Key Failed', 'message' => 'No api selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'api','WHERE id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        $condition = "id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'api', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Api Key Deleted', 'message' => 'The selected api key have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "api-edit"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'api_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $api_id = escape_string($_POST['api_id'] ?? '');
                    $api_name = escape_string($_POST['api_name'] ?? '');
                    $apiExpiryDate = escape_string($_POST['apiExpiryDate'] ?? '');
                    $api_status = escape_string($_POST['api_status'] ?? '');
                    $scopes = $_POST['scopes'] ?? [];

                    if($api_name == "" || $api_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $responseApi = json_decode(getData($db_prefix.'api','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND id ="'.$api_id.'"'),true);
                        if($responseApi['status'] == true){
                            $response = json_decode(getData($db_prefix.'api','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND name ="'.$api_name.'"'),true);
                            if($response['status'] == true){
                                if($response['response'][0]['id'] == $api_id){

                                }else{
                                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'API Name Already Exists', 'message' => 'This API name is already in use. Please choose a different name.' , 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                            }

                            if($apiExpiryDate !== ""){
                                if (dateformat($apiExpiryDate, 'Y-m-d')) {

                                } else {
                                    echo ppAdminAuditJson(['status' => "false", 'title' => 'Invalid expiry date format', 'message' => 'Please enter the expiry date in the correct format (DD/MM/YYYY).', 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                            }else{
                                $apiExpiryDate = "--";
                            }

                            $scopes_json = json_encode($scopes);

                            $columns = ['name', 'expired_date', 'status', 'api_scopes', 'updated_date'];
                            $values = [$api_name, $apiExpiryDate, $api_status, $scopes_json, getCurrentDatetime('Y-m-d H:i:s')];

                            $condition = "id = '".$api_id."'"; 
                            
                            updateData($db_prefix.'api', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Api Updated', 'message' => 'The api has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }
            if($action == "smtp-setting"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    
                    $smtp_status = escape_string($_POST['smtp_status'] ?? 'disabled');
                    $smtp_host = escape_string($_POST['smtp_host'] ?? '');
                    $smtp_port = escape_string($_POST['smtp_port'] ?? '');
                    $smtp_encryption = escape_string($_POST['smtp_encryption'] ?? 'tls');
                    $ppSmtpIps = filter_var($smtp_host, FILTER_VALIDATE_IP) ? [$smtp_host] : (gethostbynamel($smtp_host) ?: []);
                    foreach ($ppSmtpIps as $ppIp) {
                        if (!filter_var($ppIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid SMTP Host', 'message' => 'SMTP host must be a public mail server.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }
                    $smtp_username = trim(escape_string($_POST['smtp_username'] ?? ''));
                    $smtp_password = trim((string)($_POST['smtp_password'] ?? ''));
                    if ($smtp_password === '') $smtp_password = (string)get_env('smtp_password', $global_response_brand['response'][0]['brand_id']);
                    if (stripos($smtp_host, 'gmail.com') !== false || stripos($smtp_host, 'googlemail.com') !== false) {
                        $smtp_password = preg_replace('/\s+/', '', $smtp_password);
                    }

                    if ($smtp_status === 'enabled') {
                        register_shutdown_function(function() use ($new_csrf_token) {
                            $error = error_get_last();
                            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
                                while (ob_get_level()) { ob_end_clean(); }
                                http_response_code(200); 
                                echo ppAdminAuditJson([
                                    'status' => 'false', 
                                    'title' => 'Fatal Error (500)', 
                                    'message' => $error['message'] . ' in ' . basename($error['file']) . ' on line ' . $error['line'], 
                                    'csrf_token' => $new_csrf_token
                                ]);
                                exit;
                            }
                        });

                        require_once __DIR__ . '/PHPMailer/Exception.php';
                        require_once __DIR__ . '/PHPMailer/PHPMailer.php';
                        require_once __DIR__ . '/PHPMailer/SMTP.php';
                        
                        ob_start();
                        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host       = $smtp_host;
                            $mail->SMTPAuth   = true;
                            $mail->Username   = $smtp_username;
                            $mail->Password   = $smtp_password;
                            $mail->SMTPSecure = $smtp_encryption === 'ssl' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port       = $smtp_port;
                            $mail->SMTPOptions = array(
                                'ssl' => array(
                                    'verify_peer' => true,
                                    'verify_peer_name' => true,
                                    'allow_self_signed' => false
                                )
                            );
                            $mail->Timeout    = 10;
                            
                            if (!$mail->smtpConnect()) {
                                while (ob_get_level()) { ob_end_clean(); }
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'SMTP Connection Failed', 'message' => 'Could not connect to SMTP server. Please verify your Host, Port, and Credentials.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $mail->smtpClose();
                            while (ob_get_level()) { ob_end_clean(); }
                        } catch (\Throwable $e) {
                            while (ob_get_level()) { ob_end_clean(); }
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'SMTP Error', 'message' => $e->getMessage(), 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }

                    set_env('smtp_status', $smtp_status, $global_response_brand['response'][0]['brand_id']);
                    set_env('smtp_host', $smtp_host, $global_response_brand['response'][0]['brand_id']);
                    set_env('smtp_port', $smtp_port, $global_response_brand['response'][0]['brand_id']);
                    set_env('smtp_encryption', $smtp_encryption, $global_response_brand['response'][0]['brand_id']);
                    set_env('smtp_username', $smtp_username, $global_response_brand['response'][0]['brand_id']);
                    set_env('smtp_password', $smtp_password, $global_response_brand['response'][0]['brand_id']);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'SMTP Setting Updated', 'message' => 'The SMTP setting has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                    exit();
                }
            }

            if ($action == "smtp-test-email") {
                if ($global_user_login == true) {
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])
                        || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $test_email = trim((string)($_POST['test_email'] ?? ''));
                    if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Email', 'message' => 'Please enter a valid recipient email address.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $brandRow = $global_response_brand['response'][0] ?? [];
                    $brandId  = $brandRow['brand_id'] ?? '';
                    $brandName = (!empty($brandRow['name']) && $brandRow['name'] !== '--') ? $brandRow['name'] : 'Profess0rPay';

                    $smtp_host       = trim((string)($_POST['smtp_host'] ?? get_env('smtp_host', $brandId)));
                    $ppStoredSmtpHost = trim((string)get_env('smtp_host', $brandId));
                    $ppStoredSmtpUser = trim((string)get_env('smtp_username', $brandId));
                    $smtp_port       = intval($_POST['smtp_port'] ?? get_env('smtp_port', $brandId));
                    $smtp_encryption = strtolower(trim((string)($_POST['smtp_encryption'] ?? get_env('smtp_encryption', $brandId, 'ssl'))));
                    $smtp_username   = trim((string)($_POST['smtp_username'] ?? get_env('smtp_username', $brandId)));
                    $smtp_password = trim((string)($_POST['smtp_password'] ?? ''));
                    if ($smtp_password === '' && $smtp_host === $ppStoredSmtpHost && trim((string)($_POST['smtp_username'] ?? $ppStoredSmtpUser)) === $ppStoredSmtpUser) {
                        $smtp_password = (string)get_env('smtp_password', $brandId);
                    }
                    if (stripos($smtp_host, 'gmail.com') !== false || stripos($smtp_host, 'googlemail.com') !== false) {
                        $smtp_password = preg_replace('/\s+/', '', $smtp_password);
                    }

                    $ppSmtpIps = filter_var($smtp_host, FILTER_VALIDATE_IP) ? [$smtp_host] : (gethostbynamel($smtp_host) ?: []);
                    foreach ($ppSmtpIps as $ppIp) {
                        if (!filter_var($ppIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid SMTP Host', 'message' => 'SMTP host must be a public mail server.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    }
                    if ($smtp_host === '' || $smtp_port <= 0 || $smtp_username === '' || $smtp_password === '') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Incomplete SMTP Config', 'message' => 'Please fill in Host, Port, Username, and Password first.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    require_once __DIR__ . '/PHPMailer/Exception.php';
                    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
                    require_once __DIR__ . '/PHPMailer/SMTP.php';

                    ob_start();
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->CharSet    = 'UTF-8';
                        $mail->Encoding   = 'base64';
                        $mail->Host       = $smtp_host;
                        $mail->SMTPAuth   = true;
                        $mail->Username   = $smtp_username;
                        $mail->Password   = $smtp_password;
                        $mail->SMTPSecure = ($smtp_encryption === 'ssl') ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = $smtp_port;
                        $mail->Timeout    = 12;
                        $mail->SMTPOptions = [
                            'ssl' => [
                                'verify_peer' => true,
                                'verify_peer_name' => true,
                                'allow_self_signed' => false
                            ]
                        ];

                        $fromAddr = filter_var($smtp_username, FILTER_VALIDATE_EMAIL) ? $smtp_username : ('noreply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
                        $mail->setFrom($fromAddr, $brandName);
                        $mail->addAddress($test_email);
                        $mail->isHTML(true);
                        $mail->Subject = $brandName . ' — SMTP Test Email';
                        $safeBrand = htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8');
                        $safeHost  = htmlspecialchars($smtp_host . ':' . $smtp_port . ' (' . strtoupper($smtp_encryption) . ')', ENT_QUOTES, 'UTF-8');
                        $brandTz   = (!empty($brandRow['timezone']) && $brandRow['timezone'] !== '--') ? $brandRow['timezone'] : 'Asia/Dhaka';
                        $sentTime  = htmlspecialchars(convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s'), $brandTz, 'd M Y, h:i A'), ENT_QUOTES, 'UTF-8');
                        $mail->Body = '<div style="font-family:Inter,Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;">'
                            . '<h2 style="margin:0 0 8px;color:#0f172a;font-size:18px;">SMTP Delivery Verified</h2>'
                            . '<p style="margin:0 0 14px;color:#475569;font-size:14px;line-height:1.55;">This is a test email from <strong>' . $safeBrand . '</strong>. Your SMTP configuration is working properly and ready to deliver payment receipts.</p>'
                            . '<div style="padding:12px 14px;background:#f8fafc;border-radius:8px;font-size:12.5px;color:#334155;">'
                            . '<div><strong>Server:</strong> ' . $safeHost . '</div>'
                            . '<div style="margin-top:4px;"><strong>Sent at:</strong> ' . $sentTime . '</div>'
                            . '</div></div>';
                        $mail->AltBody = "SMTP Delivery Verified - Test email from {$brandName} via {$smtp_host}:{$smtp_port}.";
                        $mail->send();
                        while (ob_get_level()) { ob_end_clean(); }
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Test Email Sent', 'message' => 'Test email delivered to ' . $test_email . '. Check your inbox (or spam folder).', 'csrf_token' => $new_csrf_token]);
                    } catch (\Throwable $e) {
                        while (ob_get_level()) { ob_end_clean(); }
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'SMTP Test Failed', 'message' => $mail->ErrorInfo ?: $e->getMessage(), 'csrf_token' => $new_csrf_token]);
                    }
                    exit();
                }
            }

            if($action == "general-setting"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', 'view', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $site_name = escape_string($_POST['site_name'] ?? '');
                    $default_timezone = escape_string($_POST['default_timezone'] ?? '');
                    $default_language = escape_string($_POST['default_language'] ?? '');
                    $default_currency = escape_string($_POST['default_currency'] ?? '');
                    $payment_tolerance = escape_string($_POST['payment_tolerance'] ?? '');
                    $redirect_url = escape_string($_POST['redirect_url'] ?? '');

                    $street_address = escape_string($_POST['street_address'] ?? '');
                    $city_town = escape_string($_POST['city_town'] ?? '');
                    $postal_code = escape_string($_POST['postal_code'] ?? '');
                    $country = escape_string($_POST['country'] ?? '');

                    $support_phone_number = escape_string($_POST['support_phone_number'] ?? '');
                    $support_email_address = escape_string($_POST['support_email_address'] ?? '');
                    $support_website = escape_string($_POST['support_website'] ?? '');
                    $whatsapp_number = escape_string($_POST['whatsapp_number'] ?? '');
                    $telegram = escape_string($_POST['telegram'] ?? '');
                    $facebook_messenger = escape_string($_POST['facebook_messenger'] ?? '');
                    $facebook_page = escape_string($_POST['facebook_page'] ?? '');
                    $autoExchange = escape_string($_POST['autoExchange'] ?? '');
                    $email_receipt = escape_string($_POST['email_receipt'] ?? 'enabled');

                    $dynamicNumericRoute = escape_string($_POST['dynamicNumericRoute'] ?? '');
                    if ($dynamicNumericRoute !== '') {
                        set_env('dynamicNumericRoute', $dynamicNumericRoute, $global_response_brand['response'][0]['brand_id']);
                    }

                    $pending_auto_redirect = escape_string($_POST['pending_auto_redirect'] ?? '');
                    if ($pending_auto_redirect === 'enabled' || $pending_auto_redirect === 'disabled') {
                        set_env('pending_auto_redirect', $pending_auto_redirect, $global_response_brand['response'][0]['brand_id']);
                    }

                    if (isset($_POST['pending_redirect_delay']) && $_POST['pending_redirect_delay'] !== '') {
                        $pending_redirect_delay = max(1, min(60, intval($_POST['pending_redirect_delay'])));
                        set_env('pending_redirect_delay', (string)$pending_redirect_delay, $global_response_brand['response'][0]['brand_id']);
                    }

                    $sms_data_validity = escape_string($_POST['sms_data_validity'] ?? '');
                    if ($sms_data_validity !== '') {
                        set_env('sms_data_validity', $sms_data_validity, $global_response_brand['response'][0]['brand_id']);
                    }

                    if (isset($_POST['checkout_expiry_time']) && $_POST['checkout_expiry_time'] !== '') {
                        $checkout_expiry_time = max(0, intval($_POST['checkout_expiry_time']));
                        set_env('checkout_expiry_time', (string)$checkout_expiry_time, $global_response_brand['response'][0]['brand_id']);
                    }

                    if($autoExchange == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $max_file_size = 2 * 1024 * 1024; 
                        
                        $branding_favicon = json_decode(uploadImage($_FILES['favicon']?? null, $max_file_size), true);
                        if($branding_favicon['status'] == true){
                            $branding_favicon = $site_url.'pp-media/storage/'.$branding_favicon['file'];
                            
                            deleteImage($global_response_brand['response'][0]['favicon']);
                        }else{
                            if(isset($_FILES['favicon']) && $_FILES['favicon']['error'] !== UPLOAD_ERR_NO_FILE) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Favicon Upload Failed', 'message' => $branding_favicon['message'] ?? 'Unknown error', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $branding_favicon = $global_response_brand['response'][0]['favicon'];
                        }

                        $branding_primary_logo = json_decode(uploadImage($_FILES['primary_logo']?? null, $max_file_size), true);
                        if($branding_primary_logo['status'] == true){
                            $branding_primary_logo = $site_url.'pp-media/storage/'.$branding_primary_logo['file'];
                            
                            deleteImage($global_response_brand['response'][0]['logo']);
                        }else{
                            if(isset($_FILES['primary_logo']) && $_FILES['primary_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Logo Upload Failed', 'message' => $branding_primary_logo['message'] ?? 'Unknown error', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $branding_primary_logo = $global_response_brand['response'][0]['logo'];
                        }

                        if($site_name == "" || $default_timezone == "" || $default_language == "" || $default_currency == "" || $payment_tolerance == ""){
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        try {
                            $mig_pdo = connectDatabase();
                            $newCols = ['support_phone_number', 'support_email_address', 'support_website', 'whatsapp_number', 'telegram', 'facebook_messenger', 'facebook_page', 'email_receipt', 'redirect_url'];
                            foreach($newCols as $col) {
                                try { $mig_pdo->exec("ALTER TABLE `{$db_prefix}brands` ADD COLUMN `$col` text DEFAULT NULL"); } catch (\Throwable $e) {}
                            }
                        } catch (\Throwable $e) {}

                        $columns = ['email_receipt', 'autoExchange', 'favicon', 'logo', 'name', 'timezone', 'language', 'currency_code', 'payment_tolerance', 'redirect_url', 'street_address', 'city_town', 'postal_code', 'country', 'support_phone_number', 'support_email_address', 'support_website', 'whatsapp_number', 'telegram', 'facebook_messenger', 'facebook_page', 'updated_date'];
                        $values = [$email_receipt, $autoExchange, $branding_favicon, $branding_primary_logo, $site_name, $default_timezone, $default_language, $default_currency, money_sanitize($payment_tolerance), $redirect_url, $street_address, $city_town, $postal_code, $country, $support_phone_number, $support_email_address, $support_website, $whatsapp_number, $telegram, $facebook_messenger, $facebook_page, getCurrentDatetime('Y-m-d H:i:s')];
                        $condition = "brand_id = '".$global_response_brand['response'][0]['brand_id']."'"; 
                        
                        $oldBaseCurrency = strtoupper(trim((string) ($global_response_brand['response'][0]['currency_code'] ?? '')));
                        $newBaseCurrency = strtoupper(trim((string) $default_currency));

                        $updateStatus = updateData($db_prefix.'brands', $columns, $values, $condition);
                        if ($updateStatus) {
                            if ($newBaseCurrency !== '' && $newBaseCurrency !== $oldBaseCurrency) {
                                ppUpdateExchangeRate(connectDatabase(), $db_prefix, $global_response_brand['response'][0]['brand_id'], $newBaseCurrency, '1', getCurrentDatetime('Y-m-d H:i:s'));
                            }
                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Brand Setting Updated', 'message' => 'The brand setting has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        } else {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Database Error', 'message' => 'Failed to update brand setting. Please check the system logs.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if ($action == "clear-system-logs") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] == 'admin' || empty($global_user_response['response'][0]['role']))) {
                    $pdo = connectDatabase();
                    if ($pdo) {
                        $pdo->exec("TRUNCATE TABLE {$db_prefix}system_logs");
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Logs Cleared', 'message' => 'All system logs have been cleared successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Database connection failed.', 'csrf_token' => $new_csrf_token]);
                    }
                } else {
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                }
                exit();
            }

            if ($action == "webhook-log-resend") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] == 'admin' || empty($global_user_response['response'][0]['role']))) {
                    $whId = intval($_POST['id'] ?? 0);
                    $pdo = connectDatabase();
                    if ($whId <= 0 || !$pdo) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Request', 'message' => 'Invalid webhook log ID.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $st = $pdo->prepare("SELECT * FROM `{$db_prefix}webhook_log` WHERE id = ? LIMIT 1");
                    $st->execute([$whId]);
                    $row = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$row) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Not Found', 'message' => 'Webhook log entry not found.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $payloadArr = json_decode((string)($row['payload'] ?? ''), true);
                    if (!is_array($payloadArr)) {
                        $payloadArr = [];
                    }
                    $jobs = [[
                        'id'      => $row['id'],
                        'url'     => (string)$row['url'],
                        'payload' => $payloadArr,
                    ]];
                    $resMap = sendIPNMultiDetailed($jobs);
                    $resItem = $resMap[$row['id']] ?? ['code' => 0, 'body' => ''];
                    $code = (int)($resItem['code'] ?? 0);
                    $respBody = (string)($resItem['body'] ?? '');
                    $delivered = function_exists('ppWebhookDelivered') ? ppWebhookDelivered($code) : ($code >= 200 && $code < 300);
                    $newAttempts = ((int)($row['attempts'] ?? 0)) + 1;
                    $limit = get_env('geneal-application-settings-webhook_attempts_limit');
                    $limit = ($limit === '' || $limit === '--' || (int)$limit < 1) ? 5 : (int)$limit;
                    $newStatus = $delivered ? 'completed' : ($newAttempts >= $limit ? 'canceled' : 'pending');
                    $now = getCurrentDatetime('Y-m-d H:i:s');
                    $up = $pdo->prepare("UPDATE `{$db_prefix}webhook_log` SET attempts = ?, http_code = ?, response_body = ?, status = ?, updated_date = ? WHERE id = ?");
                    $up->execute([$newAttempts, (string)$code, ($respBody !== '' ? $respBody : '--'), $newStatus, $now, $whId]);
                    echo ppAdminAuditJson([
                        'status' => $delivered ? 'true' : 'false',
                        'title' => $delivered ? 'Webhook Delivered' : 'Delivery Failed',
                        'message' => $delivered
                            ? 'Webhook accepted by destination (HTTP ' . $code . ').'
                            : ($code === 0 ? 'Webhook blocked or unreachable (HTTP 0).' : 'Destination returned HTTP ' . $code . '.'),
                        'http_code' => $code,
                        'new_status' => $newStatus,
                        'attempts' => $newAttempts,
                        'response_body' => $respBody !== '' ? $respBody : '--',
                        'updated_date' => $now,
                        'csrf_token' => $new_csrf_token
                    ]);
                } else {
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                }
                exit();
            }

            if ($action == "webhook-log-retry-pending") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] == 'admin' || empty($global_user_response['response'][0]['role']))) {
                    $pdo = connectDatabase();
                    if (!$pdo) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Database connection failed.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $limit = get_env('geneal-application-settings-webhook_attempts_limit');
                    $limit = ($limit === '' || $limit === '--' || (int)$limit < 1) ? 5 : (int)$limit;
                    $st = $pdo->query("SELECT * FROM `{$db_prefix}webhook_log` WHERE status = 'pending' ORDER BY id ASC LIMIT 20");
                    $rows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
                    if (empty($rows)) {
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Nothing Pending', 'message' => 'There are no pending webhooks to retry.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $jobs = [];
                    foreach ($rows as $r) {
                        $p = json_decode((string)($r['payload'] ?? ''), true);
                        $jobs[] = [
                            'id'       => $r['id'],
                            'url'      => (string)$r['url'],
                            'payload'  => is_array($p) ? $p : [],
                            'attempts' => ((int)($r['attempts'] ?? 0)) + 1,
                        ];
                    }
                    $resMap = sendIPNMultiDetailed($jobs);
                    $okCount = 0;
                    $failCount = 0;
                    $now = getCurrentDatetime('Y-m-d H:i:s');
                    $up = $pdo->prepare("UPDATE `{$db_prefix}webhook_log` SET attempts = ?, http_code = ?, response_body = ?, status = ?, updated_date = ? WHERE id = ?");
                    foreach ($jobs as $job) {
                        $resItem = $resMap[$job['id']] ?? ['code' => 0, 'body' => ''];
                        $code = (int)($resItem['code'] ?? 0);
                        $respBody = (string)($resItem['body'] ?? '');
                        $delivered = function_exists('ppWebhookDelivered') ? ppWebhookDelivered($code) : ($code >= 200 && $code < 300);
                        if ($delivered) { $okCount++; } else { $failCount++; }
                        $newStatus = $delivered ? 'completed' : ($job['attempts'] >= $limit ? 'canceled' : 'pending');
                        $up->execute([$job['attempts'], (string)$code, ($respBody !== '' ? $respBody : '--'), $newStatus, $now, $job['id']]);
                    }
                    echo ppAdminAuditJson([
                        'status' => 'true',
                        'title' => 'Retry Complete',
                        'message' => "Processed " . count($jobs) . " pending webhooks: {$okCount} delivered, {$failCount} failed.",
                        'csrf_token' => $new_csrf_token
                    ]);
                } else {
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                }
                exit();
            }

            if ($action == "webhook-log-clear") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] == 'admin' || empty($global_user_response['response'][0]['role']))) {
                    $pdo = connectDatabase();
                    $scope = trim((string)($_POST['scope'] ?? 'completed'));
                    if ($pdo) {
                        if ($scope === 'all') {
                            $pdo->exec("TRUNCATE TABLE `{$db_prefix}webhook_log`");
                            $msg = 'All webhook delivery logs have been cleared.';
                        } else {
                            $pdo->exec("DELETE FROM `{$db_prefix}webhook_log` WHERE status = 'completed'");
                            $msg = 'Completed webhook logs have been cleared.';
                        }
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Logs Cleared', 'message' => $msg, 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Database connection failed.', 'csrf_token' => $new_csrf_token]);
                    }
                } else {
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                }
                exit();
            }

            if ($action == "toggle-device-payment-review") {
                if ($global_user_login == true) {
                    $permArr = json_decode($global_response_permission['response'][0]['permission'], true);
                    $roleStr = $global_user_response['response'][0]['role'];
                    if (!canAccessPage($permArr, 'device', $roleStr) || !hasPermission($permArr, 'device', 'edit', $roleStr)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $device_id = escape_string($_POST['device_id'] ?? '');
                    $allowed = ($_POST['allowed'] ?? '0') === '1';
                    if ($device_id === '') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Invalid device ID.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $device_id, $global_response_brand['response'][0]['brand_id'] ?? '')) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this device.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $deviceInfo = json_decode(getData($db_prefix . 'device', "WHERE device_id = '{$device_id}'"), true);
                    if (empty($deviceInfo['status']) || empty($deviceInfo['response'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Device not found.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    require_once __DIR__ . '/pp-companion-payments.php';
                    ppSetDevicePaymentReview($device_id, $allowed);
                    $devLabel = trim((string)($deviceInfo['response'][0]['name'] ?? ''));
                    if ($devLabel === '' || $devLabel === '--') $devLabel = $device_id;
                    $msg = $allowed
                        ? "Pending payment approve/reject enabled for {$devLabel}."
                        : "Pending payment approve/reject disabled for {$devLabel}.";
                    echo ppAdminAuditJson([
                        'status' => 'true',
                        'title' => $allowed ? 'Permission Enabled' : 'Permission Disabled',
                        'message' => $msg,
                        'allowed' => $allowed,
                        'csrf_token' => $new_csrf_token
                    ]);
                    exit();
                }
            }

            if ($action == "edit-device-name") {
                if ($global_user_login == true) {
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])
                        || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $device_id = escape_string($_POST['device_id'] ?? '');
                    $new_name  = escape_string($_POST['name'] ?? '');
                    if ($device_id !== '' && !ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $device_id, $global_response_brand['response'][0]['brand_id'] ?? '')) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this device.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if ($device_id != '' && $new_name != '') {
                        $deviceInfo = json_decode(getData($db_prefix . 'device', "WHERE device_id = '{$device_id}'"), true);
                        if ($deviceInfo['status'] == true && !empty($deviceInfo['response'])) {
                            $model = $deviceInfo['response'][0]['model'];
                            $a_id = $global_user_response['response'][0]['a_id'];
                            
                            $update_condition = "device_id = '{$device_id}'";
                            
                            $update = updateData($db_prefix . 'device', ['name'], [$new_name], $update_condition);
                            if ($update) {
                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Success', 'message' => 'Device name updated successfully!', 'csrf_token' => $new_csrf_token]);
                                exit();
                            } else {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Failed', 'message' => 'Could not update device name.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                        } else {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Device not found.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Invalid data provided.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }
            }

            if($action == "device-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        if ($filter_status === 'connected') {
                            $where[] = "updated_date >= (NOW() - INTERVAL 6 MINUTE)";
                        } elseif ($filter_status === 'disconnected') {
                            $where[] = "updated_date < (NOW() - INTERVAL 6 MINUTE)";
                        }
                    }
                    
                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( name LIKE '%$search_input%' OR model LIKE '%$search_input%' OR android_level LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $device_brand_sql = (($global_user_response['response'][0]['role'] ?? '') === 'admin') ? '' : ' AND brand_id = "'.escape_string((string)($global_response_brand['response'][0]['brand_id'] ?? '')).'"';
                    $response_result = json_decode(getData($db_prefix.'device',' WHERE '.$where_sql.' status ="used" AND (android_level IS NULL OR android_level <> "iOS") '.$device_brand_sql.' '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        require_once __DIR__ . '/pp-companion-payments.php';
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $is_connected = !empty($row['updated_date']) && $row['updated_date'] !== '--'
                                && (strtotime(getCurrentDatetime('Y-m-d H:i:s')) - strtotime((string)$row['updated_date'])) <= 360;
                            $response[] = [
                                "id"                  => $row['device_id'],
                                "db_id"               => $row['id'],
                                "name"                => $row['name'],
                                "model"               => $row['model'],
                                "android_level"       => $row['android_level'],
                                "app_version"         => ($row['app_version'] ?? '') === '--' ? '' : ($row['app_version'] ?? ''),
                                "device_info"         => ppGetDeviceInfo($row),
                                "status"              => $row['status'],
                                "connection_status"   => $is_connected ? 'connected' : 'disconnected',
                                "can_review_payments" => ppDeviceCanReviewPayments((string)$row['device_id']),
                                "created_date"        => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"        => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "last_sync"           => ($row['last_sync'] == "--") ? '' : convertUTCtoUserTZ($row['last_sync'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'device',' WHERE '.$where_sql.' status ="used" AND (android_level IS NULL OR android_level <> "iOS") '.$device_brand_sql.' '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "device-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'device','WHERE device_id = "'.$ItemID.'"'),true);
                    if($response_brand['status'] == true && !ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $ItemID, $global_response_brand['response'][0]['brand_id'] ?? '')){
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this device.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if($response_brand['status'] == true){
                        $condition = "device_id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'device', $condition);

                        $condition = "device_id = '".$response_brand['response'][0]['device_id']."'"; 
                        
                        deleteData($db_prefix.'balance_verification', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Device Deleted', 'message' => 'The selected device have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "device-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'device','WHERE device_id = "'.$itemID.'"'),true);
                            if($response_brand['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $itemID, $global_response_brand['response'][0]['brand_id'] ?? '')){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "device_id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'device', $condition);

                                        $condition = "device_id = '".$response_brand['response'][0]['device_id']."'"; 
                                        
                                        deleteData($db_prefix.'balance_verification', $condition);
                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Devices '.$actionID, 'message' => 'The selected devices have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No devices selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "device-connect-info"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'connect', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    try {
                        $otp = ppCreateCompanionPairing(connectDatabase(), $db_prefix, (string) $pp_admin,
                            (string) ($global_response_brand['response'][0]['brand_id'] ?? ''));
                        echo ppAdminAuditJson(['status' => 'true', 'otp' => $otp, 'csrf_token' => $new_csrf_token]);
                    } catch (Throwable $error) {
                        error_log('Could not create companion pairing code.');
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Pairing unavailable',
                            'message' => 'Could not generate a pairing code. Try again.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "device-iphone-status" || $action == "device-iphone-generate" || $action == "device-iphone-disable"){
                if($global_user_login == true){
                    $permArr = json_decode($global_response_permission['response'][0]['permission'], true);
                    $roleStr = $global_user_response['response'][0]['role'];
                    $needPerm = 'connect';
                    if (!canAccessPage($permArr, 'device', $roleStr) || ($needPerm && !hasPermission($permArr, 'device', $needPerm, $roleStr))) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $brandId = (string) ($global_response_brand['response'][0]['brand_id'] ?? 'default');
                    $envSecretKey = 'ios-shortcut-secret-' . $brandId;
                    $envDevKey    = 'ios-shortcut-device-' . $brandId;
                    $baseEndpoint = $site_url . 'api/iphone/sms/';

                    if ($action === 'device-iphone-status') {
                        $savedSecret = trim((string)get_env($envSecretKey, 'both'));
                        $savedDevId  = trim((string)get_env($envDevKey, 'both'));
                        $enabled = false;
                        if ($savedSecret !== '' && $savedSecret !== '--' && $savedDevId !== '' && $savedDevId !== '--') {
                            $chk = json_decode(getData($db_prefix . 'device', "WHERE device_id = '" . escape_string($savedDevId) . "' AND status = 'used'"), true);
                            $enabled = !empty($chk['status']) && !empty($chk['response']);
                        }
                        echo json_encode([
                            'status'       => 'true',
                            'enabled'      => $enabled,
                            'endpoint_url' => $enabled ? ($baseEndpoint . $savedSecret) : '',
                            'csrf_token'   => $new_csrf_token
                        ]);
                        exit();
                    }

                    if ($action === 'device-iphone-disable') {
                        $savedDevId = trim((string)get_env($envDevKey, 'both'));
                        if ($savedDevId !== '' && $savedDevId !== '--') {
                            deleteData($db_prefix . 'device', "device_id = '" . escape_string($savedDevId) . "'");
                        }
                        set_env($envSecretKey, '--', 'both');
                        set_env($envDevKey, '--', 'both');
                        echo ppAdminAuditJson([
                            'status'     => 'true',
                            'enabled'    => false,
                            'title'      => 'iPhone Sync Disabled',
                            'message'    => 'iPhone Shortcuts sync has been turned off.',
                            'csrf_token' => $new_csrf_token
                        ]);
                        exit();
                    }

                    try {
                        $db = connectDatabase();
                        $secTable = ppSecurityTable($db, $db_prefix);
                        $brandLinkTable = ppCompanionBrandTable($db, $db_prefix);
                        $token = bin2hex(random_bytes(32));
                        $selector = substr($token, 0, 15);
                        if (!ppClaimSecurityRequest($db, $secTable, 'device', hash('sha256', $selector), hash('sha256', $token))) {
                            throw new RuntimeException('Could not allocate iPhone secret.');
                        }
                        $now = getCurrentDatetime('Y-m-d H:i:s');
                        $oldDevId = trim((string)get_env($envDevKey, 'both'));
                        $reused = false;
                        if ($oldDevId !== '' && $oldDevId !== '--') {
                            $chk = json_decode(getData($db_prefix . 'device', "WHERE device_id = '" . escape_string($oldDevId) . "' AND status = 'used'"), true);
                            if (!empty($chk['status']) && !empty($chk['response'])) {
                                $upd = $db->prepare("UPDATE `{$db_prefix}device` SET otp = ?, updated_date = ? WHERE device_id = ?");
                                $upd->execute([$selector, $now, $oldDevId]);
                                $devId = $oldDevId;
                                $reused = true;
                            }
                        }
                        if (!$reused) {
                            $devId = generateItemID();
                            $stmt = $db->prepare("INSERT INTO `{$db_prefix}device` (d_id, device_id, otp, name, model, android_level, app_version, status, created_date, updated_date)
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'used', ?, ?)");
                            $stmt->execute([(string)$pp_admin, $devId, $selector, 'iPhone (Shortcuts)', 'iPhone (iOS Shortcuts)', 'iOS', 'Shortcuts', $now, $now]);
                            $rowId = $db->lastInsertId();
                            if ($brandId !== '' && $brandId !== 'default' && $rowId) {
                                $scope = $db->prepare("INSERT INTO $brandLinkTable (device_row, brand_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE brand_id = VALUES(brand_id)");
                                $scope->execute([$rowId, $brandId]);
                            }
                        }
                        set_env($envSecretKey, $token, 'both');
                        set_env($envDevKey, $devId, 'both');
                        echo ppAdminAuditJson([
                            'status'       => 'true',
                            'enabled'      => true,
                            'title'        => $reused ? 'Secret Regenerated' : 'iPhone Sync Enabled',
                            'message'      => $reused ? 'New endpoint URL generated. Update your iPhone Shortcut.' : 'Copy the Endpoint URL into Apple Shortcuts to start syncing.',
                            'endpoint_url' => $baseEndpoint . $token,
                            'csrf_token'   => $new_csrf_token
                        ]);
                    } catch (Throwable $error) {
                        error_log('Could not generate iPhone secret: ' . $error->getMessage());
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Setup Failed', 'message' => 'Could not generate iPhone secret. Please try again.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $d_id = escape_string($_POST['d_id'] ?? '');
                    $brand_id = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($d_id !== '' && !ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $d_id, $brand_id)) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You do not have access to this device.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if ($d_id !== '' && $brand_id !== '' && function_exists('ppAutoSyncDeviceBalanceVerifications')) {
                        ppAutoSyncDeviceBalanceVerifications($brand_id, $d_id);
                    }
                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }
                    
                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( sender_key LIKE '%$search_input%' OR type LIKE '%$search_input%' OR current_balance LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'balance_verification',' WHERE '.$where_sql.' device_id = "'.$d_id.'" AND type != "Bank" AND status NOT IN ("--") '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            if (function_exists('ppResolveBalanceMethodLabel')) {
                                $resolved = ppResolveBalanceMethodLabel($brand_id, (string)$row['sender_key'], (string)$row['type']);
                                $payment_method = $resolved['badge'];
                                $currency = $resolved['currency'];
                            } else {
                                $provider = senderWhitelist(null, $row['sender_key']);
                                $payment_method = $provider ? $provider['name'] : strtoupper((string)$row['sender_key']);
                                $currency = $provider ? $provider['currency'] : 'BDT';
                            }

                            $response[] = [
                                "id"   => $row['id'],
                                "simslot"   => $row['simslot'],
                                "payment_method"   => $payment_method,
                                "payment_type"   => $row['type'],
                                "current_balance"   => money_round($row['current_balance'], 2),
                                "status"   => $row['status'],
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'balance_verification',' WHERE '.$where_sql.' device_id = "'.$d_id.'" AND type != "Bank" AND status NOT IN ("--") '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'balance_verification','WHERE id = "'.$itemID.'"'),true);
                            if($response_brand['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $response_brand['response'][0]['device_id'] ?? '', $global_response_brand['response'][0]['brand_id'] ?? '')){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'balance_verification', $condition);

                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'balance_verification', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'balance_verification', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Balance verifications '.$actionID, 'message' => 'The selected balance verifications have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No balance verifications selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'balance_verification','WHERE id = "'.$ItemID.'"'),true);
                    if($response_brand['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $response_brand['response'][0]['device_id'] ?? '', $global_response_brand['response'][0]['brand_id'] ?? '')){
                        $condition = "id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'balance_verification', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Balance Verification Deleted', 'message' => 'The selected balance verification have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $d_id = escape_string($_POST['d_id'] ?? '');
                    $sender_key = escape_string($_POST['sender_key'] ?? '');
                    $payment_type = escape_string($_POST['payment_type'] ?? '');
                    $simslot = escape_string($_POST['simslot'] ?? '');
                    $current_balance = escape_string($_POST['current_balance'] ?? '');
                    $balance_verification_status = escape_string($_POST['balance_verification_status'] ?? '');

                    if($sender_key == "" || $payment_type == "" || $simslot == "" || $current_balance == "" || $balance_verification_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if($balance_verification_status == "active" || $balance_verification_status == "inactive"){

                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $response = json_decode(getData($db_prefix.'device','WHERE device_id ="'.$d_id.'" AND status ="used"'),true);
                        if($response['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $d_id, $global_response_brand['response'][0]['brand_id'] ?? '')){
                            $responseCheck = json_decode(getData($db_prefix.'balance_verification','WHERE device_id ="'.$d_id.'" AND sender_key ="'.$sender_key.'" AND type ="'.$payment_type.'"'),true);
                            if($responseCheck['status'] == true){
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Entry', 'message' => 'A record with this info already exists.' , 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            $columns = ['device_id', 'sender_key', 'type', 'current_balance', 'simslot', 'status', 'created_date', 'updated_date'];
                            $values = [$d_id, $sender_key, $payment_type, money_sanitize($current_balance), $simslot, $balance_verification_status, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                            insertData($db_prefix.'balance_verification', $columns, $values);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Balance Verification Created', 'message' => 'The balance verification has been created successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-iupdate"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');
                    $balance = escape_string($_POST['balance'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'balance_verification','WHERE id = "'.$ItemID.'"'),true);
                    if($response_brand['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $response_brand['response'][0]['device_id'] ?? '', $global_response_brand['response'][0]['brand_id'] ?? '')){
                        if($balance == ""){
                            $balance = 0;
                        }

                        $columns = ['current_balance', 'updated_date'];
                        $values = [money_sanitize($balance),  getCurrentDatetime('Y-m-d H:i:s')];
                        $condition = "id = '".$ItemID."'"; 
                        
                        updateData($db_prefix.'balance_verification', $columns, $values, $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Balance Verification Updated', 'message' => 'The selected balance verification have been updated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-info-byID"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'balance_verification','WHERE id = "'.$ItemID.'"'),true);
                    if($response_brand['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $response_brand['response'][0]['device_id'] ?? '', $global_response_brand['response'][0]['brand_id'] ?? '')){
                        echo json_encode(['status' => 'true', 'sender_key' => $response_brand['response'][0]['sender_key'], 'type' => $response_brand['response'][0]['type'], 'current_balance' => money_round($response_brand['response'][0]['current_balance'], 2), 'simslot' => $response_brand['response'][0]['simslot'], 'istatus' => $response_brand['response'][0]['status'], 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "balance-verification-update"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'device', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'device', 'balance_verification_for', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $itemID = escape_string($_POST['itemID'] ?? '');
                    $sender_key = escape_string($_POST['sender_key'] ?? '');
                    $payment_type = escape_string($_POST['payment_type'] ?? '');
                    $simslot = escape_string($_POST['simslot'] ?? '');
                    $current_balance = escape_string($_POST['current_balance'] ?? '');
                    $balance_verification_status = escape_string($_POST['balance_verification_status'] ?? '');

                    if($sender_key == "" || $payment_type == "" || $simslot == "" || $current_balance == "" || $balance_verification_status == ""){
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if($balance_verification_status == "active" || $balance_verification_status == "inactive"){

                        }else{
                            echo ppAdminAuditJson(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $response = json_decode(getData($db_prefix.'balance_verification','WHERE id ="'.$itemID.'"'),true);
                        if($response['status'] == true && ppAuditCanAccessDevice($global_user_response['response'][0], $db_prefix, $response['response'][0]['device_id'] ?? '', $global_response_brand['response'][0]['brand_id'] ?? '')){
                            $responseCheck = json_decode(getData($db_prefix.'balance_verification','WHERE device_id ="'.$response['response'][0]['device_id'].'" AND sender_key ="'.$sender_key.'" AND type ="'.$payment_type.'"'),true);
                            if($responseCheck['status'] == true){
                                if($responseCheck['response'][0]['id'] == $itemID){

                                }else{
                                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Duplicate Entry', 'message' => 'A record with this info already exists.' , 'csrf_token' => $new_csrf_token]);
                                    exit();
                                }
                            }

                            $columns = ['sender_key', 'type', 'current_balance', 'simslot', 'status', 'updated_date'];
                            $values = [$sender_key, $payment_type, money_sanitize($current_balance), $simslot, $balance_verification_status, getCurrentDatetime('Y-m-d H:i:s')];

                            $condition = "id = '".$itemID."'"; 
                            
                            updateData($db_prefix.'balance_verification', $columns, $values, $condition);

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Balance Verification Updated', 'message' => 'The balance verification has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            
            if (in_array($action, ['sms-data-list', 'sms-data-info-byID', 'sms-data-create', 'sms-data-edit', 'sms-data-delete', 'sms-data-bulk-action'], true)) {
                require __DIR__.'/pp-sms-data.php';
                exit;
            }
            if($action == "brand-telegram-save"){
                if($global_user_login == true){
                    $tgPerms = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
                    $tgRole = $global_user_response['response'][0]['role'] ?? 'staff';
                    if (!canAccessPage($tgPerms, 'brand_settings', $tgRole) || !hasPermission($tgPerms, 'brand_settings', 'edit', $tgRole)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to update Telegram alert settings.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
                    $tgStatus    = (($_POST['telegram_alert_status'] ?? 'disabled') === 'enabled') ? 'enabled' : 'disabled';
                    $tgToken     = trim((string)($_POST['telegram_bot_token'] ?? ''));
                    if ($tgToken === '') $tgToken = trim((string)get_env('telegram_bot_token', $activeBrandId));
                    $tgChatId    = trim((string)($_POST['telegram_chat_id'] ?? ''));
                    if ($tgChatId === '' && $tgStatus === 'enabled') $tgChatId = trim((string)get_env('telegram_chat_id', $activeBrandId));
                    $tgCompleted = (($_POST['telegram_alert_completed'] ?? '1') === '1') ? '1' : '0';
                    $tgPending   = (($_POST['telegram_alert_pending'] ?? '1') === '1') ? '1' : '0';
                    $tgTwoWay    = (($_POST['telegram_two_way_enabled'] ?? '0') === '1') ? '1' : '0';
                    $tgConfirm   = (($_POST['telegram_confirm_actions'] ?? '1') === '1') ? '1' : '0';

                    if ($tgStatus === 'enabled') {
                        if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $tgToken)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Bot Token', 'message' => 'Please enter a valid Telegram Bot Token from @BotFather.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $chatParts = preg_split('/[\s,;]+/', $tgChatId) ?: [];
                        $validChats = [];
                        foreach ($chatParts as $cp) {
                            $cp = trim($cp);
                            if ($cp === '') continue;
                            if (!preg_match('/^(-?\d{5,20}|@[A-Za-z0-9_]{5,64})$/', $cp)) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Chat ID', 'message' => 'Invalid Chat ID "' . $cp . '". Use numeric IDs, group IDs (-100...), or @channel separated by commas.', 'csrf_token' => $new_csrf_token]);
                                exit();
                            }
                            $validChats[$cp] = $cp;
                        }
                        if (empty($validChats)) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Chat ID', 'message' => 'Please enter at least one valid numeric Chat ID or @channel username.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $tgChatId = implode(', ', array_values($validChats));
                    }

                    $prevTwoWay = get_env('telegram_two_way_enabled', $activeBrandId, '0') === '1';
                    $prevWebhookActive = get_env('telegram_webhook_active', $activeBrandId, '0') === '1';

                    set_env('telegram_alert_status', $tgStatus, $activeBrandId);
                    set_env('telegram_bot_token', $tgToken !== '' ? $tgToken : '--', $activeBrandId);
                    set_env('telegram_chat_id', $tgChatId !== '' ? $tgChatId : '--', $activeBrandId);
                    set_env('telegram_alert_completed', $tgCompleted, $activeBrandId);
                    set_env('telegram_alert_pending', $tgPending, $activeBrandId);
                    set_env('telegram_two_way_enabled', $tgTwoWay, $activeBrandId);
                    set_env('telegram_confirm_actions', $tgConfirm, $activeBrandId);

                    $wantWebhook = ($tgStatus === 'enabled' && $tgTwoWay === '1');
                    $saveMsg = 'Telegram payment alert settings have been updated.';
                    $webhookActiveNow = $prevWebhookActive;

                    if ($wantWebhook || ($prevTwoWay && $tgToken !== '')) {
                        require_once __DIR__ . '/pp-telegram-bot.php';
                        $whRes = ppTelegramSyncWebhook($activeBrandId, $site_url, $wantWebhook, $tgToken);
                        if ($wantWebhook) {
                            if (!empty($whRes['ok'])) {
                                $webhookActiveNow = true;
                                $saveMsg = 'Telegram settings saved & 2-Way Bot Webhook registered!';
                            } else {
                                $webhookActiveNow = false;
                                $saveMsg = 'Settings saved, but 2-Way Webhook could not register: ' . ($whRes['error'] ?? 'Unknown error');
                            }
                        } else {
                            $webhookActiveNow = false;
                        }
                    } else {
                        set_env('telegram_webhook_active', '0', $activeBrandId);
                        $webhookActiveNow = false;
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Settings Saved', 'message' => $saveMsg, 'webhook_active' => $webhookActiveNow, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "brand-telegram-test"){
                if($global_user_login == true){
                    $tgPerms = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
                    $tgRole = $global_user_response['response'][0]['role'] ?? 'staff';
                    if (!canAccessPage($tgPerms, 'brand_settings', $tgRole) || !hasPermission($tgPerms, 'brand_settings', 'edit', $tgRole)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to test Telegram alerts.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
                    $tgToken  = trim((string)($_POST['telegram_bot_token'] ?? ''));
                    $tgChatId = trim((string)($_POST['telegram_chat_id'] ?? ''));
                    $res = ppSendTelegramAlert(
                        $activeBrandId,
                        'Test Payment Alert',
                        '100.00 BDT | bKash Personal | Test Connection',
                        'test',
                        ['status' => 'enabled', 'bot_token' => $tgToken, 'chat_id' => $tgChatId]
                    );
                    if (!empty($res['ok'])) {
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Test Alert Sent', 'message' => 'Test notification delivered to your Telegram chat.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Delivery Failed', 'message' => (string)($res['error'] ?? 'Could not deliver message to Telegram.'), 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "brand-rotate-webhook-secret"){
                if($global_user_login == true){
                    $apiPerms = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
                    $apiRole = $global_user_response['response'][0]['role'] ?? 'staff';
                    if (!canAccessPage($apiPerms, 'brand_settings', $apiRole) || !hasPermission($apiPerms, 'api_settings', 'edit', $apiRole)) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to rotate the webhook signing secret.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
                    if ($activeBrandId === '') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid active brand.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $newSecret = bin2hex(random_bytes(32));
                    set_env('webhook-signing-secret', $newSecret, $activeBrandId);
                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Secret Rotated', 'message' => 'A new webhook signing secret has been generated for this brand.', 'secret' => $newSecret, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-defaultLinkLogo"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $max_file_size = 2 * 1024 * 1024; 
                    $logo_upload = json_decode(uploadImage($_FILES['logo_file']?? null, $max_file_size), true);

                    if($logo_upload['status'] == true){
                        $logo_url = $site_url.'pp-media/storage/'.$logo_upload['file'];
                        
                        $old_logo = get_env('payment-link-default-logo', $global_response_brand['response'][0]['brand_id']);
                        if(!empty($old_logo) && strpos($old_logo, 'pp-media/storage/') !== false) {
                            $old_file = str_replace($site_url.'pp-media/storage/', '', $old_logo);
                            deleteImage($old_file);
                        }

                        set_env('payment-link-default-logo', $logo_url, $global_response_brand['response'][0]['brand_id']);
                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Logo Updated', 'message' => 'The default payment link logo has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Upload Failed', 'message' => $logo_upload['message'] ?? 'Failed to upload logo.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-removeDefaultLogo"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $old_logo = get_env('payment-link-default-logo', $global_response_brand['response'][0]['brand_id']);
                    if(!empty($old_logo) && strpos($old_logo, 'pp-media/storage/') !== false) {
                        $old_file = str_replace($site_url.'pp-media/storage/', '', $old_logo);
                        deleteImage($old_file);
                    }
                    
                    set_env('payment-link-default-logo', '--', $global_response_brand['response'][0]['brand_id']);
                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Logo Removed', 'message' => 'The default link logo has been removed successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-defaultLinkCurrency"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $DefaultCurrency = escape_string($_POST['DefaultCurrency'] ?? '');

                    set_env('payment-link-default-currency', $DefaultCurrency, $global_response_brand['response'][0]['brand_id']);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Default Currency Updated', 'message' => 'The default payment link currency has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "payment-link-regenerate-code"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])
                        || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $activeBrandId = (string)($global_response_brand['response'][0]['brand_id'] ?? '');
                    $currentCode   = (string)get_env('payment-link-default-code', $activeBrandId);
                    $pdo           = connectDatabase();
                    $newCode       = '';
                    for ($attempt = 0; $attempt < 20; $attempt++) {
                        $cand = generateOrderID(6);
                        if ($cand === $currentCode) continue;
                        $stmt = $pdo->prepare("SELECT brand_id FROM `{$db_prefix}env` WHERE option_name = 'payment-link-default-code' AND value = ? LIMIT 1");
                        $stmt->execute([$cand]);
                        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                            $newCode = $cand;
                            break;
                        }
                    }
                    if ($newCode === '') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Error', 'message' => 'Could not generate a unique link code. Please try again.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    set_env('payment-link-default-code', $newCode, $activeBrandId);
                    $newUrl = $site_url . $path_payment_link . '/default/' . $newCode;
                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Link Regenerated', 'message' => 'Default payment link URL has been updated.', 'code' => $newCode, 'url' => $newUrl, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-defaultLinkFields"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brand_id_target = $global_response_brand['response'][0]['brand_id'];
                    $collect_name  = (!empty($_POST['collect_name']) && $_POST['collect_name'] === '1') ? '1' : '0';
                    $collect_email = (!empty($_POST['collect_email']) && $_POST['collect_email'] === '1') ? '1' : '0';
                    $collect_phone = (!empty($_POST['collect_phone']) && $_POST['collect_phone'] === '1') ? '1' : '0';

                    set_env('payment-link-default-collect-name', $collect_name, $brand_id_target);
                    set_env('payment-link-default-collect-email', $collect_email, $brand_id_target);
                    set_env('payment-link-default-collect-phone', $collect_phone, $brand_id_target);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Customer Fields Updated', 'message' => 'Default payment link customer fields have been saved.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "paymentLink-defaultLinkStatus"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', $global_user_response['response'][0]['role'])
                        || !hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'payment_link', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    $brand_id_target = $global_response_brand['response'][0]['brand_id'];
                    $newStatus = (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
                    set_env('payment-link-default-status', $newStatus, $brand_id_target);
                    $titleMsg = $newStatus === 'active' ? 'Default Link Activated' : 'Default Link Paused';
                    $bodyMsg  = $newStatus === 'active' ? 'Your default payment link is now live for customers.' : 'Your default payment link has been temporarily paused.';
                    echo ppAdminAuditJson(['status' => 'true', 'title' => $titleMsg, 'message' => $bodyMsg, 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "themes-new-active"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'theme_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $slug = escape_string($_POST['slug'] ?? '');
                    if (!preg_match('/^[a-z0-9][a-z0-9\-]{0,60}$/', $slug)
                        || !file_exists(__DIR__ . '/../pp-modules/pp-themes/' . $slug . '/class.php')) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Invalid Theme', 'message' => 'The selected theme does not exist.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $columns = ['theme', 'updated_date'];
                    $values = [$slug, getCurrentDatetime('Y-m-d H:i:s')];

                    $condition = "id = '".$global_response_brand['response'][0]['id']."'"; 
                    
                    updateData($db_prefix.'brands', $columns, $values, $condition);

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Theme Activated', 'message' => 'The theme has been activated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "theme-setting-update"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'brand_settings', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'theme_settings', 'edit', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $themeSlug = $global_response_brand['response'][0]['theme'];

                    foreach($_POST as $key=>$value){
                        if(in_array($key,['action','csrf_token','analytics_code'], true)) continue;
                        if (!preg_match('/^[A-Za-z0-9_\-]{1,80}$/', (string)$key)) continue;

                        $optionName = $themeSlug.'-'.$key;

                        
                        if(is_array($value)){
                            $value = json_encode($value);
                        }

                        
                        if(!isset($_POST[$key]) && strpos($key, 'is_')===0){
                            $value = 0;
                        }

                        set_env($optionName, $value, $global_response_brand['response'][0]['brand_id']);  
                    }

                    foreach ($_FILES as $key => $file) {
                        
                        if (empty($file['name'])) continue;

                        $max_file_size = 5 * 1024 * 1024; 

                        $optionName = $themeSlug.'-'.$key;
                        
                        $mediaUpload = json_decode(uploadImage($_FILES[$key] ?? null, $max_file_size), true);
                        if($mediaUpload['status'] == true){
                            set_env($optionName, $site_url.'pp-media/storage/'.$mediaUpload['file'], $global_response_brand['response'][0]['brand_id']);
                        }
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Theme Setting Updated', 'message' => 'The theme setting has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "transaction-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    $tabType = escape_string($_POST['tabType'] ?? '');

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($tabType !== "all") {
                        $where[] = "status = '{$tabType}'";
                    }

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( ref LIKE '%$search_input%' OR customer_info LIKE '%$search_input%' OR trx_id LIKE '%$search_input%' OR gateway_id LIKE '%$search_input%' OR sender LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'transaction',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND status NOT IN ("initiated") '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $customer_info = json_decode($row['customer_info'], true);

                            $response_currency = json_decode(getData($db_prefix.'currency',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND code = "'.$row['currency'].'"'),true);

                            $currency = $response_currency['response'][0]['symbol'] ?? '';

                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$row['gateway_id'].'"'),true);

                            $gateway = $response_gateway['response'][0]['name'] ?? '';

                            $amount = money_sanitize($row['amount']);
                            $processing_fee = money_sanitize($row['processing_fee']);
                            $discount = money_sanitize($row['discount_amount']);

                            $net = money_sub(money_add($amount, $processing_fee), $discount);

                            $metadata = json_decode($row['metadata'] ?? '{}', true);
                            $is_temporary = isset($metadata['is_temporary']) && $metadata['is_temporary'] == 1;

                            $response[] = [
                                "id"    => $row['ref'],
                                "c_id"   => $customer_info['id']     ?? 'N/A',
                                "name"   => $customer_info['name']   ?? 'Unknown',
                                "email"   => $customer_info['email']  ?? '',
                                "mobile"  => $customer_info['mobile'] ?? '',
                                "status"  => $row['status'],
                                "gateway"  => $gateway,
                                "trx_id"  => ($row['trx_id'] == '--' || $row['trx_id'] == '') ? '': $row['trx_id'],
                                "net_amount" => $currency . money_round($net, 2),
                                "amount"     => $currency . money_round($amount, 2),
                                "is_temporary" => $is_temporary,
                                "created_date"     => convertUTCtoUserTZ($row['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A"),
                                "updated_date"     => convertUTCtoUserTZ($row['updated_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'transaction',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND status NOT IN ("initiated") '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $total_revenue = '0';
                        $total_successful = 0;
                        $total_pending = 0;
                        $total_failed = 0;

                        if (!empty($count_data['response'])) {
                            foreach ($count_data['response'] as $crow) {
                                if ($crow['status'] === 'completed') {
                                    $total_successful++;
                                    $c_net = money_sub(money_add($crow['amount'], $crow['processing_fee']), $crow['discount_amount']);
                                    $total_revenue = money_add($total_revenue, $c_net);
                                } elseif ($crow['status'] === 'pending') {
                                    $total_pending++;
                                } elseif ($crow['status'] === 'canceled' || $crow['status'] === 'refunded') {
                                    $total_failed++;
                                }
                            }
                        }
                        
                        
                        $summary_currency = '৳'; 
                        if (!empty($response)) {
                            
                            $summary_currency = preg_replace('/[0-9.,]/', '', $response[0]['net_amount']) ?: '৳';
                        }
                        $formatted_revenue = trim($summary_currency) . ' ' . money_round($total_revenue, 2);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        $summary = [
                            'revenue' => $formatted_revenue,
                            'successful' => $total_successful,
                            'pending' => $total_pending,
                            'failed' => $total_failed
                        ];

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination, 'summary' => $summary, 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if ($action === 'transaction-bulk-action') {
                $bulkAuthenticated = $global_user_login;
                $bulkUser = $global_user_response['response'][0] ?? [];
                $bulkBrand = $global_response_brand['response'][0] ?? [];
                $bulkPermissions = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true);
                $bulkAction = escape_string($_POST['actionID'] ?? '');
                $bulkSelected = json_decode($_POST['selected_ids'] ?? '[]', true);
                $bulkReviewBrand = null;
                $bulkCsrf = $new_csrf_token;
                $bulkRespond = static function (array $result): void { echo ppAdminAuditJson($result); };
                require __DIR__ . '/pp-transaction-bulk-action.php';
            }

            if($action == "transaction-quick-view"){
                if($global_user_login == true && !canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', $global_user_response['response'][0]['role'])){
                    echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action.', 'csrf_token' => $new_csrf_token]);
                    exit();
                }
                if($global_user_login == true){
                    $t_id = escape_string($_POST['t_id'] ?? '');
                    $response_transaction = json_decode(getData($db_prefix.'transaction',' WHERE ref = "'.$t_id.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                    if($response_transaction['status'] == true){
                        $row = $response_transaction['response'][0];
                        $customer_info = json_decode($row['customer_info'], true) ?: [];

                        $amount_val     = (float)($row['amount'] ?? 0);
                        $fee_val        = (float)($row['processing_fee'] ?? 0);
                        $discount_val   = (float)($row['discount_amount'] ?? 0);
                        $net_val        = isset($row['net_amount']) ? (float)$row['net_amount'] : ($amount_val + $fee_val - $discount_val);

                        $amount_fmt     = number_format($amount_val, 2, '.', '');
                        $net_amount_fmt = number_format($net_val, 2, '.', '');
                        $fee_fmt        = number_format($fee_val, 2, '.', '');
                        $discount_fmt   = number_format($discount_val, 2, '.', '');
                        $currency_esc   = htmlspecialchars((string)($row['currency'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $ref_esc        = htmlspecialchars((string)($row['ref'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $brand_name_esc = htmlspecialchars((string)($global_response_brand['response'][0]['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $tz_str         = (($global_response_brand['response'][0]['timezone'] ?? '') === '--' || empty($global_response_brand['response'][0]['timezone'])) ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'];

                        $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$row['gateway_id'].'"'),true);
                        $gateway_raw  = $response_gateway['response'][0]['display'] ?? ($response_gateway['response'][0]['name'] ?? 'Unknown');
                        if ($gateway_raw === '' || $gateway_raw === '--') $gateway_raw = $response_gateway['response'][0]['name'] ?? 'Unknown';
                        $gateway_esc  = htmlspecialchars((string)$gateway_raw, ENT_QUOTES, 'UTF-8');

                        $status_raw = strtolower((string)($row['status'] ?? 'unknown'));
                        $status_cls = 'default';
                        if ($status_raw === 'completed') $status_cls = 'completed';
                        elseif ($status_raw === 'pending') $status_cls = 'pending';
                        elseif ($status_raw === 'refunded') $status_cls = 'refunded';
                        elseif ($status_raw === 'canceled') $status_cls = 'canceled';

                        $trx_raw    = (string)($row['trx_id'] ?? '');
                        $trx_clean  = ($trx_raw !== '' && $trx_raw !== '--') ? $trx_raw : '';
                        $sender_raw = (string)($row['sender'] ?? '');
                        $sender_clean = ($sender_raw !== '' && $sender_raw !== '--') ? $sender_raw : '';
                        $val_id_raw = (string)($row['validation_id'] ?? '');
                        $val_id_clean = ($val_id_raw !== '' && $val_id_raw !== '--') ? $val_id_raw : '';

                        $cust_name  = !empty($customer_info['name']) && $customer_info['name'] !== '--' ? htmlspecialchars($customer_info['name'], ENT_QUOTES, 'UTF-8') : 'Guest';
                        $cust_email = !empty($customer_info['email']) && $customer_info['email'] !== '--' ? htmlspecialchars($customer_info['email'], ENT_QUOTES, 'UTF-8') : '—';
                        $cust_phone = !empty($customer_info['mobile']) && $customer_info['mobile'] !== '--' ? htmlspecialchars($customer_info['mobile'], ENT_QUOTES, 'UTF-8') : '—';

                        $domain = 'Unknown';
                        $url_for_domain = (!empty($row['return_url']) && $row['return_url'] !== '--') ? $row['return_url'] : ((!empty($row['webhook_url']) && $row['webhook_url'] !== '--') ? $row['webhook_url'] : '');
                        if ($url_for_domain) {
                            $parsed = parse_url($url_for_domain, PHP_URL_HOST);
                            if ($parsed) $domain = $parsed;
                        }

                        $payment_link = $site_url.$path_payment_link.'/default/'.pp_get_default_payment_link_code($global_response_brand['response'][0]['brand_id']).'?id='.$row['ref'];
                        $payment_link_esc = htmlspecialchars($payment_link, ENT_QUOTES, 'UTF-8');
                        $return_url_esc = (empty($row['return_url']) || $row['return_url'] == '--') ? '—' : htmlspecialchars($row['return_url'], ENT_QUOTES, 'UTF-8');
                        $webhook_url_esc = (empty($row['webhook_url']) || $row['webhook_url'] == '--') ? '—' : htmlspecialchars($row['webhook_url'], ENT_QUOTES, 'UTF-8');
                        $created_fmt = convertUTCtoUserTZ($row['created_date'], $tz_str, "M d, Y h:i A");
                        $updated_fmt = convertUTCtoUserTZ($row['updated_date'], $tz_str, "M d, Y h:i A");

                        $metadata_decoded = (!empty($row['metadata']) && $row['metadata'] !== '--') ? json_decode($row['metadata'], true) : null;
                        $metadata_json = $metadata_decoded ? json_encode($metadata_decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '{}';

                        $copy_svg = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg>';
                        $ref_js = htmlspecialchars(json_encode((string)$row['ref']), ENT_QUOTES, 'UTF-8');
                        $trx_js = htmlspecialchars(json_encode($trx_clean), ENT_QUOTES, 'UTF-8');
                        $link_js = htmlspecialchars(json_encode($payment_link), ENT_QUOTES, 'UTF-8');

                        $html  = '<div class="txqv-wrap">';

                        
                        $html .= '<div class="txqv-hero">';
                        $html .= '<div class="txqv-hero-left">';
                        $html .= '<div class="txqv-amount-row"><span class="txqv-amount">'.$amount_fmt.'</span><span class="txqv-curr">'.$currency_esc.'</span><span class="txqv-status '.$status_cls.'"><span class="txqv-dot"></span>'.ucfirst($status_raw).'</span></div>';
                        $html .= '<div class="txqv-hero-right">';
                        $html .= '<div class="txqv-id-label">Invoice ID</div>';
                        $html .= '<div class="txqv-id-chip"><span>'.$ref_esc.'</span><button type="button" class="txqv-copy" onclick="pp_copy('.$ref_js.', \'Invoice ID copied!\', this)" title="Copy Invoice ID">'.$copy_svg.'</button></div>';
                        $html .= '</div>';
                        $html .= '</div>';

                        
                        $html .= '<div class="row g-3">';

                        
                        $html .= '<div class="col-md-6 d-flex flex-column gap-3">';

                        
                        $html .= '<div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">Financial Details</div>';
                        $html .= '<div class="txqv-kv-grid">';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Amount</span><span class="txqv-v">'.$amount_fmt.' '.$currency_esc.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Net Amount</span><span class="txqv-v txqv-v-green">'.$net_amount_fmt.' '.$currency_esc.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Processing Fee</span><span class="txqv-v">'.$fee_fmt.' '.$currency_esc.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Discount</span><span class="txqv-v">'.$discount_fmt.' '.$currency_esc.'</span></div>';
                        $html .= '</div></div>';

                        
                        $html .= '<div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">Payment &amp; Verification</div>';
                        $html .= '<div class="txqv-kv-grid">';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Payment Method</span><span class="txqv-v">'.$gateway_esc.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Sender Number</span><span class="txqv-v">'.($sender_clean !== '' ? htmlspecialchars($sender_clean, ENT_QUOTES, 'UTF-8') : '—').'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Transaction ID</span><span class="txqv-v txqv-v-inline">'.($trx_clean !== '' ? '<span>'.htmlspecialchars($trx_clean, ENT_QUOTES, 'UTF-8').'</span><button type="button" class="txqv-copy" onclick="pp_copy('.$trx_js.', \'Transaction ID copied!\', this)" title="Copy Trx ID">'.$copy_svg.'</button>' : '—').'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Validation ID</span><span class="txqv-v">'.($val_id_clean !== '' ? htmlspecialchars($val_id_clean, ENT_QUOTES, 'UTF-8') : '—').'</span></div>';
                        $html .= '</div></div>';

                        $html .= '</div>'; 

                        
                        $html .= '<div class="col-md-6 d-flex flex-column gap-3">';

                        
                        $html .= '<div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">Customer Details</div>';
                        $html .= '<div class="txqv-kv-grid">';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Customer Name</span><span class="txqv-v">'.$cust_name.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Phone Number</span><span class="txqv-v">'.$cust_phone.'</span></div>';
                        $html .= '<div class="txqv-kv txqv-kv-full"><span class="txqv-k">Email Address</span><span class="txqv-v">'.$cust_email.'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Origin Domain</span><span class="txqv-v">'.htmlspecialchars($domain, ENT_QUOTES, 'UTF-8').'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Integration</span><span class="txqv-v">API / Web</span></div>';
                        $html .= '</div></div>';

                        
                        $html .= '<div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">Timeline</div>';
                        $html .= '<div class="txqv-kv-grid">';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Created At</span><span class="txqv-v">'.htmlspecialchars($created_fmt, ENT_QUOTES, 'UTF-8').'</span></div>';
                        $html .= '<div class="txqv-kv"><span class="txqv-k">Last Updated</span><span class="txqv-v">'.htmlspecialchars($updated_fmt, ENT_QUOTES, 'UTF-8').'</span></div>';
                        $html .= '</div></div>';

                        $html .= '</div>'; 

                        
                        $html .= '<div class="col-12"><div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">URLs &amp; Endpoints</div>';
                        $html .= '<div class="txqv-url-list">';
                        $html .= '<div class="txqv-url-row"><span class="txqv-k">Payment Link</span><div class="txqv-v txqv-v-inline"><span class="txqv-url-text">'.$payment_link_esc.'</span><button type="button" class="txqv-copy" onclick="pp_copy('.$link_js.', \'Payment Link copied!\', this)" title="Copy Payment Link">'.$copy_svg.'</button></div></div>';
                        $html .= '<div class="txqv-url-row"><span class="txqv-k">Return URL</span><div class="txqv-v txqv-url-text">'.$return_url_esc.'</div></div>';
                        $html .= '<div class="txqv-url-row"><span class="txqv-k">Webhook URL</span><div class="txqv-v txqv-url-text">'.$webhook_url_esc.'</div></div>';
                        $html .= '</div></div></div>';

                        
                        $html .= '<div class="col-12"><div class="txqv-card">';
                        $html .= '<div class="txqv-card-head">Metadata (JSON)</div>';
                        $html .= '<pre class="txqv-pre"><code>'.htmlspecialchars($metadata_json, ENT_QUOTES, 'UTF-8').'</code></pre>';
                        $html .= '</div></div>';

                        $html .= '</div>'; 

                        
                        $html .= '<div class="txqv-footer">';
                        $html .= '<button type="button" class="txqv-btn" data-bs-dismiss="modal">Close</button>';
                        $html .= '<div class="txqv-footer-right">';

                        $allowIpn = hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', 'send_ipn', $global_user_response['response'][0]['role']);
                        if($allowIpn){
                            $html .= '<button type="button" class="txqv-btn secondary btnIpnItem-'.$ref_esc.'" onclick="ipnItem(\''.$ref_esc.'\')"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.876 13.61a4 4 0 1 0 6.124 3.39h6"/><path d="M15.066 20.502a4 4 0 1 0 1.934 -7.502c-.706 0 -1.424 .179 -2 .5l-3 -5.5"/><path d="M16 8a4 4 0 1 0 -8 0c0 1.506 .77 2.818 2 3.5l-3 5.5"/></svg> Trigger Webhook</button>';
                        }

                        $editUrlEsc = htmlspecialchars($site_url.$path_admin.'/transaction/edit?t_id='.$row['ref'], ENT_QUOTES, 'UTF-8');
                        $html .= '<button type="button" class="txqv-btn primary" onclick="$(\'#quickViewModal\').modal(\'hide\'); setTimeout(function(){ load_content(\'Edit Transaction\',\''.$editUrlEsc.'\',\'nav-item-transaction\'); }, 250);"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6"/><path d="M11 13l9 -9"/><path d="M15 4h5v5"/></svg> View Full Details</button>';
                        $html .= '</div></div>';
                        $html .= '</div>';

                        echo json_encode(['status' => 'true', 'html' => $html, 'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => 'false', 'message' => 'Transaction not found', 'csrf_token' => $new_csrf_token]);
                    }
                }
                exit();
            }

            if($action == "transaction-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', 'delete', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref AND brand_id = :brand', '* FROM', [':ref' => $ItemID, ':brand' => $global_response_brand['response'][0]['brand_id']]),true);
                    if($response_brand['status'] == true){
                        $condition = 'id = '.(int) $response_brand['response'][0]['id'].' AND brand_id = '.connectDatabase()->quote((string) $global_response_brand['response'][0]['brand_id']); 
                        
                        deleteData($db_prefix.'transaction', $condition);
                    }

                    echo ppAdminAuditJson(['status' => 'true', 'title' => 'Transaction Deleted', 'message' => 'The selected Transaction have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "transaction-ipn"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'transaction', 'send_ipn', $global_user_response['response'][0]['role'])) {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref AND brand_id = :brand', '* FROM', [':ref' => $ItemID, ':brand' => $global_response_brand['response'][0]['brand_id']]),true);
                    if($response_brand['status'] == true){
                        $metadata = json_decode($response_brand['response'][0]['metadata'], true) ?: [];

                        $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$response_brand['response'][0]['gateway_id'].'"'),true);

                        $gateway = $response_gateway['response'][0]['name'] ?? '';

                        $customer_info = json_decode($response_brand['response'][0]['customer_info'], true) ?: [];

                        $net = money_sub(money_add($response_brand['response'][0]['amount'], $response_brand['response'][0]['processing_fee']), $response_brand['response'][0]['discount_amount']);

                        $ipnData = [
                            "pp_id" => $response_brand['response'][0]['ref'],
                            "full_name" => $customer_info['name'] ?? 'N/A',
                            "email_address" => $customer_info['email'] ?? 'N/A',
                            "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                            "gateway" => $gateway,
                            "amount" => money_round($response_brand['response'][0]['amount']),
                            "fee" => money_round($response_brand['response'][0]['processing_fee']),
                            "discount_amount" => money_round($response_brand['response'][0]['discount_amount']),
                            "total" => money_round($net),
                            "local_net_amount" => money_round($response_brand['response'][0]['local_net_amount']),
                            "currency" => $response_brand['response'][0]['currency'],
                            "local_currency" => $response_brand['response'][0]['local_currency'] ?? $response_brand['response'][0]['currency'],
                            "metadata" => $metadata, 
                            "sender" => $response_brand['response'][0]['sender'],
                            "transaction_id" => $response_brand['response'][0]['trx_id'],
                            "status" => $response_brand['response'][0]['status'],
                            "date" => convertUTCtoUserTZ($response_brand['response'][0]['created_date'], ($global_response_brand['response'][0]['timezone'] === '--' || $global_response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $global_response_brand['response'][0]['timezone'], "M d, Y h:i A")
                        ];

                        if (isset($ipnData)) {
                            sendCustomerEmailReceipt($ipnData, $global_response_brand['response'][0] ?? $response_brand['response'][0] ?? []);
                        }

                        $whUrl = trim((string)($response_brand['response'][0]['webhook_url'] ?? ''));
                        if ($whUrl === '' || $whUrl === '--') {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'No Webhook URL', 'message' => 'No webhook URL is configured for this transaction.', 'csrf_token' => $new_csrf_token]);
                            exit();
                        }
                        $whPayloadJson = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
                        $whJobs = [['id' => 1, 'url' => $whUrl, 'payload' => $ipnData]];
                        $whResMap = sendIPNMultiDetailed($whJobs);
                        $whRes = $whResMap[1] ?? ['code' => 0, 'body' => ''];
                        $deliveryStatus = (int)($whRes['code'] ?? 0);
                        ppRecordWebhookDelivery((string)($response_brand['response'][0]['brand_id'] ?? ($global_response_brand['response'][0]['brand_id'] ?? '')), $whUrl, (string)$whPayloadJson, $deliveryStatus, (string)($whRes['body'] ?? ''), 1);
                    }

                    $delivered = isset($deliveryStatus) && $deliveryStatus >= 200 && $deliveryStatus < 300;
                    $failMsg = !isset($deliveryStatus)
                        ? 'Transaction not found.'
                        : ($deliveryStatus === 0
                            ? 'Webhook blocked or unreachable (HTTP 0). Ensure the URL is HTTPS and its domain is Active under Domains.'
                            : 'Destination returned HTTP ' . $deliveryStatus . '. Check your webhook endpoint.');
                    echo ppAdminAuditJson([
                        'status' => $delivered ? 'true' : 'false',
                        'title' => $delivered ? 'Webhook Delivered' : 'Webhook Not Delivered',
                        'message' => $delivered ? 'The destination accepted the notification (HTTP ' . $deliveryStatus . ').' : $failMsg,
                        'csrf_token' => $new_csrf_token
                    ]);
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "system-settings-update-setting"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_update', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $update_channel = escape_string($_POST['update_channel'] ?? '');
                        $automatic_update = escape_string($_POST['automatic_update'] ?? '');
                        $create_backup = escape_string($_POST['create_backup'] ?? '');

                        set_env('system-settings-update_channel', $update_channel);
                        set_env('system-settings-automatic_update', $automatic_update);
                        set_env('system-settings-create_backup', $create_backup);

                        echo ppAdminAuditJson(['status' => 'true', 'title' => 'Settings Updated', 'message' => 'Your changes have been saved successfully.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "system-settings-update-check"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!empty($pp_demo_mode)) {
                        echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_update', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        
                        echo json_encode(['status' => 'false', 'title' => 'Update Check Unavailable', 'message' => 'The legacy update source is not configured. Use the update page in System Settings.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "system-settings-update-download"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'Only the owner administrator can manage system updates.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_update', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $lasted_update_version = (string) get_env('last-update-version');
                        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,79}$/D', $lasted_update_version)) {
                            $lasted_update_version = '0';
                        }

                        if (version_compare($lasted_update_version, $professorpay_current_version['version_code'], '>')) {
                            $update_available = true;
                        }

                        if($update_available == true){
                            $url = "";

                            $saveDir =  __DIR__ . '/../../pp-media/storage/updates/';

                            if (!is_dir($saveDir)) {
                                mkdir($saveDir, 0755, true);
                            }

                            $saveTo = $saveDir . $lasted_update_version . '.zip';

                            
                            $ch = curl_init($url);
                            $fp = fopen($saveTo, 'w');

                            curl_setopt($ch, CURLOPT_FILE, $fp);          
                            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 
                            curl_setopt($ch, CURLOPT_FAILONERROR, true);    
                            curl_setopt($ch, CURLOPT_TIMEOUT, 120);        
                            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  

                            $success = curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            $error = curl_error($ch);

                            curl_close($ch);
                            fclose($fp);

                            if (!$success || $httpCode >= 400) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Download Failed', 'message' => 'The latest update could not be downloaded. Please check your internet connection or try again later.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo ppAdminAuditJson(['status' => 'true', 'title' => 'Update Downloaded', 'message' => 'The latest version has been downloaded successfully and is ready to be installed.', 'csrf_token' => $new_csrf_token]);
                            }
                        }else{
                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'System Up to Date', 'message' => 'Everything is up to date. No updates were found.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "system-settings-update-install"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo ppAdminAuditJson(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'Only the owner administrator can manage system updates.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_update', $global_user_response['response'][0]['role'])) {
                            echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $lasted_update_version = (string) get_env('last-update-version');
                        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,79}$/D', $lasted_update_version)) {
                            $lasted_update_version = '0';
                        }
                        $lasted_update_version_hash = get_env('last-update-version-hash');

                        if (version_compare($lasted_update_version, $professorpay_current_version['version_code'], '>')) {
                            $update_available = true;
                        }

                        if($update_available == true){
                            $root = realpath(__DIR__ . '/../../'); 
                            $storage = __DIR__ . '/../../pp-media/storage/';

                            $backupDir = $storage . 'backup/';

                            $zipFile   = $storage . "updates/$lasted_update_version.zip";

                            if (sha1_file($zipFile) !== $lasted_update_version_hash) {
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Update file checksum mismatch! Possible corruption or tampering.' , 'csrf_token' => $new_csrf_token]);
                                exit();
                            }

                            @mkdir($backupDir, 0755, true);

                            zipFolder($root, "$backupDir/".$professorpay_current_version['version_code'].".zip");

                            backupDatabasePDO("$backupDir/db_".$professorpay_current_version['version_code'].".sql");

                            $tempDir = null;
                            $maintenanceStarted = false;
                            $updateApplied = false;
                            try {
                                $tempDir = ppPrivateUpdateDirectory();
                                ppExtractSignedUpdate($zipFile, $tempDir, $root);
                                if (file_put_contents("$root/.maintenance", 'updating') === false) {
                                    throw new RuntimeException('Could not enable maintenance mode.');
                                }
                                $maintenanceStarted = true;
                                copyFolder($tempDir, $root);
                                if (is_file("$tempDir/update.sql")) runSql("$tempDir/update.sql");
                                $updateApplied = true;
                            } catch (Throwable $error) {
                                error_log('Signed system update was rejected or could not be applied.');
                                echo ppAdminAuditJson(['status' => 'false', 'title' => 'Update Rejected', 'message' => 'The signed package could not be verified or applied.', 'csrf_token' => $new_csrf_token]);
                            } finally {
                                if ($tempDir !== null) deleteFolder($tempDir);
                                if ($maintenanceStarted) unlink("$root/.maintenance");
                            }
                            if (!$updateApplied) exit;

                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'Installation Successful', 'message' => 'The latest version has been installed successfully. Your system is now up to date.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo ppAdminAuditJson(['status' => 'true', 'title' => 'System Up to Date', 'message' => 'Everything is up to date. No updates were found.', 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo ppAdminAuditJson(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "system-settings-import"){
                if($global_user_login == true){
                    if (!empty($pp_demo_mode)) {
                        echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'Only the owner administrator can import system packages.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'system_settings', 'manage_import', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!isset($_FILES['zip_file']) || $_FILES['zip_file']['error'] !== UPLOAD_ERR_OK) {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'Upload Failed',
                                'message' => 'No file uploaded or upload error occurred.',
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }

                        $uploadedFile = $_FILES['zip_file'];
                        $max_file_size = 100 * 1024 * 1024; 

                        if ($uploadedFile['size'] > $max_file_size) {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'File Too Large',
                                'message' => 'File exceeds maximum allowed size of 100MB.',
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }

                        $fileExt = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
                        if ($fileExt !== 'zip') {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'Invalid File',
                                'message' => 'Only ZIP files are allowed.',
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }

                        $zip = new ZipArchive;
                        if ($zip->open($uploadedFile['tmp_name']) !== true) {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'Invalid File',
                                'message' => 'Uploaded file is not a valid ZIP.',
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }
                        $zip->close();

                        $root    = realpath(__DIR__ . '/../../');
                        $storage = __DIR__ . '/../../pp-media/storage/';
                        $updatesDir = $storage . "import/";

                        if (!is_dir($storage)) mkdir($storage, 0755, true);
                        if (!is_dir($updatesDir)) mkdir($updatesDir, 0755, true);

                        $sanitizedName = pathinfo($uploadedFile['name'], PATHINFO_FILENAME);
                        $tempDir = $storage . "temp/" . $sanitizedName . "/";
                        if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);

                        $destination = $updatesDir . $uploadedFile['name'];
                        if (!move_uploaded_file($uploadedFile['tmp_name'], $destination)) {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'Upload Failed',
                                'message' => 'Failed to move uploaded file.',
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }

                        try {
                            extractUpdate($destination, $tempDir);
                            copyFolder($tempDir, $root);

                            $sqlFile = $tempDir . "sql.sql";
                            if (file_exists($sqlFile)) runSql($sqlFile);

                            deleteFolder($tempDir);

                            if (file_exists($destination)) {
                                unlink($destination); 
                            }

                            echo json_encode([
                                'status' => 'true',
                                'title' => 'Import Successful',
                                'message' => 'ZIP file imported and applied successfully!',
                                'csrf_token' => $new_csrf_token
                            ]);

                        } catch (Exception $e) {
                            echo json_encode([
                                'status' => 'false',
                                'title' => 'Server Error',
                                'message' => $e->getMessage(),
                                'csrf_token' => $new_csrf_token
                            ]);
                            exit;
                        }
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateway-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'create', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $gateway = escape_string($_POST['gateway'] ?? '');
                    if (!preg_match('/^[a-z0-9][a-z0-9\-]{0,60}$/', $gateway)) $gateway = '';

                    if($gateway == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (!file_exists(__DIR__ . '/../pp-modules/pp-gateways/'.$gateway.'/class.php')) {
                            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }else{
                            require_once __DIR__ . '/../pp-modules/pp-gateways/'.$gateway.'/class.php';

                            $slug = basename(__DIR__ . '/../pp-modules/pp-gateways/'.$gateway);

                            
                            $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Gateway';

                            if (!class_exists($class)) {
                                echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                            }else{
                                $gatewayObj = new $class();

                                $gatewayInfo = $gatewayObj->info();
                                $gatewayColor = $gatewayObj->color();

                                $gateway_id = generateItemID();

                                $columns = ['gateway_id', 'brand_id', 'slug', 'name', 'display', 'logo', 'currency', 'primary_color', 'text_color', 'btn_color', 'btn_text_color', 'tab', 'created_date', 'updated_date'];
                                $values = [$gateway_id, $global_response_brand['response'][0]['brand_id'], $slug, $gatewayInfo['title'], $gatewayInfo['title'], $site_url.'pp-content/pp-modules/pp-gateways/'.$gateway.'/'.$gatewayInfo['logo'], $gatewayInfo['currency'], $gatewayColor['primary_color'], $gatewayColor['text_color'], $gatewayColor['btn_color'], $gatewayColor['btn_text_color'], $gatewayInfo['tab'], getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                insertData($db_prefix.'gateways', $columns, $values);

                                echo json_encode(['status' => 'true', 'title' => 'Gateway Created', 'message' => 'The gateway has been created successfully.', 'csrf_token' => $new_csrf_token, 'gateway_id' => $gateway_id]);
                            
                            }
                        }
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateways-list"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    $tabType = escape_string($_POST['tabType'] ?? '');

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($tabType !== "all") {
                        $where[] = "tab = '{$tabType}'";
                    }

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( name LIKE '%$search_input%' OR display LIKE '%$search_input%' )";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $sort_col = $_POST['sort_col'] ?? 'default';
                    $sort_dir = strtolower($_POST['sort_dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
                    $custom_order = "CASE WHEN COALESCE(sort_order, 0) > 0 THEN 0 ELSE 1 END ASC, COALESCE(sort_order, 0) ASC, CASE WHEN LOWER(name) LIKE '%bkash%' THEN 1 WHEN LOWER(name) LIKE '%nagad%' THEN 2 WHEN LOWER(name) LIKE '%rocket%' THEN 3 WHEN LOWER(name) LIKE '%binance%' THEN 4 WHEN LOWER(name) LIKE '%bank%' THEN 5 ELSE 6 END ASC, 1 DESC";
                    if ($sort_col === 'name') {
                        $custom_order = "LOWER(display) {$sort_dir}, LOWER(name) {$sort_dir}";
                    } elseif ($sort_col === 'currency') {
                        $custom_order = "currency {$sort_dir}, LOWER(display) ASC";
                    } elseif ($sort_col === 'status') {
                        $custom_order = "status {$sort_dir}, LOWER(display) ASC";
                    }
                    $response_result = json_decode(getData($db_prefix.'gateways',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query.' ORDER BY '.$custom_order.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $paramRes = json_decode(getData($db_prefix.'gateways_parameter', 'WHERE gateway_id = "'.$row['gateway_id'].'" AND brand_id = "'.$global_response_brand['response'][0]['brand_id'].'"'), true);
                            $gwParams = [];
                            if ($paramRes['status'] == true && !empty($paramRes['response'])) {
                                foreach ($paramRes['response'] as $pRow) {
                                    $pVal = trim((string) ($pRow['value'] ?? ''));
                                    if ($pVal !== '' && $pVal !== '--') {
                                        $gwParams[$pRow['option_name']] = $pVal;
                                    }
                                }
                            }

                            $accountSubtitle = '';
                            foreach (['mobile_number', 'account_number', 'binance_uid', 'bybit_uid', 'store_id', 'merchant_id', 'app_account', 'paypal_email', 'payoneer_email', 'wise_email', 'payeer_account', 'email', 'username'] as $subKey) {
                                if (!empty($gwParams[$subKey])) {
                                    $accountSubtitle = $gwParams[$subKey];
                                    break;
                                }
                            }

                            $subtitle = ($accountSubtitle !== '') ? $accountSubtitle : $row['display'];

                            $response[] = [
                                "id"             => $row['gateway_id'],
                                "name"           => $row['name'],
                                "display"        => $subtitle,
                                "account_number" => $accountSubtitle,
                                "currency"       => $row['currency'],
                                "status"         => $row['status']
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'gateways',' WHERE '.$where_sql.' brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateways-reorder"){
                if($global_user_login == true){
                    $permList = json_decode($global_response_permission['response'][0]['permission'], true);
                    $userRole = $global_user_response['response'][0]['role'];
                    if (!canAccessPage($permList, 'gateways', $userRole) || !hasPermission($permList, 'gateways', 'edit', $userRole)) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $orderedIds = json_decode($_POST['ordered_ids'] ?? '[]', true);
                    if (!is_array($orderedIds) || empty($orderedIds)) {
                        echo json_encode(['status' => 'false', 'title' => 'Invalid Order', 'message' => 'No gateway order received.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $brandId = escape_string($global_response_brand['response'][0]['brand_id']);
                    $now = getCurrentDatetime('Y-m-d H:i:s');
                    foreach ($orderedIds as $idx => $rawId) {
                        $itemID = escape_string((string) $rawId);
                        if ($itemID === '') {
                            continue;
                        }
                        updateData(
                            $db_prefix . 'gateways',
                            ['sort_order', 'updated_date'],
                            [(int) ($idx + 1), $now],
                            "gateway_id = '" . $itemID . "' AND brand_id = '" . $brandId . "'"
                        );
                    }

                    echo json_encode(['status' => 'true', 'title' => 'Order Saved', 'message' => 'Gateway order updated.', 'csrf_token' => $new_csrf_token]);
                    exit();
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request', 'csrf_token' => $new_csrf_token]);
                    exit();
                }
            }

            if($action == "gateways-delete"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'delete', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = "'.$ItemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" '),true);
                    if($response_brand['status'] == true){
                        $condition = "gateway_id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'gateways', $condition);

                        $condition = "gateway_id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'gateways_parameter', $condition);
                    }

                    echo json_encode(['status' => 'true', 'title' => 'Gateway Deleted', 'message' => 'The selected gateway have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateways-bulk-action"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = "'.$itemID.'" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "gateway_id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'gateways', $condition);

                                        $condition = "gateway_id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'gateways_parameter', $condition);
                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "gateway_id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'gateways', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "gateway_id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'gateways', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo json_encode(['status' => 'true', 'title' => 'Gateways '.$actionID, 'message' => 'The selected gateways have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No gateways selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateway-setting-update"){
                if($global_user_login == true){
                        if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'edit', $global_user_response['response'][0]['role'])) {
                            echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                            exit();
                        }

                        $gateway_id = escape_string($_POST['gateway-id'] ?? '');

                        $display_name = escape_string($_POST['display_name'] ?? '');

                        $min_amount = escape_string($_POST['min_amount'] ?? '');
                        $max_amount = escape_string($_POST['max_amount'] ?? '');

                        $fixed_charge = escape_string($_POST['fixed_charge'] ?? '');
                        $percentage_charge = escape_string($_POST['percentage_charge'] ?? '');

                        $fixed_discount = escape_string($_POST['fixed_discount'] ?? '');
                        $percentage_discount = escape_string($_POST['percentage_discount'] ?? '');

                        $primary_color = escape_string($_POST['primary_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $primary_color)) $primary_color = '#000000';
                        $text_color = escape_string($_POST['text_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $text_color)) $text_color = '#000000';
                        $btn_color = escape_string($_POST['btn_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $btn_color)) $btn_color = '#000000';
                        $btn_text_color = escape_string($_POST['btn_text_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $btn_text_color)) $btn_text_color = '#000000';

                        $status = escape_string($_POST['status'] ?? '');
                        $currency = escape_string($_POST['currency'] ?? '');
                        $sort_order = escape_string($_POST['sort_order'] ?? '0');

                        if($gateway_id == "" || $display_name == "" || $min_amount == "" || $max_amount == "" || $fixed_charge == "" || $percentage_charge == "" || $fixed_discount == "" || $percentage_discount == "" || $primary_color == "" || $text_color == "" || $btn_color == "" || $btn_text_color == ""){
                            echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                        }elseif(((float)$fixed_discount > 0 || (float)$percentage_discount > 0) && ((float)$fixed_charge > 0 || (float)$percentage_charge > 0)){
                            echo json_encode(['status' => "false", 'title' => 'Invalid Configuration', 'message' => 'You can set either Discount or Charge for a gateway, not both at the same time.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            $response = json_decode(getData($db_prefix.'gateways','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND gateway_id ="'.$gateway_id.'"'),true);
                            if($response['status'] == true){
                                $max_file_size = 2 * 1024 * 1024; 
                                
                                $assets_logo = json_decode(uploadImage($_FILES['gateway_logo'] ?? null, $max_file_size), true);
                                if($assets_logo['status'] == true){
                                    $logo = $site_url.'pp-media/storage/'.$assets_logo['file'];
                                }else{
                                    $logo = $response['response'][0]['logo'];
                                }

                                $columns = ['display', 'logo', 'currency', 'min_allow', 'max_allow', 'fixed_discount', 'percentage_discount', 'fixed_charge', 'percentage_charge', 'primary_color', 'text_color', 'btn_color', 'btn_text_color', 'status', 'sort_order', 'updated_date'];
                                $values = [$display_name, $logo, $currency, money_sanitize($min_amount), money_sanitize($max_amount), money_sanitize($fixed_discount), money_sanitize($percentage_discount), money_sanitize($fixed_charge), money_sanitize($percentage_charge), $primary_color, $text_color, $btn_color, $btn_text_color, $status, $sort_order, getCurrentDatetime('Y-m-d H:i:s')];
                                $condition = "gateway_id = '".$gateway_id."'"; 
                                
                                updateData($db_prefix.'gateways', $columns, $values, $condition);

                                $configData = [];

                                foreach ($_POST as $key => $value) {

                                    
                                    if (in_array($key, [
                                        'action','gateway-id','csrf_token',
                                        'gateway_name','display_name',
                                        'min_amount','max_amount',
                                        'fixed_charge','percentage_charge',
                                        'fixed_discount','percentage_discount',
                                        'currency','status','sort_order',
                                        'gateway_logo',
                                        'primary_color','text_color','btn_color','btn_text_color'
                                    ])) {
                                        continue;
                                    }

                                    
                                    if (strpos((string)$key, 'remove_') === 0) {
                                        $targetField = substr((string)$key, 7);
                                        if ($targetField !== '' && (string)$value === '1') {
                                            $configData[$targetField] = '';
                                        }
                                        continue;
                                    }

                                    if (is_array($value)) {
                                        $value = json_encode($value);
                                    } else {
                                        $value = trim((string)$value);
                                    }

                                    $configData[$key] = $value;
                                }

                                foreach ($_FILES as $key => $file) {
                                    if ($key === 'gateway_logo' || empty($file['name'])) continue;

                                    $max_file_size = 5 * 1024 * 1024; 
                                    
                                    $mediaUpload = json_decode(uploadImage($_FILES[$key] ?? null, $max_file_size), true);
                                    if($mediaUpload['status'] == true){
                                        $configData[$key] = $site_url.'pp-media/storage/'.$mediaUpload['file'];
                                    }
                                }

                                foreach ($configData as $optionName => $optionValue) {
                                    if (!preg_match('/^[A-Za-z0-9_\-]{1,100}$/', (string)$optionName)) continue;
                                    $response_optionValue = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$gateway_id.'" AND brand_id = "'.$global_response_brand['response'][0]['brand_id'].'" AND option_name = "'.escape_string((string)$optionName).'"'),true);

                                    if(isset($response_optionValue['response'][0]['value'])){
                                        $columns = ['value', 'updated_date'];
                                        $values = [($optionValue == "") ? '--' : $optionValue, getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "id = '".$response_optionValue['response'][0]['id']."'"; 
                                        
                                        updateData($db_prefix.'gateways_parameter', $columns, $values, $condition);
                                    }else{
                                        $columns = ['brand_id', 'gateway_id', 'option_name', 'value', 'created_date', 'updated_date'];
                                        $values = [$global_response_brand['response'][0]['brand_id'], $gateway_id, $optionName, ($optionValue == "") ? '--' : $optionValue, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        insertData($db_prefix.'gateways_parameter', $columns, $values);
                                    }

                                }

                                echo json_encode(['status' => 'true', 'title' => 'Gateway Updated', 'message' => 'The gateway has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                            }else{
                                echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Gateway ID' , 'csrf_token' => $new_csrf_token]);
                            }
                        }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "gateway-setting-create"){
                if($global_user_login == true){
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'gateways', 'create', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $gateway_name = escape_string($_POST['gateway_name'] ?? '');
                    $display_name = escape_string($_POST['display_name'] ?? '');

                    $min_amount = escape_string($_POST['min_amount'] ?? '');
                    $max_amount = escape_string($_POST['max_amount'] ?? '');

                    $fixed_charge = escape_string($_POST['fixed_charge'] ?? '');
                    $percentage_charge = escape_string($_POST['percentage_charge'] ?? '');

                    $fixed_discount = escape_string($_POST['fixed_discount'] ?? '');
                    $percentage_discount = escape_string($_POST['percentage_discount'] ?? '');

                    $primary_color = escape_string($_POST['primary_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $primary_color)) $primary_color = '#000000';
                    $text_color = escape_string($_POST['text_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $text_color)) $text_color = '#000000';
                    $btn_color = escape_string($_POST['btn_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $btn_color)) $btn_color = '#000000';
                    $btn_text_color = escape_string($_POST['btn_text_color'] ?? '');
                        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $btn_text_color)) $btn_text_color = '#000000';

                    $status = escape_string($_POST['status'] ?? '');
                    $currency = escape_string($_POST['currency'] ?? '');

                    $gateway_id = generateItemID();

                    if($gateway_id == "" || $display_name == "" || $min_amount == "" || $max_amount == "" || $fixed_charge == "" || $percentage_charge == "" || $fixed_discount == "" || $percentage_discount == "" || $primary_color == "" || $text_color == "" || $btn_color == "" || $btn_text_color == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $max_file_size = 2 * 1024 * 1024; 
                        
                        $assets_logo = json_decode(uploadImage($_FILES['gateway_logo'] ?? null, $max_file_size), true);
                        if($assets_logo['status'] == true){
                            $logo = $site_url.'pp-media/storage/'.$assets_logo['file'];
                        }else{
                            $logo = '--';
                        }

                        $columns = ['gateway_id', 'brand_id', 'name', 'tab', 'display', 'logo', 'currency', 'min_allow', 'max_allow', 'fixed_discount', 'percentage_discount', 'fixed_charge', 'percentage_charge', 'primary_color', 'text_color', 'btn_color', 'btn_text_color', 'status', 'created_date', 'updated_date'];
                        $values = [$gateway_id, $global_response_brand['response'][0]['brand_id'], $gateway_name, 'bank', $display_name, $logo, $currency, money_sanitize($min_amount), money_sanitize($max_amount), money_sanitize($fixed_discount), money_sanitize($percentage_discount), money_sanitize($fixed_charge), money_sanitize($percentage_charge), $primary_color, $text_color, $btn_color, $btn_text_color, $status, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];
                        
                        insertData($db_prefix.'gateways', $columns, $values);

                        $configData = [];

                        foreach ($_POST as $key => $value) {

                            
                            if (in_array($key, [
                                'action','csrf_token',
                                'gateway_name','display_name',
                                'min_amount','max_amount',
                                'fixed_charge','percentage_charge',
                                'fixed_discount','percentage_discount',
                                'currency','status',
                                'primary_color','text_color','btn_color','btn_text_color'
                            ])) {
                                continue;
                            }

                            
                            if (is_array($value)) {
                                $value = json_encode($value);
                            }

                            $configData[$key] = $value;
                        }

                        foreach ($configData as $optionName => $optionValue) {
                            if (!preg_match('/^[A-Za-z0-9_\-]{1,100}$/', (string)$optionName)) continue;
                            $columns = ['brand_id', 'gateway_id', 'option_name', 'value', 'created_date', 'updated_date'];
                            $values = [$global_response_brand['response'][0]['brand_id'], $gateway_id, $optionName, ($optionValue == "") ? '--' : $optionValue, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                            insertData($db_prefix.'gateways_parameter', $columns, $values);
                        }

                        echo json_encode(['status' => 'true', 'title' => 'Gateway Created', 'message' => 'The gateway has been created successfully.', 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addons-create"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'create', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $addon = escape_string($_POST['addon'] ?? '');
                    if (!preg_match('/^[a-z0-9][a-z0-9\-]{0,60}$/', $addon)) $addon = '';

                    if($addon == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        if (!file_exists(__DIR__ . '/../pp-modules/pp-addons/'.$addon.'/class.php')) {
                            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                        }else{
                            require_once __DIR__ . '/../pp-modules/pp-addons/'.$addon.'/class.php';

                            $slug = basename(__DIR__ . '/../pp-modules/pp-addons/'.$addon);

                            
                            $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Addon';

                            if (!class_exists($class)) {
                                echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                            }else{
                                $addonObj = new $class();

                                $addonInfo = $addonObj->info();

                                $addon_id = generateItemID();

                                $columns = ['addon_id', 'slug', 'name', 'created_date', 'updated_date'];
                                $values = [$addon_id, $slug, $addonInfo['title'], getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                insertData($db_prefix.'addon', $columns, $values);

                                echo json_encode(['status' => 'true', 'title' => 'Addon Created', 'message' => 'The addon has been created successfully.', 'csrf_token' => $new_csrf_token]);
                            
                            }
                        }
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addons-list"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $search_input = escape_string($_POST['search_input'] ?? '');
                    $show_limit = escape_string($_POST['show_limit'] ?? 5);

                    
                    $filter_status = escape_string($_POST['filter_status'] ?? '');
                    $filter_start  = escape_string($_POST['filter_start'] ?? '');
                    $filter_end    = escape_string($_POST['filter_end'] ?? '');

                    $where = [];

                    if ($filter_start !== '') {
                        $where[] = "created_date >= '{$filter_start} 00:00:00'";
                    }

                    if ($filter_end !== '') {
                        $where[] = "created_date <= '{$filter_end} 23:59:59'";
                    }

                    if ($filter_status !== '') {
                        $where[] = "status = '{$filter_status}'";
                    }

                    $where_sql = $where ? implode(' AND ', $where) . ' AND ' : '';
                    

                    $page = max(1, intval($_POST['page'] ?? 1));
                    $show_limit = ($_POST['show_limit'] == '') ? 999999 : intval($_POST['show_limit']);
                    $offset = ($page - 1) * $show_limit;

                    $sql_query = '';

                    if ($search_input !== '') {
                        $sql_query .= " AND ( name LIKE '%$search_input%')";
                    }

                    $sql_limit = '';
                    if($show_limit == 'all'){

                    }else{
                       $sql_limit = " LIMIT $offset, $show_limit";
                    }

                    $response_result = json_decode(getData($db_prefix.'addon',' WHERE '.$where_sql.' status NOT IN ("--") '.$sql_query.' ORDER BY 1 DESC '.$sql_limit),true);
                    if($response_result['status'] == true){
                        $response = [];

                        foreach($response_result['response'] as $row){
                            $response[] = [
                                "id"    => $row['addon_id'],
                                "name"   => $row['name'],
                                "status"  => $row['status']
                            ];
                        }

                        $count_data = json_decode(getData($db_prefix.'addon',' WHERE '.$where_sql.' status NOT IN ("--") '.$sql_query),true);

                        $total_records = count($count_data['response'] ?? []);
                        $total_pages = ceil($total_records / $show_limit);

                        $pagination = '<ul class="pagination m-0 ms-auto">';

                        
                        $pagination .= '<li class="page-item'.($page <= 1 ? ' disabled' : '').'">
                            <button class="page-link" '.($page > 1 ? 'data-page="'.($page-1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M15 6l-6 6l6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pagination .= '<li class="page-item'.($i == $page ? ' active' : '').'">
                                <button class="page-link" data-page="'.$i.'">'.$i.'</button>
                            </li>';
                        }

                        
                        $pagination .= '<li class="page-item'.($page >= $total_pages ? ' disabled' : '').'">
                            <button class="page-link" '.($page < $total_pages ? 'data-page="'.($page+1).'"' : '').'>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-1">
                                    <path d="M9 6l6 6l-6 6"></path>
                                </svg>
                            </button>
                        </li>';

                        $pagination .= '</ul>';

                        $start = ($offset + 1);
                        $end = min($offset + $show_limit, $total_records);

                        $datatableInfo = "Showing <strong>$start to $end</strong> of <strong>$total_records entries</strong>";

                        echo json_encode(['status' => "true", 'response' => $response, 'datatableInfo' => $datatableInfo, 'pagination' => $pagination,'csrf_token' => $new_csrf_token]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Nothing Here Yet', 'message' => 'No data is available at the moment.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addons-delete"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'delete', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $ItemID = escape_string($_POST['ItemID'] ?? '');

                    $response_brand = json_decode(getData($db_prefix.'addon','WHERE addon_id = "'.$ItemID.'" '),true);
                    if($response_brand['status'] == true){
                        $condition = "addon_id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'addon', $condition);

                        $condition = "addon_id = '".$ItemID."'"; 
                        
                        deleteData($db_prefix.'addon_parameter', $condition);
                    }

                    echo json_encode(['status' => 'true', 'title' => 'Addon Deleted', 'message' => 'The selected addon have been deleted successfully.', 'csrf_token' => $new_csrf_token]);
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addons-bulk-action"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $actionID = escape_string($_POST['actionID'] ?? '');
                    $selected_ids_json = $_POST['selected_ids'] ?? '[]';
                    $selected_ids = json_decode($selected_ids_json, true);

                    if (!empty($selected_ids)) {
                        foreach ($selected_ids as $id) {
                            $itemID = escape_string($id);

                            $response_brand = json_decode(getData($db_prefix.'addon','WHERE addon_id = "'.$itemID.'"'),true);
                            if($response_brand['status'] == true){
                                if($actionID == "deleted"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'delete', $global_user_response['response'][0]['role'])) {
                                    
                                        $condition = "addon_id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'addon', $condition);

                                        $condition = "addon_id = '".$itemID."'"; 
                                        
                                        deleteData($db_prefix.'addon_parameter', $condition);
                                    }
                                }

                                if($actionID == "activated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['active', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "addon_id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'addon', $columns, $values, $condition);

                                    }
                                }

                                if($actionID == "inactivated"){
                                    if (hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'edit', $global_user_response['response'][0]['role'])) {
                                    
                                        $columns = ['status', 'updated_date'];
                                        $values = ['inactive', getCurrentDatetime('Y-m-d H:i:s')];
                                        $condition = "addon_id = '".$itemID."'"; 
                                        
                                        updateData($db_prefix.'addon', $columns, $values, $condition);

                                    }
                                }
                            }
                        }

                        echo json_encode(['status' => 'true', 'title' => 'Addons '.$actionID, 'message' => 'The selected addons have been '.$actionID.' successfully.', 'csrf_token' => $new_csrf_token]);
                    } else {
                        echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'No addons selected.' , 'csrf_token' => $new_csrf_token]);
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addon-setting-update"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $addon_id = escape_string($_POST['addon-id'] ?? '');
                    $status = escape_string($_POST['status'] ?? '');

                    if($addon_id == "" || $status == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'addon','WHERE addon_id ="'.$addon_id.'"'),true);
                        if($response['status'] == true){
                            $columns = ['status', 'updated_date'];
                            $values = [$status, getCurrentDatetime('Y-m-d H:i:s')];
                            $condition = "addon_id = '".$addon_id."'"; 
                            
                            updateData($db_prefix.'addon', $columns, $values, $condition);

                            echo json_encode(['status' => 'true', 'title' => 'Addon Updated', 'message' => 'The addon has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Addon ID' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if($action == "addon-configuration-update"){
                if($global_user_login == true){
                    if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
                        echo ppAdminAuditJson(['status' => 'false', 'title' => 'Access denied', 'message' => 'This is an owner-only setting.', 'csrf_token' => $new_csrf_token]);
                        exit();
                    }
                    if (!canAccessPage(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    if (!hasPermission(json_decode($global_response_permission['response'][0]['permission'], true), 'addons', 'edit', $global_user_response['response'][0]['role'])) {
                        echo json_encode(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $new_csrf_token]);
                        exit();
                    }

                    $addon_id = escape_string($_POST['addon-id'] ?? '');

                    if($addon_id == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.', 'csrf_token' => $new_csrf_token]);
                    }else{
                        $response = json_decode(getData($db_prefix.'addon','WHERE addon_id ="'.$addon_id.'"'),true);
                        if($response['status'] == true){
                            $configData = [];

                            foreach ($_POST as $key => $value) {
                                
                                if (is_array($value)) {
                                    $value = json_encode($value);
                                }

                                $configData[$key] = $value;
                            }

                            foreach ($_FILES as $key => $file) {
                                if (empty($file['name'])) continue;

                                $max_file_size = 5 * 1024 * 1024; 
                                
                                $mediaUpload = json_decode(uploadImage($_FILES[$key] ?? null, $max_file_size), true);
                                if($mediaUpload['status'] == true){
                                    $configData[$key] = $site_url.'pp-media/storage/'.$mediaUpload['file'];
                                }
                            }

                            foreach ($configData as $optionName => $optionValue) {
                                if (!preg_match('/^[A-Za-z0-9_\-]{1,100}$/', (string)$optionName)) continue;
                                $response_optionValue = json_decode(getData($db_prefix.'addon_parameter','WHERE addon_id = "'.$addon_id.'" AND option_name = "'.escape_string((string)$optionName).'"'),true);

                                if(isset($response_optionValue['response'][0]['value'])){
                                    $columns = ['value', 'updated_date'];
                                    $values = [($optionValue == "") ? '--' : $optionValue, getCurrentDatetime('Y-m-d H:i:s')];
                                    $condition = "id = '".$response_optionValue['response'][0]['id']."'"; 
                                    
                                    updateData($db_prefix.'addon_parameter', $columns, $values, $condition);
                                }else{
                                    $columns = ['addon_id', 'option_name', 'value', 'created_date', 'updated_date'];
                                    $values = [$addon_id, $optionName, ($optionValue == "") ? '--' : $optionValue, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                    insertData($db_prefix.'addon_parameter', $columns, $values);
                                }
                            }

                            echo json_encode(['status' => 'true', 'title' => 'Addon Updated', 'message' => 'The addon configuration has been updated successfully.', 'csrf_token' => $new_csrf_token]);
                        }else{
                            echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid Addon ID' , 'csrf_token' => $new_csrf_token]);
                        }
                    }
                }else{
                    echo json_encode(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $new_csrf_token]);
                }
            }

            if ($action == "system-update-progress") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] ?? '') === 'admin') {
                    while (ob_get_level() > 0) ob_end_clean();
                    header('Content-Type: application/json');
                    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
                    require_once __DIR__ . '/class-updater.php';
                    echo json_encode(Profess0rPayUpdater::readProgress());
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['active' => false, 'percent' => 0, 'stage' => 'idle']);
                    exit;
                }
            }

            if ($action == "process-system-update") {
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] ?? '') === 'admin') {
                    while (ob_get_level() > 0) ob_end_clean();
                    header('Content-Type: application/json');
                    @set_time_limit(300);
                    @ignore_user_abort(true);
                    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

                    if (!empty($pp_demo_mode)) {
                        echo json_encode(['status' => 'error', 'message' => 'This feature is disabled in the demo version.']);
                        exit;
                    }

                    // Smooth bridge for v1.3.x 4-step updater: Step 3 already installed v2.0.0 files,
                    // so Step 4 (which sends target_version) only needs to clean up & return success.
                    $legacyStep = (string)($_POST['step'] ?? '');
                    $legacyTarget = trim((string)($_POST['target_version'] ?? ''));
                    if ($legacyStep === '4' && $legacyTarget !== '') {
                        try {
                            $tmpRoot = realpath(__DIR__ . '/../tmp');
                            if ($tmpRoot) {
                                foreach (glob($tmpRoot . '/update_*') ?: [] as $d) {
                                    if (is_dir($d)) deleteFolder($d); elseif (is_file($d)) @unlink($d);
                                }
                                @unlink($tmpRoot . '/update.lock');
                                @unlink($tmpRoot . '/update.zip');
                            }
                            $pdo = connectDatabase();
                            if ($pdo) {
                                $pdo->prepare("INSERT INTO `{$db_prefix}update_logs` (`version`, `status`, `log`, `created_at`) VALUES (?, 'Success', 'Upgraded smoothly from v1.x to v2.0.0.', ?)")->execute([$legacyTarget, getCurrentDatetime('Y-m-d H:i:s')]);
                            }
                        } catch (\Throwable $e) {}
                        echo json_encode(['status' => 'success', 'version' => $legacyTarget]);
                        exit;
                    }

                    require_once __DIR__ . '/class-updater.php';
                    $userRow = $global_user_response['response'][0] ?? [];
                    $permData = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true) ?: [];
                    $res = ppRunSystemUpdate($userRow, $permData);
                    if (($res['status'] ?? '') === 'success') {
                        @file_put_contents(Profess0rPayUpdater::progressFile(), json_encode([
                            'active' => false,
                            'percent' => 100,
                            'stage' => 'done',
                            'label' => 'Update installed!',
                            'detail' => 'System updated to v' . ($res['version'] ?? ''),
                            'ts' => time(),
                        ]), LOCK_EX);
                    }
                    echo json_encode($res);
                    exit;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
                    exit;
                }
            }

            if ($action == "toggle-auto-update") {
                header('Content-Type: application/json');
                if ($global_user_login == true && ($global_user_response['response'][0]['role'] ?? '') === 'admin') {
                    $permData = json_decode($global_response_permission['response'][0]['permission'] ?? '{}', true) ?: [];
                    if (!canAccessPage($permData, 'system_settings', 'admin') || !hasPermission($permData, 'system_settings', 'manage_update', 'admin')) {
                        echo json_encode(['status' => 'false', 'message' => 'Access denied.']);
                        exit;
                    }
                    $enabled = (($_POST['enabled'] ?? '') === '1' || ($_POST['enabled'] ?? '') === 'true' || ($_POST['enabled'] ?? '') === 'enabled');
                    set_env('auto_update_enabled', $enabled ? 'enabled' : 'disabled', 'both');
                    echo json_encode([
                        'status' => 'true',
                        'enabled' => $enabled,
                        'csrf_token' => $new_csrf_token,
                        'message' => $enabled ? 'Smart Auto-Update enabled. Updates will install only when checkout is idle.' : 'Smart Auto-Update disabled. Manual 1-click updates only.'
                    ]);
                    exit;
                } else {
                    echo json_encode(['status' => 'false', 'message' => 'Unauthorized']);
                    exit;
                }
            }

        }

        exit();
    }

    if(isset($_POST['action-v2'])){
        
        if (($_POST['action-v2'] ?? '') === 'check-status') {
            
        } else {
        $action = escape_string($_POST['action-v2'] ?? '');

        if($action == ""){
            echo json_encode(['status' => "false", 'title' => 'Oops! Something went wrong', 'message' => 'Your request could not be processed. Please try again.']);
        }else{
            if($action == "invoice"){
                $itemid = escape_string($_POST['itemid'] ?? '');

                if($itemid == ""){
                    echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                }else{
                    $params = [ ':invoiceID' => $itemid, ':status' => 'unpaid' ];

                    $response = json_decode(getData($db_prefix.'invoice','WHERE ref = :invoiceID AND status = :status', '* FROM', $params),true);
                    if($response['status'] == true){
                        $invoiceRow = $response['response'][0];

                        $subTotal = "0";
                        $totalDiscount = "0";
                        $totalVat = "0";

                        $params = [':invoice_id' => $invoiceRow['ref'], ':brand_id'   => $invoiceRow['brand_id']];

                        $response_invoiceItem = json_decode(getData($db_prefix.'invoice_items', 'WHERE invoice_id = :invoice_id AND brand_id = :brand_id', '* FROM', $params), true);

                        if ($response_invoiceItem['status'] == true) {

                            foreach ($response_invoiceItem['response'] as $row) {
                                $amount   = money_sanitize($row['amount']);
                                $quantity = money_sanitize($row['quantity']);
                                $discount = money_sanitize($row['discount']);
                                $vatRate  = money_sanitize($row['vat']); 

                                $grossAmount = money_mul($amount, $quantity);

                                $netAmount = money_sub($grossAmount, $discount);

                                $vatAmount = money_div(money_mul($netAmount, $vatRate),"100");

                                $lineTotal = money_add($netAmount, $vatAmount);

                                $invoiceItems[] = [
                                    'description' => $row['description'],
                                    'unitPrice'   => money_round($amount, 2),
                                    'quantity'    => $quantity,
                                    'discount'    => money_round($discount, 2),
                                    'vat'         => money_round($vatAmount, 2),
                                    'total'       => money_round($lineTotal, 2),
                                ];

                                $subTotal      = money_add($subTotal, $grossAmount);
                                $totalDiscount = money_add($totalDiscount, $discount);
                                $totalVat      = money_add($totalVat, $vatAmount);
                            }
                        }

                        $customerInfo = json_decode($invoiceRow['customer_info'], true);

                        $customer_name = $customerInfo['name'] ?? '';
                        $customer_email = $customerInfo['email'] ?? '';
                        $customer_mobile = $customerInfo['mobile'] ?? '';

                        $source_info = '[{ "label": "Invoice Id", "value": "'.$itemid.'" }]';
                        $metadata = '{"invoice_id": "'.$itemid.'"}';

                        $amount = money_add( money_add( money_sub($subTotal, $totalDiscount), $totalVat ), money_sanitize($invoiceRow['shipping']) );

                        $currency = $invoiceRow['currency'];

                        $return_url = $site_url.$path_invoice.'/'.$itemid;
                        $webhook_url= $site_url.$path_invoice.'/webhook';

                        $payment_id = generateOrderID(27);

                        $customer_info_json = json_encode(['name' => $customer_name, 'email' => $customer_email, 'mobile' => $customer_mobile], JSON_UNESCAPED_UNICODE);
                        $columns = ['brand_id', 'source', 'ref', 'customer_info', 'amount', 'currency', 'source_info', 'metadata', 'return_url', 'webhook_url', 'created_date', 'updated_date'];
                        $values = [$invoiceRow['brand_id'], 'invoice', $payment_id, $customer_info_json, money_sanitize($amount), $currency, $source_info, $metadata, $return_url, $webhook_url, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'transaction', $columns, $values);
                        
                        if (function_exists('addNotification')) {
                            $cleanAmount = floatval($amount);
                            addNotification("New Payment Initiated", "$cleanAmount $currency | New Order | $payment_id", "info", ['brand_id' => $invoiceRow['brand_id'] ?? '', 'event_key' => $payment_id]);
                        }

                        echo json_encode(['status' => "true", 'redirect' => $site_url.$path_payment.'/'.$payment_id]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Invalid Invoice ID', 'message' => 'Please fill in all required fields before proceeding.']);
                    }
                }
            }

            if($action == "payment-link"){
                $itemid = escape_string($_POST['itemid'] ?? '');

                if($itemid == ""){
                    echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                }else{
                    $params = [ ':ref' => $itemid ];

                    $response_payment_link = json_decode(getData($db_prefix.'payment_link','WHERE ref = :ref', '* FROM', $params),true);
                    if($response_payment_link['status'] == true){
                        $paymentRow = $response_payment_link['response'][0];

                        if($paymentRow['expired_date'] == "--"){
                            $status = $paymentRow['status'];
                        }else{
                            $status = isExpired($paymentRow['expired_date']) ? 'expired' : $paymentRow['status'];
                        }
                        if($status !== "active"){
                            echo json_encode(['status' => "false", 'title' => 'Product Not Active', 'message' => 'This payment link cannot be generated because the product is currently inactive.']);
                            exit();
                        }
                        if ((int)$paymentRow['quantity'] === 0) {
                            echo json_encode(['status' => "false", 'title' => 'Product Not Available', 'message' => 'Cannot generate payment link because the product is out of stock.']);
                            exit();
                        }

                        $form_data = [];

                        $customFields = [];

                        $params = [ ':paymentLinkID' => $paymentRow['ref'] ];

                        $response_PaymentLinkItem = json_decode(getData($db_prefix.'payment_link_field','WHERE paymentLinkID = :paymentLinkID', '* FROM', $params),true);
                        if($response_PaymentLinkItem['status'] == true){
                            foreach($response_PaymentLinkItem['response'] as $row){
                                $Inputoptions = [];
                                if ($row['formType'] === 'select' && $row['value'] !== '--' || $row['formType'] === 'file' && $row['value'] !== '--') {
                                    $Inputoptions = array_map('trim', explode(',', $row['value']));
                                }

                                $customFields[] = [
                                    'type'        => $row['formType'],  
                                    'name'        => strtolower(preg_replace('/[^a-z0-9_]/i', '_', $row['fieldName'])),                             
                                    'label'       => $row['fieldName'],         
                                    'options'     => $Inputoptions,      
                                    'required'    => $row['required'],                     
                                ];
                            }
                        }

                        foreach ($customFields as $field) {
                            $name  = $field['name'];
                            $label = $field['label'];
                            $type  = $field['type'];

                            if ($type === 'file' && isset($_FILES[$name]) && $_FILES[$name]['error'] === 0) {
                                $max_file_size = 5 * 1024 * 1024; 
                                
                                $mediaUpload = json_decode(uploadImage($_FILES[$name]?? null, $max_file_size), true);
                                if($mediaUpload['status'] == true){
                                    $url = $site_url.'pp-media/storage/'.$mediaUpload['file'];
                                    
                                    $form_data[] = [
                                        'label' => $label,
                                        'value' => $url
                                    ];
                                }
                            }elseif ($type === 'checkbox') {

                                $value = isset($_POST[$name])
                                    ? implode(', ', $_POST[$name])
                                    : '';

                                $form_data[] = [
                                    'label' => $label,
                                    'value' => $value
                                ];
                            }elseif (isset($_POST[$name])) {

                                $value = is_array($_POST[$name])
                                    ? implode(', ', $_POST[$name])
                                    : trim($_POST[$name]);

                                $form_data[] = [
                                    'label' => $label,
                                    'value' => $value
                                ];
                            }
                        }

                        $customer_name  = trim($_POST['full-name'] ?? '');
                        $customer_email          = trim($_POST['email-address'] ?? '');
                        $customer_mobile  = trim($_POST['mobile-number'] ?? '');

                        $source_info = json_encode($form_data);
                        
                        $metadata_array = [
                            'paymentLink_id' => $itemid
                        ];
                        
                        $product_info = json_decode($paymentRow['product_info'] ?? '{}', true);
                        if (!empty($product_info['allowed_gateways']) && is_array($product_info['allowed_gateways'])) {
                            $metadata_array['allowed_gateways'] = $product_info['allowed_gateways'];
                        }
                        if (isset($product_info['is_temporary']) && $product_info['is_temporary'] == 1) {
                            $metadata_array['is_temporary'] = true;
                        }

                        $metadata = json_encode($metadata_array);

                        $payment_amount = $paymentRow['amount'];
                        if (empty($payment_amount) || $payment_amount <= 0) {
                            $payment_amount = trim($_POST['amount'] ?? '');
                        }
                        $currency = $paymentRow['currency'];

                        $payment_amount = str_replace('$', '', (string)$payment_amount);
                        if (!is_numeric($payment_amount) || bccomp(money_sanitize($payment_amount), '0', 2) <= 0) {
                            echo json_encode(['status' => "false", 'title' => 'Invalid Amount', 'message' => 'Amount must be greater than zero.']);
                            exit();
                        }

                        if ($paymentRow['quantity'] > 0) {
                            $db = connectDatabase();
                            $stmt = $db->prepare("UPDATE {$db_prefix}payment_link SET quantity = quantity - 1 WHERE ref = ? AND quantity > 0");
                            $stmt->execute([$paymentRow['ref']]);
                            if ($stmt->rowCount() !== 1) {
                                echo json_encode(['status' => "false", 'title' => 'Product Not Available', 'message' => 'Cannot generate payment link because the product is out of stock.']);
                                exit();
                            }
                        }

                        $payment_id = generateOrderID(27);

                        $return_url = $paymentRow['return_url'] ?? '';
                        $customer_info_json = json_encode(['name' => $customer_name, 'email' => $customer_email, 'mobile' => $customer_mobile], JSON_UNESCAPED_UNICODE);
                        $columns = ['brand_id', 'source', 'ref', 'customer_info', 'amount', 'currency', 'source_info', 'metadata', 'return_url', 'created_date', 'updated_date'];
                        $values = [$paymentRow['brand_id'], 'payment-link', $payment_id, $customer_info_json, money_sanitize($payment_amount), $currency, $source_info, $metadata, $return_url, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'transaction', $columns, $values);
                        
                        if (function_exists('addNotification')) {
                            $cleanAmount = floatval($payment_amount);
                            addNotification("New Payment Initiated", "$cleanAmount $currency | New Order | $payment_id", "info", ['brand_id' => $paymentRow['brand_id'] ?? '', 'event_key' => $payment_id]);
                        }

                        echo json_encode(['status' => "true", 'redirect' => $site_url.$path_payment.'/'.$payment_id]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Invalid Payment Link ID', 'message' => 'Please fill in all required fields before proceeding.']);
                    }
                }
            }

            if($action == "payment-link-default"){
                $itemid = escape_string($_POST['itemid'] ?? '');

                if($itemid == ""){
                    echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                }else{
                    $params = [ ':brand_id' => $itemid ];

                    $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                    if($response_brand['status'] == true){
                        $brandRow = $response_brand['response'][0];
                        if (get_env('payment-link-default-status', $brandRow['brand_id'], 'active') === 'inactive') {
                            echo json_encode(['status' => "false", 'title' => 'Payment Link Paused', 'message' => 'This payment link is currently turned off by the merchant.']);
                            exit();
                        }

                        $customer_name   = trim($_POST['full-name'] ?? '');
                        $customer_email  = trim($_POST['email-address'] ?? '');
                        $customer_mobile = trim($_POST['mobile-number'] ?? '');

                        $req_name  = get_env('payment-link-default-collect-name', $brandRow['brand_id']) === '1';
                        $req_email = get_env('payment-link-default-collect-email', $brandRow['brand_id']) === '1';
                        $req_phone = get_env('payment-link-default-collect-phone', $brandRow['brand_id']) === '1';

                        if (($req_name && $customer_name === '') || ($req_email && $customer_email === '') || ($req_phone && $customer_mobile === '')) {
                            echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required customer details before proceeding.']);
                            exit();
                        }
                        if ($req_email && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
                            echo json_encode(['status' => "false", 'title' => 'Invalid Email', 'message' => 'Please enter a valid email address.']);
                            exit();
                        }

                        $metadata = '{"paymentLink_id": "'.$itemid.'"}';

                        $amount = trim($_POST['amount'] ?? '');
                        $currency = (($v = get_env('payment-link-default-currency', $response_brand['response'][0]['brand_id'])) && $v !== '--') ? $v : $brandRow['currency_code'];

                        $amount = str_replace('$', '', (string)$amount);
                        if (!is_numeric($amount) || bccomp(money_sanitize($amount), '0', 2) <= 0) {
                            echo json_encode(['status' => "false", 'title' => 'Invalid Amount', 'message' => 'Amount must be greater than zero.']);
                            exit();
                        }

                        $payment_id = generateOrderID(27);
                        $customer_json = json_encode([
                            'name'   => $customer_name,
                            'email'  => $customer_email,
                            'mobile' => $customer_mobile,
                        ], JSON_UNESCAPED_UNICODE);

                        $columns = ['brand_id', 'source', 'ref', 'customer_info', 'amount', 'currency', 'created_date', 'updated_date'];
                        $values = [$brandRow['brand_id'], 'payment-link-default', $payment_id, $customer_json, money_sanitize($amount), $currency, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'transaction', $columns, $values);
                        
                        if (function_exists('addNotification')) {
                            $cleanAmount = floatval($amount);
                            addNotification("New Payment Initiated", "$cleanAmount $currency | New Order | $payment_id", "info", ['brand_id' => $brandRow['brand_id'] ?? '', 'event_key' => $payment_id]);
                        }

                        echo json_encode(['status' => "true", 'redirect' => $site_url.$path_payment.'/'.$payment_id]);
                    }else{
                        echo json_encode(['status' => "false", 'title' => 'Invalid Payment Link ID', 'message' => 'Please fill in all required fields before proceeding.']);
                    }
                }
            }

            if($action == "transaction-verify-auto"){
    $gateway_id = escape_string($_POST['gateway-id'] ?? '');
    $transaction_id = trim(escape_string($_POST['transaction-id'] ?? ''));
    $mobile_number = trim(escape_string($_POST['mobile_number'] ?? ''));

    if($gateway_id == "" || $transaction_id == ""){
        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Waiting for payment...', 'pending' => true]);
        exit;
    }

    $params = [ ':ref' => $transaction_id ];
    $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND (status = "initiated" OR status = "pending") ', '* FROM', $params),true);
    
    if($response_transaction['status'] == true){
        $params = [ ':brand_id' => $response_transaction['response'][0]['brand_id'] ];
        $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
        
        if($response_brand['status'] == true){
            $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $response_brand['response'][0]['brand_id'] ];
            $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id AND brand_id = :brand_id  AND status = "active"', '* FROM', $params),true);
            
            if($response_gateway['status'] == true){
                $options = [];
                $params = [ ':gateway_id' => $gateway_id ];
                $response_gateways_parameter = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = :gateway_id', '* FROM', $params),true);
                foreach($response_gateways_parameter['response'] as $field){
                    $value = $field['value'];
                    if(!empty($field['multiple']) && !empty($value)){
                        $value = is_array($value) ? $value : json_decode($value, true);
                    }
                    $options[$field['option_name']] = $value;
                }

                $currencyRates = [];
                $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$response_gateway['response'][0]['brand_id'].'"'),true);
                if (!empty($currencyRes['response'])) {
                    foreach ($currencyRes['response'] as $c) {
                        $currencyRates[$c['code']] = money_sanitize($c['rate']);
                    }
                }

                $txnAmount   = money_sanitize($response_transaction['response'][0]['amount']);
                $txnCurrency = $response_transaction['response'][0]['currency'];
                $gatewayCurrency = $response_gateway['response'][0]['currency'];
                $brandBaseCurrency = $response_brand['response'][0]['currency_code'] ?? 'BDT';

                $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
                if ($convertedAmount === false) {
                    $convertedAmount = "0";
                }

                $fixed_discount = money_sanitize( $response_gateway['response'][0]['fixed_discount']);
                $percentage_discount = money_sanitize($response_gateway['response'][0]['percentage_discount']);
                $fixed_charge = money_sanitize($response_gateway['response'][0]['fixed_charge']);
                $percentage_charge = money_sanitize($response_gateway['response'][0]['percentage_charge']);

                $percentageDiscountAmount = money_div(money_mul($convertedAmount, $percentage_discount, 8), "100", 8);
                $totalDiscount = money_add($fixed_discount, $percentageDiscountAmount, 8);

                $percentageChargeAmount = money_div(money_mul($convertedAmount, $percentage_charge, 8), "100", 8);
                $totalProcessingFee = money_add($fixed_charge, $percentageChargeAmount, 8);

                $convertedAmount = money_add(money_sub($convertedAmount, $totalDiscount, 8), $totalProcessingFee, 8);
                if (function_exists('pp_round_gateway_amount')) {
                    [$convertedAmount, $totalProcessingFee, $totalDiscount] = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);
                }
                if (!pp_gateway_allowed_for_txn($response_gateway['response'][0], $response_transaction['response'][0], (string)($response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka'), (string)$convertedAmount)) {
                    echo json_encode(['status' => 'false', 'title' => 'Gateway Not Available', 'message' => 'This payment method is not available for this order.']);
                    exit();
                }

                if ($txnCurrency !== $gatewayCurrency && isset($currencyRates[$gatewayCurrency])) {
                    $rate = $currencyRates[$gatewayCurrency];
                    $totalDiscount      = money_mul($totalDiscount, $rate);
                    $totalProcessingFee = money_mul($totalProcessingFee, $rate);
                }

                if(file_exists(__DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php')){
                    require_once __DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php';
                    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_gateway['response'][0]['slug']))) . 'Gateway';
                    $gateway = new $class();
                    $gateway_info = $gateway->info();
                }

                if(isset($gateway_info) && $gateway_info['gateway_type'] == "automation"){
                    $verification_method = function_exists('pp_bkash_merchant_effective_verify_method')
                        ? pp_bkash_merchant_effective_verify_method($gateway_info, $options)
                        : ((!empty($options['verification_method']) && $options['verification_method'] !== '--') ? $options['verification_method'] : 'number_amount');
                    $ppPostedTrxIdAuto = preg_replace('/\s+/', '', escape_string($_POST['trxid'] ?? ''));
                    if (in_array($verification_method, ['number_amount', 'auto_amount'], true) && $ppPostedTrxIdAuto !== ''
                        && function_exists('pp_validate_mfs_trxid')
                        && pp_validate_mfs_trxid((string)($gateway_info['sender_key'] ?? ''), $ppPostedTrxIdAuto) === null) {
                        $verification_method = 'trxid';
                    }

                    // Checkout-session expiry guard (same as transaction-verify).
                    $ppAutoExpiryMin = intval(get_env('checkout_expiry_time', $response_transaction['response'][0]['brand_id'] ?? '', '15'));
                    $ppAutoCreated = $response_transaction['response'][0]['created_date'] ?? '';
                    if ($ppAutoExpiryMin > 0 && !empty($ppAutoCreated) && ($response_transaction['response'][0]['status'] ?? '') === 'initiated') {
                        try {
                            $ppAutoDt = new DateTime($ppAutoCreated, new DateTimeZone('UTC'));
                            if (time() > ($ppAutoDt->getTimestamp() + (($ppAutoExpiryMin + 2) * 60))) {
                                echo json_encode(['status' => 'false', 'title' => 'Session Expired', 'message' => 'This checkout session has expired. Please start a new payment.', 'pending' => false]);
                                exit;
                            }
                        } catch (Exception $e) {}
                    }

                    $payment_window_min = isset($options['payment_window']) ? (int)$options['payment_window'] : 0;
                    $validity_condition = "";
                    $validity_params = [];
                    if ($payment_window_min > 0) {
                        $payment_window_min = max(1, min(1440, $payment_window_min));
                        $validity_time = date('Y-m-d H:i:s', time() - ($payment_window_min * 60));
                        $validity_condition = " AND created_date >= :validity_time";
                        $validity_params[':validity_time'] = $validity_time;
                    } else {
                        $sms_validity = get_env('sms_data_validity', $response_transaction['response'][0]['brand_id'], '1');
                        if ($sms_validity > 0) {
                            $validity_time = date('Y-m-d H:i:s', strtotime("-{$sms_validity} hours"));
                            $validity_condition = " AND created_date >= :validity_time";
                            $validity_params[':validity_time'] = $validity_time;
                        }
                    }

                    $matched_sms = null;
                    $txnBrandId = (string)($response_transaction['response'][0]['brand_id'] ?? '');
                    $smsHasBrand = function_exists('pp_sms_table_has_brand_id') ? pp_sms_table_has_brand_id() : true;
                    $brandScopeCond = $smsHasBrand ? " AND brand_id = :sms_brand_id" : "";
                    $brandScopeParam = $smsHasBrand ? [':sms_brand_id' => $txnBrandId] : [];
                    if ($verification_method === 'number_amount') {
                        $cleanDigits = preg_replace('/\D+/', '', (string)$mobile_number);
                        // Rocket SMS only carries the last 3 digits of the sender
                        // account (e.g. "A/C:***382"), never the full number, so
                        // Rocket must match on the last 3 digits; every other
                        // gateway's SMS carries the full number, match last 8.
                        $ppMatchDigits = (strtolower((string)($gateway_info['sender_key'] ?? '')) === 'rocket') ? 3 : 8;
                        $minDigits = 8;
                        if (strlen($cleanDigits) >= $minDigits) {
                            $search_number = '%' . substr($cleanDigits, -$ppMatchDigits) . '%';
                            $numValCond = $validity_condition;
                            $numValParams = $validity_params;
                            $txnCreatedTs = strtotime((string)($response_transaction['response'][0]['created_date'] ?? ''));
                            if ($txnCreatedTs) {
                                $minTs = $txnCreatedTs - 120;
                                if (!empty($numValParams[':validity_time'])) {
                                    $existingTs = strtotime((string)$numValParams[':validity_time']);
                                    if ($existingTs && $existingTs > $minTs) $minTs = $existingTs;
                                }
                                $numValCond = " AND created_date >= :validity_time";
                                $numValParams[':validity_time'] = date('Y-m-d H:i:s', $minTs);
                            }
                            $params = array_merge([ ':sender_key' => $gateway_info['sender_key'], ':type' => $gateway_info['sender_type'], ':number' => $search_number, ':status' => 'approved' ], $brandScopeParam, $numValParams);
                            $response_pending_SMSTransaction = json_decode(getData($db_prefix.'sms_data','WHERE sender_key = :sender_key AND type = :type AND number LIKE :number AND status = :status'.$brandScopeCond.$numValCond.' ORDER BY id DESC', '* FROM', $params), true);

                            if($response_pending_SMSTransaction['status'] == true && !empty($response_pending_SMSTransaction['response'])){
                                foreach($response_pending_SMSTransaction['response'] as $sms) {
                                    if (verifyGatewayPaymentTolerance((string)$convertedAmount, (string)$sms['amount'], pp_load_gateway_options($response_gateway['response'][0]), (string)($response_brand['response'][0]['payment_tolerance'] ?? '0'))) {
                                        $matched_sms = $sms;
                                        break;
                                    }
                                }
                            }
                        }
                    } elseif ($verification_method === 'trxid') {
                        $input_trxid = preg_replace('/\s+/', '', escape_string($_POST['trxid'] ?? ''));
                        if (!empty($input_trxid)) {
                            $params = array_merge([ ':sender_key' => $gateway_info['sender_key'], ':type' => $gateway_info['sender_type'], ':trx_id' => $input_trxid, ':status' => 'approved' ], $brandScopeParam, $validity_params);
                            $response_sms = json_decode(getData($db_prefix.'sms_data', 'WHERE sender_key = :sender_key AND type = :type AND trx_id = :trx_id AND status = :status'.$brandScopeCond.$validity_condition.' ORDER BY id DESC', '* FROM', $params), true);

                            if ($response_sms['status'] == true && !empty($response_sms['response'])) {
                                foreach ($response_sms['response'] as $sms) {
                                    if (verifyGatewayPaymentTolerance((string)$convertedAmount, (string)$sms['amount'], pp_load_gateway_options($response_gateway['response'][0]), (string)($response_brand['response'][0]['payment_tolerance'] ?? '0'))) {
                                        $matched_sms = $sms;
                                        break;
                                    }
                                }
                            }
                        }
                    } elseif ($verification_method === 'auto_amount'
                        && function_exists('pp_is_bkash_merchant_gateway')
                        && pp_is_bkash_merchant_gateway($gateway_info)) {
                        $txnMetaBM = json_decode((string)($response_transaction['response'][0]['metadata'] ?? ''), true);
                        $expectedUniqueAmt = (is_array($txnMetaBM) && !empty($txnMetaBM['_bkash_m_unique_amount']) && ($txnMetaBM['_bkash_m_unique_gw'] ?? '') === $gateway_id)
                            ? (float)$txnMetaBM['_bkash_m_unique_amount']
                            : (float)$convertedAmount;
                        $bmValCond = $validity_condition;
                        $bmValParams = $validity_params;
                        $txnCreatedTs = strtotime((string)($response_transaction['response'][0]['created_date'] ?? ''));
                        if ($txnCreatedTs) {
                            $minTs = $txnCreatedTs - 120;
                            if (!empty($bmValParams[':validity_time'])) {
                                $existingTs = strtotime((string)$bmValParams[':validity_time']);
                                if ($existingTs && $existingTs > $minTs) $minTs = $existingTs;
                            }
                            $bmValCond = " AND created_date >= :validity_time";
                            $bmValParams[':validity_time'] = date('Y-m-d H:i:s', $minTs);
                        }
                        $params = array_merge([ ':sender_key' => 'bkash', ':type' => 'Merchant', ':status' => 'approved' ], $brandScopeParam, $bmValParams);
                        $response_sms = json_decode(getData($db_prefix.'sms_data', 'WHERE sender_key = :sender_key AND type = :type AND status = :status'.$brandScopeCond.$bmValCond.' ORDER BY id DESC', '* FROM', $params), true);
                        if ($response_sms['status'] == true && !empty($response_sms['response'])) {
                            foreach ($response_sms['response'] as $sms) {
                                if (abs((float)$sms['amount'] - $expectedUniqueAmt) < 0.01) {
                                    $matched_sms = $sms;
                                    if ($mobile_number === '' || $mobile_number === '--') {
                                        $mobile_number = $sms['number'] ?? '--';
                                    }
                                    break;
                                }
                            }
                        }
                    }

                    if ($matched_sms) {
                            $trxid = $matched_sms['trx_id'];
                            $holdPending = pp_gateway_should_hold_pending($response_gateway['response'][0], (string)$convertedAmount);
                            $targetStatus = $holdPending ? 'pending' : 'completed';
                            $bmAutoLocalAmt = ($verification_method === 'auto_amount' && isset($expectedUniqueAmt))
                                ? money_sanitize((string)$expectedUniqueAmt)
                                : money_sanitize($convertedAmount);
                            $columns = ['processing_fee', 'discount_amount', 'local_net_amount', 'local_currency', 'gateway_id', 'sender_key',  'status', 'sender', 'trx_id', 'updated_date'];
                            $values = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), $bmAutoLocalAmt, $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], $targetStatus, $mobile_number, $trxid, getCurrentDatetime('Y-m-d H:i:s')];
                            if (!ppCommitPayment($response_transaction['response'][0], $response_gateway['response'][0],
                                array_combine($columns, $values), ['initiated', 'pending'], $matched_sms)) {
                                echo json_encode(['status' => 'false', 'title' => 'Verification Failed', 'message' => 'This SMS was already used or payment verification could not be committed.']);
                                exit;
                            }
                            if ($targetStatus === 'completed' && ($response_transaction['response'][0]['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                $ppSyncedTxn = $response_transaction['response'][0];
                                $ppSyncedTxn['status'] = 'completed';
                                ppSyncInvoicePayment($ppSyncedTxn);
                            }
                            if ($holdPending) {
                                if (function_exists('addNotification')) {
                                    $cleanAmount = floatval($convertedAmount);
                                    $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                    $identifier = (isset($mobile_number) && $mobile_number !== '--') ? $mobile_number : $trxid;
                                    addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $identifier, "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                }
                                echo json_encode(['status' => 'pending', 'title' => 'Payment Pending Review', 'message' => 'Your payment has been received and held for manual review.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id]);
                                exit;
                            }
                            
                            if (function_exists('addNotification')) {
                                $cleanAmount = floatval($convertedAmount);
                                $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                $identifier = (isset($mobile_number) && $mobile_number !== '--') ? $mobile_number : $trxid;
                                addNotification("Payment Successful", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $identifier, "success", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                            }

                            
                            $params = [ ':ref' => $transaction_id, ':status' => 'completed' ];
                            $response_transaction2 = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND status = :status ', '* FROM', $params),true);
                            $metadata = json_decode($response_transaction2['response'][0]['metadata'], true) ?: [];
                            $customer_info = json_decode($response_transaction2['response'][0]['customer_info'], true) ?: [];
                            
                            $ipnData = [
                                "pp_id" => $response_transaction2['response'][0]['ref'],
                                "full_name" => $customer_info['name'] ?? 'N/A',
                                "email_address" => $customer_info['email'] ?? 'N/A',
                                "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                "gateway" => $response_gateway['response'][0]['name'] ?? '',
                                "amount" => money_round($response_transaction2['response'][0]['amount']),
                                "fee" => money_round($response_transaction2['response'][0]['processing_fee']),
                                "discount_amount" => money_round($response_transaction2['response'][0]['discount_amount']),
                                "total" => money_round(money_sub(money_add($response_transaction2['response'][0]['amount'], $response_transaction2['response'][0]['processing_fee']),$response_transaction2['response'][0]['discount_amount'])),
                                "local_net_amount" => money_round($response_transaction2['response'][0]['local_net_amount']),
                                "currency" => $response_transaction2['response'][0]['currency'],
                                "local_currency" => $response_transaction2['response'][0]['local_currency'],
                                "metadata" => $metadata,
                                "sender" => $mobile_number,
                                "transaction_id" => $trxid,
                                "status" => $response_transaction2['response'][0]['status'],
                                "date" => convertUTCtoUserTZ($response_transaction2['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                            ];

                            if (isset($ipnData)) {
                                sendCustomerEmailReceipt($ipnData, $response_brand['response'][0] ?? $global_response_brand['response'][0] ?? []);
                            }

                            if($response_transaction2['response'][0]['webhook_url'] != "" && $response_transaction2['response'][0]['webhook_url'] != "--"){
                                $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
                                $jobs = [[
                                    'id'      => rand(),
                                    'url'     => $response_transaction2['response'][0]['webhook_url'],
                                    'payload' => json_decode($payload, true),
                                ]];
                                $results = sendIPNMultiDetailed($jobs);

                                foreach ($jobs as $job) {
                                    $res = $results[$job['id']] ?? ['code' => 0, 'body' => ''];
                                    ppRecordWebhookDelivery((string)($response_brand['response'][0]['brand_id'] ?? ''), (string)$job['url'], (string)$payload, (int)$res['code'], (string)$res['body'], 1);
                                }
                            }

                            echo json_encode(['status' => "true", 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $trxid, 'sender' => $mobile_number]);
                            exit;
                    }
                }
            }
        }
    }
    echo json_encode(['status' => "false", 'title' => 'Pending', 'message' => 'Waiting for payment...', 'pending' => true]);
    exit;
}

            if($action == "transaction-verify"){
                    $gateway_id = escape_string($_POST['gateway-id'] ?? '');
                    $transaction_id = trim(escape_string($_POST['transaction-id'] ?? ''));
                    $pollOnly = ($_POST['poll_only'] ?? '') === '1';

                    if($gateway_id == "" || $transaction_id == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                    }else{
                        $params = [ ':ref' => $transaction_id ];

                        $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND (status = "initiated" OR status = "pending") ', '* FROM', $params),true);
                        if ($pollOnly && empty($response_transaction['status'])) {
                            $completed = json_decode(getData($db_prefix.'transaction',
                                'WHERE ref = :ref AND status = "completed" AND gateway_id = :gateway',
                                '* FROM', $params + [':gateway' => $gateway_id]), true);
                            if (!empty($completed['status'])) {
                                echo json_encode(['status' => 'true', 'redirect' => pp_checkout_address($transaction_id)]);
                                exit;
                            }
                        }
                        if($response_transaction['status'] == true){
                            $params = [ ':brand_id' => $response_transaction['response'][0]['brand_id'] ];

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                            if($response_brand['status'] == true){
                                $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $response_brand['response'][0]['brand_id'] ];

                                $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id AND brand_id = :brand_id  AND status = "active"', '* FROM', $params),true);
                                if($response_gateway['status'] == true){
                                    $options = [];

                                    $params = [ ':gateway_id' => $gateway_id ];
                                    $response_gateways_parameter = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = :gateway_id', '* FROM', $params),true);
                                    foreach($response_gateways_parameter['response'] as $field){
                                        $value = $field['value'];

                                        if(!empty($field['multiple']) && !empty($value)){
                                            $value = is_array($value) ? $value : json_decode($value, true);
                                        }

                                        $options[$field['option_name']] = $value;
                                    }

                                    $currencyRates = [];

                                    $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$response_gateway['response'][0]['brand_id'].'"'),true);

                                    if (!empty($currencyRes['response'])) {
                                        foreach ($currencyRes['response'] as $c) {
                                            $currencyRates[$c['code']] = money_sanitize($c['rate']);
                                        }
                                    }

                                    $txnAmount   = money_sanitize($response_transaction['response'][0]['amount']);
                                    $txnCurrency = $response_transaction['response'][0]['currency'];

                                    // Server-side Checkout Session Expiry Guard (with 2-min grace for in-flight SMS)
                                    $verifyBrandId = $response_transaction['response'][0]['brand_id'] ?? '';
                                    if (!$pollOnly && function_exists('ppCheckoutFraudCheck')) {
                                        $ppFraudTrx = preg_replace('/\s+/', '', trim((string)($_POST['trxid'] ?? '')));
                                        $ppFraudBlock = ppCheckoutFraudCheck(
                                            (string)$transaction_id,
                                            $ppFraudTrx,
                                            (string)$verifyBrandId,
                                            (int)($response_transaction['response'][0]['id'] ?? 0)
                                        );
                                        if (is_array($ppFraudBlock)) {
                                            echo json_encode($ppFraudBlock);
                                            exit();
                                        }
                                    }
                                    $verifyExpiryMin = intval(get_env('checkout_expiry_time', $verifyBrandId, '15'));
                                    $verifyCreated = $response_transaction['response'][0]['created_date'] ?? '';
                                    if ($verifyExpiryMin > 0 && !empty($verifyCreated) && ($response_transaction['response'][0]['status'] ?? '') === 'initiated') {
                                        try {
                                            $dtVerify = new DateTime($verifyCreated, new DateTimeZone('UTC'));
                                            if (time() > ($dtVerify->getTimestamp() + (($verifyExpiryMin + 2) * 60))) {
                                                echo json_encode(['status' => 'false', 'title' => 'Session Expired', 'message' => 'This checkout session has expired. Please start a new payment.']);
                                                exit();
                                            }
                                        } catch (Exception $e) {}
                                    }

                                    $gatewayCurrency = $response_gateway['response'][0]['currency'];
                                    $brandBaseCurrency = $response_brand['response'][0]['currency_code'] ?? 'BDT';

                                    $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
                                    if ($convertedAmount === false) {
                                        $convertedAmount = "0";
                                    }

                                    $fixed_discount = money_sanitize( $response_gateway['response'][0]['fixed_discount']);
                                    $percentage_discount = money_sanitize($response_gateway['response'][0]['percentage_discount']);

                                    $fixed_charge = money_sanitize($response_gateway['response'][0]['fixed_charge']);
                                    $percentage_charge = money_sanitize($response_gateway['response'][0]['percentage_charge']);

                                    $percentageDiscountAmount = money_div(money_mul($convertedAmount, $percentage_discount, 8), "100", 8);
                                    $totalDiscount = money_add($fixed_discount, $percentageDiscountAmount, 8);

                                    $percentageChargeAmount = money_div(money_mul($convertedAmount, $percentage_charge, 8), "100", 8);
                                    $totalProcessingFee = money_add($fixed_charge, $percentageChargeAmount, 8);

                                    $convertedAmount = money_add(money_sub($convertedAmount, $totalDiscount, 8), $totalProcessingFee, 8);
                if (function_exists('pp_round_gateway_amount')) {
                    [$convertedAmount, $totalProcessingFee, $totalDiscount] = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);
                }
                if (!pp_gateway_allowed_for_txn($response_gateway['response'][0], $response_transaction['response'][0], (string)($response_brand['response'][0]['timezone'] ?? 'Asia/Dhaka'), (string)$convertedAmount)) {
                    echo json_encode(['status' => 'false', 'title' => 'Gateway Not Available', 'message' => 'This payment method is not available for this order.']);
                    exit();
                }

                                    if ($txnCurrency !== $gatewayCurrency && isset($currencyRates[$gatewayCurrency])) {
                                        $rate = $currencyRates[$gatewayCurrency];

                                        $totalDiscount      = money_mul($totalDiscount, $rate);
                                        $totalProcessingFee = money_mul($totalProcessingFee, $rate);
                                    }

                                    if(file_exists(__DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php')){
                                        require_once __DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php';

                                        $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_gateway['response'][0]['slug']))) . 'Gateway';

                                        $gateway = new $class();

                                        $gateway_info = $gateway->info();
                                        $supported_languages = $gateway->supported_languages();
                                        $lang_text = $gateway->lang_text();
                                    }else{
                                        if($response_gateway['response'][0]['tab'] == 'bank'){
                                            $gateway = '';

                                            $gateway_info = [
                                                'gateway_type'        => 'manual',
                                                'verify_by'        => 'slip',
                                            ];
                                        }else{
                                            echo json_encode(['status' => "false", 'title' => 'Request Failed. Code 104', 'message' => 'Please fill in all required fields before proceeding.']);
                                            exit();
                                        }
                                    }

                                    if(isset($gateway_info)){
                                        $all_transactions = [];

                                        if(isset($gateway_info['gateway_type']) && $gateway_info['gateway_type'] == "automation"){
                                            $verification_method = function_exists('pp_bkash_merchant_effective_verify_method')
                                                ? pp_bkash_merchant_effective_verify_method($gateway_info, $options)
                                                : ((!empty($options['verification_method']) && $options['verification_method'] !== '--') ? $options['verification_method'] : 'number_amount');

                                            // Wrong-number rescue: a format-valid TrxID posted by the
                                            // customer self-verifies even in number_amount mode, so a
                                            // payment sent from a different number is not stuck.
                                            $ppPostedTrxId = preg_replace('/\s+/', '', escape_string($_POST['trxid'] ?? ''));
                                            if (in_array($verification_method, ['number_amount', 'auto_amount'], true) && $ppPostedTrxId !== ''
                                                && function_exists('pp_validate_mfs_trxid')
                                                && pp_validate_mfs_trxid((string)($gateway_info['sender_key'] ?? ''), $ppPostedTrxId) === null) {
                                                $verification_method = 'trxid';
                                            }

                                            if ($verification_method === 'number_amount') {
                                                $mobile_number = trim(escape_string($_POST['mobile_number'] ?? ''));
                                                $cleanDigits = preg_replace('/\D+/', '', $mobile_number);
                                                // Rocket SMS only carries the last 3 digits
                                                // ("A/C:***382"); other gateways carry the
                                                // full number. Match accordingly.
                                                $ppMatchDigits = (strtolower((string)($gateway_info['sender_key'] ?? '')) === 'rocket') ? 3 : 8;
                                                $minDigits = 8;

                                                if ($mobile_number === '') {
                                                    echo json_encode(['status' => "false", 'title' => 'Missing Number', 'message' => 'Please enter your mobile number to verify.']);
                                                } elseif (strlen($cleanDigits) < $minDigits) {
                                                    echo json_encode(['status' => "false", 'title' => 'Invalid Number', 'message' => 'Please enter a valid mobile number (at least '.$minDigits.' digits).']);
                                                } else {
                                                    $search_number = '%' . substr($cleanDigits, -$ppMatchDigits) . '%';
                                                    $txnBrandId = (string)($response_transaction['response'][0]['brand_id'] ?? '');

                                                    $params = [
                                                        ':sender_key'   => $gateway_info['sender_key'],
                                                        ':type'         => $gateway_info['sender_type'],
                                                        ':number'       => $search_number,
                                                        ':status'       => 'approved',
                                                        ':sms_brand_id' => $txnBrandId,
                                                    ];

                                                    $sms_validity = get_env('sms_data_validity', $txnBrandId, '1');
                                                    $minTs = ($sms_validity > 0) ? strtotime("-{$sms_validity} hours") : 0;
                                                    $txnCreatedTs = strtotime((string)($response_transaction['response'][0]['created_date'] ?? ''));
                                                    if ($txnCreatedTs && ($txnCreatedTs - 120) > $minTs) {
                                                        $minTs = $txnCreatedTs - 120;
                                                    }
                                                    $validity_condition = "";
                                                    if ($minTs > 0) {
                                                        $validity_condition = " AND created_date >= :validity_time";
                                                        $params[':validity_time'] = date('Y-m-d H:i:s', $minTs);
                                                    }

                                                    $response_sms = json_decode(getData($db_prefix.'sms_data', "WHERE sender_key = :sender_key AND type = :type AND number LIKE :number AND status = :status AND brand_id = :sms_brand_id".$validity_condition.' ORDER BY id DESC', '* FROM', $params), true);

                                                    $matched_sms = null;
                                                    if ($response_sms['status'] == true && !empty($response_sms['response'])) {
                                                        $response_brand_tol = json_decode(getData($db_prefix.'brands', ' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'), true);
                                                        $tolerance = $response_brand_tol['response'][0]['payment_tolerance'] ?? 0;
                                                        $gwOpts = pp_load_gateway_options($response_gateway['response'][0]);
                                                        foreach ($response_sms['response'] as $sms) {
                                                            if (verifyGatewayPaymentTolerance((string)$convertedAmount, (string)$sms['amount'], $gwOpts, (string)$tolerance)) {
                                                                $matched_sms = $sms;
                                                                break;
                                                            }
                                                        }
                                                    }

                                                    if ($matched_sms) {
                                                        $matched_trxid = $matched_sms['trx_id'] ?? '--';
                                                        $holdPending = pp_gateway_should_hold_pending($response_gateway['response'][0], (string)$convertedAmount);
                                                        $targetStatus = $holdPending ? 'pending' : 'completed';
                                                        $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                        $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], $targetStatus, $mobile_number, $matched_trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                        if (!ppCommitPayment($response_transaction['response'][0], $response_gateway['response'][0],
                                                            array_combine($columns, $values), ['initiated', 'pending'], $matched_sms)) {
                                                            echo json_encode(['status' => 'false', 'title' => 'Verification Failed', 'message' => 'This SMS was already used or payment verification could not be committed.']);
                                                            exit;
                                                        }
                                                        if ($targetStatus === 'completed' && ($response_transaction['response'][0]['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                                            $ppSyncedTxn = $response_transaction['response'][0];
                                                            $ppSyncedTxn['status'] = 'completed';
                                                            ppSyncInvoicePayment($ppSyncedTxn);
                                                        }
                                                        if ($holdPending) {
                                                            if (function_exists('addNotification')) {
                                                                $cleanAmount = floatval($convertedAmount);
                                                                $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                                                addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $mobile_number, "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }
                                                            echo json_encode(['status' => "pending", 'title' => 'Payment Pending Review', 'message' => 'Your payment has been received and held for manual review.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $matched_trxid, 'sender' => $mobile_number]);
                                                        } else {
                                                            if (function_exists('addNotification')) {
                                                                $cleanAmount = floatval($convertedAmount);
                                                                $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                                                $identifier = (isset($mobile_number) && $mobile_number !== '--') ? $mobile_number : $matched_trxid;
                                                                addNotification("Payment Successful", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $identifier, "success", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }

                                                            if (function_exists('pp_dispatch_verified_ipn_and_email')) {
                                                                pp_dispatch_verified_ipn_and_email($transaction_id, $response_gateway['response'][0], $response_brand['response'][0] ?? $global_response_brand['response'][0] ?? [], $mobile_number, $matched_trxid);
                                                            }
                                                            echo json_encode(['status' => "true", 'title' => 'Payment Verified', 'message' => 'Your payment has been successfully verified.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $matched_trxid, 'sender' => $mobile_number]);
                                                        }
                                                    } else {
                                                        $txn_id = $response_transaction['response'][0]['id'];
                                                        if (function_exists('ppCheckoutFraudRecord')) {
                                                            ppCheckoutFraudRecord((string)$transaction_id, 'unmatched_number', (string)($response_transaction['response'][0]['brand_id'] ?? ''), (string)($_POST['trxid'] ?? ''));
                                                        }
                                                        if (function_exists('ppAuthThrottle') && !ppAuthThrottle('verify-fail', $transaction_id.'|'.($_SERVER['REMOTE_ADDR'] ?? ''), 10, 900)) {
                                                            echo json_encode(['status' => "false", 'title' => 'Too Many Attempts', 'message' => 'Too many failed verification attempts. Please wait 15 minutes and try again.']);
                                                            exit;
                                                        }
                                                        $vAttempts = (int)($_SESSION['verify_attempt_'.$txn_id] ?? 0);
                                                        if (!pp_gateway_allows_unmatched_pending($response_gateway['response'][0])) {
                                                            echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'We could not find a matching payment for this Mobile Number. Please check and try again.']);
                                                        } elseif ($vAttempts < 2) {
                                                            $_SESSION['verify_attempt_'.$txn_id] = $vAttempts + 1;
                                                            echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'We could not find a matching payment for this Mobile Number. Please check and try again.']);
                                                        } else {
                                                            unset($_SESSION['verify_attempt_'.$txn_id]);
                                                            
                                                            $posted_trxid = trim(escape_string($_POST['trxid'] ?? ''));
                                                            
                                                            if ($posted_trxid !== '' && $posted_trxid !== '--') {
                                                                $dupCheckParams = [':trx_id' => $posted_trxid, ':self_id' => $response_transaction['response'][0]['id']];
                                                                $dupCheck = json_decode(getData($db_prefix.'transaction', 'WHERE trx_id = :trx_id AND id <> :self_id AND status IN ("completed", "pending")', '* FROM', $dupCheckParams), true);
                                                                if ($dupCheck['status'] == true) {
                                                                    echo json_encode(['status' => "false", 'title' => 'Duplicate Transaction ID', 'message' => 'This Transaction ID has already been used.']);
                                                                    exit;
                                                                }
                                                            }
                                                            
                                                            $matched_trxid = ($posted_trxid !== '') ? $posted_trxid : '--';
                                                            $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                            $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'pending', $mobile_number, $matched_trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                            $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                            if ($ppPendingResult !== 'ok') {
                                                                echo json_encode(['status' => "false", 'title' => $ppPendingResult === 'duplicate' ? 'Duplicate Transaction ID' : 'Payment Already Processed', 'message' => $ppPendingResult === 'duplicate' ? 'This Transaction ID has already been used.' : 'This payment has already been processed. Please refresh the page.']);
                                                                exit;
                                                            }
                                                            if (function_exists('addNotification')) {
                                                                $cleanAmount = floatval($convertedAmount);
                                                                addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $response_gateway['response'][0]['name'] . " | " . $mobile_number, "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }
                                                            echo json_encode(['status' => "pending", 'title' => 'Payment Submitted', 'message' => 'Your payment is under review. Please wait for confirmation.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id]);
                                                        }                                                    }
                                                }

                                            
                                            } elseif ($verification_method === 'auto_amount'
                                                && function_exists('pp_is_bkash_merchant_gateway')
                                                && pp_is_bkash_merchant_gateway($gateway_info)) {
                                                $postedPhone = trim(escape_string($_POST['mobile_number'] ?? ''));
                                                $cleanPhoneDigits = preg_replace('/\D+/', '', $postedPhone);
                                                if ($postedPhone !== '' && strlen($cleanPhoneDigits) < 8) {
                                                    echo json_encode(['status' => "false", 'title' => 'Invalid Number', 'message' => 'Please enter a valid mobile number (at least 8 digits).']);
                                                    exit;
                                                }
                                                $txnBrandId = (string)($response_transaction['response'][0]['brand_id'] ?? '');
                                                $txnMetaBM = json_decode((string)($response_transaction['response'][0]['metadata'] ?? ''), true);
                                                $expectedUniqueAmt = (is_array($txnMetaBM) && !empty($txnMetaBM['_bkash_m_unique_amount']) && ($txnMetaBM['_bkash_m_unique_gw'] ?? '') === $gateway_id)
                                                    ? (float)$txnMetaBM['_bkash_m_unique_amount']
                                                    : (float)$convertedAmount;
                                                $sms_validity = get_env('sms_data_validity', $txnBrandId, '1');
                                                $minTs = ($sms_validity > 0) ? strtotime("-{$sms_validity} hours") : 0;
                                                $txnCreatedTs = strtotime((string)($response_transaction['response'][0]['created_date'] ?? ''));
                                                if ($txnCreatedTs && ($txnCreatedTs - 120) > $minTs) {
                                                    $minTs = $txnCreatedTs - 120;
                                                }
                                                $smsHasBrand = function_exists('pp_sms_table_has_brand_id') ? pp_sms_table_has_brand_id() : true;
                                                $params = [
                                                    ':sender_key' => 'bkash',
                                                    ':type'       => 'Merchant',
                                                    ':status'     => 'approved',
                                                ];
                                                $brandCond = '';
                                                if ($smsHasBrand) {
                                                    $brandCond = ' AND brand_id = :sms_brand_id';
                                                    $params[':sms_brand_id'] = $txnBrandId;
                                                }
                                                $validity_condition = '';
                                                if ($minTs > 0) {
                                                    $validity_condition = ' AND created_date >= :validity_time';
                                                    $params[':validity_time'] = date('Y-m-d H:i:s', $minTs);
                                                }
                                                $response_sms = json_decode(getData($db_prefix.'sms_data', "WHERE sender_key = :sender_key AND type = :type AND status = :status".$brandCond.$validity_condition.' ORDER BY id DESC', '* FROM', $params), true);
                                                $matched_sms = null;
                                                if ($response_sms['status'] == true && !empty($response_sms['response'])) {
                                                    foreach ($response_sms['response'] as $sms) {
                                                        if (abs((float)$sms['amount'] - $expectedUniqueAmt) < 0.01) {
                                                            $matched_sms = $sms;
                                                            break;
                                                        }
                                                    }
                                                }
                                                if ($matched_sms) {
                                                    $matched_trxid = $matched_sms['trx_id'] ?? '--';
                                                    $sender_num = ($postedPhone !== '') ? $postedPhone : ($matched_sms['number'] ?? '--');
                                                    $holdPending = pp_gateway_should_hold_pending($response_gateway['response'][0], (string)$convertedAmount);
                                                    $targetStatus = $holdPending ? 'pending' : 'completed';
                                                    $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                    $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize((string)$expectedUniqueAmt), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], $targetStatus, $sender_num, $matched_trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                    if (!ppCommitPayment($response_transaction['response'][0], $response_gateway['response'][0],
                                                        array_combine($columns, $values), ['initiated', 'pending'], $matched_sms)) {
                                                        echo json_encode(['status' => 'false', 'title' => 'Verification Failed', 'message' => 'This SMS was already used or payment verification could not be committed.']);
                                                        exit;
                                                    }
                                                    if ($targetStatus === 'completed' && ($response_transaction['response'][0]['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                                        $ppSyncedTxn = $response_transaction['response'][0];
                                                        $ppSyncedTxn['status'] = 'completed';
                                                        ppSyncInvoicePayment($ppSyncedTxn);
                                                    }
                                                    if ($holdPending) {
                                                        if (function_exists('addNotification')) {
                                                            addNotification("Payment Pending Review", floatval($convertedAmount) . " " . $response_gateway['response'][0]['currency'] . " | " . ($response_gateway['response'][0]['name'] ?? 'bKash Merchant') . " | " . $matched_trxid, "warning", ['brand_id' => $txnBrandId, 'tx_ref' => $transaction_id]);
                                                        }
                                                        echo json_encode(['status' => "pending", 'title' => 'Payment Pending Review', 'message' => 'Your payment has been received and held for manual review.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $matched_trxid, 'sender' => $sender_num]);
                                                    } else {
                                                        if (function_exists('addNotification')) {
                                                            addNotification("Payment Successful", floatval($convertedAmount) . " " . $response_gateway['response'][0]['currency'] . " | " . ($response_gateway['response'][0]['name'] ?? 'bKash Merchant') . " | " . $matched_trxid, "success", ['brand_id' => $txnBrandId, 'tx_ref' => $transaction_id]);
                                                        }
                                                        if (function_exists('pp_dispatch_verified_ipn_and_email')) {
                                                            pp_dispatch_verified_ipn_and_email($transaction_id, $response_gateway['response'][0], $response_brand['response'][0] ?? $global_response_brand['response'][0] ?? [], $sender_num, $matched_trxid);
                                                        }
                                                        echo json_encode(['status' => "true", 'title' => 'Payment Verified', 'message' => 'Your bKash Merchant payment has been automatically verified.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $matched_trxid, 'sender' => $sender_num]);
                                                    }
                                                } else {
                                                    $txn_id = $response_transaction['response'][0]['id'];
                                                    if (function_exists('ppAuthThrottle') && !ppAuthThrottle('verify-fail', $transaction_id.'|'.($_SERVER['REMOTE_ADDR'] ?? ''), 10, 900)) {
                                                        echo json_encode(['status' => "false", 'title' => 'Too Many Attempts', 'message' => 'Too many failed verification attempts. Please wait 15 minutes and try again.']);
                                                        exit;
                                                    }
                                                    $vAttempts = (int)($_SESSION['verify_attempt_'.$txn_id] ?? 0);
                                                    $bmAmtMsg = 'Please pay exactly ' . number_format($expectedUniqueAmt, 2, '.', '') . ' ' . $response_gateway['response'][0]['currency'] . ' and try again in a few seconds.';
                                                    if (!pp_gateway_allows_unmatched_pending($response_gateway['response'][0])) {
                                                        echo json_encode(['status' => "false", 'title' => 'Waiting for Payment', 'message' => $bmAmtMsg]);
                                                    } elseif ($vAttempts < 2) {
                                                        $_SESSION['verify_attempt_'.$txn_id] = $vAttempts + 1;
                                                        echo json_encode(['status' => "false", 'title' => 'Waiting for Payment', 'message' => $bmAmtMsg]);
                                                    } else {
                                                        unset($_SESSION['verify_attempt_'.$txn_id]);
                                                        $senderForPending = ($postedPhone !== '') ? $postedPhone : '--';
                                                        $postedTrxForPending = trim(escape_string($_POST['trxid'] ?? ''));
                                                        $trxForPending = ($postedTrxForPending !== '' && $postedTrxForPending !== '--') ? $postedTrxForPending : '--';
                                                        $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                        $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize((string)$expectedUniqueAmt), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'pending', $senderForPending, $trxForPending, getCurrentDatetime('Y-m-d H:i:s')];
                                                        $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                        if ($ppPendingResult !== 'ok') {
                                                            echo json_encode(['status' => "false", 'title' => 'Payment Already Processed', 'message' => 'This payment has already been processed. Please refresh the page.']);
                                                            exit;
                                                        }
                                                        if (function_exists('addNotification')) {
                                                            addNotification("Payment Pending Review", floatval($expectedUniqueAmt) . " " . $response_gateway['response'][0]['currency'] . " | " . ($response_gateway['response'][0]['name'] ?? 'bKash Merchant') . " | " . $senderForPending, "warning", ['brand_id' => $txnBrandId, 'tx_ref' => $transaction_id]);
                                                        }
                                                        echo json_encode(['status' => "pending", 'title' => 'Payment Submitted', 'message' => 'Your payment is under review. Please wait for confirmation.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id]);
                                                    }
                                                }
                                            } else {
                                                $trxid = preg_replace('/\s+/', '', escape_string($_POST['trxid'] ?? ''));

                                                if ($trxid === '') {
                                                    echo json_encode(['status' => "false", 'title' => 'Missing Transaction ID', 'message' => 'The Transaction ID field cannot be empty. Please provide a valid Transaction ID.']);
                                                } elseif (function_exists('pp_validate_mfs_trxid') && ($trxFmtErr = pp_validate_mfs_trxid((string)($gateway_info['sender_key'] ?? ''), $trxid)) !== null) {
                                                    echo json_encode(['status' => "false", 'title' => 'Invalid TrxID', 'message' => $trxFmtErr]);
                                                } else {
                                                    
                                                    $params = [':trx_id' => $trxid, ':self_id' => $response_transaction['response'][0]['id']];
                                                    $dupCheck = json_decode(getData($db_prefix.'transaction', 'WHERE trx_id = :trx_id AND id <> :self_id AND status IN ("completed", "pending")', '* FROM', $params), true);
                                                    if ($dupCheck['status'] == true) {
                                                        echo json_encode(['status' => "false", 'title' => 'Duplicate Transaction ID', 'message' => 'This Transaction ID already exists. Please provide a different one.']);
                                                    } else {
                                                        
                                                        $txnBrandId = (string)($response_transaction['response'][0]['brand_id'] ?? '');
                                                        $params = [
                                                            ':sender_key'   => $gateway_info['sender_key'],
                                                            ':type'         => $gateway_info['sender_type'],
                                                            ':trx_id'       => $trxid,
                                                            ':status'       => 'approved',
                                                            ':sms_brand_id' => $txnBrandId,
                                                        ];

                                                        $sms_validity = get_env('sms_data_validity', $txnBrandId, '1');
                                                        $validity_condition = "";
                                                        if ($sms_validity > 0) {
                                                            $validity_time = date('Y-m-d H:i:s', strtotime("-{$sms_validity} hours"));
                                                            $validity_condition = " AND created_date >= :validity_time";
                                                            $params[':validity_time'] = $validity_time;
                                                        }

                                                        $response_sms = json_decode(getData($db_prefix.'sms_data', "WHERE sender_key = :sender_key AND type = :type AND trx_id = :trx_id AND status = :status AND brand_id = :sms_brand_id".$validity_condition, '* FROM', $params), true);

                                                        $matched_sms = null;
                                                        if ($response_sms['status'] == true && !empty($response_sms['response'])) {
                                                            $response_brand_tol = json_decode(getData($db_prefix.'brands', ' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'), true);
                                                            $tolerance = $response_brand_tol['response'][0]['payment_tolerance'] ?? 0;
                                                            $gwOpts = pp_load_gateway_options($response_gateway['response'][0]);
                                                            foreach ($response_sms['response'] as $sms) {
                                                                if (verifyGatewayPaymentTolerance((string)$convertedAmount, (string)$sms['amount'], $gwOpts, (string)$tolerance)) {
                                                                    $matched_sms = $sms;
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        if ($matched_sms) {
                                                            $sender_num = $matched_sms['number'] ?? '--';
                                                            $holdPending = pp_gateway_should_hold_pending($response_gateway['response'][0], (string)$convertedAmount);
                                                            $targetStatus = $holdPending ? 'pending' : 'completed';
                                                            $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                            $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], $targetStatus, $sender_num, $trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                            if (!ppCommitPayment($response_transaction['response'][0], $response_gateway['response'][0],
                                                                array_combine($columns, $values), ['initiated', 'pending'], $matched_sms)) {
                                                                echo json_encode(['status' => 'false', 'title' => 'Verification Failed', 'message' => 'This SMS was already used or payment verification could not be committed.']);
                                                                exit;
                                                            }
                                                            if ($targetStatus === 'completed' && ($response_transaction['response'][0]['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                                                $ppSyncedTxn = $response_transaction['response'][0];
                                                                $ppSyncedTxn['status'] = 'completed';
                                                                ppSyncInvoicePayment($ppSyncedTxn);
                                                            }
                                                            if ($holdPending) {
                                                                if (function_exists('addNotification')) {
                                                                    $cleanAmount = floatval($convertedAmount);
                                                                    $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                                                    addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $trxid, "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                                }
                                                                echo json_encode(['status' => "pending", 'title' => 'Payment Pending Review', 'message' => 'Your payment has been received and held for manual review.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $trxid, 'sender' => $sender_num]);
                                                                exit;
                                                            }
                                                            
                                                            if (function_exists('addNotification')) {
                                                                $cleanAmount = floatval($convertedAmount);
                                                                $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                                                                $identifier = (isset($sender_num) && $sender_num !== '--') ? $sender_num : $trxid;
                                                                addNotification("Payment Successful", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $identifier, "success", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }

                                                            
                                                            $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];
                                                            $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];
                                                            $response_brand_ipn = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'),true);
                                                            $net = money_sub(money_add($response_transaction['response'][0]['amount'], $totalProcessingFee), $totalDiscount);
                                                            $gateway_display = $response_gateway['response'][0]['display'] ?? '';

                                                            $ipnData = [
                                                                "pp_id" => $response_transaction['response'][0]['ref'],
                                                                "full_name" => $customer_info['name'] ?? 'N/A',
                                                                "email_address" => $customer_info['email'] ?? 'N/A',
                                                                "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                                                "gateway" => $gateway_display,
                                                                "amount" => money_round($response_transaction['response'][0]['amount']),
                                                                "fee" => money_round($totalProcessingFee),
                                                                "discount_amount" => money_round($totalDiscount),
                                                                "total" => money_round($net),
                                                                "local_net_amount" => money_round($convertedAmount),
                                                                "currency" => $response_transaction['response'][0]['currency'],
                                                                "local_currency" => $response_gateway['response'][0]['currency'],
                                                                "metadata" => $metadata,
                                                                "sender" => $sender_num,
                                                                "transaction_id" => $trxid,
                                                                "status" => 'completed',
                                                                "date" => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s'), ($response_brand_ipn['response'][0]['timezone'] === '--' || $response_brand_ipn['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand_ipn['response'][0]['timezone'], "M d, Y h:i A")
                                                            ];

                                                            if (function_exists('sendCustomerEmailReceipt')) {
                                                                sendCustomerEmailReceipt($ipnData, $response_brand_ipn['response'][0] ?? $global_response_brand['response'][0] ?? []);
                                                            }

                                                            if($response_transaction['response'][0]['webhook_url'] != "" && $response_transaction['response'][0]['webhook_url'] != "--"){
                                                                $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
                                                                $jobs = [[
                                                                    'id'      => rand(),
                                                                    'url'     => $response_transaction['response'][0]['webhook_url'],
                                                                    'payload' => json_decode($payload, true),
                                                                ]];
                                                                $results = sendIPNMultiDetailed($jobs);
                                                                foreach ($jobs as $job) {
                                                                    $res = $results[$job['id']] ?? ['code' => 0, 'body' => ''];
                                                                    ppRecordWebhookDelivery((string)($response_transaction['response'][0]['brand_id'] ?? ''), (string)$job['url'], (string)$payload, (int)$res['code'], (string)$res['body'], 1);
                                                                }
                                                            }

                                                            echo json_encode(['status' => "true", 'title' => 'Transaction Verified', 'message' => 'The Transaction ID has been successfully verified.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id, 'trxid' => $trxid, 'sender' => $sender_num]);
                                                        } else {
                                                            $txn_id = $response_transaction['response'][0]['id'];
                                                            if (function_exists('ppCheckoutFraudRecord')) {
                                                                ppCheckoutFraudRecord((string)$transaction_id, 'unmatched_trxid', (string)($response_transaction['response'][0]['brand_id'] ?? ''), (string)$trxid);
                                                            }
                                                            if (function_exists('ppAuthThrottle') && !ppAuthThrottle('verify-fail', $transaction_id.'|'.($_SERVER['REMOTE_ADDR'] ?? ''), 10, 900)) {
                                                                echo json_encode(['status' => "false", 'title' => 'Too Many Attempts', 'message' => 'Too many failed verification attempts. Please wait 15 minutes and try again.']);
                                                                exit;
                                                            }
                                                            $vAttempts = (int)($_SESSION['verify_attempt_'.$txn_id] ?? 0);
                                                            if (!pp_gateway_allows_unmatched_pending($response_gateway['response'][0])) {
                                                                echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'We could not find a matching payment for this Transaction ID. Please check and try again.']);
                                                            } elseif ($vAttempts < 2) {
                                                                $_SESSION['verify_attempt_'.$txn_id] = $vAttempts + 1;
                                                                echo json_encode(['status' => "false", 'title' => 'Verification Failed', 'message' => 'We could not find a matching payment for this Transaction ID. Please check and try again.']);
                                                            } else {
                                                                unset($_SESSION['verify_attempt_'.$txn_id]);
                                                                
                                                                $pendingTrxPhone = trim(escape_string($_POST['mobile_number'] ?? ''));
                                                                if ($pendingTrxPhone !== '') {
                                                                    $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                                    $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'pending', $pendingTrxPhone, $trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                                } else {
                                                                    $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','trx_id','updated_date'];
                                                                    $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'pending', $trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                                }
                                                                $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                                if ($ppPendingResult !== 'ok') {
                                                                    echo json_encode(['status' => "false", 'title' => $ppPendingResult === 'duplicate' ? 'Duplicate Transaction ID' : 'Payment Already Processed', 'message' => $ppPendingResult === 'duplicate' ? 'This Transaction ID has already been used.' : 'This payment has already been processed. Please refresh the page.']);
                                                                    exit;
                                                                }
                                                                if (function_exists('addNotification')) {
                                                                    $cleanAmount = floatval($convertedAmount);
                                                                    addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $response_gateway['response'][0]['name'] . " | " . $trxid, "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                                }
                                                                echo json_encode(['status' => "pending", 'title' => 'Transaction Submitted', 'message' => 'Your Transaction ID has been submitted for manual review.', 'redirect' => $site_url.$path_payment.'/'.$transaction_id]);
                                                            }                                                        }
                                                    }
                                                }
                                            }
                                        }
                                        if(isset($gateway_info['gateway_type']) && $gateway_info['gateway_type'] == "manual"){
                                            if(isset($gateway_info['verify_by']) && $gateway_info['verify_by'] == "trxid"){
                                                $trxid = trim(escape_string($_POST['trxid'] ?? ''));
                                                $isBanglaQrAuto = (($gateway_info['sender_key'] ?? '') === 'banglaqr' && (($options['verification_mode'] ?? 'manual') === 'auto'));
                                                $isAutoBank = $isBanglaQrAuto || (($gateway_info['tab'] ?? '') === 'bank' && !empty($gateway_info['sender_key']) && (($options['verification_mode'] ?? 'manual') === 'auto'));

                                                if ($isAutoBank) {
                                                    if (!$isBanglaQrAuto) {
                                                        try {
                                                            pp_register_bank_auto_checkout($transaction_id, $response_gateway['response'][0],
                                                                $convertedAmount, $totalProcessingFee, $totalDiscount);
                                                            if (pp_retry_bank_checkout_sms($response_transaction['response'][0], $gateway_info['sender_key'],
                                                                (string) ($options['account_number'] ?? ''), money_round($convertedAmount, 2),
                                                                $response_brand['response'][0]['payment_tolerance'] ?? 0)) {
                                                                $bankRedirectUrl = pp_checkout_address($transaction_id);
                                                                $bankReturnUrl = trim((string)($response_transaction['response'][0]['return_url'] ?? ''));
                                                                if (in_array(($response_transaction['response'][0]['source'] ?? ''), ['api', 'payment-link'], true)
                                                                    && $bankReturnUrl !== '' && $bankReturnUrl !== '--'
                                                                    && preg_match('#^https?://#i', $bankReturnUrl)) {
                                                                    $bankRedirectUrl = $bankReturnUrl;
                                                                }
                                                                echo json_encode(['status' => 'true', 'title' => 'Payment Received',
                                                                    'redirect' => $bankRedirectUrl]);
                                                                exit;
                                                            }
                                                        } catch (Throwable $error) {
                                                            error_log('Bank checkout SMS verification could not be completed.');
                                                        }
                                                        if ($pollOnly) {
                                                            echo json_encode(['status' => 'waiting']);
                                                            exit;
                                                        }
                                                    }
                                                    if ($trxid !== '') {
                                                        $dupBank = json_decode(getData($db_prefix.'transaction', 'WHERE trx_id = :trx_id AND id <> :self_id AND status IN ("completed", "pending")', '* FROM', [':trx_id' => $trxid, ':self_id' => $response_transaction['response'][0]['id']]), true);
                                                        if (!empty($dupBank['status'])) {
                                                            echo json_encode(['status' => "false", 'title' => 'Duplicate Transaction ID', 'message' => 'This Transaction ID is already exits. Please provide a different one.']);
                                                            exit();
                                                        }
                                                    }

                                                    $brandId = $response_transaction['response'][0]['brand_id'];
                                                    $txnDbId = $response_transaction['response'][0]['id'];
                                                    $sms_validity = (int)get_env('sms_data_validity', $brandId, '1');
                                                    $valCond = '';
                                                    if ($isBanglaQrAuto) {
                                                        $bqrProvider = trim((string)($options['settlement_provider'] ?? ''));
                                                        if ($bqrProvider === 'ebl_bank') $bqrProvider = 'eastern_bank';
                                                        $bqrNeedLast4 = ((($options['require_sender_last4'] ?? $options['verify_sender_last4'] ?? 'disable')) === 'enable');
                                                        $bqrLast4 = preg_replace('/\D+/', '', (string)($_POST['sender_last4'] ?? ''));
                                                        if ($bqrProvider === '' || $bqrProvider === 'any' || $bqrProvider === '--') {
                                                            $response_sms = ['status' => false, 'response' => []];
                                                        } elseif ($bqrNeedLast4 && strlen($bqrLast4) !== 4) {
                                                            $response_sms = ['status' => false, 'response' => []];
                                                        } else {
                                                            $smsParams = [':status' => 'approved', ':sender_key' => $bqrProvider, ':sms_brand_id' => (string)$brandId];
                                                            $txnCreatedTs = strtotime((string)($response_transaction['response'][0]['created_date'] ?? ''));
                                                            $minSmsTs = $txnCreatedTs ? ($txnCreatedTs - 30) : ($sms_validity > 0 ? strtotime("-{$sms_validity} hours") : 0);
                                                            if ($minSmsTs > 0) {
                                                                $valCond = ' AND created_date >= :validity_time';
                                                                $smsParams[':validity_time'] = date('Y-m-d H:i:s', $minSmsTs);
                                                            }
                                                            $response_sms = json_decode(getData($db_prefix.'sms_data', "WHERE status = :status AND sender_key = :sender_key AND brand_id = :sms_brand_id".$valCond.' ORDER BY id DESC', '* FROM', $smsParams), true);
                                                        }
                                                    } else {
                                                        $response_sms = [];
                                                    }
                                                    $response_brand_tol = json_decode(getData($db_prefix.'brands', ' WHERE brand_id ="'.$brandId.'"'), true);
                                                    $tolerance = $response_brand_tol['response'][0]['payment_tolerance'] ?? 0;

                                                    $bqrEffectiveAmount = $convertedAmount;
                                                    if ($isBanglaQrAuto) {
                                                        $bqrUniqueEnabled = (($options['unique_amount'] ?? 'enable') === 'enable');
                                                        $bqrBaseClean = number_format((float)money_round($convertedAmount, 2), 2, '.', '');
                                                        $txnMetaForBqr = json_decode((string)($response_transaction['response'][0]['metadata'] ?? ''), true);
                                                        if ($bqrUniqueEnabled && is_array($txnMetaForBqr) && !empty($txnMetaForBqr['_bqr_unique_amount'])
                                                            && ($txnMetaForBqr['_bqr_unique_gw'] ?? '') === $gateway_id
                                                            && ($txnMetaForBqr['_bqr_unique_base'] ?? '') === $bqrBaseClean) {
                                                            $uPaisa = (int)round(((float)$txnMetaForBqr['_bqr_unique_amount']) * 100);
                                                            $bPaisa = (int)round(((float)$bqrBaseClean) * 100);
                                                            if ($uPaisa >= $bPaisa && ($uPaisa - $bPaisa) <= 99) {
                                                                $bqrEffectiveAmount = number_format($uPaisa / 100, 2, '.', '');
                                                                $tolerance = 0;
                                                            }
                                                        }
                                                    }

                                                    $matched_sms = null;
                                                    if (!empty($response_sms['status']) && !empty($response_sms['response'])) {
                                                        $configuredAcct = trim((string)($options['account_number'] ?? ''));
                                                        if ($configuredAcct === '--') $configuredAcct = '';
                                                        foreach ($response_sms['response'] as $smsRow) {
                                                            if (!verifyPaymentTolerance($bqrEffectiveAmount, $smsRow['amount'], $tolerance)) continue;
                                                            if ($isBanglaQrAuto) {
                                                                if (!empty($bqrNeedLast4)) { $smsDigits = preg_replace('/\D+/', '', (string)($smsRow['number'] ?? '')); if (strlen($smsDigits) < 4 || substr($smsDigits, -4) !== $bqrLast4) continue; }
                                                                if ($trxid !== '') {
                                                                    // Supplied TrxID must match the SMS exactly; never fall through to amount-only.
                                                                    if (strcasecmp((string)($smsRow['trx_id'] ?? ''), $trxid) !== 0) continue;
                                                                    $matched_sms = $smsRow;
                                                                    break;
                                                                }
                                                                if (function_exists('pp_bank_sms_date_matches_order') && !pp_bank_sms_date_matches_order((string)($smsRow['sender_key'] ?? ''), (string)($smsRow['message'] ?? ''), (string)($response_transaction['response'][0]['created_date'] ?? ''))) {
                                                                    continue;
                                                                }
                                                                if ($configuredAcct !== '' && ($smsRow['type'] ?? '') === 'Bank' && !pp_match_masked_account($configuredAcct, (string)($smsRow['number'] ?? ''))) {
                                                                    continue;
                                                                }
                                                                $matched_sms = $smsRow;
                                                                break;
                                                            } else {
                                                                if (pp_match_masked_account($configuredAcct, (string)($smsRow['number'] ?? ''))) {
                                                                    $matched_sms = $smsRow;
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                    }

                                                    
                                                    $hasConflict = false;
                                                    if ($matched_sms && !($isBanglaQrAuto && !empty($bqrNeedLast4))) {
                                                        $confCutoff = date('Y-m-d H:i:s', time() - 1800);
                                                        $confParams = [':gid' => $gateway_id, ':bid' => $brandId, ':vt' => $confCutoff];
                                                        $confRes = json_decode(getData($db_prefix.'transaction', "WHERE gateway_id IN (:gid, '', '--') AND brand_id = :bid AND status IN ('pending','initiated') AND updated_date >= :vt", '* FROM', $confParams), true);
                                                        if (!empty($confRes['status']) && !empty($confRes['response'])) {
                                                            foreach ($confRes['response'] as $otherTxn) {
                                                                if ((string)$otherTxn['id'] === (string)$txnDbId) continue;
                                                                $otherMeta = json_decode((string)($otherTxn['metadata'] ?? ''), true);
                                                                $otherAmt = (is_array($otherMeta) && !empty($otherMeta['_bqr_unique_amount']))
                                                                    ? (float)$otherMeta['_bqr_unique_amount']
                                                                    : (float)($otherTxn['local_net_amount'] ?? $otherTxn['amount'] ?? 0);
                                                                if (verifyPaymentTolerance($otherAmt, $bqrEffectiveAmount, $tolerance)) {
                                                                    $hasConflict = true;
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                    }

                                                    if ($matched_sms && !$hasConflict) {
                                                        $finalTrxId = ($matched_sms['trx_id'] ?? '--');
                                                        $matchedAcct = function_exists('pp_extract_bank_sms_payer')
                                                            ? pp_extract_bank_sms_payer((string)($matched_sms['message'] ?? ''), (string)($matched_sms['type'] ?? 'Bank'), (string)($matched_sms['number'] ?? '--'))
                                                            : (($matched_sms['type'] ?? '') === 'Bank' ? '--' : ($matched_sms['number'] ?? '--'));
                                                        $columns = ['processing_fee','discount_amount','local_net_amount','local_currency','gateway_id','sender_key','status','sender','trx_id','updated_date'];
                                                        $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'completed', $matchedAcct, $finalTrxId, getCurrentDatetime('Y-m-d H:i:s')];
                                                        if (!ppCommitPayment($response_transaction['response'][0], $response_gateway['response'][0],
                                                            array_combine($columns, $values), ['initiated', 'pending'], $matched_sms, [$matched_sms['trx_id']])) {
                                                            echo json_encode(['status' => 'false', 'title' => 'Verification Failed', 'message' => 'This SMS was already used or payment verification could not be committed.']);
                                                            exit;
                                                        }

                                                        // Sync invoice status, email receipt, and webhook for Bangla QR / Bank Auto-Verify
                                                        $txnRefreshed = $response_transaction['response'][0];
                                                        $txnRefreshed['status'] = 'completed';
                                                        $txnRefreshed['gateway_id'] = $gateway_id;
                                                        $txnRefreshed['sender'] = $matchedAcct;
                                                        $txnRefreshed['trx_id'] = $finalTrxId;
                                                        if (($txnRefreshed['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                                            ppSyncInvoicePayment($txnRefreshed);
                                                        }

                                                        $bqrMeta = json_decode($txnRefreshed['metadata'] ?? '', true) ?: [];
                                                        $bqrCust = json_decode($txnRefreshed['customer_info'] ?? '', true) ?: [];
                                                        $bqrBrandRes = json_decode(getData($db_prefix.'brands', ' WHERE brand_id ="'.$brandId.'"'), true);
                                                        $bqrBrand = $bqrBrandRes['response'][0] ?? [];
                                                        $bqrNet = money_sub(money_add($txnRefreshed['amount'], $totalProcessingFee), $totalDiscount);
                                                        $bqrTz = (($bqrBrand['timezone'] ?? '--') === '--' || ($bqrBrand['timezone'] ?? '') === '') ? 'Asia/Dhaka' : $bqrBrand['timezone'];
                                                        $bqrIpnData = [
                                                            "pp_id"            => $txnRefreshed['ref'],
                                                            "full_name"        => $bqrCust['name'] ?? 'N/A',
                                                            "email_address"    => $bqrCust['email'] ?? 'N/A',
                                                            "mobile_number"    => $bqrCust['mobile'] ?? 'N/A',
                                                            "gateway"          => $response_gateway['response'][0]['display'] ?? ($response_gateway['response'][0]['name'] ?? ''),
                                                            "amount"           => money_round($txnRefreshed['amount']),
                                                            "fee"              => money_round($totalProcessingFee),
                                                            "discount_amount"  => money_round($totalDiscount),
                                                            "total"            => money_round($bqrNet),
                                                            "local_net_amount" => money_round($convertedAmount),
                                                            "currency"         => $txnRefreshed['currency'],
                                                            "local_currency"   => $response_gateway['response'][0]['currency'],
                                                            "metadata"         => $bqrMeta,
                                                            "sender"           => $matchedAcct,
                                                            "transaction_id"   => $finalTrxId,
                                                            "status"           => 'completed',
                                                            "date"             => convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s'), $bqrTz, "M d, Y h:i A")
                                                        ];
                                                        if (function_exists('sendCustomerEmailReceipt')) {
                                                            sendCustomerEmailReceipt($bqrIpnData, $bqrBrand);
                                                        }
                                                        if (($txnRefreshed['webhook_url'] ?? '') !== '' && ($txnRefreshed['webhook_url'] ?? '') !== '--' && ($txnRefreshed['source'] ?? '') !== 'invoice') {
                                                            $bqrPayload = json_encode($bqrIpnData, JSON_UNESCAPED_UNICODE);
                                                            $bqrJobs = [[
                                                                'id'      => rand(),
                                                                'url'     => $txnRefreshed['webhook_url'],
                                                                'payload' => json_decode($bqrPayload, true),
                                                            ]];
                                                            $bqrResults = sendIPNMultiDetailed($bqrJobs);
                                                            foreach ($bqrJobs as $bqrJob) {
                                                                $bqrRes = $bqrResults[$bqrJob['id']] ?? ['code' => 0, 'body' => ''];
                                                                ppRecordWebhookDelivery((string)$brandId, (string)$bqrJob['url'], (string)$bqrPayload, (int)$bqrRes['code'], (string)$bqrRes['body'], 1);
                                                            }
                                                        }

                                                        if (function_exists('addNotification')) {
                                                            $cleanAmount = floatval($convertedAmount);
                                                            $methodName = $response_gateway['response'][0]['name'] ?? ($gateway_info['title'] ?? 'Bank');
                                                            $notifMeta = $matchedAcct !== '--' ? $matchedAcct : $finalTrxId;
                                                            addNotification("Payment Successful", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $notifMeta, "success", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                        }

                                                        $bqrRedirectUrl = $site_url.$path_payment.'/'.$transaction_id;
                                                        $bqrReturnUrl = trim((string)($txnRefreshed['return_url'] ?? ''));
                                                        if (in_array(($txnRefreshed['source'] ?? ''), ['api', 'payment-link'], true)
                                                            && $bqrReturnUrl !== '' && $bqrReturnUrl !== '--'
                                                            && preg_match('#^https?://#i', $bqrReturnUrl)) {
                                                            $bqrRedirectUrl = $bqrReturnUrl;
                                                        }
                                                        echo json_encode(['status' => "true", 'title' => 'Payment Received', 'message' => $isBanglaQrAuto ? 'Your BanglaQR payment has been automatically verified.' : 'Your bank payment has been automatically verified.', 'redirect' => $bqrRedirectUrl, 'trxid' => $finalTrxId, 'sender' => $matchedAcct]);
                                                    } else {
                                                        if (isset($_POST['poll_only']) && $_POST['poll_only'] === '1') {
                                                            echo json_encode(['status' => 'waiting']);
                                                            exit();
                                                        }
                                                        $hasSlipFile = isset($_FILES['slip']) && !empty($_FILES['slip']['name']) && ($_FILES['slip']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
                                                        if (!$hasSlipFile) {
                                                            echo json_encode(['status' => "false", 'title' => 'Payment Slip Required', 'message' => $isBanglaQrAuto ? 'Please upload your payment confirmation screenshot or PDF receipt.' : 'Please upload your Payment Slip / Screenshot to submit for manual review.']);
                                                            exit();
                                                        }
                                                        $max_file_size = 5 * 1024 * 1024;
                                                        $slipUpload = json_decode(uploadImage($_FILES['slip'] ?? null, $max_file_size), true);
                                                        if (empty($slipUpload['status']) || empty($slipUpload['file'])) {
                                                            echo json_encode(['status' => "false", 'title' => 'Invalid Payment Slip', 'message' => $slipUpload['message'] ?? 'Could not upload your payment slip. Please upload a valid image (JPG, PNG, WEBP).']);
                                                            exit();
                                                        }
                                                        $trx_slip_url = $site_url . 'pp-media/storage/' . $slipUpload['file'];
                                                        $reqPrefix = $isBanglaQrAuto ? 'BQR-REQ-' : 'BNK-REQ-';
                                                        $pendingTrxId = $trxid !== '' ? $trxid : ($reqPrefix . strtoupper(substr(md5($transaction_id . microtime(true)), 0, 8)));
                                                        $columns = ['processing_fee', 'discount_amount', 'local_net_amount', 'local_currency', 'gateway_id', 'sender_key', 'status', 'trx_id', 'trx_slip', 'updated_date'];
                                                        $values  = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, $gateway_info['sender_key'], 'pending', $pendingTrxId, $trx_slip_url, getCurrentDatetime('Y-m-d H:i:s')];
                                                        $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                        if ($ppPendingResult !== 'ok') {
                                                            echo json_encode(['status' => "false", 'title' => $ppPendingResult === 'duplicate' ? 'Duplicate Transaction ID' : 'Payment Already Processed', 'message' => $ppPendingResult === 'duplicate' ? 'This Transaction ID has already been used.' : 'This payment has already been processed. Please refresh the page.']);
                                                            exit;
                                                        }

                                                        if (function_exists('addNotification')) {
                                                            $methodName = $response_gateway['response'][0]['name'] ?? ($gateway_info['title'] ?? ($isBanglaQrAuto ? 'BanglaQR' : 'Bank'));
                                                            $cleanAmount = floatval($convertedAmount);
                                                            $noteSuffix = $hasConflict ? ' (Multiple identical pending orders)' : '';
                                                            addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | $methodName | $pendingTrxId$noteSuffix", "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                        }

                                                        echo json_encode(['status' => "pending", 'title' => 'Payment Submitted', 'message' => $isBanglaQrAuto ? 'Your BanglaQR payment has been submitted and will be verified shortly.' : 'Your bank payment has been submitted and will be verified shortly.', 'trxid' => $pendingTrxId]);
                                                    }
                                                } elseif((($gateway_info['sender_key'] ?? '') === 'banglaqr' || ($gateway_info['tab'] ?? '') === 'bank') && (empty($_FILES['slip']['name']) || ($_FILES['slip']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)){
                                                    echo json_encode(['status' => "false", 'title' => 'Payment Slip Required', 'message' => 'Please upload your Payment Slip / Screenshot before submitting.']);
                                                } elseif($trxid == "" && ($gateway_info['sender_key'] ?? '') !== 'banglaqr' && ($gateway_info['tab'] ?? '') !== 'bank'){
                                                    echo json_encode(['status' => "false", 'title' => 'Missing Transaction ID', 'message' => 'The Transaction ID field cannot be empty. Please provide a valid Transaction ID.']);
                                                }else{
                                                    if ($trxid === '' && (($gateway_info['sender_key'] ?? '') === 'banglaqr' || ($gateway_info['tab'] ?? '') === 'bank')) {
                                                        $prefix = (($gateway_info['sender_key'] ?? '') === 'banglaqr') ? 'BQR-REQ-' : 'BNK-REQ-';
                                                        $trxid = $prefix . strtoupper(substr(md5($transaction_id . microtime(true)), 0, 8));
                                                    }
                                                    $params = [ ':trx_id' => $trxid ];

                                                    $response_Checktransaction = json_decode(getData($db_prefix.'transaction','WHERE trx_id = :trx_id', '* FROM', $params),true);
                                                    if($response_Checktransaction['status'] == true){
                                                        echo json_encode(['status' => "false", 'title' => 'Duplicate Transaction ID', 'message' => 'This Transaction ID is already exits. Please provide a different one.']);
                                                    }else{
                                                        $response_brand = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'),true);
                                                        if($response_brand['status'] == true){
                                                            $trx_slip_url = null;
                                                            $hasManualSlip = isset($_FILES['slip']) && !empty($_FILES['slip']['name']) && ($_FILES['slip']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
                                                            if ($hasManualSlip) {
                                                                $max_file_size = 5 * 1024 * 1024;
                                                                $slipUpload = json_decode(uploadImage($_FILES['slip'] ?? null, $max_file_size), true);
                                                                if (empty($slipUpload['status']) || empty($slipUpload['file'])) {
                                                                    echo json_encode(['status' => "false", 'title' => 'Invalid Payment Slip', 'message' => $slipUpload['message'] ?? 'Could not upload your payment slip. Please upload a valid image (JPG, PNG, WEBP).']);
                                                                    exit();
                                                                }
                                                                $trx_slip_url = $site_url . 'pp-media/storage/' . $slipUpload['file'];
                                                            }
                                                            $columns = ['processing_fee', 'discount_amount', 'local_net_amount', 'local_currency', 'gateway_id', 'status', 'trx_id', 'updated_date'];
                                                            $values = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, 'pending', $trxid, getCurrentDatetime('Y-m-d H:i:s')];
                                                            if ($trx_slip_url !== null) {
                                                                $columns[] = 'trx_slip';
                                                                $values[] = $trx_slip_url;
                                                            }
                                                            $condition = 'id ="'.$response_transaction['response'][0]['id'].'"'; 

                                                            $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                            if ($ppPendingResult !== 'ok') {
                                                                echo json_encode(['status' => "false", 'title' => $ppPendingResult === 'duplicate' ? 'Duplicate Transaction ID' : 'Payment Already Processed', 'message' => $ppPendingResult === 'duplicate' ? 'This Transaction ID has already been used.' : 'This payment has already been processed. Please refresh the page.']);
                                                                exit;
                                                            }
                                                            
                                                            if (function_exists('addNotification')) {
                                                                $methodName = $gateway_info['name'] ?? 'Manual';
                                                                $cleanAmount = floatval($convertedAmount);
                                                                addNotification("Payment Pending Review", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | $methodName | $trxid", "warning", ['brand_id' => $response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }

                                                            $params = [ ':ref' => $transaction_id, ':status' => 'pending' ];

                                                            $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND status = :status ', '* FROM', $params),true);

                                                            $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];

                                                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$gateway_id.'"'),true);

                                                            $gateway = $response_gateway['response'][0]['name'] ?? '';

                                                            $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];

                                                            $all_transactions[] = [
                                                                "pp_id" => $response_transaction['response'][0]['ref'],
                                                                "full_name" => $customer_info['name'] ?? 'N/A',
                                                                "email_address" => $customer_info['email'] ?? 'N/A',
                                                                "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                                                "gateway" => $gateway,
                                                                "amount" => money_round($response_transaction['response'][0]['amount']),
                                                                "fee" => money_round($response_transaction['response'][0]['processing_fee']),
                                                                "discount_amount" => money_round($response_transaction['response'][0]['discount_amount']),
                                                                "total" => money_round(money_sub(money_add($response_transaction['response'][0]['amount'], $response_transaction['response'][0]['processing_fee']),$response_transaction['response'][0]['discount_amount'])),
                                                                "local_net_amount" => money_round($response_transaction['response'][0]['local_net_amount']),
                                                                "currency" => $response_transaction['response'][0]['currency'],
                                                                "local_currency" => $response_transaction['response'][0]['local_currency'],
                                                                "metadata" => $metadata, 
                                                                "sender" => '--',
                                                                "transaction_id" => $response_transaction['response'][0]['trx_id'],
                                                                "status" => $response_transaction['response'][0]['status'],
                                                                "date" => convertUTCtoUserTZ($response_transaction['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                                            ];

                                                            echo json_encode([ 'status' => "pending", 'title' => 'Transaction Submitted', 'message' => 'Your Transaction ID has been successfully submitted', 'trxid' => $trxid ]);
                                                        }
                                                    }
                                                }
                                            }else{
                                                if(isset($gateway_info['verify_by']) && $gateway_info['verify_by'] == "slip"){
                                                    $slip = escape_string($_FILES['slip'] ?? '');

                                                    if($slip == ""){
                                                        echo json_encode(['status' => "false", 'title' => 'Missing Transaction Slip', 'message' => 'The Transaction slip field cannot be empty. Please provide a valid Transaction Slip.']);
                                                    }else{
                                                        $response_brand = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'),true);
                                                        if($response_brand['status'] == true){
                                                            $max_file_size = 5 * 1024 * 1024; 
                                                            
                                                            $mediaUpload = json_decode(uploadImage($slip ?? null, $max_file_size), true);
                                                            if($mediaUpload['status'] == true){
                                                                $trx_slip = $site_url.'pp-media/storage/'.$mediaUpload['file'];
                                                            }else{
                                                                echo json_encode(['status' => "false", 'title' => 'Missing Transaction Slip', 'message' => 'The Transaction slip field cannot be empty. Please provide a valid Transaction Slip.']);
                                                                exit();
                                                            }

                                                            $columns = ['processing_fee', 'discount_amount', 'local_net_amount', 'local_currency', 'gateway_id', 'status', 'trx_slip', 'updated_date'];
                                                            $values = [money_sanitize($totalProcessingFee), money_sanitize($totalDiscount), money_sanitize($convertedAmount), $response_gateway['response'][0]['currency'], $gateway_id, 'pending', $trx_slip, getCurrentDatetime('Y-m-d H:i:s')];
                                                            $condition = 'id ="'.$response_transaction['response'][0]['id'].'"'; 

                                                            $ppPendingResult = ppMarkPaymentPending($response_transaction['response'][0], array_combine($columns, $values));
                                                            if ($ppPendingResult !== 'ok') {
                                                                echo json_encode(['status' => "false", 'title' => $ppPendingResult === 'duplicate' ? 'Duplicate Transaction ID' : 'Payment Already Processed', 'message' => $ppPendingResult === 'duplicate' ? 'This Transaction ID has already been used.' : 'This payment has already been processed. Please refresh the page.']);
                                                                exit;
                                                            }

                                                            $params = [ ':ref' => $transaction_id, ':status' => 'pending' ];

                                                            $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND status = :status ', '* FROM', $params),true);

                                                            $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];

                                                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$gateway_id.'"'),true);

                                                            $gateway = $response_gateway['response'][0]['name'] ?? '';

                                                            $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];

                                                            $all_transactions[] = [
                                                                "pp_id" => $response_transaction['response'][0]['ref'],
                                                                "full_name" => $customer_info['name'] ?? 'N/A',
                                                                "email_address" => $customer_info['email'] ?? 'N/A',
                                                                "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                                                "gateway" => $gateway,
                                                                "amount" => money_round($response_transaction['response'][0]['amount']),
                                                                "fee" => money_round($response_transaction['response'][0]['processing_fee']),
                                                                "discount_amount" => money_round($response_transaction['response'][0]['discount_amount']),
                                                                "total" => money_round(money_sub(money_add($response_transaction['response'][0]['amount'], $response_transaction['response'][0]['processing_fee']),$response_transaction['response'][0]['discount_amount'])),
                                                                "local_net_amount" => money_round($response_transaction['response'][0]['local_net_amount']),
                                                                "currency" => $response_transaction['response'][0]['currency'],
                                                                "local_currency" => $response_transaction['response'][0]['local_currency'],
                                                                "metadata" => $metadata, 
                                                                "sender" => '--',
                                                                "transaction_id" => '--',
                                                                "status" => $response_transaction['response'][0]['status'],
                                                                "date" => convertUTCtoUserTZ($response_transaction['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                                            ];

                                                            if (function_exists('addNotification')) {
                                                                $cleanAmount = money_round($convertedAmount);
                                                                $methodName = !empty($gateway) ? $gateway : 'Bank Transfer';
                                                                addNotification("Payment Pending Review", "$cleanAmount " . ($response_gateway['response'][0]['currency'] ?? 'BDT') . " | $methodName | Proof Slip", "warning", ['brand_id' => $response_brand['response'][0]['brand_id'] ?? '', 'tx_ref' => $transaction_id]);
                                                            }

                                                            echo json_encode([ 'status' => "pending", 'title' => 'Transaction Submitted', 'message' => 'Your Transaction ID has been successfully submitted' ]);
                                                        }
                                                    }
                                                }else{
                                                    echo json_encode(['status' => "false", 'title' => 'Request Failed. Code 106', 'message' => 'Please fill in all required fields before proceeding.']);
                                                }
                                            }
                                        }

                                        if (!empty($all_transactions)) {
                                            do_action('transactions.updated', $all_transactions);
                                        }
                                    }else{
                                        echo json_encode(['status' => "false", 'title' => 'Request Failed. Code 105', 'message' => 'Please fill in all required fields before proceeding.']);
                                    }
                                }else{
                                    echo json_encode(['status' => "false", 'title' => 'Request Failed. Code 103', 'message' => 'Please fill in all required fields before proceeding.']);
                                }
                            }else{
                                echo json_encode(['status' => "false", 'title' => 'Request Failed. Code 102', 'message' => 'Please fill in all required fields before proceeding.']);
                            }
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Invoice Expired or Not Found (Code 101)', 'message' => 'This invoice is no longer active or valid. Please create a new payment link.']);
                        }
                    }
            }
        }
        exit();
    }
    }

    $ppIsIosShortcutRequest = false;
    if (($_GET['action-companion'] ?? '') === 'ios-shortcut-sms' || ($_POST['action-companion'] ?? '') === 'ios-shortcut-sms') {
        $ppIsIosShortcutRequest = true;
        header('Content-Type: application/json; charset=UTF-8');
        $rawIos = file_get_contents('php://input');
        $iosJson = is_string($rawIos) && $rawIos !== '' ? json_decode($rawIos, true) : null;
        if (is_array($iosJson)) {
            foreach (['token', 'secret', 'sender', 'message', 'simSlot', 'sim_slot'] as $k) {
                if (isset($iosJson[$k]) && !isset($_POST[$k])) {
                    $_POST[$k] = is_scalar($iosJson[$k]) ? (string)$iosJson[$k] : '';
                }
            }
        }
        if (empty($_POST['token'])) {
            $_POST['token'] = trim((string)($_GET['secret'] ?? ($_POST['secret'] ?? '')));
        }
        $iosSender = trim((string)($_POST['sender'] ?? ''));
        $iosMsg = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['message'] ?? '')));
        if ($iosMsg === '') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'false', 'message' => 'Empty SMS message ignored.']);
            exit;
        }
        $iosSim = trim((string)($_POST['simSlot'] ?? ($_POST['sim_slot'] ?? 'sim1')));
        if ($iosSender === '' || senderWhitelist($iosSender) === false) {
            if (preg_match('/\bbKash\b|You\s+have\s+received\s+(?:payment\s+)?Tk\s+[\d,.]+\s+from\s+01\d{9}.*TrxID|Cash\s+In\s+Tk\s+[\d,.]+\s+from\s+01\d{9}.*TrxID/is', $iosMsg)) $iosSender = 'bKash';
            elseif (preg_match('/\bNagad\b|Money\s+Received\.\s*Amount:\s*Tk.*TxnID:|Cash-In\s+Received\.\s*Amount:\s*Tk.*TxnID:/is', $iosMsg)) $iosSender = 'NAGAD';
            elseif (preg_match('/\bRocket\b|\bDBBL\b|A\/C:.*Tk[\d,.]+.*TxnId:/is', $iosMsg)) $iosSender = '16216';
            elseif (preg_match('/\bUpay\b/i', $iosMsg)) $iosSender = 'Upay';
            elseif (preg_match('/\bTallyPay\b|Helpline\s+16726/i', $iosMsg)) $iosSender = 'TallyPay';
            elseif (preg_match('/(?:প্রিয়|প্রিয়).*?আমরা\s+.+?\s+থেকে.*?T(?:xn|rx)\s*ID:|Dear\s+.+?,\s*We\s+have\s+received\s+(?:৳|Tk\.?|BDT)?\s*[\d,.]+\s+from\s+.*?,\s*T(?:xn|rx)\s*ID:/isu', $iosMsg)) $iosSender = 'DGePay';
            elseif (preg_match('/\bPathao\b|received\s+payment\s+BDT/i', $iosMsg)) $iosSender = 'PathaoPay';
            elseif (preg_match('/\bPrime\s*Bank\b|\bMyPrime\b|\bPrimeNow\b|credited\s+in\s+A\/c\s+\d+\*+\d+/i', $iosMsg)) $iosSender = 'PRIME BANK';
            elseif (preg_match('/\bDhaka\s*Bank\b/i', $iosMsg)) $iosSender = 'DHAKA BANK';
            elseif (preg_match('/\bBank\s*Asia\b/i', $iosMsg)) $iosSender = 'BANK ASIA';
            elseif (preg_match('/\bAB\s*Bank\b/i', $iosMsg)) $iosSender = 'AB BANK';
            elseif (preg_match('/\bEastern\s*Bank\b|\bEBL\b/i', $iosMsg)) $iosSender = 'EBL';
            elseif (preg_match('/\bUCB\b|\bUnited\s*Commercial\s*Bank\b/i', $iosMsg)) $iosSender = 'UCB';
            elseif (preg_match('/\bCellfin\b|\bIBBL\b|\bIslami\s*Bank\b/i', $iosMsg)) $iosSender = 'IBBL';
            elseif (preg_match('/\bJBPLC\b|\bJanata\s*Bank\b|www\.jb\.com\.bd/i', $iosMsg)) $iosSender = 'JANATA BANK';
            elseif (preg_match('/\bTap\b/i', $iosMsg)) $iosSender = 'Tap';
            elseif (preg_match('/(?:Tk\.?|BDT)\s*[\d,.]+\s+(?:Deposit|Credited).*A\/?C[:#]?/is', $iosMsg)) $iosSender = 'CITY BANK';
            elseif (preg_match('/credited\s+to\s+(?:your\s+)?A\/?C[#:\s]/i', $iosMsg)) $iosSender = 'BRACBANK';
        }
        $_POST['action-companion'] = 'sms-transmit-bulk';
        $_POST['sms_list'] = json_encode([[
            'id'        => 'ios-' . bin2hex(random_bytes(6)),
            'sender'    => $iosSender,
            'message'   => $iosMsg,
            'simSlot'   => $iosSim !== '' ? $iosSim : 'sim1',
            'timestamp' => (string)(time() * 1000)
        ]], JSON_UNESCAPED_UNICODE);
    }

    if(isset($_POST['action-companion'])){
    if (function_exists('pp_emit_portal_handshake_headers')) {
        pp_emit_portal_handshake_headers();
    }
        $rawAction = $_POST['action-companion'] ?? '';
        $action = is_string($rawAction) ? $rawAction : '';
        $paymentPushActions = ['payment-push-settings', 'payment-push-enable', 'payment-push-disable',
            'payment-push-summary', 'payment-push-detail'];
        if (in_array($action, ['pending-payment-count', 'pending-payments', 'pending-payment-decision',
            'payment-summary', 'payment-detail', ...$paymentPushActions], true)) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            $respond = static function (array $result): void {
                echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
            };
            if (!empty($pp_demo_mode) || !str_starts_with($site_url, 'https://')) {
                $respond(['status' => 'false', 'message' => 'Payment review requires a secure portal connection.']);
                exit;
            }
            try {
                $db = connectDatabase();
                $selector = ppDeviceTokenSelector($db, $db_prefix, $_POST['token'] ?? null);
                $context = $selector === '' ? ['code' => 'PAIR_REQUIRED'] : ppCompanionReviewContext($db, $db_prefix, $selector);
                if (isset($context['code'])) {
                    $respond(['status' => 'false', 'code' => $context['code'],
                        'message' => $context['code'] === 'PAIR_REQUIRED'
                            ? 'Scan a fresh device QR code from the website to enable payment review.'
                            : 'This device no longer has access to this brand’s transactions.']);
                    exit;
                }
                if (in_array($action, $paymentPushActions, true)) {
                    require_once __DIR__ . '/pp-payment-push-api.php';
                    $respond(ppPaymentPushApi($db, $db_prefix, $context, $action, $_POST));
                    exit;
                }
                if ($action === 'payment-summary') {
                    $respond(ppCompanionPaymentSummary($db, $db_prefix, $context));
                    exit;
                }
                if ($action === 'payment-detail') {
                    $ref = $_POST['ref'] ?? null;
                    $respond(ppCompanionPaymentDetail($db, $db_prefix, $context, is_string($ref) ? $ref : ''));
                    exit;
                }
                if ($action !== 'pending-payment-decision') {
                    $page = filter_var($_POST['page'] ?? '1', FILTER_VALIDATE_INT) ?: 1;
                    $filter = $_POST['filter'] ?? null;
                    $search = $_POST['search'] ?? '';
                    $respond(ppCompanionPendingPayments($db, $db_prefix, $context, $page, $action === 'pending-payment-count',
                        is_string($filter) ? $filter : 'pending', is_string($search) ? $search : '', $filter === null));
                    exit;
                }

                if (!ppDeviceCanReviewPayments((string) ($context['device']['device_id'] ?? ''))) {
                    $respond(['status' => 'false', 'message' => 'This device is not allowed to approve or reject pending payments.']);
                    exit;
                }

                $bulkAction = $_POST['decision'] ?? null;
                $ref = $_POST['ref'] ?? null;
                if (!in_array($bulkAction, ['approved', 'canceled'], true)
                    || !is_string($ref) || !preg_match('/\A[A-Za-z0-9_-]{1,30}\z/', $ref)) {
                    $respond(['status' => 'false', 'message' => 'The payment reference or decision is invalid.']);
                    exit;
                }
                $bulkUser = $context['user'];
                $bulkBrand = $context['brand'];
                $bulkPermissions = $context['permissions'];
                $bulkAuthenticated = true;
                $bulkSelected = [$ref];
                $bulkReviewBrand = (string) $bulkBrand['brand_id'];
                $bulkCsrf = '';
                $ppAdminAuditWriteState = ['changed' => 0, 'failed' => false];
                $bulkRespond = static function (array $result) use ($bulkUser, $bulkBrand, $bulkAction, $ref, $context, $respond): void {
                    global $ppAdminAuditWriteState;
                    if (!empty($ppAdminAuditWriteState['changed'])) {
                        ppRecordAdminAudit($bulkUser, $bulkBrand, 'transaction-bulk-action',
                            $result['status'] === 'true' ? 'completed' : 'partial',
                            "$bulkAction $ref via device " . $context['device']['device_id']);
                    }
                    unset($result['csrf_token']);
                    $respond($result);
                };
                require __DIR__ . '/pp-transaction-bulk-action.php';
            } catch (Throwable $error) {
                error_log('Companion payment review failed: ' . get_class($error));
                $respond(['status' => 'false', 'message' => 'Could not confirm the request. Refresh payments to check the latest status.']);
            }
            exit;
        }
        if ($action !== 'login') {
            $token = $_POST['token'] ?? '';
            try {
                $_POST['token'] = is_string($token) && preg_match('/\A[0-9]{10}\z/', $token)
                    ? $token : ppDeviceTokenSelector(connectDatabase(), $db_prefix, $token);
            } catch (Throwable $error) {
                $_POST['token'] = '';
                error_log('Companion token verification unavailable.');
            }
        }

        if($action == ""){
            echo json_encode(['status' => "false", 'title' => 'Oops! Something went wrong', 'message' => 'Your request could not be processed. Please try again.']);
        }else{
            if($action == "login"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    header('Content-Type: application/json; charset=UTF-8');
                    header('Cache-Control: no-store');
                    $otp = $_POST['onetimepassword'] ?? null;
                    if (!is_string($otp) || !preg_match('/\A[0-9]{10}\z/', $otp)) {
                        echo json_encode(['status' => 'false', 'title' => 'Incomplete Information', 'message' => 'Enter a valid pairing code.']);
                        exit;
                    }
                    try {
                        if (!ppAuthThrottle('companion-pair-ip', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), 100, 600)) {
                            echo json_encode(['status' => 'false', 'message' => 'Too many pairing attempts. Try again shortly.']);
                            exit;
                        }
                        $details = [];
                        foreach (['name', 'model', 'android_level', 'app_version'] as $field) {
                            $input = $_POST[$field] ?? '';
                            $details[$field] = is_string($input) ? substr($input, 0, 150) : '';
                        }
                        [$token, $device] = ppRedeemCompanionPairing(connectDatabase(), $db_prefix, $otp, $details);
                    } catch (Throwable $error) {
                        echo json_encode(['status' => 'false', 'message' => 'Use a fresh pairing code and try again.']);
                        exit;
                    }
                    try {
                        ppSaveDeviceInfo(array_merge($device, $details), $_POST['device_info'] ?? null);
                        if (function_exists('addNotification')) {
                            addNotification('New Device Added', 'A companion device connected successfully.', 'success');
                        }
                    } catch (Throwable $error) {
                        error_log('Companion device paired, but metadata or notification could not be saved.');
                    }
                    echo json_encode(['status' => 'true', 'token' => $token]);
                }
            }

            if($action == "heartbeat"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => false, 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    $token = escape_string($_POST['token'] ?? '');
                    if($token == ""){
                        echo json_encode(['status' => false, 'title' => 'Authentication Failed', 'code' => 'invalid_token', 'message' => 'Missing device token.']);
                    }else{
                        $params = [ ':otp' => $token, ':status' => 'used' ];
                        $response = json_decode(getData($db_prefix.'device','WHERE otp = :otp AND status = :status', 'id, device_id FROM', $params),true);
                        if($response['status'] == true){
                            $hbCols = ['updated_date'];
                            $hbVals = [getCurrentDatetime('Y-m-d H:i:s')];
                            foreach (['model', 'android_level', 'app_version'] as $df) {
                                if (isset($_POST[$df]) && is_string($_POST[$df]) && trim($_POST[$df]) !== '') {
                                    $hbCols[] = $df;
                                    $hbVals[] = substr(trim($_POST[$df]), 0, 150);
                                }
                            }
                            updateData($db_prefix.'device', $hbCols, $hbVals, "id = '" . $response['response'][0]['id'] . "'");
                            echo json_encode(['status' => true, 'message' => 'Device heartbeat recorded.']);
                        }else{
                            echo json_encode(['status' => false, 'title' => 'Authentication Failed', 'code' => 'invalid_token', 'message' => 'Invalid or revoked device token.']);
                        }
                    }
                }
            }
            if($action == "account-information"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    $token = escape_string($_POST['token'] ?? '');

                    if($token == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                    }else{
                        $params = [ ':otp' => $token, ':status' => 'used' ];

                        $response = json_decode(getData($db_prefix.'device','WHERE otp = :otp AND status = :status', '* FROM', $params),true);
                        if($response['status'] == true){
                            $aiCols = ['updated_date'];
                            $aiVals = [getCurrentDatetime('Y-m-d H:i:s')];
                            foreach (['model', 'android_level', 'app_version'] as $df) {
                                if (isset($_POST[$df]) && is_string($_POST[$df]) && trim($_POST[$df]) !== '') {
                                    $aiCols[] = $df;
                                    $aiVals[] = substr(trim($_POST[$df]), 0, 150);
                                }
                            }
                            updateData($db_prefix.'device', $aiCols, $aiVals, "id = '" . $response['response'][0]['id'] . "'");

                            $params = [ ':cookie' => $response['response'][0]['d_id'] ];

                            $responseLog = json_decode(getData($db_prefix.'browser_log','WHERE cookie = :cookie', '* FROM', $params),true);
                            if($responseLog['status'] == true){
                                $params = [ ':a_id' => $responseLog['response'][0]['a_id'] ];
                                
                                $responseAdmin = json_decode(getData($db_prefix.'admin','WHERE a_id = :a_id', '* FROM', $params),true);
                                if($responseAdmin['status'] == true){

                                    $pp_dev_brand_id = $response['response'][0]['brand_id'] ?? ($responseLog['response'][0]['brand_id'] ?? '');
                                    $pp_brand_logo_url = '';
                                    $pp_brand_meta_q = ($pp_dev_brand_id !== '' && $pp_dev_brand_id !== '--')
                                        ? getData($db_prefix.'brands', 'WHERE brand_id = :bid', 'favicon, logo FROM', [':bid' => $pp_dev_brand_id])
                                        : getData($db_prefix.'brands', 'ORDER BY id ASC LIMIT 1', 'favicon, logo FROM');
                                    $pp_brand_meta_res = json_decode($pp_brand_meta_q, true);
                                    if (!empty($pp_brand_meta_res['status']) && !empty($pp_brand_meta_res['response'][0])) {
                                        $pp_b_fav = trim((string)($pp_brand_meta_res['response'][0]['favicon'] ?? ''));
                                        $pp_b_logo = trim((string)($pp_brand_meta_res['response'][0]['logo'] ?? ''));
                                        $pp_pick_logo = ($pp_b_fav !== '' && $pp_b_fav !== '--') ? $pp_b_fav : (($pp_b_logo !== '' && $pp_b_logo !== '--') ? $pp_b_logo : '');
                                        if ($pp_pick_logo !== '') {
                                            $pp_brand_logo_url = preg_match('#^https?://#i', $pp_pick_logo) ? $pp_pick_logo : (rtrim($site_url, '/') . '/' . ltrim($pp_pick_logo, '/'));
                                        }
                                    }
                                    if ($pp_brand_logo_url === '') {
                                        $pp_brand_logo_url = !empty($professorpay_favicon) ? $professorpay_favicon : (rtrim($site_url, '/') . '/assets/images/default_favicon.png');
                                    }
                                    $response_result = json_decode(getData($db_prefix.'sms_data',' WHERE source = "app" AND device_id = "'.$response['response'][0]['device_id'].'" AND status NOT IN ("awaiting-review") ORDER BY 1 DESC'),true);

                                    if ($response_result['status'] == true) {

                                        $response = [
                                            'status' => 'true',
                                            'fullname' => $responseAdmin['response'][0]['full_name'] ?? '',
                                            'email'    => $responseAdmin['response'][0]['email'] ?? '',
                                            'brand_logo' => $pp_brand_logo_url,
                                            'stored_count'   => 0,
                                            'used_count' => 0,
                                            'error_count'    => 0,
                                            'stored'   => [],
                                            'used' => [],
                                            'error'    => []
                                        ];

                                        $pp_app_tz = '';
                                        if ($pp_dev_brand_id === '' || $pp_dev_brand_id === '--') {
                                            $pp_dev_brand_id = $response_result['response'][0]['brand_id'] ?? '';
                                        }
                                        if ($pp_dev_brand_id !== '' && $pp_dev_brand_id !== '--') {
                                            $pp_brand_tz_res = json_decode(getData($db_prefix.'brands', 'WHERE brand_id = :bid', 'timezone FROM', [':bid' => $pp_dev_brand_id]), true);
                                            if (!empty($pp_brand_tz_res['status']) && !empty($pp_brand_tz_res['response'][0]['timezone']) && $pp_brand_tz_res['response'][0]['timezone'] !== '--') {
                                                $pp_app_tz = $pp_brand_tz_res['response'][0]['timezone'];
                                            }
                                        }
                                        if ($pp_app_tz === '') {
                                            $pp_sys_tz = get_env('geneal-application-settings-default_timezone');
                                            $pp_app_tz = ($pp_sys_tz === '--' || $pp_sys_tz === '') ? 'Asia/Dhaka' : $pp_sys_tz;
                                        }

                                        foreach ($response_result['response'] as $row) {
                                            $json_status = ($row['status'] === 'approved') ? 'stored' : $row['status'];

                                            $item = [
                                                'id'        => $row['id'],
                                                'sender'    => $row['sender'],
                                                'message'   => $row['message'],
                                                'reason'   => $row['reason'],
                                                'simslot'   => $row['simslot'],
                                                'timestamp' => convertUTCtoUserTZ($row['created_date'], $pp_app_tz, "M d, Y h:i A"),
                                                'status'    => $json_status
                                            ];

                                            switch ($row['status']) {
                                                case 'approved':
                                                case 'awaiting-review':
                                                    $response['stored'][] = $item;
                                                    $response['stored_count']++;
                                                    break;

                                                case 'used':
                                                    $response['used'][] = $item;
                                                    $response['used_count']++;
                                                    break;

                                                case 'error':
                                                    $response['error'][] = $item;
                                                    $response['error_count']++;
                                                    break;
                                            }
                                        }

                                        echo json_encode($response);
                                    }else{
                                        $response = [
                                            'status' => 'true',
                                            'fullname' => $responseAdmin['response'][0]['full_name'] ?? '',
                                            'email'    => $responseAdmin['response'][0]['email'] ?? '',
                                            'brand_logo' => $pp_brand_logo_url,
                                            'stored_count'   => 0,
                                            'used_count' => 0,
                                            'error_count'    => 0,
                                            'stored'   => [],
                                            'used' => [],
                                            'error'    => []
                                        ];

                                        echo json_encode($response);
                                    }
                                }else{
                                    echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                                }
                            }else{
                                echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                            }
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                        }
                    }
                }
            }

            if($action == "sms-transmit-bulk"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    $token = escape_string($_POST['token'] ?? '');
                    $sms_list_raw = $_POST['sms_list'] ?? '';

                    if($token == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                    }else{
                        $params = [ ':otp' => $token, ':status' => 'used' ];

                        $response = json_decode(getData($db_prefix.'device','WHERE otp = :otp AND status = :status', '* FROM', $params),true);
                        if($response['status'] == true){
                            $sms_list = json_decode($sms_list_raw, true);

                            foreach ($sms_list as $sms) {
                                $id = trim((string)escape_string($sms['id'] ?? ''));
                                $sender = trim((string)escape_string($sms['sender'] ?? ''));
                                $message = trim(str_replace(["\r\n", "\r"], "\n", (string)($sms['message'] ?? '')));
                                $simslot = trim((string)escape_string($sms['simSlot'] ?? ''));
                                $timestamp = trim((string)escape_string($sms['timestamp'] ?? ''));
                                
                                $status = 'approved';
                                $reason = '--';

                                $device_id = $response['response'][0]['device_id'];

                                $senderInfo = senderWhitelist($sender);
                                if($senderInfo) {
                                    $sender_key = $senderInfo['provider_key'];
                                    $currency = $senderInfo['currency'];
                                    $balance_verify = $senderInfo['balance_verify'];
                                }else{
                                    $sender_key = '--';
                                    $currency = '--';
                                    $balance_verify = '--';
                                }

                                $result = MFSMessageVerified($sender_key, $message);

                                if ($result === false) {
                                    $status = 'error';
                                    $reason = 'Invalid or unknown message. Code 101';

                                    $columns = ['source', 'device_id', 'sender', 'sender_key', 'simslot', 'status', 'message', 'reason', 'created_date', 'updated_date'];
                                    $values = ['app', $device_id, $sender, $sender_key, $simslot, $status, $message, $reason, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                    insertData($db_prefix.'sms_data', $columns, $values);

                                    $columns = ['last_sync'];
                                    $values = [getCurrentDatetime('Y-m-d H:i:s')];

                                    $condition = "id = '".$response['response'][0]['id']."'"; 
                                    
                                    updateData($db_prefix.'device', $columns, $values, $condition);

                                    echo json_encode(['status' => "false", 'title' => 'Invalid or unknown MFS message', 'message' => 'Please fill in all required fields before proceeding.']);
                                } else {
                                    $type = escape_string($result['type'] ?? '');
                                    $amount = escape_string($result['amount'] ?? '0');
                                    $balance = escape_string($result['balance'] ?? '0');
                                    $phone_number = escape_string($result['sender'] ?? '');
                                    $transaction_id = escape_string($result['trxid'] ?? '');
                                    $datetime = escape_string($result['datetime'] ?? '');

                                    
                                    if ($sender_key === 'rocket' && $type === 'Bank') {
                                        $sender_key = 'dbbl_bank';
                                        $balance_verify = 'false';
                                    }

                                    if($type == "" || $amount == "" || $phone_number == "" || $transaction_id == ""){
                                        $status = 'error';
                                        $reason = 'Invalid or unknown message. Code 102';

                                        $columns = ['source', 'device_id', 'sender', 'sender_key', 'simslot', 'status', 'message', 'reason', 'created_date', 'updated_date'];
                                        $values = ['app', $device_id, $sender, $sender_key, $simslot, $status, $message, $reason, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        insertData($db_prefix.'sms_data', $columns, $values);

                                        $columns = ['last_sync'];
                                        $values = [getCurrentDatetime('Y-m-d H:i:s')];

                                        $condition = "id = '".$response['response'][0]['id']."'"; 
                                        
                                        updateData($db_prefix.'device', $columns, $values, $condition);

                                        echo json_encode(['status' => "false", 'title' => 'Invalid or unknown MFS message', 'message' => 'Please fill in all required fields before proceeding.']);
                                        exit();
                                    }

                                    require_once __DIR__ . '/pp-companion-sms.php';
                                    $now = getCurrentDatetime('Y-m-d H:i:s');
                                    $smsCreatedDate = function_exists('pp_resolve_sms_created_date')
                                        ? pp_resolve_sms_created_date(is_array($sms) ? $sms : [], is_array($result) ? $result : [], $now)
                                        : $now;
                                    $reviewReason = $result['review_reason'] ?? null;
                                    if (!$reviewReason && function_exists('pp_validate_sms_temporal')) {
                                        $temporalCheck = pp_validate_sms_temporal(is_array($result) ? $result : [], $message);
                                        if (empty($temporalCheck['ok'])) {
                                            $reviewReason = $temporalCheck['reason'] ?? 'SMS date/time mismatch. Held for manual review.';
                                        }
                                    }
                                    try {
                                        $saved = ppStoreCompanionReceipt(connectDatabase(), $db_prefix, [
                                            'source' => 'app',
                                            'device_id' => $device_id,
                                            'sender' => $sender,
                                            'sender_key' => $sender_key,
                                            'simslot' => $simslot,
                                            'number' => $phone_number,
                                            'amount' => money_sanitize($amount),
                                            'currency' => $currency,
                                            'trx_id' => $transaction_id,
                                            'balance' => money_sanitize($balance),
                                            'type' => $type,
                                            'status' => $reviewReason ? 'awaiting-review' : 'approved',
                                            'message' => $message,
                                            'reason' => $reviewReason ?? '--',
                                            'created_date' => $smsCreatedDate,
                                            'updated_date' => $now
                                        ], $balance_verify !== 'false' && !$reviewReason);
                                    } catch (Throwable $error) {
                                        error_log('Companion receipt storage failed.');
                                        http_response_code(503);
                                        echo json_encode(['status' => 'false', 'title' => 'SMS Save Failed', 'message' => 'Could not store SMS record. Please retry.']);
                                        exit;
                                    }
                                    updateData($db_prefix.'device', ['last_sync'], [$now], 'id = '.(int) $response['response'][0]['id']);
                                    if ($saved) {
                                        echo json_encode(['status' => 'true', 'title' => 'SMS Data Created', 'message' => 'The sms data has been created successfully.']);
                                    } else {
                                        echo json_encode(['status' => 'false', 'title' => 'Duplicate Transaction', 'message' => 'The provided Transaction ID already exists in our system.']);
                                    }
                                }
                            }
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                        }
                    }
                }
                if (!empty($ppIsIosShortcutRequest)) {
                    exit;
                }
            }

            if($action == "sms-transmit-sender"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    $token = escape_string($_POST['token'] ?? '');

                    if($token == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                    }else{
                        $params = [ ':otp' => $token, ':status' => 'used' ];

                        $response = json_decode(getData($db_prefix.'device','WHERE otp = :otp AND status = :status', '* FROM', $params),true);
                        if($response['status'] == true){
                            $senders = senderWhitelist(null, null, 'senders');

                            echo json_encode(["status" => "true","senders" => $senders], JSON_PRETTY_PRINT);
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                        }
                    }
                }
            }

            if($action == "delete-sms-data"){
                if (!empty($pp_demo_mode)) {
                    echo json_encode(['status' => "false", 'title' => 'Demo Restriction', 'message' => 'This feature is disabled in the demo version.']);
                }else{
                    $token = escape_string($_POST['token'] ?? '');
                    $stored = escape_string($_POST['stored'] ?? '');
                    $used = escape_string($_POST['used'] ?? '');
                    $error = escape_string($_POST['error'] ?? '');

                    if($token == ""){
                        echo json_encode(['status' => "false", 'title' => 'Incomplete Information', 'message' => 'Please fill in all required fields before proceeding.']);
                    }else{
                        $params = [ ':otp' => $token, ':status' => 'used' ];

                        $response = json_decode(getData($db_prefix.'device','WHERE otp = :otp AND status = :status', '* FROM', $params),true);
                        if($response['status'] == true){
                            $devIdEsc = escape_string((string)$response['response'][0]['device_id']);
                            $nowTs = getCurrentDatetime('Y-m-d H:i:s');
                            if (function_exists('pp_ensure_enum_value')) {
                                pp_ensure_enum_value('sms_data', 'status', "'deleted'", "`status` ENUM('approved','awaiting-review','used','error','deleted') NOT NULL DEFAULT 'approved'");
                            }
                            if($stored == "yes"){
                                updateData($db_prefix.'sms_data', ['status', 'updated_date'], ['deleted', $nowTs], "device_id = '".$devIdEsc."' AND status IN ('approved', 'awaiting-review')");
                            }

                            // Used SMS records are immutable settled-payment evidence and must never be deleted (prevents replay)

                            if($error == "yes"){
                                updateData($db_prefix.'sms_data', ['status', 'updated_date'], ['deleted', $nowTs], "device_id = '".$devIdEsc."' AND status = 'error'");
                            }

                            echo json_encode(['status' => "true", 'title' => 'Deletion Successful', 'message' => 'The selected data has been deleted successfully.']);
                        }else{
                            echo json_encode(['status' => "false", 'title' => 'Authentication Failed', 'message' => 'Please try again or scan the QR code again.']);
                        }
                    }
                }
            }

        }
        exit();
        } 

    if (isset($_POST['root'])) {
        if($global_user_login == true){
            $root = escape_string(trim($_POST['root'] ?? ''));
            $root = preg_replace('/[^a-zA-Z0-9\-\/_]/', '', $root); 

            if ($root == "") {
                echo json_encode(['status' => "false", 'message' => 'Something went wrong!']);
                exit;
            }

            $initPendingTrscount = 0;
            $response_dashboard_info = json_decode(getData($db_prefix.'transaction',' WHERE brand_id = "'.$global_response_brand['response'][0]['brand_id'].'" AND status = "pending"'),true);
            if($response_dashboard_info['status'] == true){
                foreach($response_dashboard_info['response'] as $row){
                    $initPendingTrscount++;
                }
            }
?> 
            <script>
                function initPendingTrs(){
                    var txBadge = document.querySelector(".nav-item-transaction .pp-tx-badge, .nav-item-transaction .bg-danger");
                    if (!txBadge) return;
                    <?php
                        if($initPendingTrscount == 0){
                    ?>
                           txBadge.classList.add('d-none');
                           txBadge.style.display = 'none';
                    <?php
                        }else{
                    ?>
                           txBadge.classList.remove('d-none');
                           txBadge.style.display = '';
                           txBadge.textContent = '<?= number_format($initPendingTrscount, 0) ?>';
                    <?php
                        }
                    ?>
                }
                initPendingTrs();
            </script>
<?php
            $base = __DIR__ . '/../pp-admin/pp-root/';

            if (file_exists($base . $root . '.php')) {
                include($base . $root . '.php');
            }

            else if (file_exists($base . $root . '/index.php')) {
                include($base . $root . '/index.php');
            } else {
                echo 'Page not found!';
                exit;
            }
        }else{
            echo json_encode(['status' => 'false', 'message' => 'Invalid request']);
        }
        exit;
    }

