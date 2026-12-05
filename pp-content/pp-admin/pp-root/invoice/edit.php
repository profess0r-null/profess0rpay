<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

    $ivPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $ivRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($ivPerm, 'invoice', $ivRole) || !hasPermission($ivPerm, 'invoice', 'edit', $ivRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    $params = json_decode($_POST['params'] ?? '{}', true);
    $i_id = getParam($params, 'i_id');

    if ($i_id === null) {
        http_response_code(403);
        exit('Invalid invoice id');
    } else {
        $i_id = escape_string($i_id);
        $response_invoice = json_decode(getData($db_prefix.'invoice','WHERE ref = "'.$i_id.'" AND brand_id = "'.$global_response_brand['response'][0]['brand_id'].'"'),true);
        if ($response_invoice['status'] != true) {
            http_response_code(403);
            exit('Direct access not allowed');
        }
    }

    require_once __DIR__ . '/_form-parts.php';
    inv_form_styles();

    $inv = $response_invoice['response'][0];
    $customer_info = json_decode($inv['customer_info'], true);
    $ivItemsRes = json_decode(getData($db_prefix.'invoice_items','WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" AND invoice_id ="'.$i_id.'"'),true);
    $ivItems = (is_array($ivItemsRes) && !empty($ivItemsRes['response'])) ? $ivItemsRes['response'] : [];
    $ivCurrency = $inv['currency'] ?: $global_brand_currency_code;
    $ivCanDelete = hasPermission($ivPerm, 'invoice', 'delete', $ivRole);
?>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl ivf-head" style="max-width:none;">
        <div class="row g-2 align-items-end">
            <div class="col">
                <div class="ivf-crumb">
                    <a href="javascript:void(0)" onclick="load_content('Invoice','<?php echo $site_url.$path_admin ?>/invoice','nav-item-invoice')">Invoices</a>
                    <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    <span>Edit</span>
                </div>
                <h2 class="ivf-title">Edit Invoice</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <div class="ivf-head-actions">
                    <button type="button" class="ivf-btn primary" onclick="copyContent('<?php echo $site_url.$path_invoice ?>/<?php echo htmlspecialchars($i_id, ENT_QUOTES); ?>', 'Copied!', 'Invoice URL copied successfully.')">
                        <svg class="ivf-solid" viewBox="0 0 20 20" aria-hidden="true"><path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12A1.5 1.5 0 0 1 17 6.622V12.5a1.5 1.5 0 0 1-1.5 1.5h-1v-3.379a3 3 0 0 0-.879-2.121L10.5 5.379A3 3 0 0 0 8.379 4.5H7v-1Z"/><path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-5.879a1.5 1.5 0 0 0-.44-1.06L9.44 6.439A1.5 1.5 0 0 0 8.378 6H4.5Z"/></svg> Copy Link
                    </button>
                    <?php if ($ivCanDelete): ?>
                    <button type="button" class="ivf-btn danger ivf-delete-invoice">
                        <svg class="ivf-solid" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg> Delete
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-body ivf">
    <div class="container-xl">
        <form class="form-invoice-edit">
            <input type="hidden" name="action" value="invoice-edit">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="invoiceID" value="<?php echo htmlspecialchars($inv['ref'], ENT_QUOTES); ?>">
            <input type="hidden" name="deleted_items" id="deleted_items" value="">

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="customer-list">
                                        <label class="ivf-label">Customer<span class="req">*</span></label>
                                        <select class="js-select" data-search="false" data-remove="false" data-placeholder="Select customer" required>
                                            <option value="<?php echo htmlspecialchars($customer_info['id'] ?? '', ENT_QUOTES); ?>" selected><?php echo htmlspecialchars(($customer_info['name'] ?? '').' - '.($customer_info['email'] ?? ''), ENT_QUOTES); ?></option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="ivf-label">Currency<span class="req">*</span></label>
                                    <select class="js-select in-currency" name="currency" data-search="true" data-remove="true" data-placeholder="Select currency" required>
                                        <?php
                                            $response_brand = json_decode(getData($db_prefix . 'currency', 'WHERE brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" ORDER BY 1 DESC'), true);
                                            if ($response_brand['status'] == true) {
                                                foreach ($response_brand['response'] as $row) {
                                        ?>
                                            <option value="<?php echo $row['code'] ?>" <?php echo ($inv['currency'] == $row['code']) ? 'selected' : ''; ?>><?php echo $row['code'] ?></option>
                                        <?php
                                                }
                                            }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="ivf-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date" placeholder="dd/mm/yyyy" value="<?php echo ($inv['due_date'] === '--') ? '' : htmlspecialchars($inv['due_date'], ENT_QUOTES); ?>">
                                </div>

                                <div class="col-md-4">
                                    <label class="ivf-label">Status<span class="req">*</span></label>
                                    <select class="js-select" name="status" data-search="true" data-remove="true" data-placeholder="Select a status" required>
                                        <option value="paid" <?= ($inv['status'] === 'paid') ? 'selected' : '' ?>>Paid</option>
                                        <option value="unpaid" <?= ($inv['status'] === 'unpaid') ? 'selected' : '' ?>>Unpaid</option>
                                        <option value="refunded" <?= ($inv['status'] === 'refunded') ? 'selected' : '' ?>>Refunded</option>
                                        <option value="canceled" <?= ($inv['status'] === 'canceled') ? 'selected' : '' ?>>Canceled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="item-list">
                        <?php foreach ($ivItems as $row) {
                            echo inv_item_card([
                                'id'          => $row['id'],
                                'description' => $row['description'],
                                'quantity'    => money_round($row['quantity']),
                                'amount'      => money_round($row['amount']),
                                'discount'    => money_round($row['discount']),
                                'vat'         => money_round($row['vat']),
                            ], $ivCurrency);
                        } ?>
                    </div>
                    <template id="invoice-item-template"><?= inv_item_card([], $ivCurrency) ?></template>

                    <div class="ivf-add-wrap">
                        <button type="button" class="ivf-btn" id="invoice-add-item">Add to Invoice Items</button>
                    </div>

                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <label class="ivf-label">Private notes</label>
                            <textarea class="hugerte-textArea" name="private-note-content"><?= htmlspecialchars((string) (($inv['private_note'] === '--') ? '' : $inv['private_note']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <?php inv_totals_card($ivCurrency, money_round($inv['shipping'])); ?>

                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <label class="ivf-label">Notes</label>
                            <textarea name="note" class="form-control" rows="5"><?php if ($inv['note'] !== "--") { echo htmlspecialchars($inv['note'], ENT_QUOTES); } ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ivf-actions">
                <button class="ivf-btn primary btn-invoicet-edit" type="submit">Save Changes</button>
                <button class="ivf-btn" type="button" onclick="load_content('Invoice','<?php echo $site_url.$path_admin ?>/invoice','nav-item-invoice')">Back</button>
            </div>
        </form>
    </div>
</div>

<dialog id="ivf-del-dialog" class="ivf-dialog">
    <header><h3>Delete invoice?</h3></header>
    <div class="ivf-dialog-body">Permanently delete this invoice? This cannot be undone.</div>
    <footer>
        <button type="button" class="ivf-btn" data-close-ivf-dialog>Cancel</button>
        <button type="button" class="ivf-btn solid-danger" id="ivf-del-confirm">Delete</button>
    </footer>
</dialog>

<?php inv_form_script('edit', $site_url, $path_admin, $path_invoice, $i_id); ?>
