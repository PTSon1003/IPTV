<?php
declare(strict_types=1);

// Kết nối hệ thống tài khoản mới
require_once __DIR__ . '/../account/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function reply($status, $message, $data = null): void {
    $result = ['status' => $status, 'message' => $message];
    if ($data !== null) $result['data'] = $data;
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$syncDir = __DIR__ . '/data/users/';
if (!is_dir($syncDir)) {
    if (!mkdir($syncDir, 0755, true) && !is_dir($syncDir)) {
        reply('error', 'Cannot create sync directory');
    }
}

$user = trim((string)($_POST['user'] ?? $_GET['user'] ?? ''));
$token = trim((string)($_POST['token'] ?? $_GET['token'] ?? ''));
$action = (string)($_POST['action'] ?? $_GET['action'] ?? '');

if (!valid_username($user)) reply('error', 'Invalid user');

$account = get_user($user);
if (!$account) reply('error', 'account_not_found');

if (user_is_blocked($account)) {
    reply('error', 'account_inactive');
}

$savedToken = (string)($account['token'] ?? '');
if ($token === '' || $savedToken === '' || !hash_equals($savedToken, $token)) {
    reply('error', 'auth_failed');
}

$file = $syncDir . hash('sha256', strtolower($user)) . '.json';

if ($action === 'get' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $fp = fopen($file, 'c+');
    if (!$fp) reply('error', 'Cannot open data file');
    if (!flock($fp, LOCK_SH)) { fclose($fp); reply('error', 'Cannot lock data file'); }
    $raw = stream_get_contents($fp);
    $saved = $raw ? json_decode($raw, true) : [];
    flock($fp, LOCK_UN); fclose($fp);
    if (!is_array($saved)) $saved = [];

    reply('success', 'Data loaded successfully', [
        'favs' => $saved['favs'] ?? '[]',
        'sort_order' => $saved['sort_order'] ?? null,
        'custom_playlists' => $saved['custom_playlists'] ?? '[]',
        'watch_history' => $saved['watch_history'] ?? '[]'
    ]);
}

if ($action === 'update' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $type = $_POST['type'] ?? '';
    if ($type !== 'custom_playlists') reply('error', 'Unsupported data type');

    $input = $_POST['data'] ?? '';
    if (!is_string($input) || strlen($input) > MAX_DATA_SIZE) reply('error', 'Invalid data size');
    $playlists = json_decode($input, true);
    if (!is_array($playlists)) reply('error', 'Invalid playlist JSON');

    $fp = fopen($file, 'c+');
    if (!$fp) reply('error', 'Cannot open data file');
    if (!flock($fp, LOCK_EX)) { fclose($fp); reply('error', 'Cannot lock data file'); }

    rewind($fp);
    $raw = stream_get_contents($fp);
    $saved = $raw ? json_decode($raw, true) : [];
    if (!is_array($saved)) $saved = [];

    $saved['favs'] = $saved['favs'] ?? '[]';
    $saved['sort_order'] = $saved['sort_order'] ?? null;
    $saved['watch_history'] = $saved['watch_history'] ?? '[]';
    $saved['custom_playlists'] = json_encode($playlists, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $output = json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($output === false) {
        flock($fp, LOCK_UN); fclose($fp);
        reply('error', 'JSON encoding failed');
    }

    rewind($fp); ftruncate($fp, 0);
    $written = fwrite($fp, $output);
    fflush($fp);
    flock($fp, LOCK_UN); fclose($fp);
    if ($written === false || $written !== strlen($output)) reply('error', 'Save failed');

    reply('success', 'Playlists saved successfully');
}

reply('error', 'Invalid action');
