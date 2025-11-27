<?php
$page_title = "Quên mật khẩu";
require_once '../includes/header.php';

if (is_logged_in()) {
    redirect(SITE_URL);
}

$error = '';
$success = false;
$step = 1; // 1: Nhập email, 2: Thông báo đã gửi

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = "Vui lòng nhập email";
    } elseif (!validate_email($email)) {
        $error = "Email không hợp lệ";
    } else {
        // Kiểm tra email có tồn tại không
        $user = get_user_by_email($conn, $email);
        
        if ($user) {
            // Tạo reset token
            $reset_token = generate_token();
            $expire_time = date('Y-m-d H:i:s', time() + TOKEN_EXPIRE_TIME);
            
            // Lưu token vào database
            $sql = "UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?";
            $stmt = prepare_execute($conn, $sql, 'ssi', [$reset_token, $expire_time, $user['id']]);
            
            if ($stmt) {
                // Gửi email (trong production, sử dụng PHPMailer)
                send_reset_password_email($email, $user['username'], $reset_token);
                
                $success = true;
                $step = 2;
            } else {
                $error = "Có lỗi xảy ra. Vui lòng thử lại.";
            }
        } else {
            // Không tìm thấy email nhưng vẫn hiển thị success để tránh enumerate users
            $success = true;
            $step = 2;
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-card">
        <?php if ($step === 1): ?>
            <div class="auth-header">
                <h1>Quên mật khẩu?</h1>
                <p>Nhập email của bạn để nhận link đặt lại mật khẩu</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-list">
                    <ul>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">
                        Email <span class="required">*</span>
                    </label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           required placeholder="example@email.com" autofocus>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Gửi link đặt lại mật khẩu
                </button>
            </form>
            
            <div class="form-footer">
                <p>Nhớ mật khẩu? <a href="<?php echo SITE_URL; ?>/auth/login.php">Đăng nhập</a></p>
            </div>
            
        <?php else: ?>
            <div class="auth-header">
                <div style="text-align: center; margin-bottom: 1rem;">
                    <i class="fas fa-envelope-open-text" style="font-size: 4rem; color: var(--primary-color);"></i>
                </div>
                <h1>Kiểm tra email của bạn</h1>
                <p>Chúng tôi đã gửi link đặt lại mật khẩu đến email của bạn.</p>
            </div>
            
            <div class="success-message">
                <p>Vui lòng kiểm tra hộp thư và click vào link để đặt lại mật khẩu.</p>
                <p style="margin-top: 1rem; font-size: 0.875rem;">
                    Link có hiệu lực trong 1 giờ.
                </p>
            </div>
            
            <div class="form-footer">
                <p>Không nhận được email? <a href="<?php echo $_SERVER['PHP_SELF']; ?>">Gửi lại</a></p>
                <p><a href="<?php echo SITE_URL; ?>/auth/login.php">Quay lại đăng nhập</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
