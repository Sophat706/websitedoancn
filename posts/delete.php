<?php
require_once '../includes/header.php';

// Kiểm tra đăng nhập
if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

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

// Kiểm tra quyền sở hữu
if ($post['user_id'] != $_SESSION['user_id'] && !is_admin()) {
    set_message('error', 'Bạn không có quyền xóa bài đăng này');
    redirect(SITE_URL);
}

// Xóa bài đăng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    // Lấy danh sách ảnh để xóa
    $images = get_post_images($conn, $post_id);
    
    // Xóa bài đăng (CASCADE sẽ tự động xóa images, requests, etc.)
    $sql = "DELETE FROM posts WHERE id = ?";
    $stmt = prepare_execute($conn, $sql, 'i', [$post_id]);
    
    if ($stmt) {
        // Xóa file ảnh
        foreach ($images as $img) {
            delete_file($img['image_path']);
        }
        
        set_message('success', 'Xóa bài đăng thành công');
        redirect(SITE_URL . '/user/my-posts.php');
    } else {
        set_message('error', 'Có lỗi xảy ra. Vui lòng thử lại.');
        redirect(SITE_URL . '/posts/detail.php?id=' . $post_id);
    }
}

$page_title = "Xóa bài đăng";
?>

<div class="container delete-post-container">
    <div class="delete-card">
        <i class="fas fa-exclamation-triangle delete-icon"></i>
        <h1>Xác nhận xóa bài đăng</h1>
        <p>Bạn có chắc chắn muốn xóa bài đăng này?</p>
        
        <div class="post-preview">
            <h3><?php echo htmlspecialchars($post['title']); ?></h3>
            <p style="color: var(--text-secondary); margin-top: 0.5rem;">
                <?php echo htmlspecialchars(substr($post['description'], 0, 100)); ?>...
            </p>
        </div>
        
        <p class="warning-text">
            <i class="fas fa-info-circle"></i>
            Hành động này không thể hoàn tác!
        </p>
        
        <form method="POST" action="" style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
            <button type="submit" name="confirm_delete" class="btn btn-danger">
                <i class="fas fa-trash"></i> Xác nhận xóa
            </button>
            <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post_id; ?>" class="btn btn-outline">
                <i class="fas fa-times"></i> Hủy
            </a>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
