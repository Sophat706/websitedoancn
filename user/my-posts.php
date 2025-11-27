<?php
$page_title = "Bài đăng của tôi";
require_once '../includes/header.php';

if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

// Lấy filter
$status_filter = $_GET['status'] ?? 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$where = ["user_id = ?"];
$params = [$_SESSION['user_id']];
$types = 'i';

if ($status_filter !== 'all') {
    $where[] = "status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = implode(' AND ', $where);

// Lấy bài đăng
$sql = "SELECT p.*, 
        (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
        (SELECT COUNT(*) FROM requests WHERE post_id = p.id) as request_count
        FROM posts p
        WHERE $where_clause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = prepare_execute($conn, $sql, $types, $params);
$posts = $stmt ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];

// Đếm tổng
$count_sql = "SELECT COUNT(*) as total FROM posts WHERE $where_clause";
$count_stmt = prepare_execute($conn, $count_sql, substr($types, 0, -2), array_slice($params, 0, -2));
$total = $count_stmt ? $count_stmt->get_result()->fetch_assoc()['total'] : 0;
$total_pages = ceil($total / $limit);

// Thống kê
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM posts WHERE user_id = ?";
$stats_stmt = prepare_execute($conn, $stats_sql, 'i', [$_SESSION['user_id']]);
$stats = $stats_stmt ? $stats_stmt->get_result()->fetch_assoc() : [];
?>

<style>
.my-posts-header {
    background: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-sm);
}

.filter-tabs {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-top: 1rem;
}

.filter-tab {
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-full);
    background: var(--bg-light);
    color: var(--text-secondary);
    font-weight: 500;
    transition: all var(--transition-base);
}

.filter-tab:hover {
    background: var(--primary-light);
    color: var(--primary-dark);
}

.filter-tab.active {
    background: var(--primary-color);
    color: white;
}

.post-actions {
    display: flex;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.post-actions .btn {
    flex: 1;
    font-size: 0.875rem;
    padding: 0.5rem;
}

.post-status {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-full);
    font-size: 0.75rem;
    font-weight: 600;
    color: white;
}

.status-pending {
    background: var(--warning-color);
}

.status-approved {
    background: var(--success-color);
}

.status-completed {
    background: var(--secondary-color);
}

.status-hidden {
    background: var(--text-secondary);
}

.request-badge {
    position: absolute;
    bottom: 0.75rem;
    right: 0.75rem;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-full);
    font-size: 0.75rem;
    font-weight: 600;
}
</style>

<div class="my-posts-header">
    <div class="container">
        <h1>Bài đăng của tôi</h1>
        <p style="color: var(--text-secondary);">Quản lý tất cả bài đăng của bạn</p>
        
        <div class="filter-tabs">
            <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                Tất cả (<?php echo $stats['total'] ?? 0; ?>)
            </a>
            <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                Chờ duyệt (<?php echo $stats['pending'] ?? 0; ?>)
            </a>
            <a href="?status=approved" class="filter-tab <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">
                Đang hiển thị (<?php echo $stats['approved'] ?? 0; ?>)
            </a>
            <a href="?status=completed" class="filter-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
                Đã hoàn thành (<?php echo $stats['completed'] ?? 0; ?>)
            </a>
        </div>
    </div>
</div>

<div class="container">
    <?php if (empty($posts)): ?>
        <div class="empty-posts">
            <i class="fas fa-box-open"></i>
            <h3>Chưa có bài đăng nào</h3>
            <p>Hãy chia sẻ đồ dùng của bạn với cộng đồng!</p>
            <a href="<?php echo SITE_URL; ?>/posts/create.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Đăng bài ngay
            </a>
        </div>
    <?php else: ?>
        <div class="posts-grid">
            <?php foreach ($posts as $post): ?>
                <div class="post-card">
                    <div class="post-image" onclick="window.location.href='<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>'">
                        <?php if ($post['primary_image']): ?>
                            <img src="<?php echo UPLOAD_URL . $post['primary_image']; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                        <?php else: ?>
                            <img src="<?php echo SITE_URL; ?>/assets/images/no-image.png" alt="No image">
                        <?php endif; ?>
                        
                        <span class="post-status status-<?php echo $post['status']; ?>">
                            <?php 
                            $status_labels = [
                                'pending' => 'Chờ duyệt',
                                'approved' => 'Đang hiển thị',
                                'completed' => 'Đã hoàn thành',
                                'hidden' => 'Đã ẩn'
                            ];
                            echo $status_labels[$post['status']] ?? $post['status'];
                            ?>
                        </span>
                        
                        <?php if ($post['request_count'] > 0): ?>
                            <span class="request-badge">
                                <i class="fas fa-hand-holding-heart"></i> <?php echo $post['request_count']; ?> yêu cầu
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="post-content">
                        <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <div class="post-footer">
                            <div class="post-location">
                                <i class="fas fa-eye"></i>
                                <span><?php echo number_format($post['views']); ?> lượt xem</span>
                            </div>
                            <div class="post-time"><?php echo time_ago($post['created_at']); ?></div>
                        </div>
                        
                        <div class="post-actions">
                            <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-eye"></i> Xem
                            </a>
                            <a href="<?php echo SITE_URL; ?>/posts/edit.php?id=<?php echo $post['id']; ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit"></i> Sửa
                            </a>
                            <a href="<?php echo SITE_URL; ?>/posts/delete.php?id=<?php echo $post['id']; ?>" 
                               class="btn btn-danger btn-sm" data-confirm="Bạn có chắc chắn muốn xóa?">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page - 1; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $page + 1; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
