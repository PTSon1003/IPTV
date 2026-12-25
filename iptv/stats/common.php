<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/*
 * A single lock protects read-modify-write operations across all JSON files.
 * Call this around any operation that updates shared statistics.
 */
function with_data_lock(callable $callback) {
    ensure_storage();
    $lockPath = DATA_DIR . '/statistics.lock';
    $fp = @fopen($lockPath, 'c');
    if ($fp === false) {
        throw new RuntimeException('Cannot open statistics lock file');
    }
    try {
        if (!flock($fp, LOCK_EX)) {
            throw new RuntimeException('Cannot lock statistics data');
        }
        return $callback();
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function ensure_storage(): void {
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0750, true) && !is_dir(DATA_DIR)) {
        throw new RuntimeException('Cannot create statistics data directory');
    }
    foreach ([SESSIONS_FILE => '{}', CLIENTS_FILE => '{}'] as $file => $initial) {
        if (!is_file($file)) {
            @file_put_contents($file, $initial, LOCK_EX);
        }
    }
}

function json_read(string $file, array $fallback = []): array {
    ensure_storage();
    if (!is_file($file)) return $fallback;
    $raw = @file_get_contents($file);
    if ($raw === false || trim($raw) === '') return $fallback;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function json_write(string $file, array $value): bool {
    ensure_storage();
    $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) return false;

    // Unique temporary file prevents concurrent requests sharing the same .tmp file.
    $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    if (@rename($tmp, $file)) return true;
    @unlink($tmp);
    return false;
}

function append_event(array $event): void {
    ensure_storage();
    $line = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($line === false) return;

    $fp = @fopen(EVENTS_FILE, 'c');
    if ($fp === false) return;
    try {
        if (!flock($fp, LOCK_EX)) return;
        clearstatcache(true, EVENTS_FILE);
        $size = @filesize(EVENTS_FILE);
        if ($size !== false && $size > MAX_LOG_BYTES) {
            flock($fp, LOCK_UN);
            fclose($fp);
            $backup = EVENTS_FILE . '.' . date('Ymd-His') . '.bak';
            @rename(EVENTS_FILE, $backup);
            $fp = @fopen(EVENTS_FILE, 'c');
            if ($fp === false) return;
            if (!flock($fp, LOCK_EX)) return;
        }
        fseek($fp, 0, SEEK_END);
        fwrite($fp, $line . PHP_EOL);
        fflush($fp);
    } finally {
        if (is_resource($fp)) {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }
}

function client_info(string $ua): array {
    // Retained for compatibility with older dashboard/history code.
    $u = strtolower($ua);
    $os = 'Unknown';
    if (strpos($u, 'android') !== false) $os = 'Android';
    elseif (strpos($u, 'iphone') !== false || strpos($u, 'ipad') !== false || strpos($u, 'ios') !== false) $os = 'iOS';
    elseif (strpos($u, 'windows') !== false) $os = 'Windows';
    elseif (strpos($u, 'mac os') !== false || strpos($u, 'macintosh') !== false) $os = 'macOS';
    elseif (strpos($u, 'linux') !== false) $os = 'Linux';

    $browser = 'Unknown';
    if (strpos($u, 'edg/') !== false) $browser = 'Edge';
    elseif (strpos($u, 'opr/') !== false || strpos($u, 'opera') !== false) $browser = 'Opera';
    elseif (strpos($u, 'firefox/') !== false || strpos($u, 'fxios/') !== false) $browser = 'Firefox';
    elseif (strpos($u, 'samsungbrowser/') !== false) $browser = 'Samsung Internet';
    elseif (strpos($u, 'crios/') !== false || strpos($u, 'chrome/') !== false) $browser = 'Chrome';
    elseif (strpos($u, 'safari/') !== false && strpos($u, 'chrome/') === false) $browser = 'Safari';
    elseif (strpos($u, 'wv') !== false || strpos($u, 'webview') !== false) $browser = 'Android WebView';

    $client = 'Browser';
    if ($browser === 'Android WebView') $client = 'App/WebView';
    if (preg_match('/pcrtv|pcr-tv/i', $ua)) {
        $client = 'PCRTV App';
        $browser = 'App';
    } elseif (preg_match('/okhttp|exoplayer|libvlc|dalvik/i', $ua) && $os === 'Android') {
        $client = 'Android App';
        $browser = 'App/HTTP client';
    }

    $device = 'Unknown';
    if (strpos($u, 'android') !== false) {
        $device = (strpos($u, 'tv') !== false || strpos($u, 'aft') !== false || strpos($u, 'smart-tv') !== false) ? 'Android TV/Box' : 'Android device';
    } elseif (strpos($u, 'ipad') !== false) $device = 'Tablet';
    elseif (strpos($u, 'iphone') !== false) $device = 'iPhone';
    elseif (strpos($u, 'windows') !== false || strpos($u, 'macintosh') !== false || strpos($u, 'linux') !== false) $device = 'Computer';

    return ['client_type' => $client, 'browser' => $browser, 'os' => $os, 'device' => $device];
}

function request_ip(): string {
    // Trust REMOTE_ADDR only. Configure trusted proxy handling separately if needed.
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
}

function safe_text($value, int $max = 160): string {
    $s = trim((string)$value);
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s) ?? '';
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

function json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_admin(): void {
    if (empty($_SESSION['admin'])) {
        header('Location: login.php');
        exit;
    }
}
