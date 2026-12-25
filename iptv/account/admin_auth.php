<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function pcrtv_admin_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    $https = (
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
        (($_SERVER['SERVER_PORT'] ?? '') === '443')
    );

    session_name('PCRTV_ADMIN_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/iptv/account/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

function pcrtv_require_admin(): array {
    pcrtv_admin_session_start();

    $username = (string)($_SESSION['pcrtv_admin_user'] ?? '');
    if ($username === '') {
        header('Location: admin.php');
        exit;
    }

    $user = get_user($username);
    if (!$user || strtolower((string)($user['role'] ?? 'member')) !== 'admin' || user_is_blocked($user)) {
        $_SESSION = [];
        session_destroy();
        header('Location: admin.php');
        exit;
    }

    return $user;
}

function pcrtv_csrf_token(): string {
    pcrtv_admin_session_start();
    if (empty($_SESSION['pcrtv_admin_csrf'])) {
        $_SESSION['pcrtv_admin_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['pcrtv_admin_csrf'];
}

function pcrtv_check_csrf(): void {
    pcrtv_admin_session_start();
    $sent = (string)($_POST['csrf'] ?? '');
    $saved = (string)($_SESSION['pcrtv_admin_csrf'] ?? '');
    if ($sent === '' || $saved === '' || !hash_equals($saved, $sent)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ (CSRF). Vui lòng tải lại trang.');
    }
}
