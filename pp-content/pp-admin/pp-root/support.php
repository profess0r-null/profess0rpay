<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}
?>
<style>
#sp-wrap{width:100%;max-width:980px;margin:0 auto;padding:8px 14px 36px;font-family:inherit;color:var(--pp-dark-ink,#0f172a)}
.sp-head{margin-bottom:20px}
.sp-head h1{margin:0 0 6px;font-size:26px;font-weight:700;letter-spacing:-.025em;color:var(--pp-dark-ink,#09090b);line-height:1.2}
.sp-head p{margin:0;font-size:14px;color:var(--pp-dark-muted,#64748b);line-height:1.55}

.sp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:18px}
.sp-card{display:flex;flex-direction:column;justify-content:space-between;gap:18px;border-radius:16px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);padding:24px;box-shadow:0 2px 10px rgba(15,23,42,.03);transition:border-color .18s,box-shadow .18s}
.sp-card:hover{border-color:#2563eb44;box-shadow:0 8px 24px rgba(15,23,42,.06)}
.sp-card-top{display:flex;align-items:flex-start;gap:14px}
.sp-ico{width:44px;height:44px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;flex:none}
.sp-ico svg{width:21px;height:21px}
.sp-ico-tg{background:#e0f2fe;color:#0284c7}
.sp-ico-gh{background:var(--pp-dark-soft,#f4f4f5);color:var(--pp-dark-ink,#18181b);border:1px solid var(--pp-dark-line,#e4e4e7)}
.sp-title-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 6px}
.sp-title{margin:0;font-size:16.5px;font-weight:700;color:var(--pp-dark-ink,#09090b)}
.sp-pill{font-size:11.5px;font-weight:600;padding:2px 9px;border-radius:999px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe}
.sp-desc{margin:0;font-size:13.5px;line-height:1.6;color:var(--pp-dark-muted,#64748b)}

.sp-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.sp-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:40px;padding:0 16px;border-radius:10px;font-size:13.5px;font-weight:600;text-decoration:none;white-space:nowrap;transition:all .15s;cursor:pointer}
.sp-btn svg{width:16px;height:16px;flex:none}
.sp-btn-tg{background:#229ED9;border:1px solid #1d8ec4;color:#ffffff}
.sp-btn-tg:hover{background:#1b8cc2;color:#ffffff;text-decoration:none;box-shadow:0 6px 16px rgba(34,158,217,.26)}
.sp-btn-dark{background:#18181b;border:1px solid #18181b;color:#ffffff}
.sp-btn-dark:hover{background:#27272a;color:#ffffff;text-decoration:none}
.sp-btn-ghost{background:var(--pp-dark-soft,#f8fafc);border:1px solid var(--pp-dark-line,#e4e4e7);color:var(--pp-dark-ink,#0f172a)}
.sp-btn-ghost:hover{background:var(--pp-dark-blue-bg,#eff6ff);border-color:#2563eb55;color:#2563eb;text-decoration:none}

.sp-notice{display:flex;align-items:flex-start;gap:12px;padding:14px 18px;margin-bottom:18px;border-radius:14px;border:1px solid #bfdbfe;background:#eff6ff;color:#1e3a8a;font-size:13px;line-height:1.6}
.sp-notice svg{width:18px;height:18px;color:#2563eb;flex:none;margin-top:2px}
.sp-notice strong{color:#1e40af;font-weight:700}
.sp-notice a{color:#2563eb;font-weight:600;text-decoration:underline;text-underline-offset:2px}
[data-bs-theme="dark"] .sp-notice{background:rgba(59,130,246,.12);border-color:rgba(59,130,246,.32);color:#cbd5e1}
[data-bs-theme="dark"] .sp-notice svg{color:#60a5fa}
[data-bs-theme="dark"] .sp-notice strong{color:#f4f4f5}
[data-bs-theme="dark"] .sp-notice a{color:#60a5fa}

.sp-links-card{border-radius:16px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);overflow:hidden}
.sp-links-head{padding:14px 20px;border-bottom:1px solid var(--pp-dark-line,#e4e4e7);font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--pp-dark-muted,#64748b)}
.sp-links-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
.sp-link-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;text-decoration:none;color:var(--pp-dark-ink,#09090b);border-right:1px solid var(--pp-dark-line,#e4e4e7);transition:background .14s;background:transparent;border-top:0;border-bottom:0;border-left:0;text-align:left;width:100%;cursor:pointer}
.sp-link-item:last-child{border-right:0}
.sp-link-item:hover{background:var(--pp-dark-soft,#f8fafc);text-decoration:none}
.sp-link-item strong{display:block;font-size:13.5px;font-weight:600;color:var(--pp-dark-ink,#09090b)}
.sp-link-item span{display:block;font-size:12px;color:var(--pp-dark-muted,#64748b);margin-top:2px}
.sp-link-item svg{width:16px;height:16px;color:var(--pp-dark-muted,#94a3b8);flex:none}

[data-bs-theme="dark"] .sp-ico-tg{background:rgba(14,165,233,.16);color:#38bdf8}
[data-bs-theme="dark"] .sp-pill{background:rgba(37,99,235,.18);color:#60a5fa;border-color:rgba(96,165,250,.3)}
[data-bs-theme="dark"] .sp-btn-dark{background:#f4f4f5;border-color:#f4f4f5;color:#18181b}
[data-bs-theme="dark"] .sp-btn-dark:hover{background:#e4e4e7;color:#18181b}

@media (max-width: 768px){
    #sp-wrap{padding:4px 6px 28px}
    .sp-head h1{font-size:22px}
    .sp-grid{grid-template-columns:1fr;gap:14px;margin-bottom:14px}
    .sp-card{padding:18px;gap:16px;border-radius:14px}
    .sp-ico{width:40px;height:40px;border-radius:10px}
    .sp-actions{display:grid;grid-template-columns:1fr 1fr;width:100%;gap:10px}
    .sp-actions.is-single{grid-template-columns:1fr}
    .sp-actions .sp-btn{width:100%;padding:0 12px;font-size:13px}
    .sp-links-list{grid-template-columns:1fr}
    .sp-link-item{border-right:0;border-bottom:1px solid var(--pp-dark-line,#e4e4e7);padding:14px 18px}
    .sp-link-item:last-child{border-bottom:0}
}
@media (max-width: 360px){
    .sp-actions{grid-template-columns:1fr}
}
</style>

<div id="sp-wrap">
    <div class="pp-breadcrumb" aria-label="Breadcrumb">
        <span>Support</span>
        <span class="pp-bc-sep" aria-hidden="true">&rsaquo;</span>
        <span class="pp-bc-cur">Help &amp; Community</span>
    </div>

    <div class="sp-head">
        <h1>Support</h1>
        <p>Get direct help from the developer on Telegram, report bugs, or star Profess0rPay on GitHub.</p>
    </div>

    <div class="sp-grid">
        <div class="sp-card">
            <div class="sp-card-top">
                <span class="sp-ico sp-ico-tg" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.94 4.66a1.5 1.5 0 0 0-1.63-.24L2.95 11.4a1.45 1.45 0 0 0 .1 2.71l4.15 1.38 1.6 5.05a1.2 1.2 0 0 0 2.02.45l2.3-2.34 4.24 3.12a1.5 1.5 0 0 0 2.35-.91l2.74-14.6a1.5 1.5 0 0 0-.51-1.6ZM9.9 15.65l-.76 3.17-.95-3.01 8.95-6.27-7.24 6.11Z"/></svg>
                </span>
                <div>
                    <div class="sp-title-row">
                        <h3 class="sp-title">Direct 1-on-1 Support</h3>
                        <span class="sp-pill">@profess0rpay_bot</span>
                    </div>
                    <p class="sp-desc">Need help with setup, MFS gateways, webhooks, or the companion app? Send your question or screenshot directly on Telegram.</p>
                </div>
            </div>
            <div class="sp-actions">
                <a href="https://t.me/profess0rpay_bot" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-tg">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.94 4.66a1.5 1.5 0 0 0-1.63-.24L2.95 11.4a1.45 1.45 0 0 0 .1 2.71l4.15 1.38 1.6 5.05a1.2 1.2 0 0 0 2.02.45l2.3-2.34 4.24 3.12a1.5 1.5 0 0 0 2.35-.91l2.74-14.6a1.5 1.5 0 0 0-.51-1.6ZM9.9 15.65l-.76 3.17-.95-3.01 8.95-6.27-7.24 6.11Z"/></svg>
                    <span>Chat on Telegram</span>
                </a>
                <a href="https://t.me/profess0rpay" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-ghost">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.94 4.66a1.5 1.5 0 0 0-1.63-.24L2.95 11.4a1.45 1.45 0 0 0 .1 2.71l4.15 1.38 1.6 5.05a1.2 1.2 0 0 0 2.02.45l2.3-2.34 4.24 3.12a1.5 1.5 0 0 0 2.35-.91l2.74-14.6a1.5 1.5 0 0 0-.51-1.6ZM9.9 15.65l-.76 3.17-.95-3.01 8.95-6.27-7.24 6.11Z"/></svg>
                    <span>Join Channel</span>
                </a>
            </div>
        </div>

        <div class="sp-card">
            <div class="sp-card-top">
                <span class="sp-ico sp-ico-gh" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.68-1.28-1.68-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.1-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.84 1.19 3.1 0 4.42-2.69 5.39-5.26 5.68.41.36.78 1.06.78 2.14 0 1.55-.01 2.8-.01 3.18 0 .31.21.67.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/></svg>
                </span>
                <div>
                    <div class="sp-title-row">
                        <h3 class="sp-title">GitHub &amp; Bug Reports</h3>
                    </div>
                    <p class="sp-desc">Every star helps Profess0rPay grow. Found an issue or want to suggest a new gateway? Open an issue directly on GitHub.</p>
                </div>
            </div>
            <div class="sp-actions">
                <a href="https://github.com/profess0r-null/profess0rpay" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-dark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span>Star on GitHub</span>
                </a>
                <a href="https://github.com/profess0r-null/profess0rpay/issues" target="_blank" rel="noopener noreferrer" class="sp-btn sp-btn-ghost">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Report Bug</span>
                </a>
            </div>
        </div>
    </div>

    <div class="sp-notice" role="note">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <div>
            <strong>Gateway Testing Note:</strong> Due to limited access to every local MFS, bank, and third-party merchant account, not all payment methods could be live-tested end-to-end. If you encounter any issue with a specific gateway or SMS format, please contact us on <a href="https://t.me/profess0rpay_bot" target="_blank" rel="noopener noreferrer">Telegram (@profess0rpay_bot)</a> with a screenshot or sample SMS and we will resolve it promptly.
        </div>
    </div>

    <div class="sp-links-card">
        <div class="sp-links-head">Quick Resources</div>
        <div class="sp-links-list">
            <button type="button" class="sp-link-item" onclick="load_content('API Documentation','<?php echo htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8'); ?>/brand-setting/api-docs','nav-item-api-docs')">
                <div>
                    <strong>API Documentation</strong>
                    <span>Endpoints, webhooks &amp; examples</span>
                </div>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <button type="button" class="sp-link-item" onclick="load_content('Plugins','<?php echo htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8'); ?>/plugins','nav-item-plugins')">
                <div>
                    <strong>Official Plugins</strong>
                    <span>WooCommerce, WHMCS, SMM &amp; SDK</span>
                </div>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <button type="button" class="sp-link-item" onclick="load_content('Donate Us','<?php echo htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8'); ?>/donate','nav-item-donate-us')">
                <div>
                    <strong>Donate Us</strong>
                    <span>Support ongoing development</span>
                </div>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>
</div>
