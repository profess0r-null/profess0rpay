<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $gwPermData = json_decode($global_response_permission['response'][0]['permission'], true);
    $gwUserRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($gwPermData, 'gateways', $gwUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    if (!hasPermission($gwPermData, 'gateways', 'edit', $gwUserRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $allowDelete = hasPermission($gwPermData, 'gateways', 'delete', $gwUserRole);

    $params = json_decode($_POST['params'] ?? '{}', true);
    $ref = getParam($params, 'ref');
    $gatewayInfo = [];
    $gatewayColor = [];
    $supported_languages = [];
    $fields = [];

    if ($ref === null) {
        http_response_code(403);
        exit('Invalid slug');
    } else {
        $ref = escape_string($ref);

        $response_gateway = json_decode(getData($db_prefix.'gateways','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$global_response_brand['response'][0]['brand_id'].'"'),true);
        if($response_gateway['status'] == false){
            http_response_code(403);
            exit('Invalid slug');
        }else{
            if(file_exists(__DIR__ . '/../../../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php')){
                ob_start();
                require_once __DIR__ . '/../../../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug'].'/class.php';
                ob_end_clean();

                $slug = basename(__DIR__ . '/../../../pp-modules/pp-gateways/'.$response_gateway['response'][0]['slug']);
                $class = str_replace(' ', '', ucwords(str_replace('-', ' ', $slug))) . 'Gateway';

                if (class_exists($class)) {
                    $gatewayObj = new $class();

                    $gatewayInfo = $gatewayObj->info();
                    $gatewayColor = $gatewayObj->color();

                    if (method_exists($gatewayObj, 'supported_languages')) {
                        $supported_languages = $gatewayObj->supported_languages();
                    }

                    if (method_exists($gatewayObj, 'fields')) {
                        $fields = $gatewayObj->fields();
                    }

                    if(($gatewayInfo['gateway_type'] ?? '') == 'automation'){
                        $isBkashMerchant = function_exists('pp_is_bkash_merchant_gateway') && pp_is_bkash_merchant_gateway($gatewayInfo);
                        $extraFields = [];
                        $extraFields[] = [
                            'name'  => 'verification_method',
                            'label' => 'Payment Verification Method',
                            'type'  => 'verification_radio',
                            'value' => $isBkashMerchant ? 'trxid' : 'number_amount',
                            'is_bkash_merchant' => $isBkashMerchant,
                            'required' => true,
                            'full_width' => true,
                            '_tab' => 'verification'
                        ];
                        $extraFields[] = [
                            'name'  => 'payment_window',
                            'label' => 'Payment Window (Minutes)',
                            'type'  => 'number',
                            'value' => '15',
                            'min'   => '1',
                            'max'   => '1440',
                            'required' => true,
                            'placeholder' => '15',
                            'hint' => 'How long the customer has to pay while the page waits for their deposit. Deposits arriving after this window are no longer matched automatically.',
                            '_tab' => 'verification'
                        ];

                        $extraFields[] = [
                            'name'  => 'mobile_number',
                            'label' => 'Mobile Number',
                            'type'  => 'text',
                            'value' => '',
                            'required' => true,
                            'placeholder' => '01XXXXXXXXX',
                            'hint' => 'The wallet number customers send money to.',
                            '_tab' => 'account'
                        ];

                        $extraFields[] = [
                            'name'  => 'pending_payment',
                            'label' => 'Enable Pending Payment',
                            'type'  => 'select',
                            'options' => [
                                'enable'  => 'Enable',
                                'disable' => 'Disable',
                            ],
                            'value' => 'enable',
                            'required' => true,
                            'multiple' => false,
                            'hint' => 'What to do when a customer submits a transaction ID that matches none of your recorded SMS. Enable to hold as Pending for review; disable to reject.',
                            '_tab' => 'advanced'
                        ];
                        $extraFields[] = [
                            'name'  => 'auto_pending_above',
                            'label' => 'Auto-Pending Above Amount',
                            'type'  => 'currency_number',
                            'value' => '0',
                            'required' => false,
                            'placeholder' => '0',
                            'tooltip' => 'Set 0 to auto-complete all matched payments regardless of amount.',
                            'hint' => 'Hold payments larger than this for manual approval instead of completing them at once. Leave at 0 to complete every matched payment.',
                            '_tab' => 'advanced'
                        ];
                        $extraFields[] = [
                            'name'  => 'underpaid_tolerance',
                            'label' => 'Underpaid Tolerance',
                            'type'  => 'currency_number',
                            'value' => '0',
                            'required' => false,
                            'placeholder' => '0',
                            'hint' => 'How much less than the invoice you will still accept. Leave at 0 to refuse any shortfall.',
                            '_tab' => 'advanced'
                        ];
                        $extraFields[] = [
                            'name'  => 'overpaid_tolerance',
                            'label' => 'Overpaid Tolerance',
                            'type'  => 'currency_number',
                            'value' => '0',
                            'required' => false,
                            'placeholder' => '0',
                            'hint' => 'How much more than the invoice you will still accept. Leave at 0 for no limit — any overpayment is accepted.',
                            '_tab' => 'advanced'
                        ];

                        $fields = array_merge($extraFields, $fields);
                    }
                }else{
                    http_response_code(403);
                    exit('Invalid slug');
                }
            }else{
                if($response_gateway['response'][0]['tab'] == 'bank'){
                    $fields = [
                        ['name' => 'bank_name',           'label' => 'Bank Name',           'type' => 'text', 'value' => '', 'required' => true,  'placeholder' => 'Enter bank name',          '_tab' => 'account'],
                        ['name' => 'account_holder_name', 'label' => 'Account Holder Name', 'type' => 'text', 'value' => '', 'required' => true,  'placeholder' => 'Enter account holder name', '_tab' => 'account'],
                        ['name' => 'account_number',      'label' => 'Account Number',      'type' => 'text', 'value' => '', 'required' => true,  'placeholder' => 'Enter account number',      '_tab' => 'account'],
                        ['name' => 'branch_name',         'label' => 'Branch Name',         'type' => 'text', 'value' => '', 'required' => true,  'placeholder' => 'Enter branch name',         '_tab' => 'account'],
                        ['name' => 'routing_number',      'label' => 'Routing Number',      'type' => 'text', 'value' => '', 'required' => true,  'placeholder' => 'Enter routing number',      '_tab' => 'account'],
                        ['name' => 'swift_code',          'label' => 'SWIFT/BIC Code',      'type' => 'text', 'value' => '', 'required' => false, 'placeholder' => 'Enter code',                '_tab' => 'account'],
                    ];

                    $supported_languages = [
                        'en' => 'English',
                        'bn' => 'বাংলা',
                        'hi' => 'हिन्दी',
                        'ur' => 'اردو',
                        'ar' => 'العربية',
                    ];
                }else{
                    http_response_code(403);
                    exit('Invalid slug');
                }
            }
        }
    }

    // Per-gateway Pending Payment Auto-Redirect override (available for all gateways in Advanced tab)
    $fields[] = [
        'name'  => 'pending_auto_redirect',
        'label' => 'Pending Payment Auto-Redirect',
        'type'  => 'select',
        'options' => [
            'global'   => 'Use Global Setting (Default)',
            'enabled'  => 'Enable (Auto-Redirect on Pending)',
            'disabled' => 'Disable (Wait for Approval)',
        ],
        'value' => 'global',
        'required' => false,
        'multiple' => false,
        'hint' => 'Override the brand\'s global Auto-Redirect on Pending Payment setting for this gateway. Webhooks still fire when approved later.',
        '_tab' => 'advanced'
    ];
    $fields[] = [
        'name'  => 'pending_redirect_delay',
        'label' => 'Pending Redirect Delay (Seconds)',
        'type'  => 'number',
        'value' => '',
        'min'   => '1',
        'max'   => '60',
        'required' => false,
        'placeholder' => 'Use global default (e.g. 3)',
        'hint' => 'Seconds to wait on the Pending Receipt before redirecting to the merchant site (1–60). Leave blank to use the brand\'s global delay.',
        '_tab' => 'advanced'
    ];

    $gwRow = $response_gateway['response'][0];
    $gwStatus = strtolower((string)($gwRow['status'] ?? 'inactive'));
    $gwCurrency = (string)($gwRow['currency'] ?? 'BDT');
    $gwBrandId = $global_response_brand['response'][0]['brand_id'];
    $saved_logo = trim((string)($gwRow['logo'] ?? ''));
    if ($saved_logo === '--') $saved_logo = '';

    $gwSlug = trim((string)($gwRow['slug'] ?? ''));
    $moduleLogo = trim((string)($gatewayInfo['logo'] ?? ''));
    $moduleLogoUrl = '';
    if ($moduleLogo !== '' && $moduleLogo !== '--') {
        if (preg_match('#^(https?://|data:image/)#i', $moduleLogo)) {
            $moduleLogoUrl = $moduleLogo;
        } elseif ($gwSlug !== '' && file_exists(__DIR__ . '/../../../pp-modules/pp-gateways/' . $gwSlug . '/' . ltrim($moduleLogo, '/'))) {
            $moduleLogoUrl = rtrim($site_url, '/') . '/pp-content/pp-modules/pp-gateways/' . rawurlencode($gwSlug) . '/' . ltrim($moduleLogo, '/');
        }
    }

    $rootDir = realpath(__DIR__ . '/../../../..');
    $final_logo_url = '';
    if ($saved_logo !== '') {
        if (strpos($saved_logo, 'pp-content/') !== false) {
            $rel = ltrim(substr($saved_logo, strpos($saved_logo, 'pp-content/')), '/');
            if (!$rootDir || file_exists($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                $final_logo_url = rtrim($site_url, '/') . '/' . $rel;
            }
        } elseif (strpos($saved_logo, 'pp-media/') !== false) {
            $rel = ltrim(substr($saved_logo, strpos($saved_logo, 'pp-media/')), '/');
            if (!$rootDir || file_exists($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                $final_logo_url = rtrim($site_url, '/') . '/' . $rel;
            }
        } elseif ($gwSlug !== '' && file_exists(__DIR__ . '/../../../pp-modules/pp-gateways/' . $gwSlug . '/' . ltrim($saved_logo, '/'))) {
            $final_logo_url = rtrim($site_url, '/') . '/pp-content/pp-modules/pp-gateways/' . rawurlencode($gwSlug) . '/' . ltrim($saved_logo, '/');
        } elseif (strpos($saved_logo, 'assets/') !== false) {
            $rel = ltrim(substr($saved_logo, strpos($saved_logo, 'assets/')), '/');
            if (!$rootDir || file_exists($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                $final_logo_url = rtrim($site_url, '/') . '/' . $rel;
            }
        } elseif (preg_match('#^(https?://|data:image/|/)#i', $saved_logo)) {
            $final_logo_url = $saved_logo;
        } else {
            $final_logo_url = rtrim($site_url, '/') . '/' . ltrim($saved_logo, '/');
        }
    }
    if ($final_logo_url === '' && $moduleLogoUrl !== '') {
        $final_logo_url = $moduleLogoUrl;
    }

    $tabAccountFields = [];
    $tabVerificationFields = [];
    $tabAdvancedFields = [];
    $tabMediaFields = [];
    foreach ($fields as $f) {
        $t = $f['_tab'] ?? '';
        if ($t === 'verification') {
            $tabVerificationFields[] = $f;
        } elseif ($t === 'advanced') {
            $tabAdvancedFields[] = $f;
        } elseif ($t === 'media' || ($f['type'] ?? '') === 'image') {
            $tabMediaFields[] = $f;
        } else {
            $tabAccountFields[] = $f;
        }
    }

    $isMfs = (($gatewayInfo['tab'] ?? '') === 'mfs');
    $isApi = (($gatewayInfo['gateway_type'] ?? '') === 'api');
    $hasAccountTab = !empty($tabAccountFields) || $isApi;
    $hasVerificationTab = !empty($tabVerificationFields);
    $hasAdvancedTab = !empty($tabAdvancedFields);
    $hasMediaTab = !empty($tabMediaFields) || $isMfs;

    $defaultTab = $hasAccountTab ? 'account' : ($hasVerificationTab ? 'verification' : ($hasAdvancedTab ? 'advanced' : ($hasMediaTab ? 'media' : 'availability')));

    $respPauseHours = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$gwBrandId.'" AND option_name = "pause_payments_hours"'), true);
    $pauseHoursVal  = $respPauseHours['response'][0]['value'] ?? 'disable';
    if ($pauseHoursVal === '--' || $pauseHoursVal === '') $pauseHoursVal = 'disable';

    $respPauseStart = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$gwBrandId.'" AND option_name = "pause_start_time"'), true);
    $pauseStartVal  = $respPauseStart['response'][0]['value'] ?? '00:00';
    if ($pauseStartVal === '--' || $pauseStartVal === '') $pauseStartVal = '00:00';

    $respPauseEnd   = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$gwBrandId.'" AND option_name = "pause_end_time"'), true);
    $pauseEndVal    = $respPauseEnd['response'][0]['value'] ?? '06:00';
    if ($pauseEndVal === '--' || $pauseEndVal === '') $pauseEndVal = '06:00';

    function gwe_render_field($field, $ref, $gwBrandId, $db_prefix, $gwCurrency = 'BDT') {
        $response_optionValue = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$gwBrandId.'" AND option_name = "'.$field['name'].'"'),true);
        $value = (($field['value'] ?? '') === '--') ? '' : ($field['value'] ?? '');
        if(isset($response_optionValue['response'][0]['value'])){
            $value = ($response_optionValue['response'][0]['value'] == "--") ? $value : $response_optionValue['response'][0]['value'];
        }
        if(!empty($field['multiple']) && !empty($value)){
            $value = is_array($value) ? $value : json_decode($value, true);
        }
        if (($field['type'] ?? '') === 'hidden') {
            echo "<input type='hidden' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."'>";
            return;
        }
        $colClass = !empty($field['full_width']) ? 'col-12' : 'col-md-6';
        $reqMark  = !empty($field['required']) ? '<span class="gwe-req">*</span>' : '';
        $safeLabelAttr = htmlspecialchars((string)($field['label'] ?? $field['name']), ENT_QUOTES, 'UTF-8');
        echo '<div class="'.$colClass.'" data-gwe-field-wrap="'.htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8').'" data-gwe-label="'.$safeLabelAttr.'">';
        if (!empty($field['tooltip'])) {
            echo '<div class="gwe-label-row"><label class="form-label">'.htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8').$reqMark.'</label><span class="gwe-tip" title="'.htmlspecialchars($field['tooltip'], ENT_QUOTES, 'UTF-8').'">?</span></div>';
        } else {
            echo '<label class="form-label">'.htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8').$reqMark.'</label>';
        }
        switch($field['type']) {
            case 'text':
                echo "<input type='text' class='form-control' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."' placeholder='".htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8')."' ".(!empty($field['required']) ? 'required' : '').">";
                break;
            case 'number':
                $minAttr = isset($field['min']) ? " min='".htmlspecialchars((string)$field['min'], ENT_QUOTES, 'UTF-8')."'" : "";
                $maxAttr = isset($field['max']) ? " max='".htmlspecialchars((string)$field['max'], ENT_QUOTES, 'UTF-8')."'" : "";
                $stepAttr = isset($field['step']) ? " step='".htmlspecialchars((string)$field['step'], ENT_QUOTES, 'UTF-8')."'" : "";
                echo "<input type='number' class='form-control' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."' placeholder='".htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8')."'".$minAttr.$maxAttr.$stepAttr." ".(!empty($field['required']) ? 'required' : '').">";
                break;
            case 'currency_number':
                echo '<div class="gwe-field-box">';
                echo '<span class="gwe-affix prefix gt-currency">'.htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8').'</span>';
                echo "<input type='number' step='any' min='0' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."' placeholder='".htmlspecialchars($field['placeholder'] ?? '0', ENT_QUOTES, 'UTF-8')."' ".(!empty($field['required']) ? 'required' : '').">";
                echo '</div>';
                break;
            case 'color':
                echo "<input type='color' class='form-control' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."' ".(!empty($field['required']) ? 'required' : '').">";
                break;
            case 'textarea':
                echo "<textarea class='form-control' rows='3' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' placeholder='".htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8')."' ".(!empty($field['required']) ? 'required' : '').">".htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')."</textarea>";
                break;
            case 'select':
                $multiple = !empty($field['multiple']);
                $name = $multiple ? $field['name'].'[]' : $field['name'];
                $valueArray = $multiple ? (array)$value : [$value];
                $selClass = $multiple ? 'form-select js-select' : 'form-select';
                $selAttrs = $multiple ? " data-search='true' data-remove='true' multiple" : '';
                echo "<select class='".$selClass."' name='".htmlspecialchars($name, ENT_QUOTES, 'UTF-8')."'".$selAttrs." ".(!empty($field['required']) ? 'required' : '').">";
                foreach($field['options'] as $k => $v){
                    $selected = in_array($k, $valueArray) ? 'selected' : '';
                    echo "<option value='".htmlspecialchars($k, ENT_QUOTES, 'UTF-8')."' $selected>".htmlspecialchars($v, ENT_QUOTES, 'UTF-8')."</option>";
                }
                echo "</select>";
                break;
            case 'checkbox':
                $checked = $value ? 'checked' : '';
                echo "<div class='form-check form-switch'><input class='form-check-input' type='checkbox' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='1' $checked></div>";
                break;
            case 'image':
                $imgHasVal = trim((string)$value) !== '';
                $fName = htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8');
                echo '<div class="gwe-img-field'.($imgHasVal ? ' has-img' : '').'" id="field-'.$fName.'">';
                echo '<input type="hidden" name="remove_'.$fName.'" id="remove-'.$fName.'" value="0">';
                echo '<label class="gwe-dropzone'.($imgHasVal ? ' has-img' : '').'" id="wrap-'.$fName.'">';
                echo '<input type="file" class="gwe-file-hidden img-input" name="'.$fName.'" data-preview="'.$fName.'" accept="image/*" '.(!empty($field['required']) && !$imgHasVal ? 'required' : '').'>';
                echo '<img src="'.htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8').'" alt="" id="'.$fName.'" class="gwe-dz-preview" crossorigin="anonymous">';
                echo '<span class="gwe-dz-text">Drag &amp; Drop your file or <strong>Browse</strong></span>';
                echo '</label>';
                echo '<div class="gwe-img-actions">';
                echo '<button type="button" class="gwe-img-act primary" data-gwe-crop="'.$fName.'"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.13 1L6 16a2 2 0 0 0 2 2h15"/><path d="M1 6.13L16 6a2 2 0 0 1 2 2v15"/></svg> Edit / Crop</button>';
                echo '<button type="button" class="gwe-img-act" data-gwe-change="'.$fName.'"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg> Change</button>';
                echo '<button type="button" class="gwe-img-act danger" data-gwe-remove="'.$fName.'"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg> Remove</button>';
                echo '</div>';
                echo '</div>';
                break;
            case 'radio':
                foreach($field['options'] as $k => $v){
                    $checked = $value == $k ? 'checked' : '';
                    echo "<div class='form-check'><input class='form-check-input' type='radio' name='".htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars($k, ENT_QUOTES, 'UTF-8')."' $checked ".(!empty($field['required']) ? 'required' : '')."><label class='form-check-label'>".htmlspecialchars($v, ENT_QUOTES, 'UTF-8')."</label></div>";
                }
                break;
            case 'verification_radio':
                $isBkashMerchantRadio = !empty($field['is_bkash_merchant']);
                if ($isBkashMerchantRadio) {
                    if ($value === 'number_amount') {
                        $curVerVal = 'auto_amount';
                    } else {
                        $curVerVal = in_array($value, ['trxid', 'auto_amount'], true) ? $value : 'trxid';
                    }
                } else {
                    $curVerVal = ($value === 'trxid') ? 'trxid' : 'number_amount';
                }
                $trxChecked = $curVerVal === 'trxid' ? 'checked' : '';
                $numChecked = $curVerVal === 'number_amount' ? 'checked' : '';
                $autoAmtChecked = $curVerVal === 'auto_amount' ? 'checked' : '';
                $fName = htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8');
                echo '<div class="gwe-radio-grid">';
                if (!$isBkashMerchantRadio) {
                    echo '<label class="gwe-radio-card"><input type="radio" name="'.$fName.'" value="number_amount" '.$numChecked.'><span class="gwe-radio-dot"></span><span><span class="gwe-radio-title d-block">Verify using Phone Number</span><span class="gwe-radio-desc d-block">Customer pays from a phone number. Verified automatically using SMS.</span></span></label>';
                }
                echo '<label class="gwe-radio-card"><input type="radio" name="'.$fName.'" value="trxid" '.$trxChecked.'><span class="gwe-radio-dot"></span><span><span class="gwe-radio-title d-block">Verify using Transaction ID</span><span class="gwe-radio-desc d-block">Customer completes payment and enters the transaction ID to verify.</span></span></label>';
                if ($isBkashMerchantRadio) {
                    echo '<label class="gwe-radio-card"><input type="radio" name="'.$fName.'" value="auto_amount" '.$autoAmtChecked.'><span class="gwe-radio-dot"></span><span><span class="gwe-radio-title d-block">Auto Verify without TrxID (Unique Amount)</span><span class="gwe-radio-desc d-block">Concurrent same-amount checkouts auto-increment by +৳1 (e.g. 100 → 101 → 102) so payments verify automatically without TrxID or sender number.</span></span></label>';
                }
                echo '</div>';
                break;
            case 'bank_verification_radio':
                $curVal = ($value === 'manual') ? 'manual' : 'auto';
                $autoChecked = $curVal === 'auto' ? 'checked' : '';
                $manualChecked = $curVal === 'manual' ? 'checked' : '';
                $fName = htmlspecialchars($field['name'], ENT_QUOTES, 'UTF-8');
                echo '<div class="gwe-radio-grid">';
                echo '<label class="gwe-radio-card"><input type="radio" name="'.$fName.'" value="auto" '.$autoChecked.'><span class="gwe-radio-dot"></span><span><span class="gwe-radio-title d-block">Auto Verify (SMS Match)</span><span class="gwe-radio-desc d-block">Matches incoming bank credit SMS (amount + masked account) automatically.</span></span></label>';
                echo '<label class="gwe-radio-card"><input type="radio" name="'.$fName.'" value="manual" '.$manualChecked.'><span class="gwe-radio-dot"></span><span><span class="gwe-radio-title d-block">Manual Review</span><span class="gwe-radio-desc d-block">Holds bank transfer payments as Pending until approved manually by admin.</span></span></label>';
                echo '</div>';
                break;
        }
        if (!empty($field['hint'])) {
            echo '<span class="gwe-hint">' . $field['hint'] . '</span>';
        }
        echo '</div>';
    }
?>

<style>
#gw-edit-workspace{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
#gw-edit-workspace>.container-xl{padding-inline:0;max-width:none;width:100%}
.gwe-title-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.gwe-status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:9999px;font-size:12px;font-weight:600;border:1px solid transparent}
.gwe-status-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.gwe-status-pill.active{background:#ecfdf5;border-color:#bbf7d0;color:#059669}
.gwe-status-pill.inactive{background:#fff1f2;border-color:#fecdd3;color:#dc2626}
.gwe-head-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.gwe-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 16px;border-radius:8px;border:1px solid #d4d4d8;background:#fff;color:#18181b;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s,color .15s}
.gwe-btn:hover{background:#f4f4f5;border-color:#a1a1aa;color:#09090b;text-decoration:none}
.gwe-btn .gwe-solid-icon{width:17px;height:17px;fill:currentColor;stroke:none;flex:none}
.gwe-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.24)}
.gwe-btn.primary:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.gwe-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff;box-shadow:0 1px 2px rgba(220,38,38,.22)}
.gwe-btn.danger:hover:not(:disabled){background:#b91c1c;border-color:#b91c1c;color:#fff}
.gwe-btn:disabled{opacity:.65;cursor:not-allowed}

#gw-edit-workspace .gwe-section{background:#fff;border:1px solid #e4e4e7;border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.03);margin-bottom:16px;overflow:visible}
#gw-edit-workspace .gwe-section-head{width:100%;padding:15px 22px;border:0;border-bottom:1px solid #f4f4f5;border-radius:12px 12px 0 0;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:12px;text-align:left;cursor:pointer;transition:background .12s}
#gw-edit-workspace .gwe-section-head:hover{background:#fafafa}
#gw-edit-workspace .gwe-section.is-collapsed .gwe-section-head{border-bottom-color:transparent;border-radius:12px}
#gw-edit-workspace .gwe-section-title{font-size:16px;font-weight:600;color:#09090b;margin:0;line-height:1.35}
#gw-edit-workspace .gwe-section-sub{font-size:13.5px;color:#71717a;margin:3px 0 0;line-height:1.5}
#gw-edit-workspace .gwe-chev{width:19px;height:19px;color:#71717a;flex:none;transition:transform .18s ease}
#gw-edit-workspace .gwe-section.is-collapsed .gwe-chev{transform:rotate(180deg)}
#gw-edit-workspace .gwe-section-body{padding:18px 22px 22px}
#gw-edit-workspace .gwe-section-body .row{--bs-gutter-y:1.15rem}
#gw-edit-workspace .gwe-section.is-collapsed .gwe-section-body{display:none}

#gw-edit-workspace .gwe-label-row{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:6px}
#gw-edit-workspace .gwe-label-row .form-label{margin-bottom:0}
#gw-edit-workspace .form-label{font-size:14px;font-weight:600;color:#18181b;margin-bottom:6px;line-height:1.45;display:block}
#gw-edit-workspace .gwe-req{color:#dc2626;margin-left:2px}
#gw-edit-workspace .gwe-tip{width:18px;height:18px;border-radius:50%;background:#2563eb;color:#fff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;cursor:help;flex:none}

#gw-edit-workspace .form-control,
#gw-edit-workspace .form-select{border:1px solid #e4e4e7;border-radius:8px;min-height:40px;height:40px;font-size:14.5px;line-height:1.45;color:#09090b;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.03);transition:border-color .15s,box-shadow .15s}
#gw-edit-workspace textarea.form-control{height:auto;min-height:84px;line-height:1.55}
#gw-edit-workspace .form-control:hover,
#gw-edit-workspace .form-select:hover{border-color:#d4d4d8}
#gw-edit-workspace .form-control:focus,
#gw-edit-workspace .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#gw-edit-workspace .form-control[readonly]{background:#fafafa;color:#52525b}

#gw-edit-workspace .gwe-field-box{display:flex;align-items:stretch;border:1px solid #e4e4e7;border-radius:8px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.03);overflow:hidden;transition:border-color .15s,box-shadow .15s}
#gw-edit-workspace .gwe-field-box:hover{border-color:#d4d4d8}
#gw-edit-workspace .gwe-field-box:focus-within{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
#gw-edit-workspace .gwe-affix{display:inline-flex;align-items:center;justify-content:center;padding:0 12px;background:#fafafa;color:#71717a;font-size:13.5px;font-weight:500;user-select:none;flex:none}
#gw-edit-workspace .gwe-affix.prefix{border-right:1px solid #e4e4e7}
#gw-edit-workspace .gwe-affix.suffix{border-left:1px solid #e4e4e7;min-width:40px}
#gw-edit-workspace .gwe-field-box input{border:0!important;box-shadow:none!important;background:transparent;height:40px;padding:0 12px;font-size:14.5px;color:#09090b;flex:1;min-width:0;outline:none;font-variant-numeric:tabular-nums}
#gw-edit-workspace .gwe-copy-btn{border:0;border-left:1px solid #e4e4e7;background:#fff;color:#71717a;width:40px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:none;transition:background .15s,color .15s}
#gw-edit-workspace .gwe-copy-btn:hover{background:#eff6ff;color:#2563eb}
#gw-edit-workspace .gwe-hint{display:block;margin-top:6px;font-size:13px;color:#71717a;line-height:1.55}

#gw-edit-workspace .gwe-tabs-box{border:1px solid #e4e4e7;border-radius:10px;background:#fff;overflow:visible}
#gw-edit-workspace .gwe-tab-nav{display:flex;align-items:center;gap:6px;padding:11px 16px;border-bottom:1px solid #f4f4f5;border-radius:10px 10px 0 0;background:#fafafa;overflow-x:auto}
#gw-edit-workspace .choices.is-open{z-index:40}
#gw-edit-workspace .choices__list--dropdown,
#gw-edit-workspace .ts-dropdown{z-index:50}
#gw-edit-workspace .gwe-tab-btn{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:8px;border:1px solid transparent;background:transparent;color:#52525b;font-size:14px;font-weight:500;cursor:pointer;white-space:nowrap;transition:background .14s,color .14s,border-color .14s}
#gw-edit-workspace .gwe-tab-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;flex:none;color:#71717a}
#gw-edit-workspace .gwe-tab-btn:hover{background:#f4f4f5;color:#09090b}
#gw-edit-workspace .gwe-tab-btn.is-active{background:#eff6ff;border-color:#bfdbfe;color:#2563eb;font-weight:600}
#gw-edit-workspace .gwe-tab-btn.is-active svg{color:#2563eb}
#gw-edit-workspace .gwe-tab-pane{display:none;padding:18px 20px 22px}
#gw-edit-workspace .gwe-tab-pane.is-active{display:block}
#gw-edit-workspace .gwe-pause-times{margin-top:16px;padding-top:16px;border-top:1px dashed #e4e4e7}
#gw-edit-workspace .gwe-pause-times.is-hidden{display:none}

#gw-edit-workspace .gwe-file-hidden{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;pointer-events:none}
#gw-edit-workspace .gwe-dropzone{position:relative;display:flex;align-items:center;justify-content:center;gap:12px;min-height:72px;padding:12px 16px;border:1px dashed #d4d4d8;border-radius:9px;background:#fafafa;cursor:pointer;margin:0;transition:border-color .15s,background .15s}
#gw-edit-workspace .gwe-dropzone:hover,#gw-edit-workspace .gwe-dropzone.is-dragover{border-color:#2563eb;background:#eff6ff}
#gw-edit-workspace .gwe-dz-preview{max-height:48px;max-width:110px;object-fit:contain;border-radius:6px;display:none;background:#fff;padding:3px;border:1px solid #e4e4e7}
#gw-edit-workspace .gwe-dropzone.has-img .gwe-dz-preview{display:block}
#gw-edit-workspace .gwe-dz-text{font-size:14px;color:#71717a;text-align:center;line-height:1.45}
#gw-edit-workspace .gwe-dz-text strong{color:#2563eb;font-weight:600}
#gw-edit-workspace .gwe-img-actions{display:none;align-items:center;gap:7px;margin-top:8px;flex-wrap:wrap}
#gw-edit-workspace .gwe-img-field.has-img .gwe-img-actions{display:flex}
#gw-edit-workspace .gwe-img-act{display:inline-flex;align-items:center;gap:5px;height:31px;padding:0 11px;border-radius:7px;border:1px solid #e4e4e7;background:#fff;color:#27272a;font-size:12.5px;font-weight:600;cursor:pointer;transition:background .14s,border-color .14s,color .14s}
#gw-edit-workspace .gwe-img-act:hover{background:#f4f4f5;border-color:#d4d4d8}
#gw-edit-workspace .gwe-img-act.primary{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}
#gw-edit-workspace .gwe-img-act.primary:hover{background:#dbeafe;border-color:#93c5fd}
#gw-edit-workspace .gwe-img-act.danger{color:#dc2626;border-color:#fecdd3;background:#fff1f2}
#gw-edit-workspace .gwe-img-act.danger:hover{background:#ffe4e6;border-color:#fda4af}
#gwe-crop-dialog{padding:0;border:1px solid #e4e4e7;border-radius:16px;background:#fff;width:min(460px,calc(100vw - 24px));box-shadow:0 24px 60px rgba(9,9,11,.28);overflow:hidden}
#gwe-crop-dialog::backdrop{background:rgba(9,9,11,.52);backdrop-filter:blur(3px)}
#gwe-crop-dialog header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e4e4e7}
#gwe-crop-dialog header h3{margin:0;font-size:15px;font-weight:700;color:#09090b}
#gwe-crop-dialog .gwe-crop-stage{padding:16px 18px 12px;text-align:center;background:#f8fafc}
#gwe-crop-canvas{width:280px;height:280px;max-width:100%;border-radius:12px;border:2px solid #2563eb;background:#fff;cursor:grab;touch-action:none;display:block;margin:0 auto;box-shadow:0 4px 16px rgba(15,23,42,.08)}
#gwe-crop-canvas:active{cursor:grabbing}
#gwe-crop-dialog .gwe-crop-tools{display:flex;flex-direction:column;gap:10px;padding:12px 18px 14px;border-top:1px solid #e4e4e7;background:#fff}
#gwe-crop-dialog .gwe-crop-row{display:flex;align-items:center;justify-content:space-between;gap:10px}
#gwe-crop-dialog .gwe-crop-row input[type="range"]{flex:1;accent-color:#2563eb}
#gwe-crop-dialog footer{padding:12px 18px;background:#fafafa;border-top:1px solid #e4e4e7;display:flex;justify-content:flex-end;gap:8px}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-img-act{background:#18181b;border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-img-act.primary{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-img-act.danger{background:rgba(220,38,38,.14);border-color:rgba(248,113,113,.35);color:#ef4444}
[data-bs-theme="dark"] #gwe-crop-dialog,[data-bs-theme="dark"] #gwe-crop-dialog .gwe-crop-tools{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #gwe-crop-dialog header h3{color:#f4f4f5}
[data-bs-theme="dark"] #gwe-crop-dialog .gwe-crop-stage{background:#111114}
[data-bs-theme="dark"] #gwe-crop-dialog footer{background:#111114;border-color:#27272a}

#gw-edit-workspace .gwe-radio-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
#gw-edit-workspace .gwe-radio-card{position:relative;display:flex;align-items:flex-start;justify-content:space-between;flex-direction:row-reverse;gap:14px;padding:16px 18px;border:1.5px solid #e4e4e7;border-radius:12px;background:#fff;cursor:pointer;margin:0;transition:border-color .16s ease,background-color .16s ease,box-shadow .16s ease,transform .16s ease;height:100%}
#gw-edit-workspace .gwe-radio-card:hover{border-color:#cbd5e1;background:#fafafa;box-shadow:0 2px 8px rgba(15,23,42,.04)}
#gw-edit-workspace .gwe-radio-card input{position:absolute;opacity:0;width:0;height:0}
#gw-edit-workspace .gwe-radio-dot{width:18px;height:18px;border-radius:50%;border:1.5px solid #cbd5e1;background:#fff;margin-top:2px;flex:none;transition:border-color .16s ease,background-color .16s ease,box-shadow .16s ease}
#gw-edit-workspace .gwe-radio-card:hover .gwe-radio-dot{border-color:#94a3b8}
#gw-edit-workspace .gwe-radio-card:has(input:checked){border-color:#2563eb;background:#f8fbff;box-shadow:0 2px 12px rgba(37,99,235,.09)}
#gw-edit-workspace .gwe-radio-card:has(input:checked) .gwe-radio-dot{border-color:#2563eb;background:#2563eb;box-shadow:inset 0 0 0 3.5px #fff}
#gw-edit-workspace .gwe-radio-title{font-size:14px;font-weight:600;color:#0f172a;line-height:1.35;letter-spacing:-.01em}
#gw-edit-workspace .gwe-radio-card:has(input:checked) .gwe-radio-title{color:#1e40af}
#gw-edit-workspace .gwe-radio-desc{font-size:12.5px;color:#64748b;line-height:1.5;margin-top:4px}

#gw-edit-workspace .gwe-lang-list{display:flex;flex-wrap:wrap;gap:7px;padding-top:4px}
#gw-edit-workspace .gwe-lang-pill{display:inline-flex;align-items:center;padding:5px 12px;border-radius:9999px;background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-size:13.5px;font-weight:600}

#gw-edit-workspace .gwe-notice{display:flex;align-items:flex-start;gap:12px;padding:14px 18px;margin-bottom:16px;border-radius:12px;background:#fffbeb;border:1px solid #fde68a;color:#78350f}
#gw-edit-workspace .gwe-notice-ico{flex:0 0 auto;width:20px;height:20px;margin-top:1px;color:#d97706}
#gw-edit-workspace .gwe-notice-body{flex:1;min-width:0;font-size:13.5px;line-height:1.55}
#gw-edit-workspace .gwe-notice-title{font-weight:600;color:#92400e;margin-bottom:2px}
#gw-edit-workspace .gwe-notice-link{display:inline-flex;align-items:center;gap:5px;margin-top:6px;padding:4px 10px;border-radius:7px;background:#fef3c7;border:1px solid #fcd34d;color:#92400e;font-size:12.5px;font-weight:600;text-decoration:none;transition:background .15s,border-color .15s}
#gw-edit-workspace .gwe-notice-link:hover{background:#fde68a;border-color:#f59e0b;color:#78350f}

#gw-edit-workspace .gwe-submit-bar{display:flex;align-items:center;justify-content:flex-start;gap:10px;padding-top:4px}

#gwe-delete-dialog{padding:0;border:1px solid #e4e4e7;border-radius:14px;background:#fff;width:min(420px,calc(100vw - 24px));box-shadow:0 24px 55px -14px rgba(9,9,11,.25);overflow:hidden}
#gwe-delete-dialog::backdrop{background:rgba(9,9,11,.42);backdrop-filter:blur(2px)}
#gwe-delete-dialog header{padding:16px 20px;border-bottom:1px solid #e4e4e7}
#gwe-delete-dialog header h3{margin:0;font-size:15.5px;font-weight:600;color:#09090b}
#gwe-delete-dialog .gwe-dlg-body{padding:16px 20px;font-size:14px;color:#52525b;line-height:1.5}
#gwe-delete-dialog footer{padding:12px 20px;background:#fafafa;border-top:1px solid #e4e4e7;display:flex;justify-content:flex-end;gap:8px}

@media (max-width: 767.98px){
    #gw-edit-workspace .gwe-section-head,
    #gw-edit-workspace .gwe-section-body{padding-inline:15px}
    #gw-edit-workspace .gwe-radio-grid{grid-template-columns:1fr}
}

[data-bs-theme="dark"] .gwe-btn{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .gwe-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}
[data-bs-theme="dark"] .gwe-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-section,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-section-head,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tabs-box,
[data-bs-theme="dark"] #gwe-delete-dialog{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-section-head:hover{background:#202024}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tab-nav{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tab-btn{color:#a1a1aa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tab-btn:hover{background:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tab-btn.is-active{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-tab-btn.is-active svg{color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-section-title,
[data-bs-theme="dark"] #gw-edit-workspace .form-label,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-title,
[data-bs-theme="dark"] #gwe-delete-dialog header h3{color:#f4f4f5}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-section-sub,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-hint,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-desc,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-dz-text,
[data-bs-theme="dark"] #gwe-delete-dialog .gwe-dlg-body{color:#a1a1aa}
[data-bs-theme="dark"] #gw-edit-workspace .form-control,
[data-bs-theme="dark"] #gw-edit-workspace .form-select,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-field-box,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-card,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-dropzone,
[data-bs-theme="dark"] #gw-edit-workspace .gwe-copy-btn{background:#111114;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-affix,
[data-bs-theme="dark"] #gwe-delete-dialog footer{background:#18181b;border-color:#27272a;color:#a1a1aa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-field-box input{color:#f4f4f5}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-card:hover{background:#1c1c21;border-color:#3f3f46}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-dot{background:#18181b;border-color:#3f3f46}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-card:has(input:checked){background:rgba(37,99,235,.12);border-color:#3b82f6;box-shadow:0 2px 12px rgba(37,99,235,.18)}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-card:has(input:checked) .gwe-radio-dot{border-color:#3b82f6;background:#3b82f6;box-shadow:inset 0 0 0 3.5px #18181b}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-radio-card:has(input:checked) .gwe-radio-title{color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-lang-pill{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-notice{background:rgba(245,158,11,.10);border-color:rgba(245,158,11,.28);color:#fde68a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-notice-ico{color:#f59e0b}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-notice-title{color:#fbbf24}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-notice-link{background:rgba(245,158,11,.16);border-color:rgba(245,158,11,.35);color:#fbbf24}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-notice-link:hover{background:rgba(245,158,11,.26);border-color:#f59e0b;color:#fef3c7}

/* Strict Validation + Readiness + Live Previews */
#gw-edit-workspace .gwe-invalid{border-color:#dc2626 !important;box-shadow:0 0 0 3px rgba(220,38,38,.14) !important}
#gw-edit-workspace .gwe-tab-btn{position:relative}
#gw-edit-workspace .gwe-tab-btn.has-err::after{content:'';width:7px;height:7px;border-radius:999px;background:#dc2626;position:absolute;top:6px;right:6px}
#gw-edit-workspace .gwe-ready-bar{display:flex;align-items:center;flex-wrap:wrap;gap:8px;padding:11px 15px;margin-bottom:16px;border-radius:12px;background:#ffffff;border:1px solid #e4e4e7;box-shadow:0 1px 2px rgba(15,23,42,.03)}
#gw-edit-workspace .gwe-ready-label{font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-right:4px}
#gw-edit-workspace .gwe-ready-chip{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;border:1px solid transparent;transition:all .15s ease}
#gw-edit-workspace .gwe-ready-chip.is-ok{background:#ecfdf5;border-color:#bbf7d0;color:#047857}
#gw-edit-workspace .gwe-ready-chip.is-warn{background:#fffbeb;border-color:#fde68a;color:#b45309;cursor:pointer}
#gw-edit-workspace .gwe-ready-chip.is-warn:hover{background:#fef3c7}
#gw-edit-workspace .gwe-ready-chip.is-muted{background:#f1f5f9;border-color:#e2e8f0;color:#475569}
#gw-edit-workspace .gwe-fee-preview{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-top:14px;padding:10px 14px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;font-size:12.5px;color:#334155}
#gw-edit-workspace .gwe-fee-preview strong{color:#0f172a;font-weight:700}
#gw-edit-workspace .gwe-fee-pill{font-size:11.5px;font-weight:600;padding:2px 9px;border-radius:999px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
#gw-edit-workspace .gwe-fee-pill.is-disc{background:#ecfdf5;color:#047857;border-color:#bbf7d0}
#gw-edit-workspace .gwe-fee-pill.is-err{background:#fef2f2;color:#dc2626;border-color:#fecaca}
#gw-edit-workspace .gwe-preview-box{margin-top:16px;padding:14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0}
#gw-edit-workspace .gwe-preview-caption{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:10px}
#gw-edit-workspace .gwe-preview-tile{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:11px;background:#ffffff;border:1.5px solid #e2e8f0;max-width:340px;box-shadow:0 2px 8px rgba(15,23,42,.04)}
#gw-edit-workspace .gwe-preview-logo{width:44px;height:44px;border-radius:9px;object-fit:contain;background:#f8fafc;border:1px solid #e2e8f0;padding:4px;flex-shrink:0}
#gw-edit-workspace .gwe-preview-name{font-size:14px;font-weight:600;color:#0f172a;line-height:1.25}
#gw-edit-workspace .gwe-preview-meta{display:flex;align-items:center;gap:6px;margin-top:3px;font-size:11.5px;color:#64748b}
#gw-edit-workspace .gwe-dirty-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:999px;background:#fffbeb;border:1px solid #fde68a;color:#b45309;font-size:12px;font-weight:600}
#gw-edit-workspace .gwe-dirty-dot{width:7px;height:7px;border-radius:999px;background:#f59e0b}

[data-bs-theme="dark"] #gw-edit-workspace .gwe-ready-bar{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-ready-chip.is-ok{background:rgba(16,185,129,.14);border-color:rgba(16,185,129,.3);color:#34d399}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-ready-chip.is-warn{background:rgba(245,158,11,.14);border-color:rgba(245,158,11,.3);color:#fbbf24}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-ready-chip.is-muted{background:#27272a;border-color:#3f3f46;color:#a1a1aa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-fee-preview{background:#111114;border-color:#27272a;color:#cbd5e1}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-fee-preview strong{color:#f8fafc}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-fee-pill{background:rgba(37,99,235,.18);border-color:rgba(96,165,250,.35);color:#60a5fa}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-fee-pill.is-disc{background:rgba(16,185,129,.16);border-color:rgba(52,211,153,.35);color:#34d399}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-fee-pill.is-err{background:rgba(239,68,68,.16);border-color:rgba(248,113,113,.35);color:#f87171}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-preview-box{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-preview-tile{background:#18181b;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-preview-logo{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-preview-name{color:#f4f4f5}
[data-bs-theme="dark"] #gw-edit-workspace .gwe-dirty-pill{background:rgba(245,158,11,.14);border-color:rgba(245,158,11,.35);color:#fbbf24}
</style>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl" style="max-width:none;">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">
                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                        <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="load_content('Gateways','<?php echo $site_url.$path_admin ?>/gateways','nav-item-gateways')">Gateways</a></li>
                        <li class="breadcrumb-item active"><a href="javascript:void(0)">Edit</a></li>
                    </ol>
                </div>
                <div class="gwe-title-row">
                    <h2 class="page-title mb-0">Edit Gateway</h2>
                    <span class="gwe-status-pill <?php echo $gwStatus === 'active' ? 'active' : 'inactive'; ?>"><?php echo ucfirst($gwStatus); ?></span>
                </div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="gwe-head-right">
                    <?php if ($allowDelete): ?>
                    <button type="button" class="gwe-btn danger" id="gwe-delete-open">
                        <svg class="gwe-solid-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>
                        Delete
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body" id="gw-edit-workspace">
    <div class="container-xl">
        <form class="form-submit" id="gw-edit-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="action" value="gateway-setting-update">
            <input type="hidden" name="gateway-id" value="<?php echo htmlspecialchars($gwRow['gateway_id'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="primary_color" value="<?php echo htmlspecialchars($gwRow['primary_color'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="text_color" value="<?php echo htmlspecialchars($gwRow['text_color'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="btn_color" value="<?php echo htmlspecialchars($gwRow['btn_color'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="btn_text_color" value="<?php echo htmlspecialchars($gwRow['btn_text_color'], ENT_QUOTES, 'UTF-8'); ?>">

            <?php
                $gweActiveDevices = 0;
                $gweNeedsCompanion = ($isMfs || $gwSlug === 'banglaqr' || ($gwRow['tab'] ?? '') === 'bank');
                if ($gweNeedsCompanion) {
                    $gweBrandId = escape_string((string)($global_response_brand['response'][0]['brand_id'] ?? ''));
                    $gweDevRes = json_decode(getData($db_prefix . 'device', 'WHERE status = "used" AND brand_id = "' . $gweBrandId . '"'), true);
                    if (!empty($gweDevRes['status']) && !empty($gweDevRes['response'])) {
                        $gweActiveDevices = count($gweDevRes['response']);
                    }
                }
            ?>
            <div class="gwe-ready-bar" id="gwe-ready-bar" data-needs-companion="<?php echo $gweNeedsCompanion ? '1' : '0'; ?>" data-active-devices="<?php echo (int)$gweActiveDevices; ?>" data-gw-slug="<?php echo htmlspecialchars($gwSlug, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="gwe-ready-label">Readiness</span>
                <span class="gwe-ready-chip is-muted" id="gwe-chip-status">Status</span>
                <span class="gwe-ready-chip is-ok" id="gwe-chip-req">Checking fields…</span>
                <?php if ($gweNeedsCompanion): ?>
                    <?php if ($gweActiveDevices > 0): ?>
                        <span class="gwe-ready-chip is-ok" id="gwe-chip-device">✓ Companion Device (<?php echo (int)$gweActiveDevices; ?> active)</span>
                    <?php else: ?>
                        <span class="gwe-ready-chip is-warn" id="gwe-chip-device" onclick="load_content('Devices','<?php echo $site_url.$path_admin ?>/devices','nav-item-devices')" title="Connect Companion App for SMS auto-verify">⚠ No Active Companion Device</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if ($gwSlug === 'banglaqr'): ?>
            <div class="gwe-notice" role="note">
                <svg class="gwe-notice-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <div class="gwe-notice-body">
                    <div class="gwe-notice-title">BanglaQR Auto-Verification Notice</div>
                    <div>Auto-verification relies on each bank or MFS provider's settlement SMS format, and not every provider could be live-tested with real accounts. If you run into a verification mismatch — or your bank isn't listed yet — please send a sample settlement SMS pattern (with personal details masked) via our Telegram bot so we can add or update it in the next release.</div>
                    <a class="gwe-notice-link" href="https://t.me/profess0rpay_bot" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/></svg>
                        Report SMS Pattern via @profess0rpay_bot
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="gwe-section">
                <button type="button" class="gwe-section-head" aria-expanded="true">
                    <div>
                        <h3 class="gwe-section-title">Gateway Information</h3>
                        <p class="gwe-section-sub">Basic gateway configuration, limits, fees, and display settings</p>
                    </div>
                    <svg class="gwe-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
                </button>
                <div class="gwe-section-body">
                    <div class="row g-3">
                        <div class="col-md-4" data-gwe-label="Gateway Name">
                            <label class="form-label">Gateway Name</label>
                            <input type="text" class="form-control" name="gateway_name" value="<?php echo htmlspecialchars($gwRow['name'], ENT_QUOTES, 'UTF-8'); ?>" readonly>
                            <span class="gwe-hint">Internal label in the admin panel. Never shown to customers.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Display Name">
                            <label class="form-label">Display Name<span class="gwe-req">*</span></label>
                            <input type="text" class="form-control" name="display_name" value="<?php echo htmlspecialchars($gwRow['display'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter display name" required>
                            <span class="gwe-hint">The name displayed to users during checkout.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Currency">
                            <label for="currency" class="form-label">Currency<span class="gwe-req">*</span></label>
                            <select class="js-select" id="currency" name="currency" data-search="true" data-remove="true" data-placeholder="Select currency" required onchange="FNcurrency()">
                                <?php
                                    $response_brand = json_decode(
                                        getData($db_prefix . 'currency', 'WHERE brand_id ="'.$gwBrandId.'" ORDER BY 1 DESC'),
                                        true
                                    );
                                    if ($response_brand['status'] == true) {
                                        foreach ($response_brand['response'] as $row) {
                                            $isSelected = ($row['code'] === $gwCurrency) ? 'selected' : '';
                                            echo '<option value="'.htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8').'" '.$isSelected.'>'.htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8').'</option>';
                                        }
                                    }
                                ?>
                            </select>
                            <span class="gwe-hint">Currency used for this gateway.</span>
                        </div>

                        <div class="col-md-4" data-gwe-label="Minimum Amount">
                            <label class="form-label">Minimum Amount<span class="gwe-req">*</span></label>
                            <div class="gwe-field-box">
                                <span class="gwe-affix prefix gt-currency"><?php echo htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                <input type="text" name="min_amount" value="<?php echo money_round($gwRow['min_allow']); ?>" placeholder="0" required>
                            </div>
                            <span class="gwe-hint">Minimum transaction amount allowed.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Maximum Amount">
                            <div class="gwe-label-row">
                                <label class="form-label">Maximum Amount<span class="gwe-req">*</span></label>
                                <span class="gwe-tip" title="Set 0 for no maximum limit.">?</span>
                            </div>
                            <div class="gwe-field-box">
                                <span class="gwe-affix prefix gt-currency"><?php echo htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                <input type="text" name="max_amount" value="<?php echo money_round($gwRow['max_allow']); ?>" placeholder="0" required>
                            </div>
                            <span class="gwe-hint">Maximum transaction amount allowed.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Status">
                            <label for="status" class="form-label">Status<span class="gwe-req">*</span></label>
                            <select class="js-select" id="status" name="status" data-search="true" data-remove="true" data-placeholder="Select status" required onchange="FNcurrency()">
                                <option value="active" <?php echo ($gwStatus == "active") ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($gwStatus == "inactive") ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <span class="gwe-hint">Controls visibility on checkout.</span>
                        </div>

                        <div class="col-md-4" data-gwe-label="Fixed Discount">
                            <label class="form-label">Fixed Discount</label>
                            <div class="gwe-field-box">
                                <span class="gwe-affix prefix gt-currency"><?php echo htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                <input type="text" name="fixed_discount" value="<?php echo money_round($gwRow['fixed_discount']); ?>" placeholder="0">
                            </div>
                            <span class="gwe-hint">Optional fixed discount applied per transaction.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Percentage Discount">
                            <label class="form-label">Percentage Discount</label>
                            <div class="gwe-field-box">
                                <input type="text" name="percentage_discount" value="<?php echo money_round($gwRow['percentage_discount']); ?>" placeholder="0">
                                <span class="gwe-affix suffix">%</span>
                            </div>
                            <span class="gwe-hint">Optional percentage discount applied per transaction.</span>
                        </div>
                        <div class="col-md-4" data-gwe-label="Sort Order">
                            <label class="form-label">Sort Order</label>
                            <input type="number" class="form-control" name="sort_order" value="<?php echo htmlspecialchars((string)($gwRow['sort_order'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>" placeholder="0">
                            <span class="gwe-hint">Lower numbers appear first on checkout.</span>
                        </div>

                        <div class="col-md-6" data-gwe-label="Fixed Charge">
                            <label class="form-label">Fixed Charge</label>
                            <div class="gwe-field-box">
                                <span class="gwe-affix prefix gt-currency"><?php echo htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                <input type="text" name="fixed_charge" value="<?php echo money_round($gwRow['fixed_charge']); ?>" placeholder="0">
                            </div>
                            <span class="gwe-hint">Optional fixed fee charged per transaction.</span>
                        </div>
                        <div class="col-md-6" data-gwe-label="Percentage Charge">
                            <label class="form-label">Percentage Charge</label>
                            <div class="gwe-field-box">
                                <input type="text" name="percentage_charge" value="<?php echo money_round($gwRow['percentage_charge']); ?>" placeholder="0">
                                <span class="gwe-affix suffix">%</span>
                            </div>
                            <span class="gwe-hint">Optional percentage fee charged per transaction.</span>
                        </div>
                    </div>
                    <div class="gwe-fee-preview" id="gwe-fee-preview">
                        <span id="gwe-fee-preview-text">Calculating fee preview…</span>
                        <span class="gwe-fee-pill" id="gwe-fee-preview-pill">Exact amount</span>
                    </div>
                </div>
            </div>

            <div class="gwe-section">
                <button type="button" class="gwe-section-head" aria-expanded="true">
                    <div>
                        <h3 class="gwe-section-title">Configuration</h3>
                        <p class="gwe-section-sub">Gateway-specific parameters, verification, QR code, and branding</p>
                    </div>
                    <svg class="gwe-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
                </button>
                <div class="gwe-section-body">
                    <div class="gwe-tabs-box">
                        <div class="gwe-tab-nav" role="tablist">
                            <?php if ($hasAccountTab): ?>
                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'account' ? ' is-active' : '' ?>" data-gwe-tab="account" role="tab">
                                <svg viewBox="0 0 24 24"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
                                Account
                            </button>
                            <?php endif; ?>

                            <?php if ($hasVerificationTab): ?>
                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'verification' ? ' is-active' : '' ?>" data-gwe-tab="verification" role="tab">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                                Verification
                            </button>
                            <?php endif; ?>

                            <?php if ($hasAdvancedTab): ?>
                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'advanced' ? ' is-active' : '' ?>" data-gwe-tab="advanced" role="tab">
                                <svg viewBox="0 0 24 24"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2" fill="currentColor"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2" fill="currentColor"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="10" cy="18" r="2" fill="currentColor"/></svg>
                                Advanced
                            </button>
                            <?php endif; ?>

                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'availability' ? ' is-active' : '' ?>" data-gwe-tab="availability" role="tab">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                Availability
                            </button>

                            <?php if ($hasMediaTab): ?>
                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'media' ? ' is-active' : '' ?>" data-gwe-tab="media" role="tab">
                                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v3h-3M14 20h6"/></svg>
                                QR &amp; Media
                            </button>
                            <?php endif; ?>

                            <button type="button" class="gwe-tab-btn<?= $defaultTab === 'branding' ? ' is-active' : '' ?>" data-gwe-tab="branding" role="tab">
                                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                Logo &amp; Languages
                            </button>
                        </div>

                        <?php if ($hasAccountTab): ?>
                        <div class="gwe-tab-pane<?= $defaultTab === 'account' ? ' is-active' : '' ?>" data-gwe-pane="account">
                            <div class="row g-3">
                                <?php if($isApi && !preg_match('/(?:^|-)paystation$/i', (string)($slug ?? ''))): ?>
                                <div class="col-md-6">
                                    <label class="form-label">IPN URL</label>
                                    <div class="gwe-field-box">
                                        <input type="text" value="<?php echo htmlspecialchars($site_url.'ipn/'.$ref, ENT_QUOTES, 'UTF-8'); ?>" readonly style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:13.5px;">
                                        <button class="gwe-copy-btn" type="button" onclick="copyContent('<?php echo htmlspecialchars($site_url.'ipn/'.$ref, ENT_QUOTES, 'UTF-8'); ?>', 'Copied!', 'IPN url copied successfully.')" title="Copy IPN URL" aria-label="Copy IPN URL">
                                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                                        </button>
                                    </div>
                                    <span class="gwe-hint">Callback URL for your gateway provider.</span>
                                </div>
                                <?php endif; ?>
                                <?php foreach ($tabAccountFields as $f) { gwe_render_field($f, $ref, $gwBrandId, $db_prefix, $gwCurrency); } ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasVerificationTab): ?>
                        <div class="gwe-tab-pane<?= $defaultTab === 'verification' ? ' is-active' : '' ?>" data-gwe-pane="verification">
                            <div class="row g-3">
                                <?php foreach ($tabVerificationFields as $f) { gwe_render_field($f, $ref, $gwBrandId, $db_prefix, $gwCurrency); } ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasAdvancedTab): ?>
                        <div class="gwe-tab-pane<?= $defaultTab === 'advanced' ? ' is-active' : '' ?>" data-gwe-pane="advanced">
                            <div class="row g-3">
                                <?php foreach ($tabAdvancedFields as $f) { gwe_render_field($f, $ref, $gwBrandId, $db_prefix, $gwCurrency); } ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="gwe-tab-pane<?= $defaultTab === 'availability' ? ' is-active' : '' ?>" data-gwe-pane="availability">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="gwe-pause-hours">Pause Payments During Set Hours</label>
                                    <select class="form-select" id="gwe-pause-hours" name="pause_payments_hours">
                                        <option value="disable" <?= ($pauseHoursVal === 'disable' ? 'selected' : '') ?>>Disable</option>
                                        <option value="enable" <?= ($pauseHoursVal === 'enable' ? 'selected' : '') ?>>Enable</option>
                                    </select>
                                    <span class="gwe-hint">Useful when nobody watches the account overnight, or the provider restricts transactions during certain hours.</span>
                                </div>
                            </div>
                            <div class="gwe-pause-times<?= $pauseHoursVal !== 'enable' ? ' is-hidden' : '' ?>" id="gwe-pause-times">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="gwe-pause-start">Pause From</label>
                                        <input type="time" class="form-control" id="gwe-pause-start" name="pause_start_time" value="<?php echo htmlspecialchars((string)$pauseStartVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        <span class="gwe-hint">Daily start time when this gateway stops accepting payments.</span>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="gwe-pause-end">Pause Until</label>
                                        <input type="time" class="form-control" id="gwe-pause-end" name="pause_end_time" value="<?php echo htmlspecialchars((string)$pauseEndVal, ENT_QUOTES, 'UTF-8'); ?>">
                                        <span class="gwe-hint">Daily time when this gateway automatically resumes.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($hasMediaTab): ?>
                        <div class="gwe-tab-pane<?= $defaultTab === 'media' ? ' is-active' : '' ?>" data-gwe-pane="media">
                            <div class="row g-3">
                                <?php if($isMfs && $gwSlug !== 'banglaqr'):
                                    $response_qr_status = json_decode(getData($db_prefix.'gateways_parameter','WHERE gateway_id = "'.$ref.'" AND brand_id = "'.$gwBrandId.'" AND option_name = "qr_code_status"'),true);
                                    $qr_status_val = $response_qr_status['response'][0]['value'] ?? 'enabled';
                                ?>
                                <div class="col-md-6">
                                    <label class="form-label">QR Code Status</label>
                                    <select class="form-select" name="qr_code_status">
                                        <option value="enabled" <?= ($qr_status_val == 'enabled' ? 'selected' : '') ?>>Enabled</option>
                                        <option value="disabled" <?= ($qr_status_val == 'disabled' ? 'selected' : '') ?>>Disabled</option>
                                    </select>
                                    <span class="gwe-hint">Show or hide QR code on the checkout screen.</span>
                                </div>
                                <?php endif; ?>
                                <?php foreach ($tabMediaFields as $f) { gwe_render_field($f, $ref, $gwBrandId, $db_prefix, $gwCurrency); } ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="gwe-tab-pane<?= $defaultTab === 'branding' ? ' is-active' : '' ?>" data-gwe-pane="branding">
                            <div class="row g-3 align-items-start">
                                <div class="col-md-6">
                                    <label for="gateway_logo" class="form-label">Gateway Logo</label>
                                    <label class="gwe-dropzone<?php echo $final_logo_url !== '' ? ' has-img' : ''; ?>" id="wrap-preview2">
                                        <input type="file" class="gwe-file-hidden img-input" id="gateway_logo" name="gateway_logo" data-preview="preview2" accept="image/*">
                                        <img src="<?php echo htmlspecialchars($final_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Gateway logo" id="preview2" class="gwe-dz-preview" onerror="var w=this.closest('.gwe-dropzone');if(w)w.classList.remove('has-img');">
                                        <span class="gwe-dz-text">Drag &amp; Drop your logo or <strong>Browse</strong></span>
                                    </label>
                                    <span class="gwe-hint">Recommended: 500×250px (JPG, PNG · Max 2 MB).</span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Supported Languages</label>
                                    <?php if (!empty($supported_languages)): ?>
                                        <div class="gwe-lang-list">
                                            <?php foreach ($supported_languages as $language): ?>
                                                <span class="gwe-lang-pill"><?php echo htmlspecialchars($language, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                        <span class="gwe-hint">Available checkout instruction translations for this gateway.</span>
                                    <?php else: ?>
                                        <p class="text-muted m-0" style="font-size:13px;">No supported languages available.</p>
                                    <?php endif; ?>
                                    <div class="gwe-preview-box">
                                        <div class="gwe-preview-caption">Live Checkout Tile Preview</div>
                                        <div class="gwe-preview-tile">
                                            <img id="gwe-live-logo" class="gwe-preview-logo" src="<?php echo htmlspecialchars($final_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                            <div style="min-width:0;flex:1;">
                                                <div class="gwe-preview-name" id="gwe-live-name"><?php echo htmlspecialchars($gwRow['display'] ?: $gwRow['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="gwe-preview-meta">
                                                    <span id="gwe-live-currency"><?php echo htmlspecialchars($gwCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <span id="gwe-live-badge" class="gwe-fee-pill d-none"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="gwe-submit-bar">
                <button class="gwe-btn primary btn-saveChanges" type="submit">Save changes</button>
                <button type="button" class="gwe-btn" onclick="load_content('Gateways','<?php echo $site_url.$path_admin ?>/gateways','nav-item-gateways')">Back</button>
                <span class="gwe-dirty-pill d-none" id="gwe-dirty-pill"><span class="gwe-dirty-dot"></span> Unsaved changes</span>
            </div>
        </form>
    </div>

    <?php if ($allowDelete): ?>
    <dialog id="gwe-delete-dialog" aria-labelledby="gwe-dlg-title">
        <header><h3 id="gwe-dlg-title">Delete gateway?</h3></header>
        <div class="gwe-dlg-body">
            Permanently delete <strong><?php echo htmlspecialchars($gwRow['display'] ?: $gwRow['name'], ENT_QUOTES, 'UTF-8'); ?></strong>? This action cannot be undone.
        </div>
        <footer>
            <button type="button" class="gwe-btn" id="gwe-dlg-cancel">Cancel</button>
            <button type="button" class="gwe-btn danger" id="gwe-dlg-confirm">Delete</button>
        </footer>
    </dialog>
    <?php endif; ?>

    <dialog id="gwe-crop-dialog" aria-labelledby="gwe-crop-title">
        <header>
            <h3 id="gwe-crop-title">Edit / Crop QR Image</h3>
            <button type="button" class="gwe-btn" id="gwe-crop-close" style="height:30px;padding:0 10px;font-size:12.5px;">&#10005;</button>
        </header>
        <div class="gwe-crop-stage">
            <canvas id="gwe-crop-canvas" width="560" height="560"></canvas>
            <div style="font-size:11.5px;color:#71717a;margin-top:8px;">Drag to position &middot; Use Zoom &amp; Rotate to frame the QR cleanly</div>
        </div>
        <div class="gwe-crop-tools">
            <div class="gwe-crop-row">
                <span style="font-size:12.5px;font-weight:600;min-width:44px;">Zoom</span>
                <input type="range" id="gwe-crop-zoom" min="0.5" max="3" step="0.02" value="1">
                <button type="button" class="gwe-btn" id="gwe-crop-rot-l" style="height:30px;padding:0 10px;font-size:12px;" title="Rotate Left">&#8634; -90&deg;</button>
                <button type="button" class="gwe-btn" id="gwe-crop-rot-r" style="height:30px;padding:0 10px;font-size:12px;" title="Rotate Right">&#8635; +90&deg;</button>
            </div>
        </div>
        <footer>
            <button type="button" class="gwe-btn" id="gwe-crop-reset">Reset</button>
            <button type="button" class="gwe-btn" id="gwe-crop-cancel">Cancel</button>
            <button type="button" class="gwe-btn primary" id="gwe-crop-apply">Apply Crop</button>
        </footer>
    </dialog>
</div>

<script data-cfasync="false">
(function ($) {
    // Ensure body scroll is unlocked after navigating from an offcanvas/modal
    document.querySelectorAll('.offcanvas-backdrop, .modal-backdrop').forEach(function (el) { el.remove(); });
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');

    var ENDPOINT_URL = <?= json_encode($site_url . $path_admin . '/dashboard', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var GATEWAYS_URL = <?= json_encode($site_url . $path_admin . '/gateways', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var GATEWAY_ID   = <?= json_encode((string)$gwRow['gateway_id'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    function FNcurrency() {
        var sel = document.querySelector('#currency');
        if (!sel) return;
        var val = sel.value;
        document.querySelectorAll('.gt-currency').forEach(function (el) { el.textContent = val; });
    }
    window.FNcurrency = FNcurrency;

    function notice(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') {
            createToast({ title: title || (ok ? 'Saved' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 5500, top: 70 });
        }
    }

    function activateTab(tabKey) {
        document.querySelectorAll('#gw-edit-workspace .gwe-tab-btn').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-gwe-tab') === tabKey);
        });
        document.querySelectorAll('#gw-edit-workspace .gwe-tab-pane').forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-gwe-pane') === tabKey);
        });
    }

    document.querySelectorAll('#gw-edit-workspace .gwe-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(this.getAttribute('data-gwe-tab'));
        });
    });

    var pauseSel = document.getElementById('gwe-pause-hours');
    var pauseTimes = document.getElementById('gwe-pause-times');
    if (pauseSel && pauseTimes) {
        pauseSel.addEventListener('change', function () {
            pauseTimes.classList.toggle('is-hidden', this.value !== 'enable');
        });
    }

    document.querySelectorAll('#gw-edit-workspace .gwe-section-head').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var sec = this.closest('.gwe-section');
            if (!sec) return;
            var collapsed = sec.classList.toggle('is-collapsed');
            this.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    });

    function previewImageFile(input, file) {
        var previewId = input.dataset.preview;
        var preview = document.getElementById(previewId);
        var wrap = document.getElementById('wrap-' + previewId);
        if (!file || !preview) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            notice('error', 'Action required!', 'The selected file is not a supported image format.');
            input.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            notice('error', 'Action required!', 'Image size exceeds the maximum allowed limit (Max: 2 MB).');
            input.value = '';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            if (wrap) wrap.classList.add('has-img');
            var fieldBox = document.getElementById('field-' + previewId);
            if (fieldBox) fieldBox.classList.add('has-img');
            var rem = document.getElementById('remove-' + previewId);
            if (rem) rem.value = '0';
            if (input.name === 'qr_code' && typeof window.bqrAutoDecodeImage === 'function') {
                window.bqrAutoDecodeImage(e.target.result);
            }
        };
        reader.readAsDataURL(file);
    }

    // QR / Image Edit, Crop, Change, Remove controls
    (function initImageEditor() {
        var dlg = document.getElementById('gwe-crop-dialog');
        var canvas = document.getElementById('gwe-crop-canvas');
        var zoomEl = document.getElementById('gwe-crop-zoom');
        if (!dlg || !canvas) return;
        var ctx = canvas.getContext('2d');
        var curField = null, curImg = null, zoom = 1, rot = 0, offX = 0, offY = 0, dragging = false, sx = 0, sy = 0;

        function drawCrop() {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            if (!curImg) return;
            var fit = Math.min(canvas.width / curImg.width, canvas.height / curImg.height);
            var sc = fit * zoom;
            ctx.save();
            ctx.translate(canvas.width / 2 + offX, canvas.height / 2 + offY);
            ctx.rotate((rot * Math.PI) / 180);
            ctx.scale(sc, sc);
            ctx.drawImage(curImg, -curImg.width / 2, -curImg.height / 2);
            ctx.restore();
        }

        function openCrop(fieldName) {
            var preview = document.getElementById(fieldName);
            if (!preview || !preview.getAttribute('src')) return;
            curField = fieldName;
            zoom = 1; rot = 0; offX = 0; offY = 0;
            if (zoomEl) zoomEl.value = '1';
            var img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function () {
                curImg = img;
                drawCrop();
                dlg.showModal();
            };
            img.src = preview.src;
        }

        if (zoomEl) zoomEl.addEventListener('input', function () { zoom = parseFloat(this.value) || 1; drawCrop(); });
        var rotL = document.getElementById('gwe-crop-rot-l');
        var rotR = document.getElementById('gwe-crop-rot-r');
        var resetBtn = document.getElementById('gwe-crop-reset');
        var closeBtn = document.getElementById('gwe-crop-close');
        var cancelBtn = document.getElementById('gwe-crop-cancel');
        var applyBtn = document.getElementById('gwe-crop-apply');

        if (rotL) rotL.addEventListener('click', function () { rot = (rot - 90) % 360; drawCrop(); });
        if (rotR) rotR.addEventListener('click', function () { rot = (rot + 90) % 360; drawCrop(); });
        if (resetBtn) resetBtn.addEventListener('click', function () { zoom = 1; rot = 0; offX = 0; offY = 0; if (zoomEl) zoomEl.value = '1'; drawCrop(); });
        [closeBtn, cancelBtn].forEach(function (b) { if (b) b.addEventListener('click', function () { if (dlg.open) dlg.close(); }); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });

        function pt(e) {
            var r = canvas.getBoundingClientRect();
            var t = e.touches ? e.touches[0] : e;
            return { x: (t.clientX - r.left) * (canvas.width / r.width), y: (t.clientY - r.top) * (canvas.height / r.height) };
        }
        canvas.addEventListener('mousedown', function (e) { dragging = true; var p = pt(e); sx = p.x - offX; sy = p.y - offY; });
        window.addEventListener('mousemove', function (e) { if (!dragging) return; var p = pt(e); offX = p.x - sx; offY = p.y - sy; drawCrop(); });
        window.addEventListener('mouseup', function () { dragging = false; });
        canvas.addEventListener('touchstart', function (e) { dragging = true; var p = pt(e); sx = p.x - offX; sy = p.y - offY; }, { passive: true });
        canvas.addEventListener('touchmove', function (e) { if (!dragging) return; var p = pt(e); offX = p.x - sx; offY = p.y - sy; drawCrop(); }, { passive: true });
        canvas.addEventListener('touchend', function () { dragging = false; });

        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                if (!curField) return;
                canvas.toBlob(function (blob) {
                    if (!blob) return;
                    var file = new File([blob], curField + '_edited.png', { type: 'image/png' });
                    var wrap = document.getElementById('wrap-' + curField);
                    var input = wrap ? wrap.querySelector('input[type="file"]') : null;
                    if (input) {
                        try {
                            var dt = new DataTransfer();
                            dt.items.add(file);
                            input.files = dt.files;
                        } catch (err) {}
                        previewImageFile(input, file);
                    }
                    if (dlg.open) dlg.close();
                }, 'image/png', 0.95);
            });
        }

        document.querySelectorAll('#gw-edit-workspace [data-gwe-crop]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var fname = this.getAttribute('data-gwe-crop');
                var preview = document.getElementById(fname);
                var wrap = document.getElementById('wrap-' + fname);
                var inp = wrap ? wrap.querySelector('input[type="file"]') : null;
                if (typeof window.ppOpenImageEditor === 'function' && preview && preview.src) {
                    window.ppOpenImageEditor({
                        src: preview.src,
                        title: fname === 'qr_code' ? 'Edit QR Code' : 'Edit Image',
                        aspect: fname === 'qr_code' ? 1 : NaN,
                        fileName: fname + '.png',
                        onApply: function (file, dataUrl) {
                            if (inp) {
                                try {
                                    var dt = new DataTransfer();
                                    dt.items.add(file);
                                    inp.files = dt.files;
                                } catch (e) {}
                                previewImageFile(inp, file);
                            } else if (preview) {
                                preview.src = dataUrl;
                            }
                        }
                    });
                } else {
                    openCrop(fname);
                }
            });
        });
        document.querySelectorAll('#gw-edit-workspace [data-gwe-change]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var wrap = document.getElementById('wrap-' + this.getAttribute('data-gwe-change'));
                var inp = wrap ? wrap.querySelector('input[type="file"]') : null;
                if (inp) inp.click();
            });
        });
        document.querySelectorAll('#gw-edit-workspace [data-gwe-remove]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var fname = this.getAttribute('data-gwe-remove');
                var preview = document.getElementById(fname);
                var wrap = document.getElementById('wrap-' + fname);
                var fieldBox = document.getElementById('field-' + fname);
                var rem = document.getElementById('remove-' + fname);
                var inp = wrap ? wrap.querySelector('input[type="file"]') : null;
                if (inp) inp.value = '';
                if (preview) preview.removeAttribute('src');
                if (wrap) wrap.classList.remove('has-img');
                if (fieldBox) fieldBox.classList.remove('has-img');
                if (rem) rem.value = '1';
                if (fname === 'qr_code') {
                    var emv = document.querySelector('#gw-edit-form [name="emv_payload"]');
                    if (emv) emv.value = '';
                }
            });
        });
    })();

    document.querySelectorAll('#gw-edit-workspace .img-input').forEach(function (input) {
        input.addEventListener('change', function () {
            if (this.files && this.files[0]) previewImageFile(this, this.files[0]);
        });
    });

    document.querySelectorAll('#gw-edit-workspace .gwe-dropzone').forEach(function (zone) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); zone.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); zone.classList.remove('is-dragover'); });
        });
        zone.addEventListener('drop', function (e) {
            var files = e.dataTransfer && e.dataTransfer.files;
            var input = zone.querySelector('input[type="file"]');
            if (files && files.length && input) {
                try {
                    var dt = new DataTransfer();
                    dt.items.add(files[0]);
                    input.files = dt.files;
                } catch (err) {}
                previewImageFile(input, files[0]);
            }
        });
    });

    var delDlg = document.getElementById('gwe-delete-dialog');
    var delOpen = document.getElementById('gwe-delete-open');
    var delCancel = document.getElementById('gwe-dlg-cancel');
    var delConfirm = document.getElementById('gwe-dlg-confirm');
    if (delOpen && delDlg) {
        delOpen.addEventListener('click', function () { delDlg.showModal(); });
        delCancel.addEventListener('click', function () { if (delDlg.open) delDlg.close(); });
        delDlg.addEventListener('click', function (e) { if (e.target === delDlg) delDlg.close(); });
        delConfirm.addEventListener('click', function () {
            var orig = delConfirm.textContent;
            delConfirm.disabled = true;
            delConfirm.textContent = 'Deleting...';
            $.ajax({
                type: 'POST', url: ENDPOINT_URL, dataType: 'json',
                data: { action: 'gateways-delete', csrf_token: $('input[name="csrf_token_default"]').val() || '', ItemID: GATEWAY_ID },
                success: function (res) {
                    delConfirm.disabled = false;
                    delConfirm.textContent = orig;
                    if (res && res.csrf_token) {
                        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = res.csrf_token; });
                    }
                    if (res && res.status === 'true') {
                        if (delDlg.open) delDlg.close();
                        notice('success', res.title, res.message);
                        load_content('Gateways', GATEWAYS_URL, 'nav-item-gateways');
                    } else {
                        notice('error', res && res.title, res && res.message);
                    }
                },
                error: function () {
                    delConfirm.disabled = false;
                    delConfirm.textContent = orig;
                    notice('error');
                }
            });
        });
    }

    // Ensure hidden required field inside another tab auto-switches tab if empty
    $('#gw-edit-form')[0].addEventListener('invalid', function (e) {
        var pane = e.target && e.target.closest ? e.target.closest('.gwe-tab-pane') : null;
        if (pane && !pane.classList.contains('is-active')) {
            activateTab(pane.getAttribute('data-gwe-pane'));
        }
    }, true);

    // Mutually exclusive Discount vs Charge rule
    (function initExclusiveDiscountCharge() {
        var f = document.getElementById('gw-edit-form');
        if (!f) return;
        var fixD = f.querySelector('input[name="fixed_discount"]');
        var pctD = f.querySelector('input[name="percentage_discount"]');
        var fixC = f.querySelector('input[name="fixed_charge"]');
        var pctC = f.querySelector('input[name="percentage_charge"]');
        if (!fixD || !pctD || !fixC || !pctC) return;

        function num(el) { var v = parseFloat(String(el.value || '').replace(/[^0-9.]/g, '')); return isNaN(v) ? 0 : v; }

        [fixD, pctD].forEach(function (el) {
            el.addEventListener('input', function () {
                if (num(fixD) > 0 || num(pctD) > 0) {
                    var hadCharge = (num(fixC) > 0 || num(pctC) > 0);
                    fixC.value = '0.00';
                    pctC.value = '0.00';
                    if (hadCharge && typeof createToast === 'function') {
                        createToast({ title: 'Notice', description: 'Charge reset to 0. A gateway can have either Discount or Charge.', type: 'warning', timeout: 2800 });
                    }
                }
            });
        });

        [fixC, pctC].forEach(function (el) {
            el.addEventListener('input', function () {
                if (num(fixC) > 0 || num(pctC) > 0) {
                    var hadDisc = (num(fixD) > 0 || num(pctD) > 0);
                    fixD.value = '0.00';
                    pctD.value = '0.00';
                    if (hadDisc && typeof createToast === 'function') {
                        createToast({ title: 'Notice', description: 'Discount reset to 0. A gateway can have either Discount or Charge.', type: 'warning', timeout: 2800 });
                    }
                }
            });
        });
    })();

    function gweFieldLabel($el) {
        var wrap = $el.closest('[data-gwe-label]');
        if (wrap.length && wrap.attr('data-gwe-label')) return wrap.attr('data-gwe-label');
        var lbl = $el.closest('.col-12, .col-md-4, .col-md-6').find('label.form-label').first().text().replace(/\*/g, '').trim();
        return lbl || $el.attr('name') || 'Required field';
    }

    function gweCollectMissing($form) {
        var missing = [];
        var gwSlug = ($('#gwe-ready-bar').attr('data-gw-slug') || '').toLowerCase();
        var verMethod = $form.find('input[name="verification_method"]:checked').val() || '';

        $form.find('[required]').each(function () {
            var $el = $(this);
            if ($el.prop('disabled') || $el.prop('readonly')) return;
            var name = $el.attr('name') || '';
            if (gwSlug === 'banglaqr' && name === 'settlement_provider' && verMethod === 'manual') return;
            if ($el.closest('.gwe-pause-times.is-hidden').length) return;

            var invalid = false;
            if ($el.is('input[type="file"]')) {
                var hasFiles = this.files && this.files.length > 0;
                var $imgField = $el.closest('.gwe-img-field');
                var removed = $imgField.find('input[name^="remove_"]').val() === '1';
                var hasExisting = $imgField.hasClass('has-img') && !removed;
                if (!hasFiles && !hasExisting) invalid = true;
            } else if ($el.is('input[type="radio"]')) {
                if (!$form.find('input[name="' + name + '"]:checked').length) invalid = true;
            } else {
                var val = $el.val();
                if (Array.isArray(val)) {
                    if (!val.length) invalid = true;
                } else {
                    var str = String(val == null ? '' : val).trim();
                    if (str === '' || str === '--') invalid = true;
                }
            }
            if (invalid) missing.push({ el: $el, label: gweFieldLabel($el) });
        });

        // Also check pause_start_time / pause_end_time when pause schedule is enabled
        if ($form.find('#gwe-pause-hours').val() === 'enable') {
            ['#gwe-pause-start', '#gwe-pause-end'].forEach(function (sel) {
                var $t = $form.find(sel);
                if ($t.length && !String($t.val() || '').trim()) {
                    missing.push({ el: $t, label: gweFieldLabel($t) });
                }
            });
        }
        return missing;
    }

    function gweFocusField($el) {
        var $sec = $el.closest('.gwe-section');
        if ($sec.length && $sec.hasClass('is-collapsed')) {
            $sec.removeClass('is-collapsed').find('.gwe-section-head').attr('aria-expanded', 'true');
        }
        var $pane = $el.closest('.gwe-tab-pane');
        if ($pane.length && !$pane.hasClass('is-active')) {
            var tabKey = $pane.attr('data-gwe-pane');
            $('#gw-edit-workspace .gwe-tab-btn[data-gwe-tab="' + tabKey + '"]').trigger('click');
        }
        var $target = $el.closest('.gwe-field-box').length ? $el.closest('.gwe-field-box')
            : ($el.closest('.gwe-dropzone').length ? $el.closest('.gwe-dropzone') : $el);
        $target.addClass('gwe-invalid');
        if ($target[0] && $target[0].scrollIntoView) {
            $target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        setTimeout(function () { try { $el.trigger('focus'); } catch (e) {} }, 180);
    }

    function gweUpdateLiveUI() {
        var $form = $('#gw-edit-form');
        var cur = ($form.find('#currency').val() || 'BDT').toUpperCase();
        var disp = String($form.find('input[name="display_name"]').val() || '').trim() || String($form.find('input[name="gateway_name"]').val() || 'Gateway');
        var st = String($form.find('#status').val() || 'active').toLowerCase();

        // 1. Live Readiness Bar
        var $stChip = $('#gwe-chip-status');
        if (st === 'active') {
            $stChip.attr('class', 'gwe-ready-chip is-ok').text('✓ Status: Active');
        } else {
            $stChip.attr('class', 'gwe-ready-chip is-muted').text('○ Status: Inactive');
        }

        var missing = gweCollectMissing($form);
        $('#gw-edit-workspace .gwe-tab-btn').removeClass('has-err');
        missing.forEach(function (m) {
            var p = m.el.closest('.gwe-tab-pane').attr('data-gwe-pane');
            if (p) $('#gw-edit-workspace .gwe-tab-btn[data-gwe-tab="' + p + '"]').addClass('has-err');
        });
        var $reqChip = $('#gwe-chip-req');
        if (!missing.length) {
            $reqChip.attr('class', 'gwe-ready-chip is-ok').text('✓ All required fields ready').off('click');
        } else {
            $reqChip.attr('class', 'gwe-ready-chip is-warn')
                .text('⚠ ' + missing.length + ' required field' + (missing.length > 1 ? 's' : '') + ' missing')
                .off('click').on('click', function () { gweFocusField(missing[0].el); });
        }

        // 2. Live Fee / Discount Preview
        var fd = parseFloat($form.find('input[name="fixed_discount"]').val() || '0') || 0;
        var pd = parseFloat($form.find('input[name="percentage_discount"]').val() || '0') || 0;
        var fc = parseFloat($form.find('input[name="fixed_charge"]').val() || '0') || 0;
        var pc = parseFloat($form.find('input[name="percentage_charge"]').val() || '0') || 0;
        var sampleBase = 1000;
        var $fpText = $('#gwe-fee-preview-text');
        var $fpPill = $('#gwe-fee-preview-pill');
        var $liveBadge = $('#gwe-live-badge');

        if ((fd > 0 || pd > 0) && (fc > 0 || pc > 0)) {
            $fpText.html('<strong>Conflict:</strong> Set either Discount or Charge, not both.');
            $fpPill.attr('class', 'gwe-fee-pill is-err').text('Invalid');
            $liveBadge.addClass('d-none');
        } else if (fc > 0 || pc > 0) {
            var rawFee = fc + (sampleBase * pc / 100);
            var rawTotal = sampleBase + rawFee;
            var finalTotal = cur === 'BDT' ? Math.ceil(rawTotal) : Math.round(rawTotal * 100) / 100;
            var effFee = Math.round((finalTotal - sampleBase) * 100) / 100;
            var roundNote = (cur === 'BDT' && finalTotal !== rawTotal) ? ' · rounded to whole Taka' : '';
            $fpText.html('Example (' + sampleBase.toLocaleString() + ' ' + cur + ' order): Customer pays <strong>' + finalTotal.toLocaleString() + ' ' + cur + '</strong> (+' + effFee + ' ' + cur + ' fee' + roundNote + ')');
            var pTxt = (pc > 0 ? '+' + pc + '%' : '') + (pc > 0 && fc > 0 ? ' + ' : '') + (fc > 0 ? fc + ' ' + cur : '') + ' fee';
            $fpPill.attr('class', 'gwe-fee-pill').text(pTxt);
            $liveBadge.attr('class', 'gwe-fee-pill').text(pTxt).removeClass('d-none');
        } else if (fd > 0 || pd > 0) {
            var rawDisc = fd + (sampleBase * pd / 100);
            var rawTotalD = Math.max(0, sampleBase - rawDisc);
            var finalTotalD = cur === 'BDT' ? Math.ceil(rawTotalD) : Math.round(rawTotalD * 100) / 100;
            var effDisc = Math.round((sampleBase - finalTotalD) * 100) / 100;
            $fpText.html('Example (' + sampleBase.toLocaleString() + ' ' + cur + ' order): Customer pays <strong>' + finalTotalD.toLocaleString() + ' ' + cur + '</strong> (-' + effDisc + ' ' + cur + ' discount)');
            var dTxt = (pd > 0 ? pd + '%' : '') + (pd > 0 && fd > 0 ? ' + ' : '') + (fd > 0 ? fd + ' ' + cur : '') + ' OFF';
            $fpPill.attr('class', 'gwe-fee-pill is-disc').text(dTxt);
            $liveBadge.attr('class', 'gwe-fee-pill is-disc').text(dTxt).removeClass('d-none');
        } else {
            $fpText.html('Example (' + sampleBase.toLocaleString() + ' ' + cur + ' order): Customer pays exact <strong>' + sampleBase.toLocaleString() + ' ' + cur + '</strong> (no extra fee or discount).');
            $fpPill.attr('class', 'gwe-fee-pill').text('0% fee');
            $liveBadge.addClass('d-none');
        }

        // 3. Live Checkout Tile Preview
        $('#gwe-live-name').text(disp);
        $('#gwe-live-currency').text(cur);
        var prevSrc = $('#preview2').attr('src');
        if (prevSrc) $('#gwe-live-logo').attr('src', prevSrc);
    }

    var gweIsDirty = false;
    $('#gw-edit-form').on('input change', 'input, select, textarea', function () {
        $(this).removeClass('gwe-invalid');
        $(this).closest('.gwe-field-box, .gwe-dropzone').removeClass('gwe-invalid');
        if (!gweIsDirty) {
            gweIsDirty = true;
            $('#gwe-dirty-pill').removeClass('d-none');
        }
        gweUpdateLiveUI();
    });
    $('#preview2').on('load', function () {
        var s = $(this).attr('src');
        if (s) $('#gwe-live-logo').attr('src', s);
    });
    gweUpdateLiveUI();

    $('#gw-edit-form').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        $form.find('.gwe-invalid').removeClass('gwe-invalid');

        // 1. Strict Tab-Aware Required Field Validation
        var missing = gweCollectMissing($form);
        if (missing.length) {
            gweFocusField(missing[0].el);
            notice('error', 'Required field missing!', missing[0].label + ' is required before saving.');
            return;
        }

        // 2. Smart Numeric & Range Validation
        var _min = parseFloat($('input[name="min_amount"]', this).val() || '0') || 0;
        var _max = parseFloat($('input[name="max_amount"]', this).val() || '0') || 0;
        var _fd = parseFloat($('input[name="fixed_discount"]', this).val() || '0') || 0;
        var _pd = parseFloat($('input[name="percentage_discount"]', this).val() || '0') || 0;
        var _fc = parseFloat($('input[name="fixed_charge"]', this).val() || '0') || 0;
        var _pc = parseFloat($('input[name="percentage_charge"]', this).val() || '0') || 0;

        if (_min < 0 || _max < 0 || _fd < 0 || _pd < 0 || _fc < 0 || _pc < 0) {
            notice('error', 'Invalid amount!', 'Amounts, charges, and discounts cannot be negative.');
            return;
        }
        if (_max > 0 && _min > _max) {
            gweFocusField($('input[name="min_amount"]', this));
            notice('error', 'Invalid limits!', 'Minimum Amount cannot be greater than Maximum Amount.');
            return;
        }
        if (_pd > 100 || _pc > 100) {
            notice('error', 'Invalid percentage!', 'Percentage charge or discount cannot exceed 100%.');
            return;
        }
        if ((_fd > 0 || _pd > 0) && (_fc > 0 || _pc > 0)) {
            notice('error', 'Action required!', 'You can set either Discount or Charge for a gateway, not both at the same time.');
            return;
        }
        var invalidFile = false;
        $(this).find('input[type="file"]').each(function () {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            if (!file.type.startsWith('image/')) {
                notice('error', 'Action required!', 'The selected file is not a supported image format.');
                invalidFile = true;
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                notice('error', 'Action required!', 'Image size exceeds the maximum allowed limit (Max: 2 MB).');
                invalidFile = true;
                return false;
            }
        });
        if (invalidFile) return;

        var formData = new FormData(this);
        var $btn = $('.btn-saveChanges');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Saving...');

        $.ajax({
            type: 'POST',
            url: ENDPOINT_URL,
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function (response) {
                if (typeof closeAllBootstrapModals === 'function') closeAllBootstrapModals();
                $btn.prop('disabled', false).html(origHtml);

                if (response && response.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) {
                        i.value = response.csrf_token;
                    });
                }

                if (response && response.status === 'true') {
                    notice('success', response.title, response.message);
                    load_content('Gateways', GATEWAYS_URL, 'nav-item-gateways');
                } else {
                    notice('error', response && response.title, response && response.message);
                }
            },
            error: function () {
                $btn.prop('disabled', false).html(origHtml);
                notice('error', 'Something Wrong!', 'For further assistance, please contact our support team.');
            }
        });
    });
})(jQuery);
</script>
<?php if ($gwSlug === 'banglaqr'): ?>
<script src="<?php echo htmlspecialchars(rtrim($site_url, '/') . '/assets/js/jsQR.min.js', ENT_QUOTES, 'UTF-8'); ?>"></script>
<script>
(function () {
    // EMVCo TLV parser: walk top-level tag/length/value triplets (2-digit tag,
    // 2-digit decimal length) and return tag 59 (merchant name). Nested
    // templates (e.g. tag 26) are skipped by length; parsing stops at tag 63
    // (CRC) or on any malformed/truncated triplet. Returns '' when absent.
    function parseEmvMerchantName(payload) {
        if (typeof payload !== 'string') return '';
        var i = 0;
        while (i + 4 <= payload.length) {
            var tag = payload.substr(i, 2);
            var lenText = payload.substr(i + 2, 2);
            if (!/^\d{2}$/.test(tag) || !/^\d{2}$/.test(lenText)) break;
            var len = parseInt(lenText, 10);
            var start = i + 4;
            if (start + len > payload.length) break;
            if (tag === '63') break;
            if (tag === '59') {
                return payload.substr(start, len)
                    .replace(/[\u0000-\u001F\u007F]/g, '')
                    .trim()
                    .slice(0, 25)
                    .trim();
            }
            i = start + len;
        }
        return '';
    }
    function escapeHtml(text) {
        return String(text).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }
    function notifyBqr(title, description, type) {
        if (typeof createToast === 'function') {
            createToast({ title: title, description: description, type: type || 'success', timeout: 4000 });
            return;
        }
        // Fallback: small inline note under the merchant name field.
        var merchantField = document.querySelector('#gw-edit-form [name="merchant_name"]');
        if (!merchantField || !merchantField.parentNode) return;
        var note = document.getElementById('bqr-merchant-note');
        if (!note) {
            note = document.createElement('div');
            note.id = 'bqr-merchant-note';
            note.className = 'form-text';
            merchantField.parentNode.appendChild(note);
        }
        note.textContent = description;
    }
    function decodeFromImage(src, silent) {
        if (!src || typeof jsQR !== 'function') return;
        var emvField = document.querySelector('#gw-edit-form [name="emv_payload"]');
        if (!emvField) return;
        var img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = function () {
            var tryDecode = function (sx, sy, sw, sh, maxDim) {
                var scale = Math.min(1, maxDim / Math.max(sw, sh));
                var cw = Math.max(1, Math.round(sw * scale));
                var ch = Math.max(1, Math.round(sh * scale));
                var c = document.createElement('canvas');
                c.width = cw;
                c.height = ch;
                var ctx = c.getContext('2d', { willReadFrequently: true });
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, cw, ch);
                ctx.drawImage(img, sx, sy, sw, sh, 0, 0, cw, ch);
                var data = ctx.getImageData(0, 0, cw, ch);
                return jsQR(data.data, cw, ch, { inversionAttempts: 'attemptBoth' });
            };
            var w = img.naturalWidth || img.width;
            var h = img.naturalHeight || img.height;
            var res = tryDecode(0, 0, w, h, 1000)
                || tryDecode(w * 0.1, h * 0.1, w * 0.8, h * 0.8, 900)
                || tryDecode(w * 0.15, h * 0.2, w * 0.7, h * 0.6, 900);
            if (res && res.data && res.data.indexOf('000201') === 0) {
                var payload = res.data.trim();
                emvField.value = payload;
                // Auto-fill Merchant Display Name from EMVCo tag 59. An explicit
                // new-file decode overwrites the field (still manually editable
                // afterwards); a silent existing-image decode fills it only
                // when empty, so a saved/customised name is never clobbered.
                var merchantName = parseEmvMerchantName(payload);
                var merchantField = document.querySelector('#gw-edit-form [name="merchant_name"]');
                var filled = false;
                if (merchantName && merchantField && (!silent || !merchantField.value.trim())) {
                    merchantField.value = merchantName;
                    filled = true;
                    merchantField.dispatchEvent(new Event('input', { bubbles: true }));
                    merchantField.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (!silent) {
                    if (filled) {
                        notifyBqr('BanglaQR Decoded',
                            'Static QR decoded. Merchant name filled from QR: ' + escapeHtml(merchantName) + ' — you can edit it before saving.',
                            'success');
                    } else if (!merchantName) {
                        notifyBqr('BanglaQR Decoded',
                            'Static QR decoded, but no merchant name was found in the QR. Please enter the Merchant Display Name manually.',
                            'warning');
                    } else {
                        notifyBqr('BanglaQR Decoded',
                            'Static QR decoded automatically! Dynamic amount QR is ready.',
                            'success');
                    }
                }
            }
        };
        img.src = src;
    }
    window.bqrAutoDecodeImage = function (src) { decodeFromImage(src, false); };
    var emvField = document.querySelector('#gw-edit-form [name="emv_payload"]');
    var existingImg = document.getElementById('qr_code');
    if (emvField && !emvField.value.trim() && existingImg && existingImg.getAttribute('src')) {
        decodeFromImage(existingImg.getAttribute('src'), true);
    }
})();
</script>
<?php endif; ?>
