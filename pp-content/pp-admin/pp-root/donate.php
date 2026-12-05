<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}
?>
<style>
#dn-wrap{width:100%;max-width:980px;margin:0 auto;padding:8px 14px 36px;font-family:inherit;color:var(--pp-dark-ink,#0f172a)}
.dn-hero{position:relative;overflow:hidden;border-radius:18px;border:1px solid var(--pp-dark-line,#e4e4e7);background:linear-gradient(135deg,var(--pp-dark-surface,#ffffff) 0%,var(--pp-dark-blue-bg,#eff6ff) 100%);padding:34px 30px;margin-bottom:22px;box-shadow:0 4px 20px rgba(15,23,42,.04)}
.dn-hero-badge{display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:999px;background:var(--pp-dark-red-bg,#fff1f2);border:1px solid var(--pp-dark-red-line,#fecdd3);color:#e11d48;font-size:12px;font-weight:700;margin-bottom:14px}
.dn-hero-badge svg{width:14px;height:14px}
.dn-hero h1{margin:0 0 10px;font-size:28px;font-weight:800;letter-spacing:-.025em;color:var(--pp-dark-ink,#09090b);line-height:1.2}
.dn-hero p{margin:0;max-width:640px;font-size:14.5px;line-height:1.65;color:var(--pp-dark-muted,#52525b)}

.dn-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:22px}
.dn-card{display:flex;flex-direction:column;justify-content:space-between;border-radius:16px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);padding:24px;box-shadow:0 2px 10px rgba(15,23,42,.03);transition:border-color .18s,box-shadow .18s,transform .18s}
.dn-card:hover{border-color:#2563eb66;box-shadow:0 10px 28px rgba(15,23,42,.07);transform:translateY(-2px)}
.dn-card-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.dn-brand{display:flex;align-items:center;gap:12px}
.dn-logo{width:46px;height:46px;border-radius:12px;object-fit:contain;background:#fff;border:1px solid var(--pp-dark-line,#e4e4e7);padding:4px;flex-shrink:0}
.dn-name{margin:0;font-size:17px;font-weight:700;color:var(--pp-dark-ink,#09090b)}
.dn-sub{margin:2px 0 0;font-size:12.5px;color:var(--pp-dark-muted,#71717a)}
.dn-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap}
.dn-pill-bnb{background:#fef9c3;color:#a16207;border:1px solid #fde047}
.dn-pill-byb{background:#fff7ed;color:#c2410c;border:1px solid #fed7aa}

.dn-id-box{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-radius:12px;border:1px dashed var(--pp-dark-line-strong,#cbd5e1);background:var(--pp-dark-soft,#f8fafc);margin-bottom:16px}
.dn-id-lbl{font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--pp-dark-muted,#64748b);margin-bottom:3px}
.dn-id-val{font-size:22px;font-weight:800;letter-spacing:.02em;color:var(--pp-dark-ink,#0f172a);font-variant-numeric:tabular-nums;line-height:1.1;user-select:all}
.dn-copy-ico{width:36px;height:36px;border-radius:9px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-muted,#52525b);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;transition:background .15s,border-color .15s,color .15s}
.dn-copy-ico:hover{background:var(--pp-dark-blue-bg,#eff6ff);border-color:var(--pp-dark-blue-line,#bfdbfe);color:var(--pp-dark-blue,#2563eb)}
.dn-copy-ico.copied{background:#16a34a;border-color:#16a34a;color:#ffffff}
.dn-copy-ico svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.dn-steps{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:7px;font-size:13px;color:var(--pp-dark-muted,#52525b)}
.dn-steps li{display:flex;align-items:flex-start;gap:8px;line-height:1.45}
.dn-step-num{width:19px;height:19px;border-radius:999px;background:var(--pp-dark-blue-bg,#eff6ff);color:var(--pp-dark-blue,#2563eb);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}

.dn-perks{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:22px}
.dn-perk{border-radius:14px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);padding:18px}
.dn-perk-ico{width:34px;height:34px;border-radius:9px;background:var(--pp-dark-blue-bg,#eff6ff);color:var(--pp-dark-blue,#2563eb);display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px}
.dn-perk-ico svg{width:18px;height:18px}
.dn-perk h4{margin:0 0 5px;font-size:14px;font-weight:700;color:var(--pp-dark-ink,#09090b)}
.dn-perk p{margin:0;font-size:12.5px;line-height:1.5;color:var(--pp-dark-muted,#64748b)}

.dn-bottom{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:18px 22px;border-radius:14px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff)}
.dn-bottom-text{font-size:13.5px;color:var(--pp-dark-muted,#52525b)}
.dn-bottom-text strong{color:var(--pp-dark-ink,#09090b)}
.dn-gh-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 15px;border-radius:9px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f8fafc);color:var(--pp-dark-ink,#0f172a);font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap;transition:background .14s,border-color .14s}
.dn-gh-btn:hover{background:var(--pp-dark-blue-bg,#eff6ff);border-color:#2563eb66;color:#2563eb;text-decoration:none}

.dn-support{margin-top:20px;margin-bottom:18px;background:var(--pp-dark-surface,#fff);border:1px solid var(--pp-dark-line,#e4e4e7);border-radius:16px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
.dn-support-left{display:flex;align-items:center;gap:14px;flex:1 1 300px;min-width:0}
.dn-support-ic{width:46px;height:46px;border-radius:12px;background:#e0f2fe;color:#0284c7;display:inline-flex;align-items:center;justify-content:center;flex:none}
.dn-support-ic svg{width:22px;height:22px}
.dn-support-title{margin:0;font-size:15.5px;font-weight:700;color:var(--pp-dark-ink,#09090b);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dn-support-pill{font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe}
.dn-support-desc{margin:4px 0 0;font-size:13px;color:var(--pp-dark-muted,#64748b);line-height:1.5}
.dn-support-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.dn-tg-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:38px;padding:0 16px;border-radius:9px;background:#229ED9;border:1px solid #1d8ec4;color:#fff;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap;transition:all .15s}
.dn-tg-btn:hover{background:#1b8cc2;color:#fff;text-decoration:none;box-shadow:0 6px 16px rgba(34,158,217,.28)}
.dn-tg-btn svg{width:16px;height:16px;flex:none}
[data-bs-theme="dark"] .dn-support-ic{background:rgba(14,165,233,.16);color:#38bdf8}
[data-bs-theme="dark"] .dn-support-pill{background:rgba(37,99,235,.18);color:#60a5fa;border-color:rgba(96,165,250,.3)}

[data-bs-theme="dark"] .dn-pill-bnb{background:rgba(234,179,8,.16);color:#facc15;border-color:rgba(250,204,21,.3)}
[data-bs-theme="dark"] .dn-pill-byb{background:rgba(249,115,22,.16);color:#fb923c;border-color:rgba(251,146,60,.3)}

@media (max-width: 768px){
    #dn-wrap{padding:4px 6px 28px}
    .dn-hero{padding:20px 18px;margin-bottom:16px;border-radius:14px}
    .dn-hero h1{font-size:22px}
    .dn-hero p{font-size:13.5px}
    .dn-grid,.dn-perks{grid-template-columns:1fr;gap:14px;margin-bottom:16px}
    .dn-card{padding:18px}
    .dn-card-top{flex-wrap:wrap;align-items:flex-start}
    .dn-id-val{font-size:19px}
    .dn-support{flex-direction:column;align-items:stretch;padding:18px;gap:14px;margin-top:0;margin-bottom:14px;border-radius:14px}
    .dn-support-left{flex:1 1 auto;align-items:flex-start;gap:12px}
    .dn-support-ic{width:40px;height:40px;border-radius:10px;margin-top:2px}
    .dn-support-ic svg{width:19px;height:19px}
    .dn-support-title{font-size:15px;gap:6px}
    .dn-support-desc{font-size:12.5px}
    .dn-support-actions{width:100%;display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .dn-support-actions a{width:100%;padding:0 10px;font-size:12.5px}
    .dn-bottom{flex-direction:column;align-items:stretch;padding:16px 18px;gap:12px}
    .dn-bottom .dn-gh-btn{width:100%}
}
@media (max-width: 360px){
    .dn-support-actions{grid-template-columns:1fr}
}
</style>

<div id="dn-wrap">
    <div class="pp-breadcrumb" aria-label="Breadcrumb">
        <span>Donate Us</span>
        <span class="pp-bc-sep" aria-hidden="true">&rsaquo;</span>
        <span class="pp-bc-cur">Support Development</span>
    </div>

    <div class="dn-hero">
        <div class="dn-hero-badge">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 5.5a5 5 0 0 0-7 0L12 7l-1.5-1.5a5 5 0 0 0-7 7L12 21l8.5-8.5a5 5 0 0 0 0-7Z"/></svg>
            <span>Support Development</span>
        </div>
        <h1>Support Profess0rPay</h1>
        <p>Profess0rPay is built and maintained to give merchants a fast, reliable, self-hosted payment gateway with zero recurring fees. If this project saves you time or powers your business, you can support ongoing development directly via Binance Pay or Bybit.</p>
    </div>

    <div class="dn-grid">
        <div class="dn-card">
            <div>
                <div class="dn-card-top">
                    <div class="dn-brand">
                        <span class="dn-logo" style="display:inline-flex;align-items:center;justify-content:center;background:#181a20;border-color:#2b3139;padding:8px;" aria-label="Binance">
                            <svg viewBox="0 0 126.61 126.61" width="28" height="28" fill="#F3BA2F" aria-hidden="true"><polygon points="38.73 53.2 63.3 28.63 87.88 53.21 102.18 38.91 63.3 0 24.43 38.9 38.73 53.2"/><rect x="4.19" y="53.19" width="20.22" height="20.22" transform="translate(-40.66 28.6) rotate(-45)"/><polygon points="38.73 73.41 63.3 97.98 87.88 73.4 102.18 87.69 63.3 126.61 24.43 87.71 24.41 87.69 38.73 73.41"/><rect x="102.2" y="53.2" width="20.22" height="20.22" transform="translate(-11.96 97.91) rotate(-45)"/><polygon points="77.83 63.3 63.3 48.78 52.59 59.49 51.35 60.72 48.78 63.3 63.3 77.83 77.83 63.31 77.83 63.3"/></svg>
                        </span>
                        <div>
                            <h3 class="dn-name">Binance Pay</h3>
                            <p class="dn-sub">Instant &middot; Zero transfer fee</p>
                        </div>
                    </div>
                    <span class="dn-pill dn-pill-bnb">USDT / Crypto</span>
                </div>

                <div class="dn-id-box">
                    <div>
                        <div class="dn-id-lbl">Binance Pay ID</div>
                        <div class="dn-id-val">1204323901</div>
                    </div>
                    <button type="button" class="dn-copy-ico" onclick="dnCopyId('1204323901', this)" title="Copy Binance Pay ID" aria-label="Copy Binance Pay ID">
                        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                    </button>
                </div>

                <ul class="dn-steps">
                    <li><span class="dn-step-num">1</span><span>Open the <strong>Binance</strong> app and go to <strong>Pay &rarr; Send</strong>.</span></li>
                    <li><span class="dn-step-num">2</span><span>Select <strong>Pay ID</strong> and paste <strong>1204323901</strong>.</span></li>
                    <li><span class="dn-step-num">3</span><span>Enter any amount you wish to contribute and confirm.</span></li>
                </ul>
            </div>
        </div>

        <div class="dn-card">
            <div>
                <div class="dn-card-top">
                    <div class="dn-brand">
                        <img class="dn-logo" src="<?= htmlspecialchars($site_url, ENT_QUOTES, 'UTF-8') ?>pp-content/pp-modules/pp-gateways/bybit-personal/assets/logo.png" alt="Bybit">
                        <div>
                            <h3 class="dn-name">Bybit Internal Transfer</h3>
                            <p class="dn-sub">Instant &middot; Zero transfer fee</p>
                        </div>
                    </div>
                    <span class="dn-pill dn-pill-byb">USDT / Crypto</span>
                </div>

                <div class="dn-id-box">
                    <div>
                        <div class="dn-id-lbl">Bybit UID</div>
                        <div class="dn-id-val">266181083</div>
                    </div>
                    <button type="button" class="dn-copy-ico" onclick="dnCopyId('266181083', this)" title="Copy Bybit UID" aria-label="Copy Bybit UID">
                        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                    </button>
                </div>

                <ul class="dn-steps">
                    <li><span class="dn-step-num">1</span><span>Open the <strong>Bybit</strong> app and go to <strong>Assets &rarr; Withdraw</strong>.</span></li>
                    <li><span class="dn-step-num">2</span><span>Choose <strong>Internal Transfer &rarr; UID</strong> and paste <strong>266181083</strong>.</span></li>
                    <li><span class="dn-step-num">3</span><span>Enter any amount you wish to contribute and send.</span></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="dn-perks">
        <div class="dn-perk">
            <span class="dn-perk-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </span>
            <h4>More Payment Gateways</h4>
            <p>Helps fund testing and integration of new local MFS, bank automation, and global crypto gateways.</p>
        </div>
        <div class="dn-perk">
            <span class="dn-perk-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
            <h4>Security &amp; Reliability</h4>
            <p>Supports regular security hardening, webhook improvements, and compatibility with newer PHP releases.</p>
        </div>
        <div class="dn-perk">
            <span class="dn-perk-ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            </span>
            <h4>Open &amp; Free Updates</h4>
            <p>Keeps Profess0rPay actively maintained with clean UI upgrades, companion app updates, and documentation.</p>
        </div>
    </div>

    <div class="dn-bottom">
        <div class="dn-bottom-text">
            <strong>Every contribution counts</strong> &mdash; even starring the repository on GitHub helps the project grow.
        </div>
        <a href="https://github.com/profess0r-null/profess0rpay" target="_blank" rel="noopener" class="dn-gh-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            <span>Star on GitHub</span>
        </a>
    </div>
</div>

<script data-cfasync="false">
function dnCopyId(val, btn) {
    var origSvg = btn.innerHTML;
    var checkSvg = '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>';
    var done = function () {
        btn.innerHTML = checkSvg;
        btn.classList.add('copied');
        setTimeout(function () {
            btn.innerHTML = origSvg;
            btn.classList.remove('copied');
        }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(val).then(done).catch(done);
    } else {
        var ta = document.createElement('textarea');
        ta.value = val;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        done();
    }
}
</script>
