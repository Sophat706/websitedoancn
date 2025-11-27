<?php
$page_title = "Hồ sơ cá nhân";
require_once '../includes/header.php';

// Lấy user ID từ URL hoặc session
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : ($_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    set_message('error', 'Người dùng không tồn tại');
    redirect(SITE_URL);
}

// Lấy thông tin user
$user = get_user_by_id($conn, $user_id);

if (!$user) {
    set_message('error', 'Người dùng không tồn tại');
    redirect(SITE_URL);
}

$is_own_profile = is_logged_in() && $_SESSION['user_id'] == $user_id;

// Lấy bài đăng của user
$user_posts_sql = "SELECT p.*, 
    (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM posts p
    WHERE p.user_id = ? AND p.status = 'approved'
    ORDER BY p.created_at DESC
    LIMIT 12";
$posts_stmt = prepare_execute($conn, $user_posts_sql, 'i', [$user_id]);
$user_posts = $posts_stmt ? $posts_stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];

// Thống kê
$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'approved') as total_posts,
    (SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'completed') as completed_posts,
    (SELECT COUNT(*) FROM requests WHERE receiver_id = ? AND status = 'accepted') as received_requests
    FROM users WHERE id = ?";
$stats_stmt = prepare_execute($conn, $stats_sql, 'iiii', [$user_id, $user_id, $user_id, $user_id]);
$stats = $stats_stmt ? $stats_stmt->get_result()->fetch_assoc() : [];

// Đánh giá gần đây
$ratings_sql = "SELECT r.*, u.username, u.avatar 
    FROM ratings r
    JOIN users u ON r.rater_id = u.id
    WHERE r.rated_user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 5";
$ratings_stmt = prepare_execute($conn, $ratings_sql, 'i', [$user_id]);
$ratings = $ratings_stmt ? $ratings_stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];
?>

<style>
.profile-container {
    max-width: 1200px;
    margin: 2rem auto;
}

.profile-header {
    background: white;
    border-radius: 1rem;
    padding: 2rem;
    box-shadow: var(--shadow-lg);
    margin-bottom: 2rem;
}

.profile-top {
    display: flex;
    gap: 2rem;
    align-items: start;
}

.profile-avatar {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--primary-color);
}

.profile-info {
    flex: 1;
}

.profile-name {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.profile-username {
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.profile-rating {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1.25rem;
    color: var(--warning-color);
    margin-bottom: 1rem;
}

.profile-bio {
    color: var(--text-secondary);
    line-height: 1.6;
    margin-bottom: 1rem;
}

.profile-meta {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.profile-meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.profile-actions {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}

.profile-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 1rem;
    box-shadow: var(--shadow-md);
    text-align: center;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--primary-color);
}

.stat-label {
    color: var(--text-secondary);
    margin-top: 0.5rem;
}

.profile-section {
    background: white;
    border-radius: 1rem;
    padding: 2rem;
    box-shadow: var(--shadow-lg);
    margin-bottom: 2rem;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--border-color);
}

.rating-item {
    display: flex;
    gap: 1rem;
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.rating-item:last-child {
    border-bottom: none;
}

.rating-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
}

.rating-content {
    flex: 1;
}

.rating-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.rating-stars {
    color: var(--warning-color);
}

.rating-time {
    font-size: 0.75rem;
    color: var(--text-light);
}

@media (max-width: 768px) {
    .profile-top {
        flex-direction: column;
        text-align: center;
    }
    
    .profile-name {
        font-size: 1.5rem;
    }
    
    .profile-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container profile-container">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-top">
            <?php 
            $avatar_url = (!empty($user['avatar']) && $user['avatar'] !== 'default-avatar.png') 
                ? UPLOAD_URL . 'avatars/' . $user['avatar'] 
                : SITE_URL . '/assets/images/default-avatar.svg';
            ?>
            <img src="<?php echo $avatar_url; ?>" 
                 alt="<?php echo htmlspecialchars($user['username']); ?>" 
                 class="profile-avatar"
                 onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
            
            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h1>
                <p class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></p>
                
                <?php if ($user['rating'] > 0): ?>
                    <div class="profile-rating">
                        <i class="fas fa-star"></i>
                        <span><?php echo number_format($user['rating'], 1); ?></span>
                        <span style="color: var(--text-secondary); font-size: 1rem;">
                            (<?php echo $user['total_ratings']; ?> đánh giá)
                        </span>
                    </div>
                <?php endif; ?>
                
                <?php if ($user['bio']): ?>
                    <p class="profile-bio"><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                <?php endif; ?>
                
                <div class="profile-meta">
                    <?php if ($user['address']): ?>
                        <div class="profile-meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($user['address']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($user['phone'] && $is_own_profile): ?>
                        <div class="profile-meta-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="profile-meta-item">
                        <i class="fas fa-calendar"></i>
                        <span>Tham gia <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
                
                <div class="profile-actions">
                    <?php if ($is_own_profile): ?>
                        <a href="<?php echo SITE_URL; ?>/user/edit-profile.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Chỉnh sửa hồ sơ
                        </a>
                        <a href="<?php echo SITE_URL; ?>/user/my-posts.php" class="btn btn-outline">
                            <i class="fas fa-box"></i> Bài đăng của tôi
                        </a>
                    <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/messages/chat.php?user=<?php echo $user_id; ?>" class="btn btn-primary">
                            <i class="fas fa-comment"></i> Nhắn tin
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="profile-stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total_posts'] ?? 0; ?></div>
            <div class="stat-label">Bài đăng</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['completed_posts'] ?? 0; ?></div>
            <div class="stat-label">Đã chia sẻ</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['received_requests'] ?? 0; ?></div>
            <div class="stat-label">Yêu cầu nhận</div>
        </div>
    </div>
    
    <!-- User Posts -->
    <div class="profile-section">
        <h2 class="section-title">Bài đăng gần đây</h2>
        
        <?php if (empty($user_posts)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>Chưa có bài đăng nào</p>
            </div>
        <?php else: ?>
            <div class="posts-grid">
                <?php foreach ($user_posts as $post): ?>
                    <div class="post-card" onclick="window.location.href='<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>'">
                        <div class="post-image">
                            <?php if ($post['primary_image']): ?>
                                <img src="<?php echo UPLOAD_URL . $post['primary_image']; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                            <?php else: ?>
                                <img src="<?php echo SITE_URL; ?>/assets/images/no-image.png" alt="No image">
                            <?php endif; ?>
                            
                            <span class="post-badge badge-<?php echo $post['share_type']; ?>">
                                <?php 
                                echo $post['share_type'] === 'free' ? 'Miễn phí' : 
                                    ($post['share_type'] === 'exchange' ? 'Trao đổi' : 'Giá rẻ');
                                ?>
                            </span>
                        </div>
                        
                        <div class="post-content">
                            <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <div class="post-footer">
                                <div class="post-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($post['city'] ?? 'Chưa rõ'); ?></span>
                                </div>
                                <div class="post-time"><?php echo time_ago($post['created_at']); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Ratings -->
    <?php if (!empty($ratings)): ?>
        <div class="profile-section">
            <h2 class="section-title">Đánh giá từ cộng đồng</h2>
            
            <?php foreach ($ratings as $rating): ?>
                <div class="rating-item">
                    <img src="<?php echo UPLOAD_URL . 'avatars/' . $rating['avatar']; ?>" 
                         alt="<?php echo htmlspecialchars($rating['username']); ?>" 
                         class="rating-avatar">
                    
                    <div class="rating-content">
                        <div class="rating-header">
                            <div>
                                <strong><?php echo htmlspecialchars($rating['username']); ?></strong>
                                <div class="rating-stars">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i < $rating['rating'] ? '' : ' opacity-25'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <span class="rating-time"><?php echo time_ago($rating['created_at']); ?></span>
                        </div>
                        <?php if ($rating['comment']): ?>
                            <p style="color: var(--text-secondary); margin-top: 0.5rem;">
                                <?php echo htmlspecialchars($rating['comment']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
