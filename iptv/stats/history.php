<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/common.php';
require_admin();
$events = [];
if (is_file(EVENTS_FILE)) {
    $lines = @file(EVENTS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach (array_slice(array_reverse($lines), 0, 300) as $line) {
        $e = json_decode($line, true);
        if (is_array($e)) $events[] = $e;
    }
}
?>
<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lịch sử Client</title>
<style>body{background:#101827;color:#e8eef8;font:14px Arial;padding:20px}a{color:#8ec5ff}.wrap{overflow:auto}table{border-collapse:collapse;width:100%;min-width:800px}td,th{padding:10px;border-bottom:1px solid #34445b;text-align:left}th{background:#24354c}</style>
<h2>Lịch sử kết nối / chuyển kênh</h2><p><a href="dashboard.php">← Dashboard</a></p><div class="wrap"><table><tr><th>Thời gian</th><th>Sự kiện</th><th>IP</th><th>Client</th><th>OS</th><th>User</th><th>Kênh</th></tr>
<?php foreach($events as $e): ?><tr><td><?=htmlspecialchars($e['time'] ?? '')?></td><td><?=htmlspecialchars($e['event'] ?? '')?></td><td><?=htmlspecialchars($e['ip'] ?? '')?></td><td><?=htmlspecialchars($e['client_type'] ?? '')?></td><td><?=htmlspecialchars($e['os'] ?? '')?></td><td><?=htmlspecialchars($e['user'] ?? '')?></td><td><?=htmlspecialchars($e['channel'] ?? '')?></td></tr><?php endforeach; ?>
</table></div></html>
