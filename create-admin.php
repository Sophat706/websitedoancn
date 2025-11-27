<?php
/**
 * Script tạo tài khoản admin
 * Chạy file này 1 lần để tạo admin, sau đó xóa file này đi
 */

require_once 'config/config.php';
require_once 'config/database.php';

// Thông tin admin
$admin_username = 'admin';
$admin_email = 'admin@shareplatform.com';
$admin_password = 'admin123'; // Đổi mật khẩu này
$admin_fullname = 'Administrator';

// Kiểm tra xem admin đã tồn tại chưa
$check_sql = "SELECT id FROM users WHERE email = ? OR username = ?";
$check_stmt = prepare_execute($conn, $check_sql, 'ss', [$admin_email, $admin_username]);
$existing = $check_stmt->get_result()->fetch_assoc();

if ($existing) {
    echo "<h2>❌ Tài khoản admin đã tồn tại!</h2>";
    echo "<p>Username: <strong>{$admin_username}</strong></p>";
    echo "<p>Email: <strong>{$admin_email}</strong></p>";
    echo "<hr>";
    echo "<h3>Cập nhật quyền admin:</h3>";
    
    // Cập nhật role thành admin
    $update_sql = "UPDATE users SET role = 'admin', status = 'active' WHERE email = ? OR username = ?";
    $update_stmt = prepare_execute($conn, $update_sql, 'ss', [$admin_email, $admin_username]);
    
    if ($update_stmt) {
        echo "<p style='color: green;'>✅ Đã cập nhật quyền admin thành công!</p>";
    } else {
        echo "<p style='color: red;'>❌ Lỗi cập nhật quyền admin</p>";
    }
} else {
    // Tạo tài khoản admin mới
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    $avatar = 'default-avatar.png';
    
    $insert_sql = "INSERT INTO users (username, email, password, full_name, role, status, avatar, email_verified) 
                   VALUES (?, ?, ?, ?, 'admin', 'active', ?, 1)";
    
    $insert_stmt = prepare_execute($conn, $insert_sql, 'sssss', [
        $admin_username,
        $admin_email,
        $hashed_password,
        $admin_fullname,
        $avatar
    ]);
    
    if ($insert_stmt) {
        echo "<h2>✅ Tạo tài khoản admin thành công!</h2>";
        echo "<div style='background: #d1fae5; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
        echo "<h3>Thông tin đăng nhập:</h3>";
        echo "<p><strong>Username:</strong> {$admin_username}</p>";
        echo "<p><strong>Email:</strong> {$admin_email}</p>";
        echo "<p><strong>Password:</strong> {$admin_password}</p>";
        echo "</div>";
        echo "<p style='color: red; font-weight: bold;'>⚠️ Hãy đổi mật khẩu sau khi đăng nhập lần đầu!</p>";
    } else {
        echo "<h2>❌ Lỗi tạo tài khoản admin</h2>";
        echo "<p>Error: " . $conn->error . "</p>";
    }
}

echo "<hr>";
echo "<h3>Các bước tiếp theo:</h3>";
echo "<ol>";
echo "<li>Đăng nhập tại: <a href='" . SITE_URL . "/auth/login.php'>" . SITE_URL . "/auth/login.php</a></li>";
echo "<li>Truy cập Admin Panel: <a href='" . SITE_URL . "/admin/'>" . SITE_URL . "/admin/</a></li>";
echo "<li><strong style='color: red;'>XÓA FILE NÀY ĐI</strong> sau khi tạo admin xong để bảo mật!</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='" . SITE_URL . "' style='display: inline-block; padding: 10px 20px; background: #10b981; color: white; text-decoration: none; border-radius: 5px;'>← Về trang chủ</a></p>";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo Admin - Share Platform</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f3f4f6;
        }
        h2, h3 {
            color: #1f2937;
        }
        p {
            line-height: 1.6;
        }
        a {
            color: #10b981;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        ol {
            background: white;
            padding: 20px 40px;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        li {
            margin: 10px 0;
        }
    </style>
</head>
<body>
</body>
</html>
