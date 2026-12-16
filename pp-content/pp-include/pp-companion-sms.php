<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * Serialize concurrent companion receipts by provider and transaction ID.
 * Use the existing provider/transaction identity so legacy clients retry safely too.
 */
function ppStoreCompanionReceipt(PDO $db, string $prefix, array $receipt, bool $checkBalance): bool
{
    $lockKey = hash('sha256', 'companion-sms:' . $prefix . ':' . $receipt['sender_key'] . ':' . strtolower($receipt['trx_id']));
    $lock = $db->prepare('SELECT GET_LOCK(?, 3)');
    $lock->execute([$lockKey]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Companion receipt is busy.');
    }

    try {
        $alreadyStored = $db->prepare("SELECT 1 FROM `{$prefix}sms_data` WHERE sender_key = ? AND trx_id = ? LIMIT 1");
        $alreadyStored->execute([$receipt['sender_key'], $receipt['trx_id']]);
        if ($alreadyStored->fetchColumn()) {
            return false;
        }

        if ($receipt['type'] === 'Bank') {
            pp_ensure_sms_data_bank_type();
        }

        try {
            $hasBrandCol = $db->query("SHOW COLUMNS FROM `{$prefix}sms_data` LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
            if ($hasBrandCol && !isset($receipt['brand_id'])) {
                $devBrand = '--';
                $hasDevBrandCol = $db->query("SHOW COLUMNS FROM `{$prefix}device` LIKE 'brand_id'")->fetch(PDO::FETCH_ASSOC);
                if ($hasDevBrandCol && !empty($receipt['device_id'])) {
                    $devStmt = $db->prepare("SELECT brand_id FROM `{$prefix}device` WHERE device_id = ? LIMIT 1");
                    $devStmt->execute([$receipt['device_id']]);
                    $foundBrand = (string) ($devStmt->fetchColumn() ?: '');
                    if ($foundBrand !== '') {
                        $devBrand = $foundBrand;
                    }
                }
                $receipt['brand_id'] = $devBrand;
            }
        } catch (Throwable $ignore) { }

        $reconcile = false;
        $db->beginTransaction();
        try {
            if ($checkBalance) {
                $balanceQuery = $db->prepare("SELECT id, current_balance, simslot, status FROM `{$prefix}balance_verification` WHERE device_id = ? AND sender_key = ? AND type = ? LIMIT 1 FOR UPDATE");
                $balanceQuery->execute([$receipt['device_id'], $receipt['sender_key'], $receipt['type']]);
                $rule = $balanceQuery->fetch(PDO::FETCH_ASSOC);
                if ($rule && $rule['status'] === 'active') {
                    $simNorm = preg_replace('/\s+/', '', strtolower((string) $receipt['simslot']));
                    $sim = in_array($simNorm, ['1', 'sim1'], true) ? 'Sim1' : 'Sim2';
                    $expected = money_add($rule['current_balance'], $receipt['amount']);
                    $reconcile = bccomp($expected, $receipt['balance'], 8) !== 0;
                    $reasons = [];
                    if ($reconcile) {
                        $reasons[] = 'SMS balance and expected balance do not match. Recorded SMS balance: ' . money_round($receipt['balance']) . '; Expected balance: ' . money_round($expected);
                    }
                    if ($rule['simslot'] !== 'Any' && $rule['simslot'] !== $sim) {
                        $reasons[] = 'SIM slot and expected slot do not match. Recorded: ' . $sim . '; Expected: ' . $rule['simslot'];
                    }
                    if ($reasons) {
                        $receipt['status'] = 'awaiting-review';
                        $receipt['reason'] = implode(' | ', $reasons);
                    } else {
                        $update = $db->prepare("UPDATE `{$prefix}balance_verification` SET current_balance = ?, updated_date = ? WHERE id = ?");
                        $update->execute([$expected, $receipt['updated_date'], $rule['id']]);
                    }
                }
            }
            if (!insertData($prefix . 'sms_data', array_keys($receipt), array_values($receipt))) {
                throw new RuntimeException('Companion receipt could not be stored.');
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }

        // The SMS is already durable if a follow-up operation has to be retried.
        try {
            if ($reconcile) {
                reconcileByLongestChain($receipt['device_id'], $receipt['sender_key'], $receipt['type']);
            } elseif (!$checkBalance && $receipt['type'] === 'Bank' && function_exists('pp_try_auto_verify_pending_bank_sms')) {
                pp_try_auto_verify_pending_bank_sms($receipt['sender_key'], $receipt['number'], $receipt['amount'], $receipt['trx_id']);
            }
        } catch (Throwable $error) {
            error_log('Companion receipt stored but follow-up verification could not be completed.');
        }
        return true;
    } finally {
        $release = $db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockKey]);
    }
}
