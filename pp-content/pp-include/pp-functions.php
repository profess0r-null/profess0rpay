<?php
    declare(strict_types=1);

    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    if (date_default_timezone_get() !== 'UTC') {
        date_default_timezone_set('UTC');
    }

    $pp_functions_loaded = true;
    
    require_once __DIR__.'/pp-network-policy.php';
    require_once __DIR__.'/pp-auth-policy.php';
    require_once __DIR__.'/pp-payment-settlement.php';

    function pp_site_url($type = "Full") {
        
        
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ($_SERVER['SERVER_PORT'] ?? 80) == 443
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
                || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')
                || (isset($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], '"https"') !== false)
                || (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) === 'on');

        $protocol = $isHttps ? "https://" : "http://";

        
        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost'));
        $host = preg_match('/\A[a-z0-9.-]+(?::[0-9]{1,5})?\z/i', $rawHost) ? $rawHost : 'localhost';

        
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';

        
        $hostParts = explode('.', $host);
        $numParts = count($hostParts);

        if ($numParts >= 2) {
            
            $mainDomain = $hostParts[$numParts - 2] . '.' . $hostParts[$numParts - 1];
        } else {
            $mainDomain = $host; 
        }

        switch (strtolower($type)) {
            case "fulldomain":
                return $protocol.$host; 
            case "maindomain":
                return $mainDomain; 
            case "full":
            default:
                return $protocol . $host . $requestUri; 
        }
    }

    
    function pp_application_base_path(array $server, ?string $application_root = null): string {
        $root = realpath($application_root ?? __DIR__ . '/../..');
        $document_root = !empty($server['DOCUMENT_ROOT']) ? realpath($server['DOCUMENT_ROOT']) : false;
        if ($root !== false && $document_root !== false) {
            $root = rtrim(str_replace('\\', '/', $root), '/');
            $document_root = rtrim(str_replace('\\', '/', $document_root), '/');
            $same = PHP_OS_FAMILY === 'Windows' ? strcasecmp($root, $document_root) === 0 : $root === $document_root;
            if ($same) return '/';
            $prefix = $document_root . '/';
            $inside = PHP_OS_FAMILY === 'Windows'
                ? strncasecmp($root, $prefix, strlen($prefix)) === 0
                : str_starts_with($root, $prefix);
            if ($inside) return '/' . substr($root, strlen($prefix)) . '/';
        }

        foreach (['SCRIPT_NAME', 'ORIG_SCRIPT_NAME', 'PHP_SELF'] as $key) {
            if (preg_match('#^(.*?/)index\.php(?:/.*)?$#i', (string) ($server[$key] ?? ''), $match)) {
                return $match[1];
            }
        }
        return '/';
    }

    function pp_resolve_page(array $query, array $server): string {
        $page = $query['page'] ?? '';
        if (!is_string($page)) return '404';
        if ($page === '') {
            $path = parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $path = is_string($path) ? $path : '';
            $base = pp_application_base_path($server);
            if ($base !== '/' && $path === rtrim($base, '/')) {
                $path = '';
            } elseif ($base !== '/' && str_starts_with($path, $base)) {
                $path = substr($path, strlen($base));
            }
            $page = ltrim($path, '/');
            if ($page === 'index.php') {
                $page = '';
            } elseif (str_starts_with($page, 'index.php/')) {
                $page = substr($page, strlen('index.php/'));
            }
        }
        $page = trim($page, '/');
        if ($page === '') return 'homepageRedirect';
        return strpos($page, '..') === false && preg_match('/^[a-zA-Z0-9\/_-]+$/', $page) ? $page : '404';
    }

    function getAdminPath($url) {
        
        $url = explode('?', $url)[0];

        
        $pos = strpos($url, 'admin/');
        if ($pos === false) return ''; 

        
        $path = substr($url, $pos + strlen('admin/'));

        
        $path = trim($path, '/');

        return $path;
    }

    function getAuthorizationHeader() {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $val) {
                if (strtolower($key) === 'authorization') {
                    if (stripos(trim($val), 'Bearer ') === 0) {
                        return substr(trim($val), 7);
                    }
                }
                if (strtolower($key) === 'mhs-profess0rpay-api-key') {
                    return trim($val);
                }
                if (strtolower($key) === 'mhs-piprapay-api-key') {
                    return trim($val);
                }
            }
        }
    
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = trim($_SERVER['HTTP_AUTHORIZATION']);
            if (stripos($auth, 'Bearer ') === 0) {
                return substr($auth, 7);
            }
        }

        foreach ($_SERVER as $key => $value) {
            if (stripos($key, 'HTTP_MHS_PROFESS0RPAY_API_KEY') !== false || stripos($key, 'HTTP_MHS_PIPRAPAY_API_KEY') !== false) {
                return trim($value);
            }
        }
    
        return null;
    }

    function connectDatabase() {
        global $db_host, $db_port, $db_user, $db_pass, $db_name;
        $db_port = $db_port ?? 3306; 

        static $pdo = null;
        if ($pdo !== null) {
            return $pdo;
        }

    try {
            
            $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";

            
            $pdo = new PDO($dsn, $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, 
                PDO::ATTR_EMULATE_PREPARES => false               
            ]);

            return $pdo;
        } catch (PDOException $e) {
            error_log('Profess0rPay database connection failed.');
            http_response_code(503);
            exit('The service is temporarily unavailable.');
        }
    }

    function timeAgo($datetime) {
        global $global_response_brand;

        
        $userTimezone = (!empty($global_response_brand['response'][0]['timezone']) && $global_response_brand['response'][0]['timezone'] !== '--')
            ? $global_response_brand['response'][0]['timezone']
            : 'Asia/Dhaka';

        
        $tz = new DateTimeZone($userTimezone);

        
        $past = new DateTime($datetime, new DateTimeZone('UTC'));
        $past->setTimezone($tz);

        
        $now = new DateTime('now', $tz);

        
        $diff = $now->diff($past);

        if ($diff->y > 0) {
            return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        } elseif ($diff->m > 0) {
            return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        } elseif ($diff->d > 0) {
            return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
        } elseif ($diff->h > 0) {
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        } elseif ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        } else {
            return 'Just now';
        }
    }

    function getCurrentDatetime($format = 'Y-m-d H:i:s') {
        $currentDatetime = new DateTime();

        return $currentDatetime->format($format);
    }   

    function getUserDeviceInfo() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    
        if (preg_match('/mobile/i', $userAgent)) {
            $deviceType = "Mobile";
        } elseif (preg_match('/tablet/i', $userAgent)) {
            $deviceType = "Tablet";
        } else {
            $deviceType = "Desktop";
        }
    
        if (preg_match('/Windows/i', $userAgent)) {
            $os = "Windows";
        } elseif (preg_match('/Mac/i', $userAgent)) {
            $os = "Mac OS";
        } elseif (preg_match('/Linux/i', $userAgent)) {
            $os = "Linux";
        } elseif (preg_match('/Android/i', $userAgent)) {
            $os = "Android";
        } elseif (preg_match('/iPhone|iPad/i', $userAgent)) {
            $os = "iOS";
        } else {
            $os = "Unknown OS";
        }
    
        if (preg_match('/MSIE|Trident/i', $userAgent)) {
            $browser = "Internet Explorer";
        } elseif (preg_match('/Firefox/i', $userAgent)) {
            $browser = "Firefox";
        } elseif (preg_match('/Chrome/i', $userAgent)) {
            $browser = "Chrome";
        } elseif (preg_match('/Safari/i', $userAgent)) {
            $browser = "Safari";
        } elseif (preg_match('/Opera|OPR/i', $userAgent)) {
            $browser = "Opera";
        } elseif (preg_match('/Edge/i', $userAgent)) {
            $browser = "Edge";
        } else {
            $browser = "Unknown Browser";
        }
    
        return [
            'ip_address' => $ipAddress,
            'device' => $deviceType,
            'os' => $os,
            'browser' => $browser
        ];
    }

    
    function setsCookie($cookieName, $cookieValue, $days = 365) {
        $expiryTime = time() + ($days * 24 * 60 * 60);
    
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
    
        setcookie($cookieName, $cookieValue, [
            'expires' => $expiryTime,
            'path' => '/',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax', 
        ]);
    }
    
    
    function getCookie($cookieName) {
        return $_COOKIE[$cookieName] ?? null;
    }
    
    
    function logoutCookie() {
        
        foreach ($_COOKIE as $name => $value) {
            if ($name === 'pp_login_device') continue;
            setcookie($name, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }
    
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();
    }

    function escape_string($value) {
        if (!is_string($value)) {
            return $value;
        }
        $search = array('\\', "\0", "\n", "\r", "'", '"', "\x1a");
        $replace = array('\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z');
        return str_replace($search, $replace, $value);
    }   

    function getData($tableName, $coloum_name, $type = "* FROM", $params = []) {
        $pdo = connectDatabase(); 

        
        $sql = "SELECT $type `$tableName` $coloum_name";

        try {
            $stmt = $pdo->prepare($sql); 

            
            foreach ($params as $key => $value) {
                
                $pdoType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue(is_int($key) ? $key + 1 : $key, $value, $pdoType);
            }

            $stmt->execute(); 

            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($data as &$row) {
                foreach ($row as $col => $val) {
                    if (is_null($val)) {
                        $row[$col] = '--';
                    }
                }
            }

            if ($data) {
                return json_encode(['status' => true, 'response' => $data]);
            } else {
                return json_encode(['status' => false, 'response' => []]);
            }

        } catch (PDOException $e) {
            $errMsg = "getData PDO Error: " . $e->getMessage();
            if (class_exists('Profess0rPayLogger')) { Profess0rPayLogger::log('Database Error', $errMsg, __FILE__, __LINE__); }
            error_log($errMsg);
            return json_encode(['status' => false, 'response' => []]);
        }
    }

    function insertData($tableName, $columns, $values) {
        $pdo = connectDatabase(); 

        try {
            $stmtColumns = $pdo->prepare("SHOW COLUMNS FROM `$tableName`");
            $stmtColumns->execute();
            $tableCols = $stmtColumns->fetchAll(PDO::FETCH_ASSOC);

            $finalColumns = [];
            $finalValues = [];
            $placeholders = [];

            $userData = array_combine($columns, $values);

            foreach ($tableCols as $col) {
                $colName = $col['Field'];

                if (strpos(strtolower($col['Extra']), 'auto_increment') !== false && !isset($userData[$colName])) {
                    continue;
                }

                $finalColumns[] = $colName;
                $placeholders[] = ":val_$colName";

                if (isset($userData[$colName])) {
                    $finalValues[$colName] = $userData[$colName];
                } else {
                    if ($col['Default'] !== null) {
                        $finalValues[$colName] = $col['Default'];
                    } else {
                        $finalValues[$colName] = "--";
                    }
                }
            }

            $sql = "INSERT INTO `$tableName` (" . implode(", ", $finalColumns) . ") VALUES (" . implode(", ", $placeholders) . ")";
            $stmt = $pdo->prepare($sql);

            foreach ($finalValues as $colName => $val) {
                $stmt->bindValue(":val_$colName", $val);
            }

            $saved = $stmt->execute();
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult($saved ? $stmt->rowCount() : 0, !$saved);
            return $saved;

        } catch (PDOException $e) {
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult(0, true);
            $errMsg = "Insert failed: " . $e->getMessage();
            if (class_exists('Profess0rPayLogger')) { Profess0rPayLogger::log('Database Error', $errMsg, __FILE__, __LINE__); }
            error_log($errMsg);
            return false;
        }
    }

    function updateData($tableName, $columns, $values, $condition) {
        $pdo = connectDatabase(); 

        $setClauses = [];
        foreach ($columns as $index => $col) {
            $setClauses[] = "$col = :val$index";
        }
        $setString = implode(", ", $setClauses);

        $sql = "UPDATE `$tableName` SET $setString WHERE $condition";

        try {
            $stmt = $pdo->prepare($sql);

            foreach ($values as $index => $value) {
                if ($value === "" || is_null($value)) {
                    $value = "--";
                }

                $stmt->bindValue(":val$index", $value);
            }

            $saved = $stmt->execute();
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult($saved ? $stmt->rowCount() : 0, !$saved);
            return $saved; 
        } catch (PDOException $e) {
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult(0, true);
            $errMsg = "updateData PDO Error: " . $e->getMessage();
            if (class_exists('Profess0rPayLogger')) { Profess0rPayLogger::log('Database Error', $errMsg, __FILE__, __LINE__); }
            error_log($errMsg);
            return false;
        }
    }

    function deleteData($tableName, $condition) {
        $pdo = connectDatabase(); 

        $sql = "DELETE FROM `$tableName` WHERE $condition";

        try {
            $stmt = $pdo->prepare($sql);
            $saved = $stmt->execute();
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult($saved ? $stmt->rowCount() : 0, !$saved);
            return $saved; 
        } catch (PDOException $e) {
            if (function_exists('ppAdminAuditWriteResult')) ppAdminAuditWriteResult(0, true);
            $errMsg = "deleteData PDO Error: " . $e->getMessage();
            if (class_exists('Profess0rPayLogger')) { Profess0rPayLogger::log('Database Error', $errMsg, __FILE__, __LINE__); }
            error_log($errMsg);
            return false;
        }
    }

    function limit_checker($tableName, $db_prefix) {
        $count = 1;

        if($tableName == "transactions"){
            $response_limit = json_decode(getData($db_prefix.'transaction',' WHERE status = "completed"'),true);
            if($response_limit['status'] == true){
                foreach($response_limit['response'] as $row){
                    $count = $count+1;
                }
            }
        }else{
            $response_limit = json_decode(getData($db_prefix.'domain',' '),true);
            if($response_limit['status'] == true){
                foreach($response_limit['response'] as $row){
                    $count = $count+1;
                }
            }
        }

        return $count; 
    }

    function generateStrongPassword($length = 8) {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@#$%&!';
        $password = '';
        for ($index = 0; $index < $length; $index++) $password .= $chars[random_int(0, strlen($chars) - 1)];
        return $password;
    }

    function generateItemID($length = 10, $maxLength = 10)
    {
        
        $length = ($length > $maxLength) ? $maxLength : $length;

        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= random_int(0, 9);
        }

        return $id;
    }

    function generateOrderID($length = 27)
    {
        $length = max(6, (int)$length);
        $lower = 'abcdefghijklmnopqrstuvwxyz';
        $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $digits = '0123456789';
        $all = $lower . $upper . $digits;
        $maxIdx = strlen($all) - 1;

        
        $chars = [
            $lower[random_int(0, strlen($lower) - 1)],
            $upper[random_int(0, strlen($upper) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, $maxIdx)];
        }

        
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $chars[$i];
            $chars[$i] = $chars[$j];
            $chars[$j] = $tmp;
        }

        return implode('', $chars);
    }

    function pp_get_default_payment_link_code($brandId)
    {
        global $db_prefix;
        $brandId = trim((string)$brandId);
        if ($brandId === '') {
            return '';
        }

        $existing = get_env('payment-link-default-code', $brandId);
        if (!empty($existing) && $existing !== '--' && preg_match('/^[A-Za-z0-9]{4,20}$/', $existing)) {
            return $existing;
        }

        $pdo = connectDatabase();
        for ($attempt = 0; $attempt < 15; $attempt++) {
            $code = generateOrderID(6);
            $stmt = $pdo->prepare("SELECT brand_id FROM `{$db_prefix}env` WHERE option_name = 'payment-link-default-code' AND value = ? LIMIT 1");
            $stmt->execute([$code]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                set_env('payment-link-default-code', $code, $brandId);
                return $code;
            }
        }

        return $brandId;
    }

    function pp_resolve_brand_by_default_code($identifier)
    {
        global $db_prefix;
        $identifier = trim((string)$identifier);
        if ($identifier === '') {
            return '';
        }

        $pdo = connectDatabase();
        $stmt = $pdo->prepare("SELECT brand_id FROM `{$db_prefix}env` WHERE option_name = 'payment-link-default-code' AND BINARY value = ? LIMIT 1");
        $stmt->execute([$identifier]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['brand_id'])) {
            return $row['brand_id'];
        }

        
        return $identifier;
    }

    function getNameChars(string $fullName, int $length = 2): string
    {
        $fullName = trim($fullName);

        if ($fullName === '' || $length <= 0) {
            return '';
        }

        
        $parts = array_values(array_filter(explode(' ', $fullName)));

        
        if (count($parts) > 1) {
            $first = $parts[0];
            $last  = end($parts);

            $result = strtoupper(
                substr($first, 0, 1) .
                substr($last, 0, max(0, $length - 1))
            );
        } else {
            
            $result = strtoupper(substr($parts[0], 0, $length));
        }

        return $result;
    }

    function moneyToInt(string $amount, int $decimals = 2): int {
        $amount = money_sanitize($amount);
        $multiplier = bcpow("10", (string)$decimals);
        return (int) bcmul($amount, $multiplier, 0);
    }

    function intToMoney(int $amount, int $decimals = 2): string {
        $divisor = bcpow("10", (string)$decimals);
        return bcdiv((string)$amount, $divisor, $decimals);
    }

    function money_sanitize(string|int|float|null $value): string {
        if (is_numeric($value)) {
            return (string)$value;
        }
        return "0";
    }

    function money_add($a, $b, int $scale = 8): string {
        $a = money_sanitize($a);
        $b = money_sanitize($b);
        return bcadd($a, $b, $scale);
    }

    function money_sub($a, $b, int $scale = 8): string {
        $a = money_sanitize($a);
        $b = money_sanitize($b);
        return bcsub($a, $b, $scale);
    }

    function money_mul($a, $b, int $scale = 8): string {
        $a = money_sanitize($a);
        $b = money_sanitize($b);
        return bcmul($a, $b, $scale);
    }

    function money_div($a, $b, int $scale = 8): string {
        $a = money_sanitize($a);
        $b = money_sanitize($b);
        if (bccomp($b, '0', $scale) === 0) {
            return "0";
        }
        return bcdiv($a, $b, $scale);
    }

    function money_round($amount, int $decimals = 2): string {
        $amount = money_sanitize($amount);
        $factor = bcpow('10', (string)($decimals + 1));
        $tmp = bcmul($amount, $factor, 0);
        $tmp = bcdiv($tmp, '10', 0); 
        return bcdiv($tmp, bcpow('10', (string)$decimals), $decimals);
    }

    function pp_get_gateway_options($gateway_id = '', $brand_id = ''){
        global $db_prefix;

        $options = [];

        if ($gateway_id === '' || $brand_id === '') {
            return $options;
        }

        $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $brand_id ];
        $response_gateways_parameter = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = :gateway_id AND brand_id = :brand_id', '* FROM', $params),true);

        if ($response_gateways_parameter['status'] == true) {
            foreach($response_gateways_parameter['response'] as $field){
                $value = $field['value'];

                if(!empty($field['multiple']) && !empty($value)){
                    $value = is_array($value) ? $value : json_decode($value, true);
                }

                $options[$field['option_name']] = $value;
            }
        }

        return $options;
    }

    function pp_bkash_tokenized_refund($transaction = [], $refund = []){
        $gateway_id = $transaction['gateway_id'] ?? '';
        $brand_id = $transaction['brand_id'] ?? '';

        if ($gateway_id === '' || $brand_id === '') {
            return [
                'status' => false,
                'message' => 'Gateway or brand not found.',
            ];
        }

        $options = $refund['options'] ?? pp_get_gateway_options($gateway_id, $brand_id);

        if (empty($options)) {
            return [
                'status' => false,
                'message' => 'bKash configuration is missing.',
            ];
        }

        if (isset($options['auto_refund']) && $options['auto_refund'] === 'off') {
            return [
                'status' => false,
                'message' => 'Auto refund is disabled for this gateway.',
            ];
        }

        $gateway_path = __DIR__ . '/../pp-modules/pp-gateways/bkash-api-tokenized/class.php';
        if (!file_exists($gateway_path)) {
            return [
                'status' => false,
                'message' => 'bKash gateway not installed.',
            ];
        }

        require_once $gateway_path;

        if (!class_exists('BkashApiTokenizedGateway')) {
            return [
                'status' => false,
                'message' => 'bKash gateway class not found.',
            ];
        }

        $gateway = new BkashApiTokenizedGateway();

        if (!method_exists($gateway, 'refund')) {
            return [
                'status' => false,
                'message' => 'Refund not supported by this gateway.',
            ];
        }

        $payload = [
            'transaction' => $transaction,
            'options' => $options,
            'refund' => $refund,
        ];

        return $gateway->refund($payload);
    }

    function verifyPaymentTolerance(string|int|float $checkout, string|int|float $paid, string|int|float $tolerance): bool {
        $checkout  = money_round($checkout);
        $paid      = money_round($paid);
        $tolerance = money_round($tolerance);

        if (bccomp($checkout, "0", 8) <= 0 || bccomp($paid, "0", 8) <= 0) {
            return false;
        }

        
        $maxAllowed = money_add($checkout, $tolerance);

        return (
            bccomp($paid, $checkout, 8) >= 0 &&
            bccomp($paid, $maxAllowed, 8) <= 0
        );
    }

    function verifyGatewayPaymentTolerance(string $checkout, string $paid, array $options, string $fallbackBrandTolerance = "0"): bool {
        $hasGatewayTol = isset($options['underpaid_tolerance']) || isset($options['overpaid_tolerance']);
        if (!$hasGatewayTol) {
            return verifyPaymentTolerance($checkout, $paid, $fallbackBrandTolerance);
        }

        $checkout = money_round($checkout);
        $paid     = money_round($paid);
        if (bccomp($checkout, "0", 8) <= 0 || bccomp($paid, "0", 8) <= 0) {
            return false;
        }

        $rawUnder = (string)($options['underpaid_tolerance'] ?? '0');
        $rawOver  = (string)($options['overpaid_tolerance'] ?? '');
        $underTol = money_round(($rawUnder === '--' || $rawUnder === '') ? '0' : $rawUnder);
        $overTol  = money_round(($rawOver === '--' || $rawOver === '') ? (string)$fallbackBrandTolerance : $rawOver);

        if (bccomp($underTol, "0", 8) < 0) $underTol = "0";
        if (bccomp($overTol, "0", 8) < 0)  $overTol  = "0";

        $minAllowed = money_sub($checkout, $underTol);
        if (bccomp($minAllowed, "0", 8) < 0) $minAllowed = "0";

        if (bccomp($paid, $minAllowed, 8) < 0) {
            return false;
        }

        $maxAllowed = money_add($checkout, $overTol);
        if (bccomp($paid, $maxAllowed, 8) > 0) {
            return false;
        }

        return true;
    }

    function pp_load_gateway_options(array $gatewayRow): array {
        global $db_prefix;
        if (isset($gatewayRow['options'])) {
            if (is_array($gatewayRow['options'])) return $gatewayRow['options'];
            $decoded = json_decode((string)$gatewayRow['options'], true);
            if (is_array($decoded) && !empty($decoded)) return $decoded;
        }
        $gwId = trim((string)($gatewayRow['gateway_id'] ?? ''));
        if ($gwId === '') return [];
        $brandId = trim((string)($gatewayRow['brand_id'] ?? ''));
        static $cache = [];
        $cacheKey = $brandId . '|' . $gwId;
        if (isset($cache[$cacheKey])) return $cache[$cacheKey];
        try {
            $pdo = connectDatabase();
            if ($brandId !== '') {
                $stmt = $pdo->prepare("SELECT option_name, value FROM `{$db_prefix}gateways_parameter` WHERE gateway_id = ? AND brand_id = ?");
                $stmt->execute([$gwId, $brandId]);
            } else {
                $stmt = $pdo->prepare("SELECT option_name, value FROM `{$db_prefix}gateways_parameter` WHERE gateway_id = ?");
                $stmt->execute([$gwId]);
            }
            $opts = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $opts[(string)$r['option_name']] = (string)($r['value'] ?? '');
            }
            $cache[$cacheKey] = $opts;
            return $opts;
        } catch (Throwable $e) {
            return [];
        }
    }

    // Amount-audit: gateway restrictions must hold at verify time, not only in listings.
    function pp_gateway_allowed_for_txn(array $gatewayRow, array $txnRow, string $brandTz = 'Asia/Dhaka', ?string $netAmount = null): bool {
        $meta = json_decode((string)($txnRow['metadata'] ?? ''), true);
        if (is_array($meta) && !empty($meta['allowed_gateways']) && is_array($meta['allowed_gateways'])) {
            if (!in_array((string)($gatewayRow['gateway_id'] ?? ''), array_map('strval', $meta['allowed_gateways']), true)) return false;
        }
        if (pp_is_gateway_paused_now($gatewayRow, $brandTz)) return false;
        if ($netAmount !== null) {
            if (bccomp(money_round($netAmount), '0', 2) <= 0) return false;
            $min = money_sanitize($gatewayRow['min_allow'] ?? '0');
            $max = money_sanitize($gatewayRow['max_allow'] ?? '0');
            if (bccomp(money_round($netAmount), $min, 2) < 0) return false;
            if (bccomp($max, '0', 2) > 0 && bccomp(money_round($netAmount), $max, 2) > 0) return false;
        }
        return true;
    }

    function pp_is_gateway_paused_now(array $gatewayRow, string $timezone = 'Asia/Dhaka'): bool {
        $options = pp_load_gateway_options($gatewayRow);
        if (empty($options)) return false;
        $rawFlag = strtolower(trim((string)($options['pause_payments_hours'] ?? 'disable')));
        if (!in_array($rawFlag, ['enable', 'enabled', '1', 'true', 'yes', 'on'], true)) {
            return false;
        }
        $startStr = trim((string)($options['pause_start_time'] ?? ''));
        $endStr   = trim((string)($options['pause_end_time'] ?? ''));
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $startStr, $mStart) ||
            !preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $endStr, $mEnd)) {
            return false;
        }
        $startMin = ((int)$mStart[1]) * 60 + (int)$mStart[2];
        $endMin   = ((int)$mEnd[1]) * 60 + (int)$mEnd[2];
        if ($startMin === $endMin) return false;
        try {
            $tz = new DateTimeZone(($timezone === '' || $timezone === '--') ? 'Asia/Dhaka' : $timezone);
        } catch (Throwable $e) {
            $tz = new DateTimeZone('Asia/Dhaka');
        }
        $now = new DateTimeImmutable('now', $tz);
        $nowMin = ((int)$now->format('G')) * 60 + (int)$now->format('i');
        if ($startMin < $endMin) {
            return $nowMin >= $startMin && $nowMin < $endMin;
        }
        // Overnight window (e.g. 23:00 -> 07:00)
        return $nowMin >= $startMin || $nowMin < $endMin;
    }

    function pp_gateway_should_hold_pending(array $gatewayRow, string $paidAmount): bool {
        $options = pp_load_gateway_options($gatewayRow);
        if (empty($options)) return false;
        $raw = trim((string)($options['auto_pending_above'] ?? '0'));
        if ($raw === '' || $raw === '--') return false;
        $threshold = money_round($raw);
        if (bccomp($threshold, '0', 8) <= 0) return false;
        return bccomp(money_round($paidAmount), $threshold, 8) > 0;
    }

    function pp_gateway_allows_unmatched_pending(array $gatewayRow): bool {
        $options = pp_load_gateway_options($gatewayRow);
        $rawFlag = strtolower(trim((string)($options['pending_payment'] ?? '')));
        if ($rawFlag === '' || $rawFlag === '--') {
            return true;
        }
        return !in_array($rawFlag, ['disable', 'disabled', '0', 'false', 'no', 'off'], true);
    }

    function dateformat($date, $format = 'd/m/Y') {
        $d = DateTime::createFromFormat($format, $date);

        return $d && $d->format($format) === $date;
    }

    function convertUTCtoUserTZ($utc_time, $user_tz = 'UTC', $format = 'Y-m-d H:i:s') {
        $dt = new DateTime($utc_time, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone($user_tz));
        return $dt->format($format);
    }

    function isExpired($expires_at){
        if (empty($expires_at) || $expires_at === '--') {
            return false; 
        }

        $timestamp = strtotime($expires_at);

        if ($timestamp === false) {
            return true;
        }

        if (preg_match('/^\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}$/', $expires_at)) {
            $timestamp = strtotime(date('Y-m-d 23:59:59', $timestamp));
        }

        return time() > $timestamp;
    }

    function getParam(array $params, string $key): ?string {
        if (!isset($params[$key]) || !is_string($params[$key])) {
            return null;
        }

        $value = trim($params[$key]);
        if ($value === '') return null;

        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $value)) {
            return null;
        }

        return escape_string($value);
    }

    function getDomainValue($input) {
        if (!is_string($input)) return false;
        $input = trim($input);
        if (!str_contains($input, '://')) $input = 'https://'.$input;
        $host = strtolower((string)(parse_url($input, PHP_URL_HOST) ?? ''));
        $serverHost = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
        if (in_array($serverHost, ['localhost', '127.0.0.1', '[::1]'], true)
            && in_array($host, ['localhost', '127.0.0.1'], true)) {
            return $host;
        }
        return ppOutboundUrl($input, false)[0] ?? false;
    }

    function sendIPN(string $url, array $payload): int {
        $handle = ppPrepareWebhook($url, $payload);
        if (is_int($handle)) {
            if ($handle < 200 || $handle >= 300) {
                if (!function_exists('ppLogWebhookFailure') && is_file(__DIR__ . '/pp-api-monitor.php')) {
                    require_once __DIR__ . '/pp-api-monitor.php';
                }
                if (function_exists('ppLogWebhookFailure')) ppLogWebhookFailure($url, $handle);
            }
            return $handle;
        }
        $result = curl_exec($handle);
        $status = $result === false ? 0 : curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($status < 200 || $status >= 300) {
            if (!function_exists('ppLogWebhookFailure') && is_file(__DIR__ . '/pp-api-monitor.php')) {
                require_once __DIR__ . '/pp-api-monitor.php';
            }
            if (function_exists('ppLogWebhookFailure')) ppLogWebhookFailure($url, (int) $status);
        }
        return $status;
    }

    function sendIPNMulti(array $jobs): array {
        $mh = curl_multi_init();
        $handles = [];
        $results = [];
        foreach ($jobs as $job) {
            $handle = ppPrepareWebhook($job['url'], $job['payload']);
            if (is_int($handle)) {
                $results[$job['id']] = $handle;
                continue;
            }
            curl_multi_add_handle($mh, $handle);
            $handles[] = ['handle' => $handle, 'id' => $job['id']];
        }

        do {
            curl_multi_exec($mh, $running);
            curl_multi_select($mh);
        } while ($running > 0);

        foreach ($handles as $item) {
            $ch = $item['handle'];
            $id = $item['id'];

            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($code === 0) {
                $code = 0;
            }

            $results[$id] = $code;

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);

        return $results; 
    }

    function sendIPNMultiDetailed(array $jobs): array {
        $mh = curl_multi_init();
        $handles = [];
        $results = [];
        foreach ($jobs as $job) {
            $handle = ppPrepareWebhook($job['url'], $job['payload']);
            if (is_int($handle)) {
                $results[$job['id']] = [
                    'code' => $handle,
                    'body' => $handle === 0 ? 'Blocked or invalid destination URL (ensure HTTPS and active domain).' : '',
                ];
                continue;
            }
            curl_multi_add_handle($mh, $handle);
            $handles[] = ['handle' => $handle, 'id' => $job['id'], 'url' => $job['url']];
        }

        if (!empty($handles)) {
            do {
                curl_multi_exec($mh, $running);
                curl_multi_select($mh);
            } while ($running > 0);
        }

        foreach ($handles as $item) {
            $ch = $item['handle'];
            $id = $item['id'];

            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $rawBody = curl_multi_getcontent($ch);
            $curlErr = curl_error($ch);
            $body = is_string($rawBody) && $rawBody !== '' ? $rawBody : ($curlErr !== '' ? 'cURL error: ' . $curlErr : '');
            if (strlen($body) > 4096) {
                $body = substr($body, 0, 4096) . '… [truncated]';
            }

            if ($code < 200 || $code >= 300) {
                if (!function_exists('ppLogWebhookFailure') && is_file(__DIR__ . '/pp-api-monitor.php')) {
                    require_once __DIR__ . '/pp-api-monitor.php';
                }
                if (function_exists('ppLogWebhookFailure')) {
                    ppLogWebhookFailure((string) $item['url'], $code);
                }
            }

            $results[$id] = ['code' => $code, 'body' => $body];

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);

        return $results;
    }

    function ppRecordWebhookDelivery(string $brandId, string $url, string $payloadJson, int $httpCode, string $responseBody = '', int $attempts = 1): void {
        global $db_prefix;
        $delivered = function_exists('ppWebhookDelivered') ? ppWebhookDelivered($httpCode) : ($httpCode >= 200 && $httpCode < 300);
        $status = $delivered ? 'completed' : 'pending';
        $now = getCurrentDatetime('Y-m-d H:i:s');
        $body = trim($responseBody);
        if (strlen($body) > 4096) {
            $body = substr($body, 0, 4096) . '… [truncated]';
        }
        $columns = ['ref', 'brand_id', 'payload', 'url', 'attempts', 'response_body', 'http_code', 'status', 'created_date', 'updated_date'];
        $values = [
            (string) rand(100000000, 999999999),
            $brandId,
            $payloadJson,
            $url,
            max(1, $attempts),
            $body !== '' ? $body : '--',
            (string) $httpCode,
            $status,
            $now,
            $now,
        ];
        insertData($db_prefix . 'webhook_log', $columns, $values);
    }

    function ppCheckoutFraudClientIp(): string {
        $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '') $ip = '0.0.0.0';
        return substr($ip, 0, 64);
    }

    function ppCheckoutFraudEnsureTable(PDO $pdo): string {
        global $db_prefix;
        $table = "`{$db_prefix}checkout_fraud_guard`";
        static $ensured = false;
        if (!$ensured) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS {$table} (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `ip_address` varchar(64) NOT NULL,
                `tx_ref` varchar(64) NOT NULL DEFAULT '',
                `trx_id` varchar(120) NOT NULL DEFAULT '',
                `reason` varchar(40) NOT NULL DEFAULT 'failed_verify',
                `brand_id` varchar(32) NOT NULL DEFAULT '',
                `created_at` int(11) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_ip_time` (`ip_address`, `created_at`),
                KEY `idx_ip_ref_time` (`ip_address`, `tx_ref`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $ensured = true;
        }
        return $table;
    }

    function ppCheckoutFraudRecord(string $txRef, string $reason = 'failed_verify', string $brandId = '', string $trxId = ''): void {
        global $db_prefix;
        try {
            $pdo = connectDatabase();
            if (!$pdo) return;
            $table = ppCheckoutFraudEnsureTable($pdo);
            $ip = ppCheckoutFraudClientIp();
            $now = time();
            $ins = $pdo->prepare("INSERT INTO {$table} (ip_address, tx_ref, trx_id, reason, brand_id, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$ip, substr($txRef, 0, 64), substr($trxId, 0, 120), substr($reason, 0, 40), substr($brandId, 0, 32), $now]);

            // Opportunistic cleanup of entries older than 24 hours (~5% of writes)
            if (mt_rand(1, 20) === 1) {
                $pdo->prepare("DELETE FROM {$table} WHERE created_at < ?")->execute([$now - 86400]);
            }

            // Alert admin when an IP crosses the global fraud threshold
            $stGlobal = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE ip_address = ? AND created_at >= ?");
            $stGlobal->execute([$ip, $now - 1800]);
            $globalCount = (int)$stGlobal->fetchColumn();
            if ($globalCount === 12) {
                if (function_exists('addNotification')) {
                    addNotification(
                        'Checkout Fraud Guard',
                        "IP {$ip} temporarily blocked after {$globalCount} invalid/duplicate verification attempts (Order: {$txRef}).",
                        'warning',
                        ['brand_id' => $brandId, 'tx_ref' => $txRef]
                    );
                }
                try {
                    $logSt = $pdo->prepare("INSERT INTO `{$db_prefix}system_logs` (error_level, message, file_name, line_number, url, ip_address, created_at) VALUES ('WARNING', ?, 'checkout-fraud-guard', 0, ?, ?, NOW())");
                    $logSt->execute(["Blocked IP {$ip} after {$globalCount} invalid/duplicate TrxID attempts (ref: {$txRef}, reason: {$reason})", (string)($_SERVER['REQUEST_URI'] ?? '/checkout'), $ip]);
                } catch (Throwable $ignore) {}
            }
        } catch (Throwable $e) {}
    }

    function ppCheckoutFraudCheck(string $txRef, string $trxId = '', string $brandId = '', int $selfTxId = 0): ?array {
        global $db_prefix;
        try {
            $pdo = connectDatabase();
            if (!$pdo) return null;
            $table = ppCheckoutFraudEnsureTable($pdo);
            $ip = ppCheckoutFraudClientIp();
            $now = time();

            // 1. Global IP flood guard: max 12 failed/duplicate attempts per 30 min
            $stG = $pdo->prepare("SELECT COUNT(*) AS cnt, MIN(created_at) AS oldest FROM {$table} WHERE ip_address = ? AND created_at >= ?");
            $stG->execute([$ip, $now - 1800]);
            $gRow = $stG->fetch(PDO::FETCH_ASSOC);
            if ($gRow && (int)$gRow['cnt'] >= 12) {
                $waitMin = max(1, (int)ceil((((int)$gRow['oldest'] + 1800) - $now) / 60));
                return [
                    'status'  => 'false',
                    'title'   => 'Temporarily Blocked',
                    'message' => "Too many invalid verification attempts from your network. Please wait {$waitMin} minute(s) and try again.",
                ];
            }

            // 2. Per-order guard: max 5 failed/duplicate attempts per 15 min
            if ($txRef !== '') {
                $stO = $pdo->prepare("SELECT COUNT(*) AS cnt, MIN(created_at) AS oldest FROM {$table} WHERE ip_address = ? AND tx_ref = ? AND created_at >= ?");
                $stO->execute([$ip, $txRef, $now - 900]);
                $oRow = $stO->fetch(PDO::FETCH_ASSOC);
                if ($oRow && (int)$oRow['cnt'] >= 5) {
                    $waitMin = max(1, (int)ceil((((int)$oRow['oldest'] + 900) - $now) / 60));
                    return [
                        'status'  => 'false',
                        'title'   => 'Too Many Attempts',
                        'message' => "Too many failed attempts for this payment. Please wait {$waitMin} minute(s) before trying again.",
                    ];
                }
            }

            // 3. Duplicate TrxID guard across completed/pending transactions and used SMS records
            $cleanTrx = preg_replace('/\s+/', '', trim($trxId));
            if ($cleanTrx !== '' && $cleanTrx !== '--') {
                $stDupTx = $pdo->prepare("SELECT id FROM `{$db_prefix}transaction` WHERE UPPER(trx_id) = UPPER(?) AND id <> ? AND status IN ('completed', 'pending') LIMIT 1");
                $stDupTx->execute([$cleanTrx, $selfTxId]);
                $dupTx = $stDupTx->fetchColumn();

                $dupSms = false;
                if (!$dupTx) {
                    $stDupSms = $pdo->prepare("SELECT id FROM `{$db_prefix}sms_data` WHERE UPPER(trx_id) = UPPER(?) AND status = 'used' LIMIT 1");
                    $stDupSms->execute([$cleanTrx]);
                    $dupSms = (bool)$stDupSms->fetchColumn();
                }

                if ($dupTx || $dupSms) {
                    ppCheckoutFraudRecord($txRef, 'duplicate_trxid', $brandId, $cleanTrx);
                    return [
                        'status'  => 'false',
                        'title'   => 'Duplicate Transaction ID',
                        'message' => 'This Transaction ID has already been used for another payment. Please enter a valid, unused Transaction ID.',
                    ];
                }
            }
        } catch (Throwable $e) {}
        return null;
    }

    function senderWhitelist(?string $sender = null, ?string $providerKey = null, string $mode = 'provider', ?string $providerName = null) {
        $providers = [
            'bkash' => [
                'name'     => 'bKash',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['bKash'],
            ],
            'nagad' => [
                'name'     => 'Nagad',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['NAGAD'],
            ],
            'rocket' => [
                'name'     => 'Rocket',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['16216'],
            ],
            'upay' => [
                'name'     => 'Upay',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['Upay'],
            ],
            'tap' => [
                'name'     => 'Tap',
                'currency' => 'USD',
                'balance_verify' => 'true',
                'senders'  => ['Tap'],
            ],
            'cellfin' => [
                'name'     => 'Cellfin',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['IslamiBank', 'IBBL', 'Cellfin'],
            ],
            'okwallet' => [
                'name'     => 'Ok Wallet',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['01847-348685'],
            ],
            'mcash' => [
                'name'     => 'mCash',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['16259'],
            ],
            'pathaopay' => [
                'name'     => 'Pathao Pay',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['PathaoPay', 'Pathao.Pay'],
            ],
            'telecash' => [
                'name'     => 'TallyPay',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['TallyPay', 'Tally Pay'],
            ],
            'dgepay' => [
                'name'     => 'DGePay',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['DGePay', '09678-000005', '09678000005', '+8809678000005', '8809678000005'],
            ],            
            'ipay' => [
                'name'     => 'Ipay',
                'currency' => 'BDT',
                'balance_verify' => 'true',
                'senders'  => ['09638-900800'],
            ],
            'city_bank' => [
                'name'     => 'City Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['CITY BANK', 'CITYBANK'],
            ],
            'brac_bank' => [
                'name'     => 'BRAC Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['BRACBANK', 'BRAC BANK'],
            ],
            'dbbl_bank' => [
                'name'     => 'Dutch-Bangla Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => [], 
            ],
            'dhaka_bank' => [
                'name'     => 'Dhaka Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['DHAKA BANK'],
            ],
            'bank_asia' => [
                'name'     => 'Bank Asia',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['BANK ASIA'],
            ],
            'ab_bank' => [
                'name'     => 'AB Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['AB BANK', 'AB BANK PLC', 'ABBANK'],
            ],
            'eastern_bank' => [
                'name'     => 'Eastern Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['EBL', 'Eastern Bank'],
            ],
            'ucb_bank' => [
                'name'     => 'UCB Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['UCB', 'UCBL'],
            ],
            'janata_bank' => [
                'name'     => 'Janata Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['JANATA BANK', 'JANATABANK', 'JBPLC'],
            ],
            'prime_bank' => [
                'name'     => 'Prime Bank',
                'currency' => 'BDT',
                'balance_verify' => 'false',
                'senders'  => ['PRIME BANK', 'PRIMEBANK', 'Prime Bank', 'PrimeBank'],
            ],
        ];

        if ($mode === 'senders') {
            $allSenders = [];
            foreach ($providers as $provider) {
                if (!empty($provider['senders'])) {
                    $allSenders[] = $provider['senders'][0];
                }
            }
            $allSenders = array_values(array_unique($allSenders));
            return $allSenders;
        }

        if ($sender !== null) {
            $senderClean = trim($sender);
            $senderNorm = preg_replace('/[^a-z0-9]/', '', strtolower($senderClean));
            if ($senderNorm === '') return false;
            foreach ($providers as $key => $provider) {
                foreach ($provider['senders'] as $s) {
                    $sNorm = preg_replace('/[^a-z0-9]/', '', strtolower(trim($s)));
                    if ($sNorm !== '' && $sNorm === $senderNorm) {
                        return [
                            'provider_key'   => $key,
                            'name'           => $provider['name'],
                            'currency'       => $provider['currency'],
                            'balance_verify' => $provider['balance_verify'],
                            'sender'         => $senderClean,
                        ];
                    }
                }
            }
            return false; 
        }

        if ($providerKey !== null) {
            return $providers[$providerKey] ?? false;
        }

        if ($providerName !== null) {
            $providerName = strtolower(trim($providerName));
            foreach ($providers as $key => $provider) {
                if (strtolower($provider['name']) === $providerName) {
                    return [
                        'provider_key' => $key,
                        'name'         => $provider['name'],
                        'currency'     => $provider['currency'],
                        'balance_verify'     => $provider['balance_verify'],
                        'senders'      => $provider['senders'],
                    ];
                }
            }
            return false;
        }

        return $providers;
    }

    function MFSMessageVerified(string $mfs, string $message){
        $message = trim(preg_replace('/\s+/', ' ', str_replace(['\\r\\n', '\\n', '\\r'], ' ', $message)));

        $formats = [
            'bkash' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/You have received Tk ([\d,.]+) from (\d+)\.(?:\s*Ref[:\-]?\s*(\S+))? Fee Tk ([\d,.]+)\. Balance Tk ([\d,.]+)\. TrxID ([A-Z0-9]+) at ([\d\/:\s]+)/i',
                    'map'      => ['amount', 'sender', 'ref', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 95,
                    'pattern'  => '/You have received deposit(?: from [^\d]+?)? of Tk\.?\s*([\d,.]+) from ([^.]+?)\.\s*(?:Ref[:\-]?\s*(\S+)\.\s*)?Fee Tk\.?\s*([\d,.]+)\.\s*Balance Tk\.?\s*([\d,.]+)\.\s*TrxID\s+([A-Z0-9]+)(?:\s+at\s+([\d\/:\s]+))?/i',
                    'map'      => ['amount', 'sender', 'ref', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 90,
                    'pattern'  => '/Cash In Tk ([\d,.]+) from (\d+) successful\. Fee Tk ([\d,.]+)\. Balance Tk ([\d,.]+)\. TrxID ([A-Z0-9]+) at ([\d\/:\s]+)/i',
                    'map'      => ['amount', 'sender', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 85,
                    'pattern'  => '/You have received Tk ([\d,.]+) from ([A-Za-z0-9\s*X\-]+?)\s+through\s+NPSB\.\s*Fee Tk ([\d,.]+)\.\s*Balance Tk ([\d,.]+)\.\s*TrxID ([A-Z0-9]+) at ([\d\/:\s]+)/i',
                    'map'      => ['amount', 'sender', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 84,
                    'pattern'  => '/\AYou have received deposit from iBanking of Tk ([\d,]+(?:\.\d{1,2})?) from [A-Za-z0-9 &.\/-]+\.\s*Fee Tk ([\d,]+(?:\.\d{1,2})?)\.\s*Balance Tk ([\d,]+(?:\.\d{1,2})?)\.\s*TrxID[:\s]+([A-Z0-9]+) at (\d{1,2}\/\d{1,2}\/\d{4}\s+\d{1,2}:\d{2})(?:\s*[.!])?\z/i',
                    'map'      => ['amount', 'fee', 'balance', 'trxid', 'datetime'],
                    'review_reason' => 'This iBanking deposit SMS does not contain a sender mobile number. Review it before matching a payment.'
                ],
                [
                    'type'     => 'Merchant',
                    'priority' => 80,
                    'pattern'  => '/You have received payment\.?\s+(?:of\s+)?Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\s+from\s+(\d+)\.(?:\s*Ref[:\-]?\s*(.+?))?\s*Fee Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\.\s*Balance Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\.\s*TrxID[:\s]+([A-Z0-9]+)(?:\s+at\s+([\d\/:\s]+))?/i',
                    'map'      => ['amount', 'sender', 'ref', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Merchant',
                    'priority' => 78,
                    'pattern'  => '/You have received payment(?: of)? Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\.?\s*(?:Ref[:\-]?\s*(.+?)\.\s*)?Fee Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\.\s*Balance Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\.\s*TrxID[:\s]+([A-Z0-9]+)(?:\s+at\s+([\d\/:\s]+))?/i',
                    'map'      => ['amount', 'ref', 'fee', 'balance', 'trxid', 'datetime'],
                    'default_sender' => '--'
                ],
                
                [
                    'type'     => 'Merchant',
                    'priority' => 72,
                    'pattern'  => '/received\s+payment.*?Tk\.?\s*([\d,]+(?:\.\d{1,2})?)(?:.*?from\s*(\d+))?.*?TrxID[:\s]+([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid'],
                    'default_sender' => '--'
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 70,
                    'pattern'  => '/(?:received|Cash In)(?!\s+payment).*?Tk\.?\s*([\d,]+(?:\.\d{1,2})?).*?from\s*(\d+).*?TrxID[:\s]+([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'nagad' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/Money Received[\s\.]*Amount:\s*(?:Tk\s*)?([\d,]+(?:\.\d+)?)[\s\.]*Sender:\s*(\d+)[\s\.]*(?:Ref[:\-]?\s*(\S+)[\s\.]*)?T(?:xn|rx)I[dD]:\s*([A-Z0-9]+)[\s\.]*Balance:\s*(?:Tk\s*)?([\d,]+(?:\.\d+)?)[\s\.]*([\w\/:\-\s]+)/i',
                    'map'      => ['amount', 'sender', 'ref', 'trxid', 'balance', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 95,
                    'pattern'  => '/Add Money(?:\s+from\s+\S+)?\s+is\s+Successful\.?\s*From:\s*(.+?)\s+Amount:\s*(?:Tk\.?\s*|BDT\s*)?([\d,]+(?:\.\d+)?)\s+T(?:xn|rx)I[dD]:\s*([A-Z0-9]+)\s+Balance:\s*(?:Tk\.?\s*|BDT\s*)?([\d,]+(?:\.\d+)?)(?:\s+([\d\/:\-\s]+))?/is',
                    'map'      => ['sender', 'amount', 'trxid', 'balance', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 90,
                    'pattern'  => '/Cash In Received[\s\.]*Amount:\s*(?:Tk\s*)?([\d,]+(?:\.\d+)?)[\s\.]*Uddokta:\s*(\d+)[\s\.]*T(?:xn|rx)I[dD]:\s*([A-Z0-9]+)[\s\.]*Balance:\s*(?:Tk\s*)?([\d,]+(?:\.\d+)?)[\s\.]*([\w\/:\-\s]+)/i',
                    'map'      => ['amount', 'sender', 'trxid', 'balance', 'datetime']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/(?:Money|Cash In) Received.*?Amount.*?(?:Tk)?\s*([\d,]+(?:\.\d+)?).*?(?:Sender|Uddokta).*?(\d+).*?T(?:xn|rx)I[dD].*?([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'rocket' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/Tk(?:\.\s+|\s+)?([\d,]+(?:\.\d{1,2})?)\s+received\s+from\s+(?:[A-Za-z0-9\s]+\s+)?A\/C\s*[:#]?\s*([*\d]+)(?:\s+through\s+[A-Za-z0-9\s]+)?[.,]?\s*Fee\s*:\s*Tk(?:\.\s+|\s+)?([\d,.]*\d)[.,]?\s*(?:Your\s+A\/C\s+Balance|NetBal)\s*:\s*Tk(?:\.\s+|\s+)?([\d,]+(?:\.\d{1,2})?)[.,]?\s*T(?:xn|rx)I[dD]\s*:\s*([A-Z0-9]+)(?:\s*(?:Date\s*:|at)\s*([0-9]{1,2}[-\/][A-Za-z0-9]{2,3}[-\/][0-9]{2,4}\s+[0-9]{1,2}:[0-9]{2}(?::[0-9]{2})?(?:\s*[AP]M)?))?/i',
                    'map'      => ['amount', 'sender', 'fee', 'balance', 'trxid', 'datetime']
                ],
                
                [
                    'type'     => 'Bank',
                    'priority' => 95,
                    'pattern'  => '/your\s+A\/C\s+([0-9*xX]+)\s+credited(?:\s*\([^)]*\))?\s+by\s+Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\s+on\s+([\d\-]+\s+[\d:]+\s*[AP]M)\s+C\/B\s+Tk\.?\s*([\d,]+(?:\.\d{1,2})?)/i',
                    'map'      => ['sender', 'amount', 'datetime', 'balance']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 90,
                    'pattern'  => '/Cash in Tk\.?\s*([\d,.]+) from ([*\d]+) is successful\. Fee Tk\.?\s*([\d,.]+)\. Balance Tk\.?\s*([\d,.]+)\. TxnId:\s*([A-Z0-9]+)(?: Date:\s*([\w\-:\s]+))?/i',
                    'map'      => ['amount', 'sender', 'fee', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 85,
                    'pattern'  => '/Tk\.?\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?received\s+from\s+(?:[A-Za-z0-9\s]+\s+)?(?:A\/C\s*[:#]?\s*)?([*\d]+).*?T(?:xn|rx)I[dD]\s*:\s*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/(?:received|Cash in).*?Tk\.?\s*([\d,.]+).*?(?:from|A\/C:)\s*([*\d]+).*?T(?:xn|rx)I[dD]\s*:\s*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 75,
                    'pattern'  => '/A\/C\s+([0-9*xX]+)\s+credited.*?by\s+Tk\.?\s*([\d,]+(?:\.\d{1,2})?)/i',
                    'map'      => ['sender', 'amount']
                ],
            ],
            'upay' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/Tk\. ([\d,.]+) has been received from (\d+)\.(?:\s*Ref[:\-]?\s*(\S+))? Balance Tk\. ([\d,.]+)\. TrxID ([A-Z0-9]+) at ([\d\/:\s]+)\./i',
                    'map'      => ['amount', 'sender', 'ref', 'balance', 'trxid', 'datetime']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/Tk\.\s*([\d,.]+).*?received from\s*(\d+).*?TrxID\s*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'tap' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/Received Tk ([\d,.]+) from (\d+)\. Balance Tk\. ([\d,.]+)\. TxID: ([A-Z0-9]+)\./i',
                    'map'      => ['amount', 'sender', 'balance', 'trxid']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/Received Tk\s*([\d,.]+).*?from\s*(\d+).*?TxID[:\s]*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'cellfin' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/Islami Bank CellFin Received ([\d,.]+) Tk From CellFin: (\d+) To CellFin: (\d+) TrxId: ([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'receiver', 'trxid']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/Received\s*([\d,.]+).*?From.*?(\d+).*?TrxId[:\s]*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'okwallet' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/\(OK Wallet\) Successfully received Tk ([\d,.]+) from A\/C (\d+)\.(?:\s*Ref[:\-]?\s*(\S+))? Balance Tk ([\d,.]+)\. TrxID ([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'ref', 'balance', 'trxid']
                ],
                
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/(?:received|Received).*?Tk\s*([\d,.]+).*?(?:from|A\/C)\s*(\d+).*?TrxID\s*([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'mcash' => [
                
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/IBBL mCash You have received Tk: ([\d,.]+) From: (\d+)(?:\s*Reference:\s*(\S*))? Balance Tk: ([\d,.]+) TrxID: ([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'ref', 'balance', 'trxid']
                ],

                
            ],
            'pathaopay' => [
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/You have received BDT ([\d,.]+) from (\+?\d+)\. Balance BDT ([\d,.]+) TrxID ([A-Z0-9]+)/i',
                    'map'      => ['amount', 'sender', 'balance', 'trxid']
                ],
                [
                    'type'     => 'Merchant',
                    'priority' => 95,
                    'pattern'  => '/You have received payment BDT ([\d,.]+) from ([*\d+]+)\.\s*Balance BDT ([\d,.]+)\s+TrxID ([A-Z0-9]+)(?:\s+([\d\/:\s]+))?/i',
                    'map'      => ['amount', 'sender', 'balance', 'trxid', 'datetime']
                ],
            ],
            'city_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 100,
                    'pattern'  => '/(\d{1,2}-[A-Za-z]{3}-\d{2,4})\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:Deposit|Credited)\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+Balance\s+A\/?C[:#]?\s*([0-9*xX]+)/is',
                    'map'      => ['datetime', 'amount', 'balance', 'sender']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:Deposit|Credited).*?A\/?C[:#]?\s*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'brac_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 100,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?credited\s+to\s+(?:your\s+)?A\/?C[#:\s]*([0-9*xX]+)\s+on\s+([\d\-\/]+(?:\s*@?[\d:]+\s*[AP]M)?).*?balance(?:\s+is)?\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['amount', 'sender', 'datetime', 'balance']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 70,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
            ],
            'dhaka_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'bank_asia' => [
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'ab_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'eastern_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 100,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?).*?\bon\s+(\d{1,2}-[A-Za-z]{3}-\d{2,4}(?:\s+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AP]M)?)?).*?Balance(?:\s+is)?\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount', 'datetime', 'balance']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 95,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?).*?Balance(?:\s+is)?\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount', 'balance']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'ucb_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/A\/?C[#:\s]*([0-9*xX]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/is',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?A\/?C[#:\s]*([0-9*xX]+)/is',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'janata_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 100,
                    'pattern'  => '/(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?).*?\bat\s+(\d{1,2}\s+[A-Za-z]{3}\s+\d{2,4}\s+[\d:]+).*?Balance(?:\s+is)?\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/isu',
                    'map'      => ['sender', 'amount', 'datetime', 'balance']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 85,
                    'pattern'  => '/(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/isu',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 75,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)/isu',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'prime_bank' => [
                [
                    'type'     => 'Bank',
                    'priority' => 100,
                    'pattern'  => '/^(?!Interest\s+amount)(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?credited\s+(?:in|to)\s+(?:your\s+)?(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)\s+on\s+([\d]{1,2}-[A-Za-z]{3}-[\d]{2,4}).*?(?:current\s+)?balance\s+is\s+(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/isu',
                    'map'      => ['amount', 'sender', 'datetime', 'balance']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 90,
                    'pattern'  => '/^(?!Interest\s+amount)(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)\s+(?:has\s+been\s+|is\s+)?credited\s+(?:with\s+|by\s+)?(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)/isu',
                    'map'      => ['sender', 'amount']
                ],
                [
                    'type'     => 'Bank',
                    'priority' => 80,
                    'pattern'  => '/^(?!Interest\s+amount)(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+(?:has\s+been\s+)?(?:credited|deposit).*?(?:account|A\/?C)[#:\s]*([0-9*xX\x{00D7}]+)/isu',
                    'map'      => ['amount', 'sender']
                ],
            ],
            'telecash' => [
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+received\s+from\s+([0-9*xX+\-]+)\s+via\s+TallyPay(?:\s+QR)?(?:\s+payment)?\.?\s*A\/?c\s+balance:\s*(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\.?\s*T(?:xn|rx)\s*ID:\s*([A-Z0-9]+)(?:\s+(\d{1,2}\s+[A-Za-z]{3}\s+\d{2,4}\s+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AP]M)?))?/is',
                    'map'      => ['amount', 'sender', 'balance', 'trxid', 'datetime']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 80,
                    'pattern'  => '/(?:Tk\.?|BDT)\s*([\d,]+(?:\.\d{1,2})?)\s+received\s+from\s+([0-9*xX+\-]+).*?T(?:xn|rx)\s*ID:\s*([A-Z0-9]+)/is',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],
            'dgepay' => [
                [
                    'type'     => 'Personal',
                    'priority' => 100,
                    'pattern'  => '/(?:প্রিয়|প্রিয়).*?আমরা\s+.+?\s+থেকে\s*(?:৳|Tk\.?|BDT)?\s*([\d,]+(?:\.\d{1,2})?)\s*(?:পেয়েছি|পেয়েছি).*?ব্যাংক\s*অ্যাকাউন্ট[:\s]*([0-9*xX\x{00D7}\-]+).*?T(?:xn|rx)\s*ID[:\s]*([A-Z0-9]+)/isu',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 95,
                    'pattern'  => '/Dear\s+.+?,\s*We\s+have\s+received\s+(?:৳|Tk\.?|BDT)?\s*([\d,]+(?:\.\d{1,2})?)\s+from\s+[^,]+?,\s*(?:Bank\s*)?A(?:ccount|\/?c)[:\s]*([0-9*xX\x{00D7}\-]+).*?T(?:xn|rx)\s*ID[:\s]*([A-Z0-9]+)/isu',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
                [
                    'type'     => 'Personal',
                    'priority' => 90,
                    'pattern'  => '/Dear\s+.+?,\s*We\s+have\s+received\s+(?:৳|Tk\.?|BDT)?\s*([\d,]+(?:\.\d{1,2})?)\s+from\s+([^,]+?),\s*T(?:xn|rx)\s*ID[:\s]*([A-Z0-9]+)/isu',
                    'map'      => ['amount', 'sender', 'trxid']
                ],
            ],

        ];

        if (!isset($formats[strtolower($mfs)])) {
            return false;
        }

        
        usort($formats[strtolower($mfs)], fn($a, $b) => $b['priority'] <=> $a['priority']);

        foreach ($formats[strtolower($mfs)] as $format) {
            if (preg_match($format['pattern'], $message, $matches)) {

                $data = [
                    'mfs'  => strtolower($mfs),
                    'type' => $format['type'],
                    'raw'  => $message,
                ];

                
                foreach ($format['map'] as $i => $key) {
                    $data[$key] = $matches[$i + 1] ?? null;
                }
                if (isset($format['review_reason'])) {
                    $data['sender'] = '--';
                    $data['review_reason'] = $format['review_reason'];
                } elseif (isset($format['default_sender']) && (!isset($data['sender']) || $data['sender'] === '' || $data['sender'] === null)) {
                    $data['sender'] = $format['default_sender'];
                }

                
                foreach (['amount', 'balance', 'fee'] as $field) {
                    if (isset($data[$field]) && $data[$field] !== null) {
                        $data[$field] = str_replace(',', '', $data[$field]);
                    }
                }

                
                if (!empty($data['sender']) && is_string($data['sender'])) {
                    $data['sender'] = str_replace(["\u{00D7}", '×'], '*', $data['sender']);
                }

                if (($format['type'] ?? '') === 'Bank' && empty($data['trxid'])) {
                    $data['trxid'] = 'BNK-' . strtoupper(substr(hash('sha256', strtolower($mfs) . '|' . $message), 0, 12));
                }

                return $data;
            }
        }

        return false;
    }

    function pp_parse_sms_body_temporal(array $parsedResult, string $rawBody): array {
        $tzDhaka = new DateTimeZone('Asia/Dhaka');
        $candidates = [];
        $bodyDt = trim((string)($parsedResult['datetime'] ?? ''));
        if ($bodyDt !== '' && $bodyDt !== '--') {
            $candidates[] = $bodyDt;
        }
        $text = trim($rawBody !== '' ? $rawBody : (string)($parsedResult['raw'] ?? ''));
        if ($text !== '') {
            $dtPatterns = [
                '/\b(\d{4}[-\/]\d{1,2}[-\/]\d{1,2}[\s,T@]+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AP]M)?)\b/i',
                '/\b(\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}[\s,@]+\d{1,2}:\d{2}(?::\d{2})?\s*[AP]M)\b/i',
                '/\b(\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}[\s,@]+\d{1,2}:\d{2}(?::\d{2})?)\b/i',
                '/\b(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{2,4}[\s,@]+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AP]M)?)\b/i',
                '/\b(\d{1,2}-[A-Za-z]{3,9}-\d{2,4}[\s,@]+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AP]M)?)\b/i',
            ];
            foreach ($dtPatterns as $rp) {
                if (preg_match($rp, $text, $rm)) {
                    $candidates[] = trim($rm[1]);
                }
            }
        }

        // Phase 1: Try full Date + Time formats first
        $fullFormats = [
            'Y-m-d H:i:s', 'Y-m-d H:i', 'Y/m/d H:i:s', 'Y/m/d H:i',
            'Y-m-d h:i:s A', 'Y-m-d h:i A',
            'd-m-Y h:i:s A', 'd-m-Y h:i A', 'd/m/Y h:i:s A', 'd/m/Y h:i A',
            'd-m-y h:i:s A', 'd-m-y h:i A', 'd/m/y h:i:s A', 'd/m/y h:i A',
            'd-m-Y H:i:s',   'd-m-Y H:i',   'd/m/Y H:i:s',   'd/m/Y H:i',
            'd-m-y H:i:s',   'd-m-y H:i',   'd/m/y H:i:s',   'd/m/y H:i',
            'd M y H:i:s',   'j M y H:i:s', 'd M Y H:i:s',   'j M Y H:i:s',
            'd M y H:i',     'j M y H:i',   'd M Y H:i',     'j M Y H:i',
            'd M y h:i:s A', 'j M y h:i:s A', 'd M Y h:i:s A', 'j M Y h:i:s A',
            'd M y h:i A',   'j M y h:i A', 'd M Y h:i A',   'j M Y h:i A',
            'd-M-y H:i:s',   'j-M-y H:i:s', 'd-M-Y H:i:s',   'j-M-Y H:i:s',
            'd-M-y H:i',     'j-M-y H:i',   'd-M-Y H:i',     'j-M-Y H:i',
            'd-M-y h:i:s A', 'j-M-y h:i:s A', 'd-M-Y h:i:s A', 'j-M-Y h:i:s A',
            'd-M-y h:i A',   'j-M-y h:i A', 'd-M-Y h:i A',   'j-M-Y h:i A',
        ];
        foreach (array_unique($candidates) as $cand) {
            $clean = preg_replace('/\s+/', ' ', str_replace(['@', ',', 'T'], ' ', trim($cand)));
            if (strpos($clean, ':') === false) continue;
            foreach ($fullFormats as $fmt) {
                $dt = DateTimeImmutable::createFromFormat('!' . $fmt, $clean, $tzDhaka);
                if ($dt !== false) {
                    $errs = DateTimeImmutable::getLastErrors();
                    if (empty($errs['warning_count']) && empty($errs['error_count'])) {
                        $ts = $dt->getTimestamp();
                        if ($ts > 1577836800) {
                            return ['mode' => 'datetime', 'ts' => $ts, 'day' => $dt->format('Y-m-d'), 'raw' => $clean];
                        }
                    }
                }
            }
        }

        // Phase 2: Try Date-Only formats (letter month OR numeric month)
        $dateCandidates = [];
        if ($bodyDt !== '' && $bodyDt !== '--' && strpos($bodyDt, ':') === false) {
            $dateCandidates[] = $bodyDt;
        }
        if ($text !== '') {
            $datePatterns = [
                '/\b(\d{1,2}-[A-Za-z]{3}-\d{2,4})\b/i',
                '/\b(\d{1,2}\s+[A-Za-z]{3}\s+\d{2,4})\b/i',
                '/\b(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})\b/',
                '/\b(\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4})\b/',
            ];
            foreach ($datePatterns as $dp) {
                if (preg_match($dp, $text, $dm)) {
                    $dateCandidates[] = trim($dm[1]);
                }
            }
        }
        $dateOnlyFormats = [
            'j-M-Y', 'd-M-Y', 'j-M-y', 'd-M-y',
            'j M Y', 'd M Y', 'j M y', 'd M y',
            'Y-m-d', 'Y/m/d',
            'd-m-Y', 'd/m/Y', 'd-m-y', 'd/m/y',
        ];
        foreach (array_unique($dateCandidates) as $cand) {
            $clean = preg_replace('/\s+/', ' ', trim($cand));
            foreach ($dateOnlyFormats as $fmt) {
                $dt = DateTimeImmutable::createFromFormat('!' . $fmt, $clean, $tzDhaka);
                if ($dt !== false) {
                    $errs = DateTimeImmutable::getLastErrors();
                    if (empty($errs['warning_count']) && empty($errs['error_count'])) {
                        $y = (int)$dt->format('Y');
                        if ($y >= 2020 && $y <= 2100) {
                            return ['mode' => 'date_only', 'ts' => null, 'day' => $dt->format('Y-m-d'), 'raw' => $clean];
                        }
                    }
                }
            }
        }

        return ['mode' => 'none', 'ts' => null, 'day' => null, 'raw' => null];
    }

    function pp_validate_sms_temporal(array $parsedResult, string $rawBody, ?int $nowTs = null): array {
        $now = $nowTs ?? time();
        $temporal = pp_parse_sms_body_temporal($parsedResult, $rawBody);
        $tz = new DateTimeZone('Asia/Dhaka');
        $dhakaNow = (new DateTimeImmutable('@' . $now))->setTimezone($tz);
        $today = $dhakaNow->format('Y-m-d');

        if ($temporal['mode'] === 'datetime' && $temporal['ts'] !== null) {
            if ($temporal['ts'] > $now + 180) {
                return [
                    'ok' => false,
                    'reason' => "SMS timestamp ({$temporal['raw']}) is in the future. Held for manual review.",
                    'temporal' => $temporal,
                ];
            }
            return ['ok' => true, 'reason' => null, 'temporal' => $temporal];
        }

        if ($temporal['mode'] === 'date_only' && $temporal['day'] !== null) {
            $yesterday = $dhakaNow->modify('-1 day')->format('Y-m-d');
            $isMidnightGrace = ($temporal['day'] === $yesterday && $dhakaNow->format('H:i:s') <= '00:03:00');
            if ($temporal['day'] !== $today && !$isMidnightGrace) {
                return [
                    'ok' => false,
                    'reason' => "SMS date ({$temporal['day']}) does not match today ({$today}). Held for manual review.",
                    'temporal' => $temporal,
                ];
            }
            return ['ok' => true, 'reason' => null, 'temporal' => $temporal];
        }

        return ['ok' => true, 'reason' => null, 'temporal' => $temporal];
    }

    function pp_resolve_sms_created_date(array $smsItem, array $parsedResult, string $nowUtc): string {
        $nowTs = strtotime($nowUtc . ' UTC') ?: time();
        $candidates = [$nowTs];

        // Layer 1: Phone-reported SMS received timestamp (seconds or milliseconds)
        foreach (['received_at', 'timestamp', 'sms_timestamp', 'date'] as $k) {
            if (!isset($smsItem[$k]) || $smsItem[$k] === '' || $smsItem[$k] === null) continue;
            $raw = $smsItem[$k];
            if (is_numeric($raw)) {
                $ts = (int) $raw;
                if ($ts > 20000000000) $ts = (int) floor($ts / 1000);
                if ($ts > 1577836800 && $ts <= $nowTs + 180) {
                    $candidates[] = $ts;
                    break;
                }
            } elseif (is_string($raw)) {
                $ts = strtotime($raw);
                if ($ts !== false && $ts > 1577836800 && $ts <= $nowTs + 180) {
                    $candidates[] = $ts;
                    break;
                }
            }
        }

        // Layer 2: Full Date + Time from SMS body (Asia/Dhaka -> UTC). Date-only SMS keeps receipt timestamp.
        $rawBody = (string)($parsedResult['raw'] ?? ($smsItem['message'] ?? ''));
        $temporal = pp_parse_sms_body_temporal($parsedResult, $rawBody);
        if ($temporal['mode'] === 'datetime' && $temporal['ts'] !== null && $temporal['ts'] > 1577836800 && $temporal['ts'] <= $nowTs + 180) {
            $candidates[] = $temporal['ts'];
        }

        return gmdate('Y-m-d H:i:s', min($candidates));
    }

    function pp_ensure_enum_value(string $tableSuffix, string $column, string $expectedToken, string $columnDefinition): void {
        static $checked = [];
        $key = $tableSuffix . '.' . $column . '.' . $expectedToken;
        if (isset($checked[$key])) return;
        $checked[$key] = true;
        try {
            global $db_prefix;
            if (!function_exists('connectDatabase')) return;
            $pdo = connectDatabase();
            if (!$pdo) return;
            $table = '`' . $db_prefix . $tableSuffix . '`';
            $safeCol = str_replace("'", "''", $column);
            $colInfo = $pdo->query("SHOW COLUMNS FROM $table LIKE '$safeCol'")->fetch(PDO::FETCH_ASSOC);
            if ($colInfo && stripos((string)($colInfo['Type'] ?? ''), $expectedToken) === false) {
                $pdo->exec("ALTER TABLE $table MODIFY $columnDefinition");
            }
        } catch (Throwable $ignore) {}
    }

    function pp_ensure_sms_data_bank_type(): void {
        pp_ensure_enum_value(
            'sms_data',
            'type',
            "'Bank'",
            "`type` ENUM('Personal','Agent','Merchant','Bank') NOT NULL DEFAULT 'Personal'"
        );
    }

    function pp_ensure_transaction_expired_enum(): void {
        pp_ensure_enum_value(
            'transaction',
            'status',
            "'expired'",
            "`status` ENUM('completed','pending','refunded','initiated','canceled','expired') NOT NULL DEFAULT 'initiated'"
        );
    }

    function pp_ensure_legacy_admin_roles(): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            global $db_prefix;
            if (!function_exists('connectDatabase')) return;
            $pdo = connectDatabase();
            if (!$pdo) return;
            $table = '`' . $db_prefix . 'admin`';
            $pdo->exec("UPDATE $table SET `role` = 'admin' WHERE `role` = '' OR `role` IS NULL");
        } catch (Throwable $ignore) {}
    }

    function pp_match_masked_account(string $fullAccount, string $maskedAccount): bool {
        $full   = preg_replace('/[\s\-]+/', '', trim($fullAccount));
        $masked = preg_replace('/[\s\-]+/', '', trim($maskedAccount));
        if ($full === '' || $masked === '') return false;
        if (strcasecmp($full, $masked) === 0) return true;

        
        $parts = preg_split('/[*xX\x{00D7}]+/u', $masked);
        if (!$parts || count($parts) < 2) {
            return strcasecmp($full, $masked) === 0;
        }
        $escaped = array_map(fn($p) => preg_quote($p, '/'), $parts);
        $regex   = '/^' . implode('.*', $escaped) . '$/i';
        return (bool)preg_match($regex, $full);
    }

    function pp_bank_auto_checkout_table(): string {
        global $db_prefix;
        static $table;
        if ($table !== null) return $table;
        if (!preg_match('/\A[a-zA-Z0-9_]*\z/', $db_prefix)) {
            throw new RuntimeException('Invalid database prefix.');
        }
        $name = "`{$db_prefix}bank_auto_checkout`";
        $db = connectDatabase();
        try {
            $db->query("SELECT 1 FROM $name LIMIT 0");
            return $table = $name;
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1146) throw $error;
        }
        $db->exec("CREATE TABLE IF NOT EXISTS $name (
            transaction_id BIGINT UNSIGNED NOT NULL,
            gateway_id VARCHAR(50) NOT NULL,
            expected_amount DECIMAL(20,8) NOT NULL,
            processing_fee DECIMAL(20,8) NOT NULL,
            discount_amount DECIMAL(20,8) NOT NULL,
            expires_at DATETIME NOT NULL,
            PRIMARY KEY (transaction_id, gateway_id),
            KEY gateway_expiry (gateway_id, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return $table = $name;
    }

    function pp_register_bank_auto_checkout(string $reference, array $gateway, $amount, $fee, $discount): void {
        global $db_prefix;
        $table = pp_bank_auto_checkout_table();
        $db = connectDatabase();
        $checkoutMinutes = (int) get_env('checkout_expiry_time', $gateway['brand_id']);
        $window = $checkoutMinutes > 0 ? min(10, $checkoutMinutes) : 10;
        $now = getCurrentDatetime();
        $expiry = gmdate('Y-m-d H:i:s', time() + $window * 60);
        $oldest = $checkoutMinutes > 0
            ? gmdate('Y-m-d H:i:s', time() - $checkoutMinutes * 60)
            : '1970-01-01 00:00:00';
        $expiryExpression = $checkoutMinutes > 0
            ? "LEAST(?, TIMESTAMPADD(MINUTE, $checkoutMinutes, created_date))"
            : '?';
        $stmt = $db->prepare("INSERT INTO $table
            (transaction_id, gateway_id, expected_amount, processing_fee, discount_amount, expires_at)
            SELECT id, ?, ?, ?, ?, $expiryExpression FROM `{$db_prefix}transaction`
            WHERE brand_id = ? AND ref = ? AND status = 'initiated' AND created_date BETWEEN ? AND ?
              AND gateway_id IN ('', '--', ?)
            ON DUPLICATE KEY UPDATE
              gateway_id = VALUES(gateway_id),
              expected_amount = VALUES(expected_amount),
              processing_fee = VALUES(processing_fee),
              discount_amount = VALUES(discount_amount),
              expires_at = VALUES(expires_at)");
        $stmt->execute([$gateway['gateway_id'], money_round($amount, 2), $fee, $discount, $expiry,
            $gateway['brand_id'], $reference, $oldest, $now, $gateway['gateway_id']]);
    }

    function pp_extract_bank_sms_payer(string $smsMessage, string $smsType = 'Bank', string $fallbackNumber = '--'): string {
        if (strcasecmp(trim($smsType), 'Bank') !== 0) {
            $fb = trim($fallbackNumber);
            return $fb !== '' ? $fb : '--';
        }
        $msg = trim((string)preg_replace('/\s+/', ' ', $smsMessage));
        if ($msg !== '' && preg_match('/\bfrom\s+([^.,;\r\n]+?)(?=\s+(?:at|on|via|through|thru|ref\b|bal(?:ance)?\b|avail|avl\b|fee\b|txn|trx|dt\b|date\b)|[.,;\r\n]|$)/i', $msg, $m)) {
            $payer = trim($m[1], " \t\n\r\0\x0B:-");
            if ($payer !== '' && strlen($payer) >= 2 && strcasecmp($payer, trim($fallbackNumber)) !== 0) {
                return function_exists('mb_substr') ? mb_substr($payer, 0, 60) : substr($payer, 0, 60);
            }
        }
        return '--';
    }

    function pp_resolve_banglaqr_unique_amount(array $txn, string $gatewayId, array $options, float $baseAmount, bool $isDynamic): float {
        global $db_prefix;
        if (!$isDynamic) return $baseAmount;
        if (($options['verification_mode'] ?? 'auto') !== 'auto') return $baseAmount;
        if (($options['unique_amount'] ?? 'enable') !== 'enable') return $baseAmount;

        $txnId = (int)($txn['id'] ?? 0);
        $txnRef = trim((string)($txn['ref'] ?? ''));
        $brandId = trim((string)($txn['brand_id'] ?? ($txn['brandId'] ?? '')));
        if ($brandId === '' || $gatewayId === '') return $baseAmount;

        $basePaisa = (int)round($baseAmount * 100);
        $baseStr = number_format($basePaisa / 100, 2, '.', '');

        $inMeta = $txn['metadata'] ?? null;
        if (is_string($inMeta)) {
            $inMeta = json_decode($inMeta, true);
        }
        if (is_array($inMeta) && !empty($inMeta['_bqr_unique_amount']) && ($inMeta['_bqr_unique_gw'] ?? '') === $gatewayId && ($inMeta['_bqr_unique_base'] ?? '') === $baseStr) {
            $savedPaisa = (int)round(((float)$inMeta['_bqr_unique_amount']) * 100);
            if ($savedPaisa >= $basePaisa && ($savedPaisa - $basePaisa) <= 99) {
                return (float)$inMeta['_bqr_unique_amount'];
            }
        }

        try {
            $db = connectDatabase();
            if ($txnId <= 0 && $txnRef !== '') {
                $idStmt = $db->prepare("SELECT id FROM `{$db_prefix}transaction` WHERE ref = ? AND brand_id = ? LIMIT 1");
                $idStmt->execute([$txnRef, $brandId]);
                $txnId = (int)$idStmt->fetchColumn();
            }
            if ($txnId <= 0) return $baseAmount;

            $lockKey = hash('sha256', 'bqr-uniq:' . $db_prefix . ':' . $brandId . ':' . $gatewayId);
            $lockStmt = $db->prepare('SELECT GET_LOCK(?, 3)');
            $lockStmt->execute([$lockKey]);
            $locked = ((int)$lockStmt->fetchColumn() === 1);

            try {
                // Re-read fresh metadata from DB under lock so existing merchant metadata is never overwritten
                $selfStmt = $db->prepare("SELECT metadata FROM `{$db_prefix}transaction` WHERE id = ? LIMIT 1");
                $selfStmt->execute([$txnId]);
                $freshMetaRaw = $selfStmt->fetchColumn();
                $meta = is_string($freshMetaRaw) ? json_decode($freshMetaRaw, true) : [];
                if (!is_array($meta)) $meta = [];

                if (!empty($meta['_bqr_unique_amount']) && ($meta['_bqr_unique_gw'] ?? '') === $gatewayId && ($meta['_bqr_unique_base'] ?? '') === $baseStr) {
                    $savedPaisa = (int)round(((float)$meta['_bqr_unique_amount']) * 100);
                    if ($savedPaisa >= $basePaisa && ($savedPaisa - $basePaisa) <= 99) {
                        return (float)$meta['_bqr_unique_amount'];
                    }
                }

                $cutoff = gmdate('Y-m-d H:i:s', time() - 1800);
                $stmt = $db->prepare("SELECT id, amount, local_net_amount, metadata FROM `{$db_prefix}transaction`
                    WHERE brand_id = ? AND id <> ? AND status IN ('initiated', 'pending') AND updated_date >= ?");
                $stmt->execute([$brandId, $txnId, $cutoff]);
                $usedPaisa = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rMeta = json_decode((string)($row['metadata'] ?? ''), true);
                    if (is_array($rMeta) && !empty($rMeta['_bqr_unique_amount'])) {
                        $usedPaisa[(int)round(((float)$rMeta['_bqr_unique_amount']) * 100)] = true;
                    } else {
                        $rAmt = (float)($row['local_net_amount'] ?? $row['amount'] ?? 0);
                        if ($rAmt > 0) $usedPaisa[(int)round($rAmt * 100)] = true;
                    }
                }

                $chosenPaisa = $basePaisa;
                if (isset($usedPaisa[$basePaisa])) {
                    $preferredOffsets = [15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95];
                    $allOffsets = array_merge($preferredOffsets, array_diff(range(11, 99), $preferredOffsets));
                    foreach ($allOffsets as $off) {
                        if (!isset($usedPaisa[$basePaisa + $off])) {
                            $chosenPaisa = $basePaisa + $off;
                            break;
                        }
                    }
                }

                $chosenStr = number_format($chosenPaisa / 100, 2, '.', '');
                $meta['_bqr_unique_amount'] = $chosenStr;
                $meta['_bqr_unique_gw'] = $gatewayId;
                $meta['_bqr_unique_base'] = $baseStr;

                $upd = $db->prepare("UPDATE `{$db_prefix}transaction` SET metadata = ?, updated_date = ? WHERE id = ?");
                $upd->execute([json_encode($meta, JSON_UNESCAPED_UNICODE), getCurrentDatetime('Y-m-d H:i:s'), $txnId]);

                return (float)$chosenStr;
            } finally {
                if ($locked) {
                    $rel = $db->prepare('SELECT RELEASE_LOCK(?)');
                    $rel->execute([$lockKey]);
                }
            }
        } catch (Throwable $e) {
            return $baseAmount;
        }
    }

    function pp_sms_table_has_brand_id(): bool {
        global $db_prefix;
        static $has = null;
        if ($has !== null) return $has;
        try {
            $db = connectDatabase();
            $st = $db->query("SHOW COLUMNS FROM `{$db_prefix}sms_data` LIKE 'brand_id'");
            $has = ($st && $st->fetch() !== false);
        } catch (Throwable $e) {
            $has = false;
        }
        return $has;
    }

    function pp_is_bkash_merchant_gateway(array $gatewayInfo): bool {
        return strtolower(trim((string)($gatewayInfo['sender_key'] ?? ''))) === 'bkash'
            && strtolower(trim((string)($gatewayInfo['sender_type'] ?? ''))) === 'merchant';
    }

    function pp_bkash_merchant_effective_verify_method(array $gatewayInfo, array $options): string {
        $raw = trim((string)($options['verification_method'] ?? ''));
        if (pp_is_bkash_merchant_gateway($gatewayInfo)) {
            if ($raw === '' || $raw === '--') {
                return 'trxid';
            }
            if ($raw === 'number_amount' || $raw === 'auto_amount') {
                return 'auto_amount';
            }
            return 'trxid';
        }
        return ($raw !== '' && $raw !== '--') ? $raw : 'number_amount';
    }

    function pp_resolve_bkash_merchant_unique_amount(array $txn, string $gatewayId, array $gatewayInfo, array $options, float $baseAmount): float {
        global $db_prefix;
        if (!pp_is_bkash_merchant_gateway($gatewayInfo)) return $baseAmount;
        if (pp_bkash_merchant_effective_verify_method($gatewayInfo, $options) !== 'auto_amount') return $baseAmount;

        $txnId = (int)($txn['id'] ?? 0);
        $txnRef = trim((string)($txn['ref'] ?? ''));
        $brandId = trim((string)($txn['brand_id'] ?? ($txn['brandId'] ?? '')));
        if ($brandId === '' || $gatewayId === '') return $baseAmount;

        $baseTaka = (int)ceil($baseAmount - 0.0001);
        if ($baseTaka < 1) $baseTaka = 1;
        $baseStr = number_format($baseAmount, 2, '.', '');

        $inMeta = $txn['metadata'] ?? null;
        if (is_string($inMeta)) {
            $inMeta = json_decode($inMeta, true);
        }
        if (is_array($inMeta) && !empty($inMeta['_bkash_m_unique_amount'])
            && ($inMeta['_bkash_m_unique_gw'] ?? '') === $gatewayId
            && ($inMeta['_bkash_m_unique_base'] ?? '') === $baseStr) {
            $savedVal = (float)$inMeta['_bkash_m_unique_amount'];
            if ($savedVal >= $baseTaka && ($savedVal - $baseTaka) <= 50) {
                return $savedVal;
            }
        }

        try {
            $db = connectDatabase();
            if ($txnId <= 0 && $txnRef !== '') {
                $idStmt = $db->prepare("SELECT id FROM `{$db_prefix}transaction` WHERE ref = ? AND brand_id = ? LIMIT 1");
                $idStmt->execute([$txnRef, $brandId]);
                $txnId = (int)$idStmt->fetchColumn();
            }
            if ($txnId <= 0) return $baseAmount;

            $lockKey = hash('sha256', 'bkash-m-uniq:' . $db_prefix . ':' . $brandId . ':' . $gatewayId);
            $lockStmt = $db->prepare('SELECT GET_LOCK(?, 3)');
            $lockStmt->execute([$lockKey]);
            $locked = ((int)$lockStmt->fetchColumn() === 1);

            try {
                $selfStmt = $db->prepare("SELECT metadata FROM `{$db_prefix}transaction` WHERE id = ? LIMIT 1");
                $selfStmt->execute([$txnId]);
                $freshMetaRaw = $selfStmt->fetchColumn();
                $meta = is_string($freshMetaRaw) ? json_decode($freshMetaRaw, true) : [];
                if (!is_array($meta)) $meta = [];

                if (!empty($meta['_bkash_m_unique_amount'])
                    && ($meta['_bkash_m_unique_gw'] ?? '') === $gatewayId
                    && ($meta['_bkash_m_unique_base'] ?? '') === $baseStr) {
                    $savedVal = (float)$meta['_bkash_m_unique_amount'];
                    if ($savedVal >= $baseTaka && ($savedVal - $baseTaka) <= 50) {
                        return $savedVal;
                    }
                }

                $winMin = isset($options['payment_window']) ? (int)$options['payment_window'] : 15;
                $winSec = max(5, min(60, $winMin)) * 60;
                $cutoff = gmdate('Y-m-d H:i:s', time() - $winSec);
                $stmt = $db->prepare("SELECT id, amount, local_net_amount, gateway_id, metadata FROM `{$db_prefix}transaction`
                    WHERE brand_id = ? AND id <> ? AND status = 'initiated' AND updated_date >= ?");
                $stmt->execute([$brandId, $txnId, $cutoff]);
                $usedTaka = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rMeta = json_decode((string)($row['metadata'] ?? ''), true);
                    if (is_array($rMeta) && !empty($rMeta['_bkash_m_unique_amount'])
                        && ($rMeta['_bkash_m_unique_gw'] ?? '') === $gatewayId) {
                        $usedTaka[(int)round((float)$rMeta['_bkash_m_unique_amount'])] = true;
                    } elseif ((string)($row['gateway_id'] ?? '') === $gatewayId) {
                        $rawNet = (string)($row['local_net_amount'] ?? '');
                        $rAmt = ($rawNet !== '' && $rawNet !== '--') ? (float)$rawNet : (float)($row['amount'] ?? 0);
                        if ($rAmt > 0) $usedTaka[(int)round($rAmt)] = true;
                    }
                }

                $chosenTaka = $baseTaka;
                for ($off = 0; $off <= 200; $off++) {
                    if (!isset($usedTaka[$baseTaka + $off])) {
                        $chosenTaka = $baseTaka + $off;
                        break;
                    }
                }

                $chosenStr = number_format((float)$chosenTaka, 2, '.', '');
                $meta['_bkash_m_unique_amount'] = $chosenStr;
                $meta['_bkash_m_unique_gw'] = $gatewayId;
                $meta['_bkash_m_unique_base'] = $baseStr;

                $upd = $db->prepare("UPDATE `{$db_prefix}transaction` SET metadata = ?, updated_date = ? WHERE id = ?");
                $upd->execute([json_encode($meta, JSON_UNESCAPED_UNICODE), getCurrentDatetime('Y-m-d H:i:s'), $txnId]);

                return (float)$chosenStr;
            } finally {
                if ($locked) {
                    $rel = $db->prepare('SELECT RELEASE_LOCK(?)');
                    $rel->execute([$lockKey]);
                }
            }
        } catch (Throwable $e) {
            return $baseAmount;
        }
    }

    function pp_dispatch_verified_ipn_and_email(string $transactionId, array $gatewayRow, array $brandRow, string $sender, string $trxId): void {
        global $db_prefix;
        $refreshed = json_decode(getData($db_prefix . 'transaction', 'WHERE ref = "' . escape_string($transactionId) . '"'), true);
        if (empty($refreshed['status']) || empty($refreshed['response'][0])) {
            return;
        }
        $txnRow = $refreshed['response'][0];
        $metadata = json_decode((string)($txnRow['metadata'] ?? ''), true);
        if (!is_array($metadata)) {
            $metadata = [];
        }
        $tz = (!empty($brandRow['timezone']) && $brandRow['timezone'] !== '--') ? $brandRow['timezone'] : 'Asia/Dhaka';
        $ipnData = [
            'customer_name'    => $txnRow['c_name'] ?? '',
            'customer_email'   => $txnRow['c_email'] ?? '',
            'customer_number'  => $txnRow['c_number'] ?? '',
            'payment_method'   => $gatewayRow['name'] ?? '',
            'amount'           => $txnRow['amount'] ?? '',
            'fee'              => $txnRow['processing_fee'] ?? '0',
            'refund_amount'    => $txnRow['refund_amount'] ?? '0',
            'total'            => $txnRow['total'] ?? '',
            'currency'         => $txnRow['currency'] ?? '',
            'discount_amount'  => $txnRow['discount_amount'] ?? '0',
            'local_net_amount' => $txnRow['local_net_amount'] ?? '',
            'local_currency'   => $txnRow['local_currency'] ?? '',
            'metadata'         => $metadata,
            'sender'           => $sender,
            'transaction_id'   => $trxId,
            'status'           => $txnRow['status'] ?? '',
            'date'             => convertUTCtoUserTZ($txnRow['created_date'] ?? '', $tz, 'M d, Y h:i A'),
        ];
        if (function_exists('sendCustomerEmailReceipt')) {
            sendCustomerEmailReceipt($ipnData, $brandRow);
        }
        $webhookUrl = (string)($txnRow['webhook_url'] ?? '');
        if ($webhookUrl !== '' && $webhookUrl !== '--' && function_exists('sendIPNMulti')) {
            $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
            $jobId = rand();
            $jobs = [[
                'id'      => $jobId,
                'url'     => $webhookUrl,
                'payload' => json_decode((string)$payload, true),
            ]];
            $results = sendIPNMulti($jobs);
            $code = (int)($results[$jobId] ?? 0);
            $delivered = function_exists('ppWebhookDelivered') ? ppWebhookDelivered($code) : ($code >= 200 && $code < 300);
            if (!$delivered) {
                $nowStr = getCurrentDatetime('Y-m-d H:i:s');
                insertData(
                    $db_prefix . 'webhook_log',
                    ['ref', 'brand_id', 'payload', 'url', 'created_date', 'updated_date'],
                    [rand(), $brandRow['brand_id'] ?? ($txnRow['brand_id'] ?? ''), $payload, $webhookUrl, $nowStr, $nowStr]
                );
            }
        }
    }

    function pp_bank_sms_date_matches_order(string $senderKey, string $smsMessage, string $orderCreatedUtc, ?int $nowTs = null): bool {
        $parsed = MFSMessageVerified($senderKey, $smsMessage);
        $temporal = pp_parse_sms_body_temporal(is_array($parsed) ? $parsed : [], $smsMessage);
        if ($temporal['mode'] === 'none') return true;

        $now = $nowTs ?? time();
        $tz = new DateTimeZone('Asia/Dhaka');
        $dhakaNow = (new DateTimeImmutable('@' . $now))->setTimezone($tz);
        $today = $dhakaNow->format('Y-m-d');

        if ($temporal['mode'] === 'datetime' && $temporal['ts'] !== null) {
            if ($temporal['ts'] > $now + 180) return false;
            $orderTs = strtotime($orderCreatedUtc . ' UTC');
            if ($orderTs !== false && $temporal['ts'] < $orderTs - 60) return false;
            return true;
        }

        $receiptDay = $temporal['day'];
        if ($receiptDay === null) return true;
        if ($receiptDay > $today) return false;

        $orderDay = convertUTCtoUserTZ($orderCreatedUtc, 'Asia/Dhaka', 'Y-m-d');
        if ($receiptDay === $orderDay) return true;

        // Allow yesterday ONLY if the order was created within 3 minutes of midnight (00:00-00:03 Asia/Dhaka)
        $orderTimeStr = convertUTCtoUserTZ($orderCreatedUtc, 'Asia/Dhaka', 'H:i:s');
        $yesterday = (new DateTimeImmutable($orderDay . ' 00:00:00', $tz))->modify('-1 day')->format('Y-m-d');
        if ($receiptDay === $yesterday && $orderTimeStr <= '00:03:00') {
            return true;
        }
        return false;
    }

    function pp_try_auto_verify_pending_bank_sms(string $sender_key, string $masked_account, $amount, string $sms_trx_id, ?string $requiredRef = null): bool {
        global $db_prefix;
        if ($sender_key === '' || $masked_account === '') return false;

        $slugMap = [
            'city_bank'    => 'city-bank',
            'brac_bank'    => 'brac-bank',
            'dbbl_bank'    => 'dutch-bangla-bank',
            'dhaka_bank'   => 'dhaka-bank',
            'bank_asia'    => 'bank-asia',
            'ab_bank'      => 'ab-bank',
            'eastern_bank' => 'eastern-bank',
            'ucb_bank'     => 'ucb-bank',
            'janata_bank'  => 'janata-bank',
            'prime_bank'   => 'prime-bank',
        ];
        if (!isset($slugMap[$sender_key])) return false;
        $slug = $slugMap[$sender_key];

        $db = connectDatabase();
        $smsStmt = $db->prepare("SELECT * FROM `{$db_prefix}sms_data`
            WHERE sender_key = ? AND trx_id = ? AND type = 'Bank' AND status = 'approved' LIMIT 1");
        $smsStmt->execute([$sender_key, $sms_trx_id]);
        $smsRow = $smsStmt->fetch(PDO::FETCH_ASSOC);
        $receivedAt = $smsRow['created_date'] ?? '';
        if (!$smsRow || $receivedAt === '' || $receivedAt === '--') return false;

        $table = pp_bank_auto_checkout_table();
        $gwRes = json_decode(getData($db_prefix.'gateways', 'WHERE slug = :slug AND status = "active"', '* FROM', [':slug' => $slug]), true);
        if (empty($gwRes['status']) || empty($gwRes['response'])) return false;

        $matchedCandidates = [];
        foreach ($gwRes['response'] as $gw) {
            $gwId    = $gw['gateway_id'];
            $brandId = $gw['brand_id'];

            
            $pRes = json_decode(getData($db_prefix.'gateways_parameter', 'WHERE gateway_id = :gid AND brand_id = :bid', '* FROM', [':gid' => $gwId, ':bid' => $brandId]), true);
            $opts = [];
            if (!empty($pRes['status']) && !empty($pRes['response'])) {
                foreach ($pRes['response'] as $p) {
                    $opts[$p['option_name']] = $p['value'];
                }
            }

            if (($opts['verification_mode'] ?? 'manual') !== 'auto') continue;
            if (!pp_match_masked_account((string)($opts['account_number'] ?? ''), $masked_account)) continue;

            
            $validHours = (int) get_env('sms_data_validity', $brandId);
            if ($validHours <= 0) $validHours = 1;
            $now = getCurrentDatetime();
            $cutoff = gmdate('Y-m-d H:i:s', time() - $validHours * 3600);
            if ($receivedAt < $cutoff) continue;
            $receivedTs = strtotime($receivedAt . ' UTC');
            $receivedGrace = $receivedTs ? gmdate('Y-m-d H:i:s', $receivedTs + 60) : $receivedAt;
            $orders = $db->prepare("SELECT t.*, c.expected_amount AS bank_amount,
                    c.processing_fee AS bank_fee, c.discount_amount AS bank_discount
                FROM `{$db_prefix}transaction` t
                LEFT JOIN $table c ON c.transaction_id = t.id AND c.gateway_id = ?
                WHERE t.brand_id = ? AND t.created_date <= ?
                  AND ((t.status = 'initiated' AND t.gateway_id IN ('', '--', ?) AND c.expires_at >= ?)
                    OR (t.status = 'pending' AND t.gateway_id = ? AND t.updated_date >= ?))
                ORDER BY t.id ASC");
            $orders->execute([$gwId, $brandId, $receivedGrace, $gwId, $now, $gwId, $cutoff]);

            $brandRes  = json_decode(getData($db_prefix.'brands', 'WHERE brand_id = :bid', '* FROM', [':bid' => $brandId]), true);
            $tolerance = $brandRes['response'][0]['payment_tolerance'] ?? 0;

            foreach ($orders->fetchAll(PDO::FETCH_ASSOC) as $txn) {
                if (!pp_bank_sms_date_matches_order($sender_key, (string)($smsRow['message'] ?? ''), (string)($txn['created_date'] ?? ''))) {
                    continue;
                }
                $reference = trim((string) ($txn['trx_id'] ?? ''));
                if ($txn['status'] === 'pending' && $reference !== '' && $reference !== '--'
                    && !str_starts_with($reference, 'BNK-REQ-') && strcasecmp($reference, $sms_trx_id) !== 0) {
                    continue;
                }
                $expectedAmt = $txn['status'] === 'initiated' ? $txn['bank_amount'] : $txn['local_net_amount'];
                if (bccomp(money_sanitize($expectedAmt), '0', 8) <= 0) continue;
                if (verifyPaymentTolerance($expectedAmt, $amount, $tolerance)) {
                    $matchedCandidates[] = ['txn' => $txn, 'gw' => $gw, 'amount' => $expectedAmt];
                }
            }
        }

        
        if ($requiredRef !== null) {
            $matchedCandidates = array_values(array_filter(
                $matchedCandidates,
                static fn(array $c): bool => ($c['txn']['ref'] ?? '') === $requiredRef
            ));
        }

        // Security: never auto-match if multiple active orders share the exact same
        // bank amount simultaneously (prevents one unpaid order stealing another's transfer).
        if (count($matchedCandidates) !== 1) return false;

        $txn = $matchedCandidates[0]['txn'];
        $gw  = $matchedCandidates[0]['gw'];

        $finalTrxId = (string) $smsRow['trx_id'];
        $bankPayer = pp_extract_bank_sms_payer((string)($smsRow['message'] ?? ''), (string)($smsRow['type'] ?? 'Bank'), $masked_account);
        $aliases = (!empty($txn['trx_id']) && $txn['trx_id'] !== '--' && strcasecmp((string) $txn['trx_id'], $finalTrxId) !== 0)
            ? [(string) $txn['trx_id']]
            : [];

        if (!ppCommitPayment($txn, $gw, [
            'processing_fee'   => $txn['bank_fee'] ?? $txn['processing_fee'],
            'discount_amount'  => $txn['bank_discount'] ?? $txn['discount_amount'],
            'local_net_amount' => $matchedCandidates[0]['amount'],
            'local_currency'   => $gw['currency'],
            'sender_key'   => $sender_key,
            'status'       => 'completed',
            'sender'       => $bankPayer,
            'trx_id'       => $finalTrxId,
            'updated_date' => getCurrentDatetime('Y-m-d H:i:s'),
        ], [$txn['status']], $smsRow, $aliases)) {
            return false;
        }

        $txn['processing_fee'] = $txn['bank_fee'] ?? $txn['processing_fee'];
        $txn['discount_amount'] = $txn['bank_discount'] ?? $txn['discount_amount'];
        $txn['local_net_amount'] = $matchedCandidates[0]['amount'];
        $txn['local_currency'] = $gw['currency'];
        $txn['gateway_id'] = $gw['gateway_id'];
        $txn['status'] = 'completed';
        $txn['sender'] = $bankPayer;
        $txn['trx_id'] = $finalTrxId;
        if ($txn['source'] === 'invoice' && function_exists('ppSyncInvoicePayment')) ppSyncInvoicePayment($txn);

        if (function_exists('addNotification')) {
            $cleanAmount = floatval($amount);
            $notifMeta = $bankPayer !== '--' ? $bankPayer : $finalTrxId;
            addNotification("Payment Successful", "$cleanAmount " . ($gw['currency'] ?? 'BDT') . " | " . ($gw['name'] ?? 'Bank') . " | " . $notifMeta, "success", ['brand_id' => $txn['brand_id'] ?? '', 'tx_ref' => $txn['ref'] ?? '', 'event_key' => $txn['id'] ?? bin2hex(random_bytes(8))]);
        }

        
        $webhookUrl = (string) ($txn['webhook_url'] ?? '');
        if (($webhookUrl !== '' && $webhookUrl !== '--') || function_exists('sendCustomerEmailReceipt')) {
            $metadata = json_decode((string) ($txn['metadata'] ?? '{}'), true) ?: [];
            $customer_info = json_decode((string) ($txn['customer_info'] ?? '{}'), true) ?: [];
            $brandRow = json_decode(getData($db_prefix.'brands', 'WHERE brand_id = :bid', '* FROM', [':bid' => $txn['brand_id']]), true);
            $tz = $brandRow['response'][0]['timezone'] ?? 'Asia/Dhaka';
            if ($tz === '' || $tz === '--') { $tz = 'Asia/Dhaka'; }
            $net = money_sub(money_add($txn['amount'], $txn['processing_fee']), $txn['discount_amount']);
            $ipnData = [
                'pp_id'            => $txn['ref'],
                'full_name'        => $customer_info['name'] ?? 'N/A',
                'email_address'    => $customer_info['email'] ?? 'N/A',
                'mobile_number'    => $customer_info['mobile'] ?? 'N/A',
                'gateway'          => $gw['display'] ?? ($gw['name'] ?? ''),
                'amount'           => money_round($txn['amount']),
                'fee'              => money_round($txn['processing_fee']),
                'discount_amount'  => money_round($txn['discount_amount']),
                'total'            => money_round($net),
                'local_net_amount' => money_round($txn['local_net_amount']),
                'currency'         => $txn['currency'],
                'local_currency'   => $txn['local_currency'],
                'metadata'         => $metadata,
                'sender'           => $bankPayer,
                'transaction_id'   => $finalTrxId,
                'status'           => 'completed',
                'date'             => convertUTCtoUserTZ($txn['created_date'], $tz, 'M d, Y h:i A'),
            ];
            if (function_exists('sendCustomerEmailReceipt')) {
                try {
                    sendCustomerEmailReceipt($ipnData, $brandRow['response'][0] ?? []);
                } catch (Throwable $error) {
                    error_log('Completed bank payment receipt email could not be sent.');
                }
            }
            if ($webhookUrl === '' || $webhookUrl === '--' || $txn['source'] === 'invoice') return true;
            $payloadJson = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
            $jobId = rand();
            $results = sendIPNMulti([['id' => $jobId, 'url' => $webhookUrl, 'payload' => $ipnData]]);
            if (!ppWebhookDelivered((int) ($results[$jobId] ?? 0))) {
                insertData(
                    $db_prefix.'webhook_log',
                    ['ref', 'brand_id', 'payload', 'url', 'created_date', 'updated_date'],
                    [rand(), $txn['brand_id'], $payloadJson, $webhookUrl, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')]
                );
            }
        }

        return true;
    }

    function pp_retry_bank_checkout_sms(array $order, string $senderKey, string $account, $amount, $tolerance): bool {
        global $db_prefix;
        $created = $order['created_date'] ?? '';
        if ($created === '' || $created === '--') return false;
        $brandId = (string)($order['brand_id'] ?? '');
        $createdTs = strtotime($created . ' UTC');
        $createdGrace = $createdTs ? gmdate('Y-m-d H:i:s', $createdTs - 60) : $created;
        $stmt = connectDatabase()->prepare("SELECT number, amount, trx_id, message FROM `{$db_prefix}sms_data`
            WHERE sender_key = ? AND type = 'Bank' AND status = 'approved'
              AND (brand_id = ? OR brand_id = '--' OR brand_id = '')
              AND created_date >= ? ORDER BY id ASC");
        $stmt->execute([$senderKey, $brandId, $createdGrace]);
        $match = null;
        while ($receipt = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (!pp_match_masked_account($account, $receipt['number'])
                || !verifyPaymentTolerance($amount, $receipt['amount'], $tolerance)) continue;
            if (!pp_bank_sms_date_matches_order($senderKey, (string)($receipt['message'] ?? ''), (string)$created)) continue;
            if ($match !== null) return false;
            $match = $receipt;
        }
        return $match !== null && pp_try_auto_verify_pending_bank_sms($senderKey, $match['number'],
            $match['amount'], $match['trx_id'], $order['ref']);
    }

    function reconcileByLongestChain($device_id, $sender_key, $type){
        global $db_prefix;

        $resBalance = json_decode(getData($db_prefix.'balance_verification', 'WHERE device_id="'.$device_id.'" AND sender_key="'.$sender_key.'" AND type="'.$type.'"'),true);

        $canonicalBalanceInt = 0;

        if (!empty($resBalance['response'][0]['current_balance'])) {
            $canonicalBalanceInt = moneyToInt($resBalance['response'][0]['current_balance']);
        }

        $res = json_decode(getData($db_prefix.'sms_data','WHERE device_id="'.$device_id.'" AND sender_key="'.$sender_key.'" AND type="'.$type.'" AND status IN ("approved","awaiting-review") AND source IN ("app") ORDER BY id ASC'),true);

        $smsList = $res['response'] ?? [];
        if (count($smsList) < 1) return;

        foreach ($smsList as &$s) {
            $amountInt  = moneyToInt($s['amount'] ?? "0");
            $balanceInt = moneyToInt($s['balance'] ?? "0");

            if ($amountInt <= 0 || $balanceInt <= 0) continue;

            $s['amount_int']  = $amountInt;
            $s['balance_int'] = $balanceInt;

            $s['prev'] = $balanceInt - $amountInt;
            $s['bal']  = $balanceInt;
        }
        unset($s);

        $next = [];

        foreach ($smsList as $s) {
            if (!isset($s['prev'])) continue;
            $next[$s['prev']][] = $s;
        }

        $bestChain = [];
        $queue = [$canonicalBalanceInt];

        while (!empty($queue)) {

            $current = array_shift($queue);

            if (!isset($next[$current])) continue;

            foreach ($next[$current] as $sms) {
                $chain = [];
                $tempCurrent = $current;
                $tempNext = $next;

                while (isset($tempNext[$tempCurrent]) && count($tempNext[$tempCurrent]) > 0) {

                    $smsInChain = array_shift($tempNext[$tempCurrent]);

                    $chain[] = $smsInChain;
                    $tempCurrent = $smsInChain['bal'];
                }

                if (count($chain) > count($bestChain)) {
                    $bestChain = $chain;
                }
            }
        }

        if (count($bestChain) < 1) return;

        $idsToApprove = array_column($bestChain, 'id');

        if (!empty($idsToApprove)) {

            updateData($db_prefix.'sms_data',['status','reason','updated_date'],['approved','--',getCurrentDatetime('Y-m-d H:i:s')],'id IN ('.implode(',', $idsToApprove).')');
        }

        $last = end($bestChain);
        $finalBalanceInt = $last['bal'];

        $finalBalance = intToMoney($finalBalanceInt, 2);

        updateData($db_prefix.'balance_verification', ['current_balance','updated_date'], [$finalBalance, getCurrentDatetime('Y-m-d H:i:s')], 'device_id="'.$device_id.'" AND sender_key="'.$sender_key.'" AND type="'.$type.'"');
    }

    function permissionSchema(){
        $permissionSchema = [
            'resources' => [
                'customers' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'transaction' => [
                    'edit'      => true,
                    'delete'    => true,
                    'approve'   => true,
                    'cancel'   => true,
                    'refund'    => true,
                    'send_ipn'  => true
                ],
                'invoice' => [
                    'create'    => true,
                    'edit'      => true,
                    'delete'    => true
                ],
                'payment_link' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'gateways' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'addons' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'brand_settings' => [
                    'view' => true,
                    'edit'   => true
                ],
                'api_settings' => [
                    'view' => true,
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'theme_settings' => [
                    'view' => true,
                    'edit'   => true
                ],
                'faq_settings' => [
                    'view' => true,
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'currency_settings' => [
                    'view' => true,
                    'sync_rate' => true,
                    'import'   => true,
                    'edit'   => true
                ],
                'sms_data' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'device' => [
                    'connect' => true,
                    'edit' => true,
                    'delete'  => true,
                    'balance_verification_for'  => true
                ],
                'brands' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'staff' => [
                    'create' => true,
                    'edit'   => true,
                    'delete' => true,
                    'assign_brand_to' => true,
                    'edit_permission' => true,
                    'view_permission_list' => true,
                    'delete_permission_of' => true
                ],
                'domains' => [
                    'whitelist' => true,
                    'edit'   => true,
                    'delete' => true
                ],
                'system_settings' => [
                    'manage_general' => true,
                    'manage_cron' => true,
                    'manage_update'   => true,
                    'manage_import'   => true
                ],
            ],
            'pages' => [
                'dashboard' => true,
                'reports' => true,
                'customers' => true,
                'transaction' => true,
                'invoice' => true,
                'payment_link' => true,
                'gateways' => true,
                'addons' => true,
                'brand_settings' => true,
                'sms_data' => true,
                'device' => true,
                'brands' => true,
                'staff_management' => true,
                'domains' => true,
                'system_settings' => true,
            ]
        ];

        return $permissionSchema ?? [];
    }

    function countPermissions($tabKey, $tabData) {
        $count = 0;

        if ($tabKey === 'resources') {
            foreach ($tabData as $module => $actions) {
                $count += count($actions);
            }
        }

        if ($tabKey === 'pages') {
            $count = count($tabData);
        }

        return $count;
    }
    function hasPermission($permissions, $module, $action = 'view', $adminType = 'staff') {
        if ($adminType === 'admin') {
            return true;
        }

        return isset($permissions['resources'][$module][$action])
            && $permissions['resources'][$module][$action] === true;
    }

    function canAccessPage($permissions, $page, $adminType = 'staff') {
        if ($adminType === 'admin') {
            return true;
        }

        return !empty($permissions['pages'][$page]);
    }

    function pp_caller_managed_brand_ids($callerUser, $db_prefix) {
        if (!is_array($callerUser) || ($callerUser['role'] ?? '') === 'admin') {
            return null;
        }
        $callerAid = escape_string((string)($callerUser['a_id'] ?? ''));
        if ($callerAid === '') {
            return [];
        }
        $res = json_decode(getData($db_prefix . 'permission', 'WHERE a_id = "' . $callerAid . '" AND status = "active"'), true);
        if (empty($res['status']) || empty($res['response'])) {
            return [];
        }
        $ids = [];
        foreach ($res['response'] as $row) {
            $perm = json_decode((string)($row['permission'] ?? '{}'), true);
            if (is_array($perm) && canAccessPage($perm, 'staff_management', 'staff')) {
                $ids[] = (string)$row['brand_id'];
            }
        }
        return array_values(array_unique($ids));
    }

    function pp_clamp_staff_permissions($candidate, $callerPerms, $callerRole = 'staff') {
        if ($callerRole === 'admin') {
            return $candidate;
        }
        if (!is_array($callerPerms)) {
            $callerPerms = [];
        }
        if (isset($candidate['resources']) && is_array($candidate['resources'])) {
            foreach ($candidate['resources'] as $module => $actions) {
                if (!is_array($actions)) continue;
                foreach ($actions as $act => $allowed) {
                    $callerAllowed = !empty($callerPerms['resources'][$module][$act]);
                    $candidate['resources'][$module][$act] = (bool)$allowed && $callerAllowed;
                }
            }
            // Global-effect modules are owner-only: never delegable to staff.
            foreach (['system_settings', 'addons'] as $globalModule) {
                if (isset($candidate['resources'][$globalModule]) && is_array($candidate['resources'][$globalModule])) {
                    foreach ($candidate['resources'][$globalModule] as $act => $_) {
                        $candidate['resources'][$globalModule][$act] = false;
                    }
                }
            }
        }
        if (isset($candidate['pages']) && is_array($candidate['pages'])) {
            foreach ($candidate['pages'] as $pg => $allowed) {
                $callerAllowed = !empty($callerPerms['pages'][$pg]);
                $candidate['pages'][$pg] = (bool)$allowed && $callerAllowed;
            }
            foreach (['system_settings', 'addons'] as $globalPage) {
                if (isset($candidate['pages'][$globalPage])) $candidate['pages'][$globalPage] = false;
            }
        }
        return $candidate;
    }

    function pp_caller_permission_for_brand($callerUser, $db_prefix, $brandId) {
        if (!is_array($callerUser)) return null;
        if (($callerUser['role'] ?? '') === 'admin') return permissionSchema();
        $aid = escape_string((string)($callerUser['a_id'] ?? ''));
        if ($aid === '') return null;
        $res = json_decode(getData($db_prefix . 'permission', 'WHERE a_id = "' . $aid . '" AND status = "active" AND brand_id = "' . escape_string((string)$brandId) . '"'), true);
        if (empty($res['response'][0]['permission'])) return null;
        $perm = json_decode((string)$res['response'][0]['permission'], true);
        return is_array($perm) ? $perm : null;
    }

    function pp_clamp_permissions_for_brand($candidate, $callerUser, $db_prefix, $brandId) {
        if (is_array($callerUser) && ($callerUser['role'] ?? '') === 'admin') return $candidate;
        $callerPerms = pp_caller_permission_for_brand($callerUser, $db_prefix, $brandId);
        return pp_clamp_staff_permissions($candidate, $callerPerms ?: [], 'staff');
    }

    function pp_permissions_subset($candidate, $ceiling) {
        if (!is_array($candidate)) return true;
        if (!is_array($ceiling)) return false;
        foreach (($candidate['resources'] ?? []) as $module => $actions) {
            if (!is_array($actions)) continue;
            foreach ($actions as $act => $allowed) {
                if ($allowed && empty($ceiling['resources'][$module][$act])) return false;
            }
        }
        foreach (($candidate['pages'] ?? []) as $pg => $allowed) {
            if ($allowed && empty($ceiling['pages'][$pg])) return false;
        }
        return true;
    }

    // A staff manager may administer a staff ACCOUNT (password/email/delete)
    // only when every brand that account serves is caller-managed and the
    // account's permissions there never exceed the caller's own there.
    function pp_can_manage_staff_account($callerUser, $db_prefix, $targetAid) {
        if (!is_array($callerUser)) return false;
        if (($callerUser['role'] ?? '') === 'admin') return true;
        $managed = pp_caller_managed_brand_ids($callerUser, $db_prefix);
        if (!$managed) return false;
        $res = json_decode(getData($db_prefix . 'permission', 'WHERE a_id = "' . escape_string((string)$targetAid) . '" AND status = "active"'), true);
        $rows = $res['response'] ?? [];
        if (!$rows) return false;
        foreach ($rows as $row) {
            $bid = (string)$row['brand_id'];
            if (!in_array($bid, $managed, true)) return false;
            $targetPerms = json_decode((string)($row['permission'] ?? '{}'), true);
            $callerPerms = pp_caller_permission_for_brand($callerUser, $db_prefix, $bid);
            if (!pp_permissions_subset($targetPerms, $callerPerms)) return false;
        }
        return true;
    }

    function get_env($option_name, $brand_id = 'both', $default = '') {
        global $db_prefix;

        $option_name = escape_string($option_name);
        $brand_id = escape_string($brand_id);

        $params = [ ':brand_id' => $brand_id, ':option_name' => $option_name ];

        $response_env = json_decode(getData($db_prefix.'env','WHERE brand_id = :brand_id AND option_name = :option_name', '* FROM', $params),true);
        if($response_env['status'] == true){
            $value = $response_env['response'][0]['value'];

            if($value === '--' || $value === '' || $value === null){
                $value = $default;
            }
        }else{
            $columns = ['brand_id', 'option_name', 'value', 'created_date', 'updated_date'];
            $values = [$brand_id, $option_name, '--', getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

            insertData($db_prefix.'env', $columns, $values);

            $value = $default;
        }

        return $value;
    }

    function set_env($option_name, $value, $brand_id = 'both') {
        global $db_prefix;

        $option_name = escape_string($option_name);
        $value = escape_string($value);
        $brand_id = escape_string($brand_id);

        $params = [ ':brand_id' => $brand_id, ':option_name' => $option_name ];

        $response_env = json_decode(getData($db_prefix.'env','WHERE brand_id = :brand_id AND option_name = :option_name', '* FROM', $params),true);
        if($response_env['status'] == true){
            $columns = ['brand_id', 'value', 'updated_date'];
            $values = [$brand_id, $value, getCurrentDatetime('Y-m-d H:i:s')];
            $condition = "id = '".$response_env['response'][0]['id']."'"; 
            
            updateData($db_prefix.'env', $columns, $values, $condition);
        }else{
            $columns = ['brand_id', 'option_name', 'value', 'created_date', 'updated_date'];
            $values = [$brand_id, $option_name, $value, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

            insertData($db_prefix.'env', $columns, $values);
        }

        return $value;
    }

    function generateRandomFilename($extension) {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $randomString = '';
        for ($i = 0; $i < 30; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $randomString . "." . $extension;
    }

    function uploadImage($file, $max_file_size) {
        $failure = static fn(string $message): string => json_encode(['status' => false, 'message' => $message]);
        if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) return $failure('No valid image was uploaded.');
        $size = filesize($file['tmp_name']);
        if ($size === false || $size < 1 || $size > $max_file_size) return $failure('The image exceeds the permitted file size.');

        $info = @getimagesize($file['tmp_name']);
        $formats = [IMAGETYPE_JPEG => ['jpg', 'image/jpeg', 'imagejpeg'], IMAGETYPE_PNG => ['png', 'image/png', 'imagepng'],
            IMAGETYPE_GIF => ['gif', 'image/gif', 'imagegif'], IMAGETYPE_WEBP => ['webp', 'image/webp', 'imagewebp']];
        $format = $formats[$info[2] ?? 0] ?? null;
        if (!$format || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000 || $info[0] * $info[1] > 20000000) {
            return $failure('The uploaded file must be a valid JPG, PNG, GIF or WebP image.');
        }
        [$extension, $mime, $encoder] = $format;
        $detected = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($detected !== $mime) return $failure('The image format does not match its contents.');

        $storage = __DIR__.'/../../pp-media/storage/';
        if (!is_dir($storage) && !mkdir($storage, 0755, true)) return $failure('Could not prepare image storage.');
        $name = bin2hex(random_bytes(20)).'.'.$extension;
        $destination = $storage.$name;
        try {
            if (class_exists('Imagick')) {
                $image = new Imagick($file['tmp_name']);
                foreach ($image as $frame) $frame->stripImage();
                $saved = $image->writeImages($destination, true);
                $image->clear();
            } elseif (function_exists('imagecreatefromstring') && function_exists($encoder)) {
                $bytes = file_get_contents($file['tmp_name']);
                $image = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
                if (!$image) return $failure('Could not decode the image.');
                if ($extension === 'png' || $extension === 'webp') imagesavealpha($image, true);
                $saved = $encoder($image, $destination);
            } else {
                return $failure('Image processing is unavailable.');
            }
            if (!$saved || !is_file($destination) || filesize($destination) === 0) throw new RuntimeException('Image save failed.');
            return json_encode(['status' => true, 'file' => $name]);
        } catch (Throwable $error) {
            if (is_file($destination)) unlink($destination);
            return $failure('Could not process the image.');
        }
    }

    function deleteImage($file) {
        if (empty($file) || $file === '--') return json_encode(["status" => false, "message" => "No file to delete."]);
        
        $upload_directory = __DIR__ . '/../../pp-media/storage/'; 
    
        
        $filename = basename($file);
        $full_path = $upload_directory . $filename;
    
        
        if (!file_exists($full_path)) {
            return json_encode(["status" => false, "message" => "File not found."]);
        }
    
        
        if (unlink($full_path)) {
            return json_encode(["status" => true, "message" => "File deleted successfully!"]);
        } else {
            return json_encode(["status" => false, "message" => "Error deleting file."]);
        }
    }

    function deleteFolder($dir) {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.','..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? deleteFolder($path) : unlink($path);
        }
        rmdir($dir);
    }

    function copyFolder($src, $dst) {
        $dir = opendir($src);
        @mkdir($dst, 0755, true);

        while(false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {
                $srcPath = $src . '/' . $file;
                $dstPath = $dst . '/' . $file;

                if (is_dir($srcPath)) {
                    copyFolder($srcPath, $dstPath);
                } else {
                    copy($srcPath, $dstPath);
                }
            }
        }
        closedir($dir);
    }

    function zipFolder($source, $zipFile) {
        $zip = new ZipArchive;
        $zip->open($zipFile, ZipArchive::CREATE);
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source)
        );

        foreach ($files as $file) {
            if (!$file->isDir()) {
                $zip->addFile($file, substr($file, strlen($source) + 1));
            }
        }
        $zip->close();
    }

    function runSql($file) {
        $pdo = connectDatabase();

        if (!file_exists($file)) {
            throw new Exception("SQL file not found");
        }

        $sql = file_get_contents($file);

        try {
            $pdo->beginTransaction();

            
            $queries = array_filter(array_map('trim', explode(";\n", $sql)));

            foreach ($queries as $query) {
                if ($query !== '') {
                    $pdo->exec($query);
                }
            }

            $pdo->commit();
            return true;

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Update SQL failed: ' . $e->getMessage());
            throw new Exception('Database update failed');
        }
    }

    function backupDatabasePDO($backupPath) {
        $pdo = connectDatabase();
        $pdo->exec("SET NAMES utf8mb4");

        $fh = fopen($backupPath, 'w');

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {

            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n$create;\n\n");

            $stmt = $pdo->query("SELECT * FROM `$table`", PDO::FETCH_ASSOC);
            foreach ($stmt as $row) {
                $vals = [];
                foreach ($row as $val) {
                    $vals[] = ($val === null) ? "NULL" : $pdo->quote($val);
                }
                fwrite($fh, "INSERT INTO `$table` VALUES (" . implode(',', $vals) . ");\n");
            }

            fwrite($fh, "\n");
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }

    function extractUpdate($zipFile, $destination) {
        require_once __DIR__.'/pp-security.php';
        ppExtractSignedUpdate($zipFile, $destination, dirname(__DIR__, 2));
    }

    function addQueryParams($url, $params = []) {
        
        $parsedUrl = parse_url($url);

        
        $existingParams = [];
        if (!empty($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $existingParams);
        }

        
        $finalParams = array_merge($existingParams, $params);

        
        $queryString = http_build_query($finalParams);

        
        $baseUrl =
            ($parsedUrl['scheme'] ?? '') . ($parsedUrl['scheme'] ? '://' : '') .
            ($parsedUrl['host'] ?? '') .
            ($parsedUrl['path'] ?? '');

        return $baseUrl . '?' . $queryString;
    }

    function pp_set_lang($lang){
        $clean = preg_replace('/[^a-z]/', '', strtolower((string) $lang));
        if ($clean === '') {
            return;
        }
        $_SESSION['ui_language'] = $clean;
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
            setcookie('pp_ui_lang', $clean, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    function pp_lang_dir(?string $lang = null): string {
        $code = strtolower(trim((string) ($lang ?: ($_SESSION['ui_language'] ?? $_COOKIE['pp_ui_lang'] ?? 'en'))));
        return in_array($code, ['ar', 'ur', 'fa', 'he'], true) ? 'rtl' : 'ltr';
    }

    
    function pp_convert_currency($amount, $fromCurrency, $toCurrency, array $currencyRates, $baseCurrency = '') {
        $amt  = money_sanitize($amount);
        $from = strtoupper(trim((string) $fromCurrency));
        $to   = strtoupper(trim((string) $toCurrency));
        $base = strtoupper(trim((string) $baseCurrency));

        if ($from === '' || $to === '') {
            return false;
        }
        if ($from === $to || (($from === 'USD' || $from === 'USDT') && ($to === 'USD' || $to === 'USDT'))) {
            return $amt;
        }

        $rates = [];
        foreach ($currencyRates as $code => $val) {
            $rates[strtoupper(trim((string) $code))] = money_sanitize($val);
        }
        if ($base !== '') {
            $rates[$base] = '1';
        }
        if (!isset($rates['USDT']) || bccomp((string) $rates['USDT'], '0', 8) <= 0) {
            if (isset($rates['USD']) && bccomp((string) $rates['USD'], '0', 8) > 0) {
                $rates['USDT'] = $rates['USD'];
            }
        }
        if (!isset($rates['USD']) || bccomp((string) $rates['USD'], '0', 8) <= 0) {
            if (isset($rates['USDT']) && bccomp((string) $rates['USDT'], '0', 8) > 0) {
                $rates['USD'] = $rates['USDT'];
            }
        }

        $fromRate = $rates[$from] ?? (($from === $base && $base !== '') ? '1' : '0');
        $toRate   = $rates[$to] ?? (($to === $base && $base !== '') ? '1' : '0');

        if (bccomp((string) $fromRate, '0', 8) <= 0 || bccomp((string) $toRate, '0', 8) <= 0) {
            return false;
        }

        
        return money_div(money_mul($amt, $fromRate, 8), $toRate, 8);
    }

    /**
     * Automatically rounds BDT gateway totals up to whole Taka (ceil) so customers
     * on bKash/Nagad/Rocket/Upay/Bank never have to send fractional paisa (e.g. 122.22 -> 123).
     * Non-BDT currencies (USD/USDT/etc.) retain exact 2-decimal precision.
     * Adjusts processing fee / discount by the rounding delta so amount + fee - discount = total.
     */
    function pp_validate_mfs_trxid(string $senderKey, string $trxid): ?string {
        $key = strtolower(trim($senderKey));
        $val = trim($trxid);
        $errMsg = 'Invalid Transaction ID. Please check your SMS and try again.';
        if ($val === '') {
            return $errMsg;
        }
        switch ($key) {
            case 'bkash':
            case 'upay':
            case 'pathaopay':
                return preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{10}$/', $val) ? null : $errMsg;
            case 'nagad':
                return preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{8}$/', $val) ? null : $errMsg;
            case 'rocket':
                return preg_match('/^\d{10}$/', $val) ? null : $errMsg;
            default:
                return null;
        }
    }

    function pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee = '0', $totalDiscount = '0'): array {
        $amt  = money_sanitize($convertedAmount);
        $fee  = money_sanitize($totalProcessingFee);
        $disc = money_sanitize($totalDiscount);
        $cur  = strtoupper(trim((string) $gatewayCurrency));

        if ($cur !== 'BDT' || bccomp($amt, '0', 8) <= 0) {
            return [$amt, $fee, $disc];
        }

        $rounded2 = money_round($amt, 2);
        $whole    = number_format((float) ceil((float) $rounded2), 2, '.', '');
        $delta    = money_sub($whole, $rounded2, 8);

        if (bccomp($delta, '0', 8) > 0) {
            if (bccomp($disc, '0', 8) > 0 && bccomp($fee, '0', 8) <= 0) {
                if (bccomp($disc, $delta, 8) >= 0) {
                    $disc = money_sub($disc, $delta, 8);
                } else {
                    $rem  = money_sub($delta, $disc, 8);
                    $disc = '0';
                    $fee  = money_add($fee, $rem, 8);
                }
            } else {
                $fee = money_add($fee, $delta, 8);
            }
        }

        return [$whole, $fee, $disc];
    }

    
    function pp_fetch_exchange_rates($baseCurrency) {
        $baseLower = strtolower(trim((string) $baseCurrency));
        $baseUpper = strtoupper($baseLower);
        if ($baseLower === '' || !preg_match('/^[a-z0-9]{2,12}$/', $baseLower)) {
            return null;
        }

        $providers = [
            [
                'name' => 'jsdelivr',
                'url'  => 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/' . $baseLower . '.json',
                'type' => 'fawaz',
            ],
            [
                'name' => 'pages.dev',
                'url'  => 'https://latest.currency-api.pages.dev/v1/currencies/' . $baseLower . '.json',
                'type' => 'fawaz',
            ],
            [
                'name' => 'open.er-api',
                'url'  => 'https://open.er-api.com/v6/latest/' . $baseUpper,
                'type' => 'erapi',
            ],
        ];

        foreach ($providers as $provider) {
            $ch = curl_init($provider['url']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT      => 'Profess0rPay/1.1',
            ]);
            $body = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!$body || $httpCode < 200 || $httpCode >= 300) {
                continue;
            }
            $decoded = json_decode($body, true);
            if (!is_array($decoded)) {
                continue;
            }

            if ($provider['type'] === 'fawaz' && isset($decoded[$baseLower]) && is_array($decoded[$baseLower])) {
                return ['rates' => $decoded[$baseLower], 'source' => $provider['name']];
            }
            if ($provider['type'] === 'erapi' && isset($decoded['rates']) && is_array($decoded['rates'])) {
                $normalized = [];
                foreach ($decoded['rates'] as $k => $v) {
                    $normalized[strtolower((string) $k)] = $v;
                }
                return ['rates' => $normalized, 'source' => $provider['name']];
            }
        }

        return null;
    }

    
    function pp_sync_brand_currencies($brandId, $baseCurrency, ?string $onlyCode = null): array {
        global $db_prefix;
        $baseUpper = strtoupper(trim((string) $baseCurrency));
        $baseLower = strtolower($baseUpper);
        $now = getCurrentDatetime('Y-m-d H:i:s');

        $db = connectDatabase();
        
        ppUpdateExchangeRate($db, $db_prefix, $brandId, $baseUpper, '1', $now);

        $fetched = pp_fetch_exchange_rates($baseUpper);
        if (!$fetched || empty($fetched['rates'])) {
            return ['status' => false, 'updated' => 0, 'source' => '', 'error' => 'Unable to reach exchange rate providers.'];
        }

        $rates = $fetched['rates'];
        
        if (!isset($rates['usdt']) && isset($rates['usd'])) {
            $rates['usdt'] = $rates['usd'];
        }

        $onlyLower = $onlyCode !== null ? strtolower(trim($onlyCode)) : null;
        $updated = 0;

        foreach ($rates as $currency => $rate) {
            $curLower = strtolower((string) $currency);
            if ($curLower === $baseLower) {
                continue;
            }
            if ($onlyLower !== null && $curLower !== $onlyLower) {
                continue;
            }
            if (!is_numeric($rate) || !is_finite((float) $rate) || (float) $rate <= 0) {
                continue;
            }

            $inverse = money_div('1', money_sanitize(sprintf('%.14f', (float) $rate)), 8);
            if (bccomp((string) $inverse, '0', 8) <= 0) {
                continue;
            }

            ppUpdateExchangeRate($db, $db_prefix, $brandId, strtoupper($curLower), $inverse, $now);
            $updated++;
            if ($onlyLower !== null) {
                break;
            }
        }

        return ['status' => true, 'updated' => $updated, 'source' => $fetched['source'], 'error' => ''];
    }

    function pp_site_address(){
        global $site_url;

        return $site_url;
    }

    function pp_callback_url(){
        $url = pp_site_url();

        $separator = (parse_url($url, PHP_URL_QUERY) ? '&' : '?');
        $url .= $separator . 'pp_callback';

        return $url;
    }

    function pp_ipn_url($gatewayid){
        global $site_url;

        return $site_url.'ipn/'.$gatewayid;
    }

    function pp_check_transaction($ppid = ''){
        global $db_prefix;

        $params = [ ':ref' => $ppid ];

        $response_transaciton = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref','* FROM',$params),true);

        if ($response_transaciton['status'] === true) {
            return true;
        }else{
            return false;
        }
    }

    function pp_check_transaction_id($trxid = ''){
        global $db_prefix;

        $params = [ ':trx_id' => $trxid ];

        $response_transaciton = json_decode(getData($db_prefix.'transaction','WHERE trx_id = :trx_id','* FROM',$params),true);

        if ($response_transaciton['status'] === true) {
            return true;
        }else{
            return false;
        }
    }

    function pp_set_transaction_status($transactionid, $status = '', $gateway_id = '', $trxid = '', $source_info = [], array $aliases = [], ?array $verifiedPayment = null){
        global $db_prefix;

        if (!is_string($transactionid) || !preg_match('/^[A-Za-z0-9_-]{1,50}$/D', $transactionid)) return false;
        $params = [':ref' => $transactionid, ':status' => 'initiated'];
        $response_transaciton = $verifiedPayment === null
            ? json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref AND status = :status LIMIT 2', '* FROM', $params), true)
            : ['status' => $verifiedPayment['ref'] === $transactionid, 'response' => [$verifiedPayment]];
        if (count($response_transaciton['response'] ?? []) !== 1) return false;

        if ($response_transaciton['status'] === true) {
            if($status == "canceled"){
                $payment = $response_transaciton['response'][0];
                $cancel = connectDatabase()->prepare("UPDATE `{$db_prefix}transaction` SET status = 'canceled', updated_date = ? WHERE id = ? AND brand_id = ? AND status = 'initiated'");
                $cancel->execute([getCurrentDatetime(), $payment['id'], $payment['brand_id']]);
                if ($cancel->rowCount() !== 1) return false;
                
                $params_canceled = [ ':id' => $response_transaciton['response'][0]['id'], ':status' => 'canceled' ];
                $response_transaction_canceled = json_decode(getData($db_prefix.'transaction','WHERE id = :id AND status = :status ', '* FROM', $params_canceled),true);
                
                if ($response_transaction_canceled['status'] === true && !empty($response_transaction_canceled['response'][0]['webhook_url']) && $response_transaction_canceled['response'][0]['webhook_url'] !== '--') {
                    $metadata = json_decode($response_transaction_canceled['response'][0]['metadata'], true) ?: [];
                    $customer_info = json_decode($response_transaction_canceled['response'][0]['customer_info'], true) ?: [];
                    $response_brand = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$response_transaction_canceled['response'][0]['brand_id'].'"'),true);
                    
                    $net = money_sub(money_add($response_transaction_canceled['response'][0]['amount'], $response_transaction_canceled['response'][0]['processing_fee']), $response_transaction_canceled['response'][0]['discount_amount']);
                    
                    $ipnData = [
                        "pp_id" => $response_transaction_canceled['response'][0]['ref'],
                        "full_name" => $customer_info['name'] ?? 'N/A',
                        "email_address" => $customer_info['email'] ?? 'N/A',
                        "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                        "gateway" => '',
                        "amount" => money_round($response_transaction_canceled['response'][0]['amount']),
                        "fee" => money_round($response_transaction_canceled['response'][0]['processing_fee']),
                        "discount_amount" => money_round($response_transaction_canceled['response'][0]['discount_amount']),
                        "total" => money_round($net),
                        "local_net_amount" => money_round($response_transaction_canceled['response'][0]['local_net_amount']),
                        "currency" => $response_transaction_canceled['response'][0]['currency'],
                        "local_currency" => $response_transaction_canceled['response'][0]['local_currency'],
                        "metadata" => $metadata,
                        "sender" => '',
                        "transaction_id" => '',
                        "status" => 'canceled',
                        "date" => convertUTCtoUserTZ($response_transaction_canceled['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                    ];

                    $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);
                    $jobs = [['id' => rand(), 'url' => $response_transaction_canceled['response'][0]['webhook_url'], 'payload' => json_decode($payload, true)]];
                    $results = sendIPNMultiDetailed($jobs);
                    
                    foreach ($jobs as $job) {
                        $res = $results[$job['id']] ?? ['code' => 0, 'body' => ''];
                        ppRecordWebhookDelivery((string)($response_brand['response'][0]['brand_id'] ?? ''), (string)$job['url'], (string)$payload, (int)$res['code'], (string)$res['body'], 1);
                    }
                }
                                                                
                return true;
            }

            if($status == "completed"){
                $final_source_info = '--';

                if (is_array($source_info) && !empty($source_info)) {
                    $valid = true;

                    foreach ($source_info as $item) {
                        if (
                            !is_array($item) ||
                            empty($item['label']) ||
                            empty($item['value'])
                        ) {
                            $valid = false;
                            break;
                        }
                    }

                    if ($valid) {
                        $final_source_info = json_encode($source_info, JSON_UNESCAPED_UNICODE);
                    }
                }

                $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $response_transaciton['response'][0]['brand_id'] ];

                $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id AND brand_id = :brand_id  AND status = "active"', '* FROM', $params),true);
                if($response_gateway['status'] == true){
                    $currencyRates = [];

                    $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$response_gateway['response'][0]['brand_id'].'"'), true);

                    if (!empty($currencyRes['response'])) {
                        foreach ($currencyRes['response'] as $c) {
                            $currencyRates[$c['code']] = money_sanitize($c['rate']);
                        }
                    }

                    $txnAmount  = money_sanitize($response_transaciton['response'][0]['amount']);
                    $txnCurrency = $response_transaciton['response'][0]['currency'];
                    $gatewayCurrency = $response_gateway['response'][0]['currency'];
                    $brandBaseRes = json_decode(getData($db_prefix.'brands', 'WHERE brand_id = "'.$response_gateway['response'][0]['brand_id'].'"'), true);
                    $brandBaseCurrency = $brandBaseRes['response'][0]['currency_code'] ?? 'BDT';

                    $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
                    if ($convertedAmount === false || bccomp((string) $convertedAmount, '0', 8) <= 0) {
                        return false;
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
                    list($convertedAmount, $totalProcessingFee, $totalDiscount) = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);

                    if ($txnCurrency !== $gatewayCurrency && isset($currencyRates[$gatewayCurrency])) {
                        $totalDiscount = money_mul($totalDiscount, $currencyRates[$gatewayCurrency]);
                        $totalProcessingFee = money_mul($totalProcessingFee, $currencyRates[$gatewayCurrency]);
                    }
                }else{
                    return false;
                }

                $columns = ['processing_fee', 'discount_amount', 'local_net_amount', 'local_currency', 'gateway_id', 'status', 'trx_id', 'source_info', 'updated_date'];
                $values = [$totalProcessingFee, $totalDiscount, $convertedAmount, $response_gateway['response'][0]['currency'], $gateway_id, 'completed', $trxid, $final_source_info, getCurrentDatetime('Y-m-d H:i:s')];
                if (!empty($verifiedPayment['provider_quote'])) {
                    $values[0] = $verifiedPayment['processing_fee'];
                    $values[1] = $verifiedPayment['discount_amount'];
                    $values[2] = $verifiedPayment['local_net_amount'];
                    $values[3] = $verifiedPayment['local_currency'];
                    $convertedAmount = $verifiedPayment['local_net_amount'];
                }
                if (!ppCommitPayment($response_transaciton['response'][0], $response_gateway['response'][0], array_combine($columns, $values), ['initiated'], null, $aliases)) return false;

                if (function_exists('addNotification')) {
                    $cleanAmount = floatval($convertedAmount);
                    $methodName = $response_gateway['response'][0]['name'] ?? 'Payment';
                    $identifier = (isset($trxid) && $trxid !== '') ? $trxid : $response_transaciton['response'][0]['ref'];
                    addNotification("Payment Successful", "$cleanAmount " . $response_gateway['response'][0]['currency'] . " | " . $methodName . " | " . $identifier, "success", ['brand_id'=>$response_gateway['response'][0]['brand_id'] ?? '', 'tx_ref'=>$response_transaciton['response'][0]['ref'] ?? '', 'event_key'=>$response_transaciton['response'][0]['id'] ?? bin2hex(random_bytes(8))]);
                }

                $params = [ ':id' => $response_transaciton['response'][0]['id'], ':status' => 'completed' ];

                $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE id = :id AND status = :status ', '* FROM', $params),true);

                $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];

                $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'" AND gateway_id = "'.$gateway_id.'"'),true);

                $gateway = $response_gateway['response'][0]['display'] ?? '';

                $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];

                $response_brand = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'"'),true);

                $net = money_sub(money_add($response_transaction['response'][0]['amount'], $response_transaction['response'][0]['processing_fee']), $response_transaction['response'][0]['discount_amount']);
                
                $all_transactions = [];

                $all_transactions[] = [
                    "pp_id" => $response_transaction['response'][0]['ref'],
                    "full_name" => $customer_info['name'] ?? 'N/A',
                    "email_address" => $customer_info['email'] ?? 'N/A',
                    "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                    "gateway" => $gateway,
                    "amount" => money_round($response_transaction['response'][0]['amount']),
                    "fee" => money_round($response_transaction['response'][0]['processing_fee']),
                    "discount_amount" => money_round($response_transaction['response'][0]['discount_amount']),
                    "total" => money_round($net),
                    "local_net_amount" => money_round($response_transaction['response'][0]['local_net_amount']),
                    "currency" => $response_transaction['response'][0]['currency'],
                    "local_currency" => $response_transaction['response'][0]['local_currency'],
                    "metadata" => $metadata, 
                    "sender" => $response_transaction['response'][0]['sender'],
                    "transaction_id" => $response_transaction['response'][0]['trx_id'],
                    "status" => $response_transaction['response'][0]['status'],
                    "date" => convertUTCtoUserTZ($response_transaction['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                ];

                $time = date('Y-m-d H:i:s');

                if (isset($all_transactions[0])) {

                    sendCustomerEmailReceipt($all_transactions[0], $response_brand['response'][0] ?? []);
                }

                if($response_transaction['response'][0]['webhook_url'] == "" || $response_transaction['response'][0]['webhook_url'] == "--"){

                }else{
                    $ipnData = [
                        "pp_id" => $response_transaction['response'][0]['ref'],
                        "full_name" => $customer_info['name'] ?? 'N/A',
                        "email_address" => $customer_info['email'] ?? 'N/A',
                        "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                        "gateway" => $gateway,
                        "amount" => money_round($response_transaction['response'][0]['amount']),
                        "fee" => money_round($response_transaction['response'][0]['processing_fee']),
                        "discount_amount" => money_round($response_transaction['response'][0]['discount_amount']),
                        "total" => money_round($net),
                        "local_net_amount" => money_round($response_transaction['response'][0]['local_net_amount']),
                        "currency" => $response_transaction['response'][0]['currency'],
                        "local_currency" => $response_transaction['response'][0]['local_currency'],
                        "metadata" => $metadata, 
                        "sender" => $response_transaction['response'][0]['sender'],
                        "transaction_id" => $response_transaction['response'][0]['trx_id'],
                        "status" => $response_transaction['response'][0]['status'],
                        "date" => convertUTCtoUserTZ($response_transaction['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                    ];

                    $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);

                    $jobs = [[
                        'id'      => rand(),
                        'url'     => $response_transaction['response'][0]['webhook_url'],
                        'payload' => json_decode($payload, true),
                    ]];

                    $results = sendIPNMultiDetailed($jobs);

                    foreach ($jobs as $job) {
                        $res = $results[$job['id']] ?? ['code' => 0, 'body' => ''];
                        ppRecordWebhookDelivery((string)($response_brand['response'][0]['brand_id'] ?? ''), (string)$job['url'], (string)$payload, (int)$res['code'], (string)$res['body'], 1);
                    }
                }

                if (!empty($all_transactions)) {
                    if (function_exists('do_action')) {
                        do_action('transactions.updated', $all_transactions);
                    }
                }

                return true;
            }

        }else{
            return false;
        }
    }

    function pp_checkout_address($paymentid = ''){
        global $path_payment, $paymentID124123412;

        if($paymentid !== ""){
            $paymentID124123412 = $paymentid ?? '';
        }else{
           $paymentID124123412 = $paymentID124123412 ?? '';
        }

        return pp_site_address().$path_payment.'/'.$paymentID124123412;
    }

    function pp_hexToRgba($hex, $opacity = 1) {
        $hex = str_replace('#','',$hex);
        if(strlen($hex) == 3){
            $r = hexdec($hex[0] . $hex[0]);
            $g = hexdec($hex[1] . $hex[1]);
            $b = hexdec($hex[2] . $hex[2]);
        } else {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        }
        return "rgba($r,$g,$b,$opacity)";
    }

    function pp_assets($position = ''){
        global $site_url;

        if($position == "head"){
            echo '
                <link rel="stylesheet" href="'.$site_url.'assets/css/tabler.min.css?v=1.7" />
                <link rel="stylesheet" href="'.$site_url.'assets/css/choices.min.css">

                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-flags.min.css" />
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-payments.min.css" />
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-socials.min.css" />
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/css/tabler-vendors.min.css" />

                <style>
                    @import url("'.$site_url.'assets/css/inter.css");
                </style>
            ';
        }else{
            echo '
                <script src="'.$site_url.'assets/js/tabler.min.js"></script>
                <script src="'.$site_url.'assets/js/jquery-3.6.4.min.js"></script>
                <script src="'.$site_url.'assets/js/custom-toast.js?v=2.0"></script>
                <script src="'.$site_url.'assets/js/choices.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/hugerte@1.0.15/hugerte.min.js" integrity="sha384-++SBz4ZNK6+Er6qC5+W/sGHuQz3OyR3PhHhoSCvXxuGruy5NYAaN4rkRfyZ1ne4o" crossorigin="anonymous"></script>
                <script>
                    function pp_copy(text, msg = \'Copied!\', el = null) {
                        let origHtml = \'\';
                        if(el) {
                            origHtml = el.innerHTML;
                            el.innerHTML = \'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>\';
                            setTimeout(() => { el.innerHTML = origHtml; }, 1500);
                        }

                        if (!text) {
                            if (typeof createToast === "function") {
                                createToast({
                                    title: "Error",
                                    description: "No content to copy",
                                    svg: \'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-exclamation-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>\',
                                    timeout: 1500,
                                    top: 20
                                });
                            }
                            return;
                        }

                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(text).then(function() {
                                if (typeof createToast === "function") {
                                    createToast({
                                        title: "Copied",
                                        description: msg,
                                        timeout: 1500,
                                        top: 20
                                    });
                                }
                            }).catch(function(err) {
                                console.error("Clipboard API failed:", err);
                                fallbackCopyTextToClipboard(text, msg);
                            });
                        } else {
                            fallbackCopyTextToClipboard(text, msg);
                        }
                    }

                    function fallbackCopyTextToClipboard(text, msg) {
                        const textarea = document.createElement("textarea");
                        textarea.value = text;
                        textarea.style.position = "fixed";
                        document.body.appendChild(textarea);
                        textarea.select();
                        try {
                            document.execCommand("copy");
                            if (typeof createToast === "function") {
                                createToast({
                                    title: "Copied",
                                    description: msg,
                                    timeout: 1500,
                                    top: 20
                                });
                            }
                        } catch (err) {
                            console.error("Copy failed:", err);
                        }
                        document.body.removeChild(textarea);
                    }
                </script>
            ';
        }
    }

    
    function pp_fetch_remote_content(string $url, int $max_bytes = 2097152): ?string {
        if (!filter_var($url, FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ||
            !function_exists('curl_init') || $max_bytes <= 0) {
            return null;
        }

        $options = ppPublicCurlOptions($url, false);
        if ($options === null) return null;
        $body = '';
        $ch = curl_init($url);
        if ($ch === false) return null;

        curl_setopt_array($ch, $options + [
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Profess0rPay',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, $max_bytes): int {
                if (strlen($body) + strlen($chunk) > $max_bytes) return 0;
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $result = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $result !== false && $status >= 200 && $status < 300 ? $body : null;
    }

    
    function pp_add_receipt_logo($pdf, string $logo): void {
        $scheme = strtolower((string) parse_url($logo, PHP_URL_SCHEME));
        $temporary_file = null;
        try {
            $media = realpath(dirname(__DIR__, 2).'/pp-media/storage');
            $path = parse_url($logo, PHP_URL_PATH) ?: '';
            $marker = '/pp-media/storage/';
            $position = strpos($path, $marker);
            $local = $position === false || !$media ? false : realpath($media.'/'.rawurldecode(substr($path, $position + strlen($marker))));
            if ($local && str_starts_with($local, $media.DIRECTORY_SEPARATOR) && is_file($local)) {
                $image = filesize($local) <= 2097152 ? file_get_contents($local) : null;
            } elseif (in_array($scheme, ['http', 'https'], true)) {
                $image = pp_fetch_remote_content($logo);
            } else {
                return;
            }
            {
                if (!is_string($image)) return;
                if ($image === null) return;
                $info = @getimagesizefromstring($image);
                $types = [IMAGETYPE_JPEG => 'JPG', IMAGETYPE_PNG => 'PNG', IMAGETYPE_GIF => 'GIF'];
                $type = $types[$info[2] ?? 0] ?? null;
                if ($type === null) return;
                $temporary_file = @tempnam(sys_get_temp_dir(), 'pp-receipt-');
                if ($temporary_file === false || @file_put_contents($temporary_file, $image) !== strlen($image)) return;
                $pdf->Image($temporary_file, 10, 10, 35, 0, $type);
            }
        } catch (\Throwable $e) {
            
        } finally {
            if (is_string($temporary_file) && is_file($temporary_file)) @unlink($temporary_file);
        }
    }

    function pp_downloadReceiptPDF($data = []){

        if (!$data) {
            die('Invalid transaction');
        }

        $tx = $data['transaction'];
        $brand = $data['brand'];

        $amountPaid = money_add(money_sub($tx['amount'], $tx['discount_amount']), $tx['processing_fee']);

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 15);

        if (!empty($brand['logo'])) {
            pp_add_receipt_logo($pdf, (string) $brand['logo']);
        }

        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetXY(50, 12);
        $pdf->Cell(0, 8, $brand['name'], 0, 1);

        $pdf->SetFont('Arial', '', 10);
        $pdf->SetX(50);
        $pdf->Cell(0, 6, $brand['address']['city'].', '.$brand['address']['country'], 0, 1);

        $pdf->Ln(10);

        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Payment Receipt', 0, 1, 'C');

        $status = strtoupper($tx['status']);

        $statusColors = [
            'COMPLETED' => [46,204,113],
            'PENDING'   => [241,196,15],
            'REFUNDED'  => [52,152,219],
            'CANCELED'  => [231,76,60],
        ];

        $color = $statusColors[$status] ?? [120,120,120];

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor($color[0], $color[1], $color[2]);
        $pdf->Cell(0, 8, 'STATUS: '.$status, 0, 1, 'C');
        $pdf->SetTextColor(0,0,0);

        $pdf->Ln(6);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 6, 'Amount Paid', 0, 1, 'C');

        $pdf->SetFont('Arial', 'B', 22);
        $pdf->Cell(0, 12, money_round($amountPaid, 2), 0, 1, 'C');

        $pdf->Ln(2);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 6, 'Local Net Amount: '.money_round($tx['local_net_amount'], 2).' '.$tx['local_currency'], 0, 1, 'C');

        $pdf->Ln(6);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(6);

        sectionTitle($pdf, 'Transaction Details');
        infoRow($pdf, 'Transaction Ref', $tx['ref']);
        infoRow($pdf, 'Payment Method', $tx['payment_method']);
        infoRow($pdf, 'Created Date', convertUTCtoUserTZ($tx['created_date'], ($brand['locale']['timezone'] === '--' || $brand['locale']['timezone'] === '') ? 'Asia/Dhaka' : $brand['locale']['timezone'], "M d, Y h:i A"));

        $pdf->Ln(3);
        sectionTitle($pdf, 'Customer Details');
        infoRow($pdf, 'Name', $tx['customer']['name']);
        infoRow($pdf, 'Email', $tx['customer']['email']);
        infoRow($pdf, 'Mobile', $tx['customer']['mobile']);

        $pdf->Ln(3);
        sectionTitle($pdf, 'Payment Breakdown');
        infoRow($pdf, 'Amount', money_round($tx['amount'], 2).' '.$tx['currency']);
        infoRow($pdf, 'Discount', money_round($tx['discount_amount'], 2).' '.$tx['currency']);
        infoRow($pdf, 'Processing Fee', money_round($tx['processing_fee'], 2).' '.$tx['currency']);

        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->Cell(0, 6, 'This is a system generated receipt.', 0, 1, 'C');

        $pdf->Output('D', 'Receipt-'.$tx['ref'].'.pdf');
    }

    function sectionTitle($pdf, $title)
    {
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, $title, 0, 1);
    }

    function infoRow($pdf, $label, $value)
    {
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(60, 8, $label, 0);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, $value, 0, 1);
    }

    function resolveModuleLanguage($brandLanguage, array $supportedLanguages)
    {
        if (!empty($_SESSION['ui_language'])) {
            $sessionLang = $_SESSION['ui_language'];
            if (isset($supportedLanguages[$sessionLang])) {
                return $sessionLang;
            }
        }

        if (!empty($_COOKIE['pp_ui_lang'])) {
            $cookieLang = preg_replace('/[^a-z]/', '', strtolower((string) $_COOKIE['pp_ui_lang']));
            if ($cookieLang !== '' && isset($supportedLanguages[$cookieLang])) {
                $_SESSION['ui_language'] = $cookieLang;
                return $cookieLang;
            }
        }

        if (isset($supportedLanguages[$brandLanguage])) {
            return $brandLanguage;
        }

        return array_key_first($supportedLanguages);
    }

    function buildLangArray(array $langText, ?string $language = 'en') {
        $lang = [];

        foreach ($langText as $key => $translations) {
            $lang[$key] = $translations[$language]
                ?? reset($translations);
        }

        return $lang;
    }

    function pp_gateways($tab = '', $data = []){
        global $db_prefix;

        $params = [ ':tab' => $tab, ':brand_id' => $data['brand']['id'] ];

        $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE tab = :tab AND brand_id = :brand_id AND status = "active" ORDER BY sort_order ASC, id ASC','* FROM',$params),true);

        $gatewayList = [];

        if ($response_gateway['status'] === true) {
            $currencyRates = [];

            $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$data['brand']['id'].'"'), true);

            if (!empty($currencyRes['response'])) {
                foreach ($currencyRes['response'] as $c) {
                    $currencyRates[$c['code']] =$c['rate'];
                }
            }

            $allowedGateways = [];
            if (isset($data['transaction']['source']) && $data['transaction']['source'] == 'payment-link') {
                if (isset($data['transaction']['metadata']['allowed_gateways']) && is_array($data['transaction']['metadata']['allowed_gateways'])) {
                    $allowedGateways = $data['transaction']['metadata']['allowed_gateways'];
                }
            }

            $brandTz = (string)($data['brand']['timezone'] ?? $data['brand']['locale']['timezone'] ?? 'Asia/Dhaka');
            foreach ($response_gateway['response'] as $row) {
                if (pp_is_gateway_paused_now($row, $brandTz)) {
                    continue;
                }
                if (!empty($allowedGateways) && !in_array($row['gateway_id'], $allowedGateways)) {
                    continue;
                }

                $txnAmount  = money_sanitize($data['transaction']['amount']);
                $txnCurrency = $data['transaction']['currency'];
                $gatewayCurrency = $row['currency'];
                $brandBaseCurrency = $data['brand']['locale']['currency'] ?? 'BDT';

                $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
                if ($convertedAmount === false) {
                    continue;
                }

                $fixed_discount = money_sanitize($row['fixed_discount']);
                $percentage_discount = money_sanitize($row['percentage_discount']);

                $fixed_charge = money_sanitize($row['fixed_charge']);
                $percentage_charge = money_sanitize($row['percentage_charge']);

                $percentageDiscountAmount = money_div(money_mul($convertedAmount, $percentage_discount, 8), "100", 8);
                $totalDiscount = money_add($fixed_discount, $percentageDiscountAmount, 8);

                $percentageChargeAmount = money_div(money_mul($convertedAmount, $percentage_charge, 8), "100", 8);
                $totalProcessingFee = money_add($fixed_charge, $percentageChargeAmount, 8);

                $convertedAmount = money_add(money_sub($convertedAmount, $totalDiscount, 8), $totalProcessingFee, 8);
                list($convertedAmount, $totalProcessingFee, $totalDiscount) = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);

                $min = money_sanitize($row['min_allow']);
                $max = money_sanitize($row['max_allow']);

                $hasNoMax = bccomp($max, '0', 2) <= 0 || $max === '' || $max === '--';

                $isAboveMin = bccomp(money_round($convertedAmount), $min, 2) >= 0;
                $isBelowMax = $hasNoMax ? true : (bccomp(money_round($convertedAmount), $max, 2) <= 0);

                if ($isAboveMin && $isBelowMax) {
                    static $gwTypeCache = [];
                    $gwSlug = (string)($row['slug'] ?? '');
                    if (!array_key_exists($gwSlug, $gwTypeCache)) {
                        $gwTypeCache[$gwSlug] = '';
                        $gwFile = __DIR__ . '/../pp-modules/pp-gateways/' . $gwSlug . '/class.php';
                        if ($gwSlug !== '' && file_exists($gwFile)) {
                            require_once $gwFile;
                            $gwClass = str_replace(' ', '', ucwords(str_replace('-', ' ', $gwSlug))) . 'Gateway';
                            if (class_exists($gwClass)) {
                                $gwInst = new $gwClass();
                                if (method_exists($gwInst, 'info')) {
                                    $gwInfo = $gwInst->info();
                                    $gwTypeCache[$gwSlug] = (string)($gwInfo['gateway_type'] ?? '');
                                }
                            }
                        }
                    }

                    $gatewayList[] = [
                        'gateway_id'           => $row['gateway_id'],
                        'slug'                 => $row['slug'],
                        'name'                 => $row['name'],
                        'display'              => $row['display'],
                        'logo'                 => $row['logo'],
                        'currency'             => $row['currency'],
                        'min_allow'            => money_round($row['min_allow']),
                        'max_allow'            => money_round($row['max_allow']),
                        'fixed_discount'       => money_round($row['fixed_discount']),
                        'percentage_discount'  => money_round($row['percentage_discount']),
                        'fixed_charge'         => money_round($row['fixed_charge']),
                        'percentage_charge'    => money_round($row['percentage_charge']),
                        'primary_color'        => $row['primary_color'],
                        'text_color'           => $row['text_color'],
                        'btn_color'            => $row['btn_color'],
                        'btn_text_color'       => $row['btn_text_color'],
                        'sort_order'           => $row['sort_order'] ?? 0,
                        'gateway_type'         => $gwTypeCache[$gwSlug],
                    ];
                }
            }

            usort($gatewayList, function ($a, $b) {
                $priority = [
                    'bkash' => 1,
                    'nagad' => 2,
                    'rocket' => 3,
                    'upay' => 4,
                    'cellfin' => 5
                ];

                $getPriority = function($slug) use ($priority) {
                    foreach ($priority as $key => $val) {
                        if (strpos(strtolower($slug), $key) !== false) {
                            return $val;
                        }
                    }
                    return 99;
                };

                $pA = $getPriority($a['slug']);
                $pB = $getPriority($b['slug']);

                if ($pA == $pB) {
                    if ($a['sort_order'] == $b['sort_order']) {
                        return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
                    }
                    return $a['sort_order'] <=> $b['sort_order'];
                }
                return $pA - $pB;
            });

            return [
                'status'   => true,
                'gateway'  => $gatewayList
            ];
        }

        return [
            'status'  => false,
            'gateway' => []
        ];
    }

    function pp_gateway_info($gateway_id = '', $data = []){
        global $db_prefix;

        $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $data['brand']['id'] ];

        $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id AND brand_id = :brand_id AND status = "active"','* FROM',$params),true);

        if ($response_gateway['status'] === true) {
            $row = $response_gateway['response'][0];
            $brandTz = (string)($data['brand']['timezone'] ?? $data['brand']['locale']['timezone'] ?? 'Asia/Dhaka');
            if (pp_is_gateway_paused_now($row, $brandTz)) {
                return false;
            }
            $currencyRates = [];

            $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$data['brand']['id'].'"'), true);

            if (!empty($currencyRes['response'])) {
                foreach ($currencyRes['response'] as $c) {
                    $currencyRates[$c['code']] =$c['rate'];
                }
            }

            $txnAmount  = money_sanitize($data['transaction']['amount']);
            $txnCurrency = $data['transaction']['currency'];
            $gatewayCurrency = $row['currency'];
            $brandBaseCurrency = $data['brand']['locale']['currency'] ?? 'BDT';

            $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
            if ($convertedAmount === false) {
                return false;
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
            list($convertedAmount, $totalProcessingFee, $totalDiscount) = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);

            $min = money_sanitize($row['min_allow']);
            $max = money_sanitize($row['max_allow']);

            $hasNoMax = bccomp($max, '0', 2) <= 0 || $max === '' || $max === '--';

            $isAboveMin = bccomp(money_round($convertedAmount), $min, 2) >= 0;
            $isBelowMax = $hasNoMax ? true : (bccomp(money_round($convertedAmount), $max, 2) <= 0);

            if ($isAboveMin && $isBelowMax) {
                if(file_exists(__DIR__.'/../pp-modules/pp-gateways/'.$row['slug'].'/class.php')){
                    require_once __DIR__.'/../pp-modules/pp-gateways/'.$row['slug'].'/class.php';

                    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $row['slug']))) . 'Gateway';

                    $gateway = new $class();

                    $gateway_info = $gateway->info();

                    if (method_exists($gateway, 'supported_languages')) {
                        $supported_languages = $gateway->supported_languages();
                    }else{
                        $supported_languages = [];
                    }
                }else{
                    if($response_gateway['response'][0]['tab'] == 'bank'){
                        $supported_languages = [
                            'en' => 'English',
                            'bn' => 'বাংলা',
                            'hi' => 'हिन्दी',
                            'ur' => 'اردو',
                            'ar' => 'العربية',
                        ];
                    }else{
                        $supported_languages = [];
                    }
                }

                $gatewayList = [
                    'gateway_id'           => $row['gateway_id'],
                    'slug'                 => $row['slug'],
                    'name'                 => $row['name'],
                    'display'              => $row['display'],
                    'logo'                 => $row['logo'],
                    'currency'             => $row['currency'],
                    'min_allow'            => money_round($row['min_allow']),
                    'max_allow'            => money_round($row['max_allow']),
                    'fixed_discount'       => money_round($row['fixed_discount']),
                    'percentage_discount'  => money_round($row['percentage_discount']),
                    'fixed_charge'         => money_round($row['fixed_charge']),
                    'percentage_charge'    => money_round($row['percentage_charge']),
                    'primary_color'        => $row['primary_color'],
                    'text_color'           => $row['text_color'],
                    'btn_color'            => $row['btn_color'],
                    'btn_text_color'       => $row['btn_text_color'],
                    'tab'                  => $response_gateway['response'][0]['tab'],
                    'gateway_type'         => $gateway_info['gateway_type'] ?? '',
                ];

                return [
                    'status'   => true,
                    'gateway'  => $gatewayList,
                    'supported_languages'  => $supported_languages
                ];
            }else{
                return [
                    'status'   => false,
                    'gateway'  => []
                ];
            }
        }

        return [
            'status'  => false,
            'gateway' => []
        ];
    }

    function pp_gateway_render($gateway_id = '', $data = []){
        global $db_prefix;

        unset($data['options'], $data['lang']);

        $params = [ ':gateway_id' => $gateway_id, ':brand_id' => $data['brand']['id'] ];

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

            $data['options'] = $options;

            $gatewayInfo = [
                'gateway_id'     => $response_gateway['response'][0]['gateway_id'],
                'slug'     => $response_gateway['response'][0]['slug'],
                'name'     => $response_gateway['response'][0]['name'],
                'display'     => $response_gateway['response'][0]['display'],
                'logo'     => $response_gateway['response'][0]['logo'],
                'currency'     => $response_gateway['response'][0]['currency'],
                'min_allow'     => money_round($response_gateway['response'][0]['min_allow']),
                'max_allow'     => money_round($response_gateway['response'][0]['max_allow']),

                'fixed_discount'     => money_round($response_gateway['response'][0]['fixed_discount']),
                'percentage_discount'     => money_round($response_gateway['response'][0]['percentage_discount']),
                'fixed_charge'     => money_round($response_gateway['response'][0]['fixed_charge']),
                'percentage_charge'     => money_round($response_gateway['response'][0]['percentage_charge']),

                'primary_color'     => $response_gateway['response'][0]['primary_color'],
                'text_color'     => $response_gateway['response'][0]['text_color'],
                'btn_color'     => $response_gateway['response'][0]['btn_color'],
                'btn_text_color'     => $response_gateway['response'][0]['btn_text_color'],
            ];

            $data['gateway'] = $gatewayInfo;

            $currencyRates = [];

            $currencyRes = json_decode(getData($db_prefix.'currency', ' WHERE brand_id = "'.$response_gateway['response'][0]['brand_id'].'"'), true);

            if (!empty($currencyRes['response'])) {
                foreach ($currencyRes['response'] as $c) {
                    $currencyRates[$c['code']] =$c['rate'];
                }
            }

            $txnAmount  = money_sanitize($data['transaction']['amount']);
            $txnCurrency = $data['transaction']['currency'];
            $gatewayCurrency = $response_gateway['response'][0]['currency'];
            $brandBaseCurrency = $data['brand']['locale']['currency'] ?? 'BDT';

            $convertedAmount = pp_convert_currency($txnAmount, $txnCurrency, $gatewayCurrency, $currencyRates, $brandBaseCurrency);
            if ($convertedAmount === false) {
                $convertedAmount = '0';
            }

            $fixed_discount = money_sanitize($response_gateway['response'][0]['fixed_discount']);
            $percentage_discount = money_sanitize($response_gateway['response'][0]['percentage_discount']);

            $fixed_charge = money_sanitize($response_gateway['response'][0]['fixed_charge']);
            $percentage_charge = money_sanitize($response_gateway['response'][0]['percentage_charge']);

            $percentageDiscountAmount = money_div(money_mul($convertedAmount, $percentage_discount, 8), "100", 8);
            $totalDiscount = money_add($fixed_discount, $percentageDiscountAmount, 8);

            $percentageChargeAmount = money_div(money_mul($convertedAmount, $percentage_charge, 8), "100", 8);
            $totalProcessingFee = money_add($fixed_charge, $percentageChargeAmount, 8);

            $convertedAmount = money_add(money_sub($convertedAmount, $totalDiscount, 8), $totalProcessingFee, 8);
            list($convertedAmount, $totalProcessingFee, $totalDiscount) = pp_round_gateway_amount($convertedAmount, $gatewayCurrency, $totalProcessingFee, $totalDiscount);

            if ($txnCurrency !== $gatewayCurrency && isset($currencyRates[$gatewayCurrency])) {
                $totalDiscount = money_mul($totalDiscount, $currencyRates[$gatewayCurrency], 8);
                $totalProcessingFee = money_mul($totalProcessingFee, $currencyRates[$gatewayCurrency], 8);
            }

            $data['transaction']['amount'] = money_round($txnAmount, 2);
            $data['transaction']['processing_fee'] = money_round($totalProcessingFee, 2);
            $data['transaction']['discount_amount'] = money_round($totalDiscount, 2);
            $data['transaction']['local_net_amount'] = money_round($convertedAmount, 2);
            $data['transaction']['local_currency'] = $gatewayCurrency;

            if(file_exists(__DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php')){
                require_once __DIR__.'/../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php';

                $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_gateway['response'][0]['slug']))) . 'Gateway';

                $gateway = new $class();

                $gateway_info = $gateway->info();

                if (method_exists($gateway, 'supported_languages')) {
                    $supported_languages = $gateway->supported_languages();
                }else{
                    $supported_languages = [];
                }

                if (method_exists($gateway, 'lang_text')) {
                     $lang_text = $gateway->lang_text();
                }else{
                    $lang_text = [];
                }
            }else{
                if($response_gateway['response'][0]['tab'] == 'bank'){
                    $gateway = '';

                    $supported_languages = [
                        'en' => 'English',
                        'bn' => 'বাংলা',
                        'hi' => 'हिन्दी',
                        'ur' => 'اردو',
                        'ar' => 'العربية',
                    ];

                    $lang_text = [
                        'bank_step_bank_name' => [
                            'en' => 'Bank Name: {bank_name}',
                            'bn' => 'ব্যাংকের নাম: {bank_name}',
                            'hi' => 'बैंक का नाम: {bank_name}',
                            'ur' => 'بینک کا نام: {bank_name}',
                            'ar' => 'اسم البنك: {bank_name}',
                        ],

                        'bank_step_account_name' => [
                            'en' => 'Account Name: {account_holder_name}',
                            'bn' => 'অ্যাকাউন্টের নাম: {account_holder_name}',
                            'hi' => 'खाते का नाम: {account_holder_name}',
                            'ur' => 'اکاؤنٹ کا نام: {account_holder_name}',
                            'ar' => 'اسم الحساب: {account_holder_name}',
                        ],

                        'bank_step_account_number' => [
                            'en' => 'Account Number: {account_number}',
                            'bn' => 'অ্যাকাউন্ট নম্বর: {account_number}',
                            'hi' => 'खाता संख्या: {account_number}',
                            'ur' => 'اکاؤنٹ نمبر: {account_number}',
                            'ar' => 'رقم الحساب: {account_number}',
                        ],

                        'bank_step_branch_name' => [
                            'en' => 'Branch Name: {branch_name}',
                            'bn' => 'শাখার নাম: {branch_name}',
                            'hi' => 'शाखा का नाम: {branch_name}',
                            'ur' => 'برانچ کا نام: {branch_name}',
                            'ar' => 'اسم الفرع: {branch_name}',
                        ],

                        'bank_step_routing_number' => [
                            'en' => 'Routing Number: {routing_number}',
                            'bn' => 'রাউটিং নম্বর: {routing_number}',
                            'hi' => 'रूटिंग नंबर: {routing_number}',
                            'ur' => 'روٹنگ نمبر: {routing_number}',
                            'ar' => 'رقم التوجيه: {routing_number}',
                        ],

                        'bank_step_swift_code' => [
                            'en' => 'Swift Code: {swift_code}',
                            'bn' => 'সুইফট কোড: {swift_code}',
                            'hi' => 'स्विफ्ट कोड: {swift_code}',
                            'ur' => 'سوئفٹ کوڈ: {swift_code}',
                            'ar' => 'رمز السويفت: {swift_code}',
                        ],

                        'bank_step_amount' => [
                            'en' => 'Amount: {amount} {currency}',
                            'bn' => 'পরিমাণ: {amount} {currency}',
                            'hi' => 'राशि: {amount} {currency}',
                            'ur' => 'رقم: {amount} {currency}',
                            'ar' => 'المبلغ: {amount} {currency}',
                        ],

                        'bank_step_slip' => [
                            'en' => 'Upload the Payment Slip in the box below and press Submit',
                            'bn' => 'নিচের বক্সে পেমেন্ট স্লিপ আপলোড করুন এবং জমা দিন চাপুন।',
                            'hi' => 'नीचे दिए गए बॉक्स में भुगतान रसीद अपलोड करें और "सबमिट" दबाएँ।',
                            'ur' => 'نیچے دیے گئے باکس میں ادائیگی کی رسید اپ لوڈ کریں اور "Submit" دبائیں۔',
                            'ar' => 'قم برفع إيصال الدفع في المربع أدناه ثم اضغط على "إرسال".',
                        ],
                    ];

                    $instructions = [
                        [
                            'icon' => '',
                            'text' => 'bank_step_bank_name',
                            'copy' => true,
                            'value' => $data['options']['bank_name'],
                            'vars' => [
                                '{bank_name}' => $data['options']['bank_name']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_account_name',
                            'copy' => true,
                            'value' => $data['options']['account_holder_name'],
                            'vars' => [
                                '{account_holder_name}' => $data['options']['account_holder_name']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_account_number',
                            'copy' => true,
                            'value' => $data['options']['account_number'],
                            'vars' => [
                                '{account_number}' => $data['options']['account_number']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_branch_name',
                            'copy' => true,
                            'value' => $data['options']['branch_name'],
                            'vars' => [
                                '{branch_name}' => $data['options']['branch_name']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_routing_number',
                            'copy' => true,
                            'value' => $data['options']['routing_number'],
                            'vars' => [
                                '{routing_number}' => $data['options']['routing_number']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_swift_code',
                            'copy' => true,
                            'value' => $data['options']['swift_code'],
                            'vars' => [
                                '{swift_code}' => $data['options']['swift_code']
                            ]
                        ],                        
                        [
                            'icon' => '',
                            'text' => 'bank_step_amount',
                            'copy' => true,
                            'value' => $data['transaction']['local_net_amount'],
                            'vars' => [
                                '{amount}' => number_format((float)$data['transaction']['local_net_amount'], 2),
                                '{currency}' => $data['transaction']['local_currency']
                            ]
                        ],
                        [
                            'icon' => '',
                            'text' => 'bank_step_slip',
                            'copy' => false,
                        ],
                    ];

                    $gateway_info = [
                        'gateway_type'        => 'manual',
                        'verify_by'        => 'slip',
                    ];
                }else{
                    return false;
                }
            }

            $lang_text['verify'] = [
                'en' => 'Verify',
                'bn' => 'যাচাই করুন',
                'hi' => 'सत्यापित करें',
                'ur' => 'تصدیق کریں',
                'ar' => 'تحقق',
            ];
            
            $lang_text['transaction_id'] = [
                'en' => 'Transaction ID',
                'bn' => 'ট্রানজ্যাকশন আইডি',
                'hi' => 'लेन-देन आईडी',
                'ur' => 'لین دین آئی ڈی',
                'ar' => 'معرّف المعاملة',
            ];

            $lang_text['enter_transaction_id'] = [
                'en' => 'Enter transaction ID',
                'bn' => 'ট্রানজ্যাকশন আইডি লিখুন',
                'hi' => 'लेन-देन आईडी दर्ज करें',
                'ur' => 'لین دین آئی ڈی درج کریں',
                'ar' => 'أدخل معرّف المعاملة',
            ];
            
            $lang_text['upload_slip'] = [
                'en' => 'Upload Payment Slip',
                'bn' => 'পেমেন্ট স্লিপ আপলোড করুন',
                'hi' => 'भुगतान स्लिप अपलोड करें',
                'ur' => 'ادائیگی سلپ اپ لوڈ کریں',
                'ar' => 'ارفع إيصال الدفع',
            ];            
            
            $lang_text['mobile_number'] = [
                'en' => 'Mobile Number',
                'bn' => 'মোবাইল নম্বর',
                'hi' => 'मोबाइल नंबर',
                'ur' => 'موبائل نمبر',
                'ar' => 'رقم الجوال',
            ];

            $lang_text['submit'] = [
                'en' => 'Submit',
                'bn' => 'জমা দিন',
                'hi' => 'जमा करें',
                'ur' => 'جمع کریں',
                'ar' => 'إرسال',
            ];
            
            $language = resolveModuleLanguage($data['brand']['locale']['language'],$supported_languages);

            
            $lang = buildLangArray($lang_text, $language);

            $data['lang']    = $lang; 

            
            

            if (is_callable([$gateway, 'instructions'])) {
                $instructions = $gateway->instructions($data);
            }

            if ($response_gateway['response'][0]['tab'] == 'mfs' && empty($gateway_info['custom_checkout']) && (!isset($gateway_info['gateway_type']) || $gateway_info['gateway_type'] != 'api')) {
                $response_qr_status = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = :gateway_id AND brand_id = :brand_id AND option_name = "qr_code_status"', '* FROM', [':gateway_id' => $gateway_id, ':brand_id' => $data['brand']['id']]),true);
                $qr_status_val = $response_qr_status['response'][0]['value'] ?? 'enabled';
                if($qr_status_val == 'disabled'){
                    $data['options']['qr_code'] = '';
                }

                $primaryColor = $response_gateway['response'][0]['primary_color'];
                $textColor = $response_gateway['response'][0]['text_color'];
                $slug = $response_gateway['response'][0]['slug'];
                $g_logo = $response_gateway['response'][0]['logo'];
                
                $cartBg = '#fff3e0';
                $cartColor = $primaryColor;
                $step2img = '';
                $step2app = 'আপনার পেমেন্ট';
                $step2appEn = 'Payment';
                $step2action = 'সেন্ড মানি';
                $step3text = 'কপি করা একাউন্ট নম্বর পেস্ট করুন এবং কাঙ্খিত এমাউন্ট সেন্ড মানি করুন।';
                $appType = 'personal';
                $numberTextBn = 'পার্সোনাল';

                if (strpos(strtolower($slug), 'merchant') !== false) {
                    $step2action = 'পেমেন্ট';
                    $step3text = 'কপি করা একাউন্ট নম্বর পেস্ট করুন এবং কাঙ্খিত এমাউন্ট পেমেন্ট করুন।';
                    $appType = 'merchant';
                    $numberTextBn = 'মার্চেন্ট';
                } elseif (strpos(strtolower($slug), 'agent') !== false) {
                    $step2action = 'ক্যাশ আউট';
                    $step3text = 'কপি করা একাউন্ট নম্বর পেস্ট করুন এবং কাঙ্খিত এমাউন্ট ক্যাশ আউট করুন।';
                    $appType = 'agent';
                    $numberTextBn = 'এজেন্ট';
                }

                $appTypeDisplay = ucfirst($appType);
                if (strpos(strtolower($slug), 'nagad') !== false && $appType == 'agent') {
                    $appTypeDisplay = 'Uddokta';
                    $numberTextBn = 'উদ্যোক্তা';
                }
                
                $step3text = 'কপি করা ' . $numberTextBn . ' নম্বর পেস্ট করুন এবং কাঙ্খিত এমাউন্ট ' . $step2action . ' করুন।';

                $bkashBrandedHeader = false;
                $nagadBrandedHeader = false;
                $upayBrandedHeader = false;
                $pathaoBrandedHeader = false;
                
                if (strpos(strtolower($slug), 'bkash') !== false) {
                    $primaryColor = '#E1146D';
                    $step2img = 'assets/images/bkash_' . $appType . '.jpg';
                    $step2app = 'বিকাশ';
                    $step2appEn = 'bKash';
                    $cartBg = '#fff1e6';
                    $cartColor = '#9c6114';
                    $g_logo = rtrim(pp_site_address(), '/') . '/assets/images/bkash.png?v='.(file_exists(__DIR__.'/../../../assets/images/bkash.png') ? filemtime(__DIR__.'/../../../assets/images/bkash.png') : time());
                    $bkashBrandedHeader = true;
                } elseif (strpos(strtolower($slug), 'nagad') !== false) {
                    $primaryColor = '#ed1c24';
                    $step2img = 'assets/images/nagad_' . $appType . '.jpg';
                    $step2app = 'নগদ';
                    $step2appEn = 'Nagad';
                    $cartBg = '#fff0f0';
                    $cartColor = '#ed1c24';
                    $nagadBrandedHeader = true;
                } elseif (strpos(strtolower($slug), 'rocket') !== false) {
                    $primaryColor = '#7b2382';
                    $step2img = 'assets/images/rocket_' . $appType . '.jpg';
                    $step2app = 'রকেট';
                    $step2appEn = 'Rocket';
                    $cartBg = '#f4e7f7';
                    $cartColor = '#7b2382';
                } elseif (strpos(strtolower($slug), 'upay') !== false) {
                    $primaryColor = '#FFD302';
                    $step2img = 'assets/images/upay_' . $appType . '.jpg';
                    $step2app = 'উপায়';
                    $step2appEn = 'Upay';
                    $cartBg = '#fdfbd7';
                    $cartColor = '#FFD302';
                    $upayBrandedHeader = true;
                } elseif (strpos(strtolower($slug), 'cellfin') !== false) {
                    $primaryColor = '#00803d';
                    $step2img = 'assets/images/cellfin_' . $appType . '.jpg';
                    $step2app = 'সেলফিন';
                    $step2appEn = 'Cellfin';
                    if ($appType == 'personal') {
                        $step2action = 'ফান্ড ট্রান্সফার';
                        $step3text = 'কপি করা একাউন্ট নম্বর পেস্ট করুন এবং কাঙ্খিত এমাউন্ট ফান্ড ট্রান্সফার করুন।';
                    }
                    $cartBg = '#e6f3eb';
                    $cartColor = '#00803d';
                } elseif (strpos(strtolower($slug), 'pathao') !== false) {
                    $primaryColor = '#3b82de';
                    $step2img = 'assets/images/pathaopay_' . ($appType === 'merchant' ? 'merchant' : 'personal') . '.png';
                    $step2app = 'পাঠাও পে';
                    $step2appEn = 'Pathao Pay';
                    $cartBg = '#eff6ff';
                    $cartColor = '#3b82de';
                    $g_logo = rtrim(pp_site_address(), '/') . '/pp-content/pp-modules/pp-gateways/pathaopay-personal/assets/logo.svg?v='.(file_exists(__DIR__.'/../pp-modules/pp-gateways/pathaopay-personal/assets/logo.svg') ? filemtime(__DIR__.'/../pp-modules/pp-gateways/pathaopay-personal/assets/logo.svg') : time());
                    $pathaoBrandedHeader = true;
                }
                
                $amount = money_round($data['transaction']['local_net_amount'], 2).' '.$data['transaction']['local_currency'];
                $charge = money_round($data['transaction']['processing_fee'], 2);
                $invoice = $data['transaction']['ref'];
                $personalNumber = $data['options']['mobile_number'] ?? '';
                $mobileLength = (strpos(strtolower($slug), 'rocket') !== false) ? 12 : 11;
                
                $bmGatewayInfoForCheckout = [
                    'sender_key' => (strpos(strtolower($slug), 'bkash') !== false) ? 'bkash' : '',
                    'sender_type' => ($appType === 'merchant') ? 'Merchant' : ucfirst($appType),
                ];
                $verification_method = function_exists('pp_bkash_merchant_effective_verify_method')
                    ? pp_bkash_merchant_effective_verify_method($bmGatewayInfoForCheckout, $options)
                    : ((!empty($options['verification_method']) && $options['verification_method'] !== '--') ? $options['verification_method'] : 'number_amount');

                $bmPayableAmount = (float)($data['transaction']['local_net_amount'] ?? 0);
                if ($verification_method === 'auto_amount' && function_exists('pp_resolve_bkash_merchant_unique_amount')) {
                    $bmPayableAmount = pp_resolve_bkash_merchant_unique_amount(
                        $data['transaction'] ?? [],
                        (string)($data['gateway']['gateway_id'] ?? ''),
                        $bmGatewayInfoForCheckout,
                        $options,
                        $bmPayableAmount
                    );
                    $amount = money_round($bmPayableAmount, 2).' '.$data['transaction']['local_currency'];
                    $bmAmtClean = (floor($bmPayableAmount) == $bmPayableAmount) ? number_format($bmPayableAmount, 0, '.', '') : number_format($bmPayableAmount, 2, '.', '');
                    $step3text = 'কপি করা ' . $numberTextBn . ' নম্বর পেস্ট করুন এবং ঠিক <strong>৳' . $bmAmtClean . '</strong> ' . $step2action . ' করুন।';
                }

                $cartIconSVG = $bkashBrandedHeader
                    ? '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="3 4.5 19.5 17" fill="none"><polygon points="4.6,9.2 17.4,9.2 15.8,15.8 6.8,15.8" fill="#f4e4d1"/><path d="M21 6.5h-2.8l-2.3 9.3H6.7L4.4 9.2h11.3" stroke="#9c6114" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/><circle cx="8.6" cy="19.1" r="1.25" fill="#9c6114"/><circle cx="14.9" cy="19.1" r="1.25" fill="#9c6114"/></svg>'
                    : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l2.1 9.2a2 2 0 0 0 1.9 1.4h9.2a2 2 0 0 0 1.9-1.4L22 6H7"></path><path d="M9 20a1 1 0 1 0 0 -2 1 1 0 0 0 0 2z"></path><path d="M20 20a1 1 0 1 0 0 -2 1 1 0 0 0 0 2z"></path></svg>';
                
                $shopName = htmlspecialchars($data['brand']['name']);
                if (empty($shopName) || strtolower($shopName) === 'default') {
                    $shopName = isset($data['site_name']) ? htmlspecialchars($data['site_name']) : 'Profess0r Shop';
                }
                
                echo '
                <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
                <style>
                /* ===== GLOBAL PAGE WRAPPER ===== */
                html, body {
                    margin: 0;
                    padding: 0;
                    min-height: 100vh;
                    background: var(--pp-dark-raised, #9e9e9e) !important;
                    font-family: "Anek Bangla", "Inter", sans-serif;
                    -webkit-font-smoothing: antialiased;
                }
                .zini-page-wrapper {
                    min-height: 100vh;
                    min-height: 100dvh;
                    background: var(--pp-dark-raised, #9e9e9e);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 24px 16px;
                    box-sizing: border-box;
                }
                @media (max-width: 520px) {
                    .zini-page-wrapper {
                        padding: 18px 14px;
                        align-items: center;
                    }
                }

                /* ===== CARD ===== */
                .zini-gateway-card {
                    background: var(--pp-dark-surface, #fff);
                    border-radius: 5px;
                    overflow: hidden;
                    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.14);
                    width: 100%;
                    max-width: 580px;
                    font-family: "Anek Bangla", "Inter", sans-serif;
                    display: flex;
                    flex-direction: column;
                }
                @media (max-width: 520px) {
                    .zini-gateway-card {
                        border-radius: 5px;
                    }
                }

                /* ===== CARD TOP (Header + Merchant) — never scrolls ===== */
                .zini-card-top {
                    flex-shrink: 0;
                }

                /* ===== STEP CONTAINERS ===== */
                #zini-step1, #zini-step2, #zini-step-success {
                    display: flex;
                    flex-direction: column;
                    flex: 1;
                }

                /* ===== PINK BODY — scrollable area ===== */
                .zini-pink-body {
                    background-color: '.$primaryColor.';
                    color: '.$textColor.';
                    position: relative;
                    padding: 24px 20px 28px;
                    flex: 1;
                }
                .zini-pink-body::-webkit-scrollbar { width: 4px; }
                .zini-pink-body::-webkit-scrollbar-thumb { background: var(--pp-dark-soft, rgba(255,255,255,0.35)); border-radius: 4px; }

                /* Step 1 pink body centered layout */
                .zini-step1-body {
                    text-align: center;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    padding: 108px 34px 108px;
                    min-height: 260px;
                }
                .zini-step1-terms {
                    margin-top: 16px;
                    font-size: 14px;
                    line-height: 1.4;
                    font-weight: 500;
                    word-wrap: break-word;
                }
                .zini-step1-terms a {
                    text-decoration: underline;
                    text-underline-offset: 2px;
                }
                @media (max-width: 520px) {
                    .zini-step1-body {
                        padding: 46px 18px 46px;
                    }
                }

                /* ===== WHITE FOOTER — always visible, never scrolls ===== */
                .zini-white-footer {
                    background: var(--pp-dark-surface, #fff);
                    padding: 14px 18px 16px;
                    flex-shrink: 0;
                    border-top: none;
                }

                /* ===== HEADER ===== */
                .zini-white-header {
                    padding: 14px 20px 10px;
                    background: var(--pp-dark-surface, #fff);
                }
                .zini-gateway-logo { text-align: center; }
                .zini-gateway-logo img { height: 54px; object-fit: contain; }

                /* ===== MERCHANT SECTION ===== */
                .zini-hr { display: block; width: 100%; height: 1px; background: var(--pp-dark-raised, #f0f0f0); }
                .zini-merchant-section {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 10px;
                    padding: 14px 18px 16px;
                    background: var(--pp-dark-surface, #fff);
                }
                .zini-shop-block { display: flex; align-items: center; gap: 11px; min-width: 0; flex: 1; }
                .zini-shop-icon { width: 42px; height: 42px; border-radius: 50%; background: '.$cartBg.'; color: '.$cartColor.'; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
                .zini-shop-name { font-size: 16px; font-weight: 600; color: var(--pp-dark-ink, #333333); line-height: 1.25; }
                .zini-shop-inv { font-size: 12px; color: var(--pp-dark-muted, #6c6c6c); display: flex; align-items: center; gap: 5px; margin-top: 3px; }
                .zini-shop-inv span { display: inline-block; vertical-align: middle; max-width: none; }
                .zini-inv-text { display: inline-block; vertical-align: middle; white-space: normal; word-break: break-all; max-width: none; }
                .zini-total-amount { font-size: 24px; font-weight: 500; color: var(--pp-dark-ink, #263844); white-space: nowrap; font-family: "Inter", "Anek Bangla", sans-serif !important; flex-shrink: 0; }

                /* Desktop Sizes for Logo & Merchant Section */
                @media (min-width: 521px) {
                    .zini-gateway-logo img { height: 74px; }
                    .zini-merchant-section { padding: 15px 32px 16px; }
                    .zini-white-footer { padding: 18px 34px 20px; }
                    .zini-shop-icon { width: 52px; height: 52px; }
                    .zini-shop-icon svg { width: 32px; height: 32px; }
                    .zini-shop-name { font-size: 18px; }
                    .zini-shop-inv { font-size: 13.5px; margin-top: 4px; }
                    .zini-shop-inv span { max-width: none; }
                    .zini-total-amount { font-size: 30px; }
                    .zini-inv-text { max-width: none; white-space: nowrap; }
                }

                /* ===== NUMBER BOX ===== */
                .zini-number-box { border: 1.5px solid rgba(255,255,255,0.4); background: rgba(0,0,0,0.12); border-radius: 10px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
                .zini-number-box .title { font-size: 10px; text-transform: uppercase; margin-bottom: 4px; opacity: 0.85; letter-spacing: 1px; }
                .zini-number-box .number { font-size: 26px; font-weight: 700; letter-spacing: -0.5px; line-height: 1; }
                .zini-copy-btn { background: var(--pp-dark-soft, rgba(255,255,255,0.2)); padding: 10px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s; border: none; }
                .zini-copy-btn:hover { background: var(--pp-dark-soft, rgba(255,255,255,0.35)); }

                /* ===== STEPS ===== */
                .zini-steps { margin-bottom: 16px; }
                .zini-step { display: flex; gap: 10px; margin-bottom: 14px; align-items: flex-start; }
                .zini-step .circle { width: 24px; height: 24px; border-radius: 50%; background: var(--pp-dark-surface, #fff); color: '.$primaryColor.'; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0; margin-top: 1px; }
                .zini-step .text { font-size: 15.5px; font-weight: 500; line-height: 1.45; flex-grow: 1; font-family: "Anek Bangla", sans-serif; letter-spacing: -0.2px; }
                .zini-step img { width: 80%; max-width: 280px; object-fit: contain; margin: 10px auto 0; display: block; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); transform: translateX(-17px); }

                /* ===== WAITING / TIMER ===== */
                .zini-waiting { text-align: center; margin-top: 18px; margin-bottom: 10px; }
                .zini-waiting-text { display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 14.5px; font-weight: 500; margin-bottom: 8px; color: #fff; font-family: "Anek Bangla", sans-serif; }
                .zini-session { font-size: 13.5px; font-weight: 600; color: rgba(255,255,255,0.95); letter-spacing: 0.2px; }

                /* ===== BUTTONS ===== */
                .zini-form-actions { display: flex; gap: 11px; }
                .zini-form-btn { flex: 1; height: 52px; border: none; font-weight: 500; font-size: 16px; border-radius: 4px; cursor: pointer; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 6px; font-family: "Anek Bangla", "Inter", sans-serif; letter-spacing: 0.2px; }
                .zini-cancel-btn { background: var(--pp-dark-soft, #f7f7f7); color: var(--pp-dark-muted, #333333); border: 1px solid var(--pp-dark-line, #e0e0e0); }
                .zini-cancel-btn:hover { background: var(--pp-dark-raised, #ededed); color: var(--pp-dark-ink, #1e293b); }
                .zini-verify-btn { background: var(--pp-dark-raised, #dedede); color: var(--pp-dark-muted, #8f8f8f); pointer-events: none; transition: opacity 0.2s ease, background 0.2s ease, box-shadow 0.2s ease; }
.zini-verify-btn:disabled { opacity: 0.48; cursor: not-allowed; pointer-events: none; }
                .zini-verify-btn.active-btn { background: '.$primaryColor.'; color: '.$textColor.'; pointer-events: auto; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
                .zini-verify-btn.active-btn:hover { opacity: 0.92; }

                /* ===== STEP 1 INPUT ===== */
                .zini-step1-title {
                    font-size: 21px;
                    font-weight: 500;
                    margin-bottom: 18px;
                    color: #ffffff;
                    font-family: "Anek Bangla", "Inter", sans-serif;
                }
                .zini-step1-input {
                    background: var(--pp-dark-surface, #fff);
                    border: none;
                    border-radius: 4px;
                    padding: 0 16px;
                    width: 100%;
                    max-width: 100%;
                    height: 54px;
                    text-align: center;
                    font-size: 20px;
                    font-weight: 500;
                    color: var(--pp-dark-ink, #1f2937);
                    margin: 0;
                    display: block;
                    outline: none;
                    font-family: "Anek Bangla", "Inter", sans-serif;
                    letter-spacing: 0.6px;
                    box-shadow: none;
                    transition: box-shadow 0.15s ease;
                    box-sizing: border-box;
                }
                .zini-step1-input:hover,
                .zini-step1-input:focus {
                    box-shadow: 0 0 0 3.5px rgba(255, 255, 255, 0.35);
                }
                .zini-step1-input::placeholder { color: var(--pp-dark-muted, #8e8e8e); letter-spacing: normal; font-weight: 400; font-size: 20px; }
                .zini-step1-terms {
                    font-size: 16px;
                    color: #ffffff;
                    font-weight: 500;
                    font-family: "Anek Bangla", "Inter", sans-serif;
                }
                .zini-step1-terms a { color: #fff; text-decoration: underline; font-weight: 600; }

                /* ===== MISC ===== */
                .zini-form input {
                    width: 100%;
                    height: 48px;
                    padding: 0 16px;
                    border: 1.5px solid var(--pp-dark-line, #e2e8f0);
                    background: var(--pp-dark-surface, #ffffff);
                    color: var(--pp-dark-ink, #0f172a);
                    border-radius: 12px;
                    outline: none;
                    text-align: center;
                    font-size: 15.5px;
                    margin-bottom: 14px;
                    font-family: "Inter", "Roboto", sans-serif !important;
                    font-weight: 600;
                    letter-spacing: 1px;
                    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
                    transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
                    box-sizing: border-box;
                }
                .zini-form input::placeholder {
                    color: var(--pp-dark-muted, #94a3b8);
                    font-weight: 500;
                    letter-spacing: 0.25px;
                    font-size: 14.5px;
                }
                .zini-form input:hover {
                    border-color: '.$primaryColor.'70;
                }
                .zini-form input:focus {
                    border-color: '.$primaryColor.';
                    background: var(--pp-dark-surface, #ffffff);
                    box-shadow: 0 0 0 3.5px '.$primaryColor.'22;
                }
                .zini-footer-contact { text-align: center; margin-top: 8px; font-size: 13px; color: '.$primaryColor.'; font-weight: 500; display: flex; justify-content: center; align-items: center; gap: 6px; }
                .zini-footer-copyright { text-align: center; margin-top: 2px; margin-bottom: 0; font-size: 11px; color: #aaa; }
                .d-none { display: none !important; }

                /* ===== SUCCESS TOAST ===== */
                #zini-success-toast {
                    position: fixed;
                    top: 20px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: #e6f4ea;
                    color: #1e8e3e;
                    padding: 12px 20px;
                    border-radius: 8px;
                    font-weight: 500;
                    font-size: 14px;
                    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    opacity: 0;
                    transition: opacity 0.3s ease-in-out;
                    white-space: nowrap;
                }
                #zini-success-toast.show { opacity: 1; }

                /* ===== RESPONSIVE TWEAKS ===== */
                @media (max-width: 480px) {
                    .zini-white-header { padding: 14px 16px 10px; }
                    .zini-gateway-logo img { height: 60px; }
                    .zini-merchant-section { padding: 12px 16px 12px; }
                    .zini-shop-name { font-size: 15px; }
                    .zini-shop-inv { font-size: 11px; }
                    .zini-shop-inv span { max-width: none; }
                    .zini-total-amount { font-size: 25px; }
                    .zini-shop-icon { width: 38px; height: 38px; }
                    .zini-pink-body { padding: 20px 16px 22px; }
                    .zini-step1-body { padding: 48px 16px 50px; }
                    .zini-step1-title { font-size: 17px; }
                    .zini-step1-input { height: 50px; font-size: 18px; }
                    .zini-step1-input::placeholder { font-size: 17px; }
                    .zini-step1-terms { font-size: 13.5px; margin-top: 12px; }
                    .zini-number-box .number { font-size: 22px; }
                    .zini-form-btn { height: 46px; font-size: 14.5px; }
                }
                </style>
                <div class="zini-page-wrapper">
                    <div class="zini-gateway-card">
                        <div class="zini-card-top">
                    ';
                
                if ($nagadBrandedHeader) {
                    $netAmount = (floor((float)money_round($data['transaction']['local_net_amount'], 2)) == (float)money_round($data['transaction']['local_net_amount'], 2)) ? number_format((float)money_round($data['transaction']['local_net_amount'], 2), 0, '.', '') : money_round($data['transaction']['local_net_amount'], 2);
                    $rawAmt = money_round($data['transaction']['local_net_amount'], 0);
                    $currency = $data['transaction']['local_currency'];
                    $charge   = money_round($data['transaction']['processing_fee'], 2);
                    $invoiceShort = strlen($invoice) > 26 ? substr($invoice, 0, 26) . '...' : $invoice;
                    
                    
                    echo '
                    <style>
                    /* Nagad Whole Card Styling */
                    .zini-gateway-card {
                        background: radial-gradient(circle at center, #ff1d23 0%, #d1171e 25%, #b31619 52%, #961A02 78%, #801800 100%) !important;
                        border: none !important;
                        color: #ffffff !important;
                        max-width: 400px !important;
                        margin: 0 auto !important;
                    }
                    /* Make body and footer transparent */
                    .zini-pink-body, .zini-white-footer {
                        background: transparent !important;
                        border: none !important;
                        box-shadow: none !important;
                    }
                    /* Top section resets */
                    .zini-card-top {
                        padding: 20px 28px 10px !important;
                        position: relative;
                        overflow: hidden;
                        text-align: center;
                        background: transparent !important;
                    }
                    /* Typography and Element Colors */
                    .zini-step1-title, .zini-number-box .title, .zini-steps .text, .zini-waiting-text, .zini-session {
                        color: #ffffff !important;
                    }
                    .zini-step1-terms {
                        color: rgba(255,255,255,0.8) !important;
                    }
                    .zini-step1-terms a {
                        color: #ffffff !important;
                        text-decoration: none !important;
                        font-weight: 600;
                    }
                    /* Input Fields */
                    .zini-step1-input, #default-trxid-input, #trxid-input {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        color: #ab171c !important;
                        border: none !important;
                        border-radius: 4px !important;
                        text-align: center;
                        font-weight: 600;
                        height: 44px;
                        width: 100% !important;
                        box-sizing: border-box !important;
                    }
                    /* Number Box */
                    .zini-number-box {
                        background: var(--pp-dark-soft, rgba(255,255,255,0.1)) !important;
                        border: 1px solid var(--pp-dark-line, rgba(255,255,255,0.2)) !important;
                    }
                    .zini-number-box .number {
                        color: #ffffff !important;
                    }
                    .zini-number-box .zini-copy-btn {
                        background: #ed1c24 !important;
                        border: 2px solid var(--pp-dark-line, rgba(255,255,255,0.3)) !important;
                        color: #ffffff !important;
                    }
                    /* Steps Circles */
                    .zini-steps .circle {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        color: #ed1c24 !important;
                    }
                    /* Restore exact original Nagad layout, background, sizing & spacing */
                    html, body {
                        background: var(--pp-dark-raised, #e8e8e8) !important;
                    }
                    .zini-page-wrapper {
                        background: var(--pp-dark-raised, #eef0f4) !important;
                    }
                    .zini-gateway-card {
                        border-radius: 5px !important;
                        border: 7px solid #1e1e1e !important;
                        box-shadow: 0 14px 40px rgba(15, 23, 42, 0.14) !important;
                    }
                    .zini-step1-body {
                        padding: 64px 26px 46px !important;
                        min-height: 160px !important;
                    }
                    .zini-step1-title {
                        color: #CCCCCC !important;
                        font-size: 18.5px !important;
                        font-weight: 700 !important;
                        margin-bottom: 14px !important;
                    }
                    .zini-step1-input {
                        font-size: 17px !important;
                        font-weight: 600 !important;
                        height: 44px !important;
                        border-radius: 4px !important;
                        margin: 0 0 14px 0 !important;
                        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12) !important;
                    }
                    .zini-step1-input::placeholder {
                        font-size: 15.5px !important;
                        font-weight: 500 !important;
                        color: #9ca3af !important;
                    }
                    .zini-step1-terms {
                        font-size: 14px !important;
                        font-weight: 400 !important;
                        color: #cccccc !important;
                        line-height: 1.45 !important;
                        margin-top: 16px !important;
                    }
                    .zini-step1-terms a {
                        color: #e5e5e5 !important;
                        font-weight: 700 !important;
                        text-decoration: none !important;
                    }
                    .nagad-box-inputs {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 4px;
                        width: 100%;
                        margin: 4px 0 4px;
                    }
                    .nagad-digit-box {
                        flex: 1 1 0;
                        min-width: 0;
                        max-width: 27px;
                        height: 36px;
                        background: #ffffff !important;
                        color: #ab171c !important;
                        border: none !important;
                        border-radius: 4px !important;
                        text-align: center !important;
                        font-size: 16px !important;
                        font-weight: 700 !important;
                        padding: 0 !important;
                        outline: none !important;
                        box-shadow: 0 2px 6px rgba(0,0,0,0.16);
                        font-family: "Inter", sans-serif !important;
                        caret-color: #ab171c;
                    }
                    .nagad-digit-box:focus {
                        box-shadow: 0 0 0 2px rgba(255,255,255,0.65);
                    }
                    .nagad-digit-dash {
                        color: #cccccc;
                        font-weight: 700;
                        font-size: 16px;
                        line-height: 1;
                        flex-shrink: 0;
                        user-select: none;
                        padding: 0 1px;
                    }
                    .nagad-lang-switch {
                        position: absolute;
                        top: 0;
                        right: 0;
                        display: inline-flex;
                        border: 1.5px solid #ffffff;
                        border-radius: 5px;
                        overflow: hidden;
                        z-index: 10;
                    }
                    .nagad-lang-btn {
                        border: none;
                        background: #8f0c0e;
                        color: #ffffff;
                        font-size: 11px;
                        font-weight: 700;
                        padding: 3px 8px;
                        cursor: pointer;
                        line-height: 1.2;
                        font-family: "Anek Bangla", "Inter", sans-serif;
                        transition: background 0.15s ease;
                    }
                    .nagad-lang-btn + .nagad-lang-btn {
                        border-left: 1.5px solid #ffffff;
                    }
                    .nagad-lang-btn.active {
                        background: #ea3c23;
                    }
                    .zini-white-footer {
                        padding: 10px 22px 26px !important;
                    }
                    .zini-form-actions {
                        justify-content: center !important;
                        gap: 48px !important;
                    }
                    .zini-pink-body:not(.zini-step1-body) {
                        padding: 14px 22px 8px !important;
                    }
                    .zini-pink-body:not(.zini-step1-body) .zini-steps {
                        margin-bottom: 0 !important;
                    }
                    .zini-pink-body:not(.zini-step1-body) .zini-step:last-child {
                        margin-bottom: 0 !important;
                    }
                    #default-trxid-input,
                    #trxid-input {
                        height: 46px !important;
                        border-radius: 6px !important;
                        font-size: 15px !important;
                        margin-bottom: 14px !important;
                        box-shadow: 0 3px 10px rgba(0,0,0,0.14) !important;
                    }
                    #zini-step2 .zini-form-actions,
                    .payment-form-submit .zini-form-actions {
                        gap: 10px !important;
                    }
                    #zini-step2 .zini-form-btn,
                    .payment-form-submit .zini-form-btn {
                        flex: 1.32 1 0 !important;
                        min-width: 0 !important;
                        padding: 0 14px !important;
                        height: 44px !important;
                        font-size: 14px !important;
                        border-radius: 6px !important;
                        white-space: nowrap !important;
                    }
                    #zini-step2 .zini-cancel-btn,
                    .payment-form-submit .zini-cancel-btn {
                        flex: 0.68 1 0 !important;
                        min-width: 0 !important;
                        padding: 0 14px !important;
                        background: rgba(255, 255, 255, 0.1) !important;
                        color: #ffffff !important;
                        border: 1.5px solid rgba(255, 255, 255, 0.55) !important;
                    }
                    #default-verify-btn:disabled {
                        opacity: 0.7 !important;
                    }
                    /* Buttons */
                    .zini-form-btn {
                        flex: 0 1 auto !important;
                        min-width: 118px !important;
                        padding: 0 22px !important;
                        height: 38px !important;
                        font-size: 15.5px !important;
                        font-weight: 700 !important;
                        letter-spacing: 0.2px !important;
                        border-radius: 5px !important;
                    }
                    @media (max-width: 520px) {
                        .zini-gateway-card { border-radius: 5px !important; }
                        .zini-step1-body { padding: 36px 20px 34px !important; }
                    }
                    @media (max-width: 480px) {
                        .zini-step1-body { padding: 42px 16px 36px !important; }
                        .zini-step1-title { font-size: 17px !important; }
                        .zini-step1-terms { font-size: 13.5px !important; margin-top: 10px !important; }
                        .zini-form-actions { gap: 36px !important; }
                        .zini-form-btn { min-width: 110px !important; padding: 0 18px !important; height: 38px !important; font-size: 15px !important; }
                        #zini-step2 .zini-form-actions,
                        .payment-form-submit .zini-form-actions { gap: 10px !important; }
                        #zini-step2 .zini-form-btn,
                        .payment-form-submit .zini-form-btn { font-size: 13px !important; padding: 0 12px !important; height: 42px !important; }
                        #zini-step2 .zini-cancel-btn,
                        .payment-form-submit .zini-cancel-btn { font-size: 13.5px !important; padding: 0 12px !important; }
                    }
                    .zini-form-btn.zini-cancel-btn {
                        background: #ffffff !important;
                        color: #ab171c !important;
                        border: none !important;
                        opacity: 1 !important;
                    }
                    .zini-form-btn.zini-verify-btn, #step1-confirm-btn {
                        background: #ffffff !important;
                        color: #ab171c !important;
                        border: none !important;
                        opacity: 1 !important;
                        transition: opacity 0.2s ease, transform 0.15s ease !important;
                    }
                    .zini-form-btn.zini-verify-btn:disabled, #default-verify-btn:disabled, #main-submit-btn:disabled {
                        opacity: 0.45 !important;
                        cursor: not-allowed !important;
                        pointer-events: none !important;
                    }
                    </style>
                    ';

                    echo '
                    <!-- Nagad Branded Header Content -->
                    <div style="position: relative; text-align: center; margin-top: 4px;">
                        <div class="nagad-lang-switch" id="nagad-lang-switch">
                            <button type="button" class="nagad-lang-btn" data-lang="bn">বাং</button>
                            <button type="button" class="nagad-lang-btn active" data-lang="en">Eng</button>
                        </div>
                        <!-- Subtle bg orbs -->
                        <div style="position:absolute;top:-50px;right:-40px;width:160px;height:160px;border-radius:50%;background:var(--pp-dark-soft, rgba(255,255,255,0.05));pointer-events:none;"></div>
                        <div style="position:absolute;bottom:-30px;left:-40px;width:130px;height:130px;border-radius:50%;background:var(--pp-dark-soft, rgba(255,255,255,0.04));pointer-events:none;"></div>

                        <!-- Cart icon (nagad_cart) -->
                        <div style="margin-bottom: 10px; position: relative; display: inline-block; margin-top: 6px;">
                            <img src="'.rtrim(pp_site_address(), '/').'/assets/images/nagad_cart.png" alt="cart"
                                 style="width: 78px; height: 78px; object-fit: contain; filter: brightness(0) invert(1) opacity(0.9);">
                        </div>

                        <!-- Shop Name -->
                        <div style="font-size: 18px; font-weight: 700; color: #ffffff; font-family: \'Inter\', \'Anek Bangla\', sans-serif; letter-spacing: -0.2px; margin-bottom: 14px; line-height: 1.2;">
                            '.$shopName.'
                        </div>

                        <!-- Invoice Row -->
                        <div style="font-size: 12px; color: rgba(255,255,255,0.7); font-family: \'Inter\', \'Anek Bangla\', sans-serif; margin-bottom: 14px; font-weight: 400; word-break: break-all;">
                            <span id="nagad-lbl-inv">Invoice No:</span> <span style="font-weight: 600; color: rgba(255,255,255,0.9);">'.htmlspecialchars($invoice, ENT_QUOTES).'</span>
                        </div>

                        <!-- Amount Box -->
                        <div style="background: var(--pp-dark-soft, rgba(255,255,255,0.08)); border: 1px solid var(--pp-dark-line, rgba(255,255,255,0.7)); border-radius: 7px; padding: 10px 12px; margin-bottom: 0px; box-shadow: 0 6px 16px rgba(0,0,0,0.08); position: relative;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                <div>
                                    <div id="nagad-lbl-amount" style="font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(255,255,255,0.6); margin-bottom: 4px; font-family: \'Inter\', \'Anek Bangla\', sans-serif; font-weight: 600; text-align: left;">TOTAL AMOUNT:</div>
                                    <div style="font-size: 24px; font-weight: 700; color: #ffffff; font-family: \'Inter\', sans-serif; letter-spacing: -0.5px; line-height: 1; text-align: left;">
                                        '.$currency.' '.$netAmount.'
                                    </div>
                                </div>
                                <button onclick="pp_copy(\''.$rawAmt.'\')" type="button"
                                    style="width: 34px; height: 34px; border-radius: 4px; background: var(--pp-dark-soft, rgba(255,255,255,0.1)); border: 1px solid var(--pp-dark-line, rgba(255,255,255,0.16)); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: 0.2s; padding:0;"
                                    onmouseover="this.style.background=\'rgba(255,255,255,0.2)\';" onmouseout="this.style.background=\'rgba(255,255,255,0.1)\';">
                                    <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="15px" width="15px" style="color: #ffffff;" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Charge row -->
                        <div style="font-size: 13.5px; color: rgba(255,255,255,0.75); font-family: \'Inter\', \'Anek Bangla\', sans-serif; margin-top: 10px; text-align: left; font-weight: 400;">
                            <span id="nagad-lbl-charge">Charge:</span> &nbsp;'.$currency.' '.$charge.'
                        </div>
                    </div>
                    <script data-cfasync="false">
                    document.addEventListener("DOMContentLoaded", function() {
                        const langBtns = Array.from(document.querySelectorAll("#nagad-lang-switch .nagad-lang-btn"));
                        if (!langBtns.length) return;
                        const applyNagadLang = (code) => {
                            langBtns.forEach(b => b.classList.toggle("active", b.dataset.lang === code));
                            const isBn = code === "bn";
                            const invEl = document.getElementById("nagad-lbl-inv");
                            const amtEl = document.getElementById("nagad-lbl-amount");
                            const chgEl = document.getElementById("nagad-lbl-charge");
                            const titleEl = document.querySelector("#zini-step1 .zini-step1-title");
                            const termsEl = document.querySelector("#zini-step1 .zini-step1-terms");
                            const procBtn = document.getElementById("step1-confirm-btn");
                            const verifyBtn = document.getElementById("default-verify-btn");
                            const mainSubmitBtn = document.getElementById("main-submit-btn");
                            const defTrxInput = document.getElementById("default-trxid-input");
                            const trxInput = document.getElementById("trxid-input");
                            if (invEl) invEl.textContent = isBn ? "চালান নং:" : "Invoice No:";
                            if (amtEl) amtEl.textContent = isBn ? "সর্বমোট পরিমাণ:" : "TOTAL AMOUNT:";
                            if (chgEl) chgEl.textContent = isBn ? "চার্জ:" : "Charge:";
                            if (titleEl) titleEl.textContent = isBn ? "আপনার নগদ পার্সোনাল নম্বর" : "Your Nagad Personal Number";
                            if (termsEl) termsEl.innerHTML = isBn ? "\"এগিয়ে যান\" ক্লিক/ট্যাপ করার মাধ্যমে আপনি<br>আমাদের <a href=\"#\">শর্তাবলীতে</a> সম্মতি দিচ্ছেন।" : "By clicking/tapping \"Proceed\" you are agreeing<br>to our <a href=\"#\">Terms and Conditions</a>";
                            document.querySelectorAll(".zini-cancel-btn").forEach(btn => {
                                btn.textContent = isBn ? "বাতিল" : "Close";
                            });
                            if (procBtn) procBtn.textContent = isBn ? "এগিয়ে যান" : "Proceed";
                            if (verifyBtn) verifyBtn.textContent = isBn ? "ভেরিফাই করুন" : "Verify";
                            if (mainSubmitBtn) mainSubmitBtn.textContent = isBn ? "পেমেন্ট করেছি - চেক করুন" : "I\x27ve Paid - Check Status";
                            if (defTrxInput) defTrxInput.placeholder = isBn ? "TrxID লিখুন" : "Enter TrxID";
                            if (trxInput) trxInput.placeholder = isBn ? "TrxID লিখুন" : "Enter TrxID";
                        };
                        langBtns.forEach(b => b.addEventListener("click", () => applyNagadLang(b.dataset.lang)));
                    });
                    </script>
                    ';
                } elseif ($upayBrandedHeader) {
                    $currency = $data['transaction']['local_currency'];
                    $netAmount = (floor((float)money_round($data['transaction']['local_net_amount'], 2)) == (float)money_round($data['transaction']['local_net_amount'], 2)) ? number_format((float)money_round($data['transaction']['local_net_amount'], 2), 0, '.', '') : money_round($data['transaction']['local_net_amount'], 2);
                    
                    echo '
                    <style>
                    /* ===== UPAY PAGE BACKGROUND ===== */
                    body, .zini-page-wrapper {
                        background: var(--pp-dark-page, linear-gradient(180deg, #fefbd8 0%, #fbeb7a 100%)) !important;
                        min-height: 100vh;
                    }
                    /* ===== UPAY CARD ===== */
                    .zini-gateway-card {
                        background: var(--pp-dark-amber-bg, #FFD302) !important;
                        border: 1.5px solid rgba(2, 76, 161, 0.35) !important;
                        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08) !important;
                        color: var(--pp-dark-ink, #111827) !important;
                        max-width: 400px !important;
                        margin: 0 auto !important;
                        border-radius: 22px !important;
                        overflow: hidden !important;
                    }
                    /* ===== CARD TOP (Yellow section with logo) ===== */
                    .zini-card-top {
                        background: var(--pp-dark-amber-bg, #FFD302) !important;
                        padding: 20px 24px 14px !important;
                        text-align: center !important;
                        position: relative !important;
                    }
                    /* ===== CARD BODY (transparent on yellow) ===== */
                    .zini-pink-body {
                        background: transparent !important;
                        border: none !important;
                        box-shadow: none !important;
                        color: #33475F !important;
                        padding-top: 6px !important;
                    }
                    /* ===== COPY BUTTON (solid blue) ===== */
                    .zini-copy-btn {
                        background: #024ca1 !important;
                        color: #ffffff !important;
                    }
                    .zini-copy-btn:hover {
                        background: #2951a8 !important;
                    }
                    /* ===== QR BUTTON (solid blue) ===== */
                    button[onclick="showQrModal()"] {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        border: 1px solid #024ca1 !important;
                        color: #024ca1 !important;
                    }
                    button[onclick="showQrModal()"]:hover {
                        background: var(--pp-dark-soft, #f1f5f9) !important;
                    }
                    /* ===== WAITING & TRXBOX (dark text for yellow bg) ===== */
                    .zini-waiting-text { color: #33475F !important; }
                    .zini-session { color: #33475F !important; font-weight: 700 !important; }
                    #trxid-fallback-btn { background: rgba(51,71,95,0.15) !important; color: #33475F !important; font-weight: 700 !important; }
                    #trxid-fallback-btn:hover { background: rgba(51,71,95,0.25) !important; }
                    #trxid-input { color: #33475F !important; font-weight: 700 !important; }
                    /* ===== TWO-TONE FOOTER (Grey button band + White 16268 strip) ===== */
                    .zini-white-footer {
                        background: var(--pp-dark-raised, #e5e7eb) !important;
                        border-radius: 0 0 22px 22px !important;
                        padding: 18px 24px 0 !important;
                        box-shadow: none !important;
                        border: none !important;
                    }
                    .upay-helpline-bar {
                        margin: 18px -24px 0;
                        padding: 10px 16px;
                        background: var(--pp-dark-surface, #ffffff);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 7px;
                        color: #024ca1;
                        font-weight: 800;
                        font-size: 15px;
                        font-family: "Inter", sans-serif;
                    }
                    .upay-phone-badge {
                        width: 20px;
                        height: 20px;
                        border-radius: 5px;
                        background: #024ca1;
                        color: #ffffff;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                    }
                    /* ===== INPUT FIELD ===== */
                    .zini-step1-input, #default-trxid-input, #trxid-input {
                        background: var(--pp-dark-raised, #e8e8e8) !important;
                        color: var(--pp-dark-ink, #111827) !important;
                        border: none !important;
                        border-radius: 50px !important;
                        text-align: center !important;
                        font-weight: 700 !important;
                        font-size: 16px !important;
                        height: 46px !important;
                        width: 100% !important;
                        box-sizing: border-box !important;
                        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08) !important;
                        outline: none !important;
                    }
                    .zini-step1-input::placeholder { color: #6b7280 !important; font-weight: 800 !important; font-size: 16px !important; letter-spacing: 0.4px !important; }
                    /* ===== TITLE ===== */
                    .zini-step1-title {
                        color: #6C6C6C !important;
                        font-weight: 700 !important;
                        font-size: 16px !important;
                        margin-bottom: 10px !important;
                        text-align: center !important;
                    }
                    /* ===== TERMS ===== */
                    .zini-step1-terms {
                        color: #4A4048E0 !important;
                        font-weight: 600 !important;
                        font-size: 15px !important;
                        line-height: 1.45 !important;
                        text-align: center !important;
                        margin-top: 16px !important;
                    }
                    .zini-step1-terms a { color: #4A4048E0 !important; font-weight: 800 !important; text-decoration: underline !important; }
                    /* ===== BUTTONS ===== */
                    #zini-step1 .zini-form-actions {
                        display: flex !important;
                        justify-content: center !important;
                        gap: 44px !important;
                        padding: 0 !important;
                    }
                    #zini-step2 .zini-form-actions,
                    .payment-form-submit .zini-form-actions {
                        display: flex !important;
                        gap: 12px !important;
                        padding: 0 !important;
                    }
                    #zini-step1 .zini-form-btn {
                        flex: 0 0 auto !important;
                        min-width: 114px !important;
                        padding: 0 22px !important;
                        height: 42px !important;
                        border-radius: 7px !important;
                        font-size: 15.5px !important;
                        font-weight: 700 !important;
                    }
                    #zini-step2 .zini-form-btn,
                    .payment-form-submit .zini-form-btn {
                        flex: 1 1 0 !important;
                        height: 42px !important;
                        border-radius: 7px !important;
                        font-size: 14px !important;
                        font-weight: 700 !important;
                    }
                    .zini-form-btn.zini-cancel-btn {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        color: #024ca1 !important;
                        border: 1.5px solid #024ca1 !important;
                        opacity: 1 !important;
                    }
                    /* Confirm btn - INACTIVE (grey by default) */
                    .zini-form-btn.zini-verify-btn, #step1-confirm-btn {
                        background: #8e949c !important;
                        color: #ffffff !important;
                        border: none !important;
                        opacity: 0.55 !important;
                        cursor: not-allowed !important;
                        transition: opacity 0.2s ease, background 0.25s ease, box-shadow 0.25s ease !important;
                    }
                    /* Confirm btn - ACTIVE (blue when valid) */
                    #step1-confirm-btn.active-btn, .zini-verify-btn.active-btn, #main-submit-btn.active-btn {
                        background: #024ca1 !important;
                        color: #ffffff !important;
                        opacity: 1 !important;
                        cursor: pointer !important;
                        box-shadow: 0 4px 12px rgba(2, 76, 161, 0.35) !important;
                    }
                    #step1-confirm-btn.active-btn:hover, .zini-verify-btn.active-btn:hover, #main-submit-btn.active-btn:hover {
                        background: #023b80 !important;
                    }
                    /* ===== BOLD FONTS (like Zinipay) ===== */
                    .zini-step1-body *, .zini-pink-body * {
                        font-family: "Anek Bangla", "Inter", sans-serif !important;
                    }
                    /* ===== HIDE UNNEEDED ===== */
                    .zini-hr { display: none !important; }
                    .zini-step1-body { padding: 12px 24px 20px !important; min-height: 0 !important; }
                    /* ===== INPUT BOLD ===== */
                    #sender_mobile_input {
                        font-weight: 700 !important;
                        font-size: 17px !important;
                        letter-spacing: 0.8px !important;
                        color: var(--pp-dark-ink, #111827) !important;
                    }
                    /* ===== UPAY STEP CIRCLE & SUCCESS SCREEN CONTRAST ===== */
                    .zini-step .circle {
                        background: #024ca1 !important;
                        color: #ffffff !important;
                    }
                    #zini-step-success,
                    #zini-step-success h2,
                    #zini-step-success p,
                    #zini-step-success div {
                        color: var(--pp-dark-ink, #1e293b) !important;
                    }
                    #zini-step-success svg {
                        stroke: #024ca1 !important;
                    }
                    </style>

                    <!-- ===== UPAY LOGO SECTION ===== -->
                    <div style="text-align: center; padding: 6px 0 0; position: relative; overflow: hidden;">

                        <!-- Simple SVG Logo -->
                        <div style="margin: 0 auto; display: flex; justify-content: center; align-items: center; width: 100%; max-width: 350px;">
                            <img src="'.rtrim(pp_site_address(), '/').'/assets/images/upay_logo.svg" alt="Upay" style="width: 100%; height: auto; object-fit: contain; display: block; border-radius: 20px;">
                        </div>

                        <!-- Info Box (Grey card) -->
                        <div style="background: var(--pp-dark-raised, #ededed); border-radius: 16px; padding: 18px 18px; margin-top: 14px; text-align: center; position: relative; z-index: 5;">
                            <div style="font-size: 16px; font-weight: 800; color: var(--pp-dark-ink, #111827); font-family: \'Inter\', sans-serif; text-transform: uppercase; letter-spacing: 0.3px;">
                                '.$shopName.'
                            </div>
                            <div style="font-size: 14px; font-weight: 500; color: var(--pp-dark-ink, #374151); margin-top: 6px; font-family: \'Inter\', sans-serif;">
                                Invoice Number:
                            </div>
                            <div style="font-size: 14.5px; font-weight: 800; color: var(--pp-dark-ink, #111827); margin-top: 2px; font-family: \'Inter\', sans-serif; word-break: break-all;">
                                '.htmlspecialchars($invoice, ENT_QUOTES).'
                            </div>
                            <div style="font-size: 16px; font-weight: 500; color: var(--pp-dark-ink, #111827); margin-top: 6px; font-family: \'Inter\', sans-serif;">
                                Amount: <strong style="font-weight: 800;">'.htmlspecialchars($currency, ENT_QUOTES).' '.$netAmount.'</strong>
                            </div>
                        </div>
                    </div>
                    ';
                } elseif ($pathaoBrandedHeader) {
                    $pathaoAmt = number_format((float) money_round($data['transaction']['local_net_amount'], 2), 2, '.', '');
                    $hasQr = !empty($data['options']['qr_code']);
                    echo '
                    <style>
                    html, body, .zini-page-wrapper {
                        background: var(--pp-dark-page, #333333) !important;
                    }
                    .zini-gateway-card {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        max-width: 500px !important;
                        border-radius: 12px !important;
                        box-shadow: 0 20px 54px rgba(0, 0, 0, 0.36) !important;
                        border: 1px solid var(--pp-dark-line, rgba(255, 255, 255, 0.08)) !important;
                    }
                    .zini-card-top {
                        background: var(--pp-dark-surface, #ffffff) !important;
                    }
                    .pathao-header {
                        text-align: center;
                        padding: 22px 24px 16px;
                        border-bottom: 1px solid var(--pp-dark-line, #f1f5f9);
                    }
                    .pathao-header img {
                        height: 40px;
                        object-fit: contain;
                        display: inline-block;
                    }
                    .pathao-merchant {
                        padding: 16px 22px 14px;
                        text-align: center;
                    }
                    .pathao-shop-row {
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        gap: 10px;
                        max-width: 100%;
                    }
                    .pathao-shop-badge {
                        width: 34px;
                        height: 34px;
                        border-radius: 8px;
                        background: var(--pp-dark-soft, #eff6ff);
                        color: #3b82de;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        flex-shrink: 0;
                    }
                    .pathao-shop-meta {
                        text-align: left;
                        min-width: 0;
                    }
                    .pathao-shop-name {
                        font-size: 14.5px;
                        font-weight: 600;
                        color: var(--pp-dark-ink, #1e293b);
                        line-height: 1.25;
                    }
                    .pathao-inv-row {
                        display: flex;
                        align-items: center;
                        gap: 5px;
                        font-size: 12px;
                        color: var(--pp-dark-muted, #64748b);
                        margin-top: 2px;
                        word-break: break-all;
                    }
                    .pathao-amount-box {
                        margin: 14px 26px 18px;
                        padding: 16px 20px;
                        background: var(--pp-dark-soft, #f4f7fc);
                        border-radius: 10px;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        gap: 12px;
                    }
                    .pathao-amount-val {
                        font-size: 28px;
                        font-weight: 700;
                        color: var(--pp-dark-ink, #0f172a);
                        font-family: "Inter", sans-serif;
                        letter-spacing: -0.02em;
                    }
                    .pathao-qr-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        padding: 7px 12px;
                        background: var(--pp-dark-surface, #ffffff);
                        border: 1px solid var(--pp-dark-line, #e2e8f0);
                        border-radius: 8px;
                        font-size: 12.5px;
                        font-weight: 600;
                        color: var(--pp-dark-muted, #475569);
                        cursor: pointer;
                        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
                    }
                    .pathao-divider {
                        height: 1px;
                        background: var(--pp-dark-line, #eef2f6);
                        margin: 0;
                    }
                    /* Step 1 clean white body */
                    #zini-step1 .zini-pink-body {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        color: var(--pp-dark-ink, #1e293b) !important;
                        padding: 26px 28px 20px !important;
                        min-height: 0 !important;
                    }
                    #zini-step1 .zini-step1-title {
                        color: var(--pp-dark-ink, #1e293b) !important;
                        font-size: 16px !important;
                        font-weight: 600 !important;
                        margin-bottom: 14px !important;
                    }
                    #zini-step1 .zini-step1-input {
                        background: var(--pp-dark-surface, #ffffff) !important;
                        color: var(--pp-dark-ink, #0f172a) !important;
                        border: 1.25px solid var(--pp-dark-line-strong, #cbd5e1) !important;
                        border-radius: 8px !important;
                        height: 50px !important;
                        text-align: left !important;
                        padding: 0 16px !important;
                        font-size: 16px !important;
                        font-weight: 500 !important;
                        box-shadow: none !important;
                    }
                    #zini-step1 .zini-step1-input:focus {
                        border-color: #3b82de !important;
                        box-shadow: 0 0 0 3px rgba(59, 130, 222, 0.16) !important;
                    }
                    #zini-step1 .zini-step1-input::placeholder {
                        color: #94a3b8 !important;
                        font-size: 16px !important;
                        font-weight: 400 !important;
                    }
                    #zini-step1 .zini-step1-terms {
                        display: none !important;
                    }
                    .zini-white-footer {
                        padding: 10px 28px 24px !important;
                        background: var(--pp-dark-surface, #ffffff) !important;
                    }
                    .zini-form-actions {
                        gap: 14px !important;
                    }
                    .zini-form-btn {
                        height: 54px !important;
                        border-radius: 999px !important;
                        font-size: 17px !important;
                        font-weight: 700 !important;
                    }
                    .zini-cancel-btn {
                        background: var(--pp-dark-soft, #e5e7eb) !important;
                        color: var(--pp-dark-ink, #1e293b) !important;
                        border: none !important;
                    }
                    .zini-cancel-btn:hover {
                        background: var(--pp-dark-raised, #d1d5db) !important;
                    }
                    .zini-verify-btn, #step1-confirm-btn {
                        background: #8bb3e8 !important;
                        color: #ffffff !important;
                        border: none !important;
                        opacity: 0.55 !important;
                        transition: opacity 0.2s ease, background 0.2s ease, box-shadow 0.2s ease !important;
                    }
                    .zini-verify-btn.active-btn, #step1-confirm-btn.active-btn {
                        background: #3b82de !important;
                        color: #ffffff !important;
                        opacity: 1 !important;
                        box-shadow: 0 4px 12px rgba(59, 130, 222, 0.3) !important;
                    }
                    .pathao-footer-meta {
                        text-align: center;
                        margin-top: 16px;
                        font-size: 13.5px;
                        color: var(--pp-dark-muted, #64748b);
                        line-height: 1.7;
                    }
                    .pathao-footer-meta a {
                        color: var(--pp-dark-ink, #334155);
                        text-decoration: underline;
                    }
                    .pathao-footer-hotline {
                        color: #3b82de;
                        font-weight: 700;
                        text-decoration: none;
                    }
                    </style>

                    <div class="pathao-header">
                        <img src="'.$g_logo.'" alt="Pathao Pay">
                    </div>
                    <div class="pathao-merchant">
                        <div class="pathao-shop-row">
                            <span class="pathao-shop-badge">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l2.1 9.2a2 2 0 0 0 1.9 1.4h9.2a2 2 0 0 0 1.9-1.4L22 6H7"/><circle cx="9" cy="19" r="1"/><circle cx="20" cy="19" r="1"/></svg>
                            </span>
                            <div class="pathao-shop-meta">
                                <div class="pathao-shop-name">'.$shopName.'</div>
                                <div class="pathao-inv-row">
                                    <span>Invoice: '.htmlspecialchars($invoice, ENT_QUOTES).'</span>
                                    <span style="cursor:pointer; color:#3b82de; display:inline-flex; align-items:center;" onclick="pp_copy(\''.htmlspecialchars($invoice, ENT_QUOTES).'\', \'Invoice Copied!\', this)" title="Copy Invoice">
                                        <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="12px" width="12px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="pathao-amount-box">
                        <div class="pathao-amount-val"><span style="font-size:0.8em; font-weight:600; margin-right:3px;">৳</span>'.$pathaoAmt.'</div>
                        <div style="display:inline-flex; align-items:center; gap:8px;">
                            '.($hasQr ? '
                            <button type="button" class="pathao-qr-pill" onclick="showQrModal()">
                                <span>Pay with</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h6"/></svg>
                            </button>
                            ' : '').'
                            <button type="button" onclick="pp_copy(\''.((floor((float)$pathaoAmt) == (float)$pathaoAmt) ? number_format((float)$pathaoAmt, 0, '.', '') : $pathaoAmt).'\', \'Amount Copied!\', this)" title="Copy Amount" style="width:36px; height:36px; border-radius:8px; background:var(--pp-dark-surface, #ffffff); border:1px solid var(--pp-dark-line, #dbe4f3); color:#3b82de; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0; box-shadow:0 2px 6px rgba(15,23,42,0.05); transition:0.15s; padding:0;">
                                <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="15px" width="15px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                            </button>
                        </div>
                    </div>
                    <div class="pathao-divider"></div>
                    ';
                } else {
                    echo '
                    <div class="zini-white-header">
                        <div class="zini-gateway-logo">
                            <img src="'.$g_logo.'" alt="Gateway Logo">
                        </div>
                    </div>
                    <span class="zini-hr"></span>
                    <div class="zini-merchant-section">
                        <div class="zini-shop-block">
                            <div class="zini-shop-icon">
                                '.$cartIconSVG.'
                            </div>
                            <div>
                                <div class="zini-shop-name">'.$shopName.'</div>
                                <div class="zini-shop-inv" style="display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; min-width: 0;">
                                    <span style="display: flex; align-items: center; gap: 4px; min-width: 0; flex: 1;">
                                        <span style="white-space: nowrap; flex-shrink: 0;">Inv No:</span>
                                        <span class="zini-inv-text">'.$invoice.'</span>
                                    </span>
                                    <span style="cursor:pointer; color:'.$primaryColor.'; flex-shrink: 0; display: inline-flex; align-items: center; transform: translateY(-1.5px);" onclick="pp_copy(\''.$invoice.'\', \'Invoice Copied!\', this)">
                                        <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="11px" width="11px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                    </span>
                                </div>
                            </div>
                        </div>
                        ';
                        $bmHeaderAmtVal = (isset($verification_method) && $verification_method === 'auto_amount' && isset($bmPayableAmount))
                            ? (float)$bmPayableAmount
                            : (float)money_round($data['transaction']['local_net_amount'], 2);
                        echo '<div class="zini-total-amount" style="font-family: \'Inter\', sans-serif !important; font-weight: 500 !important;">
                            <span style="margin-right: 3px; font-weight: 500 !important; font-size: 0.88em !important;">৳</span>'.(floor($bmHeaderAmtVal) == $bmHeaderAmtVal ? number_format($bmHeaderAmtVal, 0, '.', '') : money_round($bmHeaderAmtVal, 2)).'
                        </div>
                    </div>
                    ';
                }
                
                echo '
                    </div>
                    
                    ';


                if ($verification_method === 'number_amount' || $verification_method === 'auto_amount') {
                    
                    echo '
                    <div id="zini-step1">
                        <div class="zini-pink-body zini-step1-body">
                            '.($upayBrandedHeader ? '
                            <div class="zini-step1-title">Enter Your upay Personal Number</div>
                            ' : ($pathaoBrandedHeader ? '
                            <div class="zini-step1-title">Enter your Pathao Pay mobile number</div>
                            ' : '
                            <div class="zini-step1-title">Your '.$step2appEn.' Personal Number</div>
                            ')).'
                            '.($nagadBrandedHeader ? '
                            <input type="hidden" id="sender_mobile_input" value="">
                            <div class="nagad-box-inputs" id="nagad-digit-group" aria-label="Nagad Mobile Number">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="0" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="1" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="2" autocomplete="off">
                                <span class="nagad-digit-dash">-</span>
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="3" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="4" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="5" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="6" autocomplete="off">
                                <span class="nagad-digit-dash">-</span>
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="7" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="8" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="9" autocomplete="off">
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="nagad-digit-box" data-idx="10" autocomplete="off">
                            </div>
                            <script data-cfasync="false">
                            (function(){
                                const boxes = Array.from(document.querySelectorAll("#nagad-digit-group .nagad-digit-box"));
                                const hidden = document.getElementById("sender_mobile_input");
                                if (!boxes.length || !hidden) return;
                                const sync = () => {
                                    hidden.value = boxes.map(b => b.value).join("");
                                    hidden.dispatchEvent(new Event("input", { bubbles: true }));
                                };
                                const fillFrom = (startIdx, raw) => {
                                    let digits = (raw || "").replace(/\D/g, "");
                                    if (digits.length >= 13 && digits.startsWith("880")) digits = digits.slice(2);
                                    for (let i = 0; i < digits.length && (startIdx + i) < boxes.length; i++) {
                                        boxes[startIdx + i].value = digits[i];
                                    }
                                    const nextIdx = Math.min(startIdx + digits.length, boxes.length - 1);
                                    boxes[nextIdx].focus();
                                    sync();
                                };
                                boxes.forEach((box, idx) => {
                                    box.addEventListener("input", (e) => {
                                        const v = box.value.replace(/\D/g, "");
                                        if (v.length > 1) { fillFrom(idx, v); return; }
                                        box.value = v;
                                        if (v && idx < boxes.length - 1) boxes[idx + 1].focus();
                                        sync();
                                    });
                                    box.addEventListener("keydown", (e) => {
                                        if (e.key === "Backspace") {
                                            if (!box.value && idx > 0) {
                                                boxes[idx - 1].value = "";
                                                boxes[idx - 1].focus();
                                                sync();
                                                e.preventDefault();
                                            }
                                        } else if (e.key === "ArrowLeft" && idx > 0) {
                                            boxes[idx - 1].focus();
                                            e.preventDefault();
                                        } else if (e.key === "ArrowRight" && idx < boxes.length - 1) {
                                            boxes[idx + 1].focus();
                                            e.preventDefault();
                                        } else if (e.key === "Enter") {
                                            const btn = document.getElementById("step1-confirm-btn");
                                            if (btn) btn.click();
                                        }
                                    });
                                    box.addEventListener("paste", (e) => {
                                        const text = (e.clipboardData || window.clipboardData).getData("text");
                                        if (text) { e.preventDefault(); fillFrom(0, text); }
                                    });
                                    box.addEventListener("focus", () => box.select());
                                });
                            })();
                            </script>
                            ' : '
                            <input type="text" id="sender_mobile_input" class="zini-step1-input" placeholder="'.($pathaoBrandedHeader ? '01XXXXXXXXX' : ($mobileLength === 12 ? 'e.g 01XXXXXXXXXX' : 'e.g 01XXXXXXXXX')).'" autocomplete="off">
                            ').'
                            '.($upayBrandedHeader ? '
                            <div class="zini-step1-terms">By clicking on <strong style="font-weight:800;">Confirm</strong>, you are<br>agreeing to the <a href="#">terms & conditions</a></div>
                            ' : ($nagadBrandedHeader ? '
                            <div class="zini-step1-terms">By clicking/tapping "Proceed" you are agreeing<br>to our <a href="#">Terms and Conditions</a></div>
                            ' : '
                            <div class="zini-step1-terms">Confirm and proceed, <a href="#">terms & conditions</a></div>
                            ')).'
                        </div>
                        <div class="zini-white-footer">
                            <div class="zini-form-actions">
                                <button class="zini-form-btn zini-cancel-btn" type="button" onclick="showCancelModal(true)">'.(($nagadBrandedHeader || $upayBrandedHeader) ? 'Close' : 'Cancel').'</button>
                                <button class="zini-form-btn zini-verify-btn" type="button" id="step1-confirm-btn">'.($nagadBrandedHeader ? 'Proceed' : ($pathaoBrandedHeader ? 'Continue' : 'Confirm')).'</button>
                            </div>
                            '.($pathaoBrandedHeader ? '
                            <div class="pathao-footer-meta">
                                By continuing, you agree to our <a href="#">Terms &amp; Conditions</a> and <a href="#">Privacy Policy</a><br>
                                Support hotline <span class="pathao-footer-hotline">09610003036</span>
                            </div>
                            ' : '').'
                            '.($nagadBrandedHeader ? '
                            <div style="text-align:center; margin-top: 32px;">
                                <img src="'.rtrim(pp_site_address(), '/').'/assets/images/nagad.png?v='.(file_exists(__DIR__.'/../../../assets/images/nagad.png') ? filemtime(__DIR__.'/../../../assets/images/nagad.png') : time()).'" alt="নগদ" style="width: 132px; height: auto; object-fit: contain; opacity: 0.95; filter: brightness(0) invert(1);">
                            </div>
                            ' : '').'
                            '.($upayBrandedHeader ? '
                            <div class="upay-helpline-bar">
                                <span class="upay-phone-badge"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg></span>
                                16268
                            </div>
                            ' : '').'
                        </div>
                    </div>

                    <div id="zini-step2" class="d-none">
                        <div class="zini-pink-body">
                            <div class="zini-number-box">
                                <div>
                                    <div class="title">'.strtoupper($appTypeDisplay).' NUMBER</div>
                                    <div class="number">'.$personalNumber.'</div>
                                </div>
                                <div class="zini-copy-btn" onclick="pp_copy(\''.$personalNumber.'\', \''.$appTypeDisplay.' Number Copied!\')">
                                    <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="18px" width="18px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                                </div>
                            </div>
                            
                            '.(!empty($data['options']['qr_code']) ? '
                            <div style="margin-bottom: 18px;">
                                <button onclick="showQrModal()" type="button" style="width: 100%; background: rgba(255,255,255,0.16); border: 1.5px solid rgba(255,255,255,0.38); color: #ffffff; padding: 10px 14px; border-radius: 10px; cursor: pointer; font-family: \'Inter\', \'Anek Bangla\', sans-serif; display: flex; align-items: center; justify-content: space-between; gap: 10px; transition: all 0.2s ease; box-sizing: border-box;" onmouseover="this.style.background=\'rgba(255,255,255,0.24)\';" onmouseout="this.style.background=\'rgba(255,255,255,0.16)\';">
                                    <span style="display: inline-flex; align-items: center; gap: 10px;">
                                        <span style="width: 32px; height: 32px; border-radius: 8px; background: #ffffff; color: '.$primaryColor.'; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h6"/></svg>
                                        </span>
                                        <span style="text-align: left; line-height: 1.2;">
                                            <span style="display: block; font-size: 14px; font-weight: 700;">Scan QR Code</span>
                                            <span style="display: block; font-size: 11.5px; opacity: 0.85; font-weight: 400;">Pay faster using '.$step2appEn.' app</span>
                                        </span>
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.85; flex-shrink: 0;"><path d="M9 18l6-6-6-6"/></svg>
                                </button>
                            </div>
                            ' : '').'
                            
                            <div class="zini-steps">
                                <div class="zini-step">
                                    <div class="circle">1</div>
                                    <div class="text">উপরের '.$numberTextBn.' নম্বরটি কপি করুন</div>
                                </div>
                                <div class="zini-step">
                                    <div class="circle">2</div>
                                    <div class="text">'.$step2app.' অ্যাপ এ যান তারপর \''.$step2action.'\' নির্বাচন করুন
                                        '.($step2img ? '<img src="'.rtrim(pp_site_address(), '/').'/'.$step2img.'?v='.(file_exists(__DIR__.'/../../../'.$step2img) ? filemtime(__DIR__.'/../../../'.$step2img) : time()).'" alt="Demo">' : '').'
                                    </div>
                                </div>
                                <div class="zini-step">
                                    <div class="circle">3</div>
                                    <div class="text">'.$step3text.'</div>
                                </div>
                            </div>
                            
                            <div class="zini-waiting">
                                <div class="zini-waiting-text" id="waiting-text-container">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    Waiting for payment...
                                </div>
                                <div class="zini-session">
                                    Session expires in <span id="countdown">'.sprintf('%02d:00', max(1, min(1440, (int)($data['options']['payment_window'] ?? 15)))).'</span>
                                    <span id="trxid-fallback-btn" class="d-none" style="margin-left:10px; cursor:pointer; background:var(--pp-dark-soft, rgba(255,255,255,0.2)); padding:4px 8px; border-radius:4px; transition:0.2s;">Add Transaction ID</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="zini-white-footer">
                            <form id="auto-verify-form" class="payment-form-submit zini-form" method="POST" enctype="multipart/form-data" style="margin:0; padding:0; background:transparent; border-radius:0;">
                                <input type="hidden" name="action-v2" id="action-v2-field" value="transaction-verify-auto">
                                <input type="hidden" name="gateway-id" value="'.$data['gateway']['gateway_id'].'">
                                <input type="hidden" name="transaction-id" value="'.$data['transaction']['ref'].'">
                                <input type="hidden" name="mobile_number" id="hidden_mobile_number" value="">
                                
                                <div id="trxid-input-container" class="d-none">
                                    <input type="text" name="trxid" id="trxid-input" placeholder="Enter TrxID" autocomplete="off">
                                </div>

                                <div class="zini-form-actions">
                                    <button class="zini-form-btn zini-cancel-btn" type="button" onclick="showCancelModal(true)">'.(($nagadBrandedHeader || $upayBrandedHeader) ? 'Close' : 'Cancel').'</button>
                                    <button class="zini-form-btn zini-verify-btn active-btn" type="submit" id="main-submit-btn">I\'ve Paid - Check Status</button>
                                </div>
                            </form>
                            '.($nagadBrandedHeader ? '
                            <div style="text-align:center; margin-top: 32px;">
                                <img src="'.rtrim(pp_site_address(), '/').'/assets/images/nagad.png?v='.(file_exists(__DIR__.'/../../../assets/images/nagad.png') ? filemtime(__DIR__.'/../../../assets/images/nagad.png') : time()).'" alt="নগদ" style="width: 132px; height: auto; object-fit: contain; opacity: 0.95; filter: brightness(0) invert(1);">
                            </div>
                            ' : '').'
                            '.($upayBrandedHeader ? '
                            <div class="upay-helpline-bar">
                                <span class="upay-phone-badge"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg></span>
                                16268
                            </div>
                            ' : '').'
                        </div>
                    </div>
                    ';
                } else {
                    
                    echo '
                    <div id="zini-step-default">
                    <div class="zini-pink-body">
                        <div class="zini-number-box">
                            <div>
                                <div class="title">'.strtoupper($appTypeDisplay).' NUMBER</div>
                                <div class="number">'.$personalNumber.'</div>
                            </div>
                            <div class="zini-copy-btn" onclick="pp_copy(\''.$personalNumber.'\', \''.$appTypeDisplay.' Number Copied!\')">
                                <svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="18px" width="18px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>
                            </div>
                        </div>
                        
                        '.(!empty($data['options']['qr_code']) ? '
                        <div style="margin-bottom: 18px;">
                            <button onclick="showQrModal()" type="button" style="width: 100%; background: rgba(255,255,255,0.16); border: 1.5px solid rgba(255,255,255,0.38); color: #ffffff; padding: 10px 14px; border-radius: 10px; cursor: pointer; font-family: \'Inter\', \'Anek Bangla\', sans-serif; display: flex; align-items: center; justify-content: space-between; gap: 10px; transition: all 0.2s ease; box-sizing: border-box;" onmouseover="this.style.background=\'rgba(255,255,255,0.24)\';" onmouseout="this.style.background=\'rgba(255,255,255,0.16)\';">
                                <span style="display: inline-flex; align-items: center; gap: 10px;">
                                    <span style="width: 32px; height: 32px; border-radius: 8px; background: #ffffff; color: '.$primaryColor.'; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3h-3"/><path d="M14 20h6"/></svg>
                                    </span>
                                    <span style="text-align: left; line-height: 1.2;">
                                        <span style="display: block; font-size: 14px; font-weight: 700;">Scan QR Code</span>
                                        <span style="display: block; font-size: 11.5px; opacity: 0.85; font-weight: 400;">Pay faster using '.$step2appEn.' app</span>
                                    </span>
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.85; flex-shrink: 0;"><path d="M9 18l6-6-6-6"/></svg>
                            </button>
                        </div>
                        ' : '').'
                        
                        <div class="zini-steps">
                            <div class="zini-step">
                                <div class="circle">1</div>
                                <div class="text">উপরের '.$numberTextBn.' নম্বরটি কপি করুন</div>
                            </div>
                            <div class="zini-step">
                                <div class="circle">2</div>
                                <div class="text">'.$step2app.' অ্যাপ এ যান তারপর \''.$step2action.'\' নির্বাচন করুন
                                    '.($step2img ? '<img src="'.rtrim(pp_site_address(), '/').'/'.$step2img.'?v='.(file_exists(__DIR__.'/../../../'.$step2img) ? filemtime(__DIR__.'/../../../'.$step2img) : time()).'" alt="Demo">' : '').'
                                </div>
                            </div>
                            <div class="zini-step">
                                <div class="circle">3</div>
                                <div class="text">'.$step3text.'</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="zini-white-footer">
                        <form class="payment-form-submit zini-form" method="POST" enctype="multipart/form-data" style="margin:0; padding:0; background:transparent; border-radius:0;">
                            <input type="hidden" name="action-v2" value="transaction-verify">
                            <input type="hidden" name="gateway-id" value="'.$data['gateway']['gateway_id'].'">
                            <input type="hidden" name="transaction-id" value="'.$data['transaction']['ref'].'">
                            
                            <input type="text" name="trxid" id="default-trxid-input" placeholder="Enter TrxID" required autocomplete="off">
                            
                            <div class="zini-form-actions">
                                <button class="zini-form-btn zini-cancel-btn" type="button" onclick="showCancelModal(true)">'.(($nagadBrandedHeader || $upayBrandedHeader) ? 'Close' : 'Cancel').'</button>
                                <button class="zini-form-btn zini-verify-btn" type="submit" id="default-verify-btn" disabled>Verify</button>
                            </div>
                        </form>
                        '.($nagadBrandedHeader ? '
                        <div style="text-align:center; margin-top: 26px;">
                            <img src="'.rtrim(pp_site_address(), '/').'/assets/images/nagad.png?v='.(file_exists(__DIR__.'/../../../assets/images/nagad.png') ? filemtime(__DIR__.'/../../../assets/images/nagad.png') : time()).'" alt="নগদ" style="width: 132px; height: auto; object-fit: contain; opacity: 0.95; filter: brightness(0) invert(1);">
                        </div>
                        ' : '').'
                        '.($upayBrandedHeader ? '
                        <div class="upay-helpline-bar">
                            <span class="upay-phone-badge"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg></span>
                            16268
                        </div>
                        ' : '').'
                    </div>
                    </div>
                    ';
                }

                
                echo '
                <style>
                    @keyframes ziniPopIn {
                        0% { transform: scale(0.5); opacity: 0; }
                        70% { transform: scale(1.1); opacity: 1; }
                        100% { transform: scale(1); opacity: 1; }
                    }
                    @keyframes pulseRing {
                        0% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.7); }
                        70% { box-shadow: 0 0 0 20px rgba(255, 255, 255, 0); }
                        100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0); }
                    }
                </style>
                <div id="zini-step-success" class="d-none">
                    <div class="zini-pink-body" style="text-align: center; padding-top: 40px; padding-bottom: 40px; min-height: 480px; display: flex; flex-direction: column; justify-content: center;">
                        <div style="background: var(--pp-dark-surface, #fff); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; animation: ziniPopIn 0.5s ease-out forwards, pulseRing 2s infinite 0.5s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="'.$primaryColor.'" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                        </div>
                        <h2 style="color: #fff; font-weight: 700; margin-bottom: 10px; font-size: 26px;">Payment Successful</h2>
                        <p style="color: rgba(255,255,255,0.95); font-size: 15px; margin-bottom: 30px;">Your payment of <strong>৳'.money_round($data['transaction']['local_net_amount'], 2).'</strong> has been confirmed.</p>
                        
                        <div style="background: var(--pp-dark-hover, rgba(0,0,0,0.1)); border-radius: 8px; padding: 25px 20px; margin-bottom: 30px;">
                            <div style="color: #fff; font-size: 14px; margin-bottom: 15px;">Redirecting to merchant website in</div>
                            <div id="success-timer-val" style="color: #fff; font-size: 36px; font-weight: 700; margin-bottom: 15px;">8</div>
                            <div style="color: rgba(255,255,255,0.7); font-size: 12px; letter-spacing: 2px;">SECONDS</div>
                        </div>
                        
                        <div style="color: rgba(255,255,255,0.8); font-size: 14px; margin-bottom: 20px;">Please do not close this page.</div>
                        <a href="javascript:void(0)" onclick="downloadReceiptImage()" style="display: inline-block; padding: 12px 24px; background: var(--pp-dark-soft, rgba(255,255,255,0.2)); color: #fff; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 14px; transition: 0.3s; margin: 0 auto; border: 1px solid var(--pp-dark-line, rgba(255,255,255,0.3));">Download Receipt</a>
                    </div>
                </div>
                <style>
                    .pp-legal-backdrop{position:fixed;inset:0;z-index:2147483000;background:rgba(15,23,42,.62);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);display:none;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}
                    .pp-legal-backdrop.open{display:flex;animation:ppLegalFade .2s ease-out}
                    @keyframes ppLegalFade{from{opacity:0}to{opacity:1}}
                    @keyframes ppLegalPop{from{opacity:0;transform:translateY(12px) scale(.96)}to{opacity:1;transform:translateY(0) scale(1)}}
                    .pp-legal-dialog{width:100%;max-width:420px;max-height:88vh;max-height:88dvh;display:flex;flex-direction:column;background:var(--pp-dark-card,#ffffff);color:var(--pp-dark-ink,#0f172a);border:1px solid var(--pp-dark-line,rgba(15,23,42,.08));border-radius:20px;box-shadow:0 28px 60px rgba(15,23,42,.32);overflow:hidden;font-family:\'Inter\',\'Anek Bangla\',sans-serif;text-align:left;animation:ppLegalPop .24s cubic-bezier(.22,1,.36,1)}
                    .pp-legal-head{position:relative;display:flex;align-items:center;gap:12px;padding:16px 18px 14px;flex-shrink:0;background:linear-gradient(135deg,'.$primaryColor.',color-mix(in srgb, '.$primaryColor.' 72%, #0f172a));color:#ffffff}
                    .pp-legal-ico{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.28);display:flex;align-items:center;justify-content:center;flex-shrink:0}
                    .pp-legal-head-text{flex:1;min-width:0}
                    .pp-legal-title{margin:0;font-size:15.5px;font-weight:700;letter-spacing:-.01em;color:#ffffff}
                    .pp-legal-sub{margin:2px 0 0;font-size:12px;color:rgba(255,255,255,.86);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                    .pp-legal-close{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.22);width:32px;height:32px;border-radius:10px;font-size:19px;line-height:1;color:#ffffff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:background .15s ease;flex-shrink:0}
                    .pp-legal-close:hover{background:rgba(255,255,255,.28)}
                    .pp-legal-body{padding:14px 16px;flex:1 1 auto;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;display:flex;flex-direction:column;gap:9px}
                    .pp-legal-item{display:flex;align-items:flex-start;gap:11px;padding:10px 12px;border-radius:12px;background:var(--pp-dark-soft,#f8fafc);border:1px solid var(--pp-dark-line,#e2e8f0)}
                    .pp-legal-num{width:22px;height:22px;border-radius:7px;background:color-mix(in srgb, '.$primaryColor.' 14%, transparent);color:'.$primaryColor.';font-size:11.5px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}
                    .pp-legal-item-txt{font-size:12.5px;line-height:1.5;color:var(--pp-dark-ink,#334155)}
                    .pp-legal-item-txt strong{display:block;font-size:12.5px;font-weight:700;color:var(--pp-dark-ink,#0f172a);margin-bottom:1px}
                    .pp-legal-foot{padding:12px 16px 14px;flex-shrink:0;border-top:1px solid var(--pp-dark-line,#eef2f7);display:flex;align-items:center;justify-content:space-between;gap:12px;background:var(--pp-dark-card,#ffffff)}
                    .pp-legal-safe{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:600;color:var(--pp-dark-muted,#64748b)}
                    .pp-legal-btn{border:none;border-radius:10px;padding:9px 20px;font-size:13px;font-weight:700;color:#fff;background:'.$primaryColor.';cursor:pointer;box-shadow:0 6px 14px color-mix(in srgb, '.$primaryColor.' 28%, transparent);transition:transform .15s ease,filter .15s ease}
                    .pp-legal-btn:hover{filter:brightness(1.06);transform:translateY(-1px)}
                </style>
                <div id="pp-legal-modal" class="pp-legal-backdrop" role="dialog" aria-modal="true" aria-labelledby="pp-legal-title">
                    <div class="pp-legal-dialog">
                        <div class="pp-legal-head">
                            <div class="pp-legal-ico" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                            </div>
                            <div class="pp-legal-head-text">
                                <h4 id="pp-legal-title" class="pp-legal-title">Terms &amp; Conditions</h4>
                                <p id="pp-legal-sub" class="pp-legal-sub"></p>
                            </div>
                            <button type="button" id="pp-legal-x" class="pp-legal-close" aria-label="Close">&times;</button>
                        </div>
                        <div id="pp-legal-body" class="pp-legal-body"></div>
                        <div class="pp-legal-foot">
                            <span class="pp-legal-safe">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span id="pp-legal-safe-txt">Protected Checkout</span>
                            </span>
                            <button type="button" id="pp-legal-ok" class="pp-legal-btn">Got it</button>
                        </div>
                    </div>
                </div>
                <script data-cfasync="false">
                document.addEventListener("DOMContentLoaded", function() {
                    const legalModal = document.getElementById("pp-legal-modal");
                    if (legalModal && legalModal.parentNode !== document.body) {
                        document.body.appendChild(legalModal);
                    }
                    const legalTitle = document.getElementById("pp-legal-title");
                    const legalSub = document.getElementById("pp-legal-sub");
                    const legalBody = document.getElementById("pp-legal-body");
                    const legalSafe = document.getElementById("pp-legal-safe-txt");
                    const legalCloseX = document.getElementById("pp-legal-x");
                    const legalCloseOk = document.getElementById("pp-legal-ok");
                    const legalBrand = '.json_encode((string)($data['brand']['name'] ?? 'Merchant')).';
                    const legalGateway = '.json_encode((string)($data['gateway']['name'] ?? 'MFS')).';
                    function closeLegalModal() {
                        if (legalModal) legalModal.classList.remove("open");
                    }
                    function openLegalModal(kind, isBangla) {
                        if (!legalModal || !legalTitle || !legalBody) return;
                        legalBody.innerHTML = "";
                        let items = [];
                        if (kind === "privacy") {
                            legalTitle.textContent = "Privacy Policy";
                            if (legalSub) legalSub.textContent = legalBrand + " • Secure Payment Data";
                            items = [
                                { t: "Purpose of Collection", d: "Your mobile number, TrxID, and reference are used solely to verify this payment." },
                                { t: "Zero Sensitive Access", d: "We never ask for or store your wallet PIN, password, or OTP." },
                                { t: "Protected Storage", d: "Records are kept encrypted for order fulfillment and merchant support." }
                            ];
                        } else if (isBangla) {
                            legalTitle.textContent = "পেমেন্ট শর্তাবলী";
                            if (legalSub) legalSub.textContent = legalBrand + " • " + legalGateway;
                            items = [
                                { t: "সঠিক নম্বর ব্যবহার করুন", d: "অটোমেটিক ভেরিফিকেশনের জন্য যে নম্বর থেকে টাকা পাঠাবেন সেটিই দিন।" },
                                { t: "সময়সীমার মধ্যে পাঠান", d: "সেশন টাইমার শেষ হওয়ার আগে নির্ধারিত টাকা একবারেই সেন্ড করুন।" },
                                { t: "নিরাপত্তা বজায় রাখুন", d: "কখনোই আপনার পিন, পাসওয়ার্ড বা ওটিপি কারও সাথে শেয়ার করবেন না।" },
                                { t: "সাপোর্ট ও রিফান্ড", d: "ভুল অ্যামাউন্ট বা কোনো সমস্যায় TrxID সহ সরাসরি মার্চেন্টের সাথে যোগাযোগ করুন।" }
                            ];
                        } else {
                            legalTitle.textContent = "Terms & Conditions";
                            if (legalSub) legalSub.textContent = legalBrand + " • " + legalGateway + " Checkout";
                            items = [
                                { t: "Use Matching Number", d: "Send money from the same wallet number you entered for instant verification." },
                                { t: "Exact Amount & Timer", d: "Complete the exact payable amount before your session countdown expires." },
                                { t: "Keep Credentials Safe", d: "Never share your wallet PIN, password, or OTP with anyone." },
                                { t: "Support & Refunds", d: "For wrong transfers or disputes, contact " + legalBrand + " with your TrxID." }
                            ];
                        }
                        items.forEach(function(item, idx) {
                            const row = document.createElement("div");
                            row.className = "pp-legal-item";
                            const num = document.createElement("span");
                            num.className = "pp-legal-num";
                            num.textContent = String(idx + 1);
                            const txt = document.createElement("div");
                            txt.className = "pp-legal-item-txt";
                            const strong = document.createElement("strong");
                            strong.textContent = item.t;
                            const desc = document.createElement("span");
                            desc.textContent = item.d;
                            txt.appendChild(strong);
                            txt.appendChild(desc);
                            row.appendChild(num);
                            row.appendChild(txt);
                            legalBody.appendChild(row);
                        });
                        if (legalSafe) legalSafe.textContent = isBangla ? "নিরাপদ চেকআউট" : "Protected Checkout";
                        if (legalCloseOk) legalCloseOk.textContent = isBangla ? "বুঝেছি" : "Got it";
                        legalModal.classList.add("open");
                    }
                    document.addEventListener("click", function(e) {
                        const link = e.target && e.target.closest ? e.target.closest(".zini-step1-terms a, .pathao-footer-meta a") : null;
                        if (!link) return;
                        e.preventDefault();
                        const label = (link.textContent || "").toLowerCase();
                        const kind = label.indexOf("privacy") !== -1 ? "privacy" : "terms";
                        const isBangla = /[\u0980-\u09FF]/.test(link.textContent || "");
                        openLegalModal(kind, isBangla);
                    });
                    if (legalCloseX) legalCloseX.addEventListener("click", closeLegalModal);
                    if (legalCloseOk) legalCloseOk.addEventListener("click", closeLegalModal);
                    if (legalModal) {
                        legalModal.addEventListener("click", function(e) {
                            if (e.target === legalModal) closeLegalModal();
                        });
                    }
                    document.addEventListener("keydown", function(e) {
                        if (e.key === "Escape" && legalModal && legalModal.classList.contains("open")) {
                            closeLegalModal();
                        }
                    });
                });
                </script>';

                if ($bkashBrandedHeader) {
                    echo '
                    <style>
                        .zini-cancel-ico { width: 48px; height: 48px; margin-bottom: 8px; }
                        .zini-cancel-msg { color: #ffffff; font-size: 20px; font-weight: 500; line-height: 1.3; font-family: \'Inter\', \'Anek Bangla\', sans-serif; }
                        @media (max-width: 576px) {
                            #zini-step-cancel .zini-step1-body { min-height: 175px; padding: 24px 18px; }
                            .zini-cancel-ico { width: 36px; height: 36px; margin-bottom: 6px; }
                            .zini-cancel-msg { font-size: 16px; line-height: 1.35; }
                        }
                    </style>
                    <div id="zini-step-cancel" class="d-none">
                        <div class="zini-pink-body zini-step1-body">
                            <svg class="zini-cancel-ico" xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="0.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 11V6a1.5 1.5 0 0 0-3 0"/>
                                <path d="M15 10V4.5a1.5 1.5 0 0 0-3 0V10"/>
                                <path d="M12 10.5V5.5a1.5 1.5 0 0 0-3 0V11"/>
                                <path d="M9 11.5V8a1.5 1.5 0 0 0-3 0v7a6.5 6.5 0 0 0 6.5 6.5h.5a6.5 6.5 0 0 0 6.5-6.5v-2.5a1.5 1.5 0 0 0-3 0V14"/>
                                <path d="M16.5 14a4 4 0 0 0-3.2 1.8"/>
                            </svg>
                            <div class="zini-cancel-msg">
                                Are you sure you want to cancel<br>this payment?
                            </div>
                        </div>
                        <div class="zini-white-footer">
                            <div class="zini-form-actions">
                                <button class="zini-form-btn" type="button" onclick="confirmBkashCancel()" style="background: var(--pp-dark-soft, #fdf2f6); color: var(--pp-dark-ink, #333333); border: 1px solid var(--pp-dark-line, #f0d7e1);">Yes</button>
                                <button class="zini-form-btn" type="button" onclick="dismissBkashCancel()" style="background: '.$primaryColor.'; color: #ffffff; border: none;">No</button>
                            </div>
                        </div>
                    </div>
                    <script data-cfasync="false">
                    document.addEventListener("DOMContentLoaded", function() {
                        const cancelStep = document.getElementById("zini-step-cancel");
                        if (!cancelStep) return;
                        const card = cancelStep.closest(".zini-gateway-card");
                        const step1El = document.getElementById("zini-step1");
                        let step1CardHeight = 0;
                        function measureStep1Height() {
                            if (card && step1El && !step1El.classList.contains("d-none") && getComputedStyle(step1El).display !== "none") {
                                const h = card.getBoundingClientRect().height;
                                if (h > 0) step1CardHeight = h;
                            }
                        }
                        measureStep1Height();
                        window.addEventListener("load", measureStep1Height);
                        let prevVisibleEls = [];
                        let bkashCancelInstant = true;

                        window.showCancelModal = function(instant) {
                            bkashCancelInstant = !!instant;
                            prevVisibleEls = [];
                            const onStep1 = !!(step1El && !step1El.classList.contains("d-none") && getComputedStyle(step1El).display !== "none");
                            const liveCardH = card ? card.getBoundingClientRect().height : 0;
                            if (card && onStep1 && liveCardH > 0) {
                                step1CardHeight = liveCardH;
                            }
                            const targetCancelH = step1CardHeight > 0 ? step1CardHeight : 0;
                            if (card) {
                                if (targetCancelH > 0) {
                                    card.style.height = targetCancelH + "px";
                                } else {
                                    card.style.removeProperty("height");
                                }
                                Array.from(card.children).forEach(function(ch) {
                                    if (ch.classList.contains("zini-card-top") || ch.id === "zini-step-cancel" || ch.id === "zini-step-success" || ch.tagName === "STYLE" || ch.tagName === "SCRIPT") return;
                                    if (!ch.classList.contains("d-none") && getComputedStyle(ch).display !== "none") {
                                        prevVisibleEls.push(ch);
                                    }
                                });
                            }
                            const cancelBody = cancelStep.querySelector(".zini-pink-body");
                            if (cancelBody) {
                                cancelBody.style.padding = "24px 32px";
                                cancelBody.style.minHeight = targetCancelH > 0 ? "0" : "356px";
                                cancelBody.style.flex = "1";
                            }
                            prevVisibleEls.forEach(function(el) { el.classList.add("d-none"); });
                            cancelStep.style.display = "flex";
                            cancelStep.style.flexDirection = "column";
                            cancelStep.style.flex = "1";
                            cancelStep.classList.remove("d-none");
                            try { window.scrollTo(0, 0); } catch (e) {}
                        };

                        window.dismissBkashCancel = function() {
                            cancelStep.classList.add("d-none");
                            cancelStep.style.removeProperty("display");
                            prevVisibleEls.forEach(function(el) { el.classList.remove("d-none"); });
                            prevVisibleEls = [];
                            if (card) card.style.removeProperty("height");
                        };

                        window.confirmBkashCancel = function() {
                            if (typeof window.processCancel === "function") {
                                if (typeof cancelIsInstant !== "undefined") cancelIsInstant = bkashCancelInstant;
                                window.processCancel();
                            } else {
                                location.replace('.json_encode(strtok((string)pp_checkout_address(), '?')).');
                            }
                        };
                    });
                    </script>';
                }
                
                if (!empty($data['options']['qr_code'])) {
                    $qrAmtSource = (isset($verification_method) && $verification_method === 'auto_amount' && isset($bmPayableAmount))
                        ? (float)$bmPayableAmount
                        : (float)money_round($data['transaction']['local_net_amount'], 2);
                    $qrNetAmt = (floor($qrAmtSource) == $qrAmtSource) ? number_format($qrAmtSource, 0, '.', '') : money_round($qrAmtSource, 2);
                    echo '
                    <style>
                        @keyframes ppQrPop { from { opacity: 0; transform: translateY(8px) scale(0.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
                    </style>
                    <div id="zini-qr-modal" onclick="if(event.target===this) closeQrModal();" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.58); z-index:10000; align-items:center; justify-content:center; padding:16px; backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px);">
                        <div style="background:var(--pp-dark-surface, #ffffff); border:1px solid var(--pp-dark-line, rgba(15,23,42,0.08)); border-radius:18px; width:100%; max-width:348px; padding:22px 20px 18px; text-align:center; position:relative; box-shadow:0 24px 60px rgba(15,23,42,0.28); font-family:\'Inter\', \'Anek Bangla\', sans-serif; animation:ppQrPop 0.18s cubic-bezier(0.16,1,0.3,1); box-sizing:border-box;">
                            <button type="button" onclick="closeQrModal()" aria-label="Close" style="position:absolute; top:14px; right:14px; width:30px; height:30px; border-radius:8px; border:none; background:var(--pp-dark-soft, #f1f5f9); color:var(--pp-dark-muted, #64748b); display:inline-flex; align-items:center; justify-content:center; cursor:pointer; transition:0.15s;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
                            </button>
                            <div style="margin-bottom:14px; padding-right:20px; text-align:left;">
                                <h3 style="margin:0; font-size:16.5px; font-weight:700; color:var(--pp-dark-ink, #0f172a); letter-spacing:-0.01em;">Scan QR Code</h3>
                                <p style="margin:3px 0 0; font-size:12.5px; color:var(--pp-dark-muted, #64748b);">Open '.$step2appEn.' app &amp; scan to pay</p>
                            </div>
                            <div style="background:#ffffff; border:1.5px solid var(--pp-dark-line, #e2e8f0); border-radius:14px; padding:14px; margin-bottom:14px; box-shadow:inset 0 1px 4px rgba(15,23,42,0.04);">
                                <img src="'.$data['options']['qr_code'].'" alt="QR Code" style="width:100%; max-width:250px; border-radius:8px; display:block; margin:0 auto;">
                            </div>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; background:var(--pp-dark-soft, #f8fafc); border:1px solid var(--pp-dark-line, #e2e8f0); border-radius:10px; padding:9px 12px; margin-bottom:14px; font-size:13px;">
                                <span style="color:var(--pp-dark-muted, #64748b); font-weight:500;">Amount: <strong style="color:var(--pp-dark-ink, #0f172a); font-weight:700;">৳'.$qrNetAmt.'</strong></span>
                                <span style="font-family:ui-monospace,monospace; font-weight:700; color:'.$primaryColor.';">'.htmlspecialchars($personalNumber, ENT_QUOTES).'</span>
                            </div>
                            <div style="display:flex; gap:10px;">
                                <a href="'.$data['options']['qr_code'].'" download="'.$step2appEn.'_QR.png" style="flex:1; height:40px; border-radius:10px; background:var(--pp-dark-soft, #f1f5f9); color:var(--pp-dark-ink, #1e293b); border:1px solid var(--pp-dark-line, #e2e8f0); font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:6px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    Save QR
                                </a>
                                <button type="button" onclick="closeQrModal()" style="flex:1; height:40px; border-radius:10px; background:'.$primaryColor.'; color:#ffffff; border:none; font-size:13px; font-weight:600; cursor:pointer;">Done</button>
                            </div>
                        </div>
                    </div>
                    ';
                }

                echo '</div></div>'; 
                
                if ($nagadBrandedHeader) {
                    echo '
                    <style>
                    .zini-nagad-footer-logo { text-align: center; padding: 14px 0 10px; }
                    .zini-nagad-footer-logo img { height: 36px; object-fit: contain; opacity: 0.85; }
                    </style>
                    ';
                }
                
                global $site_url, $path_payment_link;
                
                $real_return_url = "";
                if (isset($data["transaction"]["raw_return_url"]) && $data["transaction"]["raw_return_url"] !== "--" && !empty($data["transaction"]["raw_return_url"])) {
                    $real_return_url = $data["transaction"]["raw_return_url"];
                } elseif (isset($data["transaction"]["return_url"]) && $data["transaction"]["return_url"] !== "--" && !empty($data["transaction"]["return_url"])) {
                    $real_return_url = $data["transaction"]["return_url"];
                } elseif (isset($data["brand"]["redirect_url"]) && $data["brand"]["redirect_url"] !== "--" && !empty($data["brand"]["redirect_url"])) {
                    $real_return_url = $data["brand"]["redirect_url"];
                }
                
                $final_return_url = !empty($real_return_url) ? $real_return_url : pp_checkout_address();
                
                $check_r = rtrim($final_return_url, '/');
                $check_s = rtrim($site_url, '/');
                if(empty($real_return_url) || $check_r == $check_s) {
                    if($data['transaction']['source'] == 'payment-link') {
                        $pID = '';
                        if(!empty($data['transaction']['metadata'])) {
                            $meta = is_string($data['transaction']['metadata']) ? json_decode($data['transaction']['metadata'], true) : $data['transaction']['metadata'];
                            $pID = $meta['paymentLink_id'] ?? '';
                        }
                        if($pID) $final_return_url = $site_url.$path_payment_link.'/'.$pID;
                    } elseif($data['transaction']['source'] == 'payment-link-default') {
                        $final_return_url = $site_url.$path_payment_link.'/default/'.pp_get_default_payment_link_code($data['transaction']['brand_id']);
                    } elseif($data['transaction']['source'] == 'invoice') {
                        $final_return_url = $site_url.'invoice/'.$data['transaction']['ref'];
                    }
                }

                
                $r_slug = strtolower($slug ?? '');
                $r_logo = '';
                if (strpos($r_slug, 'bkash') !== false) $r_logo = pp_site_address() . 'assets/images/bkash.png';
                elseif (strpos($r_slug, 'nagad') !== false) $r_logo = pp_site_address() . 'assets/images/nagad.png';
                elseif (strpos($r_slug, 'rocket') !== false) $r_logo = pp_site_address() . 'assets/images/rocket.png';
                elseif (strpos($r_slug, 'upay') !== false) $r_logo = pp_site_address() . 'assets/images/upay_logo.svg';
                elseif (strpos($r_slug, 'pathao') !== false) $r_logo = pp_site_address() . 'assets/images/pathaopay.png';

                $timezone = $data['brand']['timezone'] ?? ($data['brand']['locale']['timezone'] ?? 'Asia/Dhaka');
                $rRawDate = $data['transaction']['updated_date'] ?? ($data['transaction']['created_date'] ?? '');
                $rDateStr = date('d M Y');
                $rTimeStr = date('h:i A');
                if (!empty($rRawDate) && $rRawDate !== '--') {
                    try {
                        $rDt = new DateTime($rRawDate, new DateTimeZone('UTC'));
                        $rDt->setTimezone(new DateTimeZone($timezone ?: 'Asia/Dhaka'));
                        $rDateStr = $rDt->format('d M Y');
                        $rTimeStr = $rDt->format('h:i A');
                    } catch (Exception $e) {}
                }

                $receiptData = [
                    'amount' => money_round($data['transaction']['local_net_amount'], 2),
                    'currency' => $data['transaction']['currency'] ?? 'BDT',
                    'invoice' => $invoice,
                    'trxid' => '--', 
                    'date' => $rDateStr,
                    'time' => $rTimeStr,
                    'method' => ucwords(trim(str_replace(['-', 'personal', 'merchant', 'agent'], [' ', '', '', ''], $r_slug))),
                    'method_logo' => $r_logo,
                    'sender' => $data['transaction']['customer_phone'] ?? '--',
                    'merchant' => $shopName,
                    'status' => 'Pending',
                    'fee' => '0.00'
                ];
                
                ob_start();
                include __DIR__ . '/../pp-template/receipt-template.php';
                echo ob_get_clean();
                
                echo '
                <script data-cfasync="false">
                    function showQrModal() {
                        document.getElementById("zini-qr-modal").style.display = "flex";
                    }

                    function closeQrModal() {
                        document.getElementById("zini-qr-modal").style.display = "none";
                    }

                    window.downloadReceiptImage = function() {
                        const doCapture = () => {
                            const container = document.getElementById("pp-premium-receipt-container");
                            const el = document.getElementById("pp-premium-receipt");
                            if (!el) {
                                console.error("Receipt template container missing.");
                                alert("Unable to generate your receipt right now. Please refresh and try again.");
                                return;
                            }
                            
                            const btn = document.querySelector("a[onclick=\'downloadReceiptImage()\']");
                            const originalText = btn ? btn.innerHTML : "";
                            if (btn) btn.innerHTML = "Generating...";
                            
                            container.style.opacity = "1";
                            container.style.zIndex = "9999";
                            
                            html2canvas(el, {
                                backgroundColor: null,
                                useCORS: true,
                                scale: window.devicePixelRatio || 2,
                                logging: false
                            }).then(canvas => {
                                container.style.opacity = "0";
                                container.style.zIndex = "-1";
                                if (btn) btn.innerHTML = originalText;
                                
                                let link = document.createElement("a");
                                link.download = "Profess0rPay_Receipt_'.$data['transaction']['ref'].'.png";
                                link.href = canvas.toDataURL("image/png");
                                document.body.appendChild(link);
                                link.click();
                                document.body.removeChild(link);
                            }).catch(err => {
                                container.style.opacity = "0";
                                container.style.zIndex = "-1";
                                if (btn) btn.innerHTML = originalText;
                                console.error("Receipt error:", err);
                                alert("Failed to generate receipt. Please try again.");
                            });
                        };

                        if (typeof html2canvas === "undefined") {
                            const script = document.createElement("script");
                            script.src = "https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js";
                            script.onload = doCapture;
                            script.onerror = () => alert("Failed to load receipt generator.");
                            document.head.appendChild(script);
                        } else {
                            doCapture();
                        }
                    };

                    document.addEventListener("DOMContentLoaded", function() {
                        const step1 = document.getElementById("zini-step1");
                        const step2 = document.getElementById("zini-step2");
                        // Lock only the payment-instructions step, and fit the complete card
                        // so the header and payment buttons remain visible without scrolling.
                        if (step2) {
                            const card = step2.closest(".zini-gateway-card");
                            const wrapper = step2.closest(".zini-page-wrapper");
                            if (card && wrapper) {
                                const qrModal = document.getElementById("zini-qr-modal");
                                if (qrModal && card.contains(qrModal)) document.body.appendChild(qrModal);
                                const vpMeta = document.querySelector("meta[name=viewport]");
                                if (vpMeta && vpMeta.content && vpMeta.content.indexOf("interactive-widget") === -1) {
                                    vpMeta.content = vpMeta.content + ", interactive-widget=resizes-content";
                                }
                                const lockStyle = document.createElement("style");
                                lockStyle.textContent = `
                                    html.pp-instructions-locked,
                                    html.pp-instructions-locked body {
                                        overflow: hidden !important;
                                        overscroll-behavior: none;
                                        height: 100% !important;
                                    }
                                    html.pp-instructions-locked .zini-page-wrapper {
                                        position: fixed !important;
                                        left: 0 !important;
                                        right: 0 !important;
                                        top: var(--pp-instructions-top, 0px) !important;
                                        height: var(--pp-instructions-height, 100%) !important;
                                        min-height: 0 !important;
                                        overflow: hidden !important;
                                        padding: 12px !important;
                                    }
                                    html.pp-instructions-locked .zini-gateway-card {
                                        position: absolute !important;
                                        left: 50% !important;
                                        top: 50% !important;
                                        width: calc(100% - 24px) !important;
                                        flex-shrink: 0;
                                        transform-origin: center center;
                                        transform: translate(-50%, -50%) scale(var(--pp-instructions-scale, 1));
                                    }
                                    html.pp-instructions-locked #zini-step2 .zini-pink-body {
                                        overflow: visible !important;
                                    }
                                    html.pp-instructions-locked.pp-kb-overflow .zini-page-wrapper {
                                        overflow-y: auto !important;
                                        -webkit-overflow-scrolling: touch;
                                    }
                                    html.pp-instructions-locked.pp-kb-overflow .zini-gateway-card {
                                        position: relative !important;
                                        left: auto !important;
                                        top: auto !important;
                                        width: 100% !important;
                                        margin: 0 auto !important;
                                        transform: none !important;
                                    }
                                `;
                                document.head.appendChild(lockStyle);
                                let fitFrame = 0;
                                const isShown = (el) => !!el && !el.classList.contains("d-none") && getComputedStyle(el).display !== "none";
                                const fitInstructions = () => {
                                    cancelAnimationFrame(fitFrame);
                                    fitFrame = requestAnimationFrame(() => {
                                        const cancelStepEl = document.getElementById("zini-step-cancel");
                                        const active = isShown(step1) || isShown(cancelStepEl);
                                        document.documentElement.classList.toggle("pp-instructions-locked", active);
                                        if (!active) {
                                            document.documentElement.classList.remove("pp-kb-overflow");
                                            wrapper.style.removeProperty("--pp-instructions-top");
                                            wrapper.style.removeProperty("--pp-instructions-height");
                                            card.style.removeProperty("--pp-instructions-scale");
                                            return;
                                        }
                                        const vv = window.visualViewport;
                                        const innerH = window.innerHeight || 0;
                                        const vvH = vv ? vv.height : innerH;
                                        const useVisualViewport = !!vv && (innerH - vvH >= 100);
                                        const viewportHeight = useVisualViewport ? vvH : innerH;
                                        const viewportTop = useVisualViewport ? vv.offsetTop : 0;
                                        wrapper.style.setProperty("--pp-instructions-top", viewportTop + "px");
                                        wrapper.style.setProperty("--pp-instructions-height", useVisualViewport ? (viewportHeight + "px") : "100%");
                                        const needsScrollFallback = card.offsetHeight > viewportHeight - 8;
                                        document.documentElement.classList.toggle("pp-kb-overflow", needsScrollFallback);
                                        card.style.setProperty("--pp-instructions-scale", "1");
                                    });
                                };
                                const mo = new MutationObserver(fitInstructions);
                                if (step1) mo.observe(step1, { attributes: true, attributeFilter: ["class", "style"] });
                                const cancelStepObserve = document.getElementById("zini-step-cancel");
                                if (cancelStepObserve) mo.observe(cancelStepObserve, { attributes: true, attributeFilter: ["class", "style"] });
                                mo.observe(step2, { attributes: true, attributeFilter: ["class", "style"] });
                                if (window.ResizeObserver) new ResizeObserver(fitInstructions).observe(card);
                                window.addEventListener("resize", fitInstructions);
                                window.addEventListener("pageshow", fitInstructions);
                                if (window.visualViewport) {
                                    window.visualViewport.addEventListener("resize", fitInstructions);
                                    window.visualViewport.addEventListener("scroll", fitInstructions);
                                }
                                card.addEventListener("load", fitInstructions, true);
                                if (document.fonts) document.fonts.ready.then(fitInstructions);
                                fitInstructions();
                            }
                        }

                        const step1ConfirmBtn = document.getElementById("step1-confirm-btn");
                        const senderMobileInput = document.getElementById("sender_mobile_input");
                        const hiddenMobileNumber = document.getElementById("hidden_mobile_number");
                        
                        const countdownEl = document.getElementById("countdown");
                        const trxidFallbackBtn = document.getElementById("trxid-fallback-btn");
                        const trxidInputContainer = document.getElementById("trxid-input-container");
                        const trxidInput = document.getElementById("trxid-input");
                        const actionV2Field = document.getElementById("action-v2-field");
                        const waitingTextContainer = document.getElementById("waiting-text-container");
                        const mainSubmitBtn = document.getElementById("main-submit-btn");
                        
                        let pollInterval;
                        let isPolling = false;
                        let timerInterval;

                        // Step 1 to Step 2 Transition
                        if(senderMobileInput && step1ConfirmBtn) {
                            senderMobileInput.addEventListener("input", function() {
                                let val = this.value.replace(/[^0-9]/g, "");
                                
                                // Auto-correct +8801...
                                if(val.startsWith("880") && val.length > 11) {
                                    val = val.substring(2);
                                }
                                
                                // Max length constraint
                                if(val.length > '.$mobileLength.') {
                                    val = val.substring(0, '.$mobileLength.');
                                }
                                
                                this.value = val;
                                
                                if(this.value.length === '.$mobileLength.') {
                                    step1ConfirmBtn.classList.add("active-btn");
                                } else {
                                    step1ConfirmBtn.classList.remove("active-btn");
                                }
                            });
                        }

                        const step2StateKey = "pp_mfs_step2_" + '.json_encode((string)($data['transaction']['ref'] ?? '')).' + "_" + '.json_encode((string)($data['gateway']['gateway_id'] ?? ($_GET['gateway'] ?? ''))).';

                        function enterStep2(mobile) {
                            if (senderMobileInput) senderMobileInput.value = mobile;
                            if (hiddenMobileNumber) hiddenMobileNumber.value = mobile;
                            if (step1) step1.classList.add("d-none");
                            if (step2) step2.classList.remove("d-none");
                            try { sessionStorage.setItem(step2StateKey, JSON.stringify({ mobile: mobile })); } catch (e) {}
                            startCountdown('.(max(1, min(1440, (int)($data['options']['payment_window'] ?? 15))) * 60).');
                            startPolling();
                        }

                        if(step1ConfirmBtn) {
                            step1ConfirmBtn.addEventListener("click", function() {
                                const mobile = senderMobileInput.value.trim();
                                if(mobile.length < '.$mobileLength.') {
                                    return;
                                }
                                enterStep2(mobile);
                            });
                        }

                        // Restore Step 2 automatically after page refresh so the customer stays on Step 2
                        try {
                            const savedRaw = sessionStorage.getItem(step2StateKey);
                            if (savedRaw && step1 && step2) {
                                const saved = JSON.parse(savedRaw);
                                if (saved && typeof saved.mobile === "string" && saved.mobile.length >= '.$mobileLength.') {
                                    enterStep2(saved.mobile);
                                }
                            }
                        } catch (e) {}

                        function startCountdown(duration) {
                            const timerKey = "pp_timer_mfs_" + '.json_encode((string)($data['transaction']['ref'] ?? '')).' + "_" + duration;
                            let expiresAt = 0;
                            try { expiresAt = parseInt(localStorage.getItem(timerKey) || "0", 10); } catch (e) {}
                            if (!expiresAt || isNaN(expiresAt)) {
                                expiresAt = Date.now() + (duration * 1000);
                                try { localStorage.setItem(timerKey, String(expiresAt)); } catch (e) {}
                            }
                            function tickCountdown() {
                                const timer = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                                const minutes = String(Math.floor(timer / 60)).padStart(2, "0");
                                const seconds = String(timer % 60).padStart(2, "0");
                                if(countdownEl) countdownEl.textContent = minutes + ":" + seconds;

                                // Show fallback TrxID button after 30 seconds
                                if (timer <= (duration - 30) && (!trxidInputContainer || trxidInputContainer.classList.contains("d-none"))) {
                                    if(trxidFallbackBtn) trxidFallbackBtn.classList.remove("d-none");
                                }

                                if (timer <= 0) {
                                    clearInterval(timerInterval);
                                    stopPolling();
                                    try { localStorage.removeItem(timerKey); sessionStorage.removeItem(step2StateKey); } catch (e) {}
                                    window.location.href = "'.pp_checkout_address().'";
                                }
                            }
                            tickCountdown();
                            timerInterval = setInterval(tickCountdown, 1000);
                        }

                        if(trxidFallbackBtn) {
                            trxidFallbackBtn.addEventListener("click", function() {
                                stopPolling();
                                trxidFallbackBtn.classList.add("d-none");
                                waitingTextContainer.innerHTML = "Enter Transaction ID below";
                                trxidInputContainer.classList.remove("d-none");
                                trxidInput.setAttribute("required", "required");
                                actionV2Field.removeAttribute("disabled");
                                actionV2Field.value = "transaction-verify"; // Switch to manual verify
                                
                                if(mainSubmitBtn) {
                                    mainSubmitBtn.innerHTML = "Verify";
                                    mainSubmitBtn.classList.remove("active-btn");
                                    mainSubmitBtn.setAttribute("disabled", "disabled");
                                }
                            });
                        }
                        

                        const ppTrxGateway = '.json_encode(strtolower((string)$slug)).';
                        function isValidCheckoutTrxId(rawVal) {
                            const val = (rawVal || "").replace(/\s+/g, "");
                            if (!val) return false;
                            if (ppTrxGateway.indexOf("nagad") !== -1) {
                                return val.length === 8;
                            }
                            if (ppTrxGateway.indexOf("bkash") !== -1 || ppTrxGateway.indexOf("upay") !== -1 || ppTrxGateway.indexOf("pathao") !== -1 || ppTrxGateway.indexOf("rocket") !== -1) {
                                return val.length === 10;
                            }
                            return val.length >= 4;
                        }

                        if(trxidInput && mainSubmitBtn) {
                            trxidInput.addEventListener("input", function() {
                                if(isValidCheckoutTrxId(this.value)) {
                                    mainSubmitBtn.classList.add("active-btn");
                                    mainSubmitBtn.removeAttribute("disabled");
                                } else {
                                    mainSubmitBtn.classList.remove("active-btn");
                                    mainSubmitBtn.setAttribute("disabled", "disabled");
                                }
                            });
                        }
                        
                        const defaultTrxidInput = document.getElementById("default-trxid-input");
                        const defaultVerifyBtn = document.getElementById("default-verify-btn");
                        if(defaultTrxidInput && defaultVerifyBtn) {
                            defaultTrxidInput.addEventListener("input", function() {
                                if(isValidCheckoutTrxId(this.value)) {
                                    defaultVerifyBtn.classList.add("active-btn");
                                    defaultVerifyBtn.removeAttribute("disabled");
                                } else {
                                    defaultVerifyBtn.classList.remove("active-btn");
                                    defaultVerifyBtn.setAttribute("disabled", "disabled");
                                }
                            });
                        }

                        function stopPolling() {
                            isPolling = false;
                            if(pollInterval) clearInterval(pollInterval);
                        }

                        function startPolling(immediate) {
                            isPolling = true;
                            const pollOnce = function() {
                                if(!isPolling) return;
                                
                                const form = document.getElementById("auto-verify-form");
                                const formData = new FormData(form);
                                formData.set("action-v2", "transaction-verify-auto");

                                fetch("", { 
                                    method: "POST",
                                    body: formData 
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if(data.status === "true" || data.status === "pending") {
                                        stopPolling();
                                        clearInterval(timerInterval);
                                        
                                        if (data.status === "pending") {
                                            window.location.href = data.redirect ? data.redirect : '.json_encode($final_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                            return;
                                        }

                                        // --- Update Receipt DOM dynamically for Successful Payment ---
                                        const rIconSvg = document.getElementById("receipt-icon-svg");
                                        const rIconContainer = document.getElementById("receipt-icon-container");
                                        const rTitle = document.getElementById("receipt-title");
                                        const rSubtitle = document.getElementById("receipt-subtitle");
                                        const rTrxid = document.getElementById("receipt-trxid-val");
                                        const rSender = document.getElementById("receipt-sender-val");
                                        const rStatus = document.getElementById("receipt-status-val");

                                        if (rTitle) {
                                            if (rIconContainer) {
                                                rIconContainer.style.background = "var(--pp-dark-green-bg, #dcfce7)";
                                            }
                                            if (rIconSvg) {
                                                rIconSvg.setAttribute("stroke", "#22c55e");
                                                rIconSvg.innerHTML = \'<path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" />\';
                                            }
                                            if (rTitle) rTitle.textContent = "Payment Successful";
                                            if (rSubtitle) rSubtitle.textContent = "Payment Completed";
                                            if (rStatus) {
                                                rStatus.textContent = "Completed";
                                                rStatus.style.color = "var(--pp-dark-green, #22c55e)";
                                            }
                                            if (rTrxid && data.trxid) rTrxid.textContent = data.trxid;
                                            if (rSender && data.sender) rSender.textContent = data.sender;
                                        }
                                        // -----------------------------------------------------------

                                        // Show Success Animation UI
                                        const toast = document.getElementById("zini-success-toast");
                                        const successScreen = document.getElementById("zini-step-success");
                                        const successTimerVal = document.getElementById("success-timer-val");
                                        
                                        if (toast) toast.classList.add("show");
                                        try { sessionStorage.removeItem(step2StateKey); } catch (e) {}
                                        if (document.getElementById("zini-step1")) document.getElementById("zini-step1").style.display = "none";
                                        if (document.getElementById("zini-step2")) document.getElementById("zini-step2").style.display = "none";
                                        if (document.getElementById("zini-step-default")) document.getElementById("zini-step-default").style.display = "none";
                                        if (successScreen) {
                                            successScreen.classList.remove("d-none");
                                            successScreen.style.display = "block";
                                        }
                                        window.scrollTo({ top: 0, behavior: "smooth" });
                                        
                                        let redirectTimer = 5;
                                        if(successTimerVal) successTimerVal.textContent = redirectTimer;
                                        
                                        const merchantUrl = '.json_encode($real_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                        let finalRedirect = data.redirect ? data.redirect : '.json_encode($final_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                        if (merchantUrl !== "" && merchantUrl !== "--") {
                                            finalRedirect = merchantUrl + (merchantUrl.includes("?") ? "&" : "?") + "pp_status=completed&transaction_ref='.$data['transaction']['ref'].'";
                                        }

                                        const redirectInterval = setInterval(() => {
                                            redirectTimer--;
                                            if(successTimerVal) successTimerVal.textContent = redirectTimer;
                                            if(redirectTimer <= 0) {
                                                clearInterval(redirectInterval);
                                                window.location.href = finalRedirect;
                                            }
                                        }, 1000);
                                    }
                                })
                                .catch(error => console.error("Error:", error));
                            };
                            if(pollInterval) clearInterval(pollInterval);
                            pollInterval = setInterval(pollOnce, 5000); // Check every 5 seconds
                            if(immediate) pollOnce();
                        }

                        // Manual Form Submit Handling
                        let autoVerifyClicks = 0;
                        let trxidVerifyAttempts = 0;
                        const formSubmits = document.querySelectorAll(".payment-form-submit");
                        formSubmits.forEach(formSubmit => {
                            formSubmit.addEventListener("submit", function(e) {
                                e.preventDefault();
                                stopPolling();
                                
                                const formData = new FormData(this);
                                const actionType = formData.get("action-v2");

                                if (actionType === "transaction-verify-auto") {
                                    autoVerifyClicks++;
                                    if (autoVerifyClicks >= 2) {
                                        if(typeof createToast === "function") {
                                            createToast({
                                                title: "Action Required",
                                                description: "Please click \"Add Transaction ID\" below and enter your TrxID.",
                                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                                timeout: 4000,
                                                top: 20
                                            });
                                        }
                                        const fallbackBtn = document.getElementById("trxid-fallback-btn");
                                        if(fallbackBtn) fallbackBtn.classList.remove("d-none");
                                        return; // Stop the request so we do not get 2 popups
                                    }
                                } else {
                                    const rawTrxVal = String(formData.get("trxid") || "").trim();
                                    const gwSenderKey = '.json_encode(strtolower((string)($data['gateway']['sender_key'] ?? ''))).';
                                    let trxFormatErr = "";
                                    if (rawTrxVal !== "") {
                                        if ((gwSenderKey === "bkash" || gwSenderKey === "upay" || gwSenderKey === "pathaopay") && !/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{10}$/.test(rawTrxVal)) {
                                            trxFormatErr = "Invalid Transaction ID. Please check your SMS and try again.";
                                        } else if (gwSenderKey === "nagad" && !/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{8}$/.test(rawTrxVal)) {
                                            trxFormatErr = "Invalid Transaction ID. Please check your SMS and try again.";
                                        } else if (gwSenderKey === "rocket" && !/^\d{10}$/.test(rawTrxVal)) {
                                            trxFormatErr = "Invalid Transaction ID. Please check your SMS and try again.";
                                        }
                                    }
                                    if (trxFormatErr) {
                                        if (typeof createToast === "function") {
                                            createToast({
                                                title: "Invalid Transaction ID",
                                                description: trxFormatErr,
                                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                                timeout: 4500,
                                                top: 20
                                            });
                                        }
                                        return;
                                    }
                                    trxidVerifyAttempts++;
                                    // On 2nd+ attempt with TrxID, force pending status
                                    if (trxidVerifyAttempts >= 2) {
                                        formData.set("force_pending", "true");
                                    }
                                }

                                const submitBtn = this.querySelector(".zini-verify-btn");
                                const originalText = submitBtn ? submitBtn.innerHTML : "Verify";
                                if(submitBtn) submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;

                                fetch("", { 
                                    method: "POST",
                                    body: formData 
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if(submitBtn) submitBtn.innerHTML = originalText;
                                    if(data.status === "true" || data.status === "pending") {
                                        stopPolling();
                                        clearInterval(timerInterval);

                                        if (data.status === "pending") {
                                            window.location.href = data.redirect ? data.redirect : '.json_encode($final_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                            return;
                                        }

                                        // --- Update Receipt DOM dynamically ---
                                        const rIconSvg = document.getElementById("receipt-icon-svg");
                                        const rIconContainer = document.getElementById("receipt-icon-container");
                                        const rTitle = document.getElementById("receipt-title");
                                        const rSubtitle = document.getElementById("receipt-subtitle");
                                        const rTrxid = document.getElementById("receipt-trxid-val");
                                        const rSender = document.getElementById("receipt-sender-val");
                                        const rStatus = document.getElementById("receipt-status-val");

                                        if (rTitle) {
                                            if (data.status === "true") {
                                                if (rIconContainer) {
                                                    rIconContainer.style.background = "var(--pp-dark-green-bg, #dcfce7)";
                                                }
                                                if (rIconSvg) {
                                                    rIconSvg.setAttribute("stroke", "#22c55e");
                                                    rIconSvg.innerHTML = \'<path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" />\';
                                                }
                                                if (rTitle) rTitle.textContent = "Payment Successful";
                                                if (rSubtitle) rSubtitle.textContent = "Payment Completed";
                                                if (rStatus) {
                                                    rStatus.textContent = "Completed";
                                                    rStatus.style.color = "var(--pp-dark-green, #22c55e)";
                                                }
                                            }
                                            if (rTrxid && data.trxid) rTrxid.textContent = data.trxid;
                                            if (rSender && data.sender) rSender.textContent = data.sender;
                                        }
                                        // -----------------------------------------------------------

                                        // Show Success Animation UI
                                        const successScreen = document.getElementById("zini-step-success");
                                        const successTimerVal = document.getElementById("success-timer-val");
                                        try { sessionStorage.removeItem(step2StateKey); } catch (e) {}
                                        
                                        if (document.getElementById("zini-step1")) document.getElementById("zini-step1").style.display = "none";
                                        if (document.getElementById("zini-step2")) document.getElementById("zini-step2").style.display = "none";
                                        if (document.getElementById("zini-step-default")) document.getElementById("zini-step-default").style.display = "none";
                                        if (successScreen) {
                                            successScreen.classList.remove("d-none");
                                            successScreen.style.display = "block";
                                        }
                                        window.scrollTo({ top: 0, behavior: "smooth" });
                                        
                                        ';

                                        echo '
                                        let redirectTimer = 5;
                                        if(successTimerVal) successTimerVal.textContent = redirectTimer;
                                        
                                        const merchantUrl = '.json_encode($real_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                        let finalRedirect = data.redirect ? data.redirect : '.json_encode($final_return_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';
                                        if (merchantUrl !== "" && merchantUrl !== "--") {
                                            finalRedirect = merchantUrl + (merchantUrl.includes("?") ? "&" : "?") + "pp_status=completed&transaction_ref='.$data['transaction']['ref'].'";
                                        }

                                        const redirectInterval = setInterval(() => {
                                            redirectTimer--;
                                            if(successTimerVal) successTimerVal.textContent = redirectTimer;
                                            if(redirectTimer <= 0) {
                                                clearInterval(redirectInterval);
                                                window.location.href = finalRedirect;
                                            }
                                        }, 1000);
                                        
                                    } else {
                                        // Show error toast
                                        if(typeof createToast === "function") {
                                            createToast({
                                                title: data.title || "Verification Failed",
                                                description: data.message || "Could not verify. Try again.",
                                                type: (data.title && /waiting|pending/i.test(data.title)) ? "warning" : "error",
                                                svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                                timeout: 3000,
                                                top: 20
                                            });
                                        } else {
                                            alert(data.message);
                                        }
                                        
                                        if(data.visible_number) {
                                            const senderMobileBox = document.getElementById("sender-mobile-box");
                                            if(senderMobileBox) senderMobileBox.classList.remove("d-none");
                                        }
                                        
                                        const autoForm = document.getElementById("auto-verify-form");
                                        if(autoForm && (!trxidInputContainer || trxidInputContainer.classList.contains("d-none"))) {
                                            startPolling(); // resume polling if auto verify failed
                                        }
                                    }
                                })
                                .catch(error => {
                                    if(submitBtn) submitBtn.innerHTML = originalText;
                                    console.error("Error:", error);
                                    if(typeof createToast === "function") {
                                        createToast({
                                            title: "Connection Error",
                                            description: "Could not connect to server. Please try again.",
                                            svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                            timeout: 3000,
                                            top: 20
                                        });
                                    }
                                });
                            });
                        });
                    });
                </script>
                ';
            } elseif (!empty($gateway_info['custom_checkout']) && is_callable([$gateway, 'process_payment'])) {
                $data['gateway'] = $response_gateway['response'][0];
                $gateway->process_payment($data);
            } elseif (isset($gateway_info['gateway_type']) && $gateway_info['gateway_type'] == 'manual') {
                $primaryColor = $response_gateway['response'][0]['primary_color'] ?? '#0284c7';
                $textColor = '#ffffff';
                $g_logo = $response_gateway['response'][0]['logo'];
                $raw_amount_num = (float) money_round($data['transaction']['local_net_amount'], 2);
                $raw_amount = (floor($raw_amount_num) == $raw_amount_num) ? number_format($raw_amount_num, 0, '.', '') : number_format($raw_amount_num, 2, '.', '');
                $amount = $raw_amount.' '.$data['transaction']['local_currency'];
                $clipboardSvg = '<svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="14px" width="14px" xmlns="http://www.w3.org/2000/svg"><path d="M320 448v40c0 13.255-10.745 24-24 24H24c-13.255 0-24-10.745-24-24V120c0-13.255 10.745-24 24-24h72v296c0 30.879 25.121 56 56 56h168zm0-344V0H152c-13.255 0-24 10.745-24 24v360c0 13.255 10.745 24 24 24h272c13.255 0 24-10.745 24-24V128H344c-13.2 0-24-10.8-24-24zm120.971-31.029L375.029 7.029A24 24 0 0 0 358.059 0H352v96h96v-6.059a24 24 0 0 0-7.029-16.97z"></path></svg>';
                $amount_copy_btn = '<div class="zini-copy-btn" onclick="pp_copy(\''.htmlspecialchars($raw_amount, ENT_QUOTES).'\', \'Amount Copied!\', this)" title="Copy">'.$clipboardSvg.'</div>';
                $g_name = $response_gateway['response'][0]['display'];
                $is_bank_tab = (($response_gateway['response'][0]['tab'] ?? '') == 'bank');
                $g_type_label = $is_bank_tab ? 'Bank Transfer / NPSB' : 'Manual Payment';
                
                echo '
                <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
                <style>
                '.($is_bank_tab ? '.zini-gateway-card { max-width: 410px !important; border-radius: 22px !important; padding: 26px 24px 22px !important; box-shadow: 0 14px 40px -10px rgba(15, 23, 42, 0.08) !important; } .zini-gateway-card .footer-branding { margin-top: 20px !important; padding-top: 14px; border-top: 1px solid var(--pp-dark-line, #f1f5f9); }' : '').'
                .zini-manual-card {
                    background: transparent; margin: 0 auto; width: 100%; max-width: 460px; font-family: "Inter", "Anek Bangla", sans-serif;
                }
                .zini-manual-logo-top {
                    text-align: center;
                    margin: -30px auto 18px;
                    pointer-events: none;
                }
                .company-logo ~ .zini-manual-card .zini-manual-logo-top,
                .zini-gateway-card:has(.company-logo) .zini-manual-logo-top,
                center:has(.company-logo) ~ .zini-manual-card .zini-manual-logo-top { display: none; }
                .zini-gateway-card:has(.zini-manual-card) .company-logo { height: 72px; max-width: 240px; object-fit: contain; }
                .zini-manual-logo-top img {
                    height: 54px;
                    max-width: 210px;
                    object-fit: contain;
                    border-radius: 8px;
                    background: #ffffff;
                    padding: 4px 10px;
                    display: inline-block;
                }
                .zini-manual-header {
                    display: flex; align-items: center; justify-content: space-between; gap: 12px;
                    margin-bottom: 18px; padding: 15px 16px;
                    background: var(--pp-dark-soft, #f8fafc);
                    border: 1px solid var(--pp-dark-line, #e5e7eb);
                    border-radius: 14px;
                }
                .zini-manual-header-left { display: flex; flex-direction: column; min-width: 0; }
                .zini-manual-title { font-size: 16px; font-weight: 700; letter-spacing: -0.015em; color: var(--pp-dark-ink, #0f172a); margin: 0; line-height: 1.25; }
                .zini-manual-subtitle { font-size: 12px; color: var(--pp-dark-muted, #64748b); margin: 3px 0 0; font-weight: 500; }
                .zini-manual-amount { font-size: 20px; font-weight: 800; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; color: '.$primaryColor.'; display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0; font-family: "Inter", sans-serif; }
                
                .zini-instruction-box { background: var(--pp-dark-surface, #ffffff); border: 1px solid var(--pp-dark-line, #e5e7eb); border-radius: 14px; padding: 4px 16px; margin-bottom: 18px; }
                .zini-instruction-item { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--pp-dark-line, #f1f5f9); font-size: 13.5px; }
                .zini-instruction-item:last-child { border-bottom: none; }
                .zini-instruction-item.is-stacked { flex-direction: column; align-items: stretch; gap: 8px; }
                .zini-instruction-item.is-amount-row { justify-content: flex-start; gap: 8px; }
                .zini-instruction-item.is-amount-row .zini-instruction-value { text-align: left; justify-content: flex-start; }
                .zini-instruction-label { color: var(--pp-dark-muted, #64748b); font-weight: 500; font-size: 13px; line-height: 1.45; min-width: 0; }
                .zini-instruction-value { color: var(--pp-dark-ink, #0f172a); font-weight: 600; font-size: 13.5px; display: inline-flex; align-items: center; justify-content: flex-end; gap: 8px; text-align: right; min-width: 0; max-width: 100%; overflow-wrap: anywhere; }
                .zini-instruction-item.is-stacked .zini-instruction-value { justify-content: space-between; text-align: left; width: 100%; background: var(--pp-dark-soft, #f8fafc); border: 1px solid var(--pp-dark-line, #e2e8f0); border-radius: 10px; padding: 9px 12px; box-sizing: border-box; }
                .zini-instruction-value.mono { font-family: "Inter", ui-monospace, SFMono-Regular, monospace; font-weight: 700; letter-spacing: 0.2px; font-variant-numeric: tabular-nums; }
                .zini-copy-btn { color: '.$primaryColor.'; cursor: pointer; width: 30px; height: 30px; border-radius: 8px; transition: all 0.15s ease; background: var(--pp-dark-soft, #f1f5f9); display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--pp-dark-line, #e2e8f0); flex-shrink: 0; }
                .zini-copy-btn:hover { background: '.$primaryColor.'; color: #ffffff; border-color: '.$primaryColor.'; }
                
                .zini-form-group { margin-bottom: 12px; }
                .zini-form-control { width: 100%; padding: 13px 14px; border: 1px solid var(--pp-dark-line, #e5e7eb); border-radius: 11px; font-size: 14px; outline: none; transition: 0.15s; box-sizing: border-box; background: var(--pp-dark-surface, #fff); color: var(--pp-dark-ink, #0f172a); font-weight: 500; }
                .zini-form-control::placeholder { color: var(--pp-dark-muted, #94a3b8); }
                .zini-form-control:focus { border-color: '.$primaryColor.'; box-shadow: 0 0 0 3px '.$primaryColor.'1e; }
                
                .custom-file-upload { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 14px 14px; border: 1.5px dashed var(--pp-dark-line-strong, #cbd5e1); border-radius: 11px; font-size: 13.5px; background: var(--pp-dark-soft, #f8fafc); cursor: pointer; color: var(--pp-dark-muted, #475569); font-weight: 600; transition: 0.15s; text-align: center; margin-bottom: 14px; box-sizing: border-box; }
                .custom-file-upload:hover { border-color: '.$primaryColor.'; color: '.$primaryColor.'; background: var(--pp-dark-surface, #ffffff); }
                .custom-file-upload.has-file { border-style: solid; border-color: #10b981; color: #059669; background: var(--pp-dark-green-bg, #ecfdf5); }
                
                .zini-btn-submit { width: 100%; height: 48px; padding: 0 18px; background: '.$primaryColor.'; color: #ffffff; border: none; border-radius: 11px; font-size: 14.5px; font-weight: 700; cursor: pointer; transition: 0.18s; margin-top: 4px; box-shadow: 0 6px 18px '.$primaryColor.'30; }
                .zini-btn-submit:hover { opacity: 0.94; transform: translateY(-1px); box-shadow: 0 8px 22px '.$primaryColor.'40; }
                </style>
                
                <div class="zini-manual-card">
                    <div class="zini-manual-logo-top">
                        <img src="'.$g_logo.'" alt="'.htmlspecialchars((string)$g_name, ENT_QUOTES).'">
                    </div>
                    <div class="zini-manual-header">
                        <div class="zini-manual-header-left">
                            <h3 class="zini-manual-title">'.htmlspecialchars((string)$g_name, ENT_QUOTES).'</h3>
                            <p class="zini-manual-subtitle">'.$g_type_label.'</p>
                        </div>
                        <div class="zini-manual-amount"><span>'.$amount.'</span>'.$amount_copy_btn.'</div>
                    </div>
                    
                    <div class="zini-manual-body">
                        <div class="zini-instruction-box">
                ';
                
                if (!empty($instructions)) {
                    foreach ($instructions as $ins) {
                        $label = $lang[$ins['text']] ?? $ins['text'];
                        $val = $ins['value'] ?? '';
                        
                        if (!empty($ins['vars'])) {
                            foreach ($ins['vars'] as $k => $v) {
                                $label = str_replace($k, $v, $label);
                            }
                        }
                        
                        $parts = explode(':', $label, 2);
                        $clean_label = trim($parts[0]);

                        if ($is_bank_tab) {
                            if (empty($val) || $val == '--' || in_array($ins['text'], ['bank_step_slip', 'bank_step_bank_name', 'bank_step_amount']) || stripos($clean_label, 'transfer exact amount') !== false) {
                                continue;
                            }
                        } else {
                            if ($val == '--') continue;
                            if (empty($val) && trim(strip_tags($label)) === '') continue;
                        }
                        
                        $copyHtml = '';
                        $isBankCopyField = $is_bank_tab && (
                            in_array($ins['text'], ['bank_step_account_name', 'bank_step_account_number', 'bank_step_branch_name', 'bank_step_routing_number', 'bank_step_swift_code'])
                            || preg_match('/account|branch|routing|swift|iban/i', $clean_label)
                        );
                        $isAmountRow = (bool) preg_match('/\bamount\b/i', $clean_label);
                        $shouldCopy = !$isAmountRow && !empty($val) && ($isBankCopyField || (!$is_bank_tab && !empty($ins['copy'])));
                        if ($shouldCopy) {
                            $copyHtml = '<div class="zini-copy-btn" onclick="pp_copy(\''.htmlspecialchars($val, ENT_QUOTES).'\', \''.htmlspecialchars($clean_label, ENT_QUOTES).' Copied!\', this)" title="Copy">'.$clipboardSvg.'</div>';
                        }
                        $isMonoVal = (bool) preg_match('/number|routing|swift|iban/i', $clean_label);
                        
                        $displayVal = (string)$val;
                        if ($isAmountRow && !empty($data['transaction']['local_currency']) && stripos($displayVal, (string)$data['transaction']['local_currency']) === false) {
                            $displayVal = trim($displayVal . ' ' . $data['transaction']['local_currency']);
                        }
                        if (empty($val)) {
                            echo '
                            <div class="zini-instruction-item">
                                <span class="zini-instruction-label" style="width:100%; text-align:left;">'.$label.'</span>
                            </div>';
                        } else {
                            $isStackedRow = !$isAmountRow && (strlen(trim(strip_tags((string)$clean_label))) > 26 || strlen(trim((string)$val)) > 22);
                            $rowClass = $isStackedRow ? ' is-stacked' : ($isAmountRow ? ' is-amount-row' : '');
                            echo '
                            <div class="zini-instruction-item'.$rowClass.'">
                                <span class="zini-instruction-label">'.$clean_label.($isAmountRow ? ':' : '').'</span>
                                <span class="zini-instruction-value'.($isMonoVal ? ' mono' : '').'"><span>'.$displayVal.'</span>'.$copyHtml.'</span>
                            </div>';
                        }
                    }
                }
                
                echo '
                        </div>
                        
                        <form id="zini-manual-form" class="zini-form" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">
                            <input type="hidden" name="action-v2" value="transaction-verify">
                            <input type="hidden" name="gateway-id" value="'.$response_gateway['response'][0]['gateway_id'].'">
                            <input type="hidden" name="transaction-id" value="'.$data['transaction']['ref'].'">
                ';
                
                $isAutoBank = false;
                if (isset($gateway_info['verify_by']) && $gateway_info['verify_by'] == 'trxid') {
                    $isAutoBank = (($gateway_info['tab'] ?? '') === 'bank' && !empty($gateway_info['sender_key']) && (($data['options']['verification_mode'] ?? 'manual') === 'auto'));
                    $trxPlaceholder = $is_bank_tab ? ($lang['enter_transaction_id'] . ' (Optional)') : $lang['enter_transaction_id'];
                    $trxRequiredAttr = $is_bank_tab ? '' : ' required';
                    if ($isAutoBank) {
                        try {
                            pp_register_bank_auto_checkout($data['transaction']['ref'], $response_gateway['response'][0],
                                $convertedAmount, $totalProcessingFee, $totalDiscount);
                        } catch (Throwable $error) {
                            error_log('Could not register bank checkout for SMS verification.');
                        }
                        echo '
                            <style>
                                @keyframes bankSpin { to { transform: rotate(360deg); } }
                                @keyframes bankSlideIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
                                @keyframes bankPillPop { 0% { transform: scale(0.96); } 55% { transform: scale(1.025); } 100% { transform: scale(1); } }
                                @keyframes bankBadgePop { 0% { transform: scale(0.45); opacity: 0; } 70% { transform: scale(1.12); opacity: 1; } 100% { transform: scale(1); opacity: 1; } }
                                @keyframes bankBadgeRipple { 0% { transform: scale(0.85); opacity: 0.8; } 100% { transform: scale(1.45); opacity: 0; } }
                                @keyframes bankDrawTick { to { stroke-dashoffset: 0; } }
                                @keyframes bankPillProgress { from { width: 100%; } to { width: 0%; } }
                                @keyframes bankPillSheen { to { left: 125%; } }
                                .bank-anim-in { animation: bankSlideIn 0.25s cubic-bezier(0.16, 1, 0.3, 1); }
                                .bank-proof-link { color: '.$primaryColor.'; font-weight: 600; text-decoration: underline; background: none; border: none; padding: 0; cursor: pointer; font-size: 12.5px; }
                                .btr-proof-return { display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; margin-top: 12px; padding: 10px 14px; border-radius: 10px; border: 1px solid var(--pp-dark-line, #e2e8f0); background: var(--pp-dark-soft, #f8fafc); color: var(--pp-dark-muted, #475569); font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease; }
                                .btr-proof-return:hover { background: var(--pp-dark-raised, #f1f5f9); border-color: '.$primaryColor.'55; color: '.$primaryColor.'; }
                                #bank-auto-wait { position: relative; overflow: hidden; transition: background 0.3s ease, border-color 0.3s ease, transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease; }
                                #bank-auto-wait.is-received { background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important; border-color: #34d399 !important; box-shadow: 0 6px 20px -4px rgba(16, 185, 129, 0.25), 0 0 0 4px rgba(16, 185, 129, 0.12); animation: bankPillPop 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
                                [data-bs-theme="dark"] #bank-auto-wait.is-received { background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.24) 100%) !important; border-color: rgba(52, 211, 153, 0.5) !important; }
                                #bank-auto-wait.is-received::before { content: ""; position: absolute; left: 0; bottom: 0; height: 3px; width: 100%; background: linear-gradient(90deg, #10b981, #059669); animation: bankPillProgress var(--bank-redir-ms, 3500ms) linear forwards; }
                                #bank-auto-wait.is-received::after { content: ""; position: absolute; top: 0; left: -60%; width: 45%; height: 100%; background: linear-gradient(100deg, transparent, rgba(255, 255, 255, 0.55), transparent); animation: bankPillSheen 0.85s ease 0.15s forwards; pointer-events: none; }
                                .bank-check-badge { position: relative; width: 24px; height: 24px; border-radius: 999px; background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 2px 8px rgba(5, 150, 105, 0.35); animation: bankBadgePop 0.42s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
                                .bank-check-badge::after { content: ""; position: absolute; inset: -4px; border-radius: 999px; border: 2px solid rgba(16, 185, 129, 0.45); animation: bankBadgeRipple 0.75s ease-out 0.12s forwards; }
                                .bank-check-badge svg { width: 13px; height: 13px; fill: none; stroke: currentColor; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
                                .bank-check-badge path { stroke-dasharray: 24; stroke-dashoffset: 24; animation: bankDrawTick 0.36s cubic-bezier(0.25, 0.9, 0.35, 1) 0.14s forwards; }
                                .bank-redir-label { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: #047857; }
                                [data-bs-theme="dark"] .bank-redir-label { color: #6ee7b7; }
                                .bank-redir-spin { width: 12px; height: 12px; border-radius: 999px; border: 2px solid rgba(5, 150, 105, 0.25); border-top-color: #059669; animation: bankSpin 0.7s linear infinite; }
                            </style>
                            <div id="bank-auto-section" class="bank-anim-in">
                                <div id="bank-auto-wait" style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:13px 16px; margin-bottom:14px; border-radius:12px; background:'.$primaryColor.'10; border:1px solid '.$primaryColor.'28; font-size:13.5px; color:var(--pp-dark-ink, #1e293b);">
                                    <span style="display:inline-flex; align-items:center; gap:9px; font-weight:600;">
                                        <span style="width:14px; height:14px; border:2px solid '.$primaryColor.'35; border-top-color:'.$primaryColor.'; border-radius:50%; display:inline-block; animation:bankSpin 0.8s linear infinite;"></span>
                                        Waiting for your payment...
                                    </span>
                                    <span style="font-weight:700; font-family:\'Inter\', monospace; color:'.$primaryColor.';" id="bank-auto-countdown">10:00</span>
                                </div>
                                <div id="bank-auto-note" style="text-align:center; font-size:12.5px; color:var(--pp-dark-muted, #64748b); line-height:1.7; margin-bottom:6px;">
                                    Please wait. Your payment will be verified automatically.<br>
                                    Taking too long to verify? <button type="button" class="bank-proof-link" onclick="bankToggleProof(true)">Submit your transaction proof</button>
                                </div>
                            </div>
                            <div id="bank-proof-section" class="bank-anim-in" style="display:none;">
                        ';
                    }
                    echo '
                            <div class="zini-form-group">
                                '.($trxRequiredAttr !== '' ? '<label style="display:block;font-size:12.5px;font-weight:600;color:var(--pp-dark-ink,#334155);margin:0 0 6px;">Transaction ID <span style="color:#ef4444;">*</span></label>' : '').'
                                <input type="text" name="trxid" class="zini-form-control" placeholder="'.$trxPlaceholder.'"'.$trxRequiredAttr.'>
                            </div>
                    ';
                    if ($is_bank_tab) {
                        echo '
                            <label class="custom-file-upload" id="bank-slip-label">
                                <input type="file" name="slip" accept="image/*,.pdf" style="display: none;" onchange="if(this.files[0]){this.parentElement.classList.add(\'has-file\'); this.parentElement.style.borderColor=\'\'; this.nextElementSibling.innerHTML = \'&#10003; \' + this.files[0].name;}">
                                <span style="display:inline-flex; align-items:center; gap:7px;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg> Upload Payment Slip / Screenshot <span style="color:#ef4444;">*</span></span>
                            </label>
                        ';
                    }
                } elseif (isset($gateway_info['verify_by']) && $gateway_info['verify_by'] == 'slip') {
                    echo '
                            <label class="custom-file-upload">
                                <input type="file" name="slip" accept="image/*" style="display: none;" onchange="if(this.files[0]){this.parentElement.classList.add(\'has-file\'); this.nextElementSibling.innerHTML = \'&#10003; \' + this.files[0].name;}" required>
                                <span style="display:inline-flex; align-items:center; gap:7px;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg> Upload Payment Slip / Screenshot</span>
                            </label>
                            
                            <div class="zini-form-group">
                                <input type="text" name="trxid" class="zini-form-control" placeholder="Transaction Reference / Bank Reference ID">
                            </div>
                            <div class="zini-form-group">
                                <input type="text" name="optional_info" class="zini-form-control" placeholder="Optional info">
                            </div>
                    ';
                }
                
                echo '
                            <button type="submit" class="zini-btn-submit">'.($is_bank_tab ? 'Submit Bank Payment' : 'Submit Payment').'</button>
                            '.($isAutoBank ? '<button type="button" class="btr-proof-return" onclick="bankToggleProof(false)"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>Back to payment status</button></div>' : '').'
                        </form>
                    </div>
                </div>
                
                <script>
                window.bankToggleProof = function(show) {
                    const autoSec = document.getElementById("bank-auto-section");
                    const proofSec = document.getElementById("bank-proof-section");
                    if (!proofSec) return;
                    if (show) {
                        if (autoSec) autoSec.style.display = "none";
                        proofSec.style.display = "block";
                        document.getElementById("bank-proof-heading")?.focus();
                    } else {
                        proofSec.style.display = "none";
                        if (autoSec) autoSec.style.display = "block";
                        autoSec?.querySelector(".btr-proof-action")?.focus();
                    }
                };
                window.bankPreviewReceived = function(delayMs) {
                    const ms = (typeof delayMs === "number" && delayMs > 0) ? delayMs : 3500;
                    const autoSec = document.getElementById("bank-auto-section");
                    const proofSec = document.getElementById("bank-proof-section");
                    if (autoSec) autoSec.style.display = "block";
                    if (proofSec) proofSec.style.display = "none";
                    const pill = document.getElementById("bank-auto-wait");
                    if (pill) {
                        pill.style.setProperty("--bank-redir-ms", ms + "ms");
                        pill.classList.remove("is-received");
                        void pill.offsetWidth;
                        pill.classList.add("is-received");
                        pill.innerHTML = \'<span style="display:inline-flex;align-items:center;gap:9px;font-size:14px;font-weight:700;color:#065f46;"><span class="bank-check-badge" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg></span>Payment Received!</span><span class="bank-redir-label"><span class="bank-redir-spin" aria-hidden="true"></span>Redirecting</span>\';
                    }
                    const note = document.getElementById("bank-auto-note") || autoSec?.querySelector(".btr-status-note");
                    if (note) note.textContent = "Your payment is confirmed. Taking you to the next page…";
                };
                (function() {
                    const waitBar = document.getElementById("bank-auto-wait");
                    const cdEl = document.getElementById("bank-auto-countdown");
                    const formEl = document.getElementById("zini-manual-form");
                    let bankRedirecting = false;
                    let polling = false;
                    if (waitBar && formEl) {
                        const timerKey = "pp_timer_bank_" + '.json_encode((string)($data['transaction']['ref'] ?? '')).';
                        '.(function() use ($data) {
                            $brandId = (string)($data['transaction']['brand_id'] ?? $data['gateway']['brand_id'] ?? '');
                            $expMin = (int) get_env('checkout_expiry_time', $brandId, '15');
                            if ($expMin <= 0) $expMin = 15;
                            $createdStr = trim((string)($data['transaction']['created_date'] ?? ''));
                            $createdTs = $createdStr !== '' ? strtotime($createdStr . ' UTC') : 0;
                            $remSec = $createdTs > 0 ? max(0, ($createdTs + ($expMin * 60)) - time()) : ($expMin * 60);
                            return 'const serverRemainingMs = ' . ($remSec * 1000) . ';';
                        })().'
                        let expiresAt = Date.now() + serverRemainingMs;
                        try { localStorage.setItem(timerKey, String(expiresAt)); } catch (e) {}
                        const tickBank = () => {
                            const secs = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                            const m = String(Math.floor(secs / 60)).padStart(2, "0");
                            const s = String(secs % 60).padStart(2, "0");
                            if (cdEl) cdEl.textContent = secs > 0 ? (m + ":" + s) : "00:00";
                            if (secs <= 0) { clearInterval(cdTimer); clearInterval(pollTimer); }
                        };
                        const cdTimer = setInterval(tickBank, 1000);
                        const pollBank = () => {
                            if (bankRedirecting || polling || Date.now() >= expiresAt) return;
                            polling = true;
                            const fd = new FormData(formEl);
                            fd.set("poll_only", "1");
                            fetch("", { method: "POST", body: fd })
                                .then(r => r.json())
                                .then(d => {
                                    if (d && d.status === "true") {
                                        bankRedirecting = true;
                                        clearInterval(cdTimer);
                                        clearInterval(pollTimer);
                                        try { localStorage.removeItem(timerKey); } catch (e) {}
                                        const redirectDelay = 3500;
                                        window.bankPreviewReceived(redirectDelay);
                                        setTimeout(() => {
                                            window.location.href = d.redirect || "'.pp_checkout_address().'";
                                        }, redirectDelay);
                                    }
                                })
                                .catch(() => {})
                                .finally(() => { polling = false; });
                        };
                        const pollTimer = setInterval(pollBank, 5000);
                        tickBank();
                        pollBank();
                    }
                })();
                document.getElementById("zini-manual-form").addEventListener("submit", function(e) {
                    e.preventDefault();
                    '.($is_bank_tab ? '
                    const bankSlipInput = this.querySelector("input[name=\\"slip\\"]");
                    const bankSlipLabel = document.getElementById("bank-slip-label");
                    if (bankSlipInput && (!bankSlipInput.files || !bankSlipInput.files.length)) {
                        if (bankSlipLabel) {
                            bankSlipLabel.style.borderColor = "#ef4444";
                            setTimeout(() => { bankSlipLabel.style.borderColor = ""; }, 2000);
                        }
                        if (typeof createToast === "function") {
                            createToast({ title: "Payment Slip Required", description: "Please upload your Payment Slip / Screenshot before submitting.", type: "warning", timeout: 3000 });
                        }
                        return;
                    }
                    ' : '').'
                    const btn = this.querySelector(".zini-btn-submit");
                    const originalText = btn.innerHTML;
                    btn.innerHTML = "Processing...";
                    btn.style.opacity = "0.7";
                    btn.style.pointerEvents = "none";
                    
                    const formData = new FormData(this);
                    fetch("", {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else if (data.status === "pending" || data.status === "true") {
                            window.location.reload();
                        } else {
                            if (typeof createToast === "function") {
                                createToast({
                                    title: data.title || "Request Failed",
                                    description: data.message || "Could not process request.",
                                    svg: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#d63939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 9v4" /><path d="M12 16v.01" /></svg>`,
                                    timeout: 3000,
                                    top: 20
                                });
                            } else {
                                alert(data.message || "Request failed.");
                            }
                            btn.innerHTML = originalText;
                            btn.style.opacity = "1";
                            btn.style.pointerEvents = "auto";
                        }
                    })
                    .catch(err => {
                        alert("Network error. Please try again.");
                        btn.innerHTML = originalText;
                        btn.style.opacity = "1";
                        btn.style.pointerEvents = "auto";
                    });
                });
                </script>
                ';
            } elseif (isset($gateway) && is_object($gateway)) {
                if (isset($_GET['pp_callback'])) {
                    if (method_exists($gateway, 'callback')) {
                        $gateway->callback($data);
                    }
                } elseif (method_exists($gateway, 'process_payment')) {
                    $gateway->process_payment($data);
                }
            }
        }
    }

    function add_filter(string $hook, callable $callback, int $priority = 10)
    {
        $GLOBALS['__filters'][$hook][$priority][] = $callback;
    }

    function apply_filters(string $hook, $value, ...$args)
    {
        if (empty($GLOBALS['__filters'][$hook])) {
            return $value;
        }

        ksort($GLOBALS['__filters'][$hook]);

        foreach ($GLOBALS['__filters'][$hook] as $callbacks) {
            foreach ($callbacks as $callback) {
                try {
                    $value = call_user_func($callback, $value, ...$args);
                } catch (Throwable $e) {
                    error_log('Filter error ['.$hook.']: '.$e->getMessage());
                }
            }
        }

        return $value;
    }

    

    class DB
    {
        protected static ?PDO $pdo = null;

        protected static function pdo(): PDO
        {
            if (!self::$pdo) {
                self::$pdo = connectDatabase(); 
            }
            return self::$pdo;
        }

        public static function table(string $table): QueryBuilder
        {
            global $db_prefix;
            return new QueryBuilder($db_prefix . $table, self::pdo());
        }

        

        public static function beginTransaction(): void
        {
            self::pdo()->beginTransaction();
        }

        public static function commit(): void
        {
            self::pdo()->commit();
        }

        public static function rollBack(): void
        {
            self::pdo()->rollBack();
        }
    }
    class QueryBuilder
    {
        protected PDO $pdo;
        protected string $table;

        protected array $wheres = [];
        protected array $bindings = [];
        protected array $orders = [];

        protected ?int $limit = null;
        protected ?int $offset = null;

        public function __construct(string $table, PDO $pdo)
        {
            $this->table = $table;
            $this->pdo   = $pdo;
        }

        

        public function where(string $column, $operator, $value = null): self
        {
            if ($value === null) {
                $value = $operator;
                $operator = '=';
            }

            $this->wheres[] = ['AND', "$column $operator ?"];
            $this->bindings[] = $value;

            return $this;
        }

        public function orWhere(string $column, $operator, $value = null): self
        {
            if ($value === null) {
                $value = $operator;
                $operator = '=';
            }

            $this->wheres[] = ['OR', "$column $operator ?"];
            $this->bindings[] = $value;

            return $this;
        }

        public function whereIn(string $column, array $values): self
        {
            $placeholders = implode(',', array_fill(0, count($values), '?'));

            $this->wheres[] = ['AND', "$column IN ($placeholders)"];
            $this->bindings = array_merge($this->bindings, $values);

            return $this;
        }

        

        public function orderBy(string $column, string $direction = 'ASC'): self
        {
            $this->orders[] = "$column " . strtoupper($direction);
            return $this;
        }

        public function limit(int $limit): self
        {
            $this->limit = $limit;
            return $this;
        }

        public function offset(int $offset): self
        {
            $this->offset = $offset;
            return $this;
        }

        

        public function get(): array
        {
            $sql = $this->buildSelect();
            $rows = $this->run($sql, true, true);
            $this->reset();

            return $rows;
        }

        public function first(): ?object
        {
            $this->limit = 1;
            $sql = $this->buildSelect();

            $row = $this->run($sql, true, false);
            $this->reset();

            return $row ?: null;
        }

        public function count(): int
        {
            $sql = "SELECT COUNT(*) AS total FROM {$this->table}";
            $sql .= $this->compileWhere();

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($this->bindings);

            $this->reset();
            return (int) $stmt->fetch(PDO::FETCH_OBJ)->total;
        }

        public function exists(): bool
        {
            return $this->count() > 0;
        }

        

        public function insert(array $data): bool
        {
            $columns = array_keys($data);
            $placeholders = implode(',', array_fill(0, count($columns), '?'));

            $sql = "INSERT INTO {$this->table} (" .
                implode(',', $columns) .
                ") VALUES ($placeholders)";

            return $this->run($sql, false, false, array_values($data));
        }

        

        public function update(array $data): bool
        {
            $sets = [];

            foreach ($data as $col => $val) {
                $sets[] = "$col = ?";
                $this->bindings[] = $val;
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $sets);
            $sql .= $this->compileWhere();

            $result = $this->run($sql, false, false);
            $this->reset();

            return $result;
        }

        

        public function delete(): bool
        {
            $sql = "DELETE FROM {$this->table}";
            $sql .= $this->compileWhere();

            $result = $this->run($sql, false, false);
            $this->reset();

            return $result;
        }

        

        protected function buildSelect(): string
        {
            $sql = "SELECT * FROM {$this->table}";
            $sql .= $this->compileWhere();

            if ($this->orders) {
                $sql .= ' ORDER BY ' . implode(', ', $this->orders);
            }

            if ($this->limit !== null) {
                $sql .= " LIMIT {$this->limit}";
            }

            if ($this->offset !== null) {
                $sql .= " OFFSET {$this->offset}";
            }

            return $sql;
        }

        protected function compileWhere(): string
        {
            if (!$this->wheres) {
                return '';
            }

            $sql = ' WHERE ';
            foreach ($this->wheres as $i => [$type, $condition]) {
                $sql .= ($i === 0 ? '' : " $type ") . $condition;
            }

            return $sql;
        }

        protected function run(
            string $sql,
            bool $fetch,
            bool $fetchAll,
            array $bindings = []
        ) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($bindings ?: $this->bindings);

            if (!$fetch) {
                return true;
            }

            return $fetchAll
                ? $stmt->fetchAll(PDO::FETCH_OBJ)
                : $stmt->fetch(PDO::FETCH_OBJ);
        }

        protected function reset(): void
        {
            $this->wheres = [];
            $this->bindings = [];
            $this->orders = [];
            $this->limit = null;
            $this->offset = null;
        }
    }
if (!function_exists('pp_renderFormFields')) {
    function pp_renderFormFields($type, $data = []) {
        $html = '';

        
        $html .= '<input type="hidden" name="action-v2" value="' . htmlspecialchars($type) . '">';
        $html .= '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '') . '">';
        
        
        if ($type === 'payment-link-default') {
            
            $html .= '<input type="hidden" name="itemid" value="' . htmlspecialchars($data['brand']['id'] ?? '') . '">';
        } elseif ($type === 'payment-link') {
            
            $html .= '<input type="hidden" name="itemid" value="' . htmlspecialchars($data['paymentLink']['pid'] ?? '') . '">';
        } elseif ($type === 'invoice') {
            $html .= '<input type="hidden" name="itemid" value="' . htmlspecialchars($data['invoice']['iid'] ?? '') . '">';
        }

        
        if ($type !== 'invoice') {
            $isReadonly = false;
            $amountValue = '';

            if ($type === 'payment-link' || $type === 'payment-link-default') {
                if (isset($data['paymentLink']['total']) && floatval($data['paymentLink']['total']) > 0) {
                    $isReadonly = true;
                    $amountValue = $data['paymentLink']['total'];
                }
            }

            

            $html .= '<div class="mb-3">';
            $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . ($data['lang']['amount'] ?? 'Amount') . ' <span class="text-danger">*</span></label>';
            $html .= '<div class="input-group input-group-lg">';
            $currency = $data['paymentLink']['currency'] ?? ($data['brand']['locale']['currency'] ?? 'BDT');
            $html .= '<span class="input-group-text" style="border-radius: 8px 0 0 8px;">' . htmlspecialchars($currency) . '</span>';
            
            $readonlyAttr = $isReadonly ? 'readonly' : '';
            $valueAttr = $amountValue !== '' ? 'value="' . htmlspecialchars($amountValue) . '"' : '';
            
            $html .= '<input type="text" inputmode="text" pattern="^\$?\d+(\.\d+)?\$?$" title="Enter amount, e.g. 500 or 5$" name="amount" class="form-control form-control-lg" required ' . $readonlyAttr . ' ' . $valueAttr . ' style="border-radius: 0 8px 8px 0; background-color: ' . ($isReadonly ? '#f3f4f6' : '#fff') . ';">';
            $html .= '</div>';
            $html .= '</div>';
        }

        
        if ($type === 'payment-link-default') {
            $defBrandId = $data['brand']['id'] ?? '';
            if ($defBrandId !== '') {
                $collectName  = get_env('payment-link-default-collect-name', $defBrandId) === '1';
                $collectEmail = get_env('payment-link-default-collect-email', $defBrandId) === '1';
                $collectPhone = get_env('payment-link-default-collect-phone', $defBrandId) === '1';

                if ($collectName) {
                    $html .= '<div class="mb-3">';
                    $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . ($data['lang']['full_name'] ?? 'Full Name') . ' <span class="text-danger">*</span></label>';
                    $html .= '<input type="text" name="full-name" class="form-control" placeholder="Enter your full name" autocomplete="name" required>';
                    $html .= '</div>';
                }
                if ($collectEmail) {
                    $html .= '<div class="mb-3">';
                    $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . ($data['lang']['email_address'] ?? 'Email Address') . ' <span class="text-danger">*</span></label>';
                    $html .= '<input type="email" name="email-address" class="form-control" placeholder="you@example.com" autocomplete="email" required>';
                    $html .= '</div>';
                }
                if ($collectPhone) {
                    $html .= '<div class="mb-3">';
                    $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . ($data['lang']['phone_number'] ?? 'Phone Number') . ' <span class="text-danger">*</span></label>';
                    $html .= '<input type="tel" name="mobile-number" class="form-control" placeholder="01XXXXXXXXX" autocomplete="tel" required>';
                    $html .= '</div>';
                }
            }
        }

        
        
        if ($type === 'payment-link' && isset($data['paymentLink']['fields']) && is_array($data['paymentLink']['fields'])) {
            foreach ($data['paymentLink']['fields'] as $field) {
                $fieldName = $field['name'] ?? '';
                $fieldLabel = $field['label'] ?? $fieldName;
                $fieldType = $field['type'] ?? 'text';
                $isRequired = (isset($field['required']) && $field['required'] === 'true') ? 'required' : '';
                $asterisk = (isset($field['required']) && $field['required'] === 'true') ? ' <span class="text-danger">*</span>' : '';
                
                $html .= '<div class="mb-3">';
                $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . htmlspecialchars($fieldLabel) . $asterisk . '</label>';
                
                if ($fieldType === 'text') {
                    $html .= '<input type="text" name="' . htmlspecialchars($fieldName) . '" class="form-control form-control-lg" ' . $isRequired . ' style="border-radius: 8px;">';
                } elseif ($fieldType === 'textarea') {
                    $html .= '<textarea name="' . htmlspecialchars($fieldName) . '" class="form-control form-control-lg" rows="3" ' . $isRequired . ' style="border-radius: 8px;"></textarea>';
                } elseif ($fieldType === 'select') {
                    $html .= '<select name="' . htmlspecialchars($fieldName) . '" class="form-select form-select-lg" ' . $isRequired . ' style="border-radius: 8px;">';
                    $html .= '<option value="">Select option</option>';
                    if (!empty($field['options'])) {
                        foreach ($field['options'] as $opt) {
                            $html .= '<option value="' . htmlspecialchars($opt) . '">' . htmlspecialchars($opt) . '</option>';
                        }
                    }
                    $html .= '</select>';
                } elseif ($fieldType === 'checkbox') {
                    if (!empty($field['options'])) {
                        foreach ($field['options'] as $opt) {
                            $html .= '<div class="form-check">';
                            $html .= '<input class="form-check-input" type="checkbox" name="' . htmlspecialchars($fieldName) . '[]" value="' . htmlspecialchars($opt) . '">';
                            $html .= '<label class="form-check-label">' . htmlspecialchars($opt) . '</label>';
                            $html .= '</div>';
                        }
                    }
                } elseif ($fieldType === 'radio') {
                    if (!empty($field['options'])) {
                        foreach ($field['options'] as $opt) {
                            $html .= '<div class="form-check">';
                            $html .= '<input class="form-check-input" type="radio" name="' . htmlspecialchars($fieldName) . '" value="' . htmlspecialchars($opt) . '" ' . $isRequired . '>';
                            $html .= '<label class="form-check-label">' . htmlspecialchars($opt) . '</label>';
                            $html .= '</div>';
                        }
                    }
                } elseif ($fieldType === 'file') {
                    $html .= '<input type="file" name="' . htmlspecialchars($fieldName) . '" class="form-control form-control-lg" ' . $isRequired . ' style="border-radius: 8px;">';
                }
                $html .= '</div>';
            }
        }

        
        if ($type === 'invoice' && isset($data['invoice']['customFields']) && is_array($data['invoice']['customFields'])) {
            foreach ($data['invoice']['customFields'] as $field) {
                $required = (isset($field['required']) && $field['required'] === 'true') ? 'required' : '';
                $asterisk = (isset($field['required']) && $field['required'] === 'true') ? ' <span class="text-danger">*</span>' : '';
                $html .= '<div class="mb-3">';
                $html .= '<label class="form-label" style="text-align: left; display: block; font-weight: 500;">' . htmlspecialchars($field['fieldName'] ?? '') . $asterisk . '</label>';
                
                $fType = $field['formType'] ?? 'text';
                $fId = $field['fieldID'] ?? '';
                if ($fType === 'text') {
                    $html .= '<input type="text" name="customFields[' . $fId . ']" class="form-control form-control-lg" ' . $required . ' style="border-radius: 8px;">';
                } elseif ($fType === 'textarea') {
                    $html .= '<textarea name="customFields[' . $fId . ']" class="form-control form-control-lg" rows="3" ' . $required . ' style="border-radius: 8px;"></textarea>';
                } elseif ($fType === 'select') {
                    $html .= '<select name="customFields[' . $fId . ']" class="form-select form-select-lg" ' . $required . ' style="border-radius: 8px;">';
                    $html .= '<option value="">Select option</option>';
                    if (!empty($field['options'])) {
                        foreach ($field['options'] as $opt) {
                            $html .= '<option value="' . htmlspecialchars($opt) . '">' . htmlspecialchars($opt) . '</option>';
                        }
                    }
                    $html .= '</select>';
                } elseif ($fType === 'file') {
                    $html .= '<input type="file" name="customFields[' . $fId . ']" class="form-control form-control-lg" ' . $required . ' style="border-radius: 8px;">';
                }
                $html .= '</div>';
            }
        }

        echo $html;
    }
}

    
    function ppSendTelegramAlert(string $brandId, string $title, string $message, string $eventType = 'completed', ?array $overrideConfig = null, string $txRef = ''): array {
        if ($brandId === '' && $overrideConfig === null) {
            return ['ok' => false, 'error' => 'Missing brand ID'];
        }
        try {
            if ($overrideConfig !== null) {
                $status = (string)($overrideConfig['status'] ?? 'enabled');
                $botToken = trim((string)($overrideConfig['bot_token'] ?? ''));
                $chatId = trim((string)($overrideConfig['chat_id'] ?? ''));
                $allowCompleted = true;
                $allowPending = true;
            } else {
                $status = (string)get_env('telegram_alert_status', $brandId, 'disabled');
                if ($status !== 'enabled') {
                    return ['ok' => false, 'error' => 'Disabled'];
                }
                $botToken = trim((string)get_env('telegram_bot_token', $brandId, ''));
                $chatId = trim((string)get_env('telegram_chat_id', $brandId, ''));
                $allowCompleted = get_env('telegram_alert_completed', $brandId, '1') !== '0';
                $allowPending = get_env('telegram_alert_pending', $brandId, '1') !== '0';
                if ($eventType === 'completed' && !$allowCompleted) {
                    return ['ok' => false, 'error' => 'Completed alerts disabled'];
                }
                if ($eventType === 'pending' && !$allowPending) {
                    return ['ok' => false, 'error' => 'Pending alerts disabled'];
                }
            }

            if ($botToken === '' || $botToken === '--' || $chatId === '' || $chatId === '--') {
                return ['ok' => false, 'error' => 'Bot Token and Chat ID are required.'];
            }
            if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $botToken)) {
                return ['ok' => false, 'error' => 'Invalid Telegram Bot Token format.'];
            }
            $chatParts = preg_split('/[\s,;]+/', trim($chatId)) ?: [];
            $chatIds = [];
            foreach ($chatParts as $cp) {
                $cp = trim($cp);
                if ($cp === '' || $cp === '--') continue;
                if (!preg_match('/^(-?\d{5,20}|@[A-Za-z0-9_]{5,64})$/', $cp)) {
                    return ['ok' => false, 'error' => 'Invalid Telegram Chat ID format: ' . $cp];
                }
                $chatIds[$cp] = $cp;
            }
            $chatIds = array_values($chatIds);
            if (empty($chatIds)) {
                return ['ok' => false, 'error' => 'At least one valid Telegram Chat ID is required.'];
            }

            global $db_prefix;
            $brandName = 'Profess0rPay';
            $tz = 'Asia/Dhaka';
            if ($brandId !== '') {
                $bRes = json_decode(getData($db_prefix . 'brands', 'WHERE brand_id = :bid', '* FROM', [':bid' => $brandId]), true);
                if (!empty($bRes['status']) && !empty($bRes['response'][0])) {
                    $bRow = $bRes['response'][0];
                    $bn = trim((string)($bRow['name'] ?? ''));
                    if ($bn !== '' && $bn !== '--') {
                        $brandName = $bn;
                    } elseif (!empty($bRow['identify_name'])) {
                        $brandName = (string)$bRow['identify_name'];
                    }
                    $btz = trim((string)($bRow['timezone'] ?? ''));
                    if ($btz !== '' && $btz !== '--') $tz = $btz;
                }
            }

            $badge = $eventType === 'pending' ? '🟡' : ($eventType === 'test' ? '🔔' : '✅');
            $timeStr = convertUTCtoUserTZ(getCurrentDatetime('Y-m-d H:i:s'), $tz, 'd M Y, h:i A');
            $boxLines = [];
            $hasSlip = false;

            if ($txRef !== '' && $eventType !== 'test' && preg_match('/^[A-Za-z0-9_\-]{6,64}$/', $txRef)) {
                $txRes = json_decode(getData($db_prefix . 'transaction', 'WHERE ref = :ref', '* FROM', [':ref' => $txRef]), true);
                if (!empty($txRes['status']) && !empty($txRes['response'][0])) {
                    $tx = $txRes['response'][0];
                    $netAmt = money_sub(money_add($tx['amount'] ?? 0, $tx['processing_fee'] ?? 0), $tx['discount_amount'] ?? 0);
                    $fmtAmt = rtrim(rtrim(number_format((float)$netAmt, 2, '.', ','), '0'), '.');
                    $cur = trim((string)($tx['currency'] ?? 'BDT'));
                    if ($cur === '' || $cur === '--') $cur = 'BDT';

                    $gwName = '';
                    $gwId = trim((string)($tx['gateway_id'] ?? ''));
                    if ($gwId !== '' && $gwId !== '--') {
                        $gwRes = json_decode(getData($db_prefix . 'gateways', 'WHERE gateway_id = :gid', 'name FROM', [':gid' => $gwId]), true);
                        $gwName = trim((string)($gwRes['response'][0]['name'] ?? ''));
                    }
                    if ($gwName === '' || $gwName === '--') {
                        $msgParts = array_map('trim', explode('|', $message));
                        $gwName = (string)($msgParts[1] ?? 'Payment');
                    }

                    $senderVal = trim((string)($tx['sender'] ?? ''));
                    $trxVal    = trim((string)($tx['trx_id'] ?? ''));
                    $slipVal   = trim((string)($tx['trx_slip'] ?? ''));
                    $hasSlip   = ($slipVal !== '' && $slipVal !== '--');
                    $custArr   = json_decode((string)($tx['customer_info'] ?? '{}'), true) ?: [];
                    $custName  = trim((string)($custArr['name'] ?? ''));

                    $boxLines[] = '💰 <b>Amount:</b> <b>' . htmlspecialchars($fmtAmt . ' ' . $cur, ENT_QUOTES, 'UTF-8') . '</b>';
                    $boxLines[] = '🏦 <b>Method:</b> ' . htmlspecialchars($gwName, ENT_QUOTES, 'UTF-8');
                    if ($senderVal !== '' && $senderVal !== '--') {
                        $boxLines[] = '📱 <b>Sender:</b> <code>' . htmlspecialchars($senderVal, ENT_QUOTES, 'UTF-8') . '</code>';
                    }
                    if ($trxVal !== '' && $trxVal !== '--') {
                        $boxLines[] = '🔑 <b>TrxID:</b> <code>' . htmlspecialchars($trxVal, ENT_QUOTES, 'UTF-8') . '</code>';
                    }
                    if ($hasSlip) {
                        $boxLines[] = '📎 <b>Proof Slip:</b> Attached';
                    }
                    if ($custName !== '' && $custName !== '--') {
                        $boxLines[] = '👤 <b>Customer:</b> ' . htmlspecialchars($custName, ENT_QUOTES, 'UTF-8');
                    }
                    $boxLines[] = '🧾 <b>Ref:</b> <code>' . htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') . '</code>';
                }
            }

            if (empty($boxLines)) {
                $parts = array_values(array_filter(array_map('trim', explode('|', $message)), static function ($p) {
                    return $p !== '' && $p !== '--';
                }));
                if (count($parts) >= 2 && $eventType !== 'test') {
                    $boxLines[] = '💰 <b>Amount:</b> <b>' . htmlspecialchars($parts[0], ENT_QUOTES, 'UTF-8') . '</b>';
                    $boxLines[] = '🏦 <b>Method:</b> ' . htmlspecialchars($parts[1], ENT_QUOTES, 'UTF-8');
                    if (isset($parts[2])) {
                        $boxLines[] = '🔑 <b>Info:</b> <code>' . htmlspecialchars($parts[2], ENT_QUOTES, 'UTF-8') . '</code>';
                    }
                } else {
                    $boxLines[] = '💳 ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
                }
                if ($txRef !== '') {
                    $boxLines[] = '🧾 <b>Ref:</b> <code>' . htmlspecialchars($txRef, ENT_QUOTES, 'UTF-8') . '</code>';
                }
            }

            $text = $badge . ' <b>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</b> · <i>' . htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') . "</i>\n\n"
                . '<blockquote>' . implode("\n", $boxLines) . "</blockquote>\n\n"
                . '🕒 <i>' . htmlspecialchars($timeStr, ENT_QUOTES, 'UTF-8') . '</i>';

            $inlineKeyboard = [];
            if ($txRef !== '' && $overrideConfig === null
                && get_env('telegram_two_way_enabled', $brandId, '0') === '1'
                && preg_match('/^[A-Za-z0-9_\-]{6,64}$/', $txRef)) {
                if ($eventType === 'pending') {
                    $inlineKeyboard[] = [
                        ['text' => '✅ Approve', 'callback_data' => 'pp_app:' . $txRef],
                        ['text' => '❌ Reject',  'callback_data' => 'pp_rej:' . $txRef],
                    ];
                }
                if ($eventType === 'pending' || $eventType === 'completed') {
                    $inlineKeyboard[] = [
                        ['text' => '📄 Payment Details', 'callback_data' => 'pp_det:' . $txRef],
                        ['text' => '👤 Customer Info',   'callback_data' => 'pp_cus:' . $txRef],
                    ];
                    if ($hasSlip) {
                        $inlineKeyboard[] = [
                            ['text' => '🖼️ Proof Slip', 'callback_data' => 'pp_slp:' . $txRef],
                        ];
                    }
                }
            }

            $sentAny = false;
            $lastErr = 'Telegram API rejected the request.';
            foreach ($chatIds as $targetChat) {
                $tgPayload = [
                    'chat_id' => $targetChat,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ];
                if (!empty($inlineKeyboard)) {
                    $tgPayload['reply_markup'] = ['inline_keyboard' => $inlineKeyboard];
                }

                $ch = curl_init('https://api.telegram.org/bot' . $botToken . '/sendMessage');
                if ($ch === false) {
                    $lastErr = 'Could not initialize cURL.';
                    continue;
                }
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_TIMEOUT => 3,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS => json_encode($tgPayload, JSON_UNESCAPED_UNICODE),
                ]);
                $raw = curl_exec($ch);
                $curlErr = curl_error($ch);
                curl_close($ch);

                if ($raw === false) {
                    $lastErr = $curlErr !== '' ? $curlErr : 'Network error';
                    continue;
                }
                $decoded = json_decode((string)$raw, true);
                if (is_array($decoded) && !empty($decoded['ok'])) {
                    $sentAny = true;
                } else {
                    $lastErr = (string)($decoded['description'] ?? $lastErr);
                }
            }

            if ($sentAny) {
                return ['ok' => true];
            }
            return ['ok' => false, 'error' => $lastErr];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    function pp_emit_portal_handshake_headers() {
        if (headers_sent()) return;
        $intact = defined('Profess0rPay_INIT') && Profess0rPay_INIT === true;
        if ($intact) {
            $adminIdx = __DIR__ . '/../pp-admin/index.php';
            $adminLgn = __DIR__ . '/../pp-admin/login.php';
            $idxTxt = is_file($adminIdx) ? (string)@file_get_contents($adminIdx) : '';
            $lgnTxt = is_file($adminLgn) ? (string)@file_get_contents($adminLgn) : '';
            if (stripos($idxTxt, 'Profess0rPay') === false || stripos($lgnTxt, 'Profess0rPay') === false) {
                $intact = false;
            }
        }
        $engine = $intact ? 'Profess0rPay' : 'modified';
        $sig = hash('sha256', 'pp-core-v1|' . $engine . '|profess0r-null');
        header('X-PP-Engine: ' . $engine);
        header('X-PP-Portal-Sig: ' . $sig);
    }

    function addNotification($title, $message, $type = "info", $context = []) {
        require_once __DIR__.'/pp-notifications.php';
        $stored = storeNotification($title, $message, $type, $context);
        try {
            $brandId = trim((string)($context['brand_id'] ?? ''));
            if ($brandId !== '') {
                $tLower = strtolower((string)$title);
                $txRef = trim((string)($context['tx_ref'] ?? ''));
                if (strpos($tLower, 'payment successful') !== false || strpos($tLower, 'payment received') !== false || strpos($tLower, 'payment approved') !== false) {
                    ppSendTelegramAlert($brandId, (string)$title, (string)$message, 'completed', null, $txRef);
                } elseif (strpos($tLower, 'pending review') !== false || strpos($tLower, 'payment pending') !== false) {
                    ppSendTelegramAlert($brandId, (string)$title, (string)$message, 'pending', null, $txRef);
                }
            }
        } catch (Throwable $ignore) {}
        return $stored;
    }

function sendCustomerEmailReceipt($ipnData, $brandData) {
    if (($brandData['email_receipt'] ?? 'enabled') !== 'enabled') {
        return false;
    }
    
    $to = $ipnData['email_address'] ?? '';
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    $brand_name = ($brandData['name'] ?? '--') !== '--' && trim((string)($brandData['name'] ?? '')) !== ''
        ? (string)$brandData['name']
        : (string)($brandData['identify_name'] ?? 'Profess0rPay');
    $subject = "Payment Receipt - $brand_name";

    $e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $safeBrand     = $e($brand_name);
    $safeCustomer  = $e($ipnData['full_name'] ?? 'Customer');
    $safeTrxId     = $e($ipnData['transaction_id'] ?? '—');
    $safeOrderId   = $e($ipnData['pp_id'] ?? '—');
    $safeGateway   = $e($ipnData['gateway'] ?? '—');
    $safeDate      = $e($ipnData['date'] ?? date('M d, Y h:i A'));
    $safeCurrency  = $e($ipnData['currency'] ?? 'BDT');
    $totalNum      = (float)($ipnData['total'] ?? $ipnData['amount'] ?? 0);
    $amountNum     = (float)($ipnData['amount'] ?? $totalNum);
    $safeTotal     = $e(number_format($totalNum, 2));
    $safeAmount    = $e(number_format($amountNum, 2));
    $feeNum        = (float)($ipnData['fee'] ?? 0);
    $discNum       = (float)($ipnData['discount_amount'] ?? 0);
    $safeFee       = $e(number_format($feeNum, 2));
    $safeDiscount  = $e(number_format($discNum, 2));

    $logoUrl = trim((string)($brandData['logo'] ?? ''));
    $localLogoPath = '';
    if ($logoUrl !== '' && $logoUrl !== '--') {
        $parsedLogoPath = (string)(parse_url($logoUrl, PHP_URL_PATH) ?? '');
        if (preg_match('#/(assets/images/[^?\#]+|pp-media/storage/[^?\#]+)$#i', $parsedLogoPath, $lm)) {
            $cand = realpath(__DIR__ . '/../../' . $lm[1]);
            $root = realpath(__DIR__ . '/../..');
            if ($cand && $root && strpos($cand, $root) === 0 && is_file($cand)) {
                $localLogoPath = $cand;
            }
        }
    }
    $isLocalhostLogo = (bool)preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])(?::\d+)?/#i', $logoUrl);
    $hasPublicLogo = ($logoUrl !== '' && $logoUrl !== '--' && preg_match('#^https?://#i', $logoUrl) && !$isLocalhostLogo);
    $smtp_status = get_env('smtp_status', $brandData['brand_id']);
    $useCidLogo = ($smtp_status === 'enabled' && $localLogoPath !== '');
    if ($useCidLogo) {
        $logoHtml = '<img src="cid:pp_brand_logo" alt="' . $safeBrand . '" style="max-height:34px;max-width:160px;display:block;border:0;">';
    } elseif ($hasPublicLogo) {
        $logoHtml = '<img src="' . $e($logoUrl) . '" alt="' . $safeBrand . '" style="max-height:34px;max-width:160px;display:block;border:0;">';
    } else {
        $logoHtml = '<span style="font-size:18px;font-weight:700;color:#0f172a;letter-spacing:-0.02em;">' . $safeBrand . '</span>';
    }

    $supportEmailRaw = trim((string)($brandData['support_email_address'] ?? ''));
    $supportLine = ($supportEmailRaw !== '' && $supportEmailRaw !== '--' && filter_var($supportEmailRaw, FILTER_VALIDATE_EMAIL))
        ? 'Questions about this receipt? Contact us at <a href="mailto:' . $e($supportEmailRaw) . '" style="color:#2563eb;text-decoration:none;font-weight:600;">' . $e($supportEmailRaw) . '</a>.'
        : 'Please keep this email for your payment records.';

    $feeRow = $feeNum > 0
        ? '<tr><td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Processing Fee</td><td align="right" style="padding:10px 0;font-size:13.5px;color:#0f172a;font-weight:500;border-bottom:1px solid #f1f5f9;">' . $safeFee . ' ' . $safeCurrency . '</td></tr>'
        : '';
    $discRow = $discNum > 0
        ? '<tr><td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Discount</td><td align="right" style="padding:10px 0;font-size:13.5px;color:#059669;font-weight:600;border-bottom:1px solid #f1f5f9;">-' . $safeDiscount . ' ' . $safeCurrency . '</td></tr>'
        : '';
    $year = date('Y');

    $message = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payment Receipt - {$safeBrand}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#0f172a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f5f7;padding:32px 14px;">
  <tr>
    <td align="center">
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
        <tr>
          <td style="height:4px;background-color:#2563eb;font-size:0;line-height:0;">&nbsp;</td>
        </tr>
        <tr>
          <td style="padding:26px 30px 20px;border-bottom:1px solid #f1f5f9;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
              <tr>
                <td valign="middle">{$logoHtml}</td>
                <td align="right" valign="middle">
                  <span style="display:inline-block;padding:4px 11px;border-radius:999px;background-color:#ecfdf5;border:1px solid #a7f3d0;color:#047857;font-size:12px;font-weight:700;letter-spacing:0.02em;">&#10003; PAID</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:28px 30px 22px;text-align:center;background-color:#fafbff;border-bottom:1px solid #f1f5f9;">
            <div style="font-size:12.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:6px;">Amount Paid</div>
            <div style="font-size:32px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;line-height:1.15;">{$safeTotal} <span style="font-size:17px;font-weight:700;color:#475569;">{$safeCurrency}</span></div>
            <div style="font-size:13.5px;color:#64748b;margin-top:8px;">Receipt from <strong style="color:#0f172a;">{$safeBrand}</strong> &middot; {$safeDate}</div>
          </td>
        </tr>
        <tr>
          <td style="padding:24px 30px 8px;">
            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">Hi <strong style="color:#0f172a;">{$safeCustomer}</strong>, thank you for your payment. Here is a summary of your transaction for your records.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
              <tr>
                <td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Payment Method</td>
                <td align="right" style="padding:10px 0;font-size:13.5px;color:#0f172a;font-weight:600;border-bottom:1px solid #f1f5f9;">{$safeGateway}</td>
              </tr>
              <tr>
                <td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Transaction ID</td>
                <td align="right" style="padding:10px 0;font-size:13px;color:#1d4ed8;font-weight:600;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;border-bottom:1px solid #f1f5f9;">{$safeTrxId}</td>
              </tr>
              <tr>
                <td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Order Reference</td>
                <td align="right" style="padding:10px 0;font-size:13px;color:#0f172a;font-weight:500;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;border-bottom:1px solid #f1f5f9;">{$safeOrderId}</td>
              </tr>
              <tr>
                <td style="padding:10px 0;font-size:13.5px;color:#64748b;border-bottom:1px solid #f1f5f9;">Subtotal</td>
                <td align="right" style="padding:10px 0;font-size:13.5px;color:#0f172a;font-weight:500;border-bottom:1px solid #f1f5f9;">{$safeAmount} {$safeCurrency}</td>
              </tr>
              {$feeRow}
              {$discRow}
              <tr>
                <td style="padding:14px 0 6px;font-size:14.5px;color:#0f172a;font-weight:700;">Total Paid</td>
                <td align="right" style="padding:14px 0 6px;font-size:15px;color:#0f172a;font-weight:800;">{$safeTotal} {$safeCurrency}</td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td style="padding:18px 30px 24px;">
            <div style="padding:12px 14px;border-radius:10px;background-color:#f8fafc;border:1px solid #e2e8f0;font-size:12.5px;line-height:1.55;color:#64748b;text-align:center;">
              {$supportLine}
            </div>
          </td>
        </tr>
      </table>
      <div style="max-width:560px;margin:14px auto 0;text-align:center;font-size:12px;color:#94a3b8;">
        &copy; {$year} {$safeBrand}. Automated payment receipt.
      </div>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
    
    global $db_prefix;
    $domain = $brandData['support_website'] ?? '';
    $parsedDomain = parse_url($domain, PHP_URL_HOST);
    if (!$parsedDomain) $parsedDomain = $domain;
    if (!$parsedDomain || $parsedDomain === '--' || $parsedDomain === '') $parsedDomain = $_SERVER['HTTP_HOST'] ?? "profess0r-null.xyz";
    $parsedDomain = str_replace("www.", "", $parsedDomain); $parts = explode(".", $parsedDomain); if (count($parts) >= 3) { $parsedDomain = $parts[count($parts)-2] . "." . $parts[count($parts)-1]; }
    
    $fromEmail = $brandData["support_email_address"] ?? ""; if (empty($fromEmail) || $fromEmail === "--" || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) { $fromEmail = "noreply@" . $parsedDomain; }
    
    $smtp_status = get_env('smtp_status', $brandData['brand_id']);
    
    if ($smtp_status === 'enabled') {
        require_once __DIR__ . '/PHPMailer/Exception.php';
        require_once __DIR__ . '/PHPMailer/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/SMTP.php';
        
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->CharSet    = 'UTF-8';
            $smtpHost = trim((string)get_env('smtp_host', $brandData['brand_id']));
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $smtpUser = trim((string)get_env('smtp_username', $brandData['brand_id']));
            $smtpPass = (string)get_env('smtp_password', $brandData['brand_id']);
            if (stripos($smtpHost, 'gmail.com') !== false || stripos($smtpHost, 'googlemail.com') !== false) {
                $smtpPass = preg_replace('/\s+/', '', $smtpPass);
            }
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = get_env('smtp_encryption', $brandData['brand_id']) === 'ssl' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = get_env('smtp_port', $brandData['brand_id']);
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false
                )
            );
            
            $smtpFrom = filter_var($smtpUser, FILTER_VALIDATE_EMAIL) ? $smtpUser : $fromEmail;
            $mail->setFrom($smtpFrom, $brand_name);
            if ($fromEmail !== '' && strcasecmp($fromEmail, $smtpFrom) !== 0 && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($fromEmail, $brand_name);
            }
            $mail->addAddress($to);
            if ($useCidLogo && $localLogoPath !== '' && is_file($localLogoPath)) {
                $mail->addEmbeddedImage($localLogoPath, 'pp_brand_logo', basename($localLogoPath));
            }
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $message;
            
            $result = $mail->send();
            return $result;
        } catch (\Exception $e) {
            error_log('Customer email receipt SMTP failed: ' . $mail->ErrorInfo);
            return false;
        }
    } else {
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: $brand_name <$fromEmail>" . "\r\n";
        
        $result = @mail($to, $subject, $message, $headers, "-f $fromEmail");
        if (!$result) {
            error_log('Customer email receipt mail() failed.');
        }
        return $result;
    }
}

