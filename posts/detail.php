<?php
require_once '../includes/header.php';

// Lấy ID bài đăng
$post_id = (int)($_GET['id'] ?? 0);

if ($post_id <= 0) {
    set_message('error', 'Bài đăng không tồn tại');
    redirect(SITE_URL);
}

// Lấy thông tin bài đăng
$post = get_post_detail($conn, $post_id);

if (!$post) {
    set_message('error', 'Bài đăng không tồn tại');
    redirect(SITE_URL);
}

// Tăng lượt xem
increment_post_views($conn, $post_id);

// Lấy hình ảnh
$images = get_post_images($conn, $post_id);

// Lấy danh mục
$category = get_category_by_id($conn, $post['category_id']);

$page_title = $post['title'];

// Kiểm tra xem user hiện tại có phải chủ bài đăng không
$is_owner = is_logged_in() && $_SESSION['user_id'] == $post['user_id'];

// Xử lý gửi yêu cầu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request'])) {
    if (!is_logged_in()) {
        set_message('error', 'Vui lòng đăng nhập để gửi yêu cầu');
        redirect(SITE_URL . '/auth/login.php');
    }
    
    if ($is_owner) {
        set_message('error', 'Bạn không thể gửi yêu cầu cho bài đăng của chính mình');
    } else {
        $message = clean_input($_POST['message'] ?? '');
        
        // Kiểm tra đã gửi yêu cầu chưa
        $check_sql = "SELECT id FROM requests WHERE post_id = ? AND sender_id = ? AND status IN ('pending', 'accepted')";
        $check_stmt = prepare_execute($conn, $check_sql, 'ii', [$post_id, $_SESSION['user_id']]);
        
        if ($check_stmt && $check_stmt->get_result()->num_rows > 0) {
            set_message('warning', 'Bạn đã gửi yêu cầu cho bài đăng này rồi');
        } else {
            $sql = "INSERT INTO requests (post_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)";
            $stmt = prepare_execute($conn, $sql, 'iiis', [$post_id, $_SESSION['user_id'], $post['user_id'], $message]);
            
            if ($stmt) {
                // Tạo thông báo cho người đăng
                create_notification(
                    $conn,
                    $post['user_id'],
                    'request',
                    'Yêu cầu nhận đồ mới',
                    'Có người muốn nhận: ' . $post['title'],
                    SITE_URL . '/user/transactions.php'
                );
                
                set_message('success', 'Gửi yêu cầu thành công! Vui lòng chờ người đăng phản hồi.');
                redirect($_SERVER['REQUEST_URI']);
            } else {
                set_message('error', 'Có lỗi xảy ra. Vui lòng thử lại.');
            }
        }
    }
}
?>

<div class="container post-detail-container">
    <div class="post-detail-grid">
        <!-- Main Content -->
        <div class="post-main">
            <!-- Gallery -->
            <div class="post-gallery">
                <?php if (!empty($images)): ?>
                    <img src="<?php echo UPLOAD_URL . $images[0]['image_path']; ?>" 
                         alt="<?php echo htmlspecialchars($post['title']); ?>" 
                         class="main-image" id="mainImage">
                    
                    <?php if (count($images) > 1): ?>
                        <div class="thumbnail-list">
                            <?php foreach ($images as $index => $img): ?>
                                <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     onclick="changeImage('<?php echo UPLOAD_URL . $img['image_path']; ?>', this)">
                                    <img src="<?php echo UPLOAD_URL . $img['image_path']; ?>" alt="Thumbnail">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <img src="<?php echo SITE_URL; ?>/assets/images/no-image.png" 
                         alt="No image" class="main-image">
                <?php endif; ?>
            </div>
            
            <!-- Info -->
            <div class="post-info">
                <div class="post-header">
                    <h1 class="post-title-main"><?php echo htmlspecialchars($post['title']); ?></h1>
                    <div class="post-meta-bar">
                        <div class="post-meta-item">
                            <i class="fas fa-eye"></i>
                            <span><?php echo number_format($post['views']); ?> lượt xem</span>
                        </div>
                        <div class="post-meta-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo time_ago($post['created_at']); ?></span>
                        </div>
                        <div class="post-meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($post['city']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="post-badges">
                    <span class="badge badge-success">
                        <?php 
                        echo $post['share_type'] === 'free' ? '🎁 Cho tặng miễn phí' : 
                            ($post['share_type'] === 'exchange' ? '🔄 Trao đổi' : '💰 Bán giá rẻ');
                        ?>
                    </span>
                    <span class="badge badge-info">
                        <?php echo $category['icon'] . ' ' . htmlspecialchars($category['name']); ?>
                    </span>
                    <?php if ($post['share_type'] === 'cheap_sale' && $post['price'] > 0): ?>
                        <span class="badge badge-warning">
                            <?php echo format_money($post['price']); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="post-description">
                    <h3>Mô tả chi tiết</h3>
                    <p><?php echo nl2br(htmlspecialchars($post['description'])); ?></p>
                </div>
                
                <div class="post-details">
                    <div class="detail-row">
                        <span class="detail-label">Tình trạng</span>
                        <span class="detail-value">
                            <?php 
                            $conditions = [
                                'new' => 'Mới 100%',
                                'like_new' => 'Như mới',
                                'good' => 'Tốt',
                                'fair' => 'Khá',
                                'poor' => 'Cũ'
                            ];
                            echo $conditions[$post['condition_status']] ?? 'Không rõ';
                            ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Địa điểm</span>
                        <span class="detail-value">
                            <?php 
                            echo htmlspecialchars($post['district'] ? $post['district'] . ', ' : '') . 
                                 htmlspecialchars($post['city']);
                            ?>
                        </span>
                    </div>
                    <?php if ($post['location']): ?>
                        <div class="detail-row">
                            <span class="detail-label">Địa chỉ cụ thể</span>
                            <span class="detail-value"><?php echo htmlspecialchars($post['location']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="post-sidebar">
            <!-- Author Card -->
            <div class="author-card">
                <div class="author-header">
                    <img src="<?php echo UPLOAD_URL . 'avatars/' . $post['avatar']; ?>" 
                         alt="<?php echo htmlspecialchars($post['username']); ?>" 
                         class="author-avatar">
                    <div class="author-info">
                        <h3><?php echo htmlspecialchars($post['full_name'] ?: $post['username']); ?></h3>
                        <?php if ($post['rating'] > 0): ?>
                            <div class="author-rating">
                                <i class="fas fa-star"></i>
                                <span><?php echo number_format($post['rating'], 1); ?></span>
                                <span>(<?php echo $post['total_ratings']; ?> đánh giá)</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="author-contact">
                    <?php if ($post['phone']): ?>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($post['phone']); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($post['address']): ?>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($post['address']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <a href="<?php echo SITE_URL; ?>/user/profile.php?id=<?php echo $post['user_id']; ?>" 
                   class="btn btn-outline" style="width: 100%; margin-top: 1rem;">
                    <i class="fas fa-user"></i> Xem trang cá nhân
                </a>
            </div>
            
            <!-- Action Card -->
            <?php if (!$is_owner): ?>
                <div class="action-card">
                    <h3>Quan tâm đến đồ này?</h3>
                    
                    <?php if (is_logged_in()): ?>
                        <form method="POST" action="" class="request-form">
                            <textarea name="message" placeholder="Viết lời nhắn cho người đăng..." required></textarea>
                            <button type="submit" name="send_request" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-paper-plane"></i> Gửi yêu cầu
                            </button>
                        </form>
                        
                        <a href="<?php echo SITE_URL; ?>/messages/chat.php?user=<?php echo $post['user_id']; ?>" 
                           class="btn btn-secondary" style="width: 100%; margin-top: 0.5rem;">
                            <i class="fas fa-comment"></i> Nhắn tin
                        </a>
                    <?php else: ?>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem;">
                            Vui lòng đăng nhập để gửi yêu cầu
                        </p>
                        <a href="<?php echo SITE_URL; ?>/auth/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                           class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="action-card">
                    <h3>Quản lý bài đăng</h3>
                    <a href="<?php echo SITE_URL; ?>/posts/edit.php?id=<?php echo $post_id; ?>" 
                       class="btn btn-secondary" style="width: 100%; margin-bottom: 0.5rem;">
                        <i class="fas fa-edit"></i> Chỉnh sửa
                    </a>
                    <a href="<?php echo SITE_URL; ?>/posts/delete.php?id=<?php echo $post_id; ?>" 
                       class="btn btn-danger" style="width: 100%;"
                       data-confirm="Bạn có chắc chắn muốn xóa bài đăng này?">
                        <i class="fas fa-trash"></i> Xóa bài
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
