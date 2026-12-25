<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

ensure_storage();
start_admin_session();

$adminHashFile = DATA_DIR . '/admin.hash';
$hasAdmin = is_file($adminHashFile);
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'setup' && !$hasAdmin) {
        check_csrf();
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm'] ?? '');
        if (strlen($password) < 12) {
            $error = 'Mật khẩu phải có ít nhất 12 ký tự.';
        } elseif ($password !== $confirm) {
            $error = 'Hai mật khẩu không khớp.';
        } else {
            file_put_contents($adminHashFile, password_hash($password, PASSWORD_DEFAULT), LOCK_EX);
            @chmod($adminHashFile, 0600);
            $hasAdmin = true;
            $_SESSION['viptv_admin'] = true;
            $notice = 'Đã tạo mật khẩu quản trị. Hãy lưu mật khẩu ở nơi an toàn.';
        }
    } elseif ($action === 'login' && $hasAdmin) {
        check_csrf();
        $hash = trim((string)file_get_contents($adminHashFile));
        if (password_verify((string)($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['viptv_admin'] = true;
            header('Location: admin.php');
            exit;
        }
        $error = 'Mật khẩu không đúng.';
    } elseif ($action === 'logout') {
        check_csrf();
        $_SESSION = [];
        session_destroy();
        header('Location: admin.php');
        exit;
    } elseif ($action === 'save' && is_logged_in()) {
        check_csrf();
        $old = load_config();
        $message = trim((string)($_POST['message'] ?? ''));
        $logo = (string)($old['logo'] ?? '');
        $bongdaUrl = trim((string)($_POST['bongda_url'] ?? ''));

        if (mb_strlen($message, 'UTF-8') > 1000) {
            $error = 'Thông báo tối đa 1000 ký tự.';
        } elseif (!valid_http_url($bongdaUrl)) {
            $error = 'Link M3U phải là URL http hoặc https hợp lệ.';
        } else {
            if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['logo_file'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Tải ảnh lên thất bại (mã lỗi ' . (int)$file['error'] . ').';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $error = 'Ảnh tối đa 5 MB.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
                    if (!isset($allowed[$mime])) {
                        $error = 'Chỉ nhận ảnh PNG hoặc JPG.';
                    } else {
                        $ext = $allowed[$mime];
                        $targetName = 'Logo11.' . $ext;
                        $target = UPLOAD_DIR . '/' . $targetName;
                        if (!move_uploaded_file($file['tmp_name'], $target)) {
                            $error = 'Không lưu được ảnh. Kiểm tra quyền ghi thư mục uploads.';
                        } else {
                            @chmod($target, 0644);
                            $logo = base_url() . '/uploads/' . $targetName;
                        }
                    }
                }
            }

            if ($error === '') {
                if (!empty($_POST['clear_logo'])) {
                    $logo = '';
                }
                try {
                    save_config([
                        'message' => $message,
                        'logo' => $logo,
                        'bongda_url' => $bongdaUrl
                    ]);
                    $notice = 'Đã lưu cấu hình.';
                } catch (Throwable $ex) {
                    $error = $ex->getMessage();
                }
            }
        }
    }
}

$config = load_config();
$loggedIn = is_logged_in();
$token = csrf_token();
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản trị VIPTV</title>
<style>
body{font-family:Arial,sans-serif;background:#f3f5f8;margin:0;padding:20px;color:#202633}
main{max-width:760px;margin:30px auto;background:white;padding:24px;border-radius:12px;box-shadow:0 4px 22px #0001}
h1{font-size:24px;margin-top:0}label{display:block;font-weight:bold;margin:18px 0 7px}
input[type=text],input[type=url],input[type=password],textarea{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd2dc;border-radius:7px;font-size:15px}
textarea{min-height:100px}button{background:#1264d8;color:white;border:0;border-radius:7px;padding:12px 20px;font-weight:bold;cursor:pointer;margin-top:18px}
.notice{background:#e8f7ed;padding:12px;border-radius:7px;color:#176b35}.error{background:#fff0f0;padding:12px;border-radius:7px;color:#a32020}
small{color:#5c6573}.preview{max-width:220px;max-height:130px;display:block;margin-top:10px}
.row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
</style>
</head>
<body>
<main>
<h1>Quản trị cấu hình VIPTV</h1>
<?php if ($notice !== ''): ?><p class="notice"><?=e($notice)?></p><?php endif; ?>
<?php if ($error !== ''): ?><p class="error"><?=e($error)?></p><?php endif; ?>

<?php if (!$hasAdmin): ?>
<p>Thiết lập mật khẩu quản trị lần đầu. Dùng mật khẩu mạnh, tối thiểu 12 ký tự.</p>
<form method="post">
<input type="hidden" name="action" value="setup">
<input type="hidden" name="csrf" value="<?=e($token)?>">
<label>Mật khẩu quản trị mới</label><input type="password" name="password" minlength="12" required autocomplete="new-password">
<label>Nhập lại mật khẩu</label><input type="password" name="confirm" minlength="12" required autocomplete="new-password">
<button type="submit">Tạo tài khoản quản trị</button>
</form>
<?php elseif (!$loggedIn): ?>
<form method="post">
<input type="hidden" name="action" value="login">
<input type="hidden" name="csrf" value="<?=e($token)?>">
<label>Mật khẩu quản trị</label><input type="password" name="password" required autocomplete="current-password">
<button type="submit">Đăng nhập</button>
</form>
<?php else: ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="action" value="save">
<input type="hidden" name="csrf" value="<?=e($token)?>">
<label>Link ảnh logo góc dưới phải (PNG/JPG, tối đa 5 MB)</label>
<input type="file" name="logo_file" accept="image/png,image/jpeg">
<?php if (!empty($config['logo'])): ?>
<small>Logo hiện tại: <?=e((string)$config['logo'])?></small>
<img class="preview" src="<?=e((string)$config['logo'])?>" alt="Logo hiện tại">
<div class="row"><label><input type="checkbox" name="clear_logo" value="1"> Xóa URL logo (tắt logo)</label></div>
<?php endif; ?>
<label>Nội dung thông báo chạy ngang</label>
<textarea name="message" maxlength="1000"><?=e((string)($config['message'] ?? ''))?></textarea>
<label>Link M3U bóng đá</label>
<input type="url" name="bongda_url" value="<?=e((string)($config['bongda_url'] ?? ''))?>" placeholder="https://example.com/list.m3u">
<button type="submit">Lưu cấu hình</button>
</form>
<p><small>API cho ứng dụng: <a href="thongbao.php?api=1">thongbao.php?api=1</a></small></p>
<form method="post">
<input type="hidden" name="action" value="logout">
<input type="hidden" name="csrf" value="<?=e($token)?>">
<button type="submit">Đăng xuất</button>
</form>
<?php endif; ?>
</main>
</body>
</html>
