<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/common.php';
require_admin();
$sessions = json_read(SESSIONS_FILE, []);
$now = time();
$online = array_values(array_filter($sessions, fn($s) => $now - (int)($s['last_seen_ts'] ?? 0) <= ONLINE_SECONDS));
json_response(['ok'=>true, 'online'=>count($online), 'clients'=>$online]);
