<?php
$page_title = "Quản lý Users - Admin";
require_once '../includes/header.php';

// Kiểm tra quyền admin
if (!is_admin()) {
    set_message('error', 'Bạn không có quyền truy cập trang này');
    redirect(SITE_URL);
}

// Xử lý tìm kiếm và lọc
$search = clean_input($_GET['search'] ?? '');
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if (!empty($role)) {
    $where[] = "role = ?";
    $params[] = $role;
    $types .= 's';
}

if (!empty($status)) {
    $where[] = "status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_clause = implode(' AND ', $where);

// Get users
$sql = "SELECT * FROM users WHERE $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = prepare_execute($conn, $sql, $types, $params);
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Count total
$count_sql = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
if (!empty($params)) {
    $count_types = substr($types, 0, -2); // Remove last 'ii'
    $count_params = array_slice($params, 0, -2); // Remove last 2 params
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
        <span>Quản lý Users</span>
    </div>
    
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="section-header">
                <h1 class="section-title">Quản lý Users</h1>
                <a href="<?php echo SITE_URL; ?>/admin/add-user.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Thêm User
                </a>
            </div>
            
            <!-- Filters -->
            <div class="admin-section">
                <form method="GET" class="filter-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Tìm kiếm username, email, tên..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    
                    <select name="role" class="form-control">
                        <option value="">Tất cả vai trò</option>
                        <option value="user" <?php echo $role === 'user' ? 'selected' : ''; ?>>User</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                    
                    <select name="status" class="form-control">
                        <option value="">Tất cả trạng thái</option>
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="banned" <?php echo $status === 'banned' ? 'selected' : ''; ?>>Banned</option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm kiếm
                    </button>
                    
                    <?php if (!empty($search) || !empty($role) || !empty($status)): ?>
                        <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="admin-section">
                <p class="text-secondary mb-3">Tìm thấy <?php echo number_format($total); ?> users</p>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Avatar</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Họ tên</th>
                                <th>Vai trò</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td>
                                        <?php 
                                        $user_avatar = (!empty($user['avatar']) && $user['avatar'] !== 'default-avatar.png') 
                                            ? UPLOAD_URL . 'avatars/' . $user['avatar'] 
                                            : SITE_URL . '/assets/images/default-avatar.svg';
                                        ?>
                                        <img src="<?php echo $user_avatar; ?>" 
                                             alt="Avatar" 
                                             class="user-avatar-sm"
                                             onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                                    </td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                            <?php echo strtoupper($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $user['status'] === 'active' ? 'success' : 
                                                ($user['status'] === 'banned' ? 'danger' : 'secondary'); 
                                        ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="<?php echo SITE_URL; ?>/admin/edit-user.php?id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="<?php echo SITE_URL; ?>/admin/delete-user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               data-confirm="Bạn có chắc muốn xóa user này?">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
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
