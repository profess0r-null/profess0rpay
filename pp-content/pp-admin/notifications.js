(() => {
    const config = window.ppNotifications;
    const drawer = document.getElementById('notification-center');
    const bell = document.getElementById('nc-bell-trigger') || document.querySelector('[aria-label="Show notifications"]');
    const list = document.getElementById('notification-list');
    const listView = document.getElementById('nc-list-view');
    const detailView = document.getElementById('nc-detail-view');
    const menu = document.getElementById('nc-menu');
    const menuToggle = document.getElementById('nc-menu-toggle');
    if (!drawer || !config || !list) return;

    const PAGE_SIZE = 20;
    let filter = 'all', search = '', page = 1, rows = [], total = 0, hasMore = false;
    let busy = false, again = false, delay = 15000, timer, lastMaintenance = 0, loadedOnce = false;

    /* ---------- helpers ---------- */
    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined && text !== null) n.textContent = text;
        return n;
    };
    const SVG = 'http://www.w3.org/2000/svg';
    const icon = (shapes) => {
        const svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        shapes.forEach(([tag, attrs]) => {
            const s = document.createElementNS(SVG, tag);
            Object.entries(attrs).forEach(([k, v]) => s.setAttribute(k, v));
            svg.append(s);
        });
        return svg;
    };
    const ICONS = {
        payment_init: [['rect', { x: 2.5, y: 5.5, width: 19, height: 13, rx: 2 }], ['path', { d: 'M2.5 10h19M6.5 14.5h3.5' }]],
        payment_ok: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M8.5 12.5l2.5 2.5 4.5-5' }]],
        payment_pending: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M12 7.5v4.5l3 2' }]],
        payment_fail: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M15 9l-6 6M9 9l6 6' }]],
        payment_refund: [['path', { d: 'M3 12a9 9 0 1 0 3-6.7L3 8' }], ['path', { d: 'M3 3v5h5' }]],
        device_offline: [['rect', { x: 6.5, y: 2.5, width: 11, height: 19, rx: 2 }], ['path', { d: 'M12 8.5v4M12 16h.01' }]],
        device_online: [['rect', { x: 6.5, y: 2.5, width: 11, height: 19, rx: 2 }], ['path', { d: 'M9.5 12l1.8 1.8 3.4-3.6' }]],
        security: [['path', { d: 'M12 3l7.5 3v5.5c0 4.6-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.9-7.5-9.5V6z' }], ['path', { d: 'M12 9v3.5M12 15.5h.01' }]],
        security_ok: [['path', { d: 'M12 3l7.5 3v5.5c0 4.6-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.9-7.5-9.5V6z' }], ['path', { d: 'M9.5 12l2 2 3.5-4' }]],
        update: [['path', { d: 'M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9z' }], ['path', { d: 'M18.5 16.5l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z' }]],
        webhook: [['path', { d: 'M13 2L4.5 13h6.5L10 22l9.5-11H13z' }]],
        system: [['path', { d: 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9' }], ['path', { d: 'M13.7 21a2 2 0 0 1-3.4 0' }]],
        empty: [['path', { d: 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9' }], ['path', { d: 'M13.7 21a2 2 0 0 1-3.4 0' }]]
    };

    function visualOf(n) {
        const title = String(n.title || '').toLowerCase();
        const msg = String(n.message || '').toLowerCase();
        const type = String(n.type || 'info').toLowerCase();
        const cat = String(n.category || 'system').toLowerCase();

        if (/webhook|ipn/.test(title)) {
            return { icon: 'webhook', tone: type === 'error' || /fail|error/.test(title) ? 'red' : 'teal', label: 'Webhook' };
        }
        if (/update|release|version|announcement|upcoming/.test(title)) {
            return { icon: 'update', tone: 'purple', label: 'Product update' };
        }
        if (cat === 'security' || /security|login|sign in|signed in|password|2fa|auth/.test(title + ' ' + msg)) {
            const bad = type === 'error' || type === 'warning' || /fail|block|suspicious|alert|unusual/.test(title);
            return { icon: bad ? 'security' : 'security_ok', tone: type === 'error' ? 'red' : 'indigo', label: 'Security' };
        }
        if (cat === 'devices' || /device/.test(title)) {
            const off = type === 'warning' || type === 'error' || /offline|disconnect|inactive/.test(title + ' ' + msg);
            return { icon: off ? 'device_offline' : 'device_online', tone: off ? 'orange' : 'teal', label: 'Devices' };
        }
        if (cat === 'payments' || /payment|order|refund|invoice/.test(title)) {
            if (/refund/.test(title)) return { icon: 'payment_refund', tone: 'purple', label: 'Refund' };
            if (/fail|cancel|reject|declin/.test(title) || type === 'error') return { icon: 'payment_fail', tone: 'red', label: 'Payments' };
            if (/pending|review/.test(title) || type === 'warning') return { icon: 'payment_pending', tone: 'amber', label: 'Pending review' };
            if (/complet|receiv|approv|paid|success/.test(title) || type === 'success') return { icon: 'payment_ok', tone: 'green', label: 'Payment received' };
            return { icon: 'payment_init', tone: 'blue', label: 'Payments' };
        }
        const toneMap = { success: 'green', warning: 'amber', error: 'red', info: 'blue' };
        return { icon: 'system', tone: toneMap[type] || 'blue', label: 'System' };
    }

    function cleanMessage(raw) {
        const text = String(raw || '').trim();
        if (!text.includes('|') || text.includes('\n')) return text;
        return text.split('|').map(p => p.trim()).filter(p => p && p !== '--' && p !== 'N/A').join(' · ');
    }

    // "100 BDT · New Order · REF"  ->  { amount, label, ref }
    function parsePayment(n) {
        if (n.category !== 'payments') return null;
        const m = cleanMessage(n.message).match(/^([\d.,]+\s*[A-Z]{3})\s*·\s*(.+?)\s*·\s*([A-Za-z0-9_-]{6,})$/);
        return m ? { amount: m[1], label: m[2], ref: m[3] } : null;
    }

    function shortRef(ref) {
        return ref.length > 14 ? ref.slice(0, 8) + '…' + ref.slice(-4) : ref;
    }

    function timeAgo(date) {
        const s = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (!Number.isFinite(s)) return '';
        if (s < 60) return 'Just now';
        if (s < 3600) return Math.floor(s / 60) + 'm';
        if (s < 86400) return Math.floor(s / 3600) + 'h';
        if (s < 604800) return Math.floor(s / 86400) + 'd';
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    }

    function groupOf(date) {
        const now = new Date();
        const start = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
        const t = date.getTime();
        if (t >= start) return 'Today';
        if (t >= start - 86400000) return 'Yesterday';
        if (t >= start - 6 * 86400000) return 'This week';
        return date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
    }

    function fullDate(date) {
        return date.toLocaleString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function showError(msg) {
        const box = document.getElementById('nc-error');
        if (!box) return;
        box.textContent = msg || '';
        box.hidden = !msg;
    }

    async function request(action, data = {}, write = false) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 12000);
        try {
            const options = { credentials: 'same-origin', signal: controller.signal, headers: { Accept: 'application/json' } };
            let url = config.url;
            if (write) {
                options.method = 'POST';
                options.body = new URLSearchParams({ nc_action: action, notification_token: config.token, ...data });
            } else {
                url += '?' + new URLSearchParams({ action, ...data });
            }
            const r = await fetch(url, options);
            const result = await r.json();
            if (!r.ok || !result.status) throw Error(result.message || 'Something went wrong.');
            return result;
        } finally {
            clearTimeout(timeout);
        }
    }

    async function mutate(action, id) {
        try {
            await request(action, { id: id || 'all' }, true);
            showError('');
            page = 1;
            await refresh(true);
        } catch (e) {
            showError(e.message);
        }
    }

    function updateCounts(count) {
        const badge = document.getElementById('notification-badge');
        if (badge) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.classList.toggle('d-none', !count);
        }
        const pill = document.getElementById('nc-count-pill');
        if (pill) {
            pill.textContent = count > 99 ? '99+' : String(count || 0);
            pill.hidden = !count;
        }
        const readAll = document.getElementById('nc-read-all');
        if (readAll) readAll.disabled = !count;
    }

    function updateDeviceStatus(s) {
        const statusPill = document.getElementById('status-pill-badge');
        const statusText = document.getElementById('status-pill-text');
        const dot = document.getElementById('status-dot-pulse');
        if (!s || !statusPill || !statusText || !dot) return;
        statusPill.className = 'status-pill-btn ' + (s.devices_offline ? 'status-warning' : 'status-operational');
        dot.className = 'status-dot-pulse ' + (s.devices_offline ? 'dot-orange' : 'dot-green');
        statusText.textContent = s.devices_offline
            ? s.devices_offline + ' Device' + (s.devices_offline > 1 ? 's' : '') + ' inactive'
            : s.devices_total ? s.devices_online + ' Device' + (s.devices_online > 1 ? 's' : '') + ' active' : 'No devices connected';
        statusPill.title = 'Based on device activity in the last hour.';
    }

    /* ---------- list ---------- */
    function skeleton() {
        list.replaceChildren();
        for (let i = 0; i < 6; i++) {
            const s = el('div', 'nc-skel');
            const a = el('i', 'a');
            const body = el('div');
            body.append(el('i', 'l1'), el('i', 'l2'));
            s.append(a, body);
            list.append(s);
        }
    }

    function avatar(n) {
        const v = visualOf(n);
        const a = el('span', 'nc-avatar tone-' + v.tone);
        a.append(icon(ICONS[v.icon] || ICONS.system));
        return a;
    }

    function messageNode(n) {
        const msg = el('div', 'nc-message');
        const pay = parsePayment(n);
        if (pay) {
            msg.append(el('strong', '', pay.amount), document.createTextNode(` · ${pay.label} · ${shortRef(pay.ref)}`));
        } else {
            msg.textContent = cleanMessage(n.message);
        }
        return msg;
    }

    function render() {
        list.replaceChildren();
        if (!rows.length) {
            const empty = el('div', 'nc-empty');
            const ico = el('div', 'nc-empty-ico');
            ico.append(icon(ICONS.empty));
            empty.append(
                ico,
                el('strong', '', search ? 'No results' : filter === 'unread' ? 'You’re all caught up' : 'No notifications yet'),
                el('span', '', search ? `Nothing matches “${search}”.` : filter === 'unread' ? 'New alerts will show up here.' : 'Payments, device alerts and product updates will appear here.')
            );
            list.append(empty);
            return;
        }

        let lastGroup = '';
        rows.forEach(n => {
            const date = new Date(n.created_iso);
            const valid = !Number.isNaN(date.getTime());
            const group = valid ? groupOf(date) : '';
            if (group && group !== lastGroup) {
                list.append(el('div', 'nc-group', group));
                lastGroup = group;
            }

            const unread = Number(n.is_read) === 0;
            const item = el('article', 'nc-item' + (unread ? ' unread' : ''));
            item.dataset.type = n.type || 'info';
            item.tabIndex = 0;
            item.setAttribute('role', 'button');

            const body = el('div', 'nc-body');
            const row = el('div', 'nc-row');
            const time = el('time', 'nc-time', valid ? timeAgo(date) : '');
            if (valid) time.title = fullDate(date);
            row.append(el('div', 'nc-title', n.title), time);
            body.append(row, messageNode(n));

            item.append(avatar(n), body);
            if (unread) {
                const dot = el('span', 'nc-unread-dot');
                dot.setAttribute('aria-label', 'Unread');
                item.append(dot);
            }
            item.onclick = () => openDetail(n);
            item.onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDetail(n); } };
            list.append(item);
        });

        if (hasMore) {
            const more = el('button', 'nc-more', 'Load older notifications');
            more.type = 'button';
            more.onclick = async () => {
                more.disabled = true;
                more.textContent = 'Loading…';
                await loadMore();
            };
            list.append(more);
        } else if (rows.length > 8) {
            list.append(el('div', 'nc-end', 'That’s everything'));
        }
    }

    async function loadMore() {
        try {
            const data = await request('history', { filter, notification_page: page + 1, search });
            page += 1;
            rows = rows.concat(data.data || []);
            hasMore = !!data.has_more;
            total = data.total || total;
            render();
        } catch (e) {
            showError('Couldn’t load more. Please try again.');
            render();
        }
    }

    async function refresh(force = false) {
        clearTimeout(timer);
        if (busy) { again = true; return; }
        busy = true;
        try {
            const keepScrolled = drawer.open && page > 1 && !force;
            const data = await request('history', { filter, notification_page: 1, search });
            updateCounts(data.count || 0);
            updateDeviceStatus(data.system_status);

            if (!keepScrolled) {
                page = 1;
                rows = data.data || [];
                hasMore = !!data.has_more;
                total = data.total || 0;
                if (drawer.open || !loadedOnce) render();
                loadedOnce = true;
            }
            showError('');
            delay = 15000;

            if (config.maintenance && Date.now() - lastMaintenance > 300000) {
                lastMaintenance = Date.now();
                request('maintenance', {}, true).catch(() => {});
            }
        } catch (e) {
            if (drawer.open) showError(navigator.onLine ? 'Couldn’t refresh notifications.' : 'You’re offline. We’ll retry when you’re back.');
            delay = Math.min(delay * 2, 120000);
        } finally {
            busy = false;
            if (again) { again = false; refresh(); }
            else if (!document.hidden) timer = setTimeout(refresh, delay);
        }
    }

    /* ---------- detail ---------- */
    function appendLinkified(node, text) {
        const str = String(text || '');
        const re = /https?:\/\/[^\s<>"']+/gi;
        let last = 0, m;
        while ((m = re.exec(str)) !== null) {
            if (m.index > last) node.append(document.createTextNode(str.slice(last, m.index)));
            const a = el('a', '', m[0]);
            a.href = m[0];
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            node.append(a);
            last = m.index + m[0].length;
        }
        if (last < str.length) node.append(document.createTextNode(str.slice(last)));
    }

    function richText(text) {
        const wrap = el('div', 'nc-detail-text');
        let ul = null;
        String(text || '').replace(/\r\n/g, '\n').split('\n').forEach(line => {
            const t = line.trim();
            if (!t) { ul = null; return; }
            if (/^[-•*]\s+/.test(t)) {
                if (!ul) { ul = el('ul'); wrap.append(ul); }
                const li = el('li');
                appendLinkified(li, t.replace(/^[-•*]\s+/, ''));
                ul.append(li);
            } else {
                ul = null;
                const p = el('p');
                appendLinkified(p, t);
                wrap.append(p);
            }
        });
        return wrap;
    }

    function facts(pairs) {
        const dl = el('dl', 'nc-facts');
        pairs.forEach(([k, v, mono]) => {
            const row = el('div');
            row.append(el('dt', '', k), el('dd', mono ? 'mono' : '', v));
            dl.append(row);
        });
        return dl;
    }

    function actionLabel(target) {
        if (/^https?:\/\//i.test(target)) return 'Open link';
        if (target.startsWith('transaction')) return 'View transactions';
        if (target.startsWith('devices')) return 'Go to devices';
        if (target.startsWith('system-settings/update')) return 'Go to updates';
        if (target.startsWith('activities')) return 'View activity';
        return 'Open';
    }

    function showList() {
        detailView.hidden = true;
        listView.hidden = false;
    }

    function openDetail(n) {
        closeMenu();
        if (Number(n.is_read) === 0) {
            n.is_read = 1;
            request('mark_read', { id: n.id }, true).then(() => refresh(true)).catch(() => {});
        }
        const content = document.getElementById('nc-detail-content');
        const foot = document.getElementById('nc-detail-foot');
        content.replaceChildren();
        foot.replaceChildren();

        const date = new Date(n.created_iso);
        const v = visualOf(n);

        const kindRow = el('div', 'nc-detail-kind');
        kindRow.append(avatar(n), el('span', '', v.label));
        content.append(kindRow, el('h2', '', n.title || 'Notification'));
        if (!Number.isNaN(date.getTime())) {
            const t = el('time', '', fullDate(date));
            t.dateTime = date.toISOString();
            content.append(t);
        }

        const pay = parsePayment(n);
        if (pay) {
            content.append(facts([
                ['Amount', pay.amount],
                ['Type', pay.label],
                ['Reference', pay.ref, true]
            ]));
        } else {
            content.append(richText(cleanMessage(n.message)));
        }

        const dismiss = el('button', 'nc-btn nc-btn-text', 'Dismiss');
        dismiss.type = 'button';
        dismiss.onclick = () => { showList(); mutate('dismiss', n.id); };
        foot.append(dismiss);

        if (n.target) {
            const ext = /^https?:\/\//i.test(n.target);
            const go = el('button', 'nc-btn nc-btn-primary', actionLabel(n.target));
            go.type = 'button';
            go.onclick = () => {
                drawer.close();
                if (ext) window.open(n.target, '_blank', 'noopener,noreferrer');
                else load_content(n.title, config.base + '/' + n.target, '');
            };
            foot.append(go);
        } else {
            const close = el('button', 'nc-btn', 'Done');
            close.type = 'button';
            close.onclick = showList;
            foot.append(close);
        }

        listView.hidden = true;
        detailView.hidden = false;
        content.scrollTop = 0;
        document.getElementById('nc-detail-back')?.focus({ preventScroll: true });
    }

    /* ---------- menu ---------- */
    function closeMenu() {
        if (!menu) return;
        menu.hidden = true;
        menuToggle?.setAttribute('aria-expanded', 'false');
        const clear = document.getElementById('nc-clear-all');
        if (clear) { clear.dataset.confirm = ''; clear.lastChild.textContent = ' Clear all notifications'; }
    }
    menuToggle?.addEventListener('click', e => {
        e.stopPropagation();
        const open = menu.hidden;
        closeMenu();
        if (open) { menu.hidden = false; menuToggle.setAttribute('aria-expanded', 'true'); }
    });
    drawer.addEventListener('click', e => {
        if (menu && !menu.hidden && !menu.contains(e.target) && e.target !== menuToggle) closeMenu();
    });
    document.getElementById('nc-restore-all')?.addEventListener('click', () => { closeMenu(); mutate('restore_all'); });
    document.getElementById('nc-clear-all')?.addEventListener('click', e => {
        const btn = e.currentTarget;
        if (btn.dataset.confirm !== '1') {
            btn.dataset.confirm = '1';
            btn.lastChild.textContent = ' Click again to confirm';
            return;
        }
        closeMenu();
        mutate('clear_all');
    });

    /* ---------- wiring ---------- */
    bell?.addEventListener('click', e => {
        e.preventDefault();
        showList();
        closeMenu();
        if (!drawer.open) { drawer.classList.remove('is-closing'); drawer.showModal(); }
        if (!rows.length) skeleton();
        refresh(true);
    });

    let closingTimer = null;
    function closeDrawer() {
        if (!drawer.open || drawer.classList.contains('is-closing')) return;
        drawer.classList.add('is-closing');
        const finish = () => {
            if (closingTimer) { clearTimeout(closingTimer); closingTimer = null; }
            drawer.classList.remove('is-closing');
            if (drawer.open) drawer.close();
        };
        drawer.addEventListener('animationend', function onEnd(e) {
            if (e.target !== drawer) return;
            drawer.removeEventListener('animationend', onEnd);
            finish();
        });
        closingTimer = setTimeout(finish, 240);
    }

    drawer.addEventListener('click', e => { if (e.target === drawer) closeDrawer(); });
    drawer.addEventListener('cancel', e => { e.preventDefault(); closeDrawer(); });
    drawer.addEventListener('close', () => { drawer.classList.remove('is-closing'); closeMenu(); showList(); });
    drawer.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !detailView.hidden) { e.preventDefault(); showList(); }
    });

    document.getElementById('nc-close-drawer')?.addEventListener('click', closeDrawer);
    document.getElementById('nc-close-detail')?.addEventListener('click', closeDrawer);
    document.getElementById('nc-detail-back')?.addEventListener('click', showList);
    document.getElementById('nc-read-all')?.addEventListener('click', () => mutate('mark_read'));

    document.querySelectorAll('[data-nc-tab]').forEach(b => {
        b.addEventListener('click', () => {
            document.querySelectorAll('[data-nc-tab]').forEach(x => x.setAttribute('aria-selected', String(x === b)));
            filter = b.dataset.ncTab === 'unread' ? 'unread' : 'all';
            page = 1;
            skeleton();
            refresh(true);
        });
    });

    const searchToggle = document.getElementById('nc-search-toggle');
    const searchWrap = document.getElementById('nc-search-wrap');
    const searchInput = document.getElementById('nc-search');
    if (searchToggle && searchWrap && searchInput) {
        searchToggle.addEventListener('click', () => {
            const opening = searchWrap.hidden;
            searchWrap.hidden = !opening;
            searchToggle.setAttribute('aria-expanded', String(opening));
            if (opening) searchInput.focus();
            else if (search) { searchInput.value = ''; search = ''; page = 1; refresh(true); }
        });
        let debounce;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounce);
            debounce = setTimeout(() => { search = searchInput.value.trim(); page = 1; refresh(true); }, 250);
        });
    }

    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });

    window.ppOpenNotificationDetail = function (n) {
        if (!n || !drawer) return;
        if (!drawer.open) {
            try { drawer.showModal(); } catch (_) { drawer.setAttribute('open', ''); }
        }
        openDetail(n);
    };

    refresh();
})();
