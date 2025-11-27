<?php
$page_title = "Đăng nhập";
require_once '../includes/header.php';

// Nếu đã đăng nhập thì redirect về trang chủ
if (is_logged_in()) {
    redirect(SITE_URL);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = clean_input($_POST['login'] ?? ''); // email hoặc username
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($login) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ thông tin";
    } else {
        // Tìm user theo email hoặc username
        $sql = "SELECT * FROM users WHERE email = ? OR username = ?";
        $stmt = prepare_execute($conn, $sql, 'ss', [$login, $login]);
        
        if ($stmt) {
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Kiểm tra mật khẩu
                if (verify_password($password, $user['password'])) {
                    // Kiểm tra trạng thái tài khoản
                    if ($user['status'] === 'blocked') {
                        $error = "Tài khoản của bạn đã bị khóa. Vui lòng liên hệ admin.";
                    } else {
                        // Đăng nhập thành công
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        
                        // Cập nhật last_login
                        $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                        prepare_execute($conn, $update_sql, 'i', [$user['id']]);
                        
                        // Remember me (optional - sử dụng cookie)
                        if ($remember) {
                            $token = generate_token();
                            setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 days
                            // Lưu token vào database (cần thêm cột remember_token)
                        }
                        
                        set_message('success', 'Đăng nhập thành công! Chào mừng bạn trở lại.');
                        
                        // Redirect về trang trước đó hoặc trang chủ
                        $redirect_url = $_GET['redirect'] ?? SITE_URL;
                        redirect($redirect_url);
                    }
                } else {
                    $error = "Mật khẩu không chính xác";
                }
            } else {
                $error = "Tài khoản không tồn tại";
            }
        } else {
            $error = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<?php
// Generate Google OAuth URL
$google_auth_url = '';
if (defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== 'YOUR_GOOGLE_CLIENT_ID') {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'offline',
        'prompt' => 'select_account'
    ];
    $google_auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Đăng nhập</h1>
            <p>Chào mừng bạn quay trở lại!</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="error-list">
                <ul>
                    <li><?php echo htmlspecialchars($error); ?></li>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <?php if ($google_auth_url): ?>
                <a href="<?php echo $google_auth_url; ?>" class="btn btn-google" style="width:100%; margin-bottom: 1rem;" aria-label="Đăng nhập với Google">
                    <svg viewBox="0 0 533.5 544.3" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path fill="#4285F4" d="M533.5 278.4c0-18.5-1.6-37.1-4.9-54.9H272v104h147.1c-6.3 34.2-25.4 63.2-54.3 82.6v68.4h87.8c51.4-47.3 80.9-117.1 80.9-199.9z"/>
                        <path fill="#34A853" d="M272 544.3c73.6 0 135.4-24.4 180.6-66.4l-87.8-68.4c-24.4 16.3-55.6 26-92.8 26-71 0-131-47.9-152.3-112.2H29.3v70.6C74.2 491.3 165.6 544.3 272 544.3z"/>
                        <path fill="#FBBC05" d="M119.7 326.0c-11.6-34.7-11.6-71.9 0-106.6V148.8H29.3c-39.7 79.6-39.7 173.4 0 253L119.7 326z"/>
                        <path fill="#EA4335" d="M272 107.7c39.6 0 75.2 13.6 103.3 40.2l77.6-77.6C407.8 28.9 345.9 0 272 0 165.6 0 74.2 53 29.3 148.8l90.4 70.6C141 155.6 201 107.7 272 107.7z"/>
                    </svg>
                    <span>Đăng nhập với Google</span>
                </a>
            <?php endif; ?>
            <div class="form-group">
                <label class="form-label">
                    Email hoặc Tên đăng nhập <span class="required">*</span>
                </label>
                <input type="text" name="login" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>" 
                       required placeholder="Nhập email hoặc tên đăng nhập" autofocus>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Mật khẩu <span class="required">*</span>
                </label>
                <div class="password-toggle">
                    <input type="password" name="password" class="form-input" 
                           id="password" required placeholder="Nhập mật khẩu">
                    <button type="button" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ghi nhớ đăng nhập</span>
                </label>
                <a href="<?php echo SITE_URL; ?>/auth/forgot-password.php" style="font-size: 0.875rem;">
                    Quên mật khẩu?
                </a>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-sign-in-alt"></i> Đăng nhập
            </button>
        </form>
        
        <div class="form-footer">
            <p>Chưa có tài khoản? <a href="<?php echo SITE_URL; ?>/auth/register.php">Đăng ký ngay</a></p>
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
