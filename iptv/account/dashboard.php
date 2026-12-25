<?php
declare(strict_types=1);
require_once __DIR__ . '/admin_auth.php';
$admin = pcrtv_require_admin();
$csrf = pcrtv_csrf_token();

$syncDir = dirname(__DIR__) . '/sync/data/users/';
$users = [];
foreach (glob(USER_DIR . '*.json') ?: [] as $path) {
    $raw = @file_get_contents($path);
    $item = $raw !== false ? json_decode($raw, true) : null;
    if (is_array($item) && !empty($item['username'])) $users[] = $item;
}
usort($users, static function(array $a, array $b): int {
    return strcasecmp((string)$a['username'], (string)$b['username']);
});

$total = count($users);
$active = 0;
$locked = 0;
$playlistTotal = 0;
foreach ($users as $u) {
    if (user_is_blocked($u)) $locked++; else $active++;
    $f = $syncDir . hash('sha256', strtolower((string)$u['username'])) . '.json';
    if (is_file($f)) {
        $d = json_decode((string)@file_get_contents($f), true);
        if (is_array($d)) {
            $p = json_decode((string)($d['custom_playlists'] ?? '[]'), true);
            if (is_array($p)) $playlistTotal += count($p);
        }
    }
}
$selected = trim((string)($_GET['user'] ?? ''));
$selectedUser = null;
$playlistItems = [];
$playlistError = '';
if ($selected !== '' && valid_username($selected)) {
    $selectedUser = get_user($selected);
    if ($selectedUser) {
        $dataFile = $syncDir . hash('sha256', strtolower($selected)) . '.json';
        if (is_file($dataFile)) {
            $saved = json_decode((string)@file_get_contents($dataFile), true);
            if (is_array($saved)) {
                $decoded = json_decode((string)($saved['custom_playlists'] ?? '[]'), true);
                if (is_array($decoded)) $playlistItems = $decoded;
                else $playlistError = 'Dữ liệu custom_playlists không phải JSON hợp lệ.';
            }
        }
    }
}
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function playlist_label($item, int $index): string {
    if (is_string($item) && trim($item) !== '') return function_exists('mb_substr') ? mb_substr($item, 0, 70) : substr($item, 0, 70);
    if (is_array($item)) {
        foreach (['name','title','playlist_name','label','filename'] as $key) {
            if (isset($item[$key]) && is_scalar($item[$key]) && (string)$item[$key] !== '') {
                return function_exists('mb_substr') ? mb_substr((string)$item[$key], 0, 70) : substr((string)$item[$key], 0, 70);
            }
        }
    }
    return 'Playlist #' . ($index + 1);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b1220">
<title>PCRTV Admin Dashboard</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#0b1220;color:#e5e7eb;font:15px Arial,sans-serif}
.wrap{max-width:1180px;margin:auto;padding:24px 16px 50px}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
h1{margin:0;font-size:25px}.muted{color:#94a3b8}.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:22px 0}
.card,.panel{background:#172235;border:1px solid #26364d;border-radius:13px;padding:16px}.number{font-size:27px;font-weight:bold;margin-top:8px}
input,select,button,.btn{font:inherit;border-radius:8px;padding:10px 12px;border:1px solid #3a4b63;background:#0f1b2e;color:#e5e7eb}
button,.btn{cursor:pointer;text-decoration:none;display:inline-block}.primary{background:#1769aa;border-color:#1769aa}.danger{background:#8b2635;border-color:#8b2635}
.warn{background:#8a5b16;border-color:#8a5b16}.good{background:#176b50;border-color:#176b50}
table{width:100%;border-collapse:collapse;margin-top:12px}th,td{text-align:left;padding:12px 9px;border-bottom:1px solid #2a3a50;vertical-align:middle}
th{color:#9fb2c9;font-size:13px}.actions{display:flex;gap:7px;flex-wrap:wrap}.actions form{display:inline-flex;gap:5px;flex-wrap:wrap}
.panel{margin-top:18px;overflow:auto}.search{width:min(100%,320px)}.pill{display:inline-block;border-radius:20px;padding:4px 9px;font-size:12px}
.ok{background:#14543f;color:#b8f3d8}.bad{background:#6d2632;color:#ffd5dc}.plist{padding:12px 0;border-bottom:1px solid #304158}
pre{white-space:pre-wrap;word-break:break-word;background:#0c1728;padding:10px;border-radius:8px;max-height:180px;overflow:auto}
small{color:#9fb2c9}@media(max-width:760px){.cards{grid-template-columns:repeat(2,1fr)}table{min-width:850px}}
</style>
</head>
<body><div class="wrap">
<div class="top">
 <div><h1>PCRTV ADMIN</h1><div class="muted">Đăng nhập quản trị: <?=h($admin['username'])?></div></div>
 <form method="post" action="admin_action.php"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="logout"><button>Đăng xuất</button></form>
</div>
<?php if(isset($_GET['notice']) && $_GET['notice']!==''):?><div class="panel"><?=h($_GET['notice'])?></div><?php endif;?>
<div class="cards">
 <div class="card"><div class="muted">Tổng tài khoản</div><div class="number"><?=$total?></div></div>
 <div class="card"><div class="muted">Được phép hoạt động</div><div class="number"><?=$active?></div></div>
 <div class="card"><div class="muted">Đang bị khóa / vô hiệu</div><div class="number"><?=$locked?></div></div>
 <div class="card"><div class="muted">Tổng playlist</div><div class="number"><?=$playlistTotal?></div></div>
</div>
<div class="panel">
 <div class="top"><h2>Quản lý tài khoản</h2><input id="search" class="search" placeholder="Tìm username..." oninput="filterRows()"></div>
 <table id="users"><thead><tr><th>Username</th><th>Quyền</th><th>Trạng thái</th><th>Playlist</th><th>Đăng ký</th><th>Thao tác</th></tr></thead><tbody>
 <?php foreach ($users as $u):
   $un=(string)$u['username']; $blocked=user_is_blocked($u);
   $df=$syncDir.hash('sha256',strtolower($un)).'.json'; $pc=0;
   if(is_file($df)){ $dd=json_decode((string)@file_get_contents($df),true); if(is_array($dd)){ $pp=json_decode((string)($dd['custom_playlists']??'[]'),true); if(is_array($pp))$pc=count($pp);}}
 ?>
 <tr data-user="<?=h(strtolower($un))?>">
 <td><strong><?=h($un)?></strong></td><td><?=h($u['role']??'member')?></td>
 <td><span class="pill <?=$blocked?'bad':'ok'?>"><?=$blocked?'Đang khóa / vô hiệu':'Hoạt động'?></span>
 <?php if((int)($u['locked_until']??0)>time()):?><br><small>Đến <?=h(date('d/m/Y H:i',(int)$u['locked_until']))?></small><?php endif;?></td>
 <td><?=$pc?></td><td><small><?=h($u['created_at']??'')?></small></td>
 <td><div class="actions">
 <a class="btn primary" href="dashboard.php?user=<?=rawurlencode($un)?>">Xem playlist</a>
 <?php if($un !== (string)$admin['username'] && strtolower((string)($u['role']??''))!=='admin'):?>
 <?php if((int)($u['locked_until']??0)>time()):?>
 <form method="post" action="admin_action.php" onsubmit="return confirm('Mở khóa tài khoản <?=h($un)?>?')"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="unlock"><input type="hidden" name="username" value="<?=h($un)?>"><button class="good">Mở khóa</button></form>
 <?php else:?>
 <form method="post" action="admin_action.php"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="lock"><input type="hidden" name="username" value="<?=h($un)?>"><select name="days" aria-label="Thời hạn khóa"><option value="1">1 ngày</option><option value="3">3 ngày</option><option value="7">7 ngày</option><option value="30">30 ngày</option></select><button class="warn" onclick="return confirm('Khóa tài khoản <?=h($un)?>?')">Khóa</button></form>
 <?php endif;?>
 <form method="post" action="admin_action.php" onsubmit="return confirm('XÓA vĩnh viễn tài khoản <?=h($un)?> và playlist?')"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="username" value="<?=h($un)?>"><button class="danger">Xóa</button></form>
 <?php endif;?>
 </div></td></tr>
 <?php endforeach;?>
 </tbody></table>
</div>
<?php if($selected !== ''):?>
<div class="panel">
 <div class="top"><div><h2>Playlist của <?=h($selected)?></h2><div class="muted">Hiển thị từ dữ liệu JSON đồng bộ của tài khoản.</div></div><a class="btn" href="dashboard.php">Đóng</a></div>
 <?php if(!$selectedUser):?><p>Tài khoản không tồn tại.</p>
 <?php elseif($playlistError!==''):?><p><?=h($playlistError)?></p>
 <?php elseif(!$playlistItems):?><p class="muted">Tài khoản chưa có playlist.</p>
 <?php else: foreach($playlistItems as $i=>$item):?>
 <div class="plist"><div class="top"><strong><?=h(playlist_label($item,(int)$i))?></strong>
 <form method="post" action="admin_action.php" onsubmit="return confirm('Xóa playlist này khỏi tài khoản <?=h($selected)?>?')">
 <input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete_playlist"><input type="hidden" name="username" value="<?=h($selected)?>"><input type="hidden" name="index" value="<?=h((string)$i)?>"><button class="danger">Xóa playlist</button>
 </form></div><details><summary>Xem dữ liệu playlist</summary><pre><?=h(json_encode($item,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '')?></pre></details></div>
 <?php endforeach; endif;?>
</div>
<?php endif;?>
</div>
<script>
function filterRows(){const q=document.getElementById('search').value.toLowerCase();document.querySelectorAll('#users tbody tr').forEach(r=>r.style.display=r.dataset.user.includes(q)?'':'none');}
</script>
</body></html>
