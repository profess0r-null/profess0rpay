(function() {
    const isAdminPage = () => /\/admin(\/|$|\?)/i.test(window.location.pathname || '');

    function getToastContainer() {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.top = '18px';
            container.style.zIndex = '99999';
            container.style.pointerEvents = 'none';

            if (isAdminPage()) {
                container.style.right = '20px';
                container.style.left = 'auto';
                container.style.transform = 'none';
            } else {
                container.style.left = '50%';
                container.style.right = 'auto';
                container.style.transform = 'translateX(-50%)';
            }

            document.body.appendChild(container);
        }
        return container;
    }

    function updateToasts() {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const admin = isAdminPage();
        const toasts = Array.from(container.querySelectorAll('.custom-toast'));
        toasts.forEach((toast, index) => {
            if (toast.dataset.isDragging === 'true' || toast.dataset.isClosing === 'true') return;

            toast.style.transition = 'transform 0.34s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.26s ease';
            const baseX = admin ? '0px' : '-50%';
            if (index > 3) {
                toast.style.opacity = '0';
                toast.style.transform = `translate(${baseX}, ${index * 11}px) scale(0.84)`;
                toast.style.pointerEvents = 'none';
                setTimeout(() => { if (toast.parentNode) toast.remove(); }, 280);
            } else {
                const scale = 1 - (index * 0.05);
                const translateY = index * 11;
                toast.style.transform = `translate(${baseX}, ${translateY}px) scale(${scale})`;
                toast.style.zIndex = String(100 - index);
                toast.style.opacity = String(Math.max(0.35, 1 - (index * 0.18)));
            }
        });
    }

    window.createToast = function({ title = '', description = '', svg = '', timeout = 2600, type = 'success', top = 18 }) {
        const container = getToastContainer();
        const admin = isAdminPage();
        container.style.top = Math.max(12, Number(top) || 18) + 'px';

        const toast = document.createElement('div');
        toast.className = 'custom-toast';
        toast.setAttribute('role', 'alert');

        const titleLower = (title || '').toLowerCase();
        const titleClean = titleLower.replace(/[!.:]+/g, '').trim();
        const descLower = (description || '').toLowerCase();
        const svgLower = (svg || '').toLowerCase();
        const hasRedSvg = svgLower.includes('#d63939') || svgLower.includes('#dc2626') || svgLower.includes('#ef4444');
        const hasWarnSvg = svgLower.includes('#f59e0b') || svgLower.includes('#eab308') || svgLower.includes('#d97706');
        const isError = type === 'error' || hasRedSvg
            || titleLower.includes('error') || titleLower.includes('fail') || titleLower.includes('wrong') || titleLower.includes('denied') || titleLower.includes('invalid')
            || titleLower.includes('missing') || titleLower.includes('duplicate') || titleLower.includes('locked') || titleLower.includes('blocked') || titleLower.includes('too many')
            || descLower.includes('failed') || descLower.includes('invalid') || descLower.includes('could not');
        const isWarning = !isError && (
            type === 'warning' || hasWarnSvg || titleLower.includes('warning') || titleLower.includes('required') || titleLower.includes('expired') || titleLower.includes('waiting') || titleLower.includes('pending')
        );

        let iconColor = '#10b981';
        let iconBg = 'rgba(16, 185, 129, 0.16)';
        let borderColor = 'rgba(255, 255, 255, 0.14)';

        if (isError) {
            iconColor = '#ef4444';
            iconBg = 'rgba(239, 68, 68, 0.18)';
            borderColor = 'rgba(239, 68, 68, 0.34)';
        } else if (isWarning) {
            iconColor = '#f59e0b';
            iconBg = 'rgba(245, 158, 11, 0.18)';
            borderColor = 'rgba(245, 158, 11, 0.32)';
        }

        const iconSvg = isError
            ? `<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="${iconColor}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>`
            : (isWarning
                ? `<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="${iconColor}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>`
                : `<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="${iconColor}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>`);

        const displayText = (description || '').trim() || (title || '').trim() || 'Done';

        const baseX = admin ? '0px' : '-50%';
        toast.style.position = 'absolute';
        toast.style.top = '0';
        if (admin) {
            toast.style.right = '0';
            toast.style.left = 'auto';
            toast.style.transformOrigin = 'top right';
        } else {
            toast.style.left = '0';
            toast.style.right = 'auto';
            toast.style.transformOrigin = 'top center';
        }

        toast.style.pointerEvents = 'auto';
        toast.style.display = 'inline-flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '10px';
        toast.style.padding = '11px 20px 11px 13px';
        toast.style.borderRadius = '9999px';
        toast.style.backgroundColor = 'rgba(9, 9, 11, 0.94)';
        toast.style.border = `1px solid ${borderColor}`;
        toast.style.color = '#f8fafc';
        toast.style.boxShadow = '0 14px 36px rgba(0, 0, 0, 0.28), 0 2px 8px rgba(0, 0, 0, 0.16)';
        toast.style.backdropFilter = 'blur(14px)';
        toast.style.WebkitBackdropFilter = 'blur(14px)';
        toast.style.fontFamily = "'Inter', 'Anek Bangla', sans-serif";
        toast.style.fontSize = '13.5px';
        toast.style.fontWeight = '600';
        toast.style.letterSpacing = '-0.01em';
        toast.style.lineHeight = '1.35';
        toast.style.width = 'max-content';
        toast.style.maxWidth = 'calc(100vw - 32px)';
        toast.style.cursor = 'grab';
        toast.style.userSelect = 'none';
        toast.style.transform = `translate(${baseX}, -18px) scale(0.88)`;
        toast.style.opacity = '0';

        toast.innerHTML = `
            <span style="width:26px;height:26px;border-radius:9999px;background:${iconBg};display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">${iconSvg}</span>
            <span style="overflow:hidden;text-overflow:ellipsis;white-space:normal;word-break:break-word;">${displayText}</span>
        `;

        const removeToast = (dirX = 0) => {
            if (toast.dataset.isClosing === 'true') return;
            toast.dataset.isClosing = 'true';
            toast.style.transition = 'transform 0.26s ease, opacity 0.22s ease';
            if (dirX > 0) {
                toast.style.transform = `translate(calc(${baseX} + 120%), 0px) scale(0.92)`;
            } else if (dirX < 0) {
                toast.style.transform = `translate(calc(${baseX} - 120%), 0px) scale(0.92)`;
            } else {
                toast.style.transform = `translate(${baseX}, -16px) scale(0.88)`;
            }
            toast.style.opacity = '0';
            setTimeout(() => {
                if (toast.parentNode) toast.remove();
                updateToasts();
            }, 260);
        };

        let startX = 0;
        let startY = 0;
        let isDragging = false;
        let moved = false;

        const onStart = (x, y) => {
            startX = x;
            startY = y;
            isDragging = true;
            moved = false;
            toast.dataset.isDragging = 'true';
            toast.style.transition = 'none';
            toast.style.cursor = 'grabbing';
        };

        const onMove = (x, y) => {
            if (!isDragging) return;
            const dx = x - startX;
            const dy = y - startY;
            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) moved = true;
            const index = Array.from(container.querySelectorAll('.custom-toast')).indexOf(toast);
            const baseScale = 1 - (index * 0.05);
            const baseY = index * 11;

            if (Math.abs(dx) >= Math.abs(dy)) {
                toast.style.transform = `translate(calc(${baseX} + ${dx}px), ${baseY}px) scale(${baseScale})`;
                toast.style.opacity = String(Math.max(0, (1 - (index * 0.18)) - (Math.abs(dx) / 180)));
            } else if (dy < 0) {
                toast.style.transform = `translate(${baseX}, ${baseY + dy}px) scale(${baseScale})`;
                toast.style.opacity = String(Math.max(0, (1 - (index * 0.18)) + (dy / 100)));
            }
        };

        const onEnd = (x, y) => {
            if (!isDragging) return;
            isDragging = false;
            toast.dataset.isDragging = 'false';
            toast.style.cursor = 'grab';

            const dx = x - startX;
            const dy = y - startY;
            if (Math.abs(dx) > 45) {
                removeToast(dx);
            } else if (dy < -24) {
                removeToast(0);
            } else {
                updateToasts();
            }
        };

        toast.addEventListener('touchstart', (e) => onStart(e.touches[0].clientX, e.touches[0].clientY), { passive: true });
        toast.addEventListener('touchmove', (e) => onMove(e.touches[0].clientX, e.touches[0].clientY), { passive: true });
        toast.addEventListener('touchend', (e) => onEnd(e.changedTouches[0].clientX, e.changedTouches[0].clientY));

        toast.addEventListener('mousedown', (e) => onStart(e.clientX, e.clientY));
        toast.addEventListener('mousemove', (e) => onMove(e.clientX, e.clientY));
        toast.addEventListener('mouseup', (e) => onEnd(e.clientX, e.clientY));
        toast.addEventListener('mouseleave', (e) => { if (isDragging) onEnd(e.clientX, e.clientY); });
        toast.addEventListener('click', () => { if (!moved) removeToast(admin ? 1 : 0); });

        container.prepend(toast);
        requestAnimationFrame(() => requestAnimationFrame(() => updateToasts()));

        let timeoutId = setTimeout(() => removeToast(admin ? 1 : 0), timeout);
        toast.addEventListener('mouseenter', () => clearTimeout(timeoutId));
        toast.addEventListener('mouseleave', () => {
            if (!isDragging) timeoutId = setTimeout(() => removeToast(admin ? 1 : 0), Math.max(900, timeout / 2));
        });
    };
})();
