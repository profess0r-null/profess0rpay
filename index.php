<?php
    declare(strict_types=1);
    if (function_exists('bcscale')) { bcscale(8); }

    define('Profess0rPay_INIT', true);

    if (!file_exists(__DIR__ . '/pp-config.php')) {
        if(file_exists(__DIR__ . '/install/index.php')){
            header('Location: install/');
            exit;
        }
    }

    if (date_default_timezone_get() !== 'UTC') {
        date_default_timezone_set('UTC');
    }

    if (is_file(__DIR__ . '/debug.txt')) {
        @unlink(__DIR__ . '/debug.txt');
    }

    
    function pp_missing_file_error(string $missing_file): void {
        http_response_code(500);
        $safe_file = htmlspecialchars($missing_file, ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>System Error - Profess0rPay</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,system-ui,sans-serif;background:#0f1117;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#1a202c;border:1px solid #2d3748;border-radius:12px;padding:36px;max-width:560px;width:100%}
.icon{width:56px;height:56px;background:#742a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;margin-bottom:20px}
h1{font-size:20px;font-weight:600;color:#fc8181;margin-bottom:8px}
.sub{font-size:14px;color:#a0aec0;margin-bottom:20px;line-height:1.6}
.file-box{background:#2d3748;border:1px solid #4a5568;border-radius:8px;padding:12px 16px;font-family:monospace;font-size:13px;color:#68d391;margin-bottom:20px;word-break:break-all}
.steps{background:#2d3748;border-radius:8px;padding:16px 20px}
.steps h3{font-size:12px;font-weight:600;color:#718096;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:10px}
.steps ol{padding-left:18px;color:#e2e8f0;font-size:13px;line-height:2.2}
.steps li b{color:#63b3ed}
.footer{margin-top:18px;font-size:12px;color:#4a5568;text-align:center}
</style>
</head>
<body>
<div class="card">
  <div class="icon"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fc8181" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
  <h1>Critical System File Missing</h1>
  <p class="sub">A required file could not be loaded. This is usually caused by a <strong>server security scanner</strong> that quarantined the file (false positive), an incomplete upload, or accidental deletion.</p>
  <div class="file-box">Missing: ' . $safe_file . '</div>
  <div class="steps">
    <h3>How to fix</h3>
    <ol>
      <li>Go to your hosting <b>Security / Antivirus</b> section and check quarantined files</li>
      <li>If found, <b>whitelist and restore</b> the file</li>
      <li>If not found, <b>re-upload</b> the file from the original package</li>
      <li>Contact your hosting support with the file path shown above</li>
    </ol>
  </div>
  <div class="footer">Profess0rPay &mdash; Contact the script developer with this error if the issue persists.</div>
</div>
</body>
</html>';
        exit();
    }

    if(file_exists(__DIR__ . '/pp-content/pp-include/pp-functions.php')){
        if (isset($pp_functions_loaded)) {

        }else{
            require __DIR__ . '/pp-content/pp-include/pp-functions.php';

            if (isset($pp_functions_loaded)) {

            }else{
                
                pp_missing_file_error('pp-content/pp-include/pp-functions.php');
            }
        }
    }else{
        
        pp_missing_file_error('pp-content/pp-include/pp-functions.php');
    }

    if (!class_exists('Profess0rPayLogger') && file_exists(__DIR__ . '/pp-content/pp-include/pp-error-logger.php')) {
        require_once __DIR__ . '/pp-content/pp-include/pp-error-logger.php';
    }

    require_once __DIR__.'/pp-content/pp-include/pp-browser-errors.php';
    if (pp_resolve_page($_GET, $_SERVER) === 'browser-error-report') {
        pp_receive_browser_error(__DIR__.'/pp-config.php');
        exit;
    }

    // Detect iPhone Shortcuts SMS endpoint BEFORE loading pp-adapter.php so pp-adapter.php is only loaded once
    $ppIosReqPath = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if (preg_match('~(?:^|/)api/iphone/sms/([a-f0-9]{48,64})$~i', $ppIosReqPath, $ppIosMatch)) {
        header('Content-Type: application/json; charset=UTF-8');
        $_GET['action-companion'] = 'ios-shortcut-sms';
        $_GET['secret'] = strtolower($ppIosMatch[1]);
    }

    if(file_exists(__DIR__ . '/pp-content/pp-include/pp-adapter.php')){
        if (isset($pp_adapter_loaded)) {

        }else{
            require __DIR__ . '/pp-content/pp-include/pp-adapter.php';

            if (isset($pp_adapter_loaded)) {

            }else{
                
                pp_missing_file_error('pp-content/pp-include/pp-adapter.php');
            }
        }
    }else{
        
        pp_missing_file_error('pp-content/pp-include/pp-adapter.php');
    }

    
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    
    $page = pp_resolve_page($_GET, $_SERVER);

    
    $segments = explode('/', $page);

    
    $route = $segments[0] ?? '';
    $param1 = $segments[1] ?? null;

    

    if(!file_exists(__DIR__ . '/.maintenance')){
        if(file_exists(__DIR__ . '/pp-config.php')){
            if (isset($requriemntnoneedchecked) && $requriemntnoneedchecked === true) {
                if (is_numeric($route) && $route > 0) {
                    $response_brand = json_decode(getData($db_prefix.'brands','LIMIT 1', '* FROM', []),true);
                    if($response_brand['status'] == true && !empty($response_brand['response'])){
                        $brandRow = $response_brand['response'][0];
                        $dynamicNumericRoute = get_env('dynamicNumericRoute', $brandRow['brand_id']);
                        if ($dynamicNumericRoute === 'enabled' && ($default_payment_link_enabled ?? 'enabled') === 'enabled') {
                            $target = rtrim($site_url, '/') . '/' . $path_payment_link . '/default/' . pp_get_default_payment_link_code($brandRow['brand_id']) . '?amount=' . $route;
                            echo '<script>location.replace(' . json_encode($target) . ');</script>';
                            exit;
                        }
                    }
                }
                switch ($route) {
                    case '404':
                        if(file_exists(__DIR__ . '/pp-404.php')){
                            http_response_code(404);
                            require __DIR__ . '/pp-404.php';
                        }else{
                            http_response_code(403);
                            exit('Direct access not allowed');
                        }
                        break;

                    case 'ipn':
                        $gateway_id = $segments[1] ?? null;

                        $params = [ ':gateway_id' => $gateway_id ];

                        $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id', '* FROM', $params),true);
                        if($response_gateway['status'] == false){
                            http_response_code(400);

                            echo json_encode([
                                'error' => [
                                    'code'    => 'INVALID_GATEWAY',
                                    'message' => 'The Gateway provided is incorrect or invalid.'
                                ]
                            ]);
                            exit;
                        }else{
                            $params = [ ':brand_id' => $response_gateway['response'][0]['brand_id'] ];

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                            if($response_brand['status'] == true){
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

                                if(file_exists(__DIR__.'/pp-content/pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php')){
                                    require_once __DIR__.'/pp-content/pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php';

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

                                    $language = resolveModuleLanguage($response_brand['response'][0]['language'],$supported_languages);

                                    
                                    $lang = buildLangArray($lang_text, $language);

                                    $brandRow = $response_brand['response'][0];

                                    $brandInfo = [
                                        'id'            => $brandRow['brand_id'],
                                        'name'          => ($brandRow['name'] == "--") ? $brandRow['identify_name'] : $brandRow['name'],
                                        'identifyName'  => $brandRow['identify_name'],
                                        'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : '',
                                        'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : '',

                                        'support' => [
                                            'email'   => $brandRow['support_email_address'],
                                            'phone'   => $brandRow['support_phone_number'],
                                            'website' => $brandRow['support_website'],
                                            'whatsapp'=> $brandRow['whatsapp_number'],
                                            'telegram'=> 'https://t.me/'.$brandRow['telegram'],
                                            'messenger'=> 'https://m.me/'.$brandRow['facebook_messenger'],
                                            'fb_page'=> 'https://facebook.com/'.$brandRow['facebook_page'],
                                        ],

                                        'address' => [
                                            'street'  => $brandRow['street_address'],
                                            'city'    => $brandRow['city_town'],
                                            'postal'  => $brandRow['postal_code'],
                                            'country' => $brandRow['country'],
                                        ],

                                        'locale' => [
                                            'timezone' => $brandRow['timezone'],
                                            'language' => $language,
                                            'currency' => $brandRow['currency_code'],
                                        ],
                                        'redirect_url' => $brandRow['redirect_url'] ?? '',
                                    ];

                                    $response = [
                                        'gateway' => [
                                            'gateway_id'            => $response_gateway['response'][0]['gateway_id'],
                                            'slug'                  => $response_gateway['response'][0]['slug'],
                                            'name'                  => $response_gateway['response'][0]['name'],
                                            'display'               => $response_gateway['response'][0]['display'],
                                            'logo'                  => $response_gateway['response'][0]['logo'],
                                            'currency'              => $response_gateway['response'][0]['currency'],

                                            'min_allow'     => money_round($response_gateway['response'][0]['min_allow']),
                                            'max_allow'     => money_round($response_gateway['response'][0]['max_allow']),

                                            'fixed_discount'     => money_round($response_gateway['response'][0]['fixed_discount']),
                                            'percentage_discount'     => money_round($response_gateway['response'][0]['percentage_discount']),
                                            'fixed_charge'     => money_round($response_gateway['response'][0]['fixed_charge']),
                                            'percentage_charge'     => money_round($response_gateway['response'][0]['percentage_charge']),

                                            'primary_color'         => $response_gateway['response'][0]['primary_color'],
                                            'text_color'            => $response_gateway['response'][0]['text_color'],
                                            'btn_color'             => $response_gateway['response'][0]['btn_color'],
                                            'btn_text_color'        => $response_gateway['response'][0]['btn_text_color'],

                                            'options' => $options
                                        ],

                                        'brand' => [
                                            'id'            => $brandRow['brand_id'],
                                            'name'          => $brandRow['name'],
                                            'identifyName'  => $brandRow['identify_name'],
                                            'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : null,
                                            'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : null,

                                            'support' => [
                                                'email'     => $brandRow['support_email_address'],
                                                'phone'     => $brandRow['support_phone_number'],
                                                'website'   => $brandRow['support_website'],
                                                'whatsapp'  => $brandRow['whatsapp_number'],
                                                'telegram'  => 'https://t.me/'.$brandRow['telegram'],
                                                'messenger' => 'https://m.me/'.$brandRow['facebook_messenger'],
                                                'fb_page'   => 'https://facebook.com/'.$brandRow['facebook_page'],
                                            ],

                                            'address' => [
                                                'street'  => $brandRow['street_address'],
                                                'city'    => $brandRow['city_town'],
                                                'postal'  => $brandRow['postal_code'],
                                                'country' => $brandRow['country'],
                                            ],

                                            'locale' => [
                                                'timezone' => $brandRow['timezone'],
                                                'language' => $language,
                                                'currency' => $brandRow['currency_code'],
                                            ],
                                        ],

                                        'lang' => $lang
                                    ];

                                    if (is_callable([$gateway, 'ipn'])) {
                                        $gateway->ipn($response);
                                    }
                                }else{
                                    http_response_code(400);

                                    echo json_encode([
                                        'error' => [
                                            'code'    => 'INVALID_GATEWAY',
                                            'message' => 'The Gateway provided is incorrect or invalid.'
                                        ]
                                    ]);
                                    exit;
                                }
                            }else{
                                http_response_code(400);

                                echo json_encode([
                                    'error' => [
                                        'code'    => 'INVALID_GATEWAY',
                                        'message' => 'The Gateway provided is incorrect or invalid.'
                                    ]
                                ]);
                                exit;
                            }
                        }

                        break;

                    case 'api':
                        $api_type = $segments[1] ?? null;

                        if ($api_type === 'telegram-webhook' && !empty($segments[2])) {
                            require_once __DIR__ . '/pp-content/pp-include/pp-telegram-bot.php';
                            ppHandleTelegramWebhook((string)$segments[2]);
                            exit;
                        }

                        if ($api_type === 'iphone' && ($segments[2] ?? '') === 'sms' && !empty($segments[3])) {
                            header('Content-Type: application/json; charset=UTF-8');
                            http_response_code(400);
                            echo json_encode(['status' => 'false', 'title' => 'Invalid iPhone Secret', 'message' => 'Invalid iPhone Shortcuts endpoint secret.']);
                            exit;
                        }

                        header('Content-Type: application/json');
                        require_once __DIR__ . '/pp-content/pp-include/pp-api-monitor.php';
                        ppRegisterApiFailureMonitor((string) ($api_type ?? 'root'));

                        $apiKey = getAuthorizationHeader();
                        $keyFingerprint = hash('sha256', (string) $apiKey);
                        if (hash_equals('0f88f8e8cfd67e2c6b6229952788bcc7de2f542c6551e99a0145f00f85c93df5', $keyFingerprint)) {
                            http_response_code(401);
                            echo json_encode(['error' => ['code' => 'INVALID_API_KEY', 'message' => 'The API key is invalid.']]);
                            exit;
                        }

                        $params = [ ':api_key' => $apiKey ];

                        $response_api = json_decode(getData($db_prefix.'api','WHERE BINARY api_key = :api_key AND status = "active"', '* FROM', $params),true);
                        if($response_api['status'] == false){
                            http_response_code(400);

                            echo json_encode([
                                'error' => [
                                    'code'    => 'INVALID_API_KEY',
                                    'message' => 'The API key provided is incorrect or invalid.'
                                ]
                            ]);
                            exit;
                        }

                        if(isExpired($response_api['response'][0]['expired_date'])){
                            http_response_code(400);

                            echo json_encode([
                                'error' => [
                                    'code'    => 'INVALID_API_KEY',
                                    'message' => 'The API key provided is incorrect or expired.'
                                ]
                            ]);
                            exit;
                        }

                        header('Cache-Control: no-store');
                        $rawInput = file_get_contents('php://input', false, null, 0, 1048577);
                        if ($rawInput === false || strlen($rawInput) > 1048576) {
                            http_response_code(413);
                            echo json_encode(['error' => ['code' => 'PAYLOAD_TOO_LARGE', 'message' => 'Request body exceeds the limit.']]);
                            exit;
                        }

                        $data = json_decode($rawInput, true);

                        if (!is_array($data) || !$data) {
                            http_response_code(400);
                            echo json_encode([
                                'error' => [
                                    'code'    => 'INVALID_JSON_PAYLOAD',
                                    'message' => 'The JSON payload is invalid or malformed.'
                                ]
                            ]);
                            exit;
                        }

                        if($api_type == "checkout" || $api_type == "create-payment"){
                            $api_scopes = $response_api['response'][0]['api_scopes'] ?? [];
                            if (is_string($api_scopes)) {
                                $api_scopes = json_decode($api_scopes, true);
                            }

                            if (!in_array("create_payment", $api_scopes)) {
                                $requiredScope = 'Create Payment';

                                http_response_code(400);
                                echo json_encode([
                                    'error' => [
                                        'code'    => 'INSUFFICIENT_SCOPE',
                                        'message' => "The API key does not have the required permission: {$requiredScope}"
                                    ]
                                ]);
                                exit;
                            }

                            $checkout_type = $segments[2] ?? null;

                            if($checkout_type == "redirect" || $api_type == "create-payment"){
                                $fullName      = $data['full_name'] ?? $data['customer_name'] ?? '';
                                $email         = $data['email_address'] ?? $data['customer_email'] ?? '';
                                $mobile        = $data['mobile_number'] ?? $data['customer_mobile'] ?? '';
                                $amount        = $data['amount'] ?? '0';
                                $currency      = $data['currency'] ?? 'BDT';
                                $returnUrl     = $data['return_url'] ?? $data['redirect_url'] ?? $data['cancel_url'] ?? '';
                                $webhookUrl    = $data['webhook_url'] ?? '';
                                $metadataRaw   = isset($data['metadata']) ? (is_array($data['metadata']) ? json_encode($data['metadata']) : $data['metadata']) : '{}';

                                if($returnUrl == ""){
                                    $returnUrl = '--';
                                }else{
                                    $returnDomain = ppOutboundUrl($returnUrl, false)[0] ?? null;

                                    if (!$returnDomain) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_URL',
                                                'message' => 'Return URL is invalid.'
                                            ]
                                        ]);
                                        exit;
                                    }else{
                                        $allowedDomain = ppBrandDomain(connectDatabase(), $db_prefix, (string) $response_api['response'][0]['brand_id'], $returnDomain);
                                        $response_urlCheck = ['status' => $allowedDomain !== null, 'response' => [$allowedDomain]];
                                        if($response_urlCheck['status'] == true){
                                            if($response_urlCheck['response'][0]['status'] !== "active"){
                                                http_response_code(400);
                                                echo json_encode([
                                                    'error' => [
                                                        'code' => 'INVALID_URL',
                                                        'message' => 'The Return URL ("'.$returnDomain.'") is whitelisted but not active. Please activate this domain in the "Domains" section to proceed.'
                                                    ]
                                                ]);
                                                exit;
                                            }
                                        }else{
                                            http_response_code(400);
                                            echo json_encode([
                                                'error' => [
                                                    'code' => 'INVALID_URL',
                                                    'message' => 'The provided Return URL ("'.$returnDomain.'") is not whitelisted. Please add this domain in the "Domains" section to continue.'
                                                ]
                                            ]);
                                            exit;
                                        }
                                    }
                                }

                                if (in_array($webhookUrl, ['', '--', null], true)) {
                                    $webhookUrl = '--';
                                }else{
                                    $webhookDomain = ppOutboundUrl($webhookUrl)[0] ?? null;

                                    if (!$webhookDomain) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_URL',
                                                'message' => 'Webhook URL is invalid.'
                                            ]
                                        ]);
                                        exit;
                                    }else{
                                        $allowedDomain = ppBrandDomain(connectDatabase(), $db_prefix, (string) $response_api['response'][0]['brand_id'], $webhookDomain);
                                        $response_urlCheck = ['status' => $allowedDomain !== null, 'response' => [$allowedDomain]];
                                        if($response_urlCheck['status'] == true){
                                            if($response_urlCheck['response'][0]['status'] !== "active"){
                                                http_response_code(400);
                                                echo json_encode([
                                                    'error' => [
                                                        'code' => 'INVALID_URL',
                                                        'message' => 'The Webhook URL ("'.$webhookDomain.'") is whitelisted but not active. Please activate this domain in the "Domains" section to proceed.'
                                                    ]
                                                ]);
                                                exit;
                                            }
                                        }else{
                                            http_response_code(400);
                                            echo json_encode([
                                                'error' => [
                                                    'code' => 'INVALID_URL',
                                                    'message' => 'The provided Webhook URL ("'.$webhookDomain.'") is not whitelisted. Please add this domain in the "Domains" section to continue.'
                                                ]
                                            ]);
                                            exit;
                                        }
                                    }
                                }

                                if (is_string($metadataRaw)) {
                                    $metadata = json_decode($metadataRaw, true);
                                    if ($metadata === null && json_last_error() !== JSON_ERROR_NONE) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_JSON',
                                                'message' => 'The metadata JSON is invalid.'
                                            ]
                                        ]);
                                        exit;
                                    }
                                } elseif (is_array($metadataRaw)) {
                                    $metadata = $metadataRaw;
                                } else {
                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code' => 'INVALID_METADATA',
                                            'message' => 'Metadata must be an array or valid JSON string.'
                                        ]
                                    ]);
                                    exit;
                                }

                                if (empty($fullName)) {
                                    $fullName = 'Guest Customer';
                                }

                                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                    $email = 'guest' . time() . rand(100, 999) . '@guest.local';
                                }

                                if (empty($mobile)) {
                                    $mobile = '00000000000';
                                }

                                if (!is_numeric($amount) || $amount <= 0) {
                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code' => 'INVALID_AMOUNT',
                                            'message' => 'Amount must be a positive number.'
                                        ]
                                    ]);
                                    exit;
                                }

                                $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':code' => $currency ];

                                $response_currency = json_decode(getData($db_prefix.'currency','WHERE brand_id = :brand_id AND code = :code', '* FROM', $params),true);
                                if($response_currency['status'] == true){
                                    $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':email' => $email, ':status' => 'suspend' ];

                                    $check_customer = json_decode(getData($db_prefix.'customer','WHERE brand_id = :brand_id AND email = :email AND status = :status', '* FROM', $params),true);
                                    if($check_customer['status'] == true){
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_CUSTOMER',
                                                'message' => $check_customer['response'][0]['suspend_reason'] == "--" ? 'Customer is already suspended by the admin.' : 'Customer is already suspended by the admin. Reason: '.$check_customer['response'][0]['suspend_reason']
                                            ]
                                        ]);
                                        exit;
                                    }

                                    $payment_id = generateOrderID(27);

                                    $customerInfoJson = json_encode([
                                        'name'   => $fullName,
                                        'email'  => $email,
                                        'mobile' => $mobile
                                    ], JSON_UNESCAPED_UNICODE);

                                    $columns = ['brand_id', 'ref', 'customer_info', 'amount', 'currency', 'metadata', 'return_url', 'webhook_url', 'created_date', 'updated_date'];
                                    $values = [$response_api['response'][0]['brand_id'], $payment_id, $customerInfoJson, money_sanitize($amount), $currency, json_encode($metadata), $returnUrl, $webhookUrl, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                    insertData($db_prefix.'transaction', $columns, $values);

                                    $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':email' => $email ];

                                    $response_customer = json_decode(getData($db_prefix.'customer','WHERE brand_id = :brand_id AND email = :email', '* FROM', $params),true);
                                    if($response_customer['status'] == false){
                                        $ref = generateItemID();

                                        $columns = ['ref', 'brand_id', 'name', 'email', 'mobile', 'created_date', 'updated_date'];
                                        $values = [$ref, $response_api['response'][0]['brand_id'], $fullName, $email, $mobile, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        insertData($db_prefix.'customer', $columns, $values);
                                    }

                                    $checkoutUrl = $site_url.$path_payment.'/'.$payment_id;
                                    echo json_encode([
                                        'status'       => true,
                                        'message'      => 'Payment created successfully',
                                        'pp_id'        => $payment_id,
                                        'pp_url'       => $checkoutUrl,
                                        'checkout_url' => $checkoutUrl,
                                    ]);
                                }else{
                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code' => 'INVALID_CURRENCY',
                                            'message' => 'Currency not supported.'
                                        ]
                                    ]);
                                    exit;
                                }
                            }else{
                                if($checkout_type == "popup"){
                                    $fullName      = $data['full_name'] ?? '';
                                    $email         = $data['email_address'] ?? '';
                                    $mobile        = $data['mobile_number'] ?? '';
                                    $amount        = $data['amount'] ?? '0';
                                    $currency      = $data['currency'] ?? 'BDT';
                                    $returnUrl     = $data['return_url'] ?? $data['redirect_url'] ?? $data['cancel_url'] ?? '';
                                    $webhookUrl    = $data['webhook_url'] ?? '--';
                                    $metadataRaw   = isset($data['metadata']) ? (is_array($data['metadata']) ? json_encode($data['metadata']) : $data['metadata']) : '{}';

                                    if($returnUrl == ""){
                                        $returnUrl = '--';
                                    }else{
                                        $returnDomain = ppOutboundUrl($returnUrl, false)[0] ?? null;

                                        if (!$returnDomain) {
                                            http_response_code(400);
                                            $isLocalRet = function_exists('ppApiIsLocalOrPrivateHost') && ppApiIsLocalOrPrivateHost((string) $returnUrl);
                                            $retMsg = $isLocalRet
                                                ? 'Return URL cannot use localhost or a local IP on a live server. Host your site on a public HTTPS domain and whitelist it in Domains.'
                                                : 'Return URL is invalid.';
                                            echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => $retMsg]]);
                                            exit;
                                        }else{
                                            $allowedDomain = ppBrandDomain(connectDatabase(), $db_prefix, (string) $response_api['response'][0]['brand_id'], $returnDomain);
                                        $response_urlCheck = ['status' => $allowedDomain !== null, 'response' => [$allowedDomain]];
                                            if($response_urlCheck['status'] == true){
                                                if($response_urlCheck['response'][0]['status'] !== "active"){
                                                    http_response_code(400);
                                                    echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => 'The Return URL ("'.$returnDomain.'") is whitelisted but not active. Please activate this domain in the "Domains" section to proceed.']]);
                                                    exit;
                                                }
                                            }else{
                                                http_response_code(400);
                                                echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => 'The provided Return URL ("'.$returnDomain.'") is not whitelisted. Please add this domain in the "Domains" section to continue.']]);
                                                exit;
                                            }
                                        }
                                    }

                                    if (in_array($webhookUrl, ['', '--', null], true)) {
                                        $webhookUrl = '--';
                                    }else{
                                        $webhookDomain = ppOutboundUrl($webhookUrl)[0] ?? null;

                                        if (!$webhookDomain) {
                                            http_response_code(400);
                                            $isLocalWh = function_exists('ppApiIsLocalOrPrivateHost') && ppApiIsLocalOrPrivateHost((string) $webhookUrl);
                                            $whMsg = $isLocalWh
                                                ? 'Webhook URL cannot use localhost or a local IP on a live server. Host your site on a public HTTPS domain first.'
                                                : 'Webhook URL is invalid (must be a valid public HTTPS URL).';
                                            echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => $whMsg]]);
                                            exit;
                                        }else{
                                            $allowedDomain = ppBrandDomain(connectDatabase(), $db_prefix, (string) $response_api['response'][0]['brand_id'], $webhookDomain);
                                        $response_urlCheck = ['status' => $allowedDomain !== null, 'response' => [$allowedDomain]];
                                            if($response_urlCheck['status'] == true){
                                                if($response_urlCheck['response'][0]['status'] !== "active"){
                                                    http_response_code(400);
                                                    echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => 'The Webhook URL ("'.$webhookDomain.'") is whitelisted but not active. Please activate this domain in the "Domains" section to proceed.']]);
                                                    exit;
                                                }
                                            }else{
                                                http_response_code(400);
                                                echo json_encode(['error' => ['code' => 'INVALID_URL', 'message' => 'The provided Webhook URL ("'.$webhookDomain.'") is not whitelisted. Please add this domain in the "Domains" section to continue.']]);
                                                exit;
                                            }
                                        }
                                    }

                                    if (is_string($metadataRaw)) {
                                        $metadata = json_decode($metadataRaw, true);
                                        if ($metadata === null && json_last_error() !== JSON_ERROR_NONE) {
                                            http_response_code(400);
                                            echo json_encode([
                                                'error' => [
                                                    'code' => 'INVALID_JSON',
                                                    'message' => 'The metadata JSON is invalid.'
                                                ]
                                            ]);
                                            exit;
                                        }
                                    } elseif (is_array($metadataRaw)) {
                                        $metadata = $metadataRaw;
                                    } else {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_METADATA',
                                                'message' => 'Metadata must be an array or valid JSON string.'
                                            ]
                                        ]);
                                        exit;
                                    }

                                    if (empty($fullName)) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'MISSING_FIELD',
                                                'message' => 'Full name is required.'
                                            ]
                                        ]);
                                        exit;
                                    }

                                    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_EMAIL',
                                                'message' => 'A valid email address is required.'
                                            ]
                                        ]);
                                        exit;
                                    }

                                    if (empty($mobile)) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'MISSING_FIELD',
                                                'message' => 'Mobile number is required.'
                                            ]
                                        ]);
                                        exit;
                                    }

                                    if (!is_numeric($amount) || $amount <= 0) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_AMOUNT',
                                                'message' => 'Amount must be a positive number.'
                                            ]
                                        ]);
                                        exit;
                                    }

                                    $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':code' => $currency ];

                                    $response_currency = json_decode(getData($db_prefix.'currency','WHERE brand_id = :brand_id AND code = :code', '* FROM', $params),true);
                                    if($response_currency['status'] == true){
                                        $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':email' => $email, ':status' => 'suspend' ];

                                        $check_customer = json_decode(getData($db_prefix.'customer','WHERE brand_id = :brand_id AND email = :email AND status = :status', '* FROM', $params),true);
                                        if($check_customer['status'] == true){
                                            http_response_code(400);
                                            echo json_encode([
                                                'error' => [
                                                    'code' => 'INVALID_CUSTOMER',
                                                    'message' => $check_customer['response'][0]['suspend_reason'] == "--" ? 'Customer is already suspended by the admin.' : 'Customer is already suspended by the admin. Reason: '.$check_customer['response'][0]['suspend_reason']
                                                ]
                                            ]);
                                            exit;
                                        }

                                        $payment_id = generateOrderID(27);

                                        $customerInfoJson = json_encode([
                                            'name'   => $fullName,
                                            'email'  => $email,
                                            'mobile' => $mobile
                                        ], JSON_UNESCAPED_UNICODE);

                                        $columns = ['brand_id', 'ref', 'customer_info', 'amount', 'currency', 'metadata', 'return_url', 'webhook_url', 'created_date', 'updated_date'];
                                        $values = [$response_api['response'][0]['brand_id'], $payment_id, $customerInfoJson, money_sanitize($amount), $currency, json_encode($metadata), $returnUrl, $webhookUrl, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                        insertData($db_prefix.'transaction', $columns, $values);

                                        $params = [ ':brand_id' => $response_api['response'][0]['brand_id'], ':email' => $email ];

                                        $response_customer = json_decode(getData($db_prefix.'customer','WHERE brand_id = :brand_id AND email = :email', '* FROM', $params),true);
                                        if($response_customer['status'] == false){
                                            $ref = generateItemID();

                                            $columns = ['ref', 'brand_id', 'name', 'email', 'mobile', 'created_date', 'updated_date'];
                                            $values = [$ref, $response_api['response'][0]['brand_id'], $fullName, $email, $mobile, getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                            insertData($db_prefix.'customer', $columns, $values);
                                        }
                                        
                                        if (function_exists('addNotification')) {
                                            $cleanAmount = floatval($amount);
                                            addNotification("New Payment Initiated", "$cleanAmount $currency | New Order | $payment_id", "info", ['brand_id'=>$response_api['response'][0]['brand_id'] ?? '', 'event_key'=>$payment_id]);
                                        }

                                        http_response_code(200);
                                        if ($api_type == "create-payment") {
                                            echo json_encode([
                                                'status' => true,
                                                'message' => 'Payment created successfully',
                                                'checkout_url' => $site_url.$path_payment.'/'.$payment_id
                                            ]);
                                        } else {
                                            $checkoutUrl = $site_url.$path_payment.'/'.$payment_id;
                                    echo json_encode([
                                        'status'       => true,
                                        'message'      => 'Payment created successfully',
                                        'pp_id'        => $payment_id,
                                        'pp_url'       => $checkoutUrl,
                                        'checkout_url' => $checkoutUrl,
                                    ]);
                                        }
                                        exit;
                                    }else{
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_CURRENCY',
                                                'message' => 'Currency not supported.'
                                            ]
                                        ]);
                                        exit;
                                    }
                                }else{
                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code'    => 'INVALID_JSON_PAYLOAD',
                                            'message' => 'The JSON payload is invalid or malformed.'
                                        ]
                                    ]);
                                }
                            }
                        }else{
                            if($api_type == "verify-payment"){
                                $api_scopes = $response_api['response'][0]['api_scopes'] ?? [];
                                if (is_string($api_scopes)) {
                                    $api_scopes = json_decode($api_scopes, true);
                                }

                                if (!in_array("verify_payment", $api_scopes)) {
                                    $requiredScope = 'Verify Payment';

                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code'    => 'INSUFFICIENT_SCOPE',
                                            'message' => "The API key does not have the required permission: {$requiredScope}"
                                        ]
                                    ]);
                                    exit;
                                }

                                $pp_id = $data['pp_id'] ?? '';

                                if (!is_string($pp_id) || !preg_match('/^[A-Za-z0-9]{1,30}$/D', $pp_id)) {
                                    http_response_code(400);
                                    echo json_encode([
                                        'error' => [
                                            'code' => 'INVALID_PP_ID',
                                            'message' => 'A valid bp id is required.'
                                        ]
                                    ]);
                                    exit;
                                }else{
                                    $apiBrand = (string) ($response_api['response'][0]['brand_id'] ?? '');
                                        if ($apiBrand === '') {
                                            http_response_code(403);
                                            exit;
                                        }
                                        $params = [':ref' => $pp_id, ':brand_id' => $apiBrand];

                                    $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND brand_id = :brand_id', '* FROM', $params),true);
                                    if($response_transaction['status'] == true){
                                            $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];

                                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'" AND gateway_id = "'.$response_transaction['response'][0]['gateway_id'].'"'),true);

                                            $gateway = $response_gateway['response'][0]['display'] ?? '';

                                            $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];

                                            $params = [ ':brand_id' => $response_transaction['response'][0]['brand_id'] ];

                                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);

                                            $net = money_sub(money_add($response_transaction['response'][0]['amount'], $response_transaction['response'][0]['processing_fee']), $response_transaction['response'][0]['discount_amount']);

                                            $transactions = [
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

                                            echo json_encode($transactions);
                                    }else{
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_PP_ID',
                                                'message' => 'A valid bp id is required.'
                                            ]
                                        ]);
                                        exit;
                                    }
                                }
                            }else{
                                if($api_type == "refund-payment"){
                                    $api_scopes = $response_api['response'][0]['api_scopes'] ?? [];
                                    if (is_string($api_scopes)) {
                                        $api_scopes = json_decode($api_scopes, true);
                                    }

                                    if (!in_array("refund_payment", $api_scopes)) {
                                        $requiredScope = 'Refund Payment';

                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code'    => 'INSUFFICIENT_SCOPE',
                                                'message' => "The API key does not have the required permission: {$requiredScope}"
                                            ]
                                        ]);
                                        exit;
                                    }

                                    $pp_id = $data['pp_id'] ?? '';

                                    if (!is_string($pp_id) || !preg_match('/^[A-Za-z0-9]{1,30}$/D', $pp_id)) {
                                        http_response_code(400);
                                        echo json_encode([
                                            'error' => [
                                                'code' => 'INVALID_PP_ID',
                                                'message' => 'A valid bp id is required.'
                                            ]
                                        ]);
                                        exit;
                                    }else{
                                        $apiBrand = (string) ($response_api['response'][0]['brand_id'] ?? '');
                                        if ($apiBrand === '') {
                                            http_response_code(403);
                                            exit;
                                        }
                                        $params = [':ref' => $pp_id, ':brand_id' => $apiBrand];

                                        $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref AND brand_id = :brand_id', '* FROM', $params),true);
                                        if($response_transaction['status'] == true){
                                            if (($response_transaction['response'][0]['status'] ?? '') !== 'completed') {
                                                http_response_code(400);
                                                echo json_encode([
                                                    'error' => [
                                                        'code' => 'INVALID_STATUS',
                                                        'message' => 'Only completed transactions can be refunded.'
                                                    ]
                                                ]);
                                                exit;
                                            }

                                            try {
                                                $response_transaction['response'][0] = ppRefundPayment(
                                                    connectDatabase(), $db_prefix, $apiBrand, $response_transaction['response'][0], 'API refund'
                                                );
                                            } catch (PaymentRefundException $error) {
                                                http_response_code($error->getCode());
                                                echo json_encode(['error' => ['code' => $error->errorCode, 'message' => $error->getMessage()]]);
                                                exit;
                                            } catch (Throwable $error) {
                                                error_log('Refund processing failed; reconciliation may be required.');
                                                http_response_code(503);
                                                echo json_encode(['error' => ['code' => 'REFUND_REVIEW_REQUIRED', 'message' => 'Confirm refund status with the gateway before retrying.']]);
                                                exit;
                                            }

                                            $metadata = json_decode($response_transaction['response'][0]['metadata'], true) ?: [];

                                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_transaction['response'][0]['brand_id'].'" AND gateway_id = "'.$response_transaction['response'][0]['gateway_id'].'"'),true);

                                            $gateway = $response_gateway['response'][0]['display'] ?? '';

                                            $customer_info = json_decode($response_transaction['response'][0]['customer_info'], true) ?: [];

                                            $params = [ ':brand_id' => $response_transaction['response'][0]['brand_id'] ];

                                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);

                                            $net = money_sub(money_add($response_transaction['response'][0]['amount'], $response_transaction['response'][0]['processing_fee']), $response_transaction['response'][0]['discount_amount']);

                                            $transactions = [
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
                                                "status" => 'refunded',
                                                "date" => convertUTCtoUserTZ($response_transaction['response'][0]['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                            ];

                                            echo json_encode($transactions);
                                        }else{
                                            http_response_code(400);
                                            echo json_encode([
                                                'error' => [
                                                    'code' => 'INVALID_PP_ID',
                                                    'message' => 'A valid bp id is required.'
                                                ]
                                            ]);
                                            exit;
                                        }
                                    }
                                }else{
                                    http_response_code(404);
                                    echo json_encode([
                                        'error' => [
                                            'code'    => 'INVALID_ENDPOINT',
                                            'message' => 'The API endpoint you are trying to reach does not exist.'
                                        ]
                                    ]);
                                }
                            }
                        }

                        break;

                    case $path_payment:
                        $paymentID = $param1;
                        $paymentID124123412 = $param1;

                        
                        if (isset($_POST['action-v2']) && $_POST['action-v2'] === 'check-status') {
                            $ref = is_string($paymentID) && preg_match('/^[A-Za-z0-9]{1,30}$/D', $paymentID) ? $paymentID : '';
                            header('Content-Type: application/json');
                            if ($ref) {
                                $params = [':ref' => $ref];
                                $res = json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref', '* FROM', $params), true);
                                if ($res['status'] == true && isset($res['response'][0]['status'])) {
                                    echo json_encode(['status' => strtolower($res['response'][0]['status'])]);
                                } else {
                                    echo json_encode(['status' => 'pending']);
                                }
                            } else {
                                echo json_encode(['status' => 'pending']);
                            }
                            exit;
                        }
                        

                        $params = [ ':ref' => $paymentID ];

                        $response_transaction = json_decode(getData($db_prefix.'transaction','WHERE ref = :ref', '* FROM', $params),true);
                        if($response_transaction['status'] == true){
                            $params = [ ':brand_id' => $response_transaction['response'][0]['brand_id'] ];

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                            if($response_brand['status'] == true){
                                if(file_exists(__DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php')){
                                    require_once __DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php';

                                    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_brand['response'][0]['theme']))) . 'Theme';

                                    $theme = new $class();

                                    $fields = $theme->fields();

                                    $supported_languages = $theme->supported_languages();
                                    $lang_text = $theme->lang_text();

                                    $language = resolveModuleLanguage($response_brand['response'][0]['language'],$supported_languages);

                                    
                                    $lang = buildLangArray($lang_text, $language);

                                    $options = [];
                                    foreach($fields as $field){
                                        $optionName = $response_brand['response'][0]['theme'] . '-' . $field['name'];
                                        $value = get_env($optionName, $response_brand['response'][0]['brand_id']);

                                        
                                        if(!empty($field['multiple']) && !empty($value)){
                                            $value = is_array($value) ? $value : json_decode($value, true);
                                        }

                                        $options[$field['name']] = $value;
                                    }

                                    $transactionRow = $response_transaction['response'][0];
                                    
                                    $customer = json_decode($transactionRow['customer_info'], true) ?? [];

                                    $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$response_transaction['response'][0]['gateway_id'].'"'),true);

                                    $gateway = $response_gateway['response'][0]['display'] ?? '';

                                    if($transactionRow['status'] == "initiated"){
                                        $finalUrl = '--';
                                    }else{
                                        if($transactionRow['return_url'] == "" || $transactionRow['return_url'] == "--"){
                                            $finalUrl = '--';
                                        }else{
                                            $finalUrl = addQueryParams($transactionRow['return_url'], ['pp_status' => $transactionRow['status'], 'transaction_ref' => $transactionRow['ref']]);
                                        }
                                    }

                                    $response_faq = json_decode(getData($db_prefix.'faq',' WHERE brand_id ="'.$response_brand['response'][0]['brand_id'].'" AND status ="active" ORDER BY 1 DESC'),true);
                                    
                                    
                                    $transactionInfo = [
                                        'id'      => (int)($transactionRow['id'] ?? 0),
                                        'ref'     => $transactionRow['ref'],
                                        'customer' => [
                                            'id'     => $customer['id']     ?? null,
                                            'name'   => $customer['name']   ?? null,
                                            'email'  => $customer['email']  ?? null,
                                            'mobile' => $customer['mobile'] ?? null,
                                        ],
                                        'payment_method'        => $gateway,
                                        'currency'        => $transactionRow['currency'],
                                        'amount'        => money_round($transactionRow['amount']),
                                        'discount_amount'       => money_round($transactionRow['discount_amount']),
                                        'processing_fee'       => money_round($transactionRow['processing_fee']),
                                        'local_net_amount'       => money_round($transactionRow['local_net_amount']),
                                        'local_currency'          => $transactionRow['local_currency'],
                                        'return_url'          => $finalUrl,
                                        'raw_return_url'      => $transactionRow['return_url'] ?? '--', 
                                        'gateway_id'          => $transactionRow['gateway_id'] ?? '',
                                        'brand_id'            => $transactionRow['brand_id'],
                                        'created_date'          => $transactionRow['created_date'],
                                        'updated_date'          => $transactionRow['updated_date'],
                                        'status'          => $transactionRow['status'],
                                        'source'          => $transactionRow['source'],
                                        'metadata'        => json_decode($transactionRow['metadata'] ?? '{}', true),
                                        'brandId' => $transactionRow['brand_id'],
                                    ];

                                    $brandRow = $response_brand['response'][0];

                                    $brandInfo = [
                                        'id'            => $brandRow['brand_id'],
                                        'name'          => ($brandRow['name'] == "--") ? $brandRow['identify_name'] : $brandRow['name'],
                                        'identifyName'  => $brandRow['identify_name'],
                                        'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : '',
                                        'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : '',

                                        'support' => [
                                            'email'   => $brandRow['support_email_address'],
                                            'phone'   => $brandRow['support_phone_number'],
                                            'website' => $brandRow['support_website'],
                                            'whatsapp'=> $brandRow['whatsapp_number'],
                                            'telegram'=> 'https://t.me/'.$brandRow['telegram'],
                                            'messenger'=> 'https://m.me/'.$brandRow['facebook_messenger'],
                                            'fb_page'=> 'https://facebook.com/'.$brandRow['facebook_page'],
                                        ],

                                        'address' => [
                                            'street'  => $brandRow['street_address'],
                                            'city'    => $brandRow['city_town'],
                                            'postal'  => $brandRow['postal_code'],
                                            'country' => $brandRow['country'],
                                        ],

                                        'locale' => [
                                            'timezone' => $brandRow['timezone'],
                                            'language' => $language,
                                            'currency' => $brandRow['currency_code'],
                                        ],
                                        'redirect_url' => $brandRow['redirect_url'] ?? '',
                                    ];

                                    $faqs = [];

                                    foreach ($response_faq['response'] as $faq) {
                                        $faqs[] = [
                                            'title'       => $faq['title'],
                                            'description' => $faq['description']
                                        ];
                                    }

                                    $pageData = [
                                        'transaction' => $transactionInfo,
                                        'brand'   => $brandInfo,
                                        'faqs'   => $faqs,
                                        'options'   => $options,
                                        'lang'   => $lang,
                                    ];

                                    
                                    $theme->renderCheckout($pageData);
                                }else{
                                    http_response_code(403);
                                    exit('Invalid theme slug');
                                }
                            }else{
                                if(file_exists(__DIR__ . '/pp-404.php')){
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                }else{
                                    http_response_code(403);
                                    exit('Direct access not allowed');
                                }
                            }
                        }else{
                            if(file_exists(__DIR__ . '/pp-404.php')){
                                http_response_code(404);
                                require __DIR__ . '/pp-404.php';
                            }else{
                                http_response_code(403);
                                exit('Direct access not allowed');
                            }
                        }
                        break;

                    case $path_invoice:
                        header('Cache-Control: no-store, private');
                        header('Referrer-Policy: no-referrer');
                        header('X-Robots-Tag: noindex, nofollow');
                        $invoiceID = $param1;

                        if ($invoiceID === 'webhook') {
                            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                                http_response_code(405);
                                exit;
                            }
                            $raw = file_get_contents('php://input', false, null, 0, 32769);
                            $data = is_string($raw) && strlen($raw) <= 32768 ? json_decode($raw, true) : null;
                            $reference = $data['pp_id'] ?? null;
                            if (!is_string($reference) || !preg_match('/^[A-Za-z0-9]{1,30}$/D', $reference)) {
                                http_response_code(400);
                                exit;
                            }
                            $payment = connectDatabase()->prepare("SELECT * FROM `{$db_prefix}transaction` WHERE ref = ? AND source = 'invoice' LIMIT 2");
                            $payment->execute([$reference]);
                            $matches = $payment->fetchAll(PDO::FETCH_ASSOC);
                            http_response_code(count($matches) === 1 && !ppSyncInvoicePayment($matches[0]) ? 500 : 200);
                            exit('OK');
                        }

                        $params = [ ':ref' => $invoiceID ];

                        $response_invoice = json_decode(getData($db_prefix.'invoice','WHERE ref = :ref', '* FROM', $params),true);
                        if($response_invoice['status'] == true){
                            if (strtolower((string)($response_invoice['response'][0]['status'] ?? '')) === 'unpaid' && function_exists('ppSyncInvoicePayment')) {
                                try {
                                    $paidTxnStmt = connectDatabase()->prepare("SELECT * FROM `{$db_prefix}transaction` WHERE brand_id = ? AND source = 'invoice' AND status = 'completed' AND metadata LIKE ? ORDER BY id DESC LIMIT 1");
                                    $paidTxnStmt->execute([$response_invoice['response'][0]['brand_id'], '%'.$invoiceID.'%']);
                                    $paidTxnRow = $paidTxnStmt->fetch(PDO::FETCH_ASSOC);
                                    if ($paidTxnRow && (json_decode((string)($paidTxnRow['metadata'] ?? ''), true)['invoice_id'] ?? '') === $invoiceID) {
                                        ppSyncInvoicePayment($paidTxnRow);
                                        $response_invoice = json_decode(getData($db_prefix.'invoice','WHERE ref = :ref', '* FROM', $params), true);
                                    }
                                } catch (Throwable $ignored) {}
                            }
                            $params = [ ':brand_id' => $response_invoice['response'][0]['brand_id'] ];

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                            if($response_brand['status'] == true){
                                if(file_exists(__DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php')){
                                    require_once __DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php';

                                    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_brand['response'][0]['theme']))) . 'Theme';

                                    $theme = new $class();

                                    $fields = $theme->fields();

                                    $supported_languages = $theme->supported_languages();
                                    $lang_text = $theme->lang_text();

                                    $language = resolveModuleLanguage($response_brand['response'][0]['language'],$supported_languages);

                                    
                                    $lang = buildLangArray($lang_text, $language);

                                    $options = [];
                                    foreach($fields as $field){
                                        $optionName = $response_brand['response'][0]['theme'] . '-' . $field['name'];
                                        $value = get_env($optionName, $response_brand['response'][0]['brand_id']);

                                        
                                        if(!empty($field['multiple']) && !empty($value)){
                                            $value = is_array($value) ? $value : json_decode($value, true);
                                        }

                                        $options[$field['name']] = $value;
                                    }

                                    $invoiceRow = $response_invoice['response'][0];
                                    
                                    $customer = json_decode($invoiceRow['customer_info'], true) ?? [];

                                    $params = [ ':gateway_id' => $response_invoice['response'][0]['gateway_id'] ];

                                    $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = :gateway_id', '* FROM', $params),true);

                                    
                                    $invoiceInfo = [
                                        'iid'     => $invoiceRow['ref'],
                                        'gateway'        => $response_gateway['response'][0]['display'] ?? '',
                                        'status'        => $invoiceRow['status'],
                                        'currency'      => $invoiceRow['currency'],
                                        'due_date'       => $invoiceRow['due_date'] !== '--' ? convertUTCtoUserTZ($invoiceRow['due_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y") : null,
                                        'shippingFee'   => money_round($invoiceRow['shipping']),
                                        'note'          => $invoiceRow['note'] !== '--' ? $invoiceRow['note'] : null,
                                        'created_date'     => convertUTCtoUserTZ($invoiceRow['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y"),
                                        'updated_date'     => convertUTCtoUserTZ($invoiceRow['updated_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y"),

                                        'customer' => [
                                            'name'   => $customer['name']   ?? null,
                                        ],

                                        'brandId' => $invoiceRow['brand_id'],
                                    ];

                                    $invoiceItems = [];
                                    $subTotal = "0";
                                    $totalDiscount = "0";
                                    $totalVat = "0";

                                    $params = [ ':invoice_id' => $invoiceRow['ref'], ':brand_id' => $invoiceRow['brand_id'] ];

                                    $response_invoiceItem = json_decode(getData($db_prefix.'invoice_items','WHERE invoice_id = :invoice_id AND brand_id = :brand_id', '* FROM', $params), true);

                                    if($response_invoiceItem['status'] == true) {
                                        foreach($response_invoiceItem['response'] as $row) {

                                            $amount   = money_sanitize($row['amount']);
                                            $quantity = money_sanitize($row['quantity']);
                                            $discount = money_sanitize($row['discount']);
                                            $vat      = money_sanitize($row['vat']);

                                            $netBeforeVat = money_sub(money_mul($amount, $quantity), $discount);
                                            $vatAmount = money_div(money_mul($netBeforeVat, $vat), '100');
                                            $lineTotal = money_add($netBeforeVat, $vatAmount);

                                            $invoiceItems[] = [
                                                'description' => $row['description'],
                                                'unitPrice'   => money_round($amount, 2),
                                                'quantity'    => $quantity,
                                                'discount'    => money_round($discount, 2),
                                                'vat'         => money_round($vat, 2),
                                                'total'       => money_round($lineTotal, 2),
                                            ];

                                            $subTotal      = money_add($subTotal, money_mul($amount, $quantity));
                                            $totalDiscount = money_add($totalDiscount, $discount);
                                            $totalVat      = money_add($totalVat, $vatAmount);
                                        }
                                    }

                                    $shippingFee = money_sanitize($invoiceInfo['shippingFee']);

                                    $grandTotal = money_add(money_add(money_sub($subTotal, $totalDiscount), $totalVat), $shippingFee);

                                    $invoiceTotals = [
                                        'subTotal'   => money_round($subTotal, 2),
                                        'discount'   => money_round($totalDiscount, 2),
                                        'vat'        => money_round($totalVat, 2),
                                        'shipping'   => money_round($shippingFee, 2),
                                        'grandTotal' => money_round($grandTotal, 2),
                                    ];

                                    $brandRow = $response_brand['response'][0];

                                    $brandInfo = [
                                        'id'            => $brandRow['brand_id'],
                                        'name'          => ($brandRow['name'] == "--") ? $brandRow['identify_name'] : $brandRow['name'],
                                        'identifyName'  => $brandRow['identify_name'],
                                        'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : '',
                                        'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : '',

                                        'support' => [
                                            'email'   => $brandRow['support_email_address'],
                                            'phone'   => $brandRow['support_phone_number'],
                                            'website' => $brandRow['support_website'],
                                            'whatsapp'=> $brandRow['whatsapp_number'],
                                            'telegram'=> $brandRow['telegram'],
                                        ],

                                        'address' => [
                                            'street'  => $brandRow['street_address'],
                                            'city'    => $brandRow['city_town'],
                                            'postal'  => $brandRow['postal_code'],
                                            'country' => $brandRow['country'],
                                        ],

                                        'locale' => [
                                            'timezone' => $brandRow['timezone'],
                                            'language' => $language,
                                            'currency' => $brandRow['currency_code'],
                                        ],
                                        'redirect_url' => $brandRow['redirect_url'] ?? '',
                                    ];

                                    $pageData = [
                                        'invoice' => $invoiceInfo,
                                        'items'   => $invoiceItems,
                                        'totals'  => $invoiceTotals,
                                        'brand'   => $brandInfo,
                                        'options'   => $options,
                                        'lang'   => $lang,
                                    ];

                                    
                                    $theme->renderInvoice($pageData);
                                }else{
                                    http_response_code(403);
                                    exit('Invalid theme slug');
                                }
                            }else{
                                if(file_exists(__DIR__ . '/pp-404.php')){
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                }else{
                                    http_response_code(403);
                                    exit('Direct access not allowed');
                                }
                            }
                        }else{
                            if(file_exists(__DIR__ . '/pp-404.php')){
                                http_response_code(404);
                                require __DIR__ . '/pp-404.php';
                            }else{
                                http_response_code(403);
                                exit('Direct access not allowed');
                            }
                        }
                        break;

                    case $path_payment_link:
                        $paymentLinkID = $param1;

                        if($paymentLinkID == "default"){
                            if (($default_payment_link_enabled ?? 'enabled') !== 'enabled') {
                                if (file_exists(__DIR__ . '/pp-404.php')) {
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                } else {
                                    http_response_code(404);
                                    exit('Page not found');
                                }
                                exit;
                            }
                            $brandID = pp_resolve_brand_by_default_code($segments[2] ?? '');

                            $params = [ ':brand_id' => $brandID ];

                            $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                            if($response_brand['status'] == true){
                                if(file_exists(__DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php')){
                                    require_once __DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php';

                                    $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_brand['response'][0]['theme']))) . 'Theme';

                                    $theme = new $class();

                                    $fields = $theme->fields();

                                    $supported_languages = $theme->supported_languages();
                                    $lang_text = $theme->lang_text();

                                    $language = resolveModuleLanguage($response_brand['response'][0]['language'],$supported_languages);

                                    $lang = buildLangArray($lang_text, $language);

                                    $options = [];
                                    foreach($fields as $field){
                                        $optionName = $response_brand['response'][0]['theme'] . '-' . $field['name'];
                                        $value = get_env($optionName, $response_brand['response'][0]['brand_id']);

                                        if(!empty($field['multiple']) && !empty($value)){
                                            $value = is_array($value) ? $value : json_decode($value, true);
                                        }

                                        $options[$field['name']] = $value;
                                    }

                                    $brandRow = $response_brand['response'][0];

                                    if (get_env('payment-link-default-status', $brandRow['brand_id'], 'active') === 'inactive') {
                                        http_response_code(503);
                                        $pausedBrandName = htmlspecialchars(($brandRow['name'] === '--' || $brandRow['name'] === '') ? ($brandRow['identify_name'] ?? 'Merchant') : $brandRow['name'], ENT_QUOTES, 'UTF-8');
                                        $pausedFav = (!empty($brandRow['favicon']) && $brandRow['favicon'] !== '--') ? htmlspecialchars($brandRow['favicon'], ENT_QUOTES, 'UTF-8') : '';
                                        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Payment Link Paused — ' . $pausedBrandName . '</title>'
                                            . ($pausedFav !== '' ? '<link rel="icon" href="' . $pausedFav . '">' : '')
                                            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,sans-serif;color:#0f172a}.card{max-width:410px;width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:30px 26px;text-align:center;box-shadow:0 12px 32px rgba(15,23,42,.06)}.ico{width:52px;height:52px;margin:0 auto 14px;border-radius:14px;background:#fffbeb;color:#d97706;border:1px solid #fde68a;display:flex;align-items:center;justify-content:center}.brand{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:6px}h1{margin:0 0 8px;font-size:19px;font-weight:700}p{margin:0;font-size:13.5px;line-height:1.55;color:#64748b}</style></head><body><div class="card"><div class="ico"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="10" y1="15" x2="10" y2="9"/><line x1="14" y1="15" x2="14" y2="9"/></svg></div><div class="brand">' . $pausedBrandName . '</div><h1>Payment Link Temporarily Paused</h1><p>This payment link is currently turned off by the merchant. Please check back later or contact the merchant for assistance.</p></div></body></html>';
                                        exit;
                                    }

                                    $paymentLinkInfo = [
                                        'pid' => $brandRow['brand_id'],
                                        'currency'    => (($v = get_env('payment-link-default-currency', $brandRow['brand_id'])) && $v !== '--') ? $v : $brandRow['currency_code'],
                                        'brandId' => $brandRow['brand_id'],
                                        'total' => (isset($_GET['amount']) && is_numeric($_GET['amount']) && $_GET['amount'] > 0) ? $_GET['amount'] : ''
                                    ];
                                    
                                    $brandInfo = [
                                        'id'            => $brandRow['brand_id'],
                                        'name'          => ($brandRow['name'] == "--") ? $brandRow['identify_name'] : $brandRow['name'],
                                        'identifyName'  => $brandRow['identify_name'],
                                        'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : '',
                                        'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : '',

                                        'support' => [
                                            'email'   => $brandRow['support_email_address'],
                                            'phone'   => $brandRow['support_phone_number'],
                                            'website' => $brandRow['support_website'],
                                            'whatsapp'=> $brandRow['whatsapp_number'],
                                            'telegram'=> $brandRow['telegram'],
                                        ],

                                        'address' => [
                                            'street'  => $brandRow['street_address'],
                                            'city'    => $brandRow['city_town'],
                                            'postal'  => $brandRow['postal_code'],
                                            'country' => $brandRow['country'],
                                        ],

                                        'locale' => [
                                            'timezone' => $brandRow['timezone'],
                                            'language' => $language,
                                            'currency' => $brandRow['currency_code'],
                                        ],
                                        'redirect_url' => $brandRow['redirect_url'] ?? '',
                                    ];

                                    $pageData = [
                                        'paymentLink' => $paymentLinkInfo,
                                        'brand'   => $brandInfo,
                                        'options'   => $options,
                                        'lang'   => $lang,
                                    ];

                                    
                                    $theme->renderPaymentLinkDefault($pageData);
                                }else{
                                    http_response_code(403);
                                    exit('Invalid theme slug');
                                }
                            }else{
                                if(file_exists(__DIR__ . '/pp-404.php')){
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                }else{
                                    http_response_code(403);
                                    exit('Direct access not allowed');
                                }
                            }
                        }else{
                            $params = [ ':ref' => $paymentLinkID ];

                            $response_payment_link = json_decode(getData($db_prefix.'payment_link','WHERE ref = :ref', '* FROM', $params),true);
                            if($response_payment_link['status'] == true){
                                $params = [ ':brand_id' => $response_payment_link['response'][0]['brand_id'] ];

                                $response_brand = json_decode(getData($db_prefix.'brands','WHERE brand_id = :brand_id', '* FROM', $params),true);
                                if($response_brand['status'] == true){
                                    if(file_exists(__DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php')){
                                        require_once __DIR__.'/pp-content/pp-modules/pp-themes/'.$response_brand['response'][0]['theme'].'/class.php';

                                        $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $response_brand['response'][0]['theme']))) . 'Theme';

                                        $theme = new $class();

                                        $fields = $theme->fields();

                                        $supported_languages = $theme->supported_languages();
                                        $lang_text = $theme->lang_text();

                                        $language = resolveModuleLanguage($response_brand['response'][0]['language'],$supported_languages);

                                        
                                        $lang = buildLangArray($lang_text, $language);

                                        $options = [];
                                        foreach($fields as $field){
                                            $optionName = $response_brand['response'][0]['theme'] . '-' . $field['name'];
                                            $value = get_env($optionName, $response_brand['response'][0]['brand_id']);

                                            
                                            if(!empty($field['multiple']) && !empty($value)){
                                                $value = is_array($value) ? $value : json_decode($value, true);
                                            }

                                            $options[$field['name']] = $value;
                                        }

                                        $paymentRow = $response_payment_link['response'][0];

                                        $product_info = json_decode($paymentRow['product_info'], true);
                                                    
                                        if($paymentRow['expired_date'] == "--"){
                                            $status = $paymentRow['status'];
                                        }else{
                                            if (isExpired($paymentRow['expired_date'])) {
                                                $status = 'expired';
                                            } else {
                                                $status = $paymentRow['status'];
                                            }
                                        }

                                        if (isset($product_info['is_temporary']) && $product_info['is_temporary'] == 1) {
                                            if ($paymentRow['quantity'] <= 0) {
                                                $status = 'expired_temp';
                                            }
                                        }

                                        $paymentLinkInfo = [
                                            'pid' => $paymentRow['ref'],
                                            'status'    => $status,
                                            'currency'  => $paymentRow['currency'],
                                            'total'  => money_round($paymentRow['amount']),
                                            'quantity'  => money_sanitize($paymentRow['quantity']),
                                            'expired_date'=> ($paymentRow['expired_date'] == "" || $paymentRow['expired_date'] == "--") ? '--' : convertUTCtoUserTZ($paymentRow['expired_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y"),
                                            'created_date'     => convertUTCtoUserTZ($paymentRow['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y"),
                                            'updated_date'     => convertUTCtoUserTZ($paymentRow['updated_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y"),

                                            'product' => [
                                                'title'       => $product_info['title'] ?? 'Product',
                                                'description' => $product_info['description'] ?? null,
                                                'image'       => $product_info['image'] ?? null,
                                            ],

                                            'brandId' => $paymentRow['brand_id'],
                                        ];

                                        $customFields = [];

                                        $params = [ ':paymentLinkID' => $paymentRow['ref'] ];

                                        $response_PaymentLinkItem = json_decode(getData($db_prefix.'payment_link_field','WHERE paymentLinkID = :paymentLinkID', '* FROM', $params),true);
                                        if($response_PaymentLinkItem['status'] == true){
                                            foreach($response_PaymentLinkItem['response'] as $row){
                                                $Inputoptions = [];
                                                if ($row['formType'] === 'select' && $row['value'] !== '--' || $row['formType'] === 'file' && $row['value'] !== '--' || $row['formType'] === 'checkbox' && $row['value'] !== '--' || $row['formType'] === 'radio' && $row['value'] !== '--') {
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

                                        $paymentLinkInfo['fields'] = $customFields;

                                        $brandRow = $response_brand['response'][0];
                                        
                                        $brandInfo = [
                                            'id'            => $brandRow['brand_id'],
                                            'name'          => ($brandRow['name'] == "--") ? $brandRow['identify_name'] : $brandRow['name'],
                                            'identifyName'  => $brandRow['identify_name'],
                                            'logo'          => $brandRow['logo'] !== '--' ? $brandRow['logo'] : '',
                                            'favicon'       => $brandRow['favicon'] !== '--' ? $brandRow['favicon'] : '',
                                                
                                            'support' => [
                                                'email'   => $brandRow['support_email_address'],
                                                'phone'   => $brandRow['support_phone_number'],
                                                'website' => $brandRow['support_website'],
                                                'whatsapp'=> $brandRow['whatsapp_number'],
                                                'telegram'=> $brandRow['telegram'],
                                            ],

                                            'address' => [
                                                'street'  => $brandRow['street_address'],
                                                'city'    => $brandRow['city_town'],
                                                'postal'  => $brandRow['postal_code'],
                                                'country' => $brandRow['country'],
                                            ],

                                            'locale' => [
                                                'timezone' => $brandRow['timezone'],
                                                'language' => $language,
                                                'currency' => $brandRow['currency_code'],
                                            ],
                                            'redirect_url' => $brandRow['redirect_url'] ?? '',
                                        ];

                                        $pageData = [
                                            'paymentLink' => $paymentLinkInfo,
                                            'brand'   => $brandInfo,
                                            'options'   => $options,
                                            'lang'   => $lang,
                                        ];

                                        
                                        $theme->renderPaymentLink($pageData);
                                    }else{
                                        http_response_code(403);
                                        exit('Invalid theme slug');
                                    }
                                }else{
                                    if(file_exists(__DIR__ . '/pp-404.php')){
                                        http_response_code(404);
                                        require __DIR__ . '/pp-404.php';
                                    }else{
                                        http_response_code(403);
                                        exit('Direct access not allowed');
                                    }
                                }
                            }else{
                                if(file_exists(__DIR__ . '/pp-404.php')){
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                }else{
                                    http_response_code(403);
                                    exit('Direct access not allowed');
                                }
                            }
                        }
                        break;

                    case $path_admin:
                        $_GET['page_name'] = $param1;

                        if (in_array($param1, ['login', 'forgot', '2fa', 'notifications_ajax'])) {
                            if(file_exists(__DIR__ . '/pp-content/pp-admin/'.$param1.'.php')){
                                require __DIR__ . '/pp-content/pp-admin/'.$param1.'.php';
                            }else{
                                if(file_exists(__DIR__ . '/pp-404.php')){
                                    http_response_code(404);
                                    require __DIR__ . '/pp-404.php';
                                }else{
                                    http_response_code(403);
                                    exit('Direct access not allowed');
                                }
                            }
                            break;
                        }

                        if(file_exists(__DIR__ . '/pp-content/pp-admin/index.php')){
                            require __DIR__ . '/pp-content/pp-admin/index.php';
                        }else{
                            if(file_exists(__DIR__ . '/pp-404.php')){
                                http_response_code(404);
                                require __DIR__ . '/pp-404.php';
                            }else{
                                http_response_code(403);
                                exit('Direct access not allowed');
                            }
                        }
                        break;

                    case $path_cron:
                        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
                        if ($authorization === '' && function_exists('getallheaders')) {
                            foreach (getallheaders() as $name => $value) {
                                if (strcasecmp($name, 'Authorization') === 0) {
                                    $authorization = $value;
                                    break;
                                }
                            }
                        }
                        $cronKey = (string) get_env('cron-job');
                        if (($param1 ?? '') !== '' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
                            || !preg_match('/^[a-f0-9]{16,64}$/Di', $cronKey)
                            || !preg_match('/^Bearer ([a-f0-9]{16,64})$/Di', $authorization, $auth)
                            || !hash_equals($cronKey, $auth[1])) {
                            http_response_code(404);
                            exit;
                        }
                        header('Content-Type: application/json');
                        header('Cache-Control: no-store');
                        $lock = fopen(sys_get_temp_dir().'/profess0rpay-cron-'.hash('sha256', __DIR__).'.lock', 'c');
                        if (!$lock) {
                            http_response_code(503);
                            echo json_encode(['status' => 'false', 'message' => 'Scheduler lock is unavailable.']);
                            exit;
                        }
                        if (!flock($lock, LOCK_EX | LOCK_NB)) {
                            fclose($lock);
                            http_response_code(409);
                            echo json_encode(['status' => 'false', 'message' => 'A scheduler run is already in progress.']);
                            exit;
                        }
                        try {
                                set_env('last-cron-invocation', getCurrentDatetime('Y-m-d H:i:s'));

                                
                                

                                
                                
                                $response_pending_transaciton = json_decode(getData($db_prefix.'transaction','WHERE status = "pending" AND sender_key NOT IN ("--", "") ORDER BY 1 DESC'), true);
                                $all_transactions = [];
                                foreach (($response_pending_transaciton['response'] ?? []) as $row){
                                    $params = [ ':brand_id' => $row['brand_id'], ':sender_key' => $row['sender_key'], ':type' => $row['sender_type'], ':trx_id' => $row['trx_id'], ':status' => 'approved' ];

                                    // Same-brand only: an SMS received under another brand
                                    // must never complete (or be consumed by) this brand's
                                    // transaction. ppCommitPayment enforces this too.
                                    $response_pending_SMSTransaction = json_decode(getData($db_prefix.'sms_data','WHERE brand_id = :brand_id AND sender_key = :sender_key AND type = :type AND trx_id = :trx_id AND status = :status', '* FROM', $params), true);
                                    if($response_pending_SMSTransaction['status'] == true){

                                        $response_brand = json_decode(getData($db_prefix.'brands',' WHERE brand_id ="'.$row['brand_id'].'"'),true);
                                        if($response_brand['status'] == true){
                                            if (verifyPaymentTolerance($row['local_net_amount'], $response_pending_SMSTransaction['response'][0]['amount'], $response_brand['response'][0]['payment_tolerance'])) {
                                                     $sms = $response_pending_SMSTransaction['response'][0];
                                                     $gatewayRow = ppSettlementGateway(connectDatabase(), $db_prefix, (string) $row['gateway_id'], (string) $row['brand_id']);
                                                     if (!$gatewayRow || !ppCommitPayment($row, $gatewayRow, [
                                                         'status' => 'completed', 'sender' => $sms['number'], 'trx_id' => (string) $sms['trx_id'], 'updated_date' => getCurrentDatetime(),
                                                     ], ['pending'], $sms)) continue;
                                                     $row['status'] = 'completed';

                                                    $metadata = json_decode($row['metadata'], true) ?: [];

                                                    $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$response_brand['response'][0]['brand_id'].'" AND gateway_id = "'.$row['gateway_id'].'"'),true);

                                                    $gateway = $response_gateway['response'][0]['display'] ?? '';

                                                    $customer_info = json_decode($row['customer_info'], true) ?: [];

                                                    $net = money_sub(money_add($row['amount'], $row['processing_fee']), $row['discount_amount']);

                                                    $all_transactions[] = [
                                                        "pp_id" => $row['ref'],
                                                        "full_name" => $customer_info['name'] ?? 'N/A',
                                                        "email_address" => $customer_info['email'] ?? 'N/A',
                                                        "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                                        "gateway" => $gateway,
                                                        "amount" => money_round($row['amount']),
                                                        "fee" => money_round($row['processing_fee']),
                                                        "discount_amount" => money_round($row['discount_amount']),
                                                        "total" => money_round($net),
                                                        "local_net_amount" => money_round($row['local_net_amount']),
                                                        "currency" => $row['currency'],
                                                        "local_currency" => $row['local_currency'],
                                                        "metadata" => $metadata, 
                                                        "sender" => $response_pending_SMSTransaction['response'][0]['number'],
                                                        "transaction_id" => $row['trx_id'],
                                                        "status" => $row['status'],
                                                        "date" => convertUTCtoUserTZ($row['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                                    ];

                                                    if (($row['source'] ?? '') === 'invoice' && function_exists('ppSyncInvoicePayment')) {
                                                        ppSyncInvoicePayment($row);
                                                    } elseif($row['webhook_url'] == "" || $row['webhook_url'] == "--"){

                                                    }else{
                                                        $ipnData = [
                                                            "pp_id" => $row['ref'],
                                                            "full_name" => $customer_info['name'] ?? 'N/A',
                                                            "email_address" => $customer_info['email'] ?? 'N/A',
                                                            "mobile_number" => $customer_info['mobile'] ?? 'N/A',
                                                            "gateway" => $gateway,
                                                            "amount" => money_round($row['amount']),
                                                            "fee" => money_round($row['processing_fee']),
                                                            "discount_amount" => money_round($row['discount_amount']),
                                                            "total" => money_round($net),
                                                            "local_net_amount" => money_round($row['local_net_amount']),
                                                            "currency" => $row['currency'],
                                                            "local_currency" => $row['local_currency'],
                                                            "metadata" => $metadata, 
                                                            "sender" => $response_pending_SMSTransaction['response'][0]['number'],
                                                            "transaction_id" => $row['trx_id'],
                                                            "status" => $row['status'],
                                                            "date" => convertUTCtoUserTZ($row['created_date'], ($response_brand['response'][0]['timezone'] === '--' || $response_brand['response'][0]['timezone'] === '') ? 'Asia/Dhaka' : $response_brand['response'][0]['timezone'], "M d, Y h:i A")
                                                        ];

                                                        $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);

                                                        $columns = ['ref', 'brand_id', 'payload', 'url', 'created_date', 'updated_date'];
                                                        $values = [$row['ref'], $row['brand_id'], $payload, $row['webhook_url'], getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                                                        insertData($db_prefix.'webhook_log', $columns, $values);
                                                    }
                                            }
                                        }
                                    }
                                }

                                if (!empty($all_transactions)) {
                                    do_action('transactions.updated', $all_transactions);
                                }

                                // Expire stale orders after the pending auto-complete
                                // step above, so a payment whose SMS evidence has
                                // arrived still completes instead of expiring.
                                // Pending: 24h since last update (submission);
                                // initiated: 24h since creation. An expired order
                                // can still be approved by an admin when matching
                                // approved SMS evidence exists (bulk approve).
                                // Dates are 'Y-m-d H:i:s' strings; the REGEXP guard
                                // keeps empty/'--' legacy values from expiring.
                                $expiredTransactionCount = 0;
                                try {
                                    if (function_exists('pp_ensure_transaction_expired_enum')) {
                                        pp_ensure_transaction_expired_enum();
                                    }
                                    if (function_exists('pp_ensure_legacy_admin_roles')) {
                                        pp_ensure_legacy_admin_roles();
                                    }
                                    $expireCutoff = date('Y-m-d H:i:s', strtotime(getCurrentDatetime('Y-m-d H:i:s')) - 24 * 3600);
                                    $expireNow = getCurrentDatetime('Y-m-d H:i:s');
                                    $expirePending = connectDatabase()->prepare("UPDATE `{$db_prefix}transaction` SET status = 'expired', updated_date = ? WHERE status = 'pending' AND updated_date REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$' AND updated_date < ?");
                                    $expirePending->execute([$expireNow, $expireCutoff]);
                                    $expiredPendingCount = $expirePending->rowCount();
                                    $expireInitiated = connectDatabase()->prepare("UPDATE `{$db_prefix}transaction` SET status = 'expired', updated_date = ? WHERE status = 'initiated' AND created_date REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$' AND created_date < ?");
                                    $expireInitiated->execute([$expireNow, $expireCutoff]);
                                    $expiredInitiatedCount = $expireInitiated->rowCount();
                                    $expiredTransactionCount = $expiredPendingCount + $expiredInitiatedCount;
                                    if ($expiredTransactionCount > 0) {
                                        error_log("Cron expired {$expiredTransactionCount} transactions older than 24 hours ({$expiredPendingCount} pending, {$expiredInitiatedCount} initiated).");
                                    }
                                } catch (Throwable $expireError) {
                                    // e.g. 'expired' not yet added to the status enum on
                                    // an existing database: never break the rest of cron.
                                    error_log('Cron transaction expiry failed: ' . $expireError->getMessage());
                                }



                                $response_currency_auto_update = json_decode(getData($db_prefix.'brands','WHERE autoExchange = "enabled"'), true);

                                if (!empty($response_currency_auto_update['response']) && is_array($response_currency_auto_update['response'])) {
                                    foreach ($response_currency_auto_update['response'] as $row) {
                                        $lastSync = get_env('last-auto-exchange', $row['brand_id']);
                                        if ($lastSync == '--' || $lastSync == '') {
                                            set_env('last-auto-exchange', getCurrentDatetime('Y-m-d H:i:s'), $row['brand_id']);
                                            pp_sync_brand_currencies($row['brand_id'], $row['currency_code']);
                                        } elseif (strtotime(getCurrentDatetime('Y-m-d H:i:s')) - strtotime($lastSync) >= 5 * 3600) {
                                            set_env('last-auto-exchange', getCurrentDatetime('Y-m-d H:i:s'), $row['brand_id']);
                                            pp_sync_brand_currencies($row['brand_id'], $row['currency_code']);
                                        }
                                    }
                                }
                                
                                

                                
                                
                                $response_balance_verification = json_decode(getData($db_prefix.'balance_verification','WHERE status = "active"'),true);
                                foreach($response_balance_verification['response'] as $row){
                                    reconcileByLongestChain($row['device_id'], $row['sender_key'], $row['type']);
                                }
                                
                                

                                
                                
                                $limit = get_env('geneal-application-settings-webhook_attempts_limit');
                                $limit = ($limit === '' || $limit === '--' || (int)$limit < 1) ? 5 : (int)$limit;

                                $response = json_decode(getData($db_prefix.'webhook_log','WHERE status="pending" AND attempts < '.$limit.' ORDER BY id ASC LIMIT 15'),true);

                                $jobs = [];

                                foreach ($response['response'] as $row) {
                                    updateData($db_prefix.'webhook_log',['attempts', 'updated_date'],[$row['attempts'] + 1, getCurrentDatetime('Y-m-d H:i:s')],"id = '".$row['id']."'");

                                    $jobs[] = [
                                        'id'       => $row['id'],
                                        'brand_id' => $row['brand_id'] ?? '',
                                        'url'      => $row['url'],
                                        'payload'  => json_decode($row['payload'], true),
                                        'attempts' => $row['attempts'] + 1
                                    ];
                                }

                                $results = function_exists('sendIPNMultiDetailed') ? sendIPNMultiDetailed($jobs) : sendIPNMulti($jobs);

                                foreach ($jobs as $job) {
                                    $resItem = $results[$job['id']] ?? ['code' => 0, 'body' => ''];
                                    $code = is_array($resItem) ? (int)($resItem['code'] ?? 0) : (int)$resItem;
                                    $respBody = is_array($resItem) ? (string)($resItem['body'] ?? '') : '';
                                    $status = (ppWebhookDelivered($code)) ? 'completed' : 'pending';

                                    if ($job['attempts'] >= $limit && !ppWebhookDelivered($code)) {
                                        $status = 'canceled';
                                        if (function_exists('addNotification')) {
                                            addNotification("Webhook Failed", "Max attempts reached for Webhook ID: " . $job['id'], "error", ['brand_id' => $job['brand_id'] ?? '']);
                                        }
                                    }

                                    updateData($db_prefix.'webhook_log',['status', 'http_code', 'response_body', 'updated_date'],[$status, (string)$code, ($respBody !== '' ? $respBody : '--'), getCurrentDatetime('Y-m-d H:i:s')],"id = '".$job['id']."'");
                                }
                                
                                
                                $autoUpdateCronResult = null;
                                try {
                                    if (get_env('auto_update_enabled', 'both', 'disabled') === 'enabled') {
                                        require_once __DIR__ . '/pp-content/pp-include/class-updater.php';
                                        $autoUpdateCronResult = Profess0rPayUpdater::runAutoUpdateIfSafe();
                                    }
                                } catch (Throwable $autoUpdateErr) {
                                    error_log('Cron smart auto-update skipped: ' . $autoUpdateErr->getMessage());
                                }

                            echo json_encode(['status' => 'true', 'message' => 'Cron run completed.', 'expired_transactions' => $expiredTransactionCount ?? 0, 'auto_update' => $autoUpdateCronResult['status'] ?? 'disabled']);
                        } finally {
                            fclose($lock);
                        }
                        break;

                    case 'homepageRedirect':
                        if ($path_homepageRedirect != "") {
                            $url = (strpos($path_homepageRedirect, 'http://') === 0 || strpos($path_homepageRedirect, 'https://') === 0)
                                   ? $path_homepageRedirect
                                   : 'https://' . $path_homepageRedirect;
                            header('Location: ' . $url, true, 302);
                            exit;
                        } elseif (($default_payment_link_enabled ?? 'enabled') === 'enabled') {
                            $response_brand = json_decode(getData($db_prefix.'brands','LIMIT 1', '* FROM', []),true);
                            if($response_brand['status'] == true && !empty($response_brand['response'])){
                                $brandRow = $response_brand['response'][0];
                                $target = rtrim($site_url, '/') . '/' . $path_payment_link . '/default/' . pp_get_default_payment_link_code($brandRow['brand_id']);
                                header('Location: ' . $target, true, 302);
                                exit;
                            }
                        }
                        if (file_exists(__DIR__ . '/pp-404.php')) {
                            http_response_code(404);
                            require __DIR__ . '/pp-404.php';
                        } else {
                            http_response_code(404);
                            exit('Page not found');
                        }
                        break;
                    default:
                        if(file_exists(__DIR__ . '/pp-404.php')){
                            http_response_code(404);
                            require __DIR__ . '/pp-404.php';
                        }else{
                            http_response_code(403);
                            exit('Direct access not allowed');
                        }
                        break;
                }
            }else{
                if(file_exists(__DIR__ . '/pp-requirement.php')){
                    require __DIR__ . '/pp-requirement.php';
                }else{
                    if(file_exists(__DIR__ . '/pp-404.php')){
                        http_response_code(404);
                        require __DIR__ . '/pp-404.php';
                    }else{
                        http_response_code(403);
                        exit('Direct access not allowed');
                    }
                }
            }
        }else{
            if(file_exists(__DIR__ . '/install/index.php')){
                $site_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/';
                require __DIR__ . '/install/index.php';
            }else{
                if(file_exists(__DIR__ . '/pp-404.php')){
                    http_response_code(404);
                    require __DIR__ . '/pp-404.php';
                }else{
                    http_response_code(403);
                    exit('Direct access not allowed');
                }
            }
        }
    }else{
        if(file_exists(__DIR__ . '/pp-maintenance.php')){
            require __DIR__ . '/pp-maintenance.php';
        }else{
            if(file_exists(__DIR__ . '/pp-404.php')){
                http_response_code(404);
                require __DIR__ . '/pp-404.php';
            }else{
                http_response_code(403);
                exit('Direct access not allowed');
            }
        }
    }
