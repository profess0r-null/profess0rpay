<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

if (!function_exists('inv_form_styles')) {
    function inv_form_styles() {
        ?>
<style>
.ivf{width:100%;max-width:none;padding:0 12px 32px;font-family:inherit}
.ivf>.container-xl{max-width:none;padding-inline:0}
.ivf-head{padding:0 12px}
.ivf-crumb{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--pp-dark-muted, #71717a);margin-bottom:6px}
.ivf-crumb a{color:var(--pp-dark-muted, #71717a);text-decoration:none;cursor:pointer}
.ivf-crumb a:hover{color:var(--pp-dark-blue, #2563eb)}
.ivf-crumb svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ivf-title{font-size:28px;font-weight:700;letter-spacing:-.02em;color:var(--pp-dark-ink, #09090b);margin:0}
.ivf-card{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:12px;box-shadow:0 1px 2px rgba(0,0,0,.04);margin-bottom:16px}
.ivf-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 20px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9)}
.ivf-card-title{font-size:15px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.ivf-card-body{padding:18px 20px}
.ivf-card.is-collapsed>.ivf-card-body{display:none}
.ivf-card.is-collapsed>.ivf-card-head{border-bottom-color:transparent}
.ivf-label{display:block;font-size:13.5px;font-weight:500;color:var(--pp-dark-ink, #18181b);margin-bottom:6px}
.ivf-label .req{color:var(--pp-dark-red, #dc2626);margin-left:2px}
.ivf .form-control,.ivf .form-select,.ivf .choices__inner{height:40px;border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:8px;font-size:14px;color:var(--pp-dark-ink, #09090b);box-shadow:0 1px 2px rgba(0,0,0,.04);background-color:var(--pp-dark-surface, #fff)}
.ivf textarea.form-control{height:auto;min-height:118px;padding:10px 12px}
.ivf .choices__inner{min-height:40px;height:auto;display:flex;align-items:center;flex-wrap:wrap;padding:4px 10px}
.ivf .choices{margin-bottom:0;width:100%}
.ivf .form-control:focus,.ivf .form-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.14)}
.ivf .input-group{flex-wrap:nowrap;border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.ivf .input-group>.form-control{box-shadow:none}
.ivf .input-group>.input-group-text{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);color:var(--pp-dark-muted, #71717a);font-size:13px;font-weight:500;min-width:46px;justify-content:center}
.ivf .input-group>.input-group-text:first-child{border-radius:8px 0 0 8px}
.ivf .input-group>.form-control{border-radius:0;border-left:0}
.ivf .input-group>.form-control:last-child{border-radius:0 8px 8px 0}
.ivf .input-group>.form-control[readonly]{background:var(--pp-dark-soft, #f9fafb);color:var(--pp-dark-muted, #52525b)}
.ivf .customer-row{display:flex;align-items:stretch;gap:0}
.ivf .customer-row .choices__inner{border-radius:8px 0 0 8px}
.ivf .btnCreateItem{display:inline-flex;align-items:center;justify-content:center;width:40px;flex:none;border:1px solid var(--pp-dark-line, #e4e4e7);border-left:0;background:var(--pp-dark-surface, #fff);color:var(--pp-dark-muted, #52525b);border-radius:0 8px 8px 0;cursor:pointer;padding:0;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,color .15s}
.ivf .btnCreateItem:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #18181b)}
.ivf .btnCreateItem svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ivf .ivf-item-head{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-bottom:1px solid var(--pp-dark-line, #f1f5f9);background:var(--pp-dark-surface, #fff);border-radius:12px 12px 0 0}
.ivf .ivf-item-left,.ivf .ivf-item-right{display:flex;align-items:center;gap:4px}
.ivf .ivf-item-name{font-size:14px;font-weight:500;color:var(--pp-dark-ink, #18181b);margin-left:6px}
.ivf .ivf-ic{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border:0;background:transparent;border-radius:6px;color:var(--pp-dark-muted, #71717a);cursor:pointer;padding:0}
.ivf .ivf-ic:hover:not(:disabled){background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #18181b)}
.ivf .ivf-ic:disabled{opacity:.35;cursor:not-allowed}
.ivf .ivf-ic svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.85;stroke-linecap:round;stroke-linejoin:round}
.ivf .ivf-ic.danger{color:var(--pp-dark-red, #dc2626)}
.ivf .ivf-ic.danger svg{fill:currentColor;stroke:none;width:17px;height:17px}
.ivf .ivf-ic.danger:hover:not(:disabled){background:var(--pp-dark-red-bg, #fff1f2);color:var(--pp-dark-red, #b91c1c)}
.ivf .ivf-ic.chev svg{transition:transform .15s}
.ivf .is-collapsed .ivf-ic.chev svg{transform:rotate(180deg)}
.ivf .ivf-item-body{padding:16px 20px}
.ivf .ivf-card.is-collapsed .ivf-item-body{display:none}
.ivf .ivf-card.is-collapsed .ivf-item-head{border-radius:12px;border-bottom-color:transparent}
.ivf-add-wrap{display:flex;justify-content:center;margin:2px 0 16px}
.ivf-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 15px;border-radius:8px;border:1px solid var(--pp-dark-line, #e4e4e7);background:var(--pp-dark-surface, #fff);color:var(--pp-dark-ink, #18181b);font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:background .15s,border-color .15s}
.ivf-btn:hover{background:var(--pp-dark-soft, #f4f4f5);color:var(--pp-dark-ink, #18181b)}
.ivf-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ivf-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 1px 2px rgba(37,99,235,.25)}
.ivf-btn.primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.ivf-btn.danger{background:#dc2626;border-color:#dc2626;color:#fff;box-shadow:0 1px 2px rgba(220,38,38,.25)}
.ivf-btn.danger:hover{background:#b91c1c;border-color:#b91c1c;color:#fff}
.ivf-btn svg.ivf-solid{fill:currentColor;stroke:none;width:15px;height:15px}
.ivf-btn:disabled{opacity:.65;cursor:not-allowed}
.ivf-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:4px}
.ivf-head-actions{display:flex;align-items:center;gap:10px}
.ivf-err{color:var(--pp-dark-red, #dc2626);font-size:13px;margin:6px 0 0}
.ivf-modal .modal-dialog{max-width:520px}
.ivf-modal .modal-content{background:var(--pp-dark-surface, #fff);border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;box-shadow:0 24px 55px -14px rgba(9,9,11,.24);overflow:hidden}
.ivf-modal .modal-header{padding:17px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7)}
.ivf-modal .modal-title{font-size:15.5px;font-weight:600;color:var(--pp-dark-ink, #09090b);margin:0}
.ivf-modal .modal-body{padding:18px 22px}
.ivf-modal .modal-footer{padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7);display:flex;justify-content:flex-end;gap:10px}
.ivf-dialog{border:1px solid var(--pp-dark-line, #e4e4e7);border-radius:14px;padding:0;width:min(420px,92vw);box-shadow:0 24px 55px -14px rgba(9,9,11,.3);color:var(--pp-dark-ink, #09090b)}
.ivf-dialog::backdrop{background:rgba(9,9,11,.45)}
.ivf-dialog header{padding:16px 22px;border-bottom:1px solid var(--pp-dark-line, #e4e4e7)}
.ivf-dialog h3{margin:0;font-size:16px;font-weight:600}
.ivf-dialog .ivf-dialog-body{padding:18px 22px;color:var(--pp-dark-muted, #52525b);line-height:1.5}
.ivf-dialog footer{display:flex;justify-content:flex-end;gap:10px;padding:14px 22px;background:var(--pp-dark-soft, #fafafa);border-top:1px solid var(--pp-dark-line, #e4e4e7)}
.ivf-dialog .ivf-btn.solid-danger{background:#dc2626;border-color:#dc2626;color:#fff}
[data-bs-theme="dark"] .ivf-card,[data-bs-theme="dark"] .ivf-modal .modal-content,[data-bs-theme="dark"] .ivf-dialog{background:#18181b;border-color:#27272a;color:#f4f4f5}
[data-bs-theme="dark"] .ivf-title,[data-bs-theme="dark"] .ivf-card-title,[data-bs-theme="dark"] .ivf-item-name{color:#f4f4f5}
[data-bs-theme="dark"] .ivf .ivf-item-head,[data-bs-theme="dark"] .ivf-dialog footer,[data-bs-theme="dark"] .ivf-modal .modal-footer{background:#111114;border-color:#27272a}
[data-bs-theme="dark"] .ivf-label{color:#e4e4e7}
[data-bs-theme="dark"] .ivf-btn{background:#18181b;border-color:#3f3f46;color:#f4f4f5}
[data-bs-theme="dark"] .ivf-btn.primary{background:#2563eb;border-color:#2563eb}
</style>
        <?php
    }
}

if (!function_exists('inv_item_card')) {

    function inv_item_card($v = [], $currency = 'USD') {
        $id   = isset($v['id']) ? (string)$v['id'] : '';
        $esc  = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        $desc = $esc($v['description'] ?? '');
        $qty  = $esc($v['quantity'] ?? '1');
        $amt  = $esc($v['amount'] ?? '0');
        $dis  = $esc($v['discount'] ?? '0');
        $vat  = $esc($v['vat'] ?? '0');
        $cur  = $esc($currency);
        $cls  = 'ivf-card' . ($id !== '' ? ' item-' . $esc($id) : '');
        ob_start();
        ?>
<div class="<?= $cls ?>" data-invoice-item>
    <div class="ivf-item-head">
        <div class="ivf-item-left">
            <span class="ivf-ic" aria-hidden="true" title="Reorder"><svg viewBox="0 0 24 24"><path d="M7 4v16M7 4l-3 3M7 4l3 3M17 20V4M17 20l-3-3M17 20l3-3"/></svg></span>
            <button type="button" class="ivf-ic move-item-up" aria-label="Move item up" title="Move up"><svg viewBox="0 0 24 24"><path d="M12 19V5M6 11l6-6 6 6"/></svg></button>
            <button type="button" class="ivf-ic move-item-down" aria-label="Move item down" title="Move down"><svg viewBox="0 0 24 24"><path d="M12 5v14M6 13l6 6 6-6"/></svg></button>
            <span class="ivf-item-name">Item</span>
        </div>
        <div class="ivf-item-right">
            <button type="button" class="ivf-ic danger remove-item" aria-label="Remove item" title="Remove"><svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg></button>
            <button type="button" class="ivf-ic chev toggle-item-body" aria-label="Collapse item" title="Collapse"><svg viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></svg></button>
        </div>
    </div>
    <div class="ivf-item-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="ivf-label">Description<span class="req">*</span></label>
                <input type="hidden" name="item-id" value="<?= $esc($id) ?>">
                <input type="text" class="form-control" name="item-description" value="<?= $desc ?>" placeholder="Product or service name" required>
            </div>
            <div class="col-md-6">
                <label class="ivf-label">Quantity<span class="req">*</span></label>
                <input type="text" class="form-control" name="item-quantity" value="<?= $qty ?>" inputmode="decimal" required>
            </div>
            <div class="col-md-6">
                <label class="ivf-label">Amount<span class="req">*</span></label>
                <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control" name="item-amount" value="<?= $amt ?>" inputmode="decimal" required></div>
            </div>
            <div class="col-md-6">
                <label class="ivf-label">Discount</label>
                <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control" name="item-discount" value="<?= $dis ?>" inputmode="decimal" required></div>
            </div>
            <div class="col-md-6">
                <label class="ivf-label">Vat</label>
                <div class="input-group"><span class="input-group-text">%</span><input type="text" class="form-control" name="item-vat" value="<?= $vat ?>" inputmode="decimal" required></div>
            </div>
        </div>
    </div>
</div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('inv_totals_card')) {
    function inv_totals_card($currency, $shipping = '0') {
        $cur = htmlspecialchars((string)$currency, ENT_QUOTES, 'UTF-8');
        $shp = htmlspecialchars((string)$shipping, ENT_QUOTES, 'UTF-8');
        ?>
<div class="ivf-card" id="ivf-totals">
    <div class="ivf-card-head">
        <h3 class="ivf-card-title">Totals</h3>
        <button type="button" class="ivf-ic chev toggle-card" data-target="#ivf-totals" aria-label="Collapse totals"><svg viewBox="0 0 24 24"><path d="m18 15-6-6-6 6"/></svg></button>
    </div>
    <div class="ivf-card-body">
        <div class="mb-3">
            <label class="ivf-label">Shipping</label>
            <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control invoice-shipping" name="shipping" value="<?= $shp ?>" inputmode="decimal" required></div>
        </div>
        <div class="mb-3">
            <label class="ivf-label">Vat</label>
            <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control invoice-vat" name="vat" value="0" readonly required></div>
        </div>
        <div class="mb-3">
            <label class="ivf-label">Discount</label>
            <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control invoice-discount" name="discount" value="0" readonly required></div>
        </div>
        <div>
            <label class="ivf-label">Total Amount</label>
            <div class="input-group"><span class="input-group-text currency-code"><?= $cur ?></span><input type="text" class="form-control invoice-total" name="total" value="0.00" readonly required></div>
        </div>
    </div>
</div>
        <?php
    }
}

if (!function_exists('inv_form_script')) {

    function inv_form_script($mode, $site_url, $path_admin, $path_invoice, $invoiceId = '') {
        $cfg = [
            'mode'     => $mode,
            'endpoint' => $site_url . $path_admin . '/dashboard',
            'listUrl'  => $site_url . $path_admin . '/invoice',
            'createUrl'=> $site_url . $path_admin . '/invoice/create',
            'invoiceId'=> $invoiceId,
        ];
        ?>
<script data-cfasync="false">
(function ($) {
    var CFG = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var EDIT = CFG.mode === 'edit';
    var form = document.querySelector(EDIT ? '.form-invoice-edit' : '.form-invoice-create');
    if (!form) return;
    var itemList = document.querySelector('.item-list');
    var tpl = document.getElementById('invoice-item-template');
    var pendingDelete = false;

    $(document).off('.invFormPage');

    function toast(type, title, desc) {
        var ok = type === 'success';
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="' + (ok ? '#2563eb' : '#dc2626') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>' + (ok ? '<path d="M9 12l2 2l4 -4"/>' : '<path d="M12 9v4"/><path d="M12 16v.01"/>') + '</svg>';
        if (typeof createToast === 'function') createToast({ title: title || (ok ? 'Done' : 'Something Wrong!'), description: desc || 'For further assistance, please contact our support team.', svg: svg, timeout: 6000, top: 70 });
    }
    function syncCsrf(t) {
        if (!t) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_token_default"]').forEach(function (i) { i.value = t; });
    }

    function FNcurrency() {
        var sel = document.querySelector('.in-currency');
        if (!sel) return;
        document.querySelectorAll('.currency-code').forEach(function (el) { el.textContent = sel.value; });
    }
    window.FNcurrency = FNcurrency;

    function calculateTotals() {
        var subtotal = 0, disc = 0, vat = 0;
        itemList.querySelectorAll('[data-invoice-item]').forEach(function (card) {
            var q = parseFloat(card.querySelector('input[name="item-quantity"]').value) || 0;
            var a = parseFloat(card.querySelector('input[name="item-amount"]').value) || 0;
            var d = parseFloat(card.querySelector('input[name="item-discount"]').value) || 0;
            var v = parseFloat(card.querySelector('input[name="item-vat"]').value) || 0;
            var t = q * a;
            subtotal += t; disc += d; vat += (t - d) * (v / 100);
        });
        var ship = parseFloat(form.querySelector('.invoice-shipping').value) || 0;
        form.querySelector('.invoice-discount').value = disc.toFixed(2);
        form.querySelector('.invoice-vat').value = vat.toFixed(2);
        form.querySelector('.invoice-total').value = (subtotal - disc + vat + ship).toFixed(2);
    }
    window.calculateTotals = calculateTotals;
    window.FNcalculate = calculateTotals;

    function updateRemoveButtons() {
        var btns = itemList.querySelectorAll('.remove-item');
        btns.forEach(function (b) { b.disabled = btns.length === 1; });
    }

    function addItem() {
        var node = tpl.content.cloneNode(true);
        var desc = node.querySelector('[name="item-description"]');
        var idInput = node.querySelector('[name="item-id"]');
        if (idInput) idInput.value = '';
        itemList.appendChild(node);
        FNcurrency(); updateRemoveButtons(); calculateTotals();
        if (desc) desc.focus();
    }
    window.add_new_item = addItem;

    function removeItem(card) {
        var idInput = card.querySelector('input[name="item-id"]');
        var del = document.getElementById('deleted_items');
        if (EDIT && idInput && idInput.value && del) {
            var cur = del.value ? del.value.split(',') : [];
            if (cur.indexOf(idInput.value) === -1) cur.push(idInput.value);
            del.value = cur.join(',');
        }
        card.remove(); updateRemoveButtons(); calculateTotals();
    }
    window.delete_item = function (id) {
        var card = document.querySelector('.item-' + id);
        if (card) removeItem(card);
    };

    itemList.addEventListener('input', function (e) {
        if (['item-quantity', 'item-amount', 'item-discount', 'item-vat'].indexOf(e.target.name) !== -1) calculateTotals();
    });
    form.querySelector('.invoice-shipping').addEventListener('input', calculateTotals);

    itemList.addEventListener('click', function (e) {
        var card = e.target.closest('[data-invoice-item]');
        if (!card) return;
        var rm = e.target.closest('.remove-item');
        if (rm) { if (!rm.disabled) removeItem(card); return; }
        if (e.target.closest('.move-item-up') && card.previousElementSibling) { itemList.insertBefore(card, card.previousElementSibling); return; }
        if (e.target.closest('.move-item-down') && card.nextElementSibling) { itemList.insertBefore(card.nextElementSibling, card); return; }
        if (e.target.closest('.toggle-item-body')) card.classList.toggle('is-collapsed');
    });

    $(document).on('click.invFormPage', '.toggle-card', function () {
        $($(this).data('target')).toggleClass('is-collapsed');
    });
    document.getElementById('invoice-add-item').addEventListener('click', addItem);
    $(document).on('change.invFormPage', '.in-currency', FNcurrency);

    function syncEditors() {
        if (window.hugeRTE && typeof window.hugeRTE.get === 'function') {
            form.querySelectorAll('.hugerte-textArea').forEach(function (f) {
                var ed = window.hugeRTE.get(f);
                if (ed) f.value = ed.getContent({ format: 'html' });
            });
        }
    }
    var ITEM_FIELDS = ['item-description', 'item-quantity', 'item-amount', 'item-discount', 'item-vat'];
    if (EDIT) ITEM_FIELDS.push('item-id');

    // Customers (create only)
    var custSel = form.querySelector('#customers');
    var custErr = form.querySelector('#invoice-customer-error');
    function validateCustomers(show) {
        if (!custSel) return true;
        var ok = Array.from(custSel.selectedOptions).some(function (o) { return !o.disabled && o.value.trim() !== ''; });
        if (custErr) custErr.hidden = ok || !show;
        return ok;
    }
    if (custSel) custSel.addEventListener('change', function () { if (custSel.selectedOptions.length) validateCustomers(false); });

    var another = false;
    var anotherBtn = document.getElementById('invoice-create-another');
    if (anotherBtn) anotherBtn.addEventListener('click', function () { another = true; form.requestSubmit(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = form.querySelector(EDIT ? '.btn-invoicet-edit' : '.btn-invoicet-create');
        if (btn.disabled) { another = false; return; }
        if (!EDIT && !validateCustomers(true)) { another = false; return; }
        var label = btn.innerHTML;
        var goAnother = another; another = false;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-label="Saving"></span>';
        syncEditors();
        var payload = new URLSearchParams();
        new FormData(form).forEach(function (value, name) {
            payload.append(ITEM_FIELDS.indexOf(name) !== -1 ? name + '[]' : name, value);
        });
        $.ajax({
            type: 'POST', url: CFG.endpoint, data: payload.toString(), dataType: 'json', timeout: 25000,
            success: function (res) {
                syncCsrf(res && res.csrf_token);
                var saved = res && (res.status === 'true' || res.status === true);
                toast(saved ? 'success' : 'error', res && res.title, res && res.message);
                if (saved && !EDIT) {
                    if (goAnother) load_content('Create Invoice', CFG.createUrl, 'nav-item-invoice');
                    else load_content('Invoice', CFG.listUrl, 'nav-item-invoice');
                }
            },
            error: function () { toast('error', 'Could not confirm invoice save', 'Check the Invoice list before submitting again.'); },
            complete: function () { btn.disabled = false; btn.innerHTML = label; }
        });
    });

    // New customer modal (create only)
    $(document).on('click.invFormPage', '.modal-createItem-btn', function () {
        var m = document.getElementById('modal-createItem');
        if (!m) return;
        var name = m.querySelector('input[name="customer-name"]').value.trim();
        var email = m.querySelector('input[name="customer-email"]').value.trim();
        var mobile = m.querySelector('input[name="customer-mobile"]').value.trim();
        if (!name || !email || !mobile) { toast('error', 'Incomplete Information', 'Please fill in all required fields before proceeding.'); return; }
        var $b = $(this), orig = $b.html();
        $b.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        $.ajax({
            type: 'POST', url: CFG.endpoint, dataType: 'json',
            data: { action: 'customers-create', csrf_token: $('input[name="csrf_token_default"]').val(), name: name, email: email, mobile: mobile, status: 'active', suspend_reason: '' },
            success: function (res) {
                $b.prop('disabled', false).html(orig);
                syncCsrf(res && res.csrf_token);
                if (res && res.status === 'true') {
                    $('#modal-createItem').modal('hide');
                    m.querySelectorAll('input[type="text"]').forEach(function (i) { i.value = ''; });
                    toast('success', res.title, res.message);
                    if (window.InvoiceCustomerChoices) {
                        window.InvoiceCustomerChoices.setChoices([{ value: email, label: name + ' - ' + email, selected: true }], 'value', 'label', false);
                    }
                } else { toast('error', res && res.title, res && res.message); }
            },
            error: function () { $b.prop('disabled', false).html(orig); toast('error'); }
        });
    });

    // Delete invoice (edit only)
    if (EDIT) {
        var dlg = document.getElementById('ivf-del-dialog');
        $(document).on('click.invFormPage', '.ivf-delete-invoice', function () { if (dlg) dlg.showModal(); });
        $(document).on('click.invFormPage', '[data-close-ivf-dialog]', function () { if (dlg && dlg.open) dlg.close(); });
        $(document).on('click.invFormPage', '#ivf-del-confirm', function () {
            var $b = $(this); $b.prop('disabled', true).text('Deleting...');
            $.ajax({
                type: 'POST', url: CFG.endpoint, dataType: 'json',
                data: { action: 'invoice-delete', csrf_token: $('input[name="csrf_token_default"]').val(), ItemID: CFG.invoiceId },
                success: function (res) {
                    syncCsrf(res && res.csrf_token);
                    $b.prop('disabled', false).text('Delete');
                    if (dlg && dlg.open) dlg.close();
                    if (res && res.status === 'true') { toast('success', res.title, res.message); load_content('Invoice', CFG.listUrl, 'nav-item-invoice'); }
                    else toast('error', res && res.title, res && res.message);
                },
                error: function () { $b.prop('disabled', false).text('Delete'); toast('error'); }
            });
        });
    }

    FNcurrency(); updateRemoveButtons(); calculateTotals();
})(jQuery);
</script>
        <?php
    }
}
