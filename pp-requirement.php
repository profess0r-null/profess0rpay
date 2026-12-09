<?php
    if (!defined('Profess0rPay_INIT')) {
        http_response_code(403);
        exit('Direct access not allowed');
    }

    $reqList = is_array($requirements ?? null) ? $requirements : [];
    $totalReqs = count($reqList);
    $passedReqs = 0;
    $failedReqs = 0;

    foreach ($reqList as $r) {
        if (!empty($r['check'])) {
            $passedReqs++;
        } else {
            $failedReqs++;
        }
    }

    // Sort failed checks to the top
    usort($reqList, static function ($a, $b) {
        return ((int) (!empty($a['check']))) <=> ((int) (!empty($b['check'])));
    });

    $progressPct = $totalReqs > 0 ? (int) round(($passedReqs / $totalReqs) * 100) : 100;
    $allPassed = ($failedReqs === 0);

    $ppReqHint = static function (string $name): string {
        $lower = strtolower($name);
        if (strpos($lower, 'php') !== false) {
            return 'Switch to PHP 8.3 or 8.4 in cPanel → MultiPHP Manager or Select PHP Version.';
        }
        if (strpos($lower, 'curl') !== false) {
            return 'Enable the curl PHP extension in your hosting PHP selector or php.ini.';
        }
        if (strpos($lower, 'pdo') !== false) {
            return 'Enable pdo and pdo_mysql extensions in your PHP configuration.';
        }
        if (strpos($lower, 'imagick') !== false || strpos($lower, 'gd') !== false) {
            return 'Enable this image extension in cPanel → Select PHP Version → Extensions.';
        }
        if (strpos($lower, 'openssl') !== false || strpos($lower, 'fileinfo') !== false || strpos($lower, 'mbstring') !== false) {
            return 'Enable this PHP extension from your hosting panel or php.ini, then reload.';
        }
        return 'Update your server PHP configuration to satisfy this requirement, then re-check.';
    };

    $safeSiteUrl = htmlspecialchars((string) ($site_url ?? '/'), ENT_QUOTES, 'UTF-8');
    $safeFavicon = htmlspecialchars((string) ($professorpay_favicon ?? ''), ENT_QUOTES, 'UTF-8');
    $safeLogoLight = htmlspecialchars((string) ($professorpay_logo_light ?? ''), ENT_QUOTES, 'UTF-8');
    $safeLogoDark = htmlspecialchars((string) ($professorpay_logo_dark ?? $professorpay_logo_light ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script src="<?= $safeSiteUrl ?>assets/js/pp-theme.js?v=1"></script>
    <meta charset="utf-8">
    <meta name="author" content="Profess0rPay">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Requirements — Profess0rPay</title>
    <?php if ($safeFavicon !== '' && $safeFavicon !== '--'): ?>
    <link rel="shortcut icon" href="<?= $safeFavicon ?>">
    <?php endif; ?>
    <style>
        @import url("<?= $safeSiteUrl ?>assets/css/inter.css");

        :root {
            --bg: #f4f5f7;
            --surface: #ffffff;
            --surface-2: #fafafa;
            --border: #e4e4e7;
            --text: #09090b;
            --muted: #71717a;
            --brand: #0151f9;
            --brand-hover: #0043d1;
            --ok-bg: #f0fdf4;
            --ok-border: #bbf7d0;
            --ok-text: #15803d;
            --err-bg: #fef2f2;
            --err-border: #fecaca;
            --err-text: #dc2626;
            --code-bg: #f4f4f5;
            --shadow: 0 4px 20px rgba(9, 9, 11, 0.05);
        }

        [data-bs-theme="dark"] {
            --bg: #09090b;
            --surface: #111114;
            --surface-2: #18181b;
            --border: #27272a;
            --text: #f4f4f5;
            --muted: #a1a1aa;
            --brand: #2563eb;
            --brand-hover: #1d4ed8;
            --ok-bg: rgba(34, 197, 94, 0.1);
            --ok-border: rgba(34, 197, 94, 0.25);
            --ok-text: #4ade80;
            --err-bg: rgba(239, 68, 68, 0.1);
            --err-border: rgba(239, 68, 68, 0.28);
            --err-text: #f87171;
            --code-bg: #27272a;
            --shadow: 0 8px 28px rgba(0, 0, 0, 0.35);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter Var', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 16px 40px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .req-shell {
            width: min(780px, 100%);
        }

        .req-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
        }

        .req-brand img {
            height: 46px;
            display: block;
        }

        .logo-dark { display: none !important; }
        [data-bs-theme="dark"] .logo-light { display: none !important; }
        [data-bs-theme="dark"] .logo-dark { display: block !important; }

        .req-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .req-head {
            padding: 22px 24px 18px;
            border-bottom: 1px solid var(--border);
        }

        .req-head-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .req-title {
            font-size: 19px;
            font-weight: 700;
            letter-spacing: -0.015em;
            color: var(--text);
        }

        .req-sub {
            font-size: 13.5px;
            color: var(--muted);
            margin-top: 3px;
        }

        .summary-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid var(--ok-border);
            background: var(--ok-bg);
            color: var(--ok-text);
        }

        .summary-pill.has-error {
            border-color: var(--err-border);
            background: var(--err-bg);
            color: var(--err-text);
        }

        .req-progress-wrap {
            margin-top: 14px;
        }

        .req-progress-meta {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .req-progress-bar {
            height: 6px;
            border-radius: 999px;
            background: var(--code-bg);
            overflow: hidden;
        }

        .req-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--ok-text);
        }

        .req-progress-fill.has-error {
            background: var(--brand);
        }

        .req-body {
            padding: 20px 24px 22px;
        }

        .req-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .req-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 13px 15px;
            border-radius: 10px;
            background: var(--surface-2);
            border: 1px solid var(--border);
        }

        .req-item.is-failed {
            grid-column: 1 / -1;
            background: var(--err-bg);
            border-color: var(--err-border);
        }

        .req-item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .req-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
        }

        .req-meta {
            font-size: 12.2px;
            color: var(--muted);
            margin-top: 2px;
        }

        .req-meta code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11.8px;
            padding: 1px 5px;
            border-radius: 4px;
            background: var(--code-bg);
            color: var(--text);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .status-badge.ok {
            background: var(--ok-bg);
            color: var(--ok-text);
            border: 1px solid var(--ok-border);
        }

        .status-badge.err {
            background: var(--err-bg);
            color: var(--err-text);
            border: 1px solid var(--err-border);
        }

        .req-hint {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 8px 11px;
            border-radius: 8px;
            background: var(--surface);
            border: 1px solid var(--err-border);
            font-size: 12.5px;
            color: var(--text);
            line-height: 1.45;
        }

        .req-hint svg {
            flex-shrink: 0;
            margin-top: 2px;
            color: var(--err-text);
        }

        .req-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 14px 24px;
            border-top: 1px solid var(--border);
            background: var(--surface-2);
        }

        .req-footer-note {
            font-size: 12.5px;
            color: var(--muted);
        }

        .btn-recheck {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 38px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background: var(--brand);
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .btn-recheck:hover {
            background: var(--brand-hover);
        }

        @media (max-width: 640px) {
            .req-grid { grid-template-columns: 1fr; }
            .req-head, .req-body, .req-footer { padding-inline: 16px; }
            .btn-recheck { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="req-shell">
        <div class="req-brand">
            <?php if ($safeLogoLight !== ''): ?>
                <img src="<?= $safeLogoLight ?>" alt="Profess0rPay" class="logo-light">
                <img src="<?= $safeLogoDark ?>" alt="Profess0rPay" class="logo-dark">
            <?php else: ?>
                <strong style="font-size:24px;color:var(--brand);letter-spacing:-0.02em;">profess0rpay</strong>
            <?php endif; ?>
        </div>

        <div class="req-card">
            <div class="req-head">
                <div class="req-head-top">
                    <div>
                        <h1 class="req-title">System Requirements Check</h1>
                        <p class="req-sub">
                            <?php if ($allPassed): ?>
                                All server requirements are satisfied. Your environment is ready.
                            <?php else: ?>
                                <?= $failedReqs ?> <?= $failedReqs === 1 ? 'requirement needs' : 'requirements need' ?> attention before Profess0rPay can run.
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="summary-pill <?= $allPassed ? '' : 'has-error' ?>">
                        <?php if ($allPassed): ?>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            All Passed
                        <?php else: ?>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                            <?= $failedReqs ?> Action Required
                        <?php endif; ?>
                    </span>
                </div>

                <div class="req-progress-wrap">
                    <div class="req-progress-meta">
                        <span>Server Compatibility</span>
                        <span><?= $passedReqs ?> / <?= $totalReqs ?> passed (<?= $progressPct ?>%)</span>
                    </div>
                    <div class="req-progress-bar">
                        <div class="req-progress-fill <?= $allPassed ? '' : 'has-error' ?>" style="width: <?= $progressPct ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="req-body">
                <div class="req-grid">
                    <?php foreach ($reqList as $req):
                        $ok = !empty($req['check']);
                        $name = htmlspecialchars((string) ($req['name'] ?? 'Requirement'), ENT_QUOTES, 'UTF-8');
                        $required = htmlspecialchars((string) ($req['required'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $current = htmlspecialchars((string) ($req['current'] ?? ''), ENT_QUOTES, 'UTF-8');
                    ?>
                        <div class="req-item <?= $ok ? '' : 'is-failed' ?>">
                            <div class="req-item-row">
                                <div>
                                    <div class="req-name"><?= $name ?></div>
                                    <div class="req-meta">
                                        Required: <code><?= $required ?></code> &middot; Current: <code><?= $current ?></code>
                                    </div>
                                </div>
                                <?php if ($ok): ?>
                                    <span class="status-badge ok">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        Passed
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge err">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                        Failed
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if (!$ok): ?>
                                <div class="req-hint">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
                                    <span><strong>How to fix:</strong> <?= htmlspecialchars($ppReqHint((string) ($req['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="req-footer">
                <span class="req-footer-note">PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?> &bull; Profess0rPay</span>
                <button type="button" class="btn-recheck" onclick="window.location.reload()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                    Re-check Requirements
                </button>
            </div>
        </div>
    </div>
</body>
</html>
