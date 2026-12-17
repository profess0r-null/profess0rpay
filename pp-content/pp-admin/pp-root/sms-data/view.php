<?php if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; } ?>
<main id="sms-workspace">
    <div class="sms-breadcrumb">
        <span>SMS Data</span>
        <svg class="sms-breadcrumb-sep" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        <span>SMS Datas</span>
        <svg class="sms-breadcrumb-sep" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        <span class="sms-breadcrumb-current">List</span>
    </div>

    <header class="sms-heading">
        <h2>SMS Datas</h2>
        <div class="sms-heading-actions">
            <?php if ($smsAccess['create']): ?>
                <button type="button" class="sms-button primary" data-action="create">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    New SMS Data
                </button>
            <?php endif; ?>
        </div>
    </header>

    <nav class="sms-tabs" aria-label="Filter messages by status">
        <?php foreach ($smsLabels as $value => $label): ?>
            <button type="button" data-status="<?= $value ?>" aria-pressed="<?= $value === 'all' ? 'true' : 'false' ?>">
                <?php if ($value === 'all'): ?>
                    <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.127 3.502 5.25 3.5h9.5c.041 0 .082 0 .123.002A2.251 2.251 0 0 0 12.75 2h-5.5a2.25 2.25 0 0 0-2.123 1.502ZM1 10.25A2.25 2.25 0 0 1 3.25 8h13.5A2.25 2.25 0 0 1 19 10.25v5.5A2.25 2.25 0 0 1 16.75 18H3.25A2.25 2.25 0 0 1 1 15.75v-5.5ZM3.25 6.5c-.04 0-.082 0-.123.002A2.25 2.25 0 0 1 5.25 5h9.5c.98 0 1.814.627 2.123 1.502a3.819 3.819 0 0 0-.123-.002H3.25Z"/></svg>
                <?php elseif ($value === 'approved'): ?>
                    <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd"/></svg>
                <?php elseif ($value === 'awaiting-review'): ?>
                    <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd"/></svg>
                <?php elseif ($value === 'used'): ?>
                    <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm9.06 7.56a.75.75 0 0 0-1.12-1.002l-2.94 3.295-1.44-1.44a.75.75 0 1 0-1.06 1.06l2 2a.75.75 0 0 0 1.092-.034l3.468-3.88Z" clip-rule="evenodd"/></svg>
                <?php elseif ($value === 'error'): ?>
                    <svg class="sms-solid-status-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                <?php else: ?>
                    <svg class="sms-outline-status-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                <?php endif; ?>
                <?= $label ?>
                <span class="visually-hidden" data-count="<?= $value ?>">—</span>
            </button>
        <?php endforeach; ?>
    </nav>

    <section class="sms-panel" aria-label="Payment messages">
        <div class="sms-filter-strip">
            <button type="button" class="sms-filter-icon" data-bs-toggle="offcanvas" data-bs-target="#smsFilterOffcanvas" aria-controls="smsFilterOffcanvas" aria-label="Filters" title="Filters">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd"/></svg>
                <span id="sms-filter-count">0</span>
            </button>
        </div>

        <form class="sms-toolbar" id="sms-search-form">
            <label class="sms-search">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                <input name="search" type="search" maxlength="150" placeholder="Search" aria-label="Search messages">
            </label>
            <div class="sms-tools">
                <button type="button" class="sms-column-icon" data-action="columns" aria-label="Toggle table columns" title="Columns" aria-expanded="false" aria-controls="sms-columns-menu">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h2A1.5 1.5 0 0 1 7 4.5v11A1.5 1.5 0 0 1 5.5 17h-2A1.5 1.5 0 0 1 2 15.5v-11ZM8.5 4.5A1.5 1.5 0 0 1 10 3h2a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 12 17h-2a1.5 1.5 0 0 1-1.5-1.5v-11ZM15 4.5A1.5 1.5 0 0 1 16.5 3h.5A1.5 1.5 0 0 1 18.5 4.5v11A1.5 1.5 0 0 1 17 17h-.5a1.5 1.5 0 0 1-1.5-1.5v-11Z"/></svg>
                </button>
                <button type="button" class="sms-button icon-only" data-action="refresh" aria-label="Refresh messages" title="Refresh">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10a8 8 0 1 0-1 7M20 4v6h-6"/></svg>
                </button>
            </div>
        </form>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="smsFilterOffcanvas" aria-labelledby="smsFilterLabel">
            <div class="offcanvas-header border-bottom">
                <h2 class="offcanvas-title" id="smsFilterLabel">Filter SMS Data</h2>
                <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <form id="sms-filters" style="background:transparent;border:0;padding:0;margin:0;box-shadow:none;">
                    <div class="mb-3">
                        <label class="form-label">Payment method</label>
                        <select class="form-select" name="method">
                            <option value="">All methods</option>
                            <?php foreach ($smsProviders as $key=>$provider): ?><option value="<?= $smsEscape($key) ?>"><?= $smsEscape($provider['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Device</label>
                        <select class="form-select" name="device">
                            <option value="">All devices</option>
                            <?php foreach ($smsDevices as $device): ?><option value="<?= $smsEscape($device['device_id']) ?>"><?= $smsEscape($device['name'] ?: $device['device_id']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">From</label>
                        <input type="date" class="form-control" name="start">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Until</label>
                        <input type="date" class="form-control" name="end">
                    </div>
                    <div class="mb-3 d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-light" style="height:30px;font-size:12px;" data-days="1">Today</button>
                        <button type="button" class="btn btn-sm btn-light" style="height:30px;font-size:12px;" data-days="7">Last 7 days</button>
                        <button type="button" class="btn btn-sm btn-light" style="height:30px;font-size:12px;" data-days="30">Last 30 days</button>
                    </div>
                    <div class="mt-4 d-grid gap-2">
                        <button type="submit" class="btn btn-primary" data-bs-dismiss="offcanvas" style="background:#2563eb;border-color:#2563eb;">Apply Filters</button>
                        <button type="button" class="btn btn-light" data-action="reset" data-bs-dismiss="offcanvas">Reset</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="sms-chips" class="sms-chips" hidden></div>

        <div id="sms-selection" class="sms-selection" hidden>
            <strong id="sms-selected-count"></strong>
            <select id="sms-bulk-status" aria-label="Action for selected messages">
                <?php if ($smsAccess['edit']): foreach (array_slice($smsLabels,1) as $key=>$label): if ($key==='deleted') continue; ?><option value="<?= $key ?>">Mark <?= $label ?></option><?php endforeach; endif; ?>
                <?php if ($smsAccess['delete']): ?><option value="deleted">Move to Recycle Bin</option><option value="permanent_delete">Delete Permanently</option><?php endif; ?>
            </select>
            <button type="button" class="sms-button" data-action="bulk">Apply</button>
            <button type="button" class="sms-link" data-action="clear-selection">Clear selection</button>
            <small>Current page only</small>
        </div>

        <div id="sms-notice" class="sms-notice" role="status" hidden></div>

        <div id="sms-results" aria-busy="false">
            <div class="sms-table-scroll">
                <table>
                    <caption class="visually-hidden">Payment SMS records. Open a transaction to see its message and details.</caption>
                    <thead>
                        <tr>
                            <?php if ($smsAccess['edit'] || $smsAccess['delete']): ?><th class="sms-check"><input id="sms-select-all" type="checkbox" aria-label="Select all messages on this page"></th><?php endif; ?>
                            <th data-column="id">Id</th>
                            <th data-column="device">Device</th>
                            <th data-column="provider">Payment Method</th>
                            <th data-column="type">Type</th>
                            <th data-column="number">Phone Number</th>
                            <th data-column="transaction">Transaction ID</th>
                            <th data-column="amount">Amount</th>
                            <th data-column="balance">Balance</th>
                            <th data-column="status">Status</th>
                            <th data-column="date">Date</th>
                            <th class="sms-action-cell"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody id="sms-rows"></tbody>
                </table>
            </div>
            <div id="sms-empty" class="sms-empty" hidden><strong>No messages found</strong><p>Incoming payment messages will appear here.</p></div>
        </div>

        <footer class="sms-footer">
            <span id="sms-summary" aria-live="polite">Loading messages…</span>
            <label class="sms-per-page">Per page <select name="limit" aria-label="Messages per page"><option>10</option><option>25</option><option>50</option><option>100</option></select></label>
            <nav id="sms-pagination" aria-label="Message pages"></nav>
        </footer>
    </section>

    <dialog id="sms-details" class="sms-dialog sms-details" aria-labelledby="sms-details-title">
        <header><div><small>PAYMENT MESSAGE</small><h3 id="sms-details-title">Message details</h3></div><button type="button" class="sms-button icon-only" data-action="close-dialog" aria-label="Close details">×</button></header>
        <div class="sms-dialog-body" id="sms-details-body"></div><footer id="sms-details-actions"></footer>
    </dialog>

    <dialog id="sms-editor" class="sms-dialog" aria-labelledby="sms-editor-title">
        <form id="sms-editor-form">
            <header><h3 id="sms-editor-title">Add SMS data</h3><button type="button" class="sms-button icon-only" data-action="close-dialog" aria-label="Close editor">×</button></header>
            <div class="sms-dialog-body"><div class="sms-notice error" id="sms-editor-error" role="alert" hidden></div>
                <input name="itemid" type="hidden">
                <div class="sms-form-grid">
                    <label>Entry method<select name="entry_type" required><option value="automatic">Parse an SMS</option><option value="manual">Enter details manually</option></select></label>
                    <label>Payment method<select name="sender_key" required><option value="">Choose method</option><?php foreach ($smsProviders as $key=>$provider): ?><option value="<?= $smsEscape($key) ?>"><?= $smsEscape($provider['name']) ?></option><?php endforeach; ?></select></label>
                    <label>Device <small>(optional)</small><select name="device"><option value="">No device</option><?php foreach ($smsDevices as $device): ?><option value="<?= $smsEscape($device['device_id']) ?>"><?= $smsEscape($device['name'] ?: $device['device_id']) ?></option><?php endforeach; ?></select></label>
                    <label>Status<select name="status" required><?php foreach (array_slice($smsLabels,1) as $key=>$label): if ($key==='deleted') continue; ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?></select></label>
                </div>
                <fieldset id="sms-auto-fields"><label>Full SMS message<textarea name="message" rows="6" maxlength="16000" placeholder="Paste the complete payment SMS here."></textarea></label><small>The website extracts the transaction details from this message.</small></fieldset>
                <fieldset id="sms-manual-fields" hidden disabled><div class="sms-form-grid">
                    <label>Account type<select name="type"><option>Personal</option><option>Merchant</option><option>Agent</option></select></label>
                    <label>Amount <small id="sms-currency">BDT</small><input name="amount" type="number" min="0.00000001" step="any"></label>
                    <label>Sender number<input name="phone_number" type="text" inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX"></label>
                    <label>Transaction ID<input name="transaction_id" type="text" maxlength="100"></label>
                </div></fieldset>
            </div>
            <footer><button type="button" class="sms-button" data-action="close-dialog">Cancel</button><button type="submit" class="sms-button primary" id="sms-save">Save SMS</button></footer>
        </form>
    </dialog>

    <dialog id="sms-confirm" class="sms-dialog sms-confirm" aria-labelledby="sms-confirm-title"><form id="sms-confirm-form"><header><h3 id="sms-confirm-title">Confirm action</h3></header><div class="sms-dialog-body"><p id="sms-confirm-description"></p><div id="sms-confirm-error" class="sms-notice error" role="alert" hidden></div></div><footer><button type="button" class="sms-button" data-action="close-dialog">Cancel</button><button type="submit" class="sms-button primary" id="sms-confirm-submit">Confirm</button></footer></form></dialog>
</main>
