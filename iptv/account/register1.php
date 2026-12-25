<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    if (!valid_username($username)) {
        $message = 'Username phải có 4-30 ký tự, chỉ gồm chữ, số và dấu _.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $message = 'Mật khẩu phải có từ 8 đến 72 ký tự.';
    } elseif ($password !== $confirm) {
        $message = 'Mật khẩu xác nhận không khớp.';
    } elseif (get_user($username) !== null) {
        $message = 'Username đã tồn tại.';
    } else {
        $user = [
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'token' => '',
            'role' => 'member',
            'vipl' => 0,
            'm3u_url' => '',
            'epg_url' => '',
            'status' => 'active',
            'created_at' => date('c')
        ];
        $message = save_user($user)
            ? 'Đăng ký tài khoản thành công!'
            : 'Không thể lưu tài khoản. Kiểm tra quyền ghi thư mục data/users.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng ký PCRTV</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#101827;color:#fff;margin:0;padding:25px}
.container{max-width:420px;margin:45px auto;background:#1e293b;padding:25px;border-radius:12px}
input,button{width:100%;padding:13px;margin-top:12px;border-radius:6px}
input{border:1px solid #64748b}
button{border:0;background:#1685e5;color:#fff;font-weight:bold;cursor:pointer}
.message{padding:12px;margin-top:15px;background:#334155;border-radius:6px}
</style>
</head>
<body>
<div class="container">
<h2>Đăng ký tài khoản PCRTV</h2>
<form method="POST" autocomplete="off">
<input name="username" placeholder="Tên đăng nhập" minlength="4" maxlength="30" required>
<input type="password" name="password" placeholder="Mật khẩu" minlength="8" maxlength="72" required>
<input type="password" name="confirm" placeholder="Nhập lại mật khẩu" minlength="8" maxlength="72" required>
<button type="submit">ĐĂNG KÝ</button>
</form>
<?php if ($message !== ''): ?>
<div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
</div>
</body>
</html>
