
const root = document.getElementById('sms-workspace');
const $el = selector => root.querySelector(selector);
const all = selector => [...root.querySelectorAll(selector)];
const labels = {all:'All', approved:'Approved', 'awaiting-review':'Awaiting review', used:'Used', error:'Error', deleted:'Recycle Bin'};
const canSelect = config.access.edit || config.access.delete;
const state = {status:'all', page:1, items:new Map(), selected:new Set(), revision:0, busy:false,
    filters:{method:'', device:'', start:'', end:''}, search:'', limit:10, confirmation:null};
const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const clean = value => value == null || value === '--' ? '' : String(value);
const display = value => escape(clean(value) || '—');
const editor = $el('#sms-editor-form');
const field = name => editor.elements.namedItem(name);
const copyIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>';
let searchTimer;
const actionMenu = document.createElement('div');
actionMenu.className = 'sms-row-action-menu';
actionMenu.setAttribute('popover', 'auto');
actionMenu.setAttribute('aria-label', 'SMS record actions');
root.append(actionMenu);

const toggleableColumns = [
    ['id', 'Id'],
    ['device', 'Device'],
    ['provider', 'Payment Method'],
    ['type', 'Type'],
    ['number', 'Phone Number'],
    ['transaction', 'Transaction ID'],
    ['amount', 'Amount'],
    ['balance', 'Balance'],
    ['status', 'Status'],
    ['date', 'Date']
];
const colStorageKey = 'pp_sms_hidden_cols_v1';
let hiddenCols = new Set();
try {
    const savedCols = JSON.parse(localStorage.getItem(colStorageKey) || '[]');
    if (Array.isArray(savedCols)) {
        const allowed = new Set(toggleableColumns.map(([key]) => key));
        hiddenCols = new Set(savedCols.filter(key => allowed.has(key)));
    }
} catch (_) {}

const columnsMenu = document.createElement('div');
columnsMenu.id = 'sms-columns-menu';
columnsMenu.className = 'sms-columns-menu';
columnsMenu.setAttribute('popover', 'auto');
columnsMenu.setAttribute('aria-label', 'Toggle columns');
columnsMenu.innerHTML = `<div class="sms-columns-head"><span class="sms-columns-title">Columns</span><button type="button" class="sms-columns-reset" data-action="reset-columns">Reset</button></div>` +
    `<div class="sms-columns-list">${toggleableColumns.map(([key, label]) => `<label class="sms-column-option"><input type="checkbox" data-col-toggle="${key}" ${hiddenCols.has(key) ? '' : 'checked'}><span>${label}</span></label>`).join('')}</div>`;
root.append(columnsMenu);

function syncColumnVisibility() {
    toggleableColumns.forEach(([key]) => {
        const isHidden = hiddenCols.has(key);
        root.classList.toggle(`sms-hide-${key}`, isHidden);
        const checkbox = columnsMenu.querySelector(`[data-col-toggle="${key}"]`);
        if (checkbox) checkbox.checked = !isHidden;
    });
    try { localStorage.setItem(colStorageKey, JSON.stringify([...hiddenCols])); } catch (_) {}
}
syncColumnVisibility();

function toggleColumnsMenu(button) {
    if (columnsMenu.matches(':popover-open')) {
        columnsMenu.hidePopover();
        return;
    }
    if (performance.now() - (columnsMenu._closedAt || 0) < 150) return;
    columnsMenu.showPopover();
    const rect = button.getBoundingClientRect();
    columnsMenu.style.left = Math.max(8, Math.min(rect.right - columnsMenu.offsetWidth, window.innerWidth - columnsMenu.offsetWidth - 8)) + 'px';
    columnsMenu.style.top = Math.max(8, rect.bottom + 8) + 'px';
}
columnsMenu.addEventListener('toggle', event => {
    if (event.newState === 'closed') columnsMenu._closedAt = performance.now();
    const btn = $el('[data-action="columns"]');
    if (btn) btn.setAttribute('aria-expanded', String(event.newState === 'open'));
});

function showRowActions(button) {
    const item = state.items.get(button.dataset.id);
    if (!item) return;
    if (actionMenu.matches(':popover-open')) actionMenu.hidePopover();
    const id = escape(item.id);
    const used = item.status === 'used'; // Used SMS settled a payment: view-only.
    actionMenu.innerHTML =
        (!used && config.access.edit ? `<button type="button" data-action="edit" data-id="${id}">Edit record</button>` : '') +
        (config.access.edit && ['awaiting-review','error'].includes(item.status) ? `<button type="button" data-action="approve" data-id="${id}">Approve</button>` : '') +
        `<button type="button" data-action="details" data-id="${id}">View message</button>` +
        (!used && config.access.delete ? `<button type="button" class="sms-action-delete" data-action="delete" data-id="${id}">Delete</button>` : '');
    actionMenu.showPopover();
    const rect = button.getBoundingClientRect();
    actionMenu.style.left = Math.max(8, Math.min(rect.right - actionMenu.offsetWidth, window.innerWidth - actionMenu.offsetWidth - 8)) + 'px';
    actionMenu.style.top = Math.max(8, rect.bottom + actionMenu.offsetHeight + 8 > window.innerHeight ? rect.top - actionMenu.offsetHeight - 6 : rect.bottom + 6) + 'px';
    actionMenu.querySelector('button')?.focus();
}
root.addEventListener('scroll', event => {
    if (!actionMenu.contains(event.target) && actionMenu.matches(':popover-open')) actionMenu.hidePopover();
    if (!columnsMenu.contains(event.target) && columnsMenu.matches(':popover-open')) columnsMenu.hidePopover();
}, true);

async function api(action, data = {}) {
    let response;
    try {
        response = await $.ajax({url:config.url, type:'POST', dataType:'json', timeout:25000,
            data:{...data, action, csrf_token:document.querySelector('input[name="csrf_token_default"]')?.value || ''}});
    } catch (_) { throw new Error('Could not reach the server. Please try again.'); }
    if (response.csrf_token) document.querySelectorAll('input[name="csrf_token"],input[name="csrf_token_default"]').forEach(input => { input.value = response.csrf_token; });
    if (response.status !== true && response.status !== 'true') throw new Error(response.message || 'The request could not be completed.');
    return response;
}

function notice(message, error = false, target = '#sms-notice') {
    const node = $el(target);
    node.textContent = message;
    node.hidden = !message;
    node.classList.toggle('error', error);
}

function badge(status) {
    const key = Object.hasOwn(labels,status) && status !== 'all' ? status : 'error';
    return `<span class="sms-status ${key}">${escape(labels[status] || 'Unknown')}</span>`;
}

const formatMoney = value => {
    const text = clean(value);
    if (!text) return '—';
    return escape(text.replace(/^([^\d-]*-?)(\d+)(.*)$/, (_, prefix, intPart, rest) => prefix + intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + rest));
};
const editIcon = '<svg class="sms-edit-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5.433 13.917l1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z"/></svg>';
const deleteIcon = '<svg class="sms-delete-icon" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd"/></svg>';

function copyButton(value, label) {
    return clean(value) ? `<button type="button" class="sms-copy" data-copy="${escape(value)}" aria-label="Copy ${label}" title="Copy ${label}">${copyIcon}</button>` : '';
}

function tagTone(type) {
    const t = String(type || '').trim().toLowerCase();
    if (t === 'bank') return 'is-bank';
    if (t === 'merchant') return 'is-merchant';
    return 'is-personal';
}

function displaySenderNumber(item) {
    const num = clean(item.mobileNumber);
    const t = String(item.type || '').trim().toLowerCase();
    if (!num || num === '--' || (t === 'bank' && /[*xX]/.test(num))) return 'N/A';
    return num;
}

function renderRows(items) {
    $el('#sms-rows').innerHTML = items.map(item => {
        const id = escape(item.id);
        return `<tr data-id="${id}">
            ${canSelect ? `<td class="sms-check"><input type="checkbox" data-select="${id}" ${item.status === 'used' ? 'disabled title="Used SMS records cannot be changed or deleted"' : ''} aria-label="Select transaction ${escape(item.transaction_id || item.id)}"></td>` : ''}
            <td data-column="id">${id}</td>
            <td data-column="device">${display(item.device || (item.source==='web'?'Web entry':'Unknown device'))}${['1','2'].includes(String(item.sim)) ? `<span class="sms-secondary-text">SIM ${escape(item.sim)}</span>` : ''}</td>
            <td data-column="provider"><span class="sms-field-tag ${tagTone(item.type)}">${display(item.payment_method || item.sender_key)}</span></td>
            <td data-column="type"><span class="sms-field-tag ${tagTone(item.type)}">${display(item.type)}</span></td>
            <td data-column="number">${escape(displaySenderNumber(item))}</td>
            <td data-column="transaction"><button type="button" class="sms-link" data-action="details" data-id="${id}">${display(item.transaction_id || 'View message')}</button>${copyButton(item.transaction_id,'transaction ID')}</td>
            <td data-column="amount"><span class="sms-money">${formatMoney(item.amount)}</span></td>
            <td data-column="balance"><span class="sms-money">${formatMoney(item.balance)}</span></td>
            <td data-column="status">${badge(item.status)}</td>
            <td data-column="date"><span class="sms-date">${display(item.created_date)}</span></td>
            <td class="sms-action-cell"><div class="sms-inline-actions">${item.status === 'deleted'
                ? `${config.access.edit ? `<button type="button" class="sms-link" data-action="restore" data-id="${id}">Restore</button>` : ''}${config.access.delete ? `<button type="button" class="sms-link sms-delete-link" data-action="permanent-delete" data-id="${id}">${deleteIcon}Delete Permanently</button>` : ''}`
                : item.status === 'used'
                ? `<button type="button" class="sms-link" data-action="details" data-id="${id}">View</button>`
                : `${config.access.edit ? `<button type="button" class="sms-link" data-action="edit" data-id="${id}">${editIcon}Edit</button>` : ''}${config.access.delete ? `<button type="button" class="sms-link sms-delete-link" data-action="delete" data-id="${id}">${deleteIcon}Delete</button>` : ''}${!config.access.edit && !config.access.delete ? `<button type="button" class="sms-link" data-action="details" data-id="${id}">View</button>` : ''}`}</div></td>
        </tr>`;
    }).join('');
    $el('#sms-empty').hidden = items.length > 0;
    const filtered = state.search || state.status !== 'all' || Object.values(state.filters).some(Boolean);
    $el('#sms-empty strong').textContent = filtered ? 'No matching messages' : 'No messages yet';
    $el('#sms-empty p').textContent = filtered ? 'Try another search or reset the filters.' : 'Incoming payment messages will appear here.';
    updateSelection();
}

function renderPagination(total) {
    const pages = Math.max(1,Math.ceil(total/state.limit));
    const numbers = [...new Set([1,pages,state.page-1,state.page,state.page+1])].filter(n=>n>=1&&n<=pages).sort((a,b)=>a-b);
    let html = `<button type="button" data-page="${state.page-1}" aria-label="Previous page" ${state.page===1?'disabled':''}>‹</button>`;
    let previous = 0;
    numbers.forEach(n => {
        if(previous && n>previous+1) html += '<span aria-hidden="true">…</span>';
        html += `<button type="button" data-page="${n}" ${n===state.page?'aria-current="page"':''}>${n}</button>`;
        previous=n;
    });
    html += `<button type="button" data-page="${state.page+1}" aria-label="Next page" ${state.page===pages?'disabled':''}>›</button>`;
    $el('#sms-pagination').innerHTML = html;
    $el('#sms-pagination').hidden = pages <= 1;
    const first = total ? (state.page-1)*state.limit+1 : 0;
    $el('#sms-summary').textContent = `${first.toLocaleString()}–${Math.min(state.page*state.limit,total).toLocaleString()} of ${total.toLocaleString()} messages`;
}

async function load(page = 1) {
    if (actionMenu.matches(':popover-open')) actionMenu.hidePopover();
    const revision = ++state.revision;
    state.page = page;
    state.selected.clear();
    updateSelection();
    notice('');
    $el('#sms-results').setAttribute('aria-busy','true');
    $el('[data-action=refresh]').disabled = true;
    renderFilters();
    try {
        const response = await api('sms-data-list', {page, tabType:state.status, search_input:state.search, show_limit:state.limit,
            filter_method:state.filters.method, filter_device:state.filters.device, filter_start:state.filters.start, filter_end:state.filters.end});
        if(revision !== state.revision || !root.isConnected) return;
        const items = Array.isArray(response.response) ? response.response : [];
        state.page = Number(response.page) || 1;
        state.items = new Map(items.map(item=>[String(item.id),item]));
        all('[data-count]').forEach(node=>{ node.textContent=Number(response.counts?.[node.dataset.count] || 0).toLocaleString(); });
        renderRows(items);
        renderPagination(Number(response.total_records) || 0);
    } catch(error) {
        if(revision !== state.revision || !root.isConnected) return;
        state.items.clear();
        renderRows([]);
        $el('#sms-empty').hidden=true;
        $el('#sms-pagination').replaceChildren();
        $el('#sms-summary').textContent='Messages could not be loaded';
        notice(error.message,true);
    } finally {
        if(revision===state.revision) {
            $el('#sms-results').setAttribute('aria-busy','false');
            $el('[data-action=refresh]').disabled=false;
        }
    }
}

function updateSelection() {
    all('[data-select]').forEach(input=>{input.checked=state.selected.has(input.dataset.select);input.closest('tr').classList.toggle('selected',input.checked);});
    const selectAll = $el('#sms-select-all');
    const selectable = [...state.items.values()].filter(item=>item.status!=='used').length;
    if(selectAll){selectAll.checked=selectable>0&&state.selected.size===selectable;selectAll.indeterminate=state.selected.size>0&&!selectAll.checked;}
    $el('#sms-selection').hidden=!state.selected.size;
    $el('#sms-selected-count').textContent=`${state.selected.size} selected`;
}

function renderFilters() {
    all('[data-status]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.status===state.status)));
    const form = $el('#sms-filters');
    const chips = Object.entries(state.filters).filter(([,value])=>value).map(([key,value])=>{
        const input = form.elements.namedItem(key);
        const label = input.tagName==='SELECT' ? input.selectedOptions[0]?.textContent || value : value;
        return `<button type="button" data-remove-filter="${key}" aria-label="Remove ${key} filter">${escape(label)} ×</button>`;
    });
    $el('#sms-chips').innerHTML=chips.join('');
    $el('#sms-chips').hidden=!chips.length;
    const filterBadge = $el('#sms-filter-count');
    filterBadge.textContent = String(chips.length);
    filterBadge.classList.toggle('has-active', chips.length > 0);
    filterBadge.hidden = chips.length === 0;
}

function openDialog(id) { const dialog=$el(id); if(!dialog.open) dialog.showModal(); }
function closeDialog(dialog) { if(state.busy) return; dialog.close(); }

function details(id) {
    const item=state.items.get(String(id));
    if(!item) return;
    const senderDisplay = displaySenderNumber(item);
    const fields = {'Transaction ID':item.transaction_id, 'Sender number':senderDisplay,
        'Account type':item.type,'Device':item.device || 'No device', 'SIM':['1','2'].includes(String(item.sim))?`SIM ${item.sim}`:'Not recorded',
        'Source':item.source==='app'?'Companion app':'Web portal', 'Entry method':item.entry_type==='manual'?'Manual':'Parsed SMS',
        'Received':item.created_date, 'Updated':item.updated_date};
    $el('#sms-details-title').textContent=item.payment_method || 'Message details';
    $el('#sms-details-body').innerHTML=`<div class="sms-detail-hero"><div><small>Amount</small><strong>${formatMoney(item.amount)}</strong><small>Balance ${formatMoney(item.balance)}</small></div>${badge(item.status)}</div>
        ${clean(item.reason)?`<div class="sms-notice error"><strong>Review note:</strong> ${escape(item.reason)}</div>`:''}
        <dl class="sms-detail-grid">${Object.entries(fields).map(([label,value])=>`<div><dt>${label}</dt><dd>${display(value)}${['Transaction ID','Sender number'].includes(label)?copyButton(value,label):''}</dd></div>`).join('')}</dl>
        <div class="sms-message-heading">Full message ${copyButton(item.message,'message')}</div><div class="sms-message">${escape(clean(item.message) || 'No SMS message is stored for this entry.')}</div>`;
    $el('#sms-details-actions').innerHTML = item.status === 'deleted'
        ? `${config.access.delete?`<button type="button" class="sms-button" data-action="permanent-delete" data-id="${escape(id)}">Delete Permanently</button>`:''}${config.access.edit?`<button type="button" class="sms-button primary" data-action="restore" data-id="${escape(id)}">Restore</button>`:''}`
        : item.status === 'used' ? ''
        : `${config.access.delete?`<button type="button" class="sms-button" data-action="delete" data-id="${escape(id)}">Delete</button>`:''}
        ${config.access.edit&&['awaiting-review','error'].includes(item.status)?`<button type="button" class="sms-button" data-action="approve" data-id="${escape(id)}">Approve</button>`:''}
        ${config.access.edit?`<button type="button" class="sms-button primary" data-action="edit" data-id="${escape(id)}">Edit record</button>`:''}`;
    openDialog('#sms-details');
}

function entryMode() {
    const automatic=field('entry_type').value==='automatic';
    $el('#sms-auto-fields').hidden=!automatic;
    $el('#sms-auto-fields').disabled=!automatic;
    field('message').required=automatic;
    $el('#sms-manual-fields').hidden=automatic;
    $el('#sms-manual-fields').disabled=automatic;
    ['type','amount','phone_number','transaction_id'].forEach(name=>{field(name).required=!automatic;});
    $el('#sms-currency').textContent=config.providers[field('sender_key').value]?.currency || '';
}

function addOptionIfMissing(select,value,label) {
    if(value && ![...select.options].some(option=>option.value===value)) select.add(new Option(label || value,value));
    select.value=value;
}

async function edit(id) {
    if(state.busy || !config.access.edit) return;
    state.busy=true;
    try {
        const item=await api('sms-data-info-byID',{ItemID:id});
        editor.reset();
        field('itemid').value=id;
        field('entry_type').value=item.entry_type;
        field('entry_type').disabled=true; // Existing entry mode is intentionally immutable.
        addOptionIfMissing(field('device'),clean(item.device_id),state.items.get(String(id))?.device || 'Previous device');
        addOptionIfMissing(field('sender_key'),clean(item.sender_key));
        field('status').value=item.istatus;
        field('message').value=clean(item.message);
        field('type').value=item.type;
        field('amount').value=item.amount;
        field('phone_number').value=clean(item.number);
        field('transaction_id').value=clean(item.trx_id);
        notice('',false,'#sms-editor-error');
        $el('#sms-editor-title').textContent='Edit SMS data';
        entryMode();
        $el('#sms-details').close();
        openDialog('#sms-editor');
    } catch(error) { notice(error.message,true); }
    finally {state.busy=false;}
}

function confirmAction(ids, action) {
    if(state.busy || !ids.length) return;
    state.confirmation={ids,action};
    const permanent=action==='permanent_delete';
    const trashing=action==='deleted';
    $el('#sms-confirm-title').textContent=permanent?'Delete permanently?':trashing?'Move to Recycle Bin?':`Mark ${labels[action]}?`;
    $el('#sms-confirm-description').textContent=permanent
        ? `Permanently delete ${ids.length} selected SMS record(s)? This cannot be undone.`
        : trashing
        ? `Move ${ids.length} selected SMS record(s) to Recycle Bin? You can restore them anytime.`
        : `Change ${ids.length} selected SMS record(s) to ${labels[action]}? This updates their availability for payment matching.`;
    notice('',false,'#sms-confirm-error');
    $el('#sms-confirm-submit').textContent=permanent?'Delete permanently':trashing?'Move to Bin':'Confirm change';
    $el('#sms-confirm-submit').classList.toggle('danger',permanent || trashing);
    openDialog('#sms-confirm');
}

async function copy(value,button) {
    try {
        if(navigator.clipboard?.writeText) await navigator.clipboard.writeText(value);
        else {
            const input=document.createElement('textarea');input.value=value;input.style.position='fixed';input.style.opacity='0';
            (button.closest('dialog') || root).append(input);input.select();
            const copied=document.execCommand('copy');input.remove();if(!copied) throw new Error();
        }
        const original=button.innerHTML;button.textContent='✓';button.disabled=true;
        setTimeout(()=>{button.innerHTML=original;button.disabled=false;},1200);
    } catch(_) {button.title='Copy unavailable. Select and copy the text manually.';}
}

root.addEventListener('click',event=>{
    const button=event.target.closest('button');
    if(button) {
        if(button.disabled || state.busy) return;
        if (actionMenu.contains(button)) actionMenu.hidePopover();
        if(button.dataset.copy!==undefined){copy(button.dataset.copy,button);return;}
        if(button.dataset.status){state.status=button.dataset.status;load(1);return;}
        if(button.dataset.page){load(Number(button.dataset.page));return;}
        if(button.dataset.removeFilter){const key=button.dataset.removeFilter;state.filters[key]='';$el('#sms-filters').elements.namedItem(key).value='';load(1);return;}
        if(button.dataset.days){
            // Date presets use the portal's timezone, not the computer's local timezone.
            let today;try{today=new Intl.DateTimeFormat('en-CA',{timeZone:config.timezone,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}catch(_){today=new Date().toISOString().slice(0,10);}
            const end=new Date(today+'T12:00:00Z'),start=new Date(end);start.setUTCDate(start.getUTCDate()-Number(button.dataset.days)+1);
            $el('#sms-filters').elements.start.value=start.toISOString().slice(0,10);$el('#sms-filters').elements.end.value=end.toISOString().slice(0,10);return;
        }
        const id=button.dataset.id;
        switch(button.dataset.action){
            case 'columns':toggleColumnsMenu(button);break;
            case 'reset-columns':hiddenCols.clear();syncColumnVisibility();break;
            case 'row-actions':showRowActions(button);break;
            case 'create': if(!config.access.create)return;editor.reset();field('itemid').value='';field('entry_type').disabled=false;entryMode();notice('',false,'#sms-editor-error');$el('#sms-editor-title').textContent='Add SMS data';openDialog('#sms-editor');break;
            case 'details':details(id);break;
            case 'edit':edit(id);break;
            case 'delete':if(config.access.delete)confirmAction([id],'deleted');break;
            case 'permanent-delete':if(config.access.delete)confirmAction([id],'permanent_delete');break;
            case 'restore':if(config.access.edit)confirmAction([id],'approved');break;
            case 'approve':if(config.access.edit)confirmAction([id],'approved');break;
            case 'bulk':confirmAction([...state.selected],$el('#sms-bulk-status').value);break;
            case 'close-dialog':closeDialog(button.closest('dialog'));break;
            case 'refresh':load(state.page);break;
            case 'clear-selection':state.selected.clear();updateSelection();break;
            case 'reset':$el('#sms-filters').reset();state.filters={method:'',device:'',start:'',end:''};state.search='';state.status='all';$el('[name=search]').value='';clearTimeout(searchTimer);load(1);break;
        }
        return;
    }
    if(event.target.closest('input,select,textarea,a,label')) return;
    const row=event.target.closest('tr[data-id]');if(row)details(row.dataset.id);
});

root.addEventListener('change',event=>{
    const input=event.target;
    if(input.dataset.colToggle){input.checked?hiddenCols.delete(input.dataset.colToggle):hiddenCols.add(input.dataset.colToggle);syncColumnVisibility();return;}
    if(input.dataset.select){input.checked?state.selected.add(input.dataset.select):state.selected.delete(input.dataset.select);updateSelection();}
    if(input.id==='sms-select-all'){state.selected=input.checked?new Set([...state.items.values()].filter(item=>item.status!=='used').map(item=>String(item.id))):new Set();updateSelection();}
    if(input.name==='limit'){state.limit=Number(input.value);load(1);}
    if(input.closest('#sms-editor-form') && ['entry_type','sender_key'].includes(input.name)) entryMode();
});

$el('[name=search]').addEventListener('input',()=>{clearTimeout(searchTimer);searchTimer=setTimeout(()=>{if(root.isConnected){state.search=$el('[name=search]').value.trim();load(1);}},400);});
$el('#sms-search-form').addEventListener('submit',event=>{event.preventDefault();clearTimeout(searchTimer);state.search=$el('[name=search]').value.trim();load(1);});
$el('#sms-filters').addEventListener('submit',event=>{
    event.preventDefault();const form=event.currentTarget;
    if(form.elements.start.value&&form.elements.end.value&&form.elements.start.value>form.elements.end.value){notice('From date must be before Until date.',true);return;}
    state.filters=Object.fromEntries(new FormData(form));load(1);
});

editor.addEventListener('submit',async event=>{
    event.preventDefault();if(state.busy || !editor.reportValidity())return;
    const editing=!!field('itemid').value;if(!config.access[editing?'edit':'create'])return;
    const data=Object.fromEntries(new FormData(editor));data.entry_type=field('entry_type').value;
    const button=$el('#sms-save');state.busy=true;button.disabled=true;button.textContent='Saving…';
    notice('',false,'#sms-editor-error');
    try {
        await api(editing?'sms-data-edit':'sms-data-create',data);
        $el('#sms-editor').close();await load(editing?state.page:1);notice(editing?'SMS data updated.':'SMS data added.');
    } catch(error){notice(error.message,true,'#sms-editor-error');}
    finally{state.busy=false;button.disabled=false;button.textContent='Save SMS';}
});

$el('#sms-confirm-form').addEventListener('submit',async event=>{
    event.preventDefault();if(state.busy||!state.confirmation)return;
    state.busy=true;$el('#sms-confirm-submit').disabled=true;
    try {
        const {ids,action}=state.confirmation;
        await api('sms-data-bulk-action',{selected_ids:JSON.stringify(ids),actionID:action});
        $el('#sms-confirm').close();$el('#sms-details').close();state.confirmation=null;
        await load(state.page);notice('Selected SMS data updated.');
    } catch(error){notice(error.message,true,'#sms-confirm-error');}
    finally{state.busy=false;$el('#sms-confirm-submit').disabled=false;}
});
all('dialog').forEach(dialog=>dialog.addEventListener('cancel',event=>{if(state.busy)event.preventDefault();}));
load(1);
