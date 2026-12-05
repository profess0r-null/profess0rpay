(() => {
    const script = document.currentScript;
    if (!script?.dataset.endpoint || !script.dataset.token) return;

    const endpoint = new URL(script.dataset.endpoint, location.href);
    if (endpoint.origin !== location.origin) return;
    const base = new URL('./', endpoint).pathname;
    const knownTypes = new Set(['ReferenceError', 'TypeError', 'SyntaxError', 'RangeError', 'URIError']);
    let sent = 0;

    function sourceName(value) {
        if (!value) return 'Inline script';
        let source;
        try {
            source = new URL(value);
        } catch (_) {
            return 'Inline script';
        }
        if (source.origin !== location.origin) return '';
        if (source.pathname === location.pathname) return 'Inline script';
        const asset = source.pathname.slice(base.length);
        return source.pathname.startsWith(base) && /^(?:assets\/js|pp-content\/pp-admin)\/(?:[a-z0-9_-]+\/)*[a-z0-9._-]+\.js$/i.test(asset)
            ? asset : '';
    }

    function send(kind, name, source, line, column) {
        const validCoordinate = value => Number.isInteger(value) && value >= 0 && value <= 1000000;
        if (!source || !validCoordinate(line) || !validCoordinate(column) || sent >= 6) return;
        sent++;
        const type = knownTypes.has(name) ? name : 'Error';
        fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({page: script.dataset.page, token: script.dataset.token, kind, type, source, line, column}),
            keepalive: true,
            referrerPolicy: 'no-referrer',
        }).catch(() => {});
    }

    window.addEventListener('error', event => {
        if (!(event instanceof ErrorEvent)) return;
        const src = sourceName(event.filename || '');
        send('exception', event.error?.name, src, Number(event.lineno) || 0, Number(event.colno) || 0);
    });

    window.addEventListener('unhandledrejection', event => {
        const error = event.reason;
        if (!(error instanceof Error) || typeof error.stack !== 'string') return;
        const frame = error.stack.match(/https?:\/\/[^\s)]+?:(\d+):(\d+)(?=\)?(?:\s|$))/);
        if (!frame) return;
        const url = frame[0].slice(0, -(`:${frame[1]}:${frame[2]}`).length);
        send('rejection', error.name, sourceName(url), Number(frame[1]), Number(frame[2]));
    });
})();
