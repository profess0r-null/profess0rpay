<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

function ppTelegramParseChatIds(string $raw): array
{
    $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];
    $valid = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '' || $p === '--') continue;
        if (preg_match('/^(-?\d{5,20}|@[A-Za-z0-9_]{5,64})$/', $p)) {
            $valid[$p] = $p;
        }
    }
    return array_values($valid);
}

function ppTelegramIsChatAuthorized(string $allowedRaw, string $chatId, string $chatUser, string $fromId = ''): bool
{
    $allowed = ppTelegramParseChatIds($allowedRaw);
    if (empty($allowed)) return false;
    foreach ($allowed as $entry) {
        if ($chatId !== '' && $chatId === $entry) return true;
        if ($fromId !== '' && $fromId === $entry) return true;
        if ($chatUser !== '' && strcasecmp($chatUser, $entry) === 0) return true;
    }
    return false;
}

function ppTelegramApiCall(string $botToken, string $method, array $payload, bool $isMultipart = false): array
{
    static $sharedCh = null;
    $url = 'https://api.telegram.org/bot' . $botToken . '/' . $method;
    if ($isMultipart) {
        $ch = curl_init($url);
        if ($ch === false) return ['ok' => false, 'description' => 'Could not initialize cURL.'];
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2TLS,
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        if ($sharedCh === null) {
            $sharedCh = curl_init();
            if ($sharedCh === false) return ['ok' => false, 'description' => 'Could not initialize cURL.'];
        }
        curl_setopt_array($sharedCh, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2TLS,
            CURLOPT_TCP_KEEPALIVE => 1,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $raw = curl_exec($sharedCh);
        $err = curl_error($sharedCh);
    }

    if ($raw === false) {
        return ['ok' => false, 'description' => $err !== '' ? $err : 'Network error'];
    }
    $decoded = json_decode((string)$raw, true);
    return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Invalid Telegram response'];
}

function ppTelegramApiParallel(string $botToken, array $calls): array
{
    if (empty($calls)) return [];
    if (count($calls) === 1) {
        $k = array_key_first($calls);
        return [$k => ppTelegramApiCall($botToken, $calls[$k]['method'], $calls[$k]['payload'])];
    }
    $mh = curl_multi_init();
    $handles = [];
    foreach ($calls as $key => $call) {
        $ch = curl_init('https://api.telegram.org/bot' . $botToken . '/' . $call['method']);
        if ($ch === false) continue;
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2TLS,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($call['payload'], JSON_UNESCAPED_UNICODE),
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }
    $running = null;
    do {
        $status = curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.05);
    } while ($running && $status === CURLM_OK);

    $results = [];
    foreach ($handles as $key => $ch) {
        $raw = curl_multi_getcontent($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $results[$key] = is_array($decoded) ? $decoded : ['ok' => false];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $results;
}

function ppTelegramSyncWebhook(string $brandId, string $siteUrl, bool $enable, ?string $overrideToken = null): array
{
    $botToken = trim((string)($overrideToken ?? get_env('telegram_bot_token', $brandId, '')));
    if ($botToken === '' || $botToken === '--' || !preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $botToken)) {
        return ['ok' => false, 'error' => 'Valid Bot Token is required to configure webhook.'];
    }

    if (!$enable) {
        $res = ppTelegramApiCall($botToken, 'deleteWebhook', ['drop_pending_updates' => false]);
        set_env('telegram_webhook_active', '0', $brandId);
        return ['ok' => !empty($res['ok']), 'error' => (string)($res['description'] ?? '')];
    }

    $base = rtrim($siteUrl, '/');
    if (stripos($base, 'https://') !== 0) {
        return ['ok' => false, 'error' => 'Telegram 2-Way Webhook requires an HTTPS site URL (cannot register on http://localhost).'];
    }

    $secret = trim((string)get_env('telegram_webhook_secret', $brandId, ''));
    if ($secret === '' || $secret === '--' || strlen($secret) < 24) {
        $secret = bin2hex(random_bytes(24));
        set_env('telegram_webhook_secret', $secret, $brandId);
    }

    $webhookUrl = $base . '/api/telegram-webhook/' . rawurlencode($brandId);
    $res = ppTelegramApiCall($botToken, 'setWebhook', [
        'url' => $webhookUrl,
        'secret_token' => $secret,
        'allowed_updates' => ['message', 'callback_query'],
        'drop_pending_updates' => false,
    ]);

    if (!empty($res['ok'])) {
        set_env('telegram_webhook_active', '1', $brandId);
        // Register clean slash command menu in Telegram
        ppTelegramApiCall($botToken, 'setMyCommands', [
            'commands' => [
                ['command' => 'menu',    'description' => 'Open main dashboard & quick actions'],
                ['command' => 'pending', 'description' => 'View pending payments waiting for review'],
                ['command' => 'recent',  'description' => 'View latest transactions'],
                ['command' => 'stats',   'description' => 'Today & monthly revenue summary'],
                ['command' => 'find',    'description' => 'Search by Ref, TrxID, phone, or email'],
            ],
        ]);
        return ['ok' => true, 'url' => $webhookUrl];
    }
    set_env('telegram_webhook_active', '0', $brandId);
    return ['ok' => false, 'error' => (string)($res['description'] ?? 'Telegram rejected setWebhook.')];
}

function ppTgEsc(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function ppTgBrandContext(string $brandId): array
{
    static $cache = [];
    if (isset($cache[$brandId])) return $cache[$brandId];
    global $db_prefix;
    $name = 'Profess0rPay';
    $tz   = 'Asia/Dhaka';
    $row  = [];
    $res  = json_decode(getData($db_prefix . 'brands', 'WHERE brand_id = :bid', '* FROM', [':bid' => $brandId]), true);
    if (!empty($res['status']) && !empty($res['response'][0])) {
        $row = $res['response'][0];
        $bn = trim((string)($row['name'] ?? ''));
        if ($bn !== '' && $bn !== '--') {
            $name = $bn;
        } elseif (!empty($row['identify_name'])) {
            $name = (string)$row['identify_name'];
        }
        $btz = trim((string)($row['timezone'] ?? ''));
        if ($btz !== '' && $btz !== '--') $tz = $btz;
    }
    return $cache[$brandId] = ['name' => $name, 'tz' => $tz, 'row' => $row];
}

function ppTgGatewayMap(string $brandId): array
{
    static $cache = [];
    if (isset($cache[$brandId])) return $cache[$brandId];
    global $db_prefix;
    $map = [];
    $res = json_decode(getData($db_prefix . 'gateways', 'WHERE brand_id = :bid', 'gateway_id, name FROM', [':bid' => $brandId]), true);
    if (!empty($res['status']) && !empty($res['response'])) {
        foreach ($res['response'] as $g) {
            $gid = (string)($g['gateway_id'] ?? '');
            if ($gid !== '') $map[$gid] = (string)($g['name'] ?? $gid);
        }
    }
    return $cache[$brandId] = $map;
}

function ppTgStatusBadge(string $status): string
{
    $s = strtolower(trim($status));
    if ($s === 'completed') return '✅ Completed';
    if ($s === 'pending')   return '🟡 Pending Review';
    if ($s === 'canceled' || $s === 'cancelled' || $s === 'rejected') return '❌ Canceled';
    if ($s === 'initiated') return '⚪ Initiated';
    return '🔹 ' . ucfirst($s !== '' ? $s : 'Unknown');
}

function ppTgFmtAmount($v): string
{
    $n = (float)money_round($v ?? 0, 2);
    return (floor($n) == $n) ? number_format($n, 0, '.', ',') : number_format($n, 2, '.', ',');
}

function ppTgSendOrEdit(string $botToken, string $chatId, int $msgId, string $html, array $keyboard = [], bool $isPhotoMsg = false, string $cbId = '', string $cbText = ''): array
{
    $payload = [
        'chat_id' => $chatId,
        'text' => $html,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
        'reply_markup' => ['inline_keyboard' => $keyboard],
    ];

    if ($msgId > 0 && !$isPhotoMsg) {
        $payload['message_id'] = $msgId;
        if ($cbId !== '') {
            $cbPayload = ['callback_query_id' => $cbId];
            if ($cbText !== '') $cbPayload['text'] = $cbText;
            $batch = ppTelegramApiParallel($botToken, [
                'cb'   => ['method' => 'answerCallbackQuery', 'payload' => $cbPayload],
                'edit' => ['method' => 'editMessageText',     'payload' => $payload],
            ]);
            $res = $batch['edit'] ?? ['ok' => false];
            if (!empty($res['ok']) || stripos((string)($res['description'] ?? ''), 'message is not modified') !== false) {
                return $res;
            }
        } else {
            $res = ppTelegramApiCall($botToken, 'editMessageText', $payload);
            if (!empty($res['ok']) || stripos((string)($res['description'] ?? ''), 'message is not modified') !== false) {
                return $res;
            }
        }
    }

    if ($msgId > 0 && $isPhotoMsg) {
        $delRes = ppTelegramApiCall($botToken, 'deleteMessage', [
            'chat_id'    => $chatId,
            'message_id' => $msgId,
        ]);
        if (empty($delRes['ok'])) {
            error_log('PP Telegram deleteMessage (photo->text) failed: ' . json_encode($delRes));
        }
    }

    unset($payload['message_id']);
    $calls = ['send' => ['method' => 'sendMessage', 'payload' => $payload]];
    if ($cbId !== '') {
        $cbPayload = ['callback_query_id' => $cbId];
        if ($cbText !== '') $cbPayload['text'] = $cbText;
        $calls['cb'] = ['method' => 'answerCallbackQuery', 'payload' => $cbPayload];
    }
    $batch = ppTelegramApiParallel($botToken, $calls);
    return $batch['send'] ?? ['ok' => false];
}

function ppTgFormatSource(string $source): string
{
    $s = strtolower(trim($source));
    $map = [
        'payment-link-default' => 'Default Payment Link',
        'payment-link'         => 'Payment Link',
        'api'                  => 'API Checkout',
        'invoice'              => 'Invoice',
        'manual'               => 'Manual',
    ];
    if (isset($map[$s])) return $map[$s];
    return $s !== '' ? ucwords(str_replace(['-', '_'], ' ', $s)) : 'API Checkout';
}

function ppTgBuildMenu(string $brandId): array
{
    global $db_prefix;
    $pdo = connectDatabase();
    $b   = ppTgBrandContext($brandId);

    $stmtP = $pdo->prepare("SELECT COUNT(*) FROM `{$db_prefix}transaction` WHERE brand_id = ? AND status = 'pending'");
    $stmtP->execute([$brandId]);
    $pendingCnt = (int)$stmtP->fetchColumn();

    $tzObj = new DateTimeZone($b['tz']);
    $todayStartLocal = new DateTime('today 00:00:00', $tzObj);
    $todayStartUtc   = (clone $todayStartLocal)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

    $stmtT = $pdo->prepare("SELECT currency, COUNT(*) AS cnt, SUM(amount + processing_fee - discount_amount) AS rev
                            FROM `{$db_prefix}transaction`
                            WHERE brand_id = ? AND status = 'completed' AND created_date >= ?
                            GROUP BY currency");
    $stmtT->execute([$brandId, $todayStartUtc]);
    $todayRows = $stmtT->fetchAll(PDO::FETCH_ASSOC);

    $todaySummary = '<b>0</b> <i>(0 orders)</i>';
    if (!empty($todayRows)) {
        $parts = [];
        $totOrders = 0;
        foreach ($todayRows as $tr) {
            $totOrders += (int)$tr['cnt'];
            $parts[] = ppTgFmtAmount($tr['rev']) . ' ' . ($tr['currency'] ?: 'BDT');
        }
        $todaySummary = '<b>' . ppTgEsc(implode(' + ', $parts)) . "</b> <i>({$totOrders} orders)</i>";
    }

    $html = "⚡ <b>" . ppTgEsc($b['name']) . "</b> · <i>Admin Console</i>\n\n"
          . "<blockquote>🟡 <b>Pending Review:</b> <code>{$pendingCnt}</code>\n"
          . "✅ <b>Today's Revenue:</b> {$todaySummary}</blockquote>\n\n"
          . "<i>Tap an option below or search using</i> <code>/find &lt;query&gt;</code>";

    $pLabel = "🟡 Pending ({$pendingCnt})";
    $kb = [
        [
            ['text' => $pLabel, 'callback_data' => 'pp_pnd:1'],
            ['text' => '📋 Recent', 'callback_data' => 'pp_rec:1'],
        ],
        [
            ['text' => '📊 Revenue Stats', 'callback_data' => 'pp_sts'],
            ['text' => '🔍 Search',        'callback_data' => 'pp_hlp'],
        ],
    ];
    return [$html, $kb];
}

function ppTgBuildList(string $brandId, string $mode, int $page): array
{
    global $db_prefix;
    $pdo   = connectDatabase();
    $b     = ppTgBrandContext($brandId);
    $gwMap = ppTgGatewayMap($brandId);
    $perPage = 5;
    $page    = max(1, $page);
    $offset  = ($page - 1) * $perPage;

    $where  = ($mode === 'pending') ? "brand_id = ? AND status = 'pending'" : "brand_id = ? AND status != 'initiated'";
    $stmtC  = $pdo->prepare("SELECT COUNT(*) FROM `{$db_prefix}transaction` WHERE {$where}");
    $stmtC->execute([$brandId]);
    $total  = (int)$stmtC->fetchColumn();
    $pages  = max(1, (int)ceil($total / $perPage));
    if ($page > $pages) {
        $page = $pages;
        $offset = ($page - 1) * $perPage;
    }

    $stmt = $pdo->prepare("SELECT ref, amount, processing_fee, discount_amount, currency, gateway_id, customer_info, status, created_date
                           FROM `{$db_prefix}transaction`
                           WHERE {$where}
                           ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute([$brandId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $title = ($mode === 'pending') ? "🟡 <b>Pending Review</b>" : "📋 <b>Recent Transactions</b>";
    $html  = "{$title} · <i>{$total} total · Page {$page}/{$pages}</i>\n\n";

    $kb = [];
    if (empty($rows)) {
        $html .= ($mode === 'pending')
            ? "<blockquote>✨ All caught up! No pending payments waiting for review.</blockquote>"
            : "<blockquote>No transactions recorded yet.</blockquote>";
    } else {
        $lines = [];
        foreach ($rows as $idx => $r) {
            $num  = $offset + $idx + 1;
            $net  = money_sub(money_add($r['amount'], $r['processing_fee']), $r['discount_amount']);
            $amtS = ppTgFmtAmount($net) . ' ' . ($r['currency'] ?: 'BDT');
            $gw   = $gwMap[(string)$r['gateway_id']] ?? (string)$r['gateway_id'];
            $cust = json_decode((string)($r['customer_info'] ?? '{}'), true) ?: [];
            $cName = trim((string)($cust['name'] ?? 'Guest'));
            if ($cName === '' || $cName === '--') $cName = 'Guest';
            $dt   = convertUTCtoUserTZ((string)$r['created_date'], $b['tz'], 'd M, h:i A');
            $sIco = ($r['status'] === 'completed') ? '✅' : (($r['status'] === 'pending') ? '🟡' : '❌');

            $lines[] = "<b>{$num}.</b> {$sIco} <b>" . ppTgEsc($amtS) . "</b> · " . ppTgEsc($gw) . "\n"
                     . "    👤 " . ppTgEsc($cName) . " · <i>{$dt}</i>";

            $ctxSuffix = ($mode === 'pending' ? ':p' : ':r') . $page;
            $btnTitle = "{$num}. {$sIco} {$amtS} · " . mb_substr($cName, 0, 16);
            $kb[] = [['text' => $btnTitle, 'callback_data' => 'pp_det:' . $r['ref'] . $ctxSuffix]];
        }
        $html .= "<blockquote>" . implode("\n\n", $lines) . "</blockquote>\n\n<i>Tap any item below to inspect or take action.</i>";
    }

    $prefix = ($mode === 'pending') ? 'pp_pnd' : 'pp_rec';
    $nav = [];
    if ($page > 1)      $nav[] = ['text' => '◀ Prev', 'callback_data' => $prefix . ':' . ($page - 1)];
    if ($pages > 1)     $nav[] = ['text' => "{$page} / {$pages}", 'callback_data' => 'pp_noop'];
    if ($page < $pages) $nav[] = ['text' => 'Next ▶', 'callback_data' => $prefix . ':' . ($page + 1)];
    if (!empty($nav))   $kb[]  = $nav;

    $kb[] = [
        ['text' => '🔄 Refresh', 'callback_data' => $prefix . ':' . $page],
        ['text' => '⬅️ Back',    'callback_data' => 'pp_menu'],
    ];
    return [$html, $kb];
}

function ppTgBuildStats(string $brandId): array
{
    global $db_prefix;
    $pdo   = connectDatabase();
    $b     = ppTgBrandContext($brandId);
    $tzObj = new DateTimeZone($b['tz']);

    $todayStart = (new DateTime('today 00:00:00', $tzObj))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $yestStart  = (new DateTime('yesterday 00:00:00', $tzObj))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $monthStart = (new DateTime('first day of this month 00:00:00', $tzObj))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

    $agg = function (string $fromUtc, ?string $toUtc = null) use ($pdo, $db_prefix, $brandId): string {
        $sql = "SELECT currency, COUNT(*) AS cnt, SUM(amount + processing_fee - discount_amount) AS rev
                FROM `{$db_prefix}transaction`
                WHERE brand_id = ? AND status = 'completed' AND created_date >= ?";
        $params = [$brandId, $fromUtc];
        if ($toUtc !== null) {
            $sql .= " AND created_date < ?";
            $params[] = $toUtc;
        }
        $sql .= " GROUP BY currency";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) return '<b>0</b> <i>(0 orders)</i>';
        $parts = [];
        $cnt = 0;
        foreach ($rows as $r) {
            $cnt += (int)$r['cnt'];
            $parts[] = ppTgFmtAmount($r['rev']) . ' ' . ($r['currency'] ?: 'BDT');
        }
        return '<b>' . ppTgEsc(implode(' + ', $parts)) . "</b> <i>({$cnt} orders)</i>";
    };

    $stmtP = $pdo->prepare("SELECT COUNT(*) FROM `{$db_prefix}transaction` WHERE brand_id = ? AND status = 'pending'");
    $stmtP->execute([$brandId]);
    $pendingCnt = (int)$stmtP->fetchColumn();

    $html = "📊 <b>" . ppTgEsc($b['name']) . "</b> · <i>Revenue Summary</i>\n\n"
          . "<blockquote>📅 <b>Today:</b> " . $agg($todayStart) . "\n"
          . "📆 <b>Yesterday:</b> " . $agg($yestStart, $todayStart) . "\n"
          . "🗓️ <b>This Month:</b> " . $agg($monthStart) . "</blockquote>\n\n"
          . "🟡 <b>Pending Review:</b> <code>{$pendingCnt}</code> · 🕒 <i>" . ppTgEsc($b['tz']) . "</i>";

    $kb = [
        [
            ['text' => '🔄 Refresh', 'callback_data' => 'pp_sts'],
            ['text' => '⬅️ Back',    'callback_data' => 'pp_menu'],
        ],
    ];
    return [$html, $kb];
}

function ppTgBuildSearch(string $brandId, string $query): array
{
    global $db_prefix;
    $q = trim($query);
    if (strlen($q) < 2) {
        $html = "🔍 <b>Quick Search</b>\n\n"
              . "<blockquote>Send <code>/find</code> followed by:\n"
              . "• <b>Ref ID</b> — <code>/find 49ERUH...</code>\n"
              . "• <b>TrxID</b> — <code>/find DLG1W8RVPN</code>\n"
              . "• <b>Phone / Email / Name</b> — <code>/find 01712...</code></blockquote>";
        return [$html, [[['text' => '⬅️ Back', 'callback_data' => 'pp_menu']]]];
    }

    $pdo   = connectDatabase();
    $gwMap = ppTgGatewayMap($brandId);
    $like  = '%' . $q . '%';
    $stmt  = $pdo->prepare("SELECT ref, amount, processing_fee, discount_amount, currency, gateway_id, customer_info, status, trx_id
                            FROM `{$db_prefix}transaction`
                            WHERE brand_id = ?
                              AND (ref LIKE ? OR trx_id LIKE ? OR sender LIKE ? OR customer_info LIKE ?)
                            ORDER BY id DESC LIMIT 8");
    $stmt->execute([$brandId, $like, $like, $like, $like]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = "🔍 <b>Search Results</b> · <code>" . ppTgEsc($q) . "</code> <i>(" . count($rows) . " found)</i>\n\n";
    $kb = [];
    if (empty($rows)) {
        $html .= "<blockquote>No matching transactions found for this brand.</blockquote>";
    } else {
        $lines = [];
        foreach ($rows as $i => $r) {
            $n    = $i + 1;
            $net  = money_sub(money_add($r['amount'], $r['processing_fee']), $r['discount_amount']);
            $amtS = ppTgFmtAmount($net) . ' ' . ($r['currency'] ?: 'BDT');
            $gw   = $gwMap[(string)$r['gateway_id']] ?? (string)$r['gateway_id'];
            $cust = json_decode((string)($r['customer_info'] ?? '{}'), true) ?: [];
            $cName = trim((string)($cust['name'] ?? 'Guest'));
            if ($cName === '' || $cName === '--') $cName = 'Guest';
            $sIco = ($r['status'] === 'completed') ? '✅' : (($r['status'] === 'pending') ? '🟡' : '❌');
            $trx  = trim((string)($r['trx_id'] ?? ''));
            $lines[] = "<b>{$n}.</b> {$sIco} <b>" . ppTgEsc($amtS) . "</b> · " . ppTgEsc($gw) . "\n"
                     . "    👤 " . ppTgEsc($cName) . ($trx !== '' && $trx !== '--' ? ' · <code>' . ppTgEsc($trx) . '</code>' : '');
            $kb[] = [['text' => "{$n}. {$sIco} {$amtS} · " . mb_substr($cName, 0, 16), 'callback_data' => 'pp_det:' . $r['ref']]];
        }
        $html .= "<blockquote>" . implode("\n\n", $lines) . "</blockquote>";
    }
    $kb[] = [['text' => '⬅️ Menu', 'callback_data' => 'pp_menu']];
    return [$html, $kb];
}

function ppTgHasProofSlip(array $payment): bool
{
    $slip = trim((string)($payment['trx_slip'] ?? ''));
    return ($slip !== '' && $slip !== '--');
}

function ppTgBuildPaymentDetails(string $brandId, array $payment, string $ctx = ''): array
{
    $b     = ppTgBrandContext($brandId);
    $gwMap = ppTgGatewayMap($brandId);
    $cust  = json_decode((string)($payment['customer_info'] ?? '{}'), true) ?: [];
    $cur   = (string)($payment['currency'] ?? 'BDT');
    $lCur  = (string)($payment['local_currency'] ?? $cur);
    $sub   = (float)money_round($payment['amount'] ?? 0, 2);
    $fee   = (float)money_round($payment['processing_fee'] ?? 0, 2);
    $disc  = (float)money_round($payment['discount_amount'] ?? 0, 2);
    $net   = (float)money_round(money_sub(money_add($payment['amount'] ?? 0, $payment['processing_fee'] ?? 0), $payment['discount_amount'] ?? 0), 2);
    $lNet  = (float)money_round($payment['local_net_amount'] ?? 0, 2);

    $gwName = $gwMap[(string)($payment['gateway_id'] ?? '')] ?? (string)($payment['gateway_id'] ?? 'N/A');
    $trxId  = trim((string)($payment['trx_id'] ?? ''));
    $sender = trim((string)($payment['sender'] ?? ''));
    $source = ppTgFormatSource((string)($payment['source'] ?? 'api'));
    $cName  = trim((string)($cust['name'] ?? 'Guest'));
    if ($cName === '' || $cName === '--') $cName = 'Guest';
    $ref    = (string)($payment['ref'] ?? '');
    $sfx    = $ctx !== '' ? (':' . $ctx) : '';
    $status = strtolower((string)($payment['status'] ?? ''));
    $created = convertUTCtoUserTZ((string)($payment['created_date'] ?? ''), $b['tz'], 'd M Y, h:i A');
    $updated = !empty($payment['updated_date']) ? convertUTCtoUserTZ((string)$payment['updated_date'], $b['tz'], 'd M Y, h:i A') : $created;

    $summary = "💰 <b>" . ppTgFmtAmount($net) . " " . ppTgEsc($cur) . "</b>\n"
             . "🏦 " . ppTgEsc($gwName) . " · <i>" . ppTgEsc($source) . "</i>";
    if ($fee > 0 || $disc > 0) {
        $brk = "Subtotal " . ppTgFmtAmount($sub);
        if ($fee > 0)  $brk .= " · Fee +" . ppTgFmtAmount($fee);
        if ($disc > 0) $brk .= " · Disc -" . ppTgFmtAmount($disc);
        $summary .= "\n<i>" . ppTgEsc($brk . ' ' . $cur) . "</i>";
    }
    if ($lNet > 0 && strtoupper($lCur) !== strtoupper($cur)) {
        $summary .= "\n💱 <i>Gateway Paid: " . ppTgFmtAmount($lNet) . " " . ppTgEsc($lCur) . "</i>";
    }

    $metaLines = [];
    if ($trxId !== '' && $trxId !== '--') {
        $metaLines[] = "🔑 <b>TrxID:</b> <code>" . ppTgEsc($trxId) . "</code>";
    }
    if ($sender !== '' && $sender !== '--') {
        $metaLines[] = "📱 <b>Sender:</b> <code>" . ppTgEsc($sender) . "</code>";
    }
    $metaLines[] = "👤 <b>Customer:</b> " . ppTgEsc($cName);
    $metaLines[] = "🧾 <b>Ref:</b> <code>" . ppTgEsc($ref) . "</code>";

    $html = "📄 <b>Payment Details</b> · " . ppTgStatusBadge($status) . "\n\n"
          . "<blockquote>{$summary}</blockquote>\n\n"
          . "<blockquote>" . implode("\n", $metaLines) . "</blockquote>\n\n"
          . "🕒 <i>Created: " . ppTgEsc($created) . ($updated !== $created ? " · Updated: " . ppTgEsc($updated) : "") . "</i>";

    $kb = [];
    if ($status === 'pending') {
        $kb[] = [
            ['text' => '✅ Approve', 'callback_data' => 'pp_app:' . $ref . $sfx],
            ['text' => '❌ Reject',  'callback_data' => 'pp_rej:' . $ref . $sfx],
        ];
    }
    $row2 = [['text' => '👤 Customer Info', 'callback_data' => 'pp_cus:' . $ref . $sfx]];
    if (ppTgHasProofSlip($payment)) {
        $row2[] = ['text' => '🖼️ Proof Slip', 'callback_data' => 'pp_slp:' . $ref . $sfx];
    }
    $kb[] = $row2;

    if (preg_match('/^([pr])(\d{1,3})$/', $ctx, $cm)) {
        $backCb = ($cm[1] === 'p' ? 'pp_pnd:' : 'pp_rec:') . $cm[2];
        $kb[] = [
            ['text' => '⬅️ Back',    'callback_data' => $backCb],
            ['text' => '🔄 Refresh', 'callback_data' => 'pp_det:' . $ref . $sfx],
            ['text' => '🏠 Menu',    'callback_data' => 'pp_menu'],
        ];
    } else {
        $kb[] = [
            ['text' => '🔄 Refresh', 'callback_data' => 'pp_det:' . $ref],
            ['text' => '🏠 Menu',    'callback_data' => 'pp_menu'],
        ];
    }

    return [$html, $kb];
}

function ppTgBuildCustomerDetails(string $brandId, array $payment, string $ctx = ''): array
{
    global $db_prefix;
    $pdo   = connectDatabase();
    $b     = ppTgBrandContext($brandId);
    $gwMap = ppTgGatewayMap($brandId);
    $ref   = (string)($payment['ref'] ?? '');
    $sfx   = $ctx !== '' ? (':' . $ctx) : '';
    $cust  = json_decode((string)($payment['customer_info'] ?? '{}'), true) ?: [];

    $cName  = trim((string)($cust['name'] ?? ''));
    $cEmail = trim((string)($cust['email'] ?? ''));
    $cPhone = trim((string)($cust['mobile'] ?? ($cust['phone'] ?? '')));
    if ($cName === '--')  $cName = '';
    if ($cEmail === '--') $cEmail = '';
    if ($cPhone === '--') $cPhone = '';

    $history = [];
    if ($cEmail !== '' || $cPhone !== '') {
        $conds  = [];
        $params = [$brandId];
        if ($cEmail !== '') {
            $conds[]  = "customer_info LIKE ?";
            $params[] = '%' . $cEmail . '%';
        }
        if ($cPhone !== '') {
            $conds[]  = "customer_info LIKE ?";
            $params[] = '%' . $cPhone . '%';
        }
        $sql = "SELECT ref, amount, processing_fee, discount_amount, currency, gateway_id, status, created_date
                FROM `{$db_prefix}transaction`
                WHERE brand_id = ? AND status != 'initiated' AND (" . implode(' OR ', $conds) . ")
                ORDER BY id DESC LIMIT 50";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $history = $st->fetchAll(PDO::FETCH_ASSOC);
    }

    $compCnt = 0; $pendCnt = 0; $cancCnt = 0;
    $spentByCur = [];
    foreach ($history as $h) {
        $st = strtolower((string)$h['status']);
        if ($st === 'completed') {
            $compCnt++;
            $cur = (string)($h['currency'] ?: 'BDT');
            $net = (float)money_round(money_sub(money_add($h['amount'], $h['processing_fee']), $h['discount_amount']), 2);
            $spentByCur[$cur] = ($spentByCur[$cur] ?? 0.0) + $net;
        } elseif ($st === 'pending') {
            $pendCnt++;
        } else {
            $cancCnt++;
        }
    }

    $spentParts = [];
    foreach ($spentByCur as $cur => $val) {
        $spentParts[] = ppTgFmtAmount($val) . ' ' . $cur;
    }
    $spentStr = !empty($spentParts) ? implode(' + ', $spentParts) : '0';

    $html = "👤 <b>Customer Profile</b>\n\n"
          . "<blockquote><b>Name:</b> " . ppTgEsc($cName !== '' ? $cName : 'Guest') . "\n"
          . "<b>Email:</b> " . ($cEmail !== '' ? '<code>' . ppTgEsc($cEmail) . '</code>' : '<i>Not provided</i>') . "\n"
          . "<b>Phone:</b> " . ($cPhone !== '' ? '<code>' . ppTgEsc($cPhone) . '</code>' : '<i>Not provided</i>') . "</blockquote>\n\n"
          . "<blockquote>💰 <b>Total Spent:</b> <b>" . ppTgEsc($spentStr) . "</b>\n"
          . "📦 <b>Orders:</b> ✅ {$compCnt} · 🟡 {$pendCnt} · ❌ {$cancCnt}</blockquote>";

    if (!empty($history)) {
        $recentLines = [];
        foreach (array_slice($history, 0, 3) as $h) {
            $net  = money_sub(money_add($h['amount'], $h['processing_fee']), $h['discount_amount']);
            $amtS = ppTgFmtAmount($net) . ' ' . ($h['currency'] ?: 'BDT');
            $gw   = $gwMap[(string)$h['gateway_id']] ?? (string)$h['gateway_id'];
            $sIco = ($h['status'] === 'completed') ? '✅' : (($h['status'] === 'pending') ? '🟡' : '❌');
            $dt   = convertUTCtoUserTZ((string)$h['created_date'], $b['tz'], 'd M, h:i A');
            $recentLines[] = "• {$sIco} <b>" . ppTgEsc($amtS) . "</b> · " . ppTgEsc($gw) . " · <i>{$dt}</i>";
        }
        $html .= "\n\n<b>Recent Orders</b>\n" . implode("\n", $recentLines);
    }

    $kb = [
        [
            ['text' => '⬅️ Back', 'callback_data' => 'pp_det:' . $ref . $sfx],
            ['text' => '🏠 Menu', 'callback_data' => 'pp_menu'],
        ],
    ];
    return [$html, $kb];
}

function ppTgSendProofSlip(string $botToken, string $chatId, string $brandId, array $payment, int $replaceMsgId = 0, string $ctx = ''): array
{
    $slip = trim((string)($payment['trx_slip'] ?? ''));
    if ($slip === '' || $slip === '--') {
        return ['ok' => false, 'description' => 'No proof slip attached.'];
    }
    $gwMap  = ppTgGatewayMap($brandId);
    $gwName = $gwMap[(string)($payment['gateway_id'] ?? '')] ?? '';
    $ref    = (string)($payment['ref'] ?? '');
    $sfx    = $ctx !== '' ? (':' . $ctx) : '';
    $status = strtolower((string)($payment['status'] ?? ''));
    $net    = money_sub(money_add($payment['amount'] ?? 0, $payment['processing_fee'] ?? 0), $payment['discount_amount'] ?? 0);
    $cur    = (string)($payment['currency'] ?? 'BDT');
    $trx    = trim((string)($payment['trx_id'] ?? ''));

    $caption = "🖼️ <b>Proof Slip</b> · " . ppTgStatusBadge($status) . "\n\n"
             . "<blockquote>💰 <b>" . ppTgFmtAmount($net) . " " . ppTgEsc($cur) . "</b>"
             . ($gwName !== '' ? " · " . ppTgEsc($gwName) : '') . "\n"
             . ($trx !== '' && $trx !== '--' ? "🔑 <b>TrxID:</b> <code>" . ppTgEsc($trx) . "</code>\n" : '')
             . "🧾 <b>Ref:</b> <code>" . ppTgEsc($ref) . "</code></blockquote>";

    $kb = [];
    if ($status === 'pending') {
        $kb[] = [
            ['text' => '✅ Approve', 'callback_data' => 'pp_app:' . $ref . $sfx],
            ['text' => '❌ Reject',  'callback_data' => 'pp_rej:' . $ref . $sfx],
        ];
    }
    $kb[] = [
        ['text' => '⬅️ Back',          'callback_data' => 'pp_det:' . $ref . $sfx],
        ['text' => '👤 Customer Info', 'callback_data' => 'pp_cus:' . $ref . $sfx],
    ];
    $kb[] = [
        ['text' => '🏠 Menu', 'callback_data' => 'pp_menu'],
    ];
    $replyMarkupJson = json_encode(['inline_keyboard' => $kb], JSON_UNESCAPED_UNICODE);

    // Check if local file exists on disk (prefer direct upload via CURLFile so localhost/Cloudflare never blocks)
    $rootDir = realpath(__DIR__ . '/../../..');
    $localPath = '';
    if ($rootDir !== false) {
        $rel = $slip;
        if (preg_match('#^https?://[^/]+/(.+)$#i', $slip, $m)) {
            $rel = $m[1];
            $baseFolder = basename($rootDir);
            if (stripos($rel, $baseFolder . '/') === 0) {
                $rel = substr($rel, strlen($baseFolder) + 1);
            }
        }
        $rel = ltrim(str_replace(['..', '\\'], ['', '/'], $rel), '/');
        $candidate = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($candidate) && is_readable($candidate)) {
            $localPath = $candidate;
        }
    }

    $res = ['ok' => false, 'description' => 'Proof slip file could not be located on server.'];
    if ($localPath !== '' && class_exists('CURLFile')) {
        $mime = function_exists('mime_content_type') ? (string)@mime_content_type($localPath) : 'image/jpeg';
        $res = ppTelegramApiCall($botToken, 'sendPhoto', [
            'chat_id'      => $chatId,
            'caption'      => $caption,
            'parse_mode'   => 'HTML',
            'reply_markup' => $replyMarkupJson,
            'photo'        => new CURLFile($localPath, $mime ?: 'image/jpeg', basename($localPath)),
        ], true);
    } elseif (preg_match('#^https?://#i', $slip)) {
        $res = ppTelegramApiCall($botToken, 'sendPhoto', [
            'chat_id'      => $chatId,
            'caption'      => $caption,
            'parse_mode'   => 'HTML',
            'reply_markup' => ['inline_keyboard' => $kb],
            'photo'        => $slip,
        ]);
    }

    if (!empty($res['ok']) && $replaceMsgId > 0) {
        $delRes = ppTelegramApiCall($botToken, 'deleteMessage', [
            'chat_id'    => $chatId,
            'message_id' => $replaceMsgId,
        ]);
        if (empty($delRes['ok'])) {
            error_log('PP Telegram deleteMessage (text->photo) failed: ' . json_encode($delRes));
        }
    }
    return $res;
}

function ppTgLogAudit(string $brandId, string $brandName, string $actor, string $actionName, string $outcome, string $target): void
{
    try {
        global $db_prefix;
        $pdo = connectDatabase();
        $stmt = $pdo->prepare("INSERT INTO `{$db_prefix}admin_audit`
            (actor_id, actor_name, actor_role, brand_id, brand_name, category, action_name, outcome, target, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())");
        $stmt->execute([
            'telegram',
            $actor,
            'Telegram Bot',
            $brandId,
            $brandName,
            'Transactions',
            $actionName,
            $outcome,
            $target,
        ]);
    } catch (Throwable $ignore) {
    }
}

function ppTgExecuteDecision(string $botToken, string $chatId, int $msgId, string $cbId, string $brandId, array $payment, bool $isApprove, string $actor, bool $isPhotoMsg = false, string $ctx = ''): void
{
    global $db_prefix;
    require_once __DIR__ . '/pp-payment-settlement.php';

    $txRef     = (string)$payment['ref'];
    $curStatus = strtolower((string)($payment['status'] ?? ''));
    if ($curStatus !== 'pending') {
        ppTelegramApiCall($botToken, 'answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text' => 'Already ' . ucfirst($curStatus) . '.',
            'show_alert' => false,
        ]);
        [$html, $kb] = ppTgBuildPaymentDetails($brandId, $payment, $ctx);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhotoMsg);
        return;
    }

    $pdo = connectDatabase();
    $now = getCurrentDatetime('Y-m-d H:i:s');
    $ok  = false;
    $newStatus = $isApprove ? 'completed' : 'canceled';

    if ($isApprove) {
        $gatewayRow  = ppSettlementGateway($pdo, $db_prefix, (string)$payment['gateway_id'], $brandId);
        $providerRef = (string)($payment['trx_id'] ?? '');
        if ($providerRef === '' || $providerRef === '--') {
            $stmt = $pdo->prepare("UPDATE `{$db_prefix}transaction` SET status = 'completed', updated_date = ? WHERE id = ? AND brand_id = ? AND status = 'pending'");
            $stmt->execute([$now, $payment['id'], $brandId]);
            $ok = $stmt->rowCount() === 1;
        } else {
            $ok = $gatewayRow && ppCommitPayment($payment, $gatewayRow, [
                'status' => 'completed',
                'trx_id' => $providerRef,
                'updated_date' => $now,
            ], ['pending']);
        }
    } else {
        $stmt = $pdo->prepare("UPDATE `{$db_prefix}transaction` SET status = 'canceled', updated_date = ? WHERE id = ? AND brand_id = ? AND status = 'pending'");
        $stmt->execute([$now, $payment['id'], $brandId]);
        $ok = $stmt->rowCount() === 1;
    }

    if (!$ok) {
        ppTelegramApiCall($botToken, 'answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text' => $isApprove ? 'Payment already claimed or unavailable.' : 'Could not reject this payment.',
            'show_alert' => true,
        ]);
        return;
    }

    $bCtx = ppTgBrandContext($brandId);

    // Update Telegram UI IMMEDIATELY (parallel answerCallbackQuery + editMessageText) before slow SMTP/IPN
    $payment['status'] = $newStatus;
    $payment['updated_date'] = $now;
    [$html, $kb] = ppTgBuildPaymentDetails($brandId, $payment, $ctx);
    $html .= "\n" . ($isApprove ? "✅ <b>Approved via Telegram</b>" : "❌ <b>Rejected via Telegram</b>")
           . ' by ' . ppTgEsc($actor);
    ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhotoMsg, $cbId, $isApprove ? '✅ Payment Approved!' : '❌ Payment Rejected!');

    // Flush HTTP 200 to Telegram immediately if running under PHP-FPM
    if (function_exists('fastcgi_finish_request')) {
        echo json_encode(['ok' => true, 'status' => $newStatus]);
        @fastcgi_finish_request();
    }

    ppTgLogAudit($brandId, $bCtx['name'], $actor, $isApprove ? 'telegram-approve-payment' : 'telegram-reject-payment', 'completed', $txRef);

    // Fire merchant webhook (IPN) & customer email receipt identically to Web/App approval
    try {
        $brandRow = $bCtx['row'];
        $gwMap    = ppTgGatewayMap($brandId);
        $gwName   = $gwMap[(string)$payment['gateway_id']] ?? '';
        $custInfo = json_decode((string)($payment['customer_info'] ?? '{}'), true) ?: [];
        $metadata = json_decode((string)($payment['metadata'] ?? '{}'), true) ?: [];
        $net      = money_sub(money_add($payment['amount'], $payment['processing_fee']), $payment['discount_amount']);

        $txData = [
            'pp_id'            => $payment['ref'],
            'full_name'        => $custInfo['name'] ?? 'N/A',
            'email_address'    => $custInfo['email'] ?? 'N/A',
            'mobile_number'    => $custInfo['mobile'] ?? 'N/A',
            'gateway'          => $gwName,
            'amount'           => money_round($payment['amount']),
            'fee'              => money_round($payment['processing_fee']),
            'discount_amount'  => money_round($payment['discount_amount']),
            'total'            => money_round($net),
            'local_net_amount' => money_round($payment['local_net_amount']),
            'currency'         => $payment['currency'],
            'local_currency'   => $payment['local_currency'],
            'metadata'         => $metadata,
            'sender'           => $payment['sender'],
            'transaction_id'   => $payment['trx_id'],
            'status'           => $newStatus,
            'date'             => convertUTCtoUserTZ($payment['created_date'], $bCtx['tz'], 'M d, Y h:i A'),
        ];

        if ($isApprove && function_exists('sendCustomerEmailReceipt') && !empty($brandRow)) {
            sendCustomerEmailReceipt($txData, $brandRow);
        }
        $whUrl = trim((string)($payment['webhook_url'] ?? ''));
        if ($whUrl !== '' && $whUrl !== '--' && function_exists('sendIPNMulti')) {
            sendIPNMulti([[
                'id'      => random_int(100000, 999999999),
                'url'     => $whUrl,
                'payload' => $txData,
            ]]);
        }
    } catch (Throwable $ignore) {
        error_log('Telegram 2-way post-action warning: ' . $ignore->getMessage());
    }
}

function ppHandleTelegramWebhook(string $brandId): void
{
    header('Content-Type: application/json; charset=UTF-8');
    $brandId = preg_replace('/[^A-Za-z0-9_\-]/', '', $brandId);
    if ($brandId === '') {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        return;
    }

    $expectedSecret = trim((string)get_env('telegram_webhook_secret', $brandId, ''));
    $incomingSecret = trim((string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''));
    if ($expectedSecret === '' || $expectedSecret === '--' || $incomingSecret === '' || !hash_equals($expectedSecret, $incomingSecret)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Forbidden']);
        return;
    }

    $twoWay      = get_env('telegram_two_way_enabled', $brandId, '0') === '1';
    $botToken    = trim((string)get_env('telegram_bot_token', $brandId, ''));
    $allowedChat = trim((string)get_env('telegram_chat_id', $brandId, ''));
    if (!$twoWay || $botToken === '' || $botToken === '--' || $allowedChat === '' || $allowedChat === '--') {
        echo json_encode(['ok' => true, 'ignored' => 'disabled']);
        return;
    }

    $raw = file_get_contents('php://input', false, null, 0, 262144);
    $update = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($update)) {
        echo json_encode(['ok' => true]);
        return;
    }

    // 1. Handle Slash Commands (message)
    if (!empty($update['message']) && is_array($update['message'])) {
        $msg      = $update['message'];
        $chatId   = (string)($msg['chat']['id'] ?? '');
        $chatUser = isset($msg['chat']['username']) ? '@' . (string)$msg['chat']['username'] : '';
        $fromId   = (string)($msg['from']['id'] ?? '');
        $text     = trim((string)($msg['text'] ?? ''));

        if (!ppTelegramIsChatAuthorized($allowedChat, $chatId, $chatUser, $fromId)) {
            echo json_encode(['ok' => false, 'error' => 'Unauthorized chat']);
            return;
        }
        if ($text === '' || $text[0] !== '/') {
            echo json_encode(['ok' => true]);
            return;
        }

        $parts = preg_split('/\s+/', $text, 2) ?: [];
        $cmd   = strtolower((string)($parts[0] ?? ''));
        $cmd   = preg_replace('/@[A-Za-z0-9_]+$/', '', $cmd);
        $arg   = trim((string)($parts[1] ?? ''));

        if ($cmd === '/start' || $cmd === '/menu') {
            [$html, $kb] = ppTgBuildMenu($brandId);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        } elseif ($cmd === '/pending') {
            [$html, $kb] = ppTgBuildList($brandId, 'pending', 1);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        } elseif ($cmd === '/recent') {
            [$html, $kb] = ppTgBuildList($brandId, 'recent', 1);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        } elseif ($cmd === '/stats') {
            [$html, $kb] = ppTgBuildStats($brandId);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        } elseif ($cmd === '/find' || $cmd === '/search') {
            [$html, $kb] = ppTgBuildSearch($brandId, $arg);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        } else {
            [$html, $kb] = ppTgBuildMenu($brandId);
            ppTgSendOrEdit($botToken, $chatId, 0, $html, $kb);
        }

        echo json_encode(['ok' => true, 'handled' => $cmd]);
        return;
    }

    // 2. Handle Inline Button Callbacks (callback_query)
    if (empty($update['callback_query']) || !is_array($update['callback_query'])) {
        echo json_encode(['ok' => true]);
        return;
    }

    $cb       = $update['callback_query'];
    $cbId     = (string)($cb['id'] ?? '');
    $cbData   = trim((string)($cb['data'] ?? ''));
    $msg      = is_array($cb['message'] ?? null) ? $cb['message'] : [];
    $chatId   = (string)($msg['chat']['id'] ?? '');
    $chatUser = isset($msg['chat']['username']) ? '@' . (string)$msg['chat']['username'] : '';
    $fromId   = (string)($cb['from']['id'] ?? '');
    $msgId    = (int)($msg['message_id'] ?? 0);
    $isPhoto  = !empty($msg['photo']) || !empty($msg['document']) || (isset($msg['caption']) && !isset($msg['text']));

    $fromUser = trim((string)($cb['from']['username'] ?? ''));
    $fromName = trim((string)($cb['from']['first_name'] ?? 'Admin'));
    $actor    = $fromUser !== '' ? ('@' . $fromUser) : $fromName;

    if (!ppTelegramIsChatAuthorized($allowedChat, $chatId, $chatUser, $fromId)) {
        if ($cbId !== '') {
            ppTelegramApiCall($botToken, 'answerCallbackQuery', [
                'callback_query_id' => $cbId,
                'text' => 'Unauthorized chat.',
                'show_alert' => true,
            ]);
        }
        echo json_encode(['ok' => false, 'error' => 'Unauthorized chat']);
        return;
    }

    if ($cbData === 'pp_noop') {
        ppTelegramApiCall($botToken, 'answerCallbackQuery', ['callback_query_id' => $cbId]);
        echo json_encode(['ok' => true]);
        return;
    }

    if ($cbData === 'pp_menu') {
        [$html, $kb] = ppTgBuildMenu($brandId);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if ($cbData === 'pp_sts') {
        [$html, $kb] = ppTgBuildStats($brandId);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if ($cbData === 'pp_hlp') {
        [$html, $kb] = ppTgBuildSearch($brandId, '');
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if (preg_match('/^(pp_pnd|pp_rec):(\d{1,4})$/', $cbData, $m)) {
        $mode = ($m[1] === 'pp_pnd') ? 'pending' : 'recent';
        [$html, $kb] = ppTgBuildList($brandId, $mode, (int)$m[2]);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if (!preg_match('/^(pp_det|pp_cus|pp_slp|pp_app|pp_app_ok|pp_rej|pp_rej_ok):([A-Za-z0-9_\-]{6,48})(?::([pr]\d{1,3}))?$/', $cbData, $m)) {
        if ($cbId !== '') {
            ppTelegramApiCall($botToken, 'answerCallbackQuery', ['callback_query_id' => $cbId, 'text' => 'Unknown action.']);
        }
        echo json_encode(['ok' => true]);
        return;
    }

    $action = $m[1];
    $txRef  = $m[2];
    $ctx    = (string)($m[3] ?? '');
    $sfx    = $ctx !== '' ? (':' . $ctx) : '';

    global $db_prefix;
    $txRes = json_decode(getData($db_prefix . 'transaction', 'WHERE ref = :ref AND brand_id = :bid', '* FROM', [':ref' => $txRef, ':bid' => $brandId]), true);
    if (empty($txRes['status']) || empty($txRes['response'][0])) {
        ppTelegramApiCall($botToken, 'answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text' => 'Transaction not found.',
            'show_alert' => true,
        ]);
        echo json_encode(['ok' => true]);
        return;
    }
    $payment = $txRes['response'][0];

    if ($action === 'pp_det') {
        [$html, $kb] = ppTgBuildPaymentDetails($brandId, $payment, $ctx);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if ($action === 'pp_cus') {
        [$html, $kb] = ppTgBuildCustomerDetails($brandId, $payment, $ctx);
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true]);
        return;
    }

    if ($action === 'pp_slp') {
        $slpRes = ppTgSendProofSlip($botToken, $chatId, $brandId, $payment, $msgId, $ctx);
        ppTelegramApiCall($botToken, 'answerCallbackQuery', [
            'callback_query_id' => $cbId,
            'text' => !empty($slpRes['ok']) ? '' : ('Could not load slip: ' . ($slpRes['description'] ?? 'Unavailable')),
            'show_alert' => empty($slpRes['ok']),
        ]);
        echo json_encode(['ok' => !empty($slpRes['ok'])]);
        return;
    }

    $requireConfirm = get_env('telegram_confirm_actions', $brandId, '1') !== '0';

    if (($action === 'pp_app' || $action === 'pp_rej') && $requireConfirm) {
        $curStatus = strtolower((string)($payment['status'] ?? ''));
        if ($curStatus !== 'pending') {
            ppTelegramApiCall($botToken, 'answerCallbackQuery', [
                'callback_query_id' => $cbId,
                'text' => 'Already ' . ucfirst($curStatus) . '.',
            ]);
            [$html, $kb] = ppTgBuildPaymentDetails($brandId, $payment, $ctx);
            ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto);
            echo json_encode(['ok' => true]);
            return;
        }
        ppTelegramApiCall($botToken, 'answerCallbackQuery', ['callback_query_id' => $cbId]);
        $isApp = ($action === 'pp_app');
        $gwMap = ppTgGatewayMap($brandId);
        $gwName = $gwMap[(string)($payment['gateway_id'] ?? '')] ?? '';
        $net = money_sub(money_add($payment['amount'] ?? 0, $payment['processing_fee'] ?? 0), $payment['discount_amount'] ?? 0);
        $cust = json_decode((string)($payment['customer_info'] ?? '{}'), true) ?: [];
        $cName = trim((string)($cust['name'] ?? 'Guest'));
        $trx = trim((string)($payment['trx_id'] ?? ''));

        $html = ($isApp ? "⚠️ <b>Confirm Approval</b>\n\n" : "⚠️ <b>Confirm Rejection</b>\n\n")
              . "<blockquote>💰 <b>" . ppTgFmtAmount($net) . ' ' . ppTgEsc((string)($payment['currency'] ?? 'BDT')) . "</b> · " . ppTgEsc($gwName) . "\n"
              . ($trx !== '' && $trx !== '--' ? "🔑 <b>TrxID:</b> <code>" . ppTgEsc($trx) . "</code>\n" : '')
              . "👤 <b>Customer:</b> " . ppTgEsc($cName !== '' && $cName !== '--' ? $cName : 'Guest') . "\n"
              . "🧾 <b>Ref:</b> <code>" . ppTgEsc($txRef) . "</code></blockquote>\n\n"
              . ($isApp
                  ? "<i>Approving will mark this payment</i> <b>Completed</b><i>, email the receipt, and fire your webhook.</i>"
                  : "<i>Rejecting will mark this payment</i> <b>Canceled</b> <i>and notify your webhook.</i>");

        $kb = [
            [
                ['text' => $isApp ? '✅ Yes, Approve Now' : '❌ Yes, Reject Now', 'callback_data' => ($isApp ? 'pp_app_ok:' : 'pp_rej_ok:') . $txRef . $sfx],
                ['text' => '⬅️ Back', 'callback_data' => 'pp_det:' . $txRef . $sfx],
            ],
        ];
        ppTgSendOrEdit($botToken, $chatId, $msgId, $html, $kb, $isPhoto, $cbId);
        echo json_encode(['ok' => true, 'confirm' => true]);
        return;
    }

    $isApprove = ($action === 'pp_app' || $action === 'pp_app_ok');
    ppTgExecuteDecision($botToken, $chatId, $msgId, $cbId, $brandId, $payment, $isApprove, $actor, $isPhoto, $ctx);
    if (!function_exists('fastcgi_finish_request')) {
        echo json_encode(['ok' => true, 'status' => $isApprove ? 'completed' : 'canceled']);
    }
}
