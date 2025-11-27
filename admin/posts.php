<?php
$page_title = "Quản lý Bài đăng - Admin";
require_once '../includes/header.php';

if (!is_admin()) {
    set_message('error', 'Bạn không có quyền truy cập');
    redirect(SITE_URL);
}

// Filters
$search = clean_input($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$category = (int)($_GET['category'] ?? 0);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $search_term = '%' . $search . '%';
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

if (!empty($status)) {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($category > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}

$where_clause = implode(' AND ', $where);

$sql = "SELECT p.*, u.username, c.name as category_name,
        (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM posts p
        JOIN users u ON p.user_id = u.id
        JOIN categories c ON p.category_id = c.id
        WHERE $where_clause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = prepare_execute($conn, $sql, $types, $params);
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Count
$count_sql = "SELECT COUNT(*) as total FROM posts p WHERE $where_clause";
if (count($params) > 2) {
    $count_types = substr($types, 0, -2);
    $count_params = array_slice($params, 0, -2);
    $count_stmt = prepare_execute($conn, $count_sql, $count_types, $count_params);
    $total = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total = query($conn, $count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total / $limit);
?>

<div class="container">
    <div class="breadcrumb">
        <a href="<?php echo SITE_URL; ?>">Trang chủ</a>
        <span class="breadcrumb-separator">/</span>
        <a href="<?php echo SITE_URL; ?>/admin/">Admin</a>
        <span class="breadcrumb-separator">/</span>
        <span>Quản lý Bài đăng</span>
    </div>
    
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="section-header">
                <h1 class="section-title">Quản lý Bài đăng</h1>
            </div>
            
            <!-- Filters -->
            <div class="admin-section">
                <form method="GET" class="filter-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Tìm kiếm tiêu đề, mô tả..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    
                    <select name="status" class="form-control">
                        <option value="">Tất cả trạng thái</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Chờ duyệt</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Đã duyệt</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Từ chối</option>
                        <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                    </select>
                    
                    <select name="category" class="form-control">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                    
                    <?php if (!empty($search) || !empty($status) || $category > 0): ?>
                        <a href="<?php echo SITE_URL; ?>/admin/posts.php" class="btn btn-outline">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Posts Table -->
            <div class="admin-section">
                <p class="text-secondary mb-3">Tìm thấy <?php echo number_format($total); ?> bài đăng</p>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ảnh</th>
                                <th>Tiêu đề</th>
                                <th>Người đăng</th>
                                <th>Danh mục</th>
                                <th>Trạng thái</th>
                                <th>Ngày đăng</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td>#<?php echo $post['id']; ?></td>
                                    <td>
                                        <?php if ($post['primary_image']): ?>
                                            <img src="<?php echo UPLOAD_URL . $post['primary_image']; ?>" 
                                                 alt="Post" 
                                                 style="width: 60px; height: 60px; border-radius: 0.5rem; object-fit: cover;">
                                        <?php else: ?>
                                            <div style="width: 60px; height: 60px; background: var(--bg-light); border-radius: 0.5rem; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-image text-secondary"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>" target="_blank">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($post['username']); ?></td>
                                    <td><?php echo htmlspecialchars($post['category_name']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $post['status'] === 'approved' ? 'success' : 
                                                ($post['status'] === 'pending' ? 'warning' : 
                                                ($post['status'] === 'rejected' ? 'danger' : 'info')); 
                                        ?>">
                                            <?php 
                                            $status_text = [
                                                'pending' => 'Chờ duyệt',
                                                'approved' => 'Đã duyệt',
                                                'rejected' => 'Từ chối',
                                                'completed' => 'Hoàn thành'
                                            ];
                                            echo $status_text[$post['status']] ?? $post['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></td>
                                    <td>
                                        <?php if ($post['status'] === 'pending'): ?>
                                            <a href="<?php echo SITE_URL; ?>/admin/approve-post.php?id=<?php echo $post['id']; ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/admin/reject-post.php?id=<?php echo $post['id']; ?>" 
                                               class="btn btn-sm btn-danger">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo SITE_URL; ?>/admin/delete-post.php?id=<?php echo $post['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           data-confirm="Bạn có chắc muốn xóa bài đăng này?">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
