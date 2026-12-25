<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/*
 * PCRTV admin.php
 * - APK: POST APP_login=1, u, p, app_version -> JSON
 * - Browser: displays login page; web_login=1 -> HTML result
 */

function pcrtv_authenticate(string $username, string $password): array {
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'message' => 'Vui lòng nhập tên đăng nhập và mật khẩu.'];
    }

    $user = get_user($username);
    if (!$user || !isset($user['password']) ||
        !password_verify($password, (string)$user['password'])) {
        return ['ok' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không đúng.'];
    }

    if (user_is_blocked($user)) {
        return ['ok' => false, 'message' => user_block_message($user)];
    }

    return ['ok' => true, 'user' => $user];
}

function pcrtv_make_token(): string {
    return bin2hex(random_bytes(32));
}

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/* App request: preserve the exact API fields and JSON response shape. */
if (
    $isPost &&
    (
        (string)($_POST['APP_login'] ?? '') === '1' ||
        (string)($_POST['app_login'] ?? '') === '1'
    )
) {
    $username = (string)($_POST['u'] ?? '');
    $password = (string)($_POST['p'] ?? '');
    $auth = pcrtv_authenticate($username, $password);

    if (!$auth['ok']) {
        json_response(['status' => 'error', 'msg' => $auth['message']]);
    }

    $user = $auth['user'];
    try {
        $token = pcrtv_make_token();
    } catch (Throwable $e) {
        json_response(['status' => 'error', 'msg' => 'Token generation failed']);
    }

    $user['token'] = $token;
    $user['last_login'] = date('c');

    if (!save_user($user)) {
        json_response(['status' => 'error', 'msg' => 'Cannot save login session']);
    }

    json_response([
        'status' => 'success',
        'username' => $user['username'],
        'token' => $token,
        'role' => $user['role'] ?? 'member',
        'vipl' => (int)($user['vipl'] ?? 0),
        'm3u_url' => $user['m3u_url'] ?? '',
        'epg_url' => $user['epg_url'] ?? ''
    ]);
}

/* Browser login: only role=admin may enter the management area. */
require_once __DIR__ . '/admin_auth.php';
$webMessage = '';
$webSuccess = false;
if ($isPost && (string)($_POST['web_login'] ?? '') === '1') {
    $auth = pcrtv_authenticate(
        (string)($_POST['u'] ?? ''),
        (string)($_POST['p'] ?? '')
    );

    if ($auth['ok'] && strtolower((string)($auth['user']['role'] ?? 'member')) === 'admin') {
        pcrtv_admin_session_start();
        session_regenerate_id(true);
        $_SESSION['pcrtv_admin_user'] = (string)$auth['user']['username'];
        $_SESSION['pcrtv_admin_csrf'] = bin2hex(random_bytes(32));
        header('Location: dashboard.php');
        exit;
    } elseif ($auth['ok']) {
        $webMessage = 'Tài khoản này không có quyền quản trị.';
    } else {
        $webMessage = (string)$auth['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#080923">
<title>Hệ thống đăng nhập PTSTV</title>
<style>
*{box-sizing:border-box}
html,body{min-height:100%;margin:0}
body{
  font-family:Arial,Helvetica,sans-serif;color:#f4f5ff;
  background:radial-gradient(ellipse at 50% 45%,#10134a 0%,#080923 58%,#050617 100%);
  display:flex;align-items:center;justify-content:center;padding:28px 16px;
}
.panel{
  width:100%;max-width:700px;padding:58px 7.5% 48px;border-radius:28px;
  background:rgba(9,10,39,.78);box-shadow:0 18px 55px rgba(0,0,0,.38);
  border:1px solid rgba(90,105,220,.08);
}
h1{text-align:center;font-size:clamp(24px,5vw,40px);line-height:1.45;
  letter-spacing:2px;margin:8px 0 42px;color:#252c65;font-weight:800}
.tabs{display:flex;justify-content:center;gap:20px;margin-bottom:42px}
.tabs a{display:inline-block;text-decoration:none;color:#a9abc4;font-weight:700;
  font-size:clamp(17px,3.5vw,24px);padding:15px 28px;border-radius:40px}
.tabs a.active{color:#fff;background:linear-gradient(110deg,#092b9b,#003f56);
  box-shadow:0 8px 25px rgba(0,160,210,.22)}
.field{display:flex;align-items:center;gap:18px;border-bottom:2px solid #272846;
  margin:0 0 28px;padding:12px 4px}
.field .symbol{font-size:25px;color:#e6eaff;width:24px;text-align:center}
.field input{background:transparent;border:0;outline:0;color:#fff;width:100%;
  font-size:clamp(17px,3.5vw,24px);padding:8px 0}
.field input::placeholder{color:#9698b1;opacity:1}
.options{display:flex;justify-content:space-between;align-items:center;gap:12px;
  color:#a4a6c0;font-size:17px;margin:4px 0 48px}
.remember{display:flex;align-items:center;gap:9px}
.remember input{width:22px;height:22px;accent-color:#1679ce}
.forgot{color:#13b9d4;text-decoration:none}
.submit{width:100%;border:0;border-radius:40px;padding:19px 14px;color:#fff;
  font-size:23px;font-weight:800;letter-spacing:1px;cursor:pointer;
  background:linear-gradient(105deg,#092c9e,#004957);
  box-shadow:0 8px 25px rgba(0,160,210,.2)}
.copy{text-align:center;color:#9294ad;font-size:18px;margin:42px 0 0}
.notice{padding:13px 15px;border-radius:9px;margin:-18px 0 25px;
  background:rgba(25,45,95,.8);color:#e9efff;text-align:center;line-height:1.5}
.notice.ok{border:1px solid #168b69}.notice.err{border:1px solid #a34d62}
@media(max-width:480px){.panel{padding:40px 7% 36px;border-radius:22px}
 h1{margin-bottom:32px}.tabs{margin-bottom:30px}.tabs a{padding:13px 22px}
 .options{font-size:15px;margin-bottom:36px}.copy{font-size:15px;margin-top:32px}}
</style>
</head>
<body>
<main class="panel">
  <h1>◉ HỆ THỐNG ĐĂNG<br>NHẬP PTSTV</h1>
  <nav class="tabs" aria-label="Tài khoản">
    <a class="active" href="admin.php">Đăng Nhập</a>
    <a href="register.php">Đăng Ký</a>
  </nav>

  <?php if ($webMessage !== ''): ?>
    <div class="notice <?= $webSuccess ? 'ok' : 'err' ?>">
      <?= htmlspecialchars($webMessage, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <form method="post" action="admin.php" autocomplete="on">
    <input type="hidden" name="web_login" value="1">
    <label class="field">
      <span class="symbol" aria-hidden="true">♙</span>
      <input type="text" name="u" placeholder="Tên đăng nhập hoặc Email"
        autocomplete="username" required>
    </label>
    <label class="field">
      <span class="symbol" aria-hidden="true">♙</span>
      <input type="password" name="p" placeholder="Mật khẩu"
        autocomplete="current-password" required>
    </label>
    <div class="options">
      <label class="remember"><input type="checkbox" name="remember" value="1"> Ghi nhớ</label>
      <span class="forgot" title="Vui lòng liên hệ quản trị viên để đặt lại mật khẩu.">Quên mật khẩu?</span>
    </div>
    <button class="submit" type="submit">ĐĂNG NHẬP</button>
  </form>
  <p class="copy">© 2026 Bản quyền PTSTV.</p>
</main>
</body>
</html>
