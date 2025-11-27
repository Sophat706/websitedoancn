<?php
$page_title = "Custom Page";
$page_css = 'custom'; // or ['file1', 'file2']
$page_js = 'custom';  // or ['file1', 'file2']

require_once '../includes/header.php';
// ... content ...

?><?php
$page_title = "Custom Page";
$page_css = 'custom'; // or ['file1', 'file2']
$page_js = 'custom';  // or ['file1', 'file2']

require_once '../includes/header.php';
// ... content ...

?><?php
$page_title = "Chỉnh sửa hồ sơ";
require_once '../includes/header.php';

if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

$user = get_user_by_id($conn, $_SESSION['user_id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = clean_input($_POST['full_name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $bio = clean_input($_POST['bio'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $district = clean_input($_POST['district'] ?? '');
    
    // Validation
    if (empty($email)) {
        $errors[] = "Email không được để trống";
    } elseif (!validate_email($email)) {
        $errors[] = "Email không hợp lệ";
    } elseif (email_exists($conn, $email, $_SESSION['user_id'])) {
        $errors[] = "Email đã được sử dụng";
    }
    
    if (!empty($phone) && !validate_phone($phone)) {
        $errors[] = "Số điện thoại không hợp lệ";
    }
    
    // Upload avatar
    $avatar_path = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_image($_FILES['avatar'], 'avatars');
        if ($upload_result['success']) {
            // Xóa avatar cũ nếu không phải default
            if ($user['avatar'] !== 'default-avatar.png') {
                delete_file('avatars/' . $user['avatar']);
            }
            $avatar_path = 'avatars/' . $upload_result['filename'];
        } else {
            $errors[] = $upload_result['message'];
        }
    }
    
    // Đổi mật khẩu (nếu có)
    $password_updated = false;
    if (!empty($_POST['new_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $errors[] = "Vui lòng nhập mật khẩu hiện tại";
        } elseif (!verify_password($current_password, $user['password'])) {
            $errors[] = "Mật khẩu hiện tại không đúng";
        } elseif (!validate_password($new_password)) {
            $errors[] = "Mật khẩu mới phải có ít nhất " . PASSWORD_MIN_LENGTH . " ký tự";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Mật khẩu xác nhận không khớp";
        } else {
            $password_updated = true;
        }
    }
    
    // Cập nhật
    if (empty($errors)) {
        if ($password_updated) {
            $hashed_password = hash_password($new_password);
            $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, 
                    address = ?, city = ?, district = ?, avatar = ?, password = ?
                    WHERE id = ?";
            $stmt = prepare_execute($conn, $sql, 'sssssssssi', [
                $full_name, $email, $phone, $bio, $address, $city, $district, 
                $avatar_path, $hashed_password, $_SESSION['user_id']
            ]);
        } else {
            $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, 
                    address = ?, city = ?, district = ?, avatar = ?
                    WHERE id = ?";
            $stmt = prepare_execute($conn, $sql, 'ssssssssi', [
                $full_name, $email, $phone, $bio, $address, $city, $district, 
                $avatar_path, $_SESSION['user_id']
            ]);
        }
        
        if ($stmt) {
            set_message('success', 'Cập nhật hồ sơ thành công!');
            redirect(SITE_URL . '/user/profile.php');
        } else {
            $errors[] = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<style>
.avatar-upload {
    text-align: center;
    margin-bottom: 2rem;
}

.avatar-preview {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 1rem;
    border: 4px solid var(--primary-color);
}

.avatar-upload-btn {
    display: inline-block;
    padding: 0.5rem 1rem;
    background: var(--primary-color);
    color: white;
    border-radius: 0.5rem;
    cursor: pointer;
    transition: all var(--transition-base);
}

.avatar-upload-btn:hover {
    background: var(--primary-dark);
}

.section-divider {
    border-top: 2px solid var(--border-color);
    margin: 2rem 0;
    padding-top: 2rem;
}

.section-divider h3 {
    margin-bottom: 1rem;
}
</style>

<div class="container create-post-container">
    <div class="create-post-card">
        <div class="auth-header">
            <h1>Chỉnh sửa hồ sơ</h1>
            <p>Cập nhật thông tin cá nhân của bạn</p>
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
        
        <form method="POST" action="" enctype="multipart/form-data">
            <!-- Avatar -->
            <div class="avatar-upload">
                <?php 
                $avatar_url = (!empty($user['avatar']) && $user['avatar'] !== 'default-avatar.png') 
                    ? UPLOAD_URL . 'avatars/' . $user['avatar'] 
                    : SITE_URL . '/assets/images/default-avatar.svg';
                ?>
                <img src="<?php echo $avatar_url; ?>" 
                     alt="Avatar" class="avatar-preview" id="avatarPreview"
                     onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                <label for="avatarInput" class="avatar-upload-btn">
                    <i class="fas fa-camera"></i> Thay đổi ảnh đại diện
                </label>
                <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;">
            </div>
            
            <!-- Thông tin cơ bản -->
            <div class="form-group">
                <label class="form-label">Tên đăng nhập</label>
                <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                <div class="form-hint">Tên đăng nhập không thể thay đổi</div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Họ và tên</label>
                <input type="text" name="full_name" class="form-input" 
                       value="<?php echo htmlspecialchars($user['full_name']); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email <span class="required">*</span></label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" class="form-input" 
                           value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Giới thiệu bản thân</label>
                <textarea name="bio" class="form-input" rows="4" 
                          placeholder="Viết vài dòng về bạn..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
            </div>
            
            <!-- Địa chỉ -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Thành phố</label>
                    <select name="city" class="form-input">
                        <option value="">-- Chọn thành phố --</option>
                        <option value="Hà Nội" <?php echo $user['city'] == 'Hà Nội' ? 'selected' : ''; ?>>Hà Nội</option>
                        <option value="Hồ Chí Minh" <?php echo $user['city'] == 'Hồ Chí Minh' ? 'selected' : ''; ?>>Hồ Chí Minh</option>
                        <option value="Đà Nẵng" <?php echo $user['city'] == 'Đà Nẵng' ? 'selected' : ''; ?>>Đà Nẵng</option>
                        <option value="Hải Phòng" <?php echo $user['city'] == 'Hải Phòng' ? 'selected' : ''; ?>>Hải Phòng</option>
                        <option value="Cần Thơ" <?php echo $user['city'] == 'Cần Thơ' ? 'selected' : ''; ?>>Cần Thơ</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Quận/Huyện</label>
                    <input type="text" name="district" class="form-input" 
                           value="<?php echo htmlspecialchars($user['district']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Địa chỉ cụ thể</label>
                <input type="text" name="address" class="form-input" 
                       value="<?php echo htmlspecialchars($user['address']); ?>">
            </div>
            
            <!-- Đổi mật khẩu -->
            <div class="section-divider">
                <h3>Đổi mật khẩu (tùy chọn)</h3>
                
                <div class="form-group">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <div class="password-toggle">
                        <input type="password" name="current_password" class="form-input" 
                               id="currentPassword" placeholder="Nhập mật khẩu hiện tại">
                        <button type="button" onclick="togglePassword('currentPassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mật khẩu mới</label>
                        <div class="password-toggle">
                            <input type="password" name="new_password" class="form-input" 
                                   id="newPassword" placeholder="Nhập mật khẩu mới">
                            <button type="button" onclick="togglePassword('newPassword')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Xác nhận mật khẩu mới</label>
                        <div class="password-toggle">
                            <input type="password" name="confirm_password" class="form-input" 
                                   id="confirmPassword" placeholder="Nhập lại mật khẩu mới">
                            <button type="button" onclick="togglePassword('confirmPassword')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Lưu thay đổi
                </button>
                <a href="<?php echo SITE_URL; ?>/user/profile.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Hủy
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Preview avatar
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
});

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
