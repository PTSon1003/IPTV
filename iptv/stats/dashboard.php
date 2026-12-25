<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/common.php';
require_admin();

// Không cho trình duyệt sử dụng trang thống kê đã lưu cache.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

clearstatcache(true, SESSIONS_FILE);

$sessions = with_data_lock(function (): array {
    return json_read(SESSIONS_FILE, []);
});

$now = time();
$online = [];

foreach ($sessions as $s) {
    $last = (int)($s['last_seen_ts'] ?? 0);

    if ($last > 0 && ($now - $last) <= ONLINE_SECONDS) {
        $online[] = $s;
    }
}

usort($online, fn($a, $b) =>
    (int)($b['last_seen_ts'] ?? 0) <=>
    (int)($a['last_seen_ts'] ?? 0)
);

$channelCounts = [];

foreach ($online as $s) {
    $channel = trim((string)($s['channel'] ?? 'Unknown'));
    if ($channel === '') $channel = 'Unknown';

    $channelCounts[$channel] = ($channelCounts[$channel] ?? 0) + 1;
}

arsort($channelCounts);

$refresh = 5;
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="refresh" content="<?= $refresh ?>">
<title>Thống kê người xem PTSTV</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:20px;background:#0f1725;color:#e8eef8;font:14px Arial}
a{color:#8ec5ff}
.top{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:18px 0}
.card{background:#1c293b;padding:18px;border-radius:12px}
.num{font-size:30px;font-weight:bold;margin-top:8px}
.wrap{overflow:auto;background:#1c293b;border-radius:12px;margin:12px 0 20px}
table{width:100%;border-collapse:collapse;min-width:620px}
th,td{padding:11px;border-bottom:1px solid #34445b;text-align:left}
th{background:#24354c;position:sticky;top:0}
.muted{color:#aab8ca}
.tag{padding:4px 8px;border-radius:20px;background:#25496b}
.small{font-size:12px}
h3{margin:22px 0 10px}
</style>
</head>
<body>

<div class="top">
  <div>
    <h2>Thống kê người xem PTSTV</h2>
    <span class="muted">
      Tự làm mới mỗi <?= $refresh ?> giây ·
      Online trong <?= (int)ONLINE_SECONDS ?> giây gần nhất
    </span>
  </div>
  <div>
    <a href="history.php">Lịch sử</a> ·
    <a href="logout.php">Đăng xuất</a>
  </div>
</div>

<div class="cards">
  <div class="card">
    Tổng người xem Online
    <div class="num"><?= count($online) ?></div>
  </div>
  <div class="card">
    Số kênh đang có người xem
    <div class="num"><?= count($channelCounts) ?></div>
  </div>
</div>

<h3>Số người xem theo kênh</h3>
<div class="wrap">
<table>
<thead>
<tr><th>Kênh</th><th>Số người xem Online</th></tr>
</thead>
<tbody>
<?php if (!$channelCounts): ?>
<tr><td colspan="2">Chưa có kênh nào đang được xem.</td></tr>
<?php else: ?>
<?php foreach ($channelCounts as $channel => $count): ?>
<tr>
<td><?= htmlspecialchars((string)$channel, ENT_QUOTES, 'UTF-8') ?></td>
<td><span class="tag"><?= (int)$count ?></span></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

<h3>Danh sách người đang Online</h3>
<div class="wrap">
<table>
<thead>
<tr>
<th>IP</th><th>User</th><th>Kênh</th><th>Lần Ping cuối</th>
</tr>
</thead>
<tbody>
<?php if (!$online): ?>
<tr><td colspan="4">Chưa có người xem Online.</td></tr>
<?php else: ?>
<?php foreach ($online as $s): ?>
<tr>
<td><?= htmlspecialchars((string)($s['ip'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string)($s['user'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string)($s['channel'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string)($s['last_seen'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

<p class="muted small">
Thiết bị được nhận diện bằng IP + User + User-Agent.
Các thiết bị dùng chung thông tin nhận diện có thể bị gộp thành một phiên.
</p>

</body>
</html>