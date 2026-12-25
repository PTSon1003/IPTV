<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    header('Allow: GET, POST, OPTIONS');
    exit;
}

$action = safe_text($_POST['action'] ?? $_GET['action'] ?? '', 30);
if ($action !== 'ping') {
    json_response(['ok' => false, 'error' => 'unsupported_action'], 400);
}

// Keep the existing APK API unchanged.
$channel = safe_text($_POST['channel'] ?? $_GET['channel'] ?? 'Unknown', 120);
$user = safe_text($_POST['user'] ?? $_GET['user'] ?? '', 120);
if ($user === '') {
    $user = 'guest-' . substr(hash('sha256', request_ip() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 12);
}
$ua = safe_text($_SERVER['HTTP_USER_AGENT'] ?? '', 500);
$info = client_info($ua);
$ip = request_ip();
$now = time();
$key = hash('sha256', $user . '|' . $ip . '|' . $ua);

try {
    with_data_lock(function () use ($key, $user, $ip, $channel, $ua, $info, $now): void {
        $sessions = json_read(SESSIONS_FILE, []);
        $previous = $sessions[$key] ?? null;

        $session = [
            'id' => $key,
            'user' => $user,
            'ip' => $ip,
            'channel' => $channel,
            // Retained in stored records so existing history tools remain compatible.
            'client_type' => $info['client_type'],
            'browser' => $info['browser'],
            'os' => $info['os'],
            'device' => $info['device'],
            'user_agent' => $ua,
            'first_seen' => $previous['first_seen'] ?? date('c', $now),
            'last_seen' => date('c', $now),
            'last_seen_ts' => $now,
            'online' => true
        ];
        $sessions[$key] = $session;

        // Remove expired sessions from the active-session file.
        foreach ($sessions as $sessionKey => $item) {
            if (($now - (int)($item['last_seen_ts'] ?? 0)) > (ONLINE_SECONDS * 24)) {
                unset($sessions[$sessionKey]);
            }
        }

        if (!json_write(SESSIONS_FILE, $sessions)) {
            throw new RuntimeException('Cannot write sessions file');
        }

        $clients = json_read(CLIENTS_FILE, []);
        $clients[$key] = [
            'user' => $user,
            'ip' => $ip,
            'client_type' => $info['client_type'],
            'browser' => $info['browser'],
            'os' => $info['os'],
            'device' => $info['device'],
            'last_seen' => date('c', $now),
            'last_seen_ts' => $now
        ];
        if (!json_write(CLIENTS_FILE, $clients)) {
            throw new RuntimeException('Cannot write clients file');
        }

        $eventType = (!$previous)
            ? 'connect'
            : (($previous['channel'] ?? '') !== $channel ? 'channel_change' : 'ping');

        if ($eventType !== 'ping') {
            append_event([
                'time' => date('c', $now),
                'event' => $eventType,
                'user' => $user,
                'ip' => $ip,
                'channel' => $channel,
                'client_type' => $info['client_type'],
                'browser' => $info['browser'],
                'os' => $info['os'],
                'device' => $info['device']
            ]);
        }
    });
} catch (Throwable $e) {
    error_log('PTSTV statistics ping failed: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'storage_error'], 500);
}

json_response(['ok' => true, 'message' => 'pong']);
