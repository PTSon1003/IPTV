<?php
declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';
const CONFIG_FILE = DATA_DIR . '/config.json';
const UPLOAD_DIR = __DIR__ . '/uploads';

function ensure_storage(): void {
    foreach ([DATA_DIR, UPLOAD_DIR] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
    if (!is_file(CONFIG_FILE)) {
        $initial = [
            'message' => '',
            'logo' => '',
            'bongda_url' => ''
        ];
        file_put_contents(CONFIG_FILE, json_encode($initial, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}

function load_config(): array {
    ensure_storage();
    $raw = file_get_contents(CONFIG_FILE);
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}

function save_config(array $config): void {
    ensure_storage();
    $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents(CONFIG_FILE, $json, LOCK_EX) === false) {
        throw new RuntimeException('Không thể ghi config.json. Hãy cấp quyền ghi cho thư mục data.');
    }
}

function base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Chỉ lấy host hợp lệ, không lấy dữ liệu URL từ form.
    if (!preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($dir, '/');
    return $scheme . '://' . $host . ($dir === '' ? '' : $dir);
}

function valid_http_url(string $url): bool {
    if ($url === '') return true;
    if (filter_var($url, FILTER_VALIDATE_URL) === false) return false;
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function start_admin_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Strict',
            'secure' => $secure,
            'path' => '/'
        ]);
        session_start();
    }
}

function is_logged_in(): bool {
    start_admin_session();
    return !empty($_SESSION['viptv_admin']);
}

function csrf_token(): string {
    start_admin_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void {
    start_admin_session();
    $sent = (string)($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $sent)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ (CSRF). Hãy tải lại trang.');
    }
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
