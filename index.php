<?php
$page_title = "Trang chủ";
require_once 'includes/header.php';
?>

            <?php
                $cities = [
                    'An Giang','Bà Rịa - Vũng Tàu','Bắc Giang','Bắc Kạn','Bạc Liêu','Bắc Ninh','Bến Tre',
                    'Bình Định','Bình Dương','Bình Phước','Bình Thuận','Cà Mau','Cần Thơ','Cao Bằng',
                    'Đà Nẵng','Đắk Lắk','Đắk Nông','Điện Biên','Đồng Nai','Đồng Tháp','Gia Lai','Hà Giang',
                    'Hà Nam','Hà Nội','Hà Tĩnh','Hải Dương','Hải Phòng','Hậu Giang','Hòa Bình','Hưng Yên',
                    'Khánh Hòa','Kiên Giang','Kon Tum','Lai Châu','Lâm Đồng','Lạng Sơn','Lào Cai','Long An',
                    'Nam Định','Nghệ An','Ninh Bình','Ninh Thuận','Phú Thọ','Phú Yên','Quảng Bình','Quảng Nam',
                    'Quảng Ngãi','Quảng Ninh','Quảng Trị','Sóc Trăng','Sơn La','Tây Ninh','Thái Bình','Thái Nguyên',
                    'Thanh Hóa','Thừa Thiên Huế','Tiền Giang','TP Hồ Chí Minh','Trà Vinh','Tuyên Quang','Vĩnh Long',
                    'Vĩnh Phúc','Yên Bái'
                ];
                $selectedCity = $_GET['city'] ?? '';
            ?>
            <select name="city" id="city" size="1">
                <option value="">Tất cả địa điểm</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?php echo htmlspecialchars($c); ?>" <?php echo ($selectedCity === $c) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c); ?></option>
                <?php endforeach; ?>
            </select>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Lọc
            </button>
        </form>
    </div>
    
    <!-- Posts Grid -->
    <?php if (empty($posts)): ?>
        <div class="empty-posts">
            <i class="fas fa-box-open"></i>
            <h3>Chưa có bài đăng nào</h3>
            <p>Hãy là người đầu tiên chia sẻ đồ dùng của bạn!</p>
            <?php if (is_logged_in()): ?>
                <a href="<?php echo SITE_URL; ?>/posts/create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Đăng bài ngay
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="posts-grid">
            <?php foreach ($posts as $post): ?>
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
                        
                        <?php if (is_logged_in()): ?>
                            <button class="favorite-btn" data-post-id="<?php echo $post['id']; ?>" onclick="event.stopPropagation()">
                                <i class="far fa-heart"></i>
                            </button>
                        <?php endif; ?>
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
                            <div class="post-time"><?php echo time_ago($post['created_at']); ?></div>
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

<?php require_once 'includes/footer.php'; ?>
