<?php
if (!defined('Profess0rPay_INIT') || empty($admin)) { http_response_code(403); exit; }

$maintenanceLock = fopen(sys_get_temp_dir().'/pp-notify-'.hash('sha256',__DIR__).'.lock','c+');
if (!$maintenanceLock || !flock($maintenanceLock, LOCK_EX|LOCK_NB)) return;
try {
$lastRun=(int)stream_get_contents($maintenanceLock);
if (time()-$lastRun<60) return;
ftruncate($maintenanceLock,0); rewind($maintenanceLock); fwrite($maintenanceLock,(string)time()); fflush($maintenanceLock);
        
        $devices = json_decode(getData($db_prefix.'device', "WHERE status = 'used' AND (android_level IS NULL OR android_level <> 'iOS')"), true);
        if (isset($devices['status']) && $devices['status'] == true) {
            foreach ($devices['response'] as $device) {
                $device_name = (string)($device['name'] ?? '');
                $device_id = (string)($device['id'] ?? '');
                $last_active = strtotime((string)($device['updated_date'] ?? '').' UTC');
                if ($last_active === false || $last_active <= 0) { $last_active = time(); }
                $now = time();
                
                $lockFile = __DIR__ . '/../tmp/offline_alert_' . $device_id . '.txt';
                if (($now - $last_active) > 3600) {
                    if (!file_exists(__DIR__ . '/../tmp')) {
                        @mkdir(__DIR__ . '/../tmp', 0755, true);
                    }
                    $last_alert = @file_get_contents($lockFile);
                    if (!$last_alert || ($now - (int)$last_alert) > 86400) { 
                        if (function_exists('addNotification')) {
                            addNotification("Device Offline", "Device '" . $device_name . "' has been offline for over an hour. Check battery or internet!", "warning", ['event_key'=>'offline:'.$device_id.':'.floor(time()/86400)]);
                            @file_put_contents($lockFile, $now);
                        }
                    }
                } else {
                    if (file_exists($lockFile)) {
                        @unlink($lockFile);
                    }
                }
            }
        }

        
        $updateLockFile = __DIR__ . '/../tmp/last_update_check.txt';
        if (!file_exists(__DIR__ . '/../tmp')) {
            @mkdir(__DIR__ . '/../tmp', 0755, true);
        }
        $mtime = @filemtime($updateLockFile);
        if ($mtime === false) { $mtime = 0; }
        if (!file_exists($updateLockFile) || (time() - $mtime) > 43200) {
            @file_put_contents($updateLockFile, time());
            $updaterClass = __DIR__ . '/../pp-include/class-updater.php';
            if ($updaterClass && file_exists($updaterClass)) {
                require_once $updaterClass;
                try {
                    $updater = new Profess0rPayUpdater();
                    $latestRelease = $updater->getLatestRelease();
                    if ($latestRelease && isset($latestRelease['tag_name'])) {
                        $currentVersion = '1.0.0';
                        $pdo = connectDatabase();
                        $stmt = $pdo->prepare("SELECT `value` FROM `{$db_prefix}env` WHERE `option_name` = 'pp_version'");
                        $stmt->execute();
                        if($val = $stmt->fetchColumn()) {
                            $currentVersion = $val;
                        }
                        if (version_compare($currentVersion, ltrim($latestRelease['tag_name'], 'v'), '<')) {
                            $recentUpdateAlerts = json_decode(getData($db_prefix.'notifications', "WHERE type='info' AND title='System Update Available' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"), true);
                            if (isset($recentUpdateAlerts['status']) && $recentUpdateAlerts['status'] == false && function_exists('addNotification')) {
                                addNotification("System Update Available", "New version " . $latestRelease['tag_name'] . " is available. Go to System Settings to update!", "info");
                            }
                        }
                    }
                } catch (Exception $e) {}
            }
        }

        // Official GitHub Broadcast Announcements (checked every 6 hours, zero tracking)
        $announceLockFile = __DIR__ . '/../tmp/last_announcement_check.txt';
        $announceMtime = @filemtime($announceLockFile);
        if ($announceMtime === false) { $announceMtime = 0; }
        if ((!file_exists($announceLockFile) || (time() - $announceMtime) > 21600) && function_exists('curl_init') && function_exists('addNotification')) {
            @file_put_contents($announceLockFile, (string)time());
            try {
                $ch = curl_init('https://raw.githubusercontent.com/profess0r-null/profess0rpay/main/announcements.json');
                if ($ch) {
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_USERAGENT => 'Profess0rPay-Announcements',
                        CURLOPT_CONNECTTIMEOUT => 3,
                        CURLOPT_TIMEOUT => 5,
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_SSL_VERIFYHOST => 2,
                        CURLOPT_FOLLOWLOCATION => false,
                    ]);
                    $raw = curl_exec($ch);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($code === 200 && is_string($raw) && strlen($raw) < 262144) {
                        $decoded = json_decode($raw, true);
                        $items = (is_array($decoded) && isset($decoded['announcements']) && is_array($decoded['announcements']))
                            ? $decoded['announcements']
                            : (is_array($decoded) && array_is_list($decoded) ? $decoded : []);
                        if ($items) {
                            $currentVersion = '2.0.0';
                            $pdo = connectDatabase();
                            $stmt = $pdo->prepare("SELECT `value` FROM `{$db_prefix}env` WHERE `option_name` = 'pp_version'");
                            $stmt->execute();
                            if ($val = $stmt->fetchColumn()) {
                                $currentVersion = ltrim((string)$val, 'vV');
                            }
                            $count = 0;
                            foreach ($items as $item) {
                                if (!is_array($item) || ++$count > 20) break;
                                $id = trim((string)($item['id'] ?? ''));
                                $title = trim((string)($item['title'] ?? ''));
                                $msg = trim((string)($item['message'] ?? ''));
                                if ($id === '' || $title === '' || $msg === '') continue;
                                $expires = trim((string)($item['expires_at'] ?? ''));
                                if ($expires !== '') {
                                    $expTs = strtotime($expires . ' UTC');
                                    if ($expTs !== false && $expTs < time()) continue;
                                }
                                $minV = ltrim(trim((string)($item['min_version'] ?? '')), 'vV');
                                $maxV = ltrim(trim((string)($item['max_version'] ?? '')), 'vV');
                                if ($minV !== '' && version_compare($currentVersion, $minV, '<')) continue;
                                if ($maxV !== '' && version_compare($currentVersion, $maxV, '>')) continue;
                                $type = in_array(($item['type'] ?? 'info'), ['info', 'success', 'warning', 'error'], true) ? $item['type'] : 'info';
                                $target = trim((string)($item['url'] ?? $item['target'] ?? ''));
                                addNotification($title, $msg, $type, [
                                    'event_key' => 'broadcast:' . $id,
                                    'category' => 'system',
                                    'target' => $target,
                                ]);
                            }
                        }
                    }
                }
            } catch (Throwable $e) {}
        }

} finally { flock($maintenanceLock,LOCK_UN); fclose($maintenanceLock); }
