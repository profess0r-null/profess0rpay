<?php
declare(strict_types=1);

if (!defined('Profess0rPay_INIT')) {
    http_response_code(403);
    exit;
}

final class Profess0rPayUpdater
{
    private const REPOSITORY = 'profess0r-null/profess0rpay';

    public function checkPreflight(): array
    {
        $errors = [];
        if (!class_exists(ZipArchive::class)) $errors[] = 'ZipArchive is required.';
        if (!function_exists('curl_init')) $errors[] = 'cURL is required.';
        if (!is_writable(dirname(__DIR__, 2))) $errors[] = 'The application directory is not writable.';
        return $errors;
    }

    public function getLatestRelease(bool $forceRefresh = false): ?array
    {
        $cacheFile = sys_get_temp_dir().'/profess0rpay-release-cache.json';
        if (!$forceRefresh && is_file($cacheFile) && (time() - (int) @filemtime($cacheFile)) < 900) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['tag_name'])) {
                return $cached;
            }
        }

        $handle = curl_init('https://api.github.com/repos/'.self::REPOSITORY.'/releases/latest');
        if ($handle) {
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT => 'Profess0rPay-Updater',
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            curl_close($handle);
            $release = $status === 200 && is_string($response) ? json_decode($response, true) : null;
            if (is_array($release) && !empty($release['tag_name'])) {
                @file_put_contents($cacheFile, json_encode($release));
                return $release;
            }
        }

        // Fallback when GitHub API is rate-limited (HTTP 403 on shared/CGNAT IPs):
        // Follow the public /releases/latest redirect (no API rate limit).
        $web = curl_init('https://github.com/'.self::REPOSITORY.'/releases/latest');
        if ($web) {
            curl_setopt_array($web, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_NOBODY => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT => 'Profess0rPay-Updater',
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $headers = (string) curl_exec($web);
            curl_close($web);
            if (preg_match('/^location:\s*https:\/\/github\.com\/'.preg_quote(self::REPOSITORY, '/').'\/releases\/tag\/(v?[0-9]+(?:\.[0-9]+){1,3})/im', $headers, $m)) {
                $tag = trim($m[1]);
                $verNum = ltrim($tag, 'vV');
                $shortVer = preg_replace('/\.0$/', '', $verNum);
                $localNotesPath = dirname(__DIR__, 2).'/docs/RELEASE_NOTES_'.$tag.'.md';
                $fallbackBody = is_file($localNotesPath)
                    ? trim((string) @file_get_contents($localNotesPath))
                    : 'Official GitHub release '.$tag.'. View full release notes at https://github.com/'.self::REPOSITORY.'/releases/tag/'.$tag;
                $fallback = [
                    'tag_name' => $tag,
                    'name' => 'Profess0rPay '.$tag,
                    'body' => $fallbackBody,
                    'html_url' => 'https://github.com/'.self::REPOSITORY.'/releases/tag/'.$tag,
                    'assets' => [
                        [
                            'name' => 'Profess0rPay-v'.$shortVer.'.zip',
                            'browser_download_url' => 'https://github.com/'.self::REPOSITORY.'/releases/download/'.$tag.'/Profess0rPay-v'.$shortVer.'.zip',
                        ],
                    ],
                ];
                @file_put_contents($cacheFile, json_encode($fallback));
                return $fallback;
            }
        }

        return null;
    }

    public static function progressFile(?string $root = null): string
    {
        $dir = $root ?? dirname(__DIR__, 2);
        return sys_get_temp_dir().'/profess0rpay-update-progress-'.hash('sha256', $dir).'.json';
    }

    public static function readProgress(?string $root = null): array
    {
        $file = self::progressFile($root);
        if (!is_file($file)) {
            return ['active' => false, 'percent' => 0, 'stage' => 'idle', 'label' => '', 'detail' => ''];
        }
        $raw = @file_get_contents($file);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            return ['active' => false, 'percent' => 0, 'stage' => 'idle', 'label' => '', 'detail' => ''];
        }
        return $data;
    }

    private function writeProgress(string $root, int $percent, string $stage, string $label, string $detail, bool $active = true): void
    {
        $payload = [
            'active' => $active,
            'percent' => max(0, min(100, $percent)),
            'stage' => $stage,
            'label' => $label,
            'detail' => $detail,
            'ts' => time(),
        ];
        @file_put_contents(self::progressFile($root), json_encode($payload), LOCK_EX);
    }

    public function applyLatest(string $currentVersion): string
    {
        $root = dirname(__DIR__, 2);
        $this->writeProgress($root, 2, 'preflight', 'Checking server requirements...', 'Verifying permissions and latest release.');
        $errors = $this->checkPreflight();
        if ($errors) {
            $this->writeProgress($root, 0, 'error', 'Preflight failed', implode(' ', $errors), false);
            throw new InvalidArgumentException(implode(' ', $errors));
        }
        $release = $this->getLatestRelease();
        $version = ltrim((string) ($release['tag_name'] ?? ''), 'vV');
        if (!preg_match('/\A[0-9]+(?:\.[0-9]+){1,3}\z/', $version)) {
            $this->writeProgress($root, 0, 'error', 'Release error', 'The release version could not be verified.', false);
            throw new InvalidArgumentException('The release version could not be verified.');
        }
        if (version_compare($version, $currentVersion, '<')) {
            $this->writeProgress($root, 0, 'error', 'Downgrade blocked', 'Cannot downgrade to an older version.', false);
            throw new InvalidArgumentException('Cannot downgrade to an older version.');
        }

        $url = null;
        $prefix = 'https://github.com/'.self::REPOSITORY.'/releases/download/';
        foreach ($release['assets'] ?? [] as $asset) {
            $candidate = $asset['browser_download_url'] ?? '';
            if (str_ends_with((string) ($asset['name'] ?? ''), '.zip') && str_starts_with($candidate, $prefix)) {
                $url = $candidate;
                break;
            }
        }
        if ($url === null) {
            $this->writeProgress($root, 0, 'error', 'No ZIP asset', 'The release has no downloadable ZIP package.', false);
            throw new InvalidArgumentException('The release has no downloadable ZIP package.');
        }

        $lock = fopen(sys_get_temp_dir().'/profess0rpay-update-'.hash('sha256', $root).'.lock', 'c');
        if (!$lock) throw new RuntimeException('Could not initialize the update lock.');
        $staging = null;
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) throw new InvalidArgumentException('An update is already running.');
            $staging = ppPrivateUpdateDirectory();
            $archive = $staging.'/release.zip';
            mkdir($staging.'/files', 0700);
            mkdir($staging.'/originals', 0700);
            $this->writeProgress($root, 5, 'download', 'Downloading release v'.$version.'...', 'Connecting to GitHub Releases...');
            $this->download($url, $archive, $root, $version);
            $this->writeProgress($root, 55, 'extract', 'Extracting release files...', 'Verifying archive integrity...');
            if (getenv('PP_UPDATE_PUBLIC_KEY')) {
                ppExtractSignedUpdate($archive, $staging.'/files', $root);
                $versionFile = $staging.'/files/update.json';
                $details = is_file($versionFile) ? json_decode(file_get_contents($versionFile), true) : null;
                if (($details['version'] ?? null) !== $version) throw new InvalidArgumentException('The signed package version differs from the release version.');
            } else {
                $this->extractSafeGithubZip($archive, $staging.'/files', $root);
            }
            $this->writeProgress($root, 80, 'install', 'Installing updated files...', 'Preserving your configuration and database.');
            $this->install($staging, $root);
            $this->writeProgress($root, 97, 'finalize', 'Finalizing update...', 'Applying database schema updates and cleaning up obsolete files...');
            self::ensureSchemaUpgrades();
            self::cleanupObsoleteFiles($root);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $this->writeProgress($root, 100, 'done', 'Update installed!', 'Reloading your updated Profess0rPay panel...', false);
            return $version;
        } catch (Throwable $e) {
            $this->writeProgress($root, 0, 'error', 'Update failed', $e->getMessage(), false);
            throw $e;
        } finally {
            if ($staging !== null) deleteFolder($staging);
            fclose($lock);
        }
    }

    private function download(string $url, string $destination, string $root, string $version): void
    {
        $handle = curl_init($url);
        $file = fopen($destination, 'xb');
        if (!$handle || !$file) throw new RuntimeException('Could not prepare the release download.');
        $received = 0;
        $lastWrite = 0.0;
        try {
            curl_setopt_array($handle, [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Profess0rPay-Updater',
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 180,
                CURLOPT_NOPROGRESS => false,
                CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) use ($root, $version, &$lastWrite): int {
                    $now = microtime(true);
                    if ($dlNow > 0 && ($now - $lastWrite >= 0.35 || ($dlTotal > 0 && $dlNow >= $dlTotal))) {
                        $lastWrite = $now;
                        $mbNow = number_format($dlNow / 1048576, 1);
                        if ($dlTotal > 0) {
                            $pct = 5 + (int) round(min(1.0, $dlNow / $dlTotal) * 50);
                            $mbTot = number_format($dlTotal / 1048576, 1);
                            $this->writeProgress($root, $pct, 'download', 'Downloading release v'.$version.'...', $mbNow.' MB / '.$mbTot.' MB downloaded');
                        } else {
                            $pct = min(50, 5 + (int) round($dlNow / (512 * 1024)));
                            $this->writeProgress($root, $pct, 'download', 'Downloading release v'.$version.'...', $mbNow.' MB downloaded');
                        }
                    }
                    return 0;
                },
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use ($file, &$received): int {
                    $received += strlen($chunk);
                    return $received > 100 * 1024 * 1024 ? 0 : (int) fwrite($file, $chunk);
                },
            ]);
            if (curl_exec($handle) === false || curl_getinfo($handle, CURLINFO_HTTP_CODE) !== 200 || $received === 0) {
                throw new RuntimeException('The release download failed.');
            }
        } finally {
            curl_close($handle);
            fclose($file);
        }
    }

    private function extractSafeGithubZip(string $archive, string $dest, string $root): void
    {
        $zip = new ZipArchive();
        if ($zip->open($archive) !== true) {
            throw new RuntimeException('Could not open the downloaded release ZIP.');
        }
        try {
            $totalEntries = $zip->numFiles;
            if ($totalEntries === 0) {
                throw new RuntimeException('The downloaded release ZIP is empty.');
            }
            for ($i = 0; $i < $totalEntries; $i++) {
                if ($i === 0 || ($i % 25 === 0) || $i === $totalEntries - 1) {
                    $pct = 55 + (int) round((($i + 1) / $totalEntries) * 25);
                    $this->writeProgress($root, $pct, 'extract', 'Extracting release files...', ($i + 1).' / '.$totalEntries.' files extracted');
                }
                $rawName = $zip->getNameIndex($i);
                if (!is_string($rawName) || $rawName === '' || str_contains($rawName, "\0")) continue;
                $norm = str_replace('\\', '/', $rawName);
                if (str_ends_with($norm, '/')) continue;
                $norm = ltrim($norm, '/');
                $parts = explode('/', $norm);
                foreach ($parts as $part) {
                    if ($part === '' || $part === '.' || $part === '..') {
                        throw new RuntimeException('Release archive contains an unsafe path.');
                    }
                }
                if (preg_match('~^(?:pp-config\.php$|pp-media/|pp-content/(?:tmp|backups)/|install/install\.lock$|\.git/)~i', $norm)) {
                    continue;
                }
                $target = $dest.'/'.$norm;
                $parent = dirname($target);
                if (!is_dir($parent) && !mkdir($parent, 0755, true)) {
                    throw new RuntimeException('Could not prepare staging directory.');
                }
                $stream = $zip->getStream($rawName);
                if (!$stream) throw new RuntimeException('Could not read entry from release ZIP.');
                $out = fopen($target, 'wb');
                if (!$out) {
                    fclose($stream);
                    throw new RuntimeException('Could not write staged update file.');
                }
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
            }
        } finally {
            $zip->close();
        }
    }

    private function install(string $staging, string $root): void
    {
        $source = $staging.'/files';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
        $items = iterator_to_array($iterator, false);
        $totalItems = max(1, count($items));
        $applied = [];
        try {
            foreach ($items as $idx => $item) {
                $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
                if (in_array($relative, ['update.json', 'update.sql'], true)) continue;
                if (preg_match('~^(?:pp-config\.php$|pp-media/|pp-content/(?:tmp|backups)/|install/install\.lock$)~i', $relative)) {
                    throw new RuntimeException('The release contains a protected application file.');
                }
                $target = $root.'/'.$relative;
                $backup = null;
                if (is_file($target)) {
                    $backup = $staging.'/originals/'.count($applied);
                    if (!copy($target, $backup)) throw new RuntimeException('Could not back up an application file.');
                }
                $parent = dirname($target);
                if (!is_dir($parent) && !mkdir($parent, 0755, true)) throw new RuntimeException('Could not create an application directory.');
                $applied[$target] = $backup;
                if (!copy($item->getPathname(), $target)) throw new RuntimeException('Could not install an application file.');
                if ($idx === 0 || ($idx % 25 === 0) || $idx === $totalItems - 1) {
                    $pct = 80 + (int) round((($idx + 1) / $totalItems) * 16);
                    $this->writeProgress($root, $pct, 'install', 'Installing updated files...', ($idx + 1).' / '.$totalItems.' files installed');
                }
            }
            if (is_file($source.'/update.sql')) runSql($source.'/update.sql');
        } catch (Throwable $error) {
            foreach (array_reverse($applied, true) as $target => $backup) {
                if ($backup !== null) {
                    if (!copy($backup, $target)) error_log('An update file could not be restored.');
                } elseif (is_file($target)) {
                    unlink($target);
                }
            }
            throw $error;
        }
    }

    /**
     * Safely ensure idempotent schema upgrades on existing installations after code updates.
     */
    public static function ensureSchemaUpgrades(): void
    {
        if (function_exists('pp_ensure_sms_data_bank_type')) {
            pp_ensure_sms_data_bank_type();
        }
        if (function_exists('pp_ensure_transaction_expired_enum')) {
            pp_ensure_transaction_expired_enum();
        }
        if (function_exists('pp_ensure_legacy_admin_roles')) {
            pp_ensure_legacy_admin_roles();
        }
        self::cleanupObsoleteFiles(dirname(__DIR__, 2));
    }

    /**
     * Safely remove known obsolete Profess0rPay-only files left over from older versions.
     * Never touches pp-config.php, pp-media/, .htaccess, cPanel folders, or custom user files.
     */
    public static function cleanupObsoleteFiles(string $root): int
    {
        $removed = 0;
        $realRoot = realpath($root);
        if ($realRoot === false || $realRoot === '') {
            return 0;
        }
        $realRootNorm = rtrim(str_replace('\\', '/', $realRoot), '/') . '/';

        $obsoleteFiles = [
            'Profess0rPay.apk',
            'mail_test.php',
            'test_update.php',
            'create_release.php',
            'create_hotfix.php',
            'check_zip.php',
            'cleanup.php',
            'fix_zip.php',
            'append_chat.php',
            'export_chat.php',
            'chat_history_backup.md',
            'pp-content/pp-include/pp-adapter-trace.php',
            'assets/images/cellfin_agent.jpg',
            'assets/images/demo.png',
            'assets/images/supported-apps.png',
            'downloads/profess0rpay-woocommerce.zip',
            'profess0rpay-plugins/profess0rpay_smm_module_new_v2.1.zip',
            'profess0rpay-plugins/profess0rpay_smm_v1.zip',
            'profess0rpay-plugins/profess0rpay_smmmodule_modified.zip',
            'profess0rpay-plugins/profess0rpay_whmcs_module_v2.2.zip',
            'profess0rpay-plugins/profess0rpay_wordpress_api3.1.zip',
            'profess0rpay-plugins/profess0rpay_wordpress_v0.4.zip',
        ];

        // Remove install/database.sql only when already installed
        if (is_file($realRootNorm . 'pp-config.php')) {
            $obsoleteFiles[] = 'install/database.sql';
        }

        foreach ($obsoleteFiles as $rel) {
            try {
                $candidate = $realRootNorm . ltrim($rel, '/');
                if (!is_file($candidate) && !is_link($candidate)) continue;
                $realTarget = realpath($candidate);
                if ($realTarget === false) continue;
                $realTargetNorm = str_replace('\\', '/', $realTarget);
                if (strpos($realTargetNorm, $realRootNorm) !== 0) continue;
                if (@unlink($realTarget)) {
                    $removed++;
                }
            } catch (Throwable $ignore) {
            }
        }

        // Remove legacy Profess0rPay-only folders only if completely empty
        foreach (['downloads', 'profess0rpay-plugins'] as $emptyDir) {
            try {
                $dirPath = $realRootNorm . $emptyDir;
                if (!is_dir($dirPath)) continue;
                $entries = @scandir($dirPath);
                if (is_array($entries) && count(array_diff($entries, ['.', '..'])) === 0) {
                    @rmdir($dirPath);
                }
            } catch (Throwable $ignore) {
            }
        }

        return $removed;
    }

    /**
     * Evaluate whether conditions are currently safe for an unattended auto-update.
     */
    public function evaluateAutoUpdateSafety(): array
    {
        global $db_prefix, $pp_demo_mode;
        if (!empty($pp_demo_mode)) {
            return ['safe' => false, 'reason' => 'Disabled in demo mode.'];
        }
        if (!function_exists('get_env') || get_env('auto_update_enabled', 'both', 'disabled') !== 'enabled') {
            return ['safe' => false, 'reason' => 'Smart Auto-Update is turned off.'];
        }
        $preflight = $this->checkPreflight();
        if (!empty($preflight)) {
            return ['safe' => false, 'reason' => 'Server pre-flight check failed: ' . implode(' ', $preflight)];
        }
        $root = dirname(__DIR__, 2);
        $lockPath = sys_get_temp_dir() . '/profess0rpay-update-' . hash('sha256', $root) . '.lock';
        $lockCheck = @fopen($lockPath, 'c');
        if ($lockCheck) {
            $locked = !flock($lockCheck, LOCK_EX | LOCK_NB);
            if (!$locked) flock($lockCheck, LOCK_UN);
            fclose($lockCheck);
            if ($locked) {
                return ['safe' => false, 'reason' => 'Another update is currently running.'];
            }
        }
        try {
            $pdo = connectDatabase();
            if ($pdo) {
                $cutoff = gmdate('Y-m-d H:i:s', time() - 900);
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$db_prefix}transaction` WHERE status IN ('initiated', 'pending') AND updated_date >= ?");
                $stmt->execute([$cutoff]);
                $activeCount = (int) $stmt->fetchColumn();
                if ($activeCount > 0) {
                    return ['safe' => false, 'reason' => "Deferred: {$activeCount} active checkout session(s) in the last 15 minutes."];
                }
            }
        } catch (Throwable $e) {
            return ['safe' => false, 'reason' => 'Could not verify checkout idle state.'];
        }
        return ['safe' => true, 'reason' => 'Checkout is idle and server is ready.'];
    }

    /**
     * Run an unattended update only when opted-in, cooldown elapsed, checkout is idle, and a stable newer release is ready.
     */
    public static function runAutoUpdateIfSafe(): array
    {
        global $db_prefix;
        if (!function_exists('get_env') || !function_exists('set_env') || get_env('auto_update_enabled', 'both', 'disabled') !== 'enabled') {
            return ['status' => 'skipped', 'reason' => 'Disabled'];
        }
        $now = time();
        $lastAttempt = (int) get_env('auto_update_last_attempt', 'both', '0');
        if ($lastAttempt > 0 && ($now - $lastAttempt) < 21600) {
            return ['status' => 'skipped', 'reason' => 'Cooldown active'];
        }

        $updater = new self();
        $safety = $updater->evaluateAutoUpdateSafety();
        set_env('auto_update_last_checked', gmdate('Y-m-d H:i:s', $now), 'both');
        if (empty($safety['safe'])) {
            set_env('auto_update_last_status', (string) ($safety['reason'] ?? 'Deferred'), 'both');
            return ['status' => 'deferred', 'reason' => $safety['reason'] ?? 'Unsafe'];
        }

        set_env('auto_update_last_attempt', (string) $now, 'both');
        $release = $updater->getLatestRelease(true);
        $latestVer = ltrim((string) ($release['tag_name'] ?? ''), 'vV');
        $currentVer = ltrim((string) (get_env('pp_version') ?: '0'), 'vV');
        if (!is_array($release) || !preg_match('/\A[0-9]+(?:\.[0-9]+){1,3}\z/', $latestVer)) {
            set_env('auto_update_last_status', 'Could not verify latest release.', 'both');
            return ['status' => 'error', 'reason' => 'Release unavailable'];
        }
        if (!empty($release['prerelease']) || !empty($release['draft'])) {
            set_env('auto_update_last_status', 'Skipped non-stable release.', 'both');
            return ['status' => 'skipped', 'reason' => 'Non-stable release'];
        }
        if (!version_compare($latestVer, $currentVer, '>')) {
            set_env('auto_update_last_status', 'Up to date (v' . $currentVer . ').', 'both');
            return ['status' => 'noop', 'reason' => 'Already on latest'];
        }
        $pubTs = !empty($release['published_at']) ? strtotime((string) $release['published_at']) : 0;
        if ($pubTs > 0 && ($now - $pubTs) < 600) {
            set_env('auto_update_last_status', 'Waiting 10m after release publish for asset stability.', 'both');
            return ['status' => 'deferred', 'reason' => 'Publish grace window'];
        }

        try {
            @ignore_user_abort(true);
            @set_time_limit(300);
            $installedVer = $updater->applyLatest($currentVer);
            set_env('pp_version', $installedVer, 'both');
            set_env('auto_update_last_status', 'Auto-updated cleanly to v' . $installedVer . '.', 'both');
            $pdo = connectDatabase();
            if ($pdo) {
                $pdo->prepare("INSERT INTO `{$db_prefix}update_logs` (version, status, log, created_at) VALUES (?, 'Success', 'Smart auto-update installed while checkout was idle.', ?)")->execute([$installedVer, getCurrentDatetime('Y-m-d H:i:s')]);
            }
            return ['status' => 'updated', 'version' => $installedVer];
        } catch (Throwable $e) {
            set_env('auto_update_last_status', 'Auto-update error: ' . $e->getMessage(), 'both');
            error_log('Smart auto-update failed: ' . $e->getMessage());
            return ['status' => 'error', 'reason' => $e->getMessage()];
        }
    }
}

function ppRunSystemUpdate(array $user, array $permission): array
{
    global $db_prefix;
    $role = $user['role'] ?? '';
    if ($role !== 'admin' || !canAccessPage($permission, 'system_settings', $role) || !hasPermission($permission, 'system_settings', 'manage_update', $role)) {
        return ['status' => 'error', 'message' => 'Only the owner administrator can update the system.'];
    }
    try {
        ignore_user_abort(true);
        set_time_limit(300);
        $current = ltrim((string) (get_env('pp_version') ?: '0'), 'vV');
        $version = (new Profess0rPayUpdater())->applyLatest($current);
        set_env('pp_version', $version, 'both');
        $log = connectDatabase()->prepare("INSERT INTO `{$db_prefix}update_logs` (version, status, log, created_at) VALUES (?, 'Success', ?, ?)");
        $log->execute([$version, getenv('PP_UPDATE_PUBLIC_KEY') ? 'Signed release installed.' : 'Official GitHub release installed.', getCurrentDatetime('Y-m-d H:i:s')]);
        return ['status' => 'success', 'version' => $version];
    } catch (InvalidArgumentException $error) {
        return ['status' => 'error', 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        error_log('System update failed: '.$error->getMessage());
        return ['status' => 'error', 'message' => 'The update could not be verified or installed.'];
    }
}
