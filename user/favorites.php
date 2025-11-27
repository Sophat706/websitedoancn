<?php
$page_title = "Yêu thích";
require_once '../includes/header.php';

if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

// Lấy bài đăng yêu thích
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$sql = "SELECT p.*, u.username, u.avatar, u.rating, f.created_at as favorited_at,
        (SELECT image_path FROM post_images WHERE post_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM favorites f
        JOIN posts p ON f.post_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE f.user_id = ? AND p.status = 'approved'
        ORDER BY f.created_at DESC
        LIMIT ? OFFSET ?";

$stmt = prepare_execute($conn, $sql, 'iii', [$_SESSION['user_id'], $limit, $offset]);
$favorites = $stmt ? $stmt->get_result()->fetch_all(MYSQLI_ASSOC) : [];

// Đếm tổng
$count_sql = "SELECT COUNT(*) as total FROM favorites f 
              JOIN posts p ON f.post_id = p.id 
              WHERE f.user_id = ? AND p.status = 'approved'";
$count_stmt = prepare_execute($conn, $count_sql, 'i', [$_SESSION['user_id']]);
$total = $count_stmt ? $count_stmt->get_result()->fetch_assoc()['total'] : 0;
$total_pages = ceil($total / $limit);
?>

<style>
.favorites-header {
    background: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-sm);
}

.favorite-badge {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    width: 36px;
    height: 36px;
    background: white;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: var(--shadow-md);
    transition: all var(--transition-base);
    color: var(--danger-color);
}

.favorite-badge:hover {
    transform: scale(1.1);
}

.favorited-time {
    font-size: 0.75rem;
    color: var(--text-light);
    margin-top: 0.5rem;
}
</style>

<div class="favorites-header">
    <div class="container">
        <h1><i class="fas fa-heart" style="color: var(--danger-color);"></i> Yêu thích</h1>
        <p style="color: var(--text-secondary);">
            Bạn đã lưu <?php echo number_format($total); ?> bài đăng
        </p>
    </div>
</div>

<div class="container">
    <?php if (empty($favorites)): ?>
        <div class="empty-posts">
            <i class="fas fa-heart-broken"></i>
            <h3>Chưa có bài đăng yêu thích</h3>
            <p>Hãy lưu những bài đăng bạn quan tâm để xem lại sau</p>
            <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">
                <i class="fas fa-search"></i> Khám phá ngay
            </a>
        </div>
    <?php else: ?>
        <div class="posts-grid">
            <?php foreach ($favorites as $post): ?>
                <div class="post-card">
                    <div class="post-image" onclick="window.location.href='<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post['id']; ?>'">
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
                        
                        <button class="favorite-badge active" data-post-id="<?php echo $post['id']; ?>" onclick="event.stopPropagation(); toggleFavorite(this)">
                            <i class="fas fa-heart"></i>
                        </button>
                    </div>
                    
                    <div class="post-content">
                        <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p class="post-description"><?php echo htmlspecialchars($post['description']); ?></p>
                        
                        <div class="post-meta">
                            <img src="<?php echo UPLOAD_URL . 'avatars/' . $post['avatar']; ?>" alt="<?php echo htmlspecialchars($post['username']); ?>">
                            <div>
                                <div class="post-author"><?php echo htmlspecialchars($post['username']); ?></div>
                                <?php if ($post['rating'] > 0): ?>
                                    <div class="post-rating">
                                        <i class="fas fa-star"></i>
                                        <span><?php echo number_format($post['rating'], 1); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="post-footer">
                            <div class="post-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($post['city'] ?? 'Chưa rõ'); ?></span>
                            </div>
                            <div class="favorited-time">
                                <i class="fas fa-heart"></i> <?php echo time_ago($post['favorited_at']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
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

<script>
function toggleFavorite(btn) {
    const postId = btn.dataset.postId;
    
    fetch('<?php echo SITE_URL; ?>/api/toggle-favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ post_id: postId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove card from view
            btn.closest('.post-card').style.opacity = '0';
            setTimeout(() => {
                btn.closest('.post-card').remove();
                
                // Check if no more cards
                if (document.querySelectorAll('.post-card').length === 0) {
                    location.reload();
                }
            }, 300);
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>

<?php require_once '../includes/footer.php'; ?>
