<?php
$page_title = "Đăng ký tài khoản";
require_once '../includes/header.php';

// Nếu đã đăng nhập thì redirect về trang chủ
if (is_logged_in()) {
    redirect(SITE_URL);
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = clean_input($_POST['full_name'] ?? '');
    
    // Validation
    if (empty($username)) {
        $errors[] = "Tên đăng nhập không được để trống";
    } elseif (strlen($username) < 3) {
        $errors[] = "Tên đăng nhập phải có ít nhất 3 ký tự";
    }
    
    if (empty($email)) {
        $errors[] = "Email không được để trống";
    } elseif (!validate_email($email)) {
        $errors[] = "Email không hợp lệ";
    } elseif (email_exists($conn, $email)) {
        $errors[] = "Email đã được sử dụng";
    }
    
    if (!empty($phone) && !validate_phone($phone)) {
        $errors[] = "Số điện thoại không hợp lệ";
    }
    
    if (empty($password)) {
        $errors[] = "Mật khẩu không được để trống";
    } elseif (!validate_password($password)) {
        $errors[] = "Mật khẩu phải có ít nhất " . PASSWORD_MIN_LENGTH . " ký tự";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Mật khẩu xác nhận không khớp";
    }
    
    // Kiểm tra username đã tồn tại
    if (empty($errors)) {
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $stmt = prepare_execute($conn, $check_sql, 's', [$username]);
        if ($stmt) {
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $errors[] = "Tên đăng nhập đã được sử dụng";
            }
        }
    }
    
    // Nếu không có lỗi, tạo tài khoản
    if (empty($errors)) {
        $hashed_password = hash_password($password);
        $verification_token = generate_token();
        
        $sql = "INSERT INTO users (username, email, phone, password, full_name, verification_token) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = prepare_execute($conn, $sql, 'ssssss', [
            $username, $email, $phone, $hashed_password, $full_name, $verification_token
        ]);
        
        if ($stmt) {
            // Gửi email xác thực (optional)
            // send_verification_email($email, $username, $verification_token);
            
            $success = true;
            set_message('success', 'Đăng ký thành công! Vui lòng đăng nhập.');
            
            // Auto login
            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'user';
            
            redirect(SITE_URL);
        } else {
            $errors[] = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<?php
// Generate Google OAuth URL (same as login)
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
            <h1>Đăng ký tài khoản</h1>
            <p>Tham gia cộng đồng chia sẻ đồ dùng</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-list">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                Đăng ký thành công! Đang chuyển hướng...
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" data-validate>
            <?php if ($google_auth_url): ?>
                <a href="<?php echo $google_auth_url; ?>" class="btn btn-google" style="width:100%; margin-bottom: 1rem;" aria-label="Đăng ký với Google">
                    <svg viewBox="0 0 533.5 544.3" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path fill="#4285F4" d="M533.5 278.4c0-18.5-1.6-37.1-4.9-54.9H272v104h147.1c-6.3 34.2-25.4 63.2-54.3 82.6v68.4h87.8c51.4-47.3 80.9-117.1 80.9-199.9z"/>
                        <path fill="#34A853" d="M272 544.3c73.6 0 135.4-24.4 180.6-66.4l-87.8-68.4c-24.4 16.3-55.6 26-92.8 26-71 0-131-47.9-152.3-112.2H29.3v70.6C74.2 491.3 165.6 544.3 272 544.3z"/>
                        <path fill="#FBBC05" d="M119.7 326.0c-11.6-34.7-11.6-71.9 0-106.6V148.8H29.3c-39.7 79.6-39.7 173.4 0 253L119.7 326z"/>
                        <path fill="#EA4335" d="M272 107.7c39.6 0 75.2 13.6 103.3 40.2l77.6-77.6C407.8 28.9 345.9 0 272 0 165.6 0 74.2 53 29.3 148.8l90.4 70.6C141 155.6 201 107.7 272 107.7z"/>
                    </svg>
                    <span>Đăng ký với Google</span>
                </a>
            <?php endif; ?>
            <div class="form-group">
                <label class="form-label">
                    Tên đăng nhập <span class="required">*</span>
                </label>
                <input type="text" name="username" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       required placeholder="Nhập tên đăng nhập">
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Họ và tên
                </label>
                <input type="text" name="full_name" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" 
                       placeholder="Nhập họ và tên đầy đủ">
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Email <span class="required">*</span>
                </label>
                <input type="email" name="email" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                       required placeholder="example@email.com">
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Số điện thoại
                </label>
                <input type="tel" name="phone" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                       placeholder="0123456789">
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
                <i class="fas fa-user-plus"></i> Đăng ký
            </button>
        </form>
        
        <div class="form-footer">
            <p>Đã có tài khoản? <a href="<?php echo SITE_URL; ?>/auth/login.php">Đăng nhập ngay</a></p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
