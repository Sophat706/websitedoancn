<?php
$page_title = "Đặt lại mật khẩu";
require_once '../includes/header.php';

if (is_logged_in()) {
    redirect(SITE_URL);
}

$token = clean_input($_GET['token'] ?? '');
$error = '';
$success = false;

// Kiểm tra token
if (empty($token)) {
    set_message('error', 'Link không hợp lệ');
    redirect(SITE_URL . '/auth/forgot-password.php');
}

// Tìm user với token
$sql = "SELECT * FROM users WHERE reset_token = ? AND reset_token_expire > NOW()";
$stmt = prepare_execute($conn, $sql, 's', [$token]);

if (!$stmt) {
    set_message('error', 'Có lỗi xảy ra');
    redirect(SITE_URL . '/auth/forgot-password.php');
}

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    set_message('error', 'Link đã hết hạn hoặc không hợp lệ');
    redirect(SITE_URL . '/auth/forgot-password.php');
}

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $error = "Vui lòng nhập mật khẩu mới";
    } elseif (!validate_password($password)) {
        $error = "Mật khẩu phải có ít nhất " . PASSWORD_MIN_LENGTH . " ký tự";
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp";
    } else {
        // Cập nhật mật khẩu
        $hashed_password = hash_password($password);
        $update_sql = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expire = NULL WHERE id = ?";
        $update_stmt = prepare_execute($conn, $update_sql, 'si', [$hashed_password, $user['id']]);
        
        if ($update_stmt) {
            $success = true;
            set_message('success', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập.');
            
            // Redirect sau 2 giây
            header("refresh:2;url=" . SITE_URL . "/auth/login.php");
        } else {
            $error = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Đặt lại mật khẩu</h1>
            <p>Nhập mật khẩu mới cho tài khoản của bạn</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="error-list">
                <ul>
                    <li><?php echo htmlspecialchars($error); ?></li>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                Đặt lại mật khẩu thành công! Đang chuyển hướng...
            </div>
        <?php else: ?>
            <form method="POST" action="" data-validate>
                <div class="form-group">
                    <label class="form-label">
                        Mật khẩu mới <span class="required">*</span>
                    </label>
                    <div class="password-toggle">
                        <input type="password" name="password" class="form-input" 
                               id="password" required placeholder="Nhập mật khẩu mới">
                        <button type="button" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Xác nhận mật khẩu <span class="required">*</span>
                    </label>
                    <div class="password-toggle">
                        <input type="password" name="confirm_password" class="form-input" 
                               id="confirm_password" required placeholder="Nhập lại mật khẩu">
                        <button type="button" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-key"></i> Đặt lại mật khẩu
                </button>
            </form>
        <?php endif; ?>
        
        <div class="form-footer">
            <p><a href="<?php echo SITE_URL; ?>/auth/login.php">Quay lại đăng nhập</a></p>
        </div>
    </div>
</div>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    const icon = event.target.closest('button').querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
