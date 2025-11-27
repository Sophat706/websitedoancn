<?php
$page_title = "Lịch sử giao dịch";
require_once '../includes/header.php';

if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

$tab = $_GET['tab'] ?? 'received'; // received or sent

// Xử lý actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = (int)($_POST['request_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    
    if ($request_id > 0 && in_array($action, ['accept', 'reject', 'complete'])) {
        // Kiểm tra quyền
        $check_sql = "SELECT * FROM requests WHERE id = ? AND receiver_id = ?";
        $check_stmt = prepare_execute($conn, $check_sql, 'ii', [$request_id, $_SESSION['user_id']]);
        
        if ($check_stmt && $check_stmt->get_result()->num_rows > 0) {
            if ($action === 'accept') {
                $update_sql = "UPDATE requests SET status = 'accepted' WHERE id = ?";
                prepare_execute($conn, $update_sql, 'i', [$request_id]);
                set_message('success', 'Đã chấp nhận yêu cầu');
            } elseif ($action === 'reject') {
                $update_sql = "UPDATE requests SET status = 'rejected' WHERE id = ?";
                prepare_execute($conn, $update_sql, 'i', [$request_id]);
                set_message('success', 'Đã từ chối yêu cầu');
            } elseif ($action === 'complete') {
                $update_sql = "UPDATE requests SET status = 'completed' WHERE id = ?";
                prepare_execute($conn, $update_sql, 'i', [$request_id]);
                
                // Cập nhật post status
                $req_data = $check_stmt->get_result()->fetch_assoc();
                $post_sql = "UPDATE posts SET status = 'completed', completed_at = NOW() WHERE id = ?";
                prepare_execute($conn, $post_sql, 'i', [$req_data['post_id']]);
                
                set_message('success', 'Đã đánh dấu hoàn thành');
            }
        }
    }
}

// Lấy yêu cầu nhận được
if ($tab === 'received') {
    $sql = "SELECT r.*, p.title, p.slug, u.username, u.avatar,
            (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM requests r
            JOIN posts p ON r.post_id = p.id
            JOIN users u ON r.sender_id = u.id
            WHERE r.receiver_id = ?
            ORDER BY r.created_at DESC";
    $stmt = prepare_execute($conn, $sql, 'i', [$_SESSION['user_id']]);
} else {
    // Lấy yêu cầu đã gửi
    $sql = "SELECT r.*, p.title, p.slug, u.username, u.avatar,
            (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM requests r
            JOIN posts p ON r.post_id = p.id
            JOIN users u ON r.receiver_id = u.id
            WHERE r.sender_id = ?
            ORDER BY r.created_at DESC";
    $stmt = prepare_execute($conn, $sql, 'i', [$_SESSION['user_id']]);
}

$requests = $stmt ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];

// Thống kê
$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM requests WHERE receiver_id = ?) as received_total,
    (SELECT COUNT(*) FROM requests WHERE receiver_id = ? AND status = 'pending') as received_pending,
    (SELECT COUNT(*) FROM requests WHERE sender_id = ?) as sent_total,
    (SELECT COUNT(*) FROM requests WHERE sender_id = ? AND status = 'pending') as sent_pending";
$stats_stmt = prepare_execute($conn, $stats_sql, 'iiii', [
    $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']
]);
$stats = $stats_stmt ? $stats_stmt->get_result()->fetch_assoc() : [];
?>

<style>
.transactions-header {
    background: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-sm);
}

.tab-nav {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
}

.tab-btn {
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-full);
    background: var(--bg-light);
    color: var(--text-secondary);
    font-weight: 500;
    transition: all var(--transition-base);
}

.tab-btn:hover {
    background: var(--primary-light);
    color: var(--primary-dark);
}

.tab-btn.active {
    background: var(--primary-color);
    color: white;
}

.request-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.request-card {
    background: white;
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: var(--shadow-md);
    display: flex;
    gap: 1.5rem;
}

.request-image {
    width: 120px;
    height: 120px;
    border-radius: 0.75rem;
    overflow: hidden;
    flex-shrink: 0;
}

.request-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.request-content {
    flex: 1;
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 0.75rem;
}

.request-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.request-status {
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-full);
    font-size: 0.75rem;
    font-weight: 600;
    white-space: nowrap;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-accepted {
    background: #d1fae5;
    color: #065f46;
}

.status-rejected {
    background: #fee2e2;
    color: #991b1b;
}

.status-completed {
    background: #dbeafe;
    color: #1e40af;
}

.request-user {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}

.request-user img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.request-message {
    background: var(--bg-light);
    padding: 1rem;
    border-radius: 0.5rem;
    margin-bottom: 0.75rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.request-meta {
    display: flex;
    gap: 1.5rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
}

.request-actions {
    display: flex;
    gap: 0.5rem;
}

.request-actions .btn {
    font-size: 0.875rem;
}

@media (max-width: 768px) {
    .request-card {
        flex-direction: column;
    }
    
    .request-image {
        width: 100%;
        height: 200px;
    }
}
</style>

<div class="transactions-header">
    <div class="container">
        <h1>Lịch sử giao dịch</h1>
        <p style="color: var(--text-secondary);">Quản lý yêu cầu nhận và gửi đồ</p>
        
        <div class="tab-nav">
            <a href="?tab=received" class="tab-btn <?php echo $tab === 'received' ? 'active' : ''; ?>">
                <i class="fas fa-inbox"></i> Nhận được (<?php echo $stats['received_total'] ?? 0; ?>)
                <?php if (($stats['received_pending'] ?? 0) > 0): ?>
                    <span style="background: var(--danger-color); color: white; padding: 0.125rem 0.5rem; border-radius: 1rem; margin-left: 0.5rem;">
                        <?php echo $stats['received_pending']; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="?tab=sent" class="tab-btn <?php echo $tab === 'sent' ? 'active' : ''; ?>">
                <i class="fas fa-paper-plane"></i> Đã gửi (<?php echo $stats['sent_total'] ?? 0; ?>)
            </a>
        </div>
    </div>
</div>

<div class="container">
    <?php if (empty($requests)): ?>
        <div class="empty-posts">
            <i class="fas fa-exchange-alt"></i>
            <h3>Chưa có giao dịch nào</h3>
            <p><?php echo $tab === 'received' ? 'Chưa có ai gửi yêu cầu cho bạn' : 'Bạn chưa gửi yêu cầu nào'; ?></p>
            <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">
                <i class="fas fa-search"></i> Tìm đồ dùng
            </a>
        </div>
    <?php else: ?>
        <div class="request-list">
            <?php foreach ($requests as $req): ?>
                <div class="request-card">
                    <div class="request-image">
                        <?php if ($req['primary_image']): ?>
                            <img src="<?php echo UPLOAD_URL . $req['primary_image']; ?>" alt="<?php echo htmlspecialchars($req['title']); ?>">
                        <?php else: ?>
                            <img src="<?php echo SITE_URL; ?>/assets/images/no-image.png" alt="No image">
                        <?php endif; ?>
                    </div>
                    
                    <div class="request-content">
                        <div class="request-header">
                            <div>
                                <h3 class="request-title">
                                    <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $req['post_id']; ?>">
                                        <?php echo htmlspecialchars($req['title']); ?>
                                    </a>
                                </h3>
                                <div class="request-user">
                                    <img src="<?php echo UPLOAD_URL . 'avatars/' . $req['avatar']; ?>" alt="<?php echo htmlspecialchars($req['username']); ?>">
                                    <div>
                                        <strong><?php echo htmlspecialchars($req['username']); ?></strong>
                                        <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                            <?php echo $tab === 'received' ? 'Người gửi yêu cầu' : 'Người nhận'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <span class="request-status status-<?php echo $req['status']; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'Chờ xử lý',
                                    'accepted' => 'Đã chấp nhận',
                                    'rejected' => 'Đã từ chối',
                                    'completed' => 'Hoàn thành',
                                    'cancelled' => 'Đã hủy'
                                ];
                                echo $status_labels[$req['status']] ?? $req['status'];
                                ?>
                            </span>
                        </div>
                        
                        <?php if ($req['message']): ?>
                            <div class="request-message">
                                <i class="fas fa-comment"></i> <?php echo htmlspecialchars($req['message']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="request-meta">
                            <span><i class="fas fa-clock"></i> <?php echo time_ago($req['created_at']); ?></span>
                            <?php if ($req['updated_at'] != $req['created_at']): ?>
                                <span><i class="fas fa-sync"></i> Cập nhật <?php echo time_ago($req['updated_at']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($tab === 'received' && $req['status'] === 'pending'): ?>
                            <div class="request-actions">
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-check"></i> Chấp nhận
                                    </button>
                                </form>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-times"></i> Từ chối
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($tab === 'received' && $req['status'] === 'accepted'): ?>
                            <div class="request-actions">
                                <a href="<?php echo SITE_URL; ?>/messages/chat.php?user=<?php echo $req['sender_id']; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-comment"></i> Nhắn tin
                                </a>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-check-circle"></i> Đánh dấu hoàn thành
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($tab === 'sent'): ?>
                            <div class="request-actions">
                                <?php if ($req['status'] === 'accepted'): ?>
                                    <a href="<?php echo SITE_URL; ?>/messages/chat.php?user=<?php echo $req['receiver_id']; ?>" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-comment"></i> Nhắn tin
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $req['post_id']; ?>" class="btn btn-outline btn-sm">
                                    <i class="fas fa-eye"></i> Xem bài đăng
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
