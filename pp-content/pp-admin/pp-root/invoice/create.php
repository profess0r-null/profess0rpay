<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

    $ivPerm = json_decode($global_response_permission['response'][0]['permission'], true);
    $ivRole = $global_user_response['response'][0]['role'];

    if (!canAccessPage($ivPerm, 'invoice', $ivRole) || !hasPermission($ivPerm, 'invoice', 'create', $ivRole)) {
        http_response_code(403);
        exit('Access denied. You need permission to perform this action. Please contact the admin.');
    }

    require_once __DIR__ . '/_form-parts.php';
    inv_form_styles();
    $ivCanAddCustomer = hasPermission($ivPerm, 'customers', 'create', $ivRole);
?>

<div class="page-header d-print-none" aria-label="Page header">
    <div class="container-xl ivf-head" style="max-width:none;">
        <div class="ivf-crumb">
            <a href="javascript:void(0)" onclick="load_content('Invoice','<?php echo $site_url.$path_admin ?>/invoice','nav-item-invoice')">Invoices</a>
            <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>Create</span>
        </div>
        <h2 class="ivf-title">Create Invoice</h2>
    </div>
</div>

<div class="page-body ivf">
    <div class="container-xl">
        <form class="form-invoice-create">
            <input type="hidden" name="action" value="invoice-create">
                    <input type="hidden" name="invoice_request_id" value="<?= bin2hex(random_bytes(16)) ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">

            <div class="row g-3">
                <div class="col-lg-8">

                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="customer-list">
                                        <label for="customers" class="ivf-label">Customer<span class="req">*</span></label>
                                        <div class="customer-row">
                                            <select class="customersList" id="customers" name="customers[]" multiple data-placeholder="Select an option">
                                                <?php
                                                    $response_brand = json_decode(getData($db_prefix . 'customer', 'WHERE status = "active" AND brand_id ="'.$global_response_brand['response'][0]['brand_id'].'" ORDER BY 1 DESC'), true);
                                                    if ($response_brand['status'] == true) {
                                                        foreach ($response_brand['response'] as $row) {
                                                ?>
                                                    <option value="<?php echo $row['ref'] ?>"><?php echo $row['name'] ?> - <?php echo ($row['email'] !== '--' && $row['email'] !== '') ? $row['email'] : $row['mobile']; ?></option>
                                                <?php
                                                        }
                                                    }
                                                ?>
                                            </select>
                                            <button type="button" class="btnCreateItem <?= $ivCanAddCustomer ? '' : 'd-none' ?>" data-bs-target="#modal-createItem" data-bs-toggle="modal" aria-label="New customer" title="New customer"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></button>
                                        </div>
                                        <p id="invoice-customer-error" class="ivf-err" role="alert" hidden>Select at least one customer.</p>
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
                                            <option value="<?php echo $row['code'] ?>" <?php echo ($global_brand_currency_code == $row['code']) ? 'selected' : ''; ?>><?php echo $row['code'] ?></option>
                                        <?php
                                                }
                                            }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="ivf-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date" placeholder="dd/mm/yyyy">
                                </div>

                                <div class="col-md-4">
                                    <label class="ivf-label">Status<span class="req">*</span></label>
                                    <select class="js-select" name="status" data-search="true" data-remove="true" data-placeholder="Select a status" required>
                                        <option value="paid">Paid</option>
                                        <option value="unpaid" selected>Unpaid</option>
                                        <option value="refunded">Refunded</option>
                                        <option value="canceled">Canceled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="item-list" id="invoice-create-items">
                        <?= inv_item_card([], $global_brand_currency_code) ?>
                    </div>
                    <template id="invoice-item-template"><?= inv_item_card([], $global_brand_currency_code) ?></template>

                    <div class="ivf-add-wrap">
                        <button type="button" class="ivf-btn" id="invoice-add-item">Add to Invoice Items</button>
                    </div>

                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <label class="ivf-label">Private notes</label>
                            <textarea class="hugerte-textArea" name="private-note-content"></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <?php inv_totals_card($global_brand_currency_code, '0'); ?>

                    <div class="ivf-card">
                        <div class="ivf-card-body">
                            <label class="ivf-label">Notes</label>
                            <textarea name="note" class="form-control" rows="5"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ivf-actions">
                <button class="ivf-btn primary btn-invoicet-create" type="submit">Create</button>
                <button class="ivf-btn" type="button" id="invoice-create-another">Create &amp; create another</button>
                <button class="ivf-btn" type="button" onclick="load_content('Invoice','<?php echo $site_url.$path_admin ?>/invoice','nav-item-invoice')">Back</button>
            </div>
        </form>
    </div>
</div>

<div class="modal modal-blur fade ivf-modal" id="modal-createItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body ivf">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="ivf-label">Name<span class="req">*</span></label>
                        <input type="text" class="form-control" name="customer-name" placeholder="Customer name">
                    </div>
                    <div class="col-md-6">
                        <label class="ivf-label">Email Address<span class="req">*</span></label>
                        <input type="text" class="form-control" name="customer-email" placeholder="Customer email address">
                    </div>
                    <div class="col-md-6">
                        <label class="ivf-label">Mobile Number<span class="req">*</span></label>
                        <input type="text" class="form-control" name="customer-mobile" placeholder="Customer mobile number">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ivf-btn" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="ivf-btn primary modal-createItem-btn">Create</button>
            </div>
        </div>
    </div>
</div>

<?php inv_form_script('create', $site_url, $path_admin, $path_invoice); ?>
