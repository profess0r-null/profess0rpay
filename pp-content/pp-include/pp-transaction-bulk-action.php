<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

    if($bulkAuthenticated == true){
            if (!canAccessPage($bulkPermissions, 'transaction', $bulkUser['role'])) {
                $bulkRespond(['status' => 'false', 'title' => 'Access denied', 'message' => 'You need permission to perform this action. Please contact the admin.' , 'csrf_token' => $bulkCsrf]);
                exit();
            }

            $actionID = $bulkAction;
            $selected_ids = $bulkSelected;
            $actionsID = $actionID;

            $companionBrand = $bulkReviewBrand;
            $companionReview = $companionBrand !== null;
            if ($companionReview) {
                $activeBrand = (string) ($bulkBrand['brand_id'] ?? '');
                $permission = ['approved' => 'approve', 'canceled' => 'cancel'][$actionID] ?? null;
                if ($activeBrand === '' || $companionBrand !== $activeBrand || !$permission
                    || !is_array($selected_ids) || count($selected_ids) !== 1
                    || !is_string($selected_ids[0] ?? null)
                    || !hasPermission($bulkPermissions, 'transaction', $permission, $bulkUser['role'])) {
                    $bulkRespond(['status' => 'false', 'title' => 'Request denied',
                        'message' => 'Reload the payment list and check your brand and permissions.', 'csrf_token' => $bulkCsrf]);
                    exit;
                }
            }

            if (!empty($selected_ids)) {
                $all_transactions = [];

                $jobs = [];
                $failed = [];

                foreach ($selected_ids as $id) {
                    $itemID = escape_string($id);

                    $response_brand = json_decode(getData($db_prefix.'transaction', 'WHERE ref = :ref AND brand_id = :brand', '* FROM', [':ref' => $itemID, ':brand' => $bulkBrand['brand_id']]),true);
                    if ($companionReview && (($response_brand['response'][0]['status'] ?? '') !== 'pending'
                        || count($response_brand['response']) !== 1)) {
                        $failed[] = ['ref' => $itemID, 'message' => 'This payment is no longer available for review. Reload the list.'];
                        continue;
                    }

                    if($response_brand['status'] == true){
                        if($actionID == "deleted"){
                            if (hasPermission($bulkPermissions, 'transaction', 'delete', $bulkUser['role'])) {
                                $condition = 'id = '.(int) $response_brand['response'][0]['id'].' AND brand_id = '.connectDatabase()->quote((string) $bulkBrand['brand_id']); 

                                deleteData($db_prefix.'transaction', $condition);
                            }
                        }

                        if($actionID == "approved"){
                            if (hasPermission($bulkPermissions, 'transaction', 'approve', $bulkUser['role'])) {
                                $payment = $response_brand['response'][0];
                                $gatewayRow = ppSettlementGateway(connectDatabase(), $db_prefix, (string) $payment['gateway_id'], (string) $payment['brand_id']);
                                $providerRef = (string) ($payment['trx_id'] ?? '');
                                if ($providerRef === '' || $providerRef === '--') {

                                    $manual = connectDatabase()->prepare("UPDATE `{$db_prefix}transaction` SET status = 'completed', updated_date = ? WHERE id = ? AND brand_id = ? AND status = 'pending'");
                                    $manual->execute([getCurrentDatetime(), $payment['id'], $payment['brand_id']]);
                                    $approved = $manual->rowCount() === 1;
                                    if ($companionReview && $approved) ppAdminAuditWriteResult(1);
                                } else {
                                    $approved = $gatewayRow && ppCommitPayment($payment, $gatewayRow, [
                                        'status' => 'completed', 'trx_id' => $providerRef, 'updated_date' => getCurrentDatetime(),
                                    ], ['pending']);
                                }
                                if (!$approved) {
                                    $failed[] = ['ref' => $itemID, 'message' => 'Payment already claimed or unavailable for approval.'];
                                    continue;
                                }

                                if (function_exists('addNotification')) {
                                    $transactionRow = $response_brand['response'][0];
                                    $cleanAmount = floatval($transactionRow['local_net_amount']);
                                    $gwBrandCond = " AND brand_id = '" . escape_string((string)($transactionRow['brand_id'] ?? '')) . "'";
                                    $gatewayInfo = json_decode(getData($db_prefix.'gateways', 'WHERE (gateway_id ="'.$transactionRow['gateway_id'].'" OR id ="'.$transactionRow['gateway_id'].'")'.$gwBrandCond), true);
                                    $gatewayName = $gatewayInfo['response'][0]['display'] ?? ($gatewayInfo['response'][0]['name'] ?? 'Payment');
                                    $identifier = ($transactionRow['sender'] && $transactionRow['sender'] !== '--') ? $transactionRow['sender'] : (($transactionRow['trx_id'] && $transactionRow['trx_id'] !== '--') ? $transactionRow['trx_id'] : '');
                                    addNotification("Payment Successful", "$cleanAmount " . $transactionRow['local_currency'] . " | " . $gatewayName . ($identifier !== '' ? " | " . $identifier : ""), "success", ['brand_id'=>$transactionRow['brand_id'] ?? '', 'tx_ref'=>$transactionRow['ref'] ?? '', 'event_key'=>$transactionRow['id'] ?? bin2hex(random_bytes(8))]);
                                }

                                $response_brand['response'][0]['status'] = 'completed';
                            }
                        }

                        if($actionID == "refunded"){
                            if (hasPermission($bulkPermissions, 'transaction', 'refund', $bulkUser['role'])) {
                                $transactionRow = $response_brand['response'][0];

                                if (($transactionRow['status'] ?? '') !== 'completed') {
                                    $failed[] = [
                                        'ref' => $itemID,
                                        'message' => 'Only completed transactions can be refunded.'
                                    ];
                                    continue;
                                }

                                try {
                                    $response_brand['response'][0] = ppRefundPayment(
                                        connectDatabase(), $db_prefix, (string) $bulkBrand['brand_id'], $transactionRow, 'Admin refund'
                                    );
                                } catch (PaymentRefundException $error) {
                                    $failed[] = ['ref' => $itemID, 'message' => $error->getMessage()];
                                    continue;
                                } catch (Throwable $error) {
                                    error_log('Admin refund processing failed; reconciliation may be required.');
                                    $failed[] = ['ref' => $itemID, 'message' => 'Confirm refund status with the gateway before retrying.'];
                                    continue;
                                }
                            }
                        }

                        if($actionID == "canceled"){
                            if (hasPermission($bulkPermissions, 'transaction', 'cancel', $bulkUser['role'])) {
                                if ($companionReview) {
                                    $cancel = connectDatabase()->prepare("UPDATE `{$db_prefix}transaction` SET status = 'canceled', updated_date = ? WHERE id = ? AND brand_id = ? AND status = 'pending'");
                                    $cancel->execute([getCurrentDatetime('Y-m-d H:i:s'), $response_brand['response'][0]['id'], $activeBrand]);
                                    if ($cancel->rowCount() !== 1) {
                                        $failed[] = ['ref' => $itemID, 'message' => 'This payment is no longer pending. Reload the list.'];
                                        continue;
                                    }
                                    ppAdminAuditWriteResult(1);
                                } else {
                                    $columns = ['status', 'updated_date'];
                                    $values = ['canceled', getCurrentDatetime('Y-m-d H:i:s')];

                                    $condition = 'id = '.(int) $response_brand['response'][0]['id'].' AND brand_id = '.connectDatabase()->quote((string) $bulkBrand['brand_id']);

                                    updateData($db_prefix.'transaction', $columns, $values, $condition);
                                }

                                $response_brand['response'][0]['status'] = 'canceled';

                                if (function_exists('addNotification')) {
                                    $transactionRow = $response_brand['response'][0];
                                    $cleanAmount = floatval($transactionRow['local_net_amount']);
                                    $gwBrandCond = " AND brand_id = '" . escape_string((string)($transactionRow['brand_id'] ?? '')) . "'";
                                    $gatewayInfo = json_decode(getData($db_prefix.'gateways', 'WHERE (gateway_id ="'.$transactionRow['gateway_id'].'" OR id ="'.$transactionRow['gateway_id'].'")'.$gwBrandCond), true);
                                    $gatewayName = $gatewayInfo['response'][0]['display'] ?? ($gatewayInfo['response'][0]['name'] ?? 'Payment');
                                    $identifier = ($transactionRow['sender'] && $transactionRow['sender'] !== '--') ? $transactionRow['sender'] : (($transactionRow['trx_id'] && $transactionRow['trx_id'] !== '--') ? $transactionRow['trx_id'] : '');
                                    addNotification("Payment Cancelled", "$cleanAmount " . $transactionRow['local_currency'] . " | " . $gatewayName . ($identifier !== '' ? " | " . $identifier : ""), "error", ['brand_id'=>$transactionRow['brand_id'] ?? '', 'event_key'=>$transactionRow['id'] ?? bin2hex(random_bytes(8))]);
                                }
                            }
                        }

                        if($actionID == "ipnsend"){
                            if (hasPermission($bulkPermissions, 'transaction', 'send_ipn', $bulkUser['role'])) {
                                $actionsID = 'IPN Triggered';

                                if($response_brand['response'][0]['webhook_url'] == "--" || $response_brand['response'][0]['webhook_url'] == ""){

                                }else{
                                    $metadata = json_decode($response_brand['response'][0]['metadata'], true) ?: [];

                                    $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$bulkBrand['brand_id'].'" AND gateway_id = "'.$response_brand['response'][0]['gateway_id'].'"'),true);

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
                                        "local_currency" => $response_brand['response'][0]['local_currency'],
                                        "metadata" => $metadata, 
                                        "sender" => $response_brand['response'][0]['sender'],
                                        "transaction_id" => $response_brand['response'][0]['trx_id'],
                                        "status" => $response_brand['response'][0]['status'],
                                        "date" => convertUTCtoUserTZ($response_brand['response'][0]['created_date'], ($bulkBrand['timezone'] === '--' || $bulkBrand['timezone'] === '') ? 'Asia/Dhaka' : $bulkBrand['timezone'], "M d, Y h:i A")
                                    ];

                                    $payload = json_encode($ipnData, JSON_UNESCAPED_UNICODE);

                                    $jobs[] = [
                                        'id'      => rand(),
                                        'url'     => $response_brand['response'][0]['webhook_url'],
                                        'payload' => json_decode($payload, true),
                                    ];
                                }
                            }
                        }

                        if($actionID == "refunded" || $actionID == "canceled" || $actionID == "approved"){
                            $metadata = json_decode($response_brand['response'][0]['metadata'], true) ?: [];

                            $response_gateway = json_decode(getData($db_prefix.'gateways',' WHERE brand_id ="'.$bulkBrand['brand_id'].'" AND gateway_id = "'.$response_brand['response'][0]['gateway_id'].'"'),true);

                            $gateway = $response_gateway['response'][0]['name'] ?? '';

                            $customer_info = json_decode($response_brand['response'][0]['customer_info'], true) ?: [];

                            $net = money_sub(money_add($response_brand['response'][0]['amount'], $response_brand['response'][0]['processing_fee']), $response_brand['response'][0]['discount_amount']);

                            $transactionData = [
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
                                "local_currency" => $response_brand['response'][0]['local_currency'],
                                "metadata" => $metadata, 
                                "sender" => $response_brand['response'][0]['sender'],
                                "transaction_id" => $response_brand['response'][0]['trx_id'],
                                "status" => $response_brand['response'][0]['status'],
                                "date" => convertUTCtoUserTZ($response_brand['response'][0]['created_date'], ($bulkBrand['timezone'] === '--' || $bulkBrand['timezone'] === '') ? 'Asia/Dhaka' : $bulkBrand['timezone'], "M d, Y h:i A")
                            ];

                            $all_transactions[] = $transactionData;

                            if ($response_brand['response'][0]['webhook_url'] !== "--" && $response_brand['response'][0]['webhook_url'] !== "") {
                                $jobs[] = [
                                    'id'      => rand(),
                                    'url'     => $response_brand['response'][0]['webhook_url'],
                                    'payload' => $transactionData,
                                ];
                            }
                        }
                    }
                }

                error_log("DEBUG: jobs count = " . count($jobs));
                error_log("DEBUG: all_transactions count = " . count($all_transactions));

                if (isset($all_transactions) && !empty($all_transactions)) {
                    foreach($all_transactions as $txn) {
                        sendCustomerEmailReceipt($txn, $bulkBrand ?? $response_brand['response'][0] ?? []);
                    }
                }
                $results = sendIPNMulti($jobs);

                foreach ($jobs as $job) {
                    $code = $results[$job['id']] ?? 0;
                    $status = (ppWebhookDelivered($code)) ? 'completed' : 'pending';

                    if($status == 'completed'){

                    }else{
                        $columns = ['ref', 'brand_id', 'payload', 'url', 'created_date', 'updated_date'];
                        $values = [rand(), $response_brand['response'][0]['brand_id'], json_encode($job['payload']), $job['url'], getCurrentDatetime('Y-m-d H:i:s'), getCurrentDatetime('Y-m-d H:i:s')];

                        insertData($db_prefix.'webhook_log', $columns, $values);
                    }
                }

                if (!empty($all_transactions)) {
                    if (function_exists('do_action')) {
                        do_action('transactions.updated', $all_transactions);
                    }
                }

                if (!empty($failed)) {
                    $firstFail = $failed[0];
                    $failCount = count($failed);
                    $message = $failCount > 1
                        ? $firstFail['message'].' (and '.($failCount - 1).' more)'
                        : $firstFail['message'];

                    $bulkRespond([
                        'status' => 'false',
                        'title' => $companionReview ? 'Payment update failed' : 'Refund Failed',
                        'message' => $message,
                        'csrf_token' => $bulkCsrf
                    ]);
                    exit();
                }else{
                    $bulkRespond(['status' => 'true', 'title' => 'Transactions '.$actionsID, 'message' => 'The selected transactions have been '.$actionsID.' successfully.', 'csrf_token' => $bulkCsrf]);
                    exit();
                }
            } else {
                $bulkRespond(['status' => 'false', 'title' => 'Transactions Failed', 'message' => 'No transactions selected.' , 'csrf_token' => $bulkCsrf]);
                exit();
            }
    }else{
        $bulkRespond(['status' => 'false', 'title' => 'Request Failed', 'message' => 'Invalid request' , 'csrf_token' => $bulkCsrf]);
        exit();
    }
