<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

const PP_ADMIN_AUDIT_ACTIONS = [
    'account-login' => ['Account', 'Signed in'],
    'account-logout' => ['Account', 'Signed out'],
    'telegram-approve-payment' => ['Transactions', 'Approved payment via Telegram'],
    'telegram-reject-payment' => ['Transactions', 'Rejected payment via Telegram'],
    'set-default-brand' => ['Account', 'Switched active brand'],
    'my-account-profile-information' => ['Account', 'Updated account profile'],
    'my-account-account-browser-sessions' => ['Account', 'Ended other login sessions'],
    'my-account-account-two-factor-authentication' => ['Account', 'Updated two-factor authentication'],
    'activities-sign-out-session' => ['Account', 'Ended login sessions'],
    'staff-bulk-action' => ['Staff', 'Updated staff accounts in bulk'],
    'staff-delete' => ['Staff', 'Deleted staff account'],
    'staff-create' => ['Staff', 'Created staff account'],
    'staff-update' => ['Staff', 'Updated staff account'],
    'staff-permission-bulk-action' => ['Staff', 'Changed staff access in bulk'],
    'staff-permission-delete' => ['Staff', 'Removed staff access'],
    'staff-brand-add' => ['Staff', 'Granted brand access'],
    'staff-update-permission' => ['Staff', 'Updated staff permissions'],
    'create-new-brand' => ['Brands', 'Created brand'],
    'brand-bulk-action' => ['Brands', 'Updated brands in bulk'],
    'brand-delete' => ['Brands', 'Deleted brand'],
    'edit-brand' => ['Brands', 'Updated brand'],
    'create-domains' => ['Domains', 'Added domain'],
    'domains-edit' => ['Domains', 'Updated domain'],
    'domains-delete' => ['Domains', 'Removed domain'],
    'domain-bulk-action' => ['Domains', 'Updated domains in bulk'],
    'customers-create' => ['Customers', 'Created customer'],
    'customers-bulk-action' => ['Customers', 'Updated customers in bulk'],
    'customers-delete' => ['Customers', 'Deleted customer'],
    'customers-edit' => ['Customers', 'Updated customer'],
    'invoice-create' => ['Invoices', 'Created invoice'],
    'invoice-edit' => ['Invoices', 'Updated invoice'],
    'invoice-manageStatus' => ['Invoices', 'Changed invoice status'],
    'invoice-bulk-action' => ['Invoices', 'Updated invoices in bulk'],
    'invoice-delete' => ['Invoices', 'Deleted invoice'],
    'paymentLink-bulk-action' => ['Payment links', 'Updated payment links in bulk'],
    'paymentLink-delete' => ['Payment links', 'Deleted payment link'],
    'paymentLink-create' => ['Payment links', 'Created payment link'],
    'paymentLink-edit' => ['Payment links', 'Updated payment link'],
    'paymentLink-defaultLinkLogo' => ['Payment links', 'Updated default payment-link logo'],
    'paymentLink-removeDefaultLogo' => ['Payment links', 'Removed default payment-link logo'],
    'paymentLink-defaultLinkCurrency' => ['Payment links', 'Changed default payment-link currency'],
    'currency-edit' => ['Settings', 'Updated currency'],
    'currency-bulkImport' => ['Settings', 'Imported currencies'],
    'currency-rateSync' => ['Settings', 'Synced currency rate'],
    'currency-bulk-rateSync' => ['Settings', 'Synced currency rates in bulk'],
    'geneal-application-settings' => ['Settings', 'Updated application settings'],
    'faq-create' => ['Settings', 'Created FAQ entry'],
    'faq-edit' => ['Settings', 'Updated FAQ entry'],
    'faq-bulk-action' => ['Settings', 'Updated FAQ entries in bulk'],
    'faq-delete' => ['Settings', 'Deleted FAQ entry'],
    'api-create' => ['Settings', 'Created API credential'],
    'api-bulk-action' => ['Settings', 'Updated API credentials in bulk'],
    'api-delete' => ['Settings', 'Deleted API credential'],
    'api-edit' => ['Settings', 'Updated API credential'],
    'smtp-setting' => ['Settings', 'Updated SMTP settings'],
    'general-setting' => ['Settings', 'Updated brand settings'],
    'themes-new-active' => ['Settings', 'Activated a public theme'],
    'theme-setting-update' => ['Settings', 'Updated theme settings'],
    'clear-system-logs' => ['System', 'Cleared system error logs'],
    'edit-device-name' => ['Devices', 'Renamed device'],
    'device-delete' => ['Devices', 'Removed device'],
    'device-bulk-action' => ['Devices', 'Updated devices in bulk'],
    'device-connect-info' => ['Devices', 'Generated a device pairing code'],
    'balance-verification-bulk-action' => ['Devices', 'Updated balance verification in bulk'],
    'balance-verification-delete' => ['Devices', 'Removed balance verification'],
    'balance-verification-create' => ['Devices', 'Created balance verification'],
    'balance-verification-iupdate' => ['Devices', 'Changed a balance verification value'],
    'balance-verification-update' => ['Devices', 'Updated balance verification'],
    'sms-data-create' => ['SMS data', 'Created SMS record'],
    'sms-data-edit' => ['SMS data', 'Updated SMS record'],
    'sms-data-delete' => ['SMS data', 'Deleted SMS record'],
    'sms-data-bulk-action' => ['SMS data', 'Updated SMS records in bulk'],
    'transaction-bulk-action' => ['Transactions', 'Processed transaction actions'],
    'transaction-delete' => ['Transactions', 'Deleted transaction'],
    'transaction-ipn' => ['Transactions', 'Sent transaction webhook'],
    'system-settings-update-setting' => ['System', 'Updated system update preferences'],
    'system-settings-update-download' => ['System', 'Downloaded system update'],
    'system-settings-update-install' => ['System', 'Installed system update'],
    'system-settings-import' => ['System', 'Imported system data'],
    'process-system-update' => ['System', 'Completed system update'],
    'gateway-create' => ['Gateways', 'Created gateway'],
    'gateways-delete' => ['Gateways', 'Deleted gateway'],
    'gateways-bulk-action' => ['Gateways', 'Updated gateways in bulk'],
    'gateways-reorder' => ['Gateways', 'Reordered gateways'],
    'gateway-setting-update' => ['Gateways', 'Updated gateway settings'],
    'gateway-setting-create' => ['Gateways', 'Created gateway'],
    'addons-create' => ['Add-ons', 'Installed add-on'],
    'addons-delete' => ['Add-ons', 'Removed add-on'],
    'addons-bulk-action' => ['Add-ons', 'Updated add-ons in bulk'],
    'addon-setting-update' => ['Add-ons', 'Updated add-on settings'],
    'addon-configuration-update' => ['Add-ons', 'Updated add-on configuration'],
];

function ppAdminAuditStore(): PDO
{
    global $db_prefix;
    static $ready = false;
    $db = connectDatabase();
    if (!$ready) {
        $query = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $query->execute([$db_prefix.'admin_audit']);
        if (!(int)$query->fetchColumn()) {
            if ($db->inTransaction()) {
                throw new RuntimeException('Initialize the audit table outside a transaction.');
            }
            $db->exec("CREATE TABLE IF NOT EXISTS {$db_prefix}admin_audit (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                actor_id VARCHAR(40) NOT NULL,
                actor_name VARCHAR(120) NOT NULL,
                actor_role VARCHAR(25) NOT NULL,
                brand_id VARCHAR(40) NOT NULL DEFAULT '',
                brand_name VARCHAR(120) NOT NULL DEFAULT '',
                category VARCHAR(30) NOT NULL,
                action_name VARCHAR(64) NOT NULL,
                outcome VARCHAR(12) NOT NULL,
                target VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                KEY actor_activity (actor_id, id), KEY category_activity (category, id), KEY activity_time (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $ready = true;
    }
    return $db;
}

function ppAdminAuditText(string $value, int $limit): string
{
    return mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]/', '', $value)), 0, $limit);
}

function ppAdminAuditId($value): string
{
    if (!is_string($value) && !is_int($value)) return '';
    return preg_match('/^[A-Za-z0-9_-]{1,40}$/D', (string)$value) ? (string)$value : '';
}

function ppAdminAuditTarget(string $action, array $input, array $result): string
{

    $category = PP_ADMIN_AUDIT_ACTIONS[$action][0];
    if ($category === 'Settings' && strpos($action, 'api-') === 0) {
        return '';
    }
    $parts = [];
    if (in_array($action, ['gateway-create', 'themes-new-active'], true)) {
        $type = ppAdminAuditId($input[$action === 'gateway-create' ? 'gateway' : 'slug'] ?? '');
        if ($type !== '') $parts[] = $type;
    }
    $targetKeys = [
        'Gateways' => ['gateway_id', 'gateway-id', 'itemid', 'itemID', 'item_id', 'id'],
        'Invoices' => ['invoice_id', 'invoice-id', 'invoiceId', 'itemid', 'itemID', 'id'],
        'Payment links' => ['itemid', 'itemID', 'item_id', 'payment_link_id', 'id'],
        'Transactions' => ['itemid', 'itemID', 'transaction-id', 'id'],
        'Customers' => ['customer_id', 'customer-id', 'itemid', 'itemID', 'id'],
        'Brands' => ['brand_id', 'brand-id', 'itemid', 'itemID', 'id'],
        'Domains' => ['domain_id', 'itemid', 'itemID', 'id'],
        'Staff' => ['a_id', 'staff_id', 'staff-id', 'itemid', 'itemID', 'id'],
        'Devices' => ['device_id', 'device-id', 'itemid', 'itemID', 'id'],
        'SMS data' => ['itemid', 'itemID', 'id'],
        'Add-ons' => ['addon_id', 'addon-id', 'itemid', 'itemID', 'id'],
        'Account' => $action === 'set-default-brand' ? ['brand_id'] : ['session'],
    ];
    foreach ($targetKeys[$category] ?? [] as $key) {
        $id = ppAdminAuditId($result[$key] ?? $input[$key] ?? '');
        if ($id !== '' && $id !== 'other') {
            $parts[] = '#'.$id;
            break;
        }
    }
    $selected = $input['selected_ids'] ?? [];
    if (is_string($selected) && strlen($selected) <= 32768) {
        $selected = json_decode($selected, true);
    }
    if (str_contains($action, 'bulk-action') && is_array($selected) && count($selected)) {
        $count = count(array_unique(array_filter(array_map('ppAdminAuditId', $selected))));
        if ($count > 0) $parts[] = "$count selected";
    }
    $operation = $input['actionID'] ?? '';
    if (is_string($operation) && in_array($operation, ['approved','rejected','completed','pending','canceled','refunded','active','inactive','deleted','expired','suspend'], true)) {
        $parts[] = ucfirst($operation);
    }
    return implode(' · ', $parts);
}

function ppRecordAdminAudit(array $actor, array $brand, string $action, string $outcome = 'completed', string $target = ''): void
{
    global $db_prefix;
    if (empty($actor['a_id']) || !isset(PP_ADMIN_AUDIT_ACTIONS[$action])) return;
    try {
        $record = ppAdminAuditStore()->prepare("INSERT INTO {$db_prefix}admin_audit
            (actor_id, actor_name, actor_role, brand_id, brand_name, category, action_name, outcome, target, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())");
        $record->execute([
            ppAdminAuditText((string)$actor['a_id'], 40),
            ppAdminAuditText((string)($actor['full_name'] ?? $actor['username'] ?? ''), 120),
            ppAdminAuditText((string)($actor['role'] ?? ''), 25),
            ppAdminAuditText((string)($brand['brand_id'] ?? ''), 40),
            ppAdminAuditText((string)($brand['identify_name'] ?? $brand['name'] ?? ''), 120),
            PP_ADMIN_AUDIT_ACTIONS[$action][0], $action, $outcome, ppAdminAuditText($target, 255),
        ]);
    } catch (Throwable $error) {
        error_log('Admin audit write failed: '.$error->getMessage());
    }
}

function ppRecordAdminAuditIdentity(string $account, string $action): void
{
    global $db_prefix;
    try {
        $query = connectDatabase()->prepare("SELECT a_id, full_name, username, role FROM {$db_prefix}admin WHERE a_id = ? LIMIT 1");
        $query->execute([$account]);
        $actor = $query->fetch(PDO::FETCH_ASSOC);
        if ($actor) ppRecordAdminAudit($actor, [], $action);
    } catch (Throwable $error) {
        error_log('Admin audit identity unavailable: '.$error->getMessage());
    }
}

function ppAdminAuditWriteResult(int $rows, bool $failed = false): void
{
    global $ppAdminAuditWriteState;
    if (!isset($ppAdminAuditWriteState)) return;
    $ppAdminAuditWriteState['changed'] += $rows;
    $ppAdminAuditWriteState['failed'] = $ppAdminAuditWriteState['failed'] || $failed;
}

function ppAdminAuditRollback(PDO $database): bool
{
    global $ppAdminAuditWriteState;
    $result = $database->rollBack();
    if ($result && !empty($ppAdminAuditWriteState['changed'])) {
        $ppAdminAuditWriteState['changed'] = 0;
        $ppAdminAuditWriteState['failed'] = true;
    }
    return $result;
}

function ppAdminAuditJson($result, int $flags = 0, int $depth = 512)
{
    global $action, $global_user_login, $global_user_response, $global_response_brand, $ppAdminAuditWriteState;
    $encoded = json_encode($result, $flags, $depth);
    if ($encoded === false || !$global_user_login || !is_string($action) || !isset(PP_ADMIN_AUDIT_ACTIONS[$action]) || !is_array($result)) {
        return $encoded;
    }
    $actor = $global_user_response['response'][0] ?? [];
    if (($actor['status'] ?? '') !== 'active') return $encoded;
    if ($action === 'process-system-update' && (string)($_POST['step'] ?? '') !== '4') return $encoded;
    $succeeded = in_array($result['status'] ?? null, [true, 'true', 'success'], true);
    $failed = $ppAdminAuditWriteState['failed'] ?? false;
    $changed = $ppAdminAuditWriteState['changed'] ?? 0;
    if (!$succeeded && !$failed && !$changed) return $encoded;
    if (str_contains($action, 'bulk-action') && $changed === 0 && !$failed && !str_starts_with($action, 'sms-data-')) return $encoded;
    if ($changed === 0 && in_array($action, ['activities-sign-out-session', 'my-account-account-browser-sessions'], true)) return $encoded;
    if (!empty($ppAdminAuditWriteState['recorded'])) return $encoded;
    $ppAdminAuditWriteState['recorded'] = true;
    $outcome = $failed || !$succeeded ? ($changed ? 'partial' : 'failed') : 'completed';
    ppRecordAdminAudit($actor, $global_response_brand['response'][0] ?? [], $action, $outcome, ppAdminAuditTarget($action, $_POST, $result));
    return $encoded;
}

function ppAdminAuditList(array $actor, array $input, string $timezone): array
{
    global $db_prefix;
    $db = ppAdminAuditStore();
    $global = ($actor['role'] ?? '') === 'admin' || ($actor['role'] ?? null) === '';
    $filter = [];
    $args = [];
    if (!$global) {
        $filter[] = 'actor_id = ?';
        $args[] = (string)$actor['a_id'];
    }
    $categories = array_values(array_unique(array_column(PP_ADMIN_AUDIT_ACTIONS, 0)));
    sort($categories);
    $category = $input['category'] ?? '';
    if (is_string($category) && in_array($category, $categories, true)) {
        $filter[] = 'category = ?';
        $args[] = $category;
    }
    $query = $input['search'] ?? '';
    if (is_string($query) && trim($query) !== '') {
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr(trim($query), 0, 100)).'%';
        $matching = array_keys(array_filter(PP_ADMIN_AUDIT_ACTIONS, static fn($item) => mb_stripos($item[1], trim($query)) !== false));
        $fieldMatch = "actor_name LIKE ? ESCAPE '!' OR brand_name LIKE ? ESCAPE '!' OR target LIKE ? ESCAPE '!'";
        if ($matching) $fieldMatch .= ' OR action_name IN ('.implode(', ', array_fill(0, count($matching), '?')).')';
        $filter[] = "($fieldMatch)";
        array_push($args, $term, $term, $term, ...$matching);
    }
    try { $zone = new DateTimeZone($timezone); } catch (Exception $error) { $zone = new DateTimeZone('Asia/Dhaka'); }
    if (is_string($input['from'] ?? null) && is_string($input['through'] ?? null)
        && $input['from'] !== '' && $input['through'] !== '' && $input['from'] > $input['through']) {
        throw new InvalidArgumentException('The end date must be on or after the start date.');
    }
    foreach (['from' => '>=', 'through' => '<'] as $key => $operator) {
        $value = $input[$key] ?? '';
        if ($value === '') continue;
        if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            throw new InvalidArgumentException('Enter a valid date.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Enter a valid date.');
        if ($key === 'through') $date = $date->modify('+1 day');
        $filter[] = "created_at $operator ?";
        $args[] = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    $from = " FROM {$db_prefix}admin_audit".($filter ? ' WHERE '.implode(' AND ', $filter) : '');
    $count = $db->prepare('SELECT COUNT(*)'.$from);
    $count->execute($args);
    $total = (int)$count->fetchColumn();
    $limit = 25;
    $pages = max(1, (int)ceil($total / $limit));
    $page = max(1, min($pages, (int)($input['page'] ?? 1)));
    $offset = ($page - 1) * $limit;
    $list = $db->prepare('SELECT id, actor_id, actor_name, actor_role, brand_id, brand_name, category,
        action_name, outcome, target, created_at'.$from." ORDER BY id DESC LIMIT $offset, $limit");
    $list->execute($args);
    $items = $list->fetchAll(PDO::FETCH_ASSOC);
    foreach ($items as &$item) {
        $item['event'] = PP_ADMIN_AUDIT_ACTIONS[$item['action_name']][1] ?? $item['action_name'];
        $item['time'] = (new DateTimeImmutable($item['created_at'], new DateTimeZone('UTC')))->setTimezone($zone)->format('M d, Y h:i:s A');
    }
    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages,
        'categories' => $categories, 'timezone' => $zone->getName(), 'scope' => $global ? 'All admin and staff' : 'My activity'];
}
