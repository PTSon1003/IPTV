<?php
declare(strict_types=1);

define('DATA_DIR', __DIR__ . '/data/');
define('USER_DIR', DATA_DIR . 'users/');
define('SESSION_DIR', DATA_DIR . 'sessions/');
define('APP_VERSION', '4.1.4');
if (!defined('MAX_DATA_SIZE')) {
    define('MAX_DATA_SIZE', 2000000);
}

foreach ([DATA_DIR, USER_DIR, SESSION_DIR] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create data directory');
    }
}

function json_response(array $data): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function valid_username(string $username): bool {
    return (bool)preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username);
}

function user_file(string $username): string {
    return USER_DIR . hash('sha256', strtolower($username)) . '.json';
}

function get_user(string $username): ?array {
    $file = user_file($username);
    if (!is_file($file)) return null;
    $raw = file_get_contents($file);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function save_user(array $user): bool {
    if (empty($user['username']) || !is_string($user['username'])) return false;
    $file = user_file($user['username']);
    $json = json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) return false;
    try {
        $temp = $file . '.' . bin2hex(random_bytes(5)) . '.tmp';
    } catch (Throwable $e) {
        return false;
    }
    if (file_put_contents($temp, $json, LOCK_EX) === false) return false;
    if (!rename($temp, $file)) {
        @unlink($temp);
        return false;
    }
    return true;
}

/**
 * Temporary lock uses locked_until (Unix timestamp).
 * Expired locks are ignored automatically; status=inactive remains a permanent block.
 */
function user_is_blocked(array $user): bool {
    if (($user['status'] ?? '') !== 'active') return true;
    $until = (int)($user['locked_until'] ?? 0);
    return $until > time();
}

function user_block_message(array $user): string {
    if (($user['status'] ?? '') !== 'active') {
        return 'Tài khoản đã bị vô hiệu hóa. Vui lòng liên hệ quản trị viên.';
    }
    $until = (int)($user['locked_until'] ?? 0);
    if ($until > time()) {
        return 'Tài khoản đang bị khóa đến ' . date('d/m/Y H:i', $until) . '.';
    }
    return '';
}
