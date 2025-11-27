<?php
$page_title = "Thông báo";
require_once '../includes/header.php';

if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

// Xử lý đánh dấu đã đọc
if (isset($_GET['mark_read']) && $_GET['mark_read'] === 'all') {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    prepare_execute($conn, $sql, 'i', [$_SESSION['user_id']]);
    set_message('success', 'Đã đánh dấu tất cả là đã đọc');
    redirect(SITE_URL . '/user/notifications.php');
}

// Xử lý xóa thông báo
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $notif_id = (int)$_GET['delete'];
    $sql = "DELETE FROM notifications WHERE id = ? AND user_id = ?";
    prepare_execute($conn, $sql, 'ii', [$notif_id, $_SESSION['user_id']]);
    set_message('success', 'Đã xóa thông báo');
    redirect(SITE_URL . '/user/notifications.php');
}

// Lấy thông báo
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$sql = "SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = prepare_execute($conn, $sql, 'iii', [$_SESSION['user_id'], $limit, $offset]);
$notifications = $stmt ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];

// Đếm tổng
$count_sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ?";
$count_stmt = prepare_execute($conn, $count_sql, 'i', [$_SESSION['user_id']]);
$total = $count_stmt ? $count_stmt->get_result()->fetch_assoc()['total'] : 0;
$total_pages = ceil($total / $limit);

// Đếm chưa đọc
$unread_count = count_unread_notifications($conn, $_SESSION['user_id']);
?>

<style>
.notifications-header {
    background: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-sm);
}

.header-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
}

.notification-list {
    background: white;
    border-radius: 1rem;
    box-shadow: var(--shadow-lg);
    overflow: hidden;
}

.notification-item {
    display: flex;
    gap: 1rem;
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    transition: background var(--transition-base);
    position: relative;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-item:hover {
    background: var(--bg-light);
}

.notification-item.unread {
    background: #f0f9ff;
}

.notification-item.unread::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--primary-color);
}

.notif-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.25rem;
}

.notif-icon.message {
    background: #dbeafe;
    color: var(--secondary-color);
}

.notif-icon.request {
    background: #fef3c7;
    color: var(--warning-color);
}

.notif-icon.rating {
    background: #fef2f2;
    color: var(--danger-color);
}

.notif-icon.post {
    background: #d1fae5;
    color: var(--success-color);
}

.notif-icon.system {
    background: #e0e7ff;
    color: #4f46e5;
}

.notif-content {
    flex: 1;
}

.notif-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.notif-text {
    color: var(--text-secondary);
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}

.notif-time {
    font-size: 0.75rem;
    color: var(--text-light);
}

.notif-actions {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.notif-actions button {
    background: none;
    border: none;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.25rem;
    transition: all var(--transition-base);
}

.notif-actions button:hover {
    background: var(--bg-light);
    color: var(--danger-color);
}
</style>

<div class="notifications-header">
    <div class="container">
        <h1><i class="fas fa-bell"></i> Thông báo</h1>
        <p style="color: var(--text-secondary);">
            Bạn có <?php echo $unread_count; ?> thông báo chưa đọc
        </p>
        
        <div class="header-actions">
            <?php if ($unread_count > 0): ?>
                <a href="?mark_read=all" class="btn btn-primary btn-sm">
                    <i class="fas fa-check-double"></i> Đánh dấu tất cả đã đọc
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container">
    <?php if (empty($notifications)): ?>
        <div class="empty-posts">
            <i class="fas fa-bell-slash"></i>
            <h3>Chưa có thông báo nào</h3>
            <p>Bạn sẽ nhận được thông báo khi có hoạt động mới</p>
        </div>
    <?php else: ?>
        <div class="notification-list">
            <?php foreach ($notifications as $notif): ?>
                <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                    <div class="notif-icon <?php echo $notif['type']; ?>">
                        <i class="fas fa-<?php 
                            echo $notif['type'] === 'message' ? 'envelope' : 
                                ($notif['type'] === 'request' ? 'hand-holding-heart' : 
                                ($notif['type'] === 'rating' ? 'star' : 
                                ($notif['type'] === 'post' ? 'box' : 'bell'))); 
                        ?>"></i>
                    </div>
                    
                    <div class="notif-content">
                        <div class="notif-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                        <div class="notif-text"><?php echo htmlspecialchars($notif['content']); ?></div>
                        <div class="notif-time">
                            <i class="fas fa-clock"></i> <?php echo time_ago($notif['created_at']); ?>
                        </div>
                    </div>
                    
                    <div class="notif-actions">
                        <?php if ($notif['link']): ?>
                            <a href="<?php echo $notif['link']; ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        <?php endif; ?>
                        <a href="?delete=<?php echo $notif['id']; ?>" 
                           class="btn btn-sm" 
                           onclick="return confirm('Xóa thông báo này?')"
                           title="Xóa">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination" style="margin-top: 2rem;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
