<?php
session_start();
require_once '../config/config.php';

// Xóa tất cả session
session_unset();
session_destroy();

// Xóa cookie remember me nếu có
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

set_message('success', 'Đăng xuất thành công. Hẹn gặp lại!');
redirect(SITE_URL);
?>
