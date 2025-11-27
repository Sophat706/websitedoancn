<?php
$page_title = "Dashboard Admin";
require_once '../includes/header.php';

// Kiểm tra quyền admin
if (!is_admin()) {
    set_message('error', 'Bạn không có quyền truy cập trang này');
    redirect(SITE_URL);
}

// Thống kê tổng quan
$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_users,
    (SELECT COUNT(*) FROM posts) as total_posts,
    (SELECT COUNT(*) FROM posts WHERE status = 'pending') as pending_posts,
    (SELECT COUNT(*) FROM posts WHERE status = 'approved') as approved_posts,
    (SELECT COUNT(*) FROM posts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_posts,
    (SELECT COUNT(*) FROM messages) as total_messages,
    (SELECT COUNT(*) FROM reports) as total_reports";

$stats_result = query($conn, $stats_sql);
$stats = $stats_result->fetch_assoc();

// Bài đăng chờ duyệt
$pending_posts_sql = "SELECT p.*, u.username, c.name as category_name 
                      FROM posts p 
                      JOIN users u ON p.user_id = u.id 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE p.status = 'pending' 
                      ORDER BY p.created_at DESC 
                      LIMIT 10";
$pending_posts = query($conn, $pending_posts_sql)->fetch_all(MYSQLI_ASSOC);

// Báo cáo mới
$reports_sql = "SELECT r.*, u.username as reporter_name, p.title as post_title 
                FROM reports r 
                JOIN users u ON r.reporter_id = u.id 
                LEFT JOIN posts p ON r.post_id = p.id 
                WHERE r.status = 'pending' 
                ORDER BY r.created_at DESC 
                LIMIT 10";
$reports = query($conn, $reports_sql)->fetch_all(MYSQLI_ASSOC);
?>

<style>
.admin-layout {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 2rem;
    min-height: calc(100vh - 200px);
}

.admin-sidebar {
    background: white;
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: var(--shadow-md);
    height: fit-content;
    position: sticky;
    top: 80px;
}

.admin-menu {
    list-style: none;
}

.admin-menu li {
    margin-bottom: 0.5rem;
}

.admin-menu a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--text-secondary);
    border-radius: 0.5rem;
    transition: all var(--transition-base);
}

.admin-menu a:hover,
.admin-menu a.active {
    background: var(--primary-light);
    color: var(--primary-color);
}

.admin-menu i {
    width: 20px;
}

.admin-content {
    flex: 1;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 1rem;
    box-shadow: var(--shadow-md);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-icon.primary {
    background: var(--primary-light);
    color: var(--primary-color);
}

.stat-icon.success {
    background: #d1fae5;
    color: var(--success-color);
}

.stat-icon.warning {
    background: #fef3c7;
    color: var(--warning-color);
}

.stat-icon.danger {
    background: #fee2e2;
    color: var(--danger-color);
}

.stat-info h3 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
}

.stat-info p {
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.admin-section {
    background: white;
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: var(--shadow-md);
    margin-bottom: 2rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--border-color);
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
}

@media (max-width: 768px) {
    .admin-layout {
        grid-template-columns: 1fr;
    }
    
    .admin-sidebar {
        position: static;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container">
    <div class="breadcrumb">
        <a href="<?php echo SITE_URL; ?>">Trang chủ</a>
        <span class="breadcrumb-separator">/</span>
        <span>Admin Dashboard</span>
    </div>
    
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary-color);">
                <i class="fas fa-shield-alt"></i> Admin Panel
            </h3>
            <ul class="admin-menu">
                <li><a href="<?php echo SITE_URL; ?>/admin/" class="active">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/users.php">
                    <i class="fas fa-users"></i> Quản lý Users
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/posts.php">
                    <i class="fas fa-newspaper"></i> Quản lý Bài đăng
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/categories.php">
                    <i class="fas fa-folder"></i> Danh mục
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php">
                    <i class="fas fa-flag"></i> Báo cáo vi phạm
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php">
                    <i class="fas fa-cog"></i> Cài đặt
                </a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-content">
            <h1 style="margin-bottom: 2rem;">Dashboard</h1>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_users']); ?></h3>
                        <p>Tổng Users</p>
                        <small class="text-success">+<?php echo $stats['new_users']; ?> trong 30 ngày</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_posts']); ?></h3>
                        <p>Tổng Bài đăng</p>
                        <small class="text-success">+<?php echo $stats['new_posts']; ?> trong 7 ngày</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['pending_posts']); ?></h3>
                        <p>Chờ duyệt</p>
                        <small class="text-secondary"><?php echo $stats['approved_posts']; ?> đã duyệt</small>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_reports']); ?></h3>
                        <p>Báo cáo</p>
                        <small class="text-danger">Cần xử lý</small>
                    </div>
                </div>
            </div>
            
            <!-- Pending Posts -->
            <div class="admin-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-clock"></i> Bài đăng chờ duyệt
                    </h2>
                    <a href="<?php echo SITE_URL; ?>/admin/posts.php?status=pending" class="btn btn-sm btn-primary">
                        Xem tất cả
                    </a>
                </div>
                
                <?php if (empty($pending_posts)): ?>
                    <p class="text-center text-secondary">Không có bài đăng nào chờ duyệt</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tiêu đề</th>
                                    <th>Người đăng</th>
                                    <th>Danh mục</th>
                                    <th>Ngày đăng</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_posts as $post): ?>
                                    <tr>
                                        <td>#<?php echo $post['id']; ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>" target="_blank">
                                                <?php echo htmlspecialchars($post['title']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($post['username']); ?></td>
                                        <td><?php echo htmlspecialchars($post['category_name']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/admin/approve-post.php?id=<?php echo $post['id']; ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Duyệt
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/admin/reject-post.php?id=<?php echo $post['id']; ?>" 
                                               class="btn btn-sm btn-danger">
                                                <i class="fas fa-times"></i> Từ chối
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Reports -->
            <div class="admin-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-flag"></i> Báo cáo vi phạm mới
                    </h2>
                    <a href="<?php echo SITE_URL; ?>/admin/reports.php" class="btn btn-sm btn-primary">
                        Xem tất cả
                    </a>
                </div>
                
                <?php if (empty($reports)): ?>
                    <p class="text-center text-secondary">Không có báo cáo nào</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Người báo cáo</th>
                                    <th>Bài đăng</th>
                                    <th>Lý do</th>
                                    <th>Ngày báo cáo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td>#<?php echo $report['id']; ?></td>
                                        <td><?php echo htmlspecialchars($report['reporter_name']); ?></td>
                                        <td>
                                            <?php if ($report['post_title']): ?>
                                                <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $report['post_id']; ?>" target="_blank">
                                                    <?php echo htmlspecialchars($report['post_title']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Đã xóa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($report['reason']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/admin/handle-report.php?id=<?php echo $report['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> Xử lý
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
