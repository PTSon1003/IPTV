<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/common.php';
if (!empty($_SESSION['admin'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string)($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if (hash_equals(ADMIN_USERNAME, $username) && hash_equals(ADMIN_PASSWORD, $password) && ADMIN_PASSWORD !== 'CHANGE_THIS_PASSWORD') {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: dashboard.php'); exit;
    }
    $error = 'Thông tin đăng nhập không đúng hoặc chưa đổi mật khẩu mặc định.';
}
?>
<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Đăng nhập thống kê PTSTV</title>
<style>body{font:16px Arial;background:#101827;color:#e8eef8;display:grid;place-items:center;min-height:90vh}.box{background:#1d293b;padding:28px;border-radius:14px;width:min(340px,85vw)}input,button{box-sizing:border-box;width:100%;padding:12px;margin:8px 0;border-radius:8px;border:0}button{background:#3182ce;color:white;font-weight:bold}.err{color:#ff9b9b}</style>
<div class="box"><h2>Quản trị PTSTV</h2><?php if($error): ?><p class="err"><?=htmlspecialchars($error)?></p><?php endif; ?>
<form method="post"><input name="username" placeholder="Tài khoản" required><input name="password" type="password" placeholder="Mật khẩu" required><button>Đăng nhập</button></form></div></html>
