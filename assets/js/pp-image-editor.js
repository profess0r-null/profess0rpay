/* Profess0rPay Global Dark Studio Image Editor (Cropper.js) */
(function () {
    if (window.ppOpenImageEditor) return;

    var cropperInst = null;
    var activeOpts = null;
    var state = { presetRatio: NaN, scaleX: 1, scaleY: 1, syncing: false };

    function ensureStylesAndDialog() {
        if (!document.getElementById('pp-studio-crop-css')) {
            var st = document.createElement('style');
            st.id = 'pp-studio-crop-css';
            st.textContent =
                '.pp-studio-dlg{border:1px solid #27272a;border-radius:16px;padding:0;width:min(940px,calc(100vw - 24px));max-height:calc(100dvh - 24px);background:#141418;color:#f4f4f5;box-shadow:0 30px 90px rgba(0,0,0,.65);overflow:hidden;z-index:9999}' +
                '.pp-studio-dlg::backdrop{background:rgba(5,5,9,.72);backdrop-filter:blur(4px)}' +
                '.pp-studio-wrap{display:grid;grid-template-columns:minmax(0,1fr) 268px;min-height:510px;max-height:calc(100dvh - 26px)}' +
                '.pp-studio-left{position:relative;background:repeating-conic-gradient(#232329 0% 25%, #1a1a1f 0% 50%) 50% / 18px 18px;display:flex;align-items:center;justify-content:center;overflow:hidden;min-height:360px;padding:14px}' +
                '.pp-studio-left img{display:block;max-width:100%;max-height:480px}' +
                '.pp-studio-left.is-circle .cropper-view-box,.pp-studio-left.is-circle .cropper-face{border-radius:50%}' +
                '.pp-studio-left .cropper-view-box{outline:1.5px solid #3b82f6;outline-color:rgba(59,130,246,.95)}' +
                '.pp-studio-left .cropper-point{background-color:#3b82f6;width:8px;height:8px;border-radius:2px}' +
                '.pp-studio-left .cropper-line{background-color:#3b82f6}' +
                '.pp-studio-left .cropper-bg{background-image:none!important}' +
                '.pp-studio-right{background:#18181b;border-left:1px solid #27272a;padding:16px;display:flex;flex-direction:column;gap:12px;overflow-y:auto}' +
                '.pp-studio-rhead{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:8px;border-bottom:1px solid #27272a}' +
                '.pp-studio-rtitle{margin:0;font-size:14px;font-weight:700;color:#f4f4f5}' +
                '.pp-studio-x{width:28px;height:28px;border-radius:7px;border:0;background:transparent;color:#a1a1aa;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}' +
                '.pp-studio-x:hover{background:#27272a;color:#fff}' +
                '.pp-studio-metrics{display:flex;flex-direction:column;gap:7px}' +
                '.pp-studio-mrow{display:flex;align-items:center;border:1px solid #2e2e36;border-radius:8px;background:#111114;overflow:hidden;height:34px}' +
                '.pp-studio-mrow:focus-within{border-color:#3b82f6;box-shadow:0 0 0 2px rgba(59,130,246,.22)}' +
                '.pp-studio-mlbl{width:64px;padding:0 10px;font-size:12px;font-weight:600;color:#a1a1aa;border-right:1px solid #27272a;height:100%;display:flex;align-items:center;flex-shrink:0}' +
                '.pp-studio-minp{flex:1;min-width:0;border:0!important;background:transparent!important;color:#f4f4f5!important;font-size:12.5px;font-weight:600;padding:0 8px;height:100%;outline:none;box-shadow:none!important;font-variant-numeric:tabular-nums}' +
                '.pp-studio-munit{padding:0 9px;font-size:11.5px;color:#71717a;flex-shrink:0}' +
                '.pp-studio-tgrid{display:grid;gap:6px}' +
                '.pp-studio-r5{display:grid;grid-template-columns:repeat(5,1fr);gap:5px}' +
                '.pp-studio-r4{display:grid;grid-template-columns:repeat(4,1fr);gap:5px}' +
                '.pp-studio-r3{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}' +
                '.pp-studio-tbtn{height:32px;border-radius:7px;border:1px solid #2e2e36;background:#202026;color:#d4d4d8;font-size:11.5px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;gap:4px;cursor:pointer;transition:background .13s,border-color .13s,color .13s;padding:0 4px}' +
                '.pp-studio-tbtn:hover,.pp-studio-tbtn.active{background:#2563eb26;border-color:#3b82f6;color:#93c5fd}' +
                '.pp-studio-tbtn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}' +
                '.pp-studio-reset-row{display:flex;align-items:center;justify-content:space-between;padding-top:2px}' +
                '.pp-studio-circle-lbl{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#a1a1aa;cursor:pointer;margin:0}' +
                '.pp-studio-circle-lbl input{accent-color:#2563eb;cursor:pointer}' +
                '.pp-studio-reset-link{border:0;background:transparent;color:#f87171;font-size:12.5px;font-weight:600;cursor:pointer;padding:2px 4px}' +
                '.pp-studio-reset-link:hover{text-decoration:underline}' +
                '.pp-studio-actions{margin-top:auto;padding-top:12px;border-top:1px solid #27272a;display:flex;align-items:center;justify-content:flex-end;gap:8px}' +
                '.pp-studio-cancel{height:36px;padding:0 14px;border-radius:8px;border:1px solid #3f3f46;background:#27272a;color:#e4e4e7;font-size:13px;font-weight:600;cursor:pointer}' +
                '.pp-studio-cancel:hover{background:#3f3f46}' +
                '.pp-studio-apply{height:36px;padding:0 16px;border-radius:8px;border:1px solid #16a34a;background:#16a34a;color:#ffffff;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px}' +
                '.pp-studio-apply:hover{background:#15803d;border-color:#15803d}' +
                '.pp-studio-apply:disabled{opacity:.65;cursor:not-allowed}' +
                '.pp-auto-edit-btn{display:inline-flex;align-items:center;gap:5px;margin-top:8px;padding:5px 11px;border-radius:8px;border:1px solid #d4d4d8;background:#ffffff;color:#18181b;font-size:12px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s,color .15s}' +
                '.pp-auto-edit-btn:hover{background:#eff6ff;border-color:#bfdbfe;color:#2563eb}' +
                '.pp-auto-edit-btn svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}' +
                '[data-bs-theme="dark"] .pp-auto-edit-btn{background:#18181b;border-color:#3f3f46;color:#e4e4e7}' +
                '[data-bs-theme="dark"] .pp-auto-edit-btn:hover{background:rgba(37,99,235,.18);border-color:rgba(96,165,250,.4);color:#60a5fa}' +
                '@media (max-width:760px){.pp-studio-wrap{grid-template-columns:1fr;overflow-y:auto}.pp-studio-left{min-height:260px}.pp-studio-right{border-left:0;border-top:1px solid #27272a}}';
            document.head.appendChild(st);
        }

        if (!document.getElementById('pp-studio-crop-dlg')) {
            var dlg = document.createElement('dialog');
            dlg.id = 'pp-studio-crop-dlg';
            dlg.className = 'pp-studio-dlg';
            dlg.innerHTML =
                '<div class="pp-studio-wrap">' +
                '  <div class="pp-studio-left" id="pp-st-stage"><img id="pp-st-img" src="" alt="Crop Preview"></div>' +
                '  <div class="pp-studio-right">' +
                '    <div class="pp-studio-rhead">' +
                '      <h3 class="pp-studio-rtitle" id="pp-st-title">Edit Image</h3>' +
                '      <button type="button" class="pp-studio-x" id="pp-st-close" aria-label="Close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>' +
                '    </div>' +
                '    <div class="pp-studio-metrics">' +
                '      <div class="pp-studio-mrow"><span class="pp-studio-mlbl">X</span><input type="number" class="pp-studio-minp" id="pp-st-x" value="0"><span class="pp-studio-munit">px</span></div>' +
                '      <div class="pp-studio-mrow"><span class="pp-studio-mlbl">Y</span><input type="number" class="pp-studio-minp" id="pp-st-y" value="0"><span class="pp-studio-munit">px</span></div>' +
                '      <div class="pp-studio-mrow"><span class="pp-studio-mlbl">Width</span><input type="number" class="pp-studio-minp" id="pp-st-w" value="256"><span class="pp-studio-munit">px</span></div>' +
                '      <div class="pp-studio-mrow"><span class="pp-studio-mlbl">Height</span><input type="number" class="pp-studio-minp" id="pp-st-h" value="256"><span class="pp-studio-munit">px</span></div>' +
                '      <div class="pp-studio-mrow"><span class="pp-studio-mlbl">Rotation</span><input type="number" class="pp-studio-minp" id="pp-st-r" value="0"><span class="pp-studio-munit">deg</span></div>' +
                '    </div>' +
                '    <div class="pp-studio-tgrid">' +
                '      <div class="pp-studio-r5">' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-move" title="Move mode"><svg viewBox="0 0 24 24"><path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn active" id="pp-st-crop" title="Crop mode"><svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-zin" title="Zoom In"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-zout" title="Zoom Out"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-fit" title="Fit Canvas"><svg viewBox="0 0 24 24"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></button>' +
                '      </div>' +
                '      <div class="pp-studio-r4">' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-left" title="Move Left"><svg viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-right" title="Move Right"><svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-up" title="Move Up"><svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-down" title="Move Down"><svg viewBox="0 0 24 24"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></button>' +
                '      </div>' +
                '      <div class="pp-studio-r4">' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-rotl" title="Rotate -90°"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-rotr" title="Rotate +90°"><svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg></button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-fliph" title="Flip Horizontal">Flip H</button>' +
                '        <button type="button" class="pp-studio-tbtn" id="pp-st-flipv" title="Flip Vertical">Flip V</button>' +
                '      </div>' +
                '      <div class="pp-studio-r3">' +
                '        <button type="button" class="pp-studio-tbtn" data-st-ratio="1">1:1</button>' +
                '        <button type="button" class="pp-studio-tbtn" data-st-ratio="1.7777">16:9</button>' +
                '        <button type="button" class="pp-studio-tbtn active" data-st-ratio="free">Free</button>' +
                '      </div>' +
                '    </div>' +
                '    <div class="pp-studio-reset-row">' +
                '      <label class="pp-studio-circle-lbl"><input type="checkbox" id="pp-st-circle"> Circle mask</label>' +
                '      <button type="button" class="pp-studio-reset-link" id="pp-st-reset">Reset</button>' +
                '    </div>' +
                '    <div class="pp-studio-actions">' +
                '      <button type="button" class="pp-studio-cancel" id="pp-st-cancel">Cancel</button>' +
                '      <button type="button" class="pp-studio-apply" id="pp-st-apply">Save</button>' +
                '    </div>' +
                '  </div>' +
                '</div>';
            document.body.appendChild(dlg);
            bindDialogEvents(dlg);
        }
    }

    function ensureCropperLib(cb) {
        if (!document.getElementById('pp-cropper-css')) {
            var lnk = document.createElement('link');
            lnk.id = 'pp-cropper-css';
            lnk.rel = 'stylesheet';
            lnk.href = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css';
            document.head.appendChild(lnk);
        }
        if (typeof window.Cropper === 'function') { cb(); return; }
        var sc = document.createElement('script');
        sc.src = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js';
        sc.onload = cb;
        document.head.appendChild(sc);
    }

    function destroyCropper() {
        if (cropperInst) {
            try { cropperInst.destroy(); } catch (e) {}
            cropperInst = null;
        }
    }

    function closeDialog() {
        destroyCropper();
        var dlg = document.getElementById('pp-studio-crop-dlg');
        if (dlg && dlg.open) dlg.close();
        activeOpts = null;
    }

    function bindDialogEvents(dlg) {
        dlg.querySelector('#pp-st-close').addEventListener('click', closeDialog);
        dlg.querySelector('#pp-st-cancel').addEventListener('click', closeDialog);
        dlg.addEventListener('cancel', function () { destroyCropper(); });

        ['pp-st-x', 'pp-st-y', 'pp-st-w', 'pp-st-h', 'pp-st-r'].forEach(function (id) {
            dlg.querySelector('#' + id).addEventListener('change', function () {
                if (!cropperInst || state.syncing) return;
                cropperInst.setData({
                    x: parseFloat(dlg.querySelector('#pp-st-x').value) || 0,
                    y: parseFloat(dlg.querySelector('#pp-st-y').value) || 0,
                    width: Math.max(10, parseFloat(dlg.querySelector('#pp-st-w').value) || 100),
                    height: Math.max(10, parseFloat(dlg.querySelector('#pp-st-h').value) || 100),
                    rotate: parseFloat(dlg.querySelector('#pp-st-r').value) || 0
                });
            });
        });

        dlg.querySelector('#pp-st-move').addEventListener('click', function () {
            if (!cropperInst) return;
            cropperInst.setDragMode('move');
            this.classList.add('active');
            dlg.querySelector('#pp-st-crop').classList.remove('active');
        });
        dlg.querySelector('#pp-st-crop').addEventListener('click', function () {
            if (!cropperInst) return;
            cropperInst.setDragMode('crop');
            this.classList.add('active');
            dlg.querySelector('#pp-st-move').classList.remove('active');
        });
        dlg.querySelector('#pp-st-zin').addEventListener('click', function () { if (cropperInst) cropperInst.zoom(0.12); });
        dlg.querySelector('#pp-st-zout').addEventListener('click', function () { if (cropperInst) cropperInst.zoom(-0.12); });
        dlg.querySelector('#pp-st-fit').addEventListener('click', function () { if (cropperInst) cropperInst.reset(); });
        dlg.querySelector('#pp-st-left').addEventListener('click', function () { if (cropperInst) cropperInst.move(-10, 0); });
        dlg.querySelector('#pp-st-right').addEventListener('click', function () { if (cropperInst) cropperInst.move(10, 0); });
        dlg.querySelector('#pp-st-up').addEventListener('click', function () { if (cropperInst) cropperInst.move(0, -10); });
        dlg.querySelector('#pp-st-down').addEventListener('click', function () { if (cropperInst) cropperInst.move(0, 10); });
        dlg.querySelector('#pp-st-rotl').addEventListener('click', function () { if (cropperInst) cropperInst.rotate(-90); });
        dlg.querySelector('#pp-st-rotr').addEventListener('click', function () { if (cropperInst) cropperInst.rotate(90); });
        dlg.querySelector('#pp-st-fliph').addEventListener('click', function () {
            if (!cropperInst) return;
            state.scaleX *= -1;
            cropperInst.scaleX(state.scaleX);
        });
        dlg.querySelector('#pp-st-flipv').addEventListener('click', function () {
            if (!cropperInst) return;
            state.scaleY *= -1;
            cropperInst.scaleY(state.scaleY);
        });

        dlg.querySelectorAll('[data-st-ratio]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!cropperInst) return;
                var r = this.getAttribute('data-st-ratio');
                dlg.querySelectorAll('[data-st-ratio]').forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                cropperInst.setAspectRatio(r === 'free' ? NaN : parseFloat(r));
            });
        });

        dlg.querySelector('#pp-st-circle').addEventListener('change', function () {
            dlg.querySelector('#pp-st-stage').classList.toggle('is-circle', this.checked);
        });

        dlg.querySelector('#pp-st-reset').addEventListener('click', function () {
            if (!cropperInst) return;
            state.scaleX = 1;
            state.scaleY = 1;
            cropperInst.reset();
        });

        dlg.querySelector('#pp-st-apply').addEventListener('click', function () {
            if (!cropperInst || !activeOpts) return;
            var btn = this;
            btn.disabled = true;
            btn.textContent = 'Saving…';
            var rawCanvas = cropperInst.getCroppedCanvas({ maxWidth: 1600, maxHeight: 1600, imageSmoothingQuality: 'high' });
            if (!rawCanvas) { btn.disabled = false; btn.textContent = 'Save'; return; }

            var outCanvas = rawCanvas;
            if (dlg.querySelector('#pp-st-circle').checked) {
                var size = Math.min(rawCanvas.width, rawCanvas.height);
                outCanvas = document.createElement('canvas');
                outCanvas.width = size;
                outCanvas.height = size;
                var ctx = outCanvas.getContext('2d');
                ctx.beginPath();
                ctx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
                ctx.closePath();
                ctx.clip();
                ctx.drawImage(rawCanvas, (rawCanvas.width - size) / 2, (rawCanvas.height - size) / 2, size, size, 0, 0, size, size);
            }

            var dataUrl = outCanvas.toDataURL('image/png');
            outCanvas.toBlob(function (blob) {
                btn.disabled = false;
                btn.textContent = 'Save';
                if (!blob) return;
                var fname = (activeOpts.fileName || 'edited-image.png').replace(/\.[^.]+$/, '') + '.png';
                var file = new File([blob], fname, { type: 'image/png', lastModified: Date.now() });
                var cb = activeOpts.onApply;
                closeDialog();
                if (typeof cb === 'function') cb(file, dataUrl);
            }, 'image/png');
        });
    }

    window.ppOpenImageEditor = function (opts) {
        if (!opts || !opts.src) return;
        ensureStylesAndDialog();
        activeOpts = opts;
        state.presetRatio = typeof opts.aspect === 'number' ? opts.aspect : NaN;
        state.scaleX = 1;
        state.scaleY = 1;

        var dlg = document.getElementById('pp-studio-crop-dlg');
        dlg.querySelector('#pp-st-title').textContent = opts.title || 'Edit Image';
        var circleCb = dlg.querySelector('#pp-st-circle');
        circleCb.checked = !!opts.circle;
        dlg.querySelector('#pp-st-stage').classList.toggle('is-circle', !!opts.circle);

        var ratioKey = isNaN(state.presetRatio) ? 'free' : (Math.abs(state.presetRatio - 1) < 0.05 ? '1' : 'free');
        dlg.querySelectorAll('[data-st-ratio]').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-st-ratio') === ratioKey);
        });
        dlg.querySelector('#pp-st-crop').classList.add('active');
        dlg.querySelector('#pp-st-move').classList.remove('active');

        ensureCropperLib(function () {
            destroyCropper();
            var imgEl = dlg.querySelector('#pp-st-img');
            imgEl.crossOrigin = 'anonymous';
            imgEl.onload = function () {
                if (dlg.showModal && !dlg.open) dlg.showModal();
                cropperInst = new window.Cropper(imgEl, {
                    aspectRatio: state.presetRatio,
                    viewMode: 0,
                    dragMode: 'crop',
                    autoCropArea: 1,
                    responsive: true,
                    background: false,
                    guides: true,
                    center: true,
                    crop: function (ev) {
                        if (state.syncing) return;
                        state.syncing = true;
                        dlg.querySelector('#pp-st-x').value = Math.round(ev.detail.x);
                        dlg.querySelector('#pp-st-y').value = Math.round(ev.detail.y);
                        dlg.querySelector('#pp-st-w').value = Math.round(ev.detail.width);
                        dlg.querySelector('#pp-st-h').value = Math.round(ev.detail.height);
                        dlg.querySelector('#pp-st-r').value = Math.round(ev.detail.rotate || 0);
                        state.syncing = false;
                    }
                });
            };
            imgEl.src = opts.src;
        });
    };

    function applyFileToInput(input, file) {
        try {
            var dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
        } catch (e) {}
        input._ppFromEditor = true;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        setTimeout(function () { input._ppFromEditor = false; }, 100);
    }

    function findPreviewForInput(input) {
        var prevId = input.getAttribute('data-preview');
        if (prevId) {
            var el = document.getElementById(prevId);
            if (el) return el;
        }
        var container = input.closest('.plf-card, .gwe-img-wrap, .gwe-logo-card, .gcb-logo-card, .pl-logo-box, .form-group, .mb-3, .card-body') || input.parentElement;
        return container ? container.querySelector('img') : null;
    }

    window.ppInitImageEditors = function (root) {
        var scope = root || document;
        ensureStylesAndDialog();
        scope.querySelectorAll('input[type="file"]').forEach(function (input) {
            if (input.dataset.ppEditorBound === '1') return;
            var acc = (input.getAttribute('accept') || '').toLowerCase();
            if (acc.indexOf('image') === -1) return;
            // Skip Brand Settings (already has its own dedicated #gs-crop-dialog)
            if (input.closest('#gs-workspace')) return;
            // Skip any image field that already has its own dedicated Edit/Crop controls (e.g. Gateways QR/Media)
            var fieldWrap = input.closest('.gwe-img-field, .gwe-field, .gs-asset-row, .form-group, .mb-3');
            if (input.closest('.gwe-img-field, .gwe-img-wrap') || (fieldWrap && fieldWrap.querySelector('[data-gwe-crop], [data-crop-target], .pp-auto-edit-btn'))) return;

            input.dataset.ppEditorBound = '1';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pp-auto-edit-btn';
            btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg><span>Edit / Crop Image</span>';

            var previewImg = findPreviewForInput(input);
            var hasExisting = previewImg && previewImg.getAttribute('src') && previewImg.getAttribute('src').indexOf('placeholder') === -1 && previewImg.style.display !== 'none';
            btn.style.display = hasExisting ? 'inline-flex' : 'none';

            var anchor = input.closest('.plf-drop, .plf-dropzone, .pl-dropzone, .gwe-drop, .gwe-dropzone, .gcb-drop, .gcb-dropzone, .dropzone, label') || input;
            if (anchor.parentNode) {
                anchor.parentNode.insertBefore(btn, anchor.nextSibling);
            }

            input.addEventListener('change', function () {
                if (input.files && input.files.length > 0) {
                    btn.style.display = 'inline-flex';
                }
            });

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var openWithSrc = function (src, fname) {
                    window.ppOpenImageEditor({
                        src: src,
                        title: 'Edit Image',
                        fileName: fname || 'image.png',
                        onApply: function (file, dataUrl) {
                            applyFileToInput(input, file);
                            var p = findPreviewForInput(input);
                            if (p) {
                                p.src = dataUrl;
                                p.style.display = '';
                                p.classList.remove('d-none');
                            }
                        }
                    });
                };
                if (input.files && input.files[0]) {
                    var f = input.files[0];
                    var reader = new FileReader();
                    reader.onload = function (ev) { openWithSrc(ev.target.result, f.name); };
                    reader.readAsDataURL(f);
                } else {
                    var p = findPreviewForInput(input);
                    if (p && p.src) openWithSrc(p.src, 'image.png');
                }
            });
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.ppInitImageEditors(document);
    });
})();
