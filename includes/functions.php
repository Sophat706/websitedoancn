<?php
/**
 * CÁC HÀM TIỆN ÍCH CHUNG
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// =============================================
// HÀM XỬ LÝ NGƯỜI DÙNG
// =============================================

/**
 * Lấy thông tin user theo ID
 */
function get_user_by_id($conn, $user_id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = prepare_execute($conn, $sql, 'i', [$user_id]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

/**
 * Lấy thông tin user theo email
 */
function get_user_by_email($conn, $email) {
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = prepare_execute($conn, $sql, 's', [$email]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

/**
 * Kiểm tra email đã tồn tại
 */
function email_exists($conn, $email, $exclude_id = null) {
    if ($exclude_id) {
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = prepare_execute($conn, $sql, 'si', [$email, $exclude_id]);
    } else {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = prepare_execute($conn, $sql, 's', [$email]);
    }
    
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }
    return false;
}

/**
 * Tạo token ngẫu nhiên
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Hash password
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// =============================================
// HÀM XỬ LÝ BÀI ĐĂNG
// =============================================

/**
 * Lấy danh sách bài đăng với phân trang
 */
function get_posts($conn, $page = 1, $limit = POSTS_PER_PAGE, $filters = []) {
    $offset = ($page - 1) * $limit;
    
    $where = ["p.status = 'approved'"];
    $params = [];
    $types = '';
    
    // Lọc theo category
    if (!empty($filters['category_id'])) {
        $where[] = "p.category_id = ?";
        $params[] = $filters['category_id'];
        $types .= 'i';
    }
    
    // Lọc theo share_type
    if (!empty($filters['share_type'])) {
        $where[] = "p.share_type = ?";
        $params[] = $filters['share_type'];
        $types .= 's';
    }
    
    // Lọc theo city
    if (!empty($filters['city'])) {
        $where[] = "p.city = ?";
        $params[] = $filters['city'];
        $types .= 's';
    }
    
    // Tìm kiếm
    if (!empty($filters['search'])) {
        $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
        $search_term = '%' . $filters['search'] . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'ss';
    }
    
    $where_clause = implode(' AND ', $where);
    
    $sql = "SELECT p.*, u.username, u.avatar, u.rating, 
            (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
            (SELECT COUNT(*) FROM favorites WHERE post_id = p.id) as favorite_count
            FROM posts p
            JOIN users u ON p.user_id = u.id
            WHERE $where_clause
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = prepare_execute($conn, $sql, $types, $params);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Đếm tổng số bài đăng
 */
function count_posts($conn, $filters = []) {
    $where = ["p.status = 'approved'"];
    $params = [];
    $types = '';
    
    if (!empty($filters['category_id'])) {
        $where[] = "p.category_id = ?";
        $params[] = $filters['category_id'];
        $types .= 'i';
    }
    
    if (!empty($filters['share_type'])) {
        $where[] = "p.share_type = ?";
        $params[] = $filters['share_type'];
        $types .= 's';
    }
    
    if (!empty($filters['city'])) {
        $where[] = "p.city = ?";
        $params[] = $filters['city'];
        $types .= 's';
    }
    
    if (!empty($filters['search'])) {
        $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
        $search_term = '%' . $filters['search'] . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'ss';
    }
    
    $where_clause = implode(' AND ', $where);
    $sql = "SELECT COUNT(*) as total FROM posts p WHERE $where_clause";
    
    if (!empty($params)) {
        $stmt = prepare_execute($conn, $sql, $types, $params);
        if ($stmt) {
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['total'];
        }
    } else {
        $result = query($conn, $sql);
        if ($result) {
            $row = $result->fetch_assoc();
            return $row['total'];
        }
    }
    
    return 0;
}

/**
 * Lấy chi tiết bài đăng
 */
function get_post_detail($conn, $post_id) {
    $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.rating, u.total_ratings, u.phone, u.address
            FROM posts p
            JOIN users u ON p.user_id = u.id
            WHERE p.id = ?";
    
    $stmt = prepare_execute($conn, $sql, 'i', [$post_id]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

/**
 * Lấy hình ảnh của bài đăng
 */
function get_post_images($conn, $post_id) {
    $sql = "SELECT * FROM post_images WHERE post_id = ? ORDER BY is_primary DESC, display_order ASC";
    $stmt = prepare_execute($conn, $sql, 'i', [$post_id]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Tăng lượt xem bài đăng
 */
function increment_post_views($conn, $post_id) {
    $sql = "UPDATE posts SET views = views + 1 WHERE id = ?";
    return prepare_execute($conn, $sql, 'i', [$post_id]);
}

// =============================================
// HÀM XỬ LÝ DANH MỤC
// =============================================

/**
 * Lấy tất cả danh mục
 */
function get_all_categories($conn) {
    $sql = "SELECT * FROM categories WHERE status = 1 ORDER BY display_order ASC, name ASC";
    $result = query($conn, $sql);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Lấy danh mục theo ID
 */
function get_category_by_id($conn, $category_id) {
    $sql = "SELECT * FROM categories WHERE id = ?";
    $stmt = prepare_execute($conn, $sql, 'i', [$category_id]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    return null;
}

// =============================================
// HÀM XỬ LÝ UPLOAD FILE
// =============================================

/**
 * Upload hình ảnh
 */
function upload_image($file, $folder = 'posts') {
    // Kiểm tra lỗi upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Lỗi upload file'];
    }
    
    // Kiểm tra kích thước
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File quá lớn (tối đa 5MB)'];
    }
    
    // Kiểm tra loại file
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF, WEBP)'];
    }
    
    // Tạo tên file unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    
    // Tạo thư mục nếu chưa có
    $upload_dir = UPLOAD_PATH . $folder . '/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $destination = $upload_dir . $filename;
    
    // Di chuyển file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $folder . '/' . $filename,
            'url' => UPLOAD_URL . $folder . '/' . $filename
        ];
    }
    
    return ['success' => false, 'message' => 'Không thể lưu file'];
}

/**
 * Xóa file
 */
function delete_file($filepath) {
    $full_path = UPLOAD_PATH . $filepath;
    if (file_exists($full_path)) {
        return unlink($full_path);
    }
    return false;
}

// =============================================
// HÀM XỬ LÝ THÔNG BÁO
// =============================================

/**
 * Tạo thông báo
 */
function create_notification($conn, $user_id, $type, $title, $content, $link = null) {
    $sql = "INSERT INTO notifications (user_id, type, title, content, link) VALUES (?, ?, ?, ?, ?)";
    return prepare_execute($conn, $sql, 'issss', [$user_id, $type, $title, $content, $link]);
}

/**
 * Lấy thông báo chưa đọc
 */
function get_unread_notifications($conn, $user_id, $limit = 10) {
    $sql = "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT ?";
    $stmt = prepare_execute($conn, $sql, 'ii', [$user_id, $limit]);
    if ($stmt) {
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Đếm thông báo chưa đọc
 */
function count_unread_notifications($conn, $user_id) {
    $sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = prepare_execute($conn, $sql, 'i', [$user_id]);
    if ($stmt) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total'];
    }
    return 0;
}

/**
 * Đánh dấu đã đọc thông báo
 */
function mark_notification_read($conn, $notification_id) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
    return prepare_execute($conn, $sql, 'i', [$notification_id]);
}

// =============================================
// HÀM GỬI EMAIL
// =============================================

/**
 * Gửi email đơn giản (sử dụng mail() function)
 * Trong production nên dùng PHPMailer hoặc SMTP
 */
function send_email($to, $subject, $message) {
    $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
    $headers .= "Reply-To: " . SMTP_FROM . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Template email xác thực
 */
function send_verification_email($email, $username, $token) {
    $verify_link = SITE_URL . "/auth/verify-email.php?token=" . $token;
    
    $subject = "Xác thực tài khoản - " . SITE_NAME;
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Xin chào $username!</h2>
        <p>Cảm ơn bạn đã đăng ký tài khoản tại " . SITE_NAME . ".</p>
        <p>Vui lòng click vào link bên dưới để xác thực email của bạn:</p>
        <p><a href='$verify_link' style='background: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Xác thực email</a></p>
        <p>Hoặc copy link sau vào trình duyệt:</p>
        <p>$verify_link</p>
        <p>Link này có hiệu lực trong 24 giờ.</p>
        <br>
        <p>Trân trọng,<br>" . SITE_NAME . "</p>
    </body>
    </html>
    ";
    
    return send_email($email, $subject, $message);
}

/**
 * Template email reset password
 */
function send_reset_password_email($email, $username, $token) {
    $reset_link = SITE_URL . "/auth/reset-password.php?token=" . $token;
    
    $subject = "Đặt lại mật khẩu - " . SITE_NAME;
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Xin chào $username!</h2>
        <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p>
        <p>Vui lòng click vào link bên dưới để đặt lại mật khẩu:</p>
        <p><a href='$reset_link' style='background: #2196F3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Đặt lại mật khẩu</a></p>
        <p>Hoặc copy link sau vào trình duyệt:</p>
        <p>$reset_link</p>
        <p>Link này có hiệu lực trong 1 giờ.</p>
        <p>Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.</p>
        <br>
        <p>Trân trọng,<br>" . SITE_NAME . "</p>
    </body>
    </html>
    ";
    
    return send_email($email, $subject, $message);
}

// =============================================
// HÀM VALIDATE
// =============================================

/**
 * Validate email
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone
 */
function validate_phone($phone) {
    return preg_match('/^[0-9]{10,11}$/', $phone);
}

/**
 * Validate password
 */
function validate_password($password) {
    return strlen($password) >= PASSWORD_MIN_LENGTH;
}
?>
