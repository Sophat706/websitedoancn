<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!is_admin()) {
    set_message('error', 'Bạn không có quyền thực hiện thao tác này');
    redirect(SITE_URL);
}

$post_id = (int)($_GET['id'] ?? 0);

if ($post_id > 0) {
    $sql = "UPDATE posts SET status = 'approved' WHERE id = ?";
    $stmt = prepare_execute($conn, $sql, 'i', [$post_id]);
    
    if ($stmt) {
        // Tạo thông báo cho người đăng
        $post_sql = "SELECT user_id, title FROM posts WHERE id = ?";
        $post_stmt = prepare_execute($conn, $post_sql, 'i', [$post_id]);
        $post = $post_stmt->get_result()->fetch_assoc();
        
        if ($post) {
            $notif_sql = "INSERT INTO notifications (user_id, type, title, content, link) 
                          VALUES (?, 'post_approved', 'Bài đăng đã được duyệt', ?, ?)";
            $content = 'Bài đăng "' . $post['title'] . '" của bạn đã được duyệt và hiển thị công khai.';
            $link = SITE_URL . '/posts/detail.php?id=' . $post_id;
            prepare_execute($conn, $notif_sql, 'iss', [$post['user_id'], $content, $link]);
        }
        
        set_message('success', 'Đã duyệt bài đăng thành công');
    } else {
        set_message('error', 'Có lỗi xảy ra');
    }
}

redirect(SITE_URL . '/admin/posts.php');
?>
