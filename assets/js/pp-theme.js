(() => {
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    const admin = document.currentScript.hasAttribute('data-admin-theme');
    const defaultLight = document.currentScript.hasAttribute('data-default-light');

    function getTheme() {
        let saved;
        try {
            saved = localStorage.getItem('tablerTheme');
        } catch (_) {

        }
        if (saved === 'light' || saved === 'dark') return saved;
        return !admin && !defaultLight && systemTheme.matches ? 'dark' : 'light';
    }

    function syncThemeColor(theme) {
        const color = theme === 'dark' ? '#09090b' : '#ffffff';
        let meta = document.querySelector('meta[name="theme-color"]');
        if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'theme-color';
            document.head.appendChild(meta);
        }
        meta.setAttribute('content', color);
    }

    if (admin) {
        syncThemeColor(getTheme());
        window.ppTheme = {
            get: getTheme,
            set(theme) {
                document.body.dataset.bsTheme = theme;
                syncThemeColor(theme);
                try {
                    localStorage.setItem('tablerTheme', theme);
                } catch (_) {

                }
                document.dispatchEvent(new Event('pp-theme-change'));
            }
        };
    } else {
        const applyTheme = () => {
            const t = getTheme();
            document.documentElement.dataset.bsTheme = t;
            syncThemeColor(t);
        };
        applyTheme();
        systemTheme.addEventListener('change', applyTheme);
        window.addEventListener('storage', event => {
            if (event.key === 'tablerTheme' || event.key === null) applyTheme();
        });
    }
})();
