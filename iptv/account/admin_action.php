<?php
declare(strict_types=1);
require_once __DIR__ . '/admin_auth.php';
$admin = pcrtv_require_admin();
pcrtv_check_csrf();

$action = (string)($_POST['action'] ?? '');
$username = trim((string)($_POST['username'] ?? ''));

function back_to_dashboard(string $message, string $user = ''): void {
    $url = 'dashboard.php?notice=' . rawurlencode($message);
    if ($user !== '') $url .= '&user=' . rawurlencode($user);
    header('Location: ' . $url);
    exit;
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
    header('Location: admin.php');
    exit;
}

if (!valid_username($username)) back_to_dashboard('Username không hợp lệ.');
if (strcasecmp($username, (string)$admin['username']) === 0) back_to_dashboard('Không thể thao tác trên tài khoản admin đang đăng nhập.');
$target = get_user($username);
if (!$target) back_to_dashboard('Không tìm thấy tài khoản.');

if (strtolower((string)($target['role'] ?? 'member')) === 'admin') {
    back_to_dashboard('Không cho phép xóa hoặc khóa tài khoản admin.', $username);
}

if ($action === 'lock') {
    $days = (int)($_POST['days'] ?? 1);
    if (!in_array($days, [1,3,7,30], true)) $days = 1;
    $target['locked_until'] = time() + ($days * 86400);
    if (!save_user($target)) back_to_dashboard('Không lưu được trạng thái khóa.', $username);
    back_to_dashboard('Đã khóa tài khoản ' . $username . ' trong ' . $days . ' ngày.');
}

if ($action === 'unlock') {
    unset($target['locked_until']);
    if (!save_user($target)) back_to_dashboard('Không mở khóa được tài khoản.', $username);
    back_to_dashboard('Đã mở khóa tài khoản ' . $username . '.');
}

$syncDir = dirname(__DIR__) . '/sync/data/users/';
$dataFile = $syncDir . hash('sha256', strtolower($username)) . '.json';

if ($action === 'delete_user') {
    $accountFile = user_file($username);
    if (is_file($accountFile) && !@unlink($accountFile)) back_to_dashboard('Không xóa được file tài khoản.', $username);
    if (is_file($dataFile) && !@unlink($dataFile)) back_to_dashboard('Đã xóa tài khoản nhưng không xóa được file playlist. Hãy xóa file dữ liệu tương ứng thủ công.', $username);
    back_to_dashboard('Đã xóa tài khoản và dữ liệu playlist.');
}

if ($action === 'delete_playlist') {
    $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
    if ($index === false || $index === null || !is_file($dataFile)) back_to_dashboard('Không tìm thấy playlist.', $username);

    $fp = @fopen($dataFile, 'c+');
    if (!$fp) back_to_dashboard('Không mở được file dữ liệu playlist.', $username);
    if (!flock($fp, LOCK_EX)) { fclose($fp); back_to_dashboard('Không khóa được file dữ liệu.', $username); }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $saved = $raw ? json_decode($raw, true) : [];
    if (!is_array($saved)) $saved = [];
    $playlists = json_decode((string)($saved['custom_playlists'] ?? '[]'), true);

    if (!is_array($playlists) || !array_key_exists((int)$index, $playlists)) {
        flock($fp, LOCK_UN); fclose($fp);
        back_to_dashboard('Playlist không tồn tại hoặc dữ liệu không hợp lệ.', $username);
    }

    unset($playlists[(int)$index]);
    $playlists = array_values($playlists);
    $saved['custom_playlists'] = json_encode($playlists, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $output = json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($output === false) {
        flock($fp, LOCK_UN); fclose($fp);
        back_to_dashboard('Không mã hóa được dữ liệu playlist.', $username);
    }
    rewind($fp); ftruncate($fp, 0);
    $written = fwrite($fp, $output);
    fflush($fp);
    flock($fp, LOCK_UN); fclose($fp);
    if ($written === false || $written !== strlen($output)) back_to_dashboard('Ghi dữ liệu playlist thất bại.', $username);
    back_to_dashboard('Đã xóa playlist.', $username);
}

back_to_dashboard('Thao tác không hợp lệ.', $username);
