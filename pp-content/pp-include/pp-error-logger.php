<?php
if (!defined('Profess0rPay_INIT')) {
    exit('Direct access not allowed');
}

class Profess0rPayLogger
{
    private const DETAIL_PREFIX = 'PPLOG1:';
    private const TRACE_LIMIT = 12;
    private static $writing = false;
    private static $requestId;
    private static $seen = [];

    public static function log($level, $message, $file, $line, array $context = [])
    {
        if (self::$writing) {
            return;
        }

        $message = self::safeMessage((string)$message);
        $file = self::relativeFile((string)$file);
        $fingerprint = hash('sha256', $level."\0".$message."\0".$file.':'.$line);
        if (isset(self::$seen[$fingerprint])) {
            return;
        }
        self::$seen[$fingerprint] = true;
        self::$writing = true;

        try {
            if (self::$requestId === null) {
                self::$requestId = bin2hex(random_bytes(8));
            }
            $url = self::requestPath($_SERVER['REQUEST_URI'] ?? 'CLI');
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $date = date('Y-m-d H:i:s');
            $detail = [
                'message' => $message,
                'request_id' => self::$requestId,
                'method' => substr((string)($_SERVER['REQUEST_METHOD'] ?? 'CLI'), 0, 12),
                'type' => $context['type'] ?? '',
                'code' => $context['code'] ?? '',
                'trace' => self::formatTrace($context['trace'] ?? debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::TRACE_LIMIT + 3)),
                'previous' => $context['previous'] ?? [],
            ];
            $record = self::DETAIL_PREFIX.json_encode($detail, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

            try {
                global $db_host, $db_port, $db_user, $db_pass, $db_name, $db_prefix;
                $dsn = 'mysql:host='.($db_host ?? 'localhost').';dbname='.($db_name ?? 'profess0rpay_db').';charset=utf8mb4';
                if (!empty($db_port)) {
                    $dsn .= ';port='.$db_port;
                }
                $pdo = new PDO($dsn, $db_user ?? 'root', $db_pass ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $prefix = $db_prefix ?? 'pp_';
                $stmt = $pdo->prepare("INSERT INTO {$prefix}system_logs (error_level, message, file_name, line_number, url, ip_address, created_at)
                    VALUES (:level, :message, :file, :line, :url, :ip, :created)");
                $stmt->execute([
                    ':level' => $level, ':message' => $record, ':file' => $file, ':line' => $line,
                    ':url' => $url, ':ip' => $ip, ':created' => $date,
                ]);
            } catch (Throwable $error) {

                @error_log("[$date] [$level] $file:$line ($url) $record".PHP_EOL, 3, __DIR__.'/../../error.log');
            }
        } catch (Throwable $error) {
            @error_log('Profess0rPay could not record an application error.');
        } finally {
            self::$writing = false;
        }
    }

    public static function details(array $row): array
    {
        $stored = (string)($row['message'] ?? '');
        $parsed = strncmp($stored, self::DETAIL_PREFIX, strlen(self::DETAIL_PREFIX)) === 0
            ? json_decode(substr($stored, strlen(self::DETAIL_PREFIX)), true)
            : null;
        $detail = is_array($parsed) && isset($parsed['message']) ? $parsed : ['message' => self::safeMessage($stored)];
        $row['message'] = $detail['message'];
        $row['file_name'] = self::relativeFile((string)($row['file_name'] ?? ''));
        $row['url'] = self::requestPath((string)($row['url'] ?? ''));
        $row['request_id'] = $detail['request_id'] ?? '';
        $row['method'] = $detail['method'] ?? '';
        $row['error_type'] = $detail['type'] ?? '';
        $row['error_code'] = $detail['code'] ?? '';
        $row['trace'] = $detail['trace'] ?? [];
        $row['previous'] = $detail['previous'] ?? [];
        [$row['category'], $row['cause'], $row['check']] = self::diagnose($row['message'], (string)($row['error_level'] ?? ''));
        if (($row['error_level'] ?? '') === 'Browser error' && isset($detail['browser_page'])) {
            $row['category'] = $detail['browser_kind'] === 'rejection' ? 'Unhandled promise rejection' : 'Uncaught JavaScript error';
            $row['cause'] = $detail['cause'];
            $row['check'] = 'Open the script at the recorded line and column. For an inline script, use the rendered page source.';
            $row['browser_page'] = $detail['browser_page'];
            $row['column'] = (int)$detail['column'];
            $row['occurrences'] = max(1, (int)$detail['occurrences']);
            $row['last_seen'] = $detail['last_seen'];
        }
        return $row;
    }

    private static function diagnose(string $message, string $level): array
    {
        if ($level === 'API Error' || $level === 'Webhook Error') {
            if (stripos($message, 'LOCALHOST_NOT_ALLOWED') !== false || stripos($message, 'WEBHOOK_LOCALHOST_UNREACHABLE') !== false) {
                return ['Localhost URL blocked', 'An external site tried to connect using localhost or a private local IP. A live Profess0rPay server cannot accept or reach localhost.',
                    'Ask the merchant to host their site on a public HTTPS domain first, then add that domain under Admin → Domains.'];
            }
            if (stripos($message, 'WEBHOOK_HTTPS_REQUIRED') !== false) {
                return ['HTTPS required for webhook', 'The merchant sent an insecure http:// webhook URL instead of https://.',
                    'The merchant must enable SSL and pass an https:// webhook_url.'];
            }
            if (stripos($message, 'not whitelisted') !== false) {
                return ['Domain not whitelisted', 'The external site sent a return_url or webhook_url from a domain that is not in your Domains whitelist.',
                    'Go to Admin → Domains, add the merchant domain, and set its status to Active.'];
            }
            if (stripos($message, 'whitelisted but not active') !== false) {
                return ['Domain inactive', 'The merchant domain exists in Admin → Domains, but its status is Inactive.',
                    'Go to Admin → Domains and switch the domain status to Active.'];
            }
            if (stripos($message, 'INVALID_API_KEY') !== false) {
                return ['Invalid or missing API key', 'An external request arrived with a missing, wrong, or inactive API key.',
                    'Verify the merchant is sending the active key from Brand Settings → API Settings in the mh-piprapay-api-key header.'];
            }
            if (stripos($message, 'MALFORMED_JSON') !== false) {
                return ['Malformed JSON payload', 'The external site sent broken JSON or wrong Content-Type.',
                    'Verify the merchant sends valid JSON with header Content-Type: application/json.'];
            }
            if ($level === 'Webhook Error') {
                return ['Merchant webhook failed', 'Profess0rPay tried to deliver a payment webhook, but the merchant server did not return HTTP 200.',
                    'Check the merchant webhook URL: HTTP 404 = wrong path, HTTP 401/403 = signature/firewall rejection, HTTP 500 = error in merchant code, HTTP 0 = SSL/unreachable.'];
            }
            return ['External API request rejected', 'An external site sent an invalid or incomplete API request.',
                'Read the error code and request details below to see which field or restriction failed.'];
        }
        if (preg_match('/Undefined variable (\$[a-z_][a-z0-9_]*)/i', $message, $match)) {
            return ['Undefined variable', $match[1].' was read before it was assigned on this code path.',
                'Check the branches that reach this line and set a default where the value is optional.'];
        }
        if (preg_match('/Undefined array key|Undefined index|Undefined offset/i', $message)) {
            return ['Missing data field', 'The code expected a key that was absent from the array.',
                'Compare the record or response with the fields this line expects, including older records and optional fields.'];
        }
        if (preg_match('/SQLSTATE\[(?:42S22|42703)\]|Unknown column/i', $message)) {
            return ['Database column missing', 'The query references a column the database could not find.',
                'Compare the query and column names with the installed schema and migrations.'];
        }
        if (preg_match('/SQLSTATE\[(?:42S02|42P01)\]|table .*doesn.t exist/i', $message)) {
            return ['Database table missing', 'The referenced table was absent from the selected database.',
                'Check the selected database, table prefix, and whether the migration was applied.'];
        }
        if (preg_match('/SQLSTATE\[08|Connection refused|Access denied for user|Unknown database/i', $message)) {
            return ['Database connection', 'The application could not establish or authenticate its database connection.',
                'Check the database service, connection settings, and database grants.'];
        }
        if (preg_match('/SQLSTATE\[23|Duplicate entry|foreign key constraint/i', $message)) {
            return ['Database constraint', 'The operation attempted to write data that violates a database rule.',
                'Check uniqueness, required values, and referenced records for the failing operation.'];
        }
        if ($level === 'Database Error' || stripos($message, 'SQLSTATE[') !== false) {
            return ['Database query', 'A database operation failed. The error code and message describe the reported failure.',
                'Inspect the query and its input near the first application frame.'];
        }
        if (preg_match('/Call to undefined (function|method)|Class .+ not found/i', $message)) {
            return ['Missing code or dependency', 'The running application could not resolve a referenced function, method, or class.',
                'Check the deployed version, includes, autoloader, and enabled PHP extensions.'];
        }
        if (preg_match('/Allowed memory size|Maximum execution time/i', $message)) {
            return ['Resource limit', 'PHP reached a memory or execution time limit.',
                'Check input size and slow work on this request before changing server limits.'];
        }
        if (preg_match('/Failed opening|failed to open stream|Permission denied|No such file or directory/i', $message)) {
            return ['File access', 'The application could not open a required resource.',
                'Check whether the path exists and can be accessed by the PHP process.'];
        }
        if (preg_match('/syntax error|unexpected token|parse error/i', $message)) {
            return ['PHP syntax', 'PHP could not parse the file or expression.',
                'Check the indicated line and nearby lines with the PHP syntax checker.'];
        }
        if (preg_match('/must be of type|must be an instance|on null|on bool|array offset on value of type/i', $message)) {
            return ['Unexpected data type', 'The code received a value of a different type than it expected.',
                'Follow the stack to where the value is built or returned.'];
        }
        return ['Unclassified', 'The message does not identify a recognized cause with confidence.',
            'Read the full message and check the first application frame for this request.'];
    }

    private static function safeMessage(string $message): string
    {
        $message = preg_replace_callback('~https?://[^\s\'"<>]+~i', static function ($match) {
            $parts = parse_url($match[0]);
            if ($parts === false || !isset($parts['host'])) {
                return '[URL redacted]';
            }
            return $parts['scheme'].'://'.$parts['host'].self::requestPath($parts['path'] ?? '');
        }, $message);
        $message = preg_replace('/\b(?:Set-Cookie|Cookie|Authorization)\s*:\s*[^\r\n]+/i', '[header redacted]', $message);
        $message = preg_replace('/\bBearer\s+[a-z0-9._~+\/=-]+/i', 'Bearer [redacted]', $message);
        $message = preg_replace('/((?:password|passwd|secret|(?:access[_ -]?)?token|api[_ -]?key|authorization|cookie)\s*[=:]\s*)(["\']?)[^\s,;\'"&]+/i', '$1$2[redacted]', $message);
        if (preg_match('/\bSQLSTATE\[[A-Z0-9]{5}\].*?Duplicate entry\s+[\'"]/i', $message)) {
            $message = preg_replace('/(Duplicate entry\s+)[\'"].*?([\'"]\s+for key\b)/i', '$1[redacted]$2', $message);
        }
        return substr($message, 0, 2500);
    }

    private static function requestPath(string $url): string
    {
        $path = (string)parse_url($url, PHP_URL_PATH);
        $path = preg_replace('~(/(?:payment|checkout|reset-password)/)[^/]+~i', '$1[reference]', $path);
        $path = preg_replace('~(/invoice/)[0-9]{8,}(?=/|$)~i', '$1[reference]', $path);
        $path = preg_replace('~(?<=/)[a-z0-9_-]{24,}(?=/|$)~i', '[reference]', $path);
        return substr($path, 0, 512);
    }

    private static function relativeFile(string $file): string
    {
        $normalized = str_replace('\\', '/', $file);
        $root = defined('PP_ROOT') ? str_replace('\\', '/', rtrim(PP_ROOT, '/\\')).'/' : '';
        if ($root !== '' && strncasecmp($normalized, $root, strlen($root)) === 0) {
            return substr($normalized, strlen($root), 245);
        }
        if (preg_match('~^(?:[a-z]:)?/~i', $normalized)) {
            return substr(basename($normalized), 0, 245);
        }
        return substr($normalized, 0, 245);
    }

    private static function formatTrace(array $trace): array
    {
        $frames = [];
        foreach ($trace as $frame) {
            if (($frame['class'] ?? '') === self::class) {
                continue;
            }
            $frames[] = [
                'file' => self::relativeFile((string)($frame['file'] ?? '')),
                'line' => (int)($frame['line'] ?? 0),
                'call' => substr(($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? ''), 0, 160),
            ];
            if (count($frames) >= self::TRACE_LIMIT) {
                break;
            }
        }
        return $frames;
    }

    private static function errorType(int $code): string
    {
        return [
            E_ERROR => 'E_ERROR', E_WARNING => 'E_WARNING', E_PARSE => 'E_PARSE', E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR', E_CORE_WARNING => 'E_CORE_WARNING', E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING', E_USER_ERROR => 'E_USER_ERROR', E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE', E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED', E_USER_DEPRECATED => 'E_USER_DEPRECATED',
        ][$code] ?? 'PHP error';
    }

    private static function respondToAjax(string $message): void
    {
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['status' => 'false', 'title' => 'System Error', 'message' => $message]);
            exit;
        }
    }

    public static function handleError($errno, $errstr, $errfile, $errline)
    {
        if (self::$writing || !(error_reporting() & $errno)) {
            return false;
        }

        $level = 'Warning';
        if (in_array($errno, [E_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
            $level = 'Fatal Error';
        } elseif (in_array($errno, [E_NOTICE, E_USER_NOTICE], true)) {
            $level = 'Notice';
        } elseif (in_array($errno, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
            $level = 'Deprecation';
        }
        self::log($level, $errstr, $errfile, $errline, ['type' => self::errorType($errno), 'code' => $errno]);
        self::respondToAjax('An internal error occurred. Please check the system logs.');
        return true;
    }

    public static function handleException($exception)
    {
        $previous = [];
        for ($cause = $exception->getPrevious(); $cause && count($previous) < 4; $cause = $cause->getPrevious()) {
            $previous[] = [
                'type' => get_class($cause),
                'message' => self::safeMessage($cause->getMessage()),
                'file' => self::relativeFile($cause->getFile()),
                'line' => $cause->getLine(),
            ];
        }
        self::log('Exception', $exception->getMessage(), $exception->getFile(), $exception->getLine(), [
            'type' => get_class($exception), 'code' => $exception->getCode(), 'trace' => $exception->getTrace(),
            'previous' => $previous,
        ]);
        self::respondToAjax('An internal exception occurred. Please check the system logs.');
    }

    public static function handleShutdown()
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            self::log('Fatal Shutdown Error', $error['message'], $error['file'], $error['line'], [
                'type' => self::errorType($error['type']), 'code' => $error['type'], 'trace' => [],
            ]);
            self::respondToAjax('A fatal error occurred. Please check the system logs.');
        }
    }
}

set_error_handler(['Profess0rPayLogger', 'handleError']);
set_exception_handler(['Profess0rPayLogger', 'handleException']);
register_shutdown_function(['Profess0rPayLogger', 'handleShutdown']);
