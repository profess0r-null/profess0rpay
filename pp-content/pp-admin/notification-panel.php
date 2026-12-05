<?php if (!defined('Profess0rPay_INIT')) { http_response_code(403); exit; } ?>
<style>
#notification-center.nc-drawer{
    --nc-text:#101828;
    --nc-text-2:#475467;
    --nc-text-3:#667085;
    --nc-text-4:#98a2b3;
    --nc-line:#eaecf0;
    --nc-line-soft:#f2f4f7;
    --nc-hover:#f9fafb;
    --nc-accent:#2563eb;
    --nc-bg:#ffffff;
    position:fixed;
    top:0;
    right:0;
    bottom:0;
    left:auto;
    box-sizing:border-box;
    border:0;
    border-left:1px solid var(--nc-line);
    border-radius:0;
    padding:0;
    margin:0;
    width:420px;
    max-width:100vw;
    height:auto;
    min-height:100%;
    max-height:none;
    background:var(--nc-bg);
    color:var(--nc-text);
    box-shadow:0 0 0 1px rgba(16,24,40,.02),-24px 0 48px -12px rgba(16,24,40,.18);
    overflow:hidden;
    font-family:var(--tblr-font-sans-serif,"Inter Var",Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif);
    font-feature-settings:"cv11","ss01";
    -webkit-font-smoothing:antialiased;
    display:none;
    flex-direction:column;
}
#notification-center.nc-drawer[open]{display:flex;animation:ncIn .24s cubic-bezier(.32,.72,0,1)}
#notification-center.nc-drawer.is-closing{animation:ncOut .22s cubic-bezier(.32,.72,0,1) forwards;pointer-events:none}
#notification-center.nc-drawer::backdrop{background:rgba(16,24,40,.32);animation:ncFade .24s ease}
#notification-center.nc-drawer.is-closing::backdrop{animation:ncFadeOut .22s ease forwards}
@keyframes ncIn{from{transform:translateX(100%)}to{transform:translateX(0)}}
@keyframes ncOut{from{transform:translateX(0)}to{transform:translateX(100%)}}
@keyframes ncFade{from{opacity:0}to{opacity:1}}
@keyframes ncFadeOut{from{opacity:1}to{opacity:0}}
#notification-center *{box-sizing:border-box}
#notification-center button{font-family:inherit}
#notification-center :focus-visible{outline:2px solid var(--nc-accent);outline-offset:2px;border-radius:6px}

.nc-view{display:flex;flex-direction:column;height:100%;min-height:0}
.nc-view[hidden]{display:none!important}

/* ---------- Header ---------- */
.nc-head{
    height:60px;
    padding:0 12px 0 24px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-shrink:0;
}
.nc-head h3{margin:0;font-size:16px;font-weight:600;letter-spacing:-.011em;color:var(--nc-text)}
.nc-head-actions{display:flex;align-items:center;gap:2px;position:relative}
.nc-icon-btn{
    width:34px;height:34px;
    border:0;border-radius:8px;
    background:transparent;
    color:var(--nc-text-3);
    display:grid;place-items:center;
    cursor:pointer;padding:0;
    transition:background .15s,color .15s;
}
.nc-icon-btn:hover,.nc-icon-btn[aria-expanded=true]{background:var(--nc-line-soft);color:var(--nc-text)}
.nc-icon-btn svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}

/* Overflow menu */
.nc-menu{
    position:absolute;top:40px;right:36px;z-index:5;
    min-width:190px;padding:4px;
    background:var(--nc-bg);
    border:1px solid var(--nc-line);
    border-radius:10px;
    box-shadow:0 12px 24px -6px rgba(16,24,40,.14),0 4px 8px -4px rgba(16,24,40,.06);
}
.nc-menu[hidden]{display:none}
.nc-menu button{
    display:flex;align-items:center;gap:10px;width:100%;
    border:0;background:none;border-radius:6px;
    padding:8px 10px;
    font-size:13px;font-weight:500;color:var(--nc-text-2);
    text-align:left;cursor:pointer;
}
.nc-menu button:hover{background:var(--nc-hover);color:var(--nc-text)}
.nc-menu button svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
.nc-menu .nc-menu-danger{color:#d92d20}
.nc-menu .nc-menu-danger:hover{background:#fef3f2;color:#b42318}
.nc-menu hr{border:0;border-top:1px solid var(--nc-line-soft);margin:4px 0}

/* Search */
.nc-search{padding:0 24px 12px;flex-shrink:0}
.nc-search[hidden]{display:none!important}
.nc-search-field{position:relative}
.nc-search-field svg{position:absolute;left:11px;top:50%;width:15px;height:15px;transform:translateY(-50%);fill:none;stroke:var(--nc-text-4);stroke-width:1.8;stroke-linecap:round;pointer-events:none}
.nc-search-input{
    width:100%;height:36px;
    border:1px solid var(--nc-line);border-radius:8px;
    padding:0 12px 0 34px;
    font:inherit;font-size:13.5px;color:var(--nc-text);
    background:var(--nc-bg);
    box-shadow:0 1px 2px rgba(16,24,40,.04);
    transition:border-color .15s,box-shadow .15s;
}
.nc-search-input::placeholder{color:var(--nc-text-4)}
.nc-search-input:focus{outline:0;border-color:#84adff;box-shadow:0 0 0 3px rgba(37,99,235,.12)}

/* Tabs + mark all */
.nc-bar{
    display:flex;align-items:center;justify-content:space-between;gap:12px;
    padding:0 24px;
    border-bottom:1px solid var(--nc-line);
    flex-shrink:0;
}
.nc-tabs{display:flex;gap:20px}
.nc-tabs button{
    position:relative;
    border:0;background:none;
    padding:10px 0 11px;
    font-size:13.5px;font-weight:500;color:var(--nc-text-3);
    cursor:pointer;
    display:inline-flex;align-items:center;gap:7px;
    transition:color .15s;
}
.nc-tabs button:hover{color:var(--nc-text)}
.nc-tabs button[aria-selected=true]{color:var(--nc-text)}
.nc-tabs button[aria-selected=true]::after{
    content:"";position:absolute;left:0;right:0;bottom:-1px;height:2px;
    background:var(--nc-text);border-radius:2px;
}
.nc-count{
    min-width:20px;height:20px;padding:0 6px;
    border-radius:999px;
    display:inline-grid;place-items:center;
    background:var(--nc-line-soft);color:var(--nc-text-2);
    font-size:11.5px;font-weight:600;font-variant-numeric:tabular-nums;
}
.nc-count[hidden]{display:none}
.nc-mark-all{
    border:0;background:none;padding:6px 0;
    font-size:13px;font-weight:500;color:var(--nc-accent);
    cursor:pointer;white-space:nowrap;
}
.nc-mark-all:hover:not(:disabled){text-decoration:underline;text-underline-offset:3px}
.nc-mark-all:disabled{color:var(--nc-text-4);cursor:default}

.nc-error{margin:12px 24px 0;padding:10px 12px;border-radius:8px;background:#fef3f2;border:1px solid #fecdca;color:#b42318;font-size:13px;flex-shrink:0}

/* ---------- List ---------- */
.nc-list,.nc-detail{
    scrollbar-width:thin;
    scrollbar-color:rgba(15,23,42,.18) transparent;
}
.nc-list{
    flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;
}
.nc-list::-webkit-scrollbar,.nc-detail::-webkit-scrollbar{width:5px}
.nc-list::-webkit-scrollbar-track,.nc-detail::-webkit-scrollbar-track{background:transparent;margin:6px 0}
.nc-list::-webkit-scrollbar-thumb,.nc-detail::-webkit-scrollbar-thumb{
    background:rgba(15,23,42,.16);
    border-radius:999px;
}
.nc-list::-webkit-scrollbar-thumb:hover,.nc-detail::-webkit-scrollbar-thumb:hover{background:rgba(15,23,42,.34)}
[data-bs-theme=dark] .nc-list,[data-bs-theme=dark] .nc-detail{scrollbar-color:rgba(255,255,255,.18) transparent}
[data-bs-theme=dark] .nc-list::-webkit-scrollbar-thumb,[data-bs-theme=dark] .nc-detail::-webkit-scrollbar-thumb{background:rgba(255,255,255,.16)}
[data-bs-theme=dark] .nc-list::-webkit-scrollbar-thumb:hover,[data-bs-theme=dark] .nc-detail::-webkit-scrollbar-thumb:hover{background:rgba(255,255,255,.34)}

.nc-group{
    padding:16px 24px 6px;
    font-size:12px;font-weight:500;color:var(--nc-text-4);
}
.nc-item{
    position:relative;
    display:grid;
    grid-template-columns:36px 1fr;
    gap:12px;
    padding:12px 24px;
    cursor:pointer;
    transition:background .12s;
}
.nc-item:hover{background:var(--nc-hover)}
.nc-item:not(.unread) .nc-avatar{opacity:.78;transition:opacity .15s}
.nc-item:not(.unread):hover .nc-avatar{opacity:1}
.nc-item.unread{background:#f5f8ff}
.nc-item.unread:hover{background:#edf3ff}
[data-bs-theme=dark] .nc-item.unread{background:rgba(82,139,255,.09)}
[data-bs-theme=dark] .nc-item.unread:hover{background:rgba(82,139,255,.14)}
.nc-item + .nc-item::before{
    content:"";position:absolute;top:0;left:72px;right:24px;height:1px;background:var(--nc-line-soft);
}
.nc-avatar{
    width:36px;height:36px;border-radius:999px;
    display:grid;place-items:center;
    background:#f1f5f9;
    border:1px solid #e2e8f0;
    color:#475569;
    flex-shrink:0;
}
.nc-avatar svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round}
.nc-avatar.tone-blue{background:#eff6ff;border-color:#dbeafe;color:#2563eb}
.nc-avatar.tone-green{background:#ecfdf5;border-color:#d1fae5;color:#059669}
.nc-avatar.tone-amber{background:#fffbeb;border-color:#fde68a;color:#d97706}
.nc-avatar.tone-orange{background:#fff7ed;border-color:#fed7aa;color:#ea580c}
.nc-avatar.tone-red{background:#fef2f2;border-color:#fecaca;color:#dc2626}
.nc-avatar.tone-indigo{background:#eef2ff;border-color:#e0e7ff;color:#4f46e5}
.nc-avatar.tone-purple{background:#f5f3ff;border-color:#ede9fe;color:#7c3aed}
.nc-avatar.tone-teal{background:#ecfeff;border-color:#cffafe;color:#0891b2}
[data-bs-theme=dark] .nc-avatar{background:#1e293b;border-color:#334155;color:#94a3b8}
[data-bs-theme=dark] .nc-avatar.tone-blue{background:rgba(37,99,235,.16);border-color:rgba(96,165,250,.28);color:#60a5fa}
[data-bs-theme=dark] .nc-avatar.tone-green{background:rgba(16,185,129,.16);border-color:rgba(52,211,153,.28);color:#34d399}
[data-bs-theme=dark] .nc-avatar.tone-amber{background:rgba(245,158,11,.16);border-color:rgba(251,191,36,.28);color:#fbbf24}
[data-bs-theme=dark] .nc-avatar.tone-orange{background:rgba(234,88,12,.16);border-color:rgba(251,146,60,.28);color:#fb923c}
[data-bs-theme=dark] .nc-avatar.tone-red{background:rgba(239,68,68,.16);border-color:rgba(248,113,113,.28);color:#f87171}
[data-bs-theme=dark] .nc-avatar.tone-indigo{background:rgba(99,102,241,.18);border-color:rgba(129,140,248,.3);color:#818cf8}
[data-bs-theme=dark] .nc-avatar.tone-purple{background:rgba(139,92,246,.18);border-color:rgba(167,139,250,.3);color:#a78bfa}
[data-bs-theme=dark] .nc-avatar.tone-teal{background:rgba(6,182,212,.16);border-color:rgba(34,211,238,.28);color:#22d3ee}

.nc-body{min-width:0;padding-top:1px}
.nc-row{display:flex;align-items:baseline;gap:10px}
.nc-title{
    flex:1;min-width:0;
    font-size:14px;font-weight:500;line-height:20px;color:var(--nc-text-2);
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.nc-item.unread .nc-title{color:var(--nc-text);font-weight:600}
.nc-time{flex-shrink:0;font-size:12px;color:var(--nc-text-4);font-variant-numeric:tabular-nums}
.nc-item.unread .nc-time{color:var(--nc-accent);font-weight:500}
.nc-message{
    margin-top:2px;
    font-size:13px;line-height:19px;color:var(--nc-text-3);
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
    word-break:break-word;
}
.nc-item.unread .nc-message{color:var(--nc-text-2)}
.nc-message strong{font-weight:600;color:var(--nc-text-2)}
.nc-unread-dot{
    position:absolute;top:50%;right:9px;
    width:7px;height:7px;margin-top:-3.5px;border-radius:999px;
    background:var(--nc-accent);
    box-shadow:0 0 0 3px rgba(37,99,235,.14);
}

.nc-more{display:block;width:calc(100% - 48px);margin:12px 24px 20px;height:36px;border:1px solid var(--nc-line);border-radius:8px;background:var(--nc-bg);font-size:13px;font-weight:500;color:var(--nc-text-2);cursor:pointer;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.nc-more:hover{background:var(--nc-hover);color:var(--nc-text)}
.nc-more:disabled{opacity:.6;cursor:default}
.nc-end{padding:20px 24px 28px;text-align:center;font-size:12px;color:var(--nc-text-4)}

.nc-empty{padding:72px 32px;text-align:center}
.nc-empty-ico{width:48px;height:48px;margin:0 auto 16px;border-radius:999px;background:var(--nc-line-soft);color:var(--nc-text-3);display:grid;place-items:center}
.nc-empty-ico svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
.nc-empty strong{display:block;font-size:15px;font-weight:600;color:var(--nc-text);margin-bottom:4px}
.nc-empty span{font-size:13.5px;color:var(--nc-text-3)}

.nc-skel{padding:14px 24px;display:grid;grid-template-columns:36px 1fr;gap:12px}
.nc-skel i{display:block;border-radius:6px;background:linear-gradient(90deg,#f2f4f7 25%,#eaecf0 37%,#f2f4f7 63%);background-size:400% 100%;animation:ncShimmer 1.3s ease infinite}
.nc-skel .a{width:36px;height:36px;border-radius:999px}
.nc-skel .l1{height:12px;width:55%;margin:4px 0 8px}
.nc-skel .l2{height:10px;width:85%}
@keyframes ncShimmer{0%{background-position:100% 50%}100%{background-position:0 50%}}

/* ---------- Detail ---------- */
.nc-back{
    display:inline-flex;align-items:center;gap:6px;
    height:34px;padding:0 10px 0 6px;margin-left:-12px;
    border:0;border-radius:8px;background:none;
    font-size:13.5px;font-weight:500;color:var(--nc-text-2);cursor:pointer;
}
.nc-back:hover{background:var(--nc-line-soft);color:var(--nc-text)}
.nc-back svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.nc-detail{flex:1;min-height:0;overflow-y:auto;padding:12px 24px 32px;border-top:1px solid var(--nc-line)}
.nc-detail-kind{display:flex;align-items:center;gap:10px;margin:12px 0 16px}
.nc-detail-kind .nc-avatar{width:32px;height:32px}
.nc-detail-kind .nc-avatar svg{width:15px;height:15px}
.nc-detail-kind span{font-size:13px;font-weight:500;color:var(--nc-text-3)}
.nc-detail h2{margin:0 0 6px;font-size:20px;line-height:28px;font-weight:600;letter-spacing:-.017em;color:var(--nc-text);word-break:break-word}
.nc-detail time{display:block;font-size:13px;color:var(--nc-text-4);margin-bottom:24px}
.nc-detail-text{font-size:14.5px;line-height:1.7;color:var(--nc-text-2);word-break:break-word}
.nc-detail-text p{margin:0 0 14px}
.nc-detail-text p:last-child{margin:0}
.nc-detail-text ul{margin:0 0 14px;padding-left:20px}
.nc-detail-text li{margin-bottom:6px;padding-left:2px}
.nc-detail-text a{color:var(--nc-accent);text-decoration:underline;text-underline-offset:3px;text-decoration-color:rgba(37,99,235,.35);word-break:break-all}
.nc-detail-text a:hover{text-decoration-color:currentColor}
.nc-facts{margin:0 0 4px;border:1px solid var(--nc-line);border-radius:10px;overflow:hidden}
.nc-facts div{display:flex;justify-content:space-between;gap:16px;padding:11px 14px;font-size:13.5px}
.nc-facts div + div{border-top:1px solid var(--nc-line-soft)}
.nc-facts dt{color:var(--nc-text-3);font-weight:400;margin:0}
.nc-facts dd{margin:0;color:var(--nc-text);font-weight:500;text-align:right;word-break:break-all;font-variant-numeric:tabular-nums}
.nc-facts dd.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12.5px;font-weight:500}

.nc-detail-foot{
    display:flex;align-items:center;justify-content:space-between;gap:12px;
    padding:16px 24px calc(16px + env(safe-area-inset-bottom,0px));
    border-top:1px solid var(--nc-line);
    flex-shrink:0;
}
.nc-btn{
    height:38px;padding:0 16px;border-radius:8px;
    font-size:14px;font-weight:600;cursor:pointer;
    border:1px solid var(--nc-line);background:var(--nc-bg);color:var(--nc-text-2);
    box-shadow:0 1px 2px rgba(16,24,40,.05);
    transition:background .15s,border-color .15s;
}
.nc-btn:hover{background:var(--nc-hover);color:var(--nc-text)}
.nc-btn-primary{background:var(--nc-accent);border-color:var(--nc-accent);color:#fff}
.nc-btn-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.nc-btn-text{border-color:transparent;background:none;box-shadow:none;padding:0 4px;color:var(--nc-text-3);font-weight:500}
.nc-btn-text:hover{background:none;color:#d92d20}

@media (max-width:640px){
    #notification-center.nc-drawer{left:auto!important;right:0!important;top:0!important;bottom:0!important;width:min(92vw,420px)!important;max-width:92vw!important;height:auto!important;min-height:100%!important;max-height:none!important;margin:0!important}
    .nc-head{padding:0 10px 0 16px}
    .nc-bar,.nc-search{padding-left:16px;padding-right:16px}
    .nc-item{padding:12px 24px 12px 16px}
    .nc-unread-dot{right:10px}
    .nc-item + .nc-item::before{left:64px;right:16px}
    .nc-group{padding-left:16px;padding-right:16px}
    .nc-detail{padding:12px 16px 28px}
    .nc-detail-foot{padding-left:16px;padding-right:16px}
    .nc-menu{right:16px}
}

/* ---------- Dark ---------- */
[data-bs-theme=dark] #notification-center.nc-drawer{
    --nc-text:#f5f5f6;--nc-text-2:#cecfd2;--nc-text-3:#94969c;--nc-text-4:#85888e;
    --nc-line:#22262f;--nc-line-soft:#1f242f;--nc-hover:#161b26;--nc-accent:#528bff;--nc-bg:#0c111d;
}
[data-bs-theme=dark] .nc-skel i{background:linear-gradient(90deg,#161b26 25%,#1f242f 37%,#161b26 63%);background-size:400% 100%}
</style>

<dialog id="notification-center" class="nc-drawer" aria-label="Notifications">
    <section id="nc-list-view" class="nc-view">
        <header class="nc-head">
            <h3>Notifications</h3>
            <div class="nc-head-actions">
                <button type="button" class="nc-icon-btn" id="nc-search-toggle" aria-label="Search" title="Search">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
                <button type="button" class="nc-icon-btn" id="nc-menu-toggle" aria-label="More options" aria-haspopup="true" aria-expanded="false" title="More">
                    <svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>
                </button>
                <button type="button" class="nc-icon-btn" id="nc-close-drawer" aria-label="Close" title="Close">
                    <svg viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
                <div class="nc-menu" id="nc-menu" role="menu" hidden>
                    <button type="button" role="menuitem" id="nc-restore-all">
                        <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                        Restore dismissed
                    </button>
                    <hr>
                    <button type="button" role="menuitem" class="nc-menu-danger" id="nc-clear-all">
                        <svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                        Clear all notifications
                    </button>
                </div>
            </div>
        </header>
        <div class="nc-search" id="nc-search-wrap" hidden>
            <div class="nc-search-field">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="search" id="nc-search" class="nc-search-input" placeholder="Search notifications" aria-label="Search notifications" autocomplete="off">
            </div>
        </div>
        <div class="nc-bar">
            <div class="nc-tabs" role="tablist">
                <button type="button" role="tab" aria-selected="true" data-nc-tab="all">All</button>
                <button type="button" role="tab" aria-selected="false" data-nc-tab="unread">Unread <span class="nc-count" id="nc-count-pill" hidden>0</span></button>
            </div>
            <button type="button" class="nc-mark-all" id="nc-read-all">Mark all as read</button>
        </div>
        <div class="nc-error" id="nc-error" role="status" hidden></div>
        <div class="nc-list" id="notification-list" aria-live="polite"></div>
    </section>

    <section id="nc-detail-view" class="nc-view" hidden>
        <header class="nc-head">
            <button type="button" class="nc-back" id="nc-detail-back">
                <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
                Notifications
            </button>
            <button type="button" class="nc-icon-btn" id="nc-close-detail" aria-label="Close" title="Close">
                <svg viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </header>
        <article class="nc-detail" id="nc-detail-content"></article>
        <footer class="nc-detail-foot" id="nc-detail-foot"></footer>
    </section>
</dialog>
