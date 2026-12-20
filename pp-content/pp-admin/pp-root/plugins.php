<?php
if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit('Direct access not allowed');
}

// Admin role only.
if (($global_user_response['response'][0]['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. You need permission to perform this action. Please contact the admin.');
}

$pluginsDir = realpath(__DIR__ . '/../../../plugins') ?: (__DIR__ . '/../../../plugins');
$dlBase     = rtrim($site_url, '/') . '/' . ltrim($path_admin, '/') . '/plugins?pp_plugin_dl=';

$formatKb = static function (string $file) use ($pluginsDir): string {
    $path = $pluginsDir . DIRECTORY_SEPARATOR . $file;
    if (!is_file($path)) {
        return '';
    }
    return number_format(filesize($path) / 1024, 1) . ' KB';
};

$imgBase    = rtrim($site_url, '/') . '/assets/images/plugins/';
$pluginsList = [
    [
        'id'       => 'woocommerce',
        'name'     => 'WooCommerce',
        'category' => 'E-Commerce',
        'cat_key'  => 'ecommerce',
        'version'  => 'v2.0.2',
        'file'     => 'profess0rpay-woocommerce.zip',
        'size'     => $formatKb('profess0rpay-woocommerce.zip'),
        'desc'     => 'Classic & Checkout Blocks, HPOS compatible, auto webhook & return verify.',
        'status'   => 'ready',
        'icons'    => ['woocommerce.svg'],
    ],
    [
        'id'       => 'whmcs',
        'name'     => 'WHMCS',
        'category' => 'Billing & Hosting',
        'cat_key'  => 'billing',
        'version'  => 'v2.0.0',
        'file'     => 'profess0rpay-whmcs.zip',
        'size'     => $formatKb('profess0rpay-whmcs.zip'),
        'desc'     => 'WHMCS 7/8 gateway module with double-verified callback & invoice auto-credit.',
        'status'   => 'ready',
        'icons'    => ['whmcs.svg'],
    ],
    [
        'id'       => 'smm',
        'name'     => 'SMM Panel',
        'category' => 'SMM Panel',
        'cat_key'  => 'smm',
        'version'  => 'v2.0.0',
        'file'     => 'profess0rpay-smm.zip',
        'size'     => $formatKb('profess0rpay-smm.zip'),
        'desc'     => 'Automated add-funds initiator, SQL setup & verified callback for PHP SMM panels.',
        'status'   => 'ready',
        'icons'    => ['smm.svg'],
    ],
    [
        'id'       => 'sdk',
        'name'     => 'PHP & Node.js SDK',
        'category' => 'Developers',
        'cat_key'  => 'developers',
        'version'  => 'v2.0.0',
        'file'     => 'profess0rpay-sdk.zip',
        'size'     => $formatKb('profess0rpay-sdk.zip'),
        'desc'     => 'Zero-dependency PHP & Node.js clients with checkout & webhook examples.',
        'status'   => 'ready',
        'icons'    => ['sdk.svg'],
    ],
];

$readyCount = count(array_filter($pluginsList, static function ($p) {
    return $p['status'] === 'ready';
}));
?>
<style>
#plg-wrap{width:100%;max-width:none;margin:0;padding:8px 0 36px;font-family:inherit;color:var(--pp-dark-ink,#0f172a)}
.plg-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:22px}
.plg-title{margin:0 0 4px;font-size:26px;font-weight:800;letter-spacing:-.025em;color:var(--pp-dark-ink,#09090b)}
.plg-sub{margin:0;font-size:13.5px;color:var(--pp-dark-muted,#64748b)}
.plg-controls{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.plg-search-wrap{position:relative;display:flex;align-items:center}
.plg-search-wrap svg{position:absolute;left:12px;width:15px;height:15px;color:var(--pp-dark-muted,#94a3b8);pointer-events:none}
.plg-search{width:230px;height:38px;padding:0 12px 0 36px;border-radius:10px;border:1px solid var(--pp-dark-line,#e2e8f0);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-ink,#0f172a);font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s}
.plg-search:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.plg-filter{height:38px;padding:0 32px 0 12px;border-radius:10px;border:1px solid var(--pp-dark-line,#e2e8f0);background:var(--pp-dark-surface,#ffffff);color:var(--pp-dark-ink,#0f172a);font-size:13px;font-weight:500;outline:none;cursor:pointer}
.plg-filter:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}

.plg-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:22px}
.plg-card{display:flex;flex-direction:column;justify-content:space-between;gap:20px;border-radius:14px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff);padding:22px 24px;transition:border-color .15s,box-shadow .15s}
.plg-card:hover{border-color:var(--pp-dark-line-strong,#d4d4d8);box-shadow:0 4px 14px rgba(15,23,42,.05)}

.plg-top{display:flex;align-items:center;gap:14px}
.plg-ico{width:48px;height:48px;border-radius:11px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;background:var(--pp-dark-soft,#f8fafc);padding:8px}
.plg-ico img{width:100%;height:100%;object-fit:contain;display:block}
[data-bs-theme="dark"] .plg-ico{background:#ffffff}
.plg-meta{min-width:0;flex:1}
.plg-name{margin:0;font-size:16.5px;font-weight:700;color:var(--pp-dark-ink,#09090b);line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.plg-cat{margin:3px 0 0;font-size:11.5px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--pp-dark-muted,#71717a);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.plg-desc{margin:0;font-size:13.5px;line-height:1.55;color:var(--pp-dark-muted,#52525b)}

.plg-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;width:100%;height:40px;border-radius:9px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f4f4f5);color:var(--pp-dark-ink,#18181b);font-size:13.5px;font-weight:600;text-decoration:none;cursor:pointer;transition:background .14s,border-color .14s,color .14s}
.plg-btn:hover{background:#e4e4e7;border-color:#d4d4d8;color:#09090b;text-decoration:none}
.plg-btn svg{width:15px;height:15px;opacity:.8}

.plg-empty{display:none;text-align:center;padding:42px 16px;border-radius:12px;border:1px dashed var(--pp-dark-line,#d4d4d8);color:var(--pp-dark-muted,#64748b);font-size:13.5px;margin-bottom:20px}

.plg-tip{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:14px 18px;border-radius:12px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-surface,#ffffff)}
.plg-tip-txt{font-size:12.5px;color:var(--pp-dark-muted,#52525b);line-height:1.5;flex:1 1 360px}
.plg-tip-txt strong{color:var(--pp-dark-ink,#09090b)}
.plg-tip-links{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0}
.plg-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;border:1px solid var(--pp-dark-line,#e4e4e7);background:var(--pp-dark-soft,#f4f4f5);color:var(--pp-dark-ink,#18181b);font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;transition:background .14s,border-color .14s}
.plg-chip:hover{background:#e4e4e7;border-color:#d4d4d8;color:#09090b;text-decoration:none}

[data-bs-theme="dark"] .plg-card,
[data-bs-theme="dark"] .plg-tip,
[data-bs-theme="dark"] .plg-search,
[data-bs-theme="dark"] .plg-filter{background:var(--pp-dark-surface,#18181b);border-color:var(--pp-dark-line,#27272a)}
[data-bs-theme="dark"] .plg-card:hover{border-color:#3f3f46}
[data-bs-theme="dark"] .plg-btn,
[data-bs-theme="dark"] .plg-chip{background:rgba(255,255,255,.05);border-color:#27272a;color:#e4e4e7}
[data-bs-theme="dark"] .plg-btn:hover,
[data-bs-theme="dark"] .plg-chip:hover{background:rgba(255,255,255,.1);border-color:#3f3f46;color:#ffffff}

@media (max-width:1100px){.plg-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:600px){
  .plg-grid{grid-template-columns:1fr}
  .plg-search{width:100%}
  .plg-controls{width:100%}
  .plg-search-wrap{flex:1}
}
</style>

<div id="plg-wrap">
  <div class="plg-head">
    <div>
      <div class="page-pretitle">Developers<span class="pp-crumb-sep">&rsaquo;</span><span class="pp-crumb-cur">Plugins</span></div>
      <h1 class="plg-title">Plugins</h1>
      <p class="plg-sub">Download <?= (int) $readyCount ?> ready-to-use official integrations &amp; SDKs for Profess0rPay v2.0.</p>
    </div>
    <div class="plg-controls">
      <div class="plg-search-wrap">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" id="plg-search" class="plg-search" placeholder="Search plugins..." autocomplete="off">
      </div>
      <select id="plg-cat" class="plg-filter" aria-label="Filter by category">
        <option value="all">All</option>
        <option value="ecommerce">E-Commerce</option>
        <option value="billing">Billing &amp; Hosting</option>
        <option value="smm">SMM Panel</option>
        <option value="developers">Developers</option>
      </select>
    </div>
  </div>

  <div class="plg-grid" id="plg-grid">
    <?php foreach ($pluginsList as $p): ?>
      <div class="plg-card"
           title="<?= htmlspecialchars($p['desc'], ENT_QUOTES, 'UTF-8') ?>"
           data-name="<?= htmlspecialchars(strtolower($p['name'] . ' ' . $p['category'] . ' ' . $p['desc']), ENT_QUOTES, 'UTF-8') ?>"
           data-cat="<?= htmlspecialchars($p['cat_key'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="plg-top">
          <span class="plg-ico">
            <?php foreach ($p['icons'] as $ic): ?>
              <img src="<?= htmlspecialchars($imgBase . $ic, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
            <?php endforeach; ?>
          </span>
          <div class="plg-meta">
            <h3 class="plg-name"><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></h3>
            <div class="plg-cat"><?= htmlspecialchars($p['category'], ENT_QUOTES, 'UTF-8') ?><?= $p['size'] ? ' · ' . htmlspecialchars($p['size'], ENT_QUOTES, 'UTF-8') : '' ?></div>
          </div>
        </div>
        <p class="plg-desc"><?= htmlspecialchars($p['desc'], ENT_QUOTES, 'UTF-8') ?></p>
        <a class="plg-btn" href="<?= htmlspecialchars($dlBase . urlencode($p['id']), ENT_QUOTES, 'UTF-8') ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Download
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="plg-empty" id="plg-empty">No matching plugins found. Try a different keyword or category.</div>

  <div class="plg-tip">
    <div class="plg-tip-txt">
      <strong>Quick Setup:</strong> Generate a Brand API Key with <code>Create Payment</code> &amp; <code>Verify Payment</code> scopes and whitelist your store domain before testing.
    </div>
    <div class="plg-tip-links">
      <a href="javascript:void(0)" class="plg-chip" onclick="load_content('Brand Settings','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/brand-setting','nav-item-brand-setting')">API Keys</a>
      <a href="javascript:void(0)" class="plg-chip" onclick="load_content('Domains','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/domains','nav-item-domains')">Domains</a>
      <a href="javascript:void(0)" class="plg-chip" onclick="load_content('API Documentation','<?= htmlspecialchars($site_url.$path_admin, ENT_QUOTES, 'UTF-8') ?>/brand-setting/api-docs','nav-item-api-docs')">API Docs</a>
    </div>
  </div>
</div>

<script>
(function(){
  var q = document.getElementById('plg-search');
  var cat = document.getElementById('plg-cat');
  var cards = Array.prototype.slice.call(document.querySelectorAll('#plg-grid .plg-card'));
  var empty = document.getElementById('plg-empty');

  function applyFilter() {
    var term = (q.value || '').trim().toLowerCase();
    var c = cat.value || 'all';
    var shown = 0;
    cards.forEach(function(card){
      var matchTerm = !term || (card.getAttribute('data-name') || '').indexOf(term) !== -1;
      var matchCat = (c === 'all') || (card.getAttribute('data-cat') === c);
      var ok = matchTerm && matchCat;
      card.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    if (empty) empty.style.display = shown === 0 ? 'block' : 'none';
  }

  if (q) q.addEventListener('input', applyFilter);
  if (cat) cat.addEventListener('change', applyFilter);
})();
</script>
