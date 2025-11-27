<?php
$page_title = "Tìm kiếm";
require_once 'includes/header.php';

// Lấy tham số tìm kiếm
$search_query = clean_input($_GET['q'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);
$share_type = $_GET['share_type'] ?? '';
$city = clean_input($_GET['city'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Tạo filters
$filters = [];
if (!empty($search_query)) {
    $filters['search'] = $search_query;
}
if ($category_id > 0) {
    $filters['category_id'] = $category_id;
}
if (!empty($share_type)) {
    $filters['share_type'] = $share_type;
}
if (!empty($city)) {
    $filters['city'] = $city;
}

// Lấy bài đăng
$posts = get_posts($conn, $page, POSTS_PER_PAGE, $filters);
$total_posts = count_posts($conn, $filters);
$total_pages = ceil($total_posts / POSTS_PER_PAGE);

// Lấy tên danh mục nếu có
$category_name = '';
if ($category_id > 0) {
    $category = get_category_by_id($conn, $category_id);
    $category_name = $category ? $category['name'] : '';
}
?>

<style>
.search-header {
    background: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    box-shadow: var(--shadow-sm);
}

.search-title {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

.search-results-count {
    color: var(--text-secondary);
}

.search-filters {
    background: white;
    padding: 1.5rem;
    border-radius: 1rem;
    box-shadow: var(--shadow-md);
    margin-bottom: 2rem;
}

.filter-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 1rem;
}

.filter-tag {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: var(--primary-light);
    color: var(--primary-dark);
    border-radius: var(--radius-full);
    font-size: 0.875rem;
}

.filter-tag button {
    background: none;
    border: none;
    color: inherit;
    cursor: pointer;
    padding: 0;
    font-size: 1rem;
}

.sort-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.view-toggle {
    display: flex;
    gap: 0.5rem;
}

.view-toggle button {
    width: 40px;
    height: 40px;
    border: 1px solid var(--border-color);
    background: white;
    border-radius: 0.5rem;
    cursor: pointer;
    transition: all var(--transition-base);
}

.view-toggle button.active {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

.posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.post-card {
    background: white;
    border-radius: 1rem;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: all var(--transition-base);
    cursor: pointer;
}

.post-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-4px);
}

.post-image {
    position: relative;
    width: 100%;
    height: 200px;
    overflow: hidden;
    background: var(--bg-light);
}

.post-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.post-badge {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
    padding: 0.25rem 0.75rem;
    border-radius: 2rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: white;
}

.badge-free {
    background: var(--success-color);
}

.badge-exchange {
    background: var(--secondary-color);
}

.badge-cheap_sale {
    background: var(--warning-color);
}

.post-content {
    padding: 1rem;
}

.post-title {
    font-size: 1.125rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--text-primary);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.post-description {
    font-size: 0.875rem;
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.post-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.post-meta img {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
}

.post-author {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--text-primary);
}

.post-rating {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.75rem;
    color: var(--warning-color);
}

.post-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 0.75rem;
    border-top: 1px solid var(--border-color);
}

.post-location {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.75rem;
    color: var(--text-secondary);
}

.post-time {
    font-size: 0.75rem;
    color: var(--text-light);
}

.empty-results {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-results i {
    font-size: 4rem;
    color: var(--text-light);
    margin-bottom: 1rem;
}

.empty-results h3 {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

.empty-results p {
    color: var(--text-secondary);
    margin-bottom: 1.5rem;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin: 2rem 0;
}

.pagination a,
.pagination span {
    padding: 0.5rem 1rem;
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    color: var(--text-primary);
    transition: all var(--transition-base);
}

.pagination a:hover {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}

.pagination .active {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}
</style>

<div class="search-header">
    <div class="container">
        <h1 class="search-title">
            <?php if (!empty($search_query)): ?>
                Kết quả tìm kiếm: "<?php echo htmlspecialchars($search_query); ?>"
            <?php elseif (!empty($category_name)): ?>
                <?php echo htmlspecialchars($category_name); ?>
            <?php else: ?>
                Tất cả bài đăng
            <?php endif; ?>
        </h1>
        <p class="search-results-count">
            Tìm thấy <?php echo number_format($total_posts); ?> kết quả
        </p>
    </div>
</div>

<div class="container">
    <!-- Search Filters -->
    <div class="search-filters">
        <form method="GET" action="" class="filter-group">
            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
            
            <select name="share_type" class="form-input">
                <option value="">Tất cả hình thức</option>
                <option value="free" <?php echo $share_type === 'free' ? 'selected' : ''; ?>>Cho tặng miễn phí</option>
                <option value="exchange" <?php echo $share_type === 'exchange' ? 'selected' : ''; ?>>Trao đổi</option>
                <option value="cheap_sale" <?php echo $share_type === 'cheap_sale' ? 'selected' : ''; ?>>Bán giá rẻ</option>
            </select>
            
            <select name="category" class="form-input">
                <option value="">Tất cả danh mục</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select name="city" class="form-input">
                <option value="">Tất cả địa điểm</option>
               <option value="An Giang" <?php echo $city === 'An Giang' ? 'selected' : ''; ?>>An Giang</option>
<option value="Bà Rịa - Vũng Tàu" <?php echo $city === 'Bà Rịa - Vũng Tàu' ? 'selected' : ''; ?>>Bà Rịa - Vũng Tàu</option>
<option value="Bắc Giang" <?php echo $city === 'Bắc Giang' ? 'selected' : ''; ?>>Bắc Giang</option>
<option value="Bắc Kạn" <?php echo $city === 'Bắc Kạn' ? 'selected' : ''; ?>>Bắc Kạn</option>
<option value="Bạc Liêu" <?php echo $city === 'Bạc Liêu' ? 'selected' : ''; ?>>Bạc Liêu</option>
<option value="Bắc Ninh" <?php echo $city === 'Bắc Ninh' ? 'selected' : ''; ?>>Bắc Ninh</option>
<option value="Bến Tre" <?php echo $city === 'Bến Tre' ? 'selected' : ''; ?>>Bến Tre</option>
<option value="Bình Định" <?php echo $city === 'Bình Định' ? 'selected' : ''; ?>>Bình Định</option>
<option value="Bình Dương" <?php echo $city === 'Bình Dương' ? 'selected' : ''; ?>>Bình Dương</option>
<option value="Bình Phước" <?php echo $city === 'Bình Phước' ? 'selected' : ''; ?>>Bình Phước</option>
<option value="Bình Thuận" <?php echo $city === 'Bình Thuận' ? 'selected' : ''; ?>>Bình Thuận</option>
<option value="Cà Mau" <?php echo $city === 'Cà Mau' ? 'selected' : ''; ?>>Cà Mau</option>
<option value="Cần Thơ" <?php echo $city === 'Cần Thơ' ? 'selected' : ''; ?>>Cần Thơ</option>
<option value="Cao Bằng" <?php echo $city === 'Cao Bằng' ? 'selected' : ''; ?>>Cao Bằng</option>
<option value="Đà Nẵng" <?php echo $city === 'Đà Nẵng' ? 'selected' : ''; ?>>Đà Nẵng</option>
<option value="Đắk Lắk" <?php echo $city === 'Đắk Lắk' ? 'selected' : ''; ?>>Đắk Lắk</option>
<option value="Đắk Nông" <?php echo $city === 'Đắk Nông' ? 'selected' : ''; ?>>Đắk Nông</option>
<option value="Điện Biên" <?php echo $city === 'Điện Biên' ? 'selected' : ''; ?>>Điện Biên</option>
<option value="Đồng Nai" <?php echo $city === 'Đồng Nai' ? 'selected' : ''; ?>>Đồng Nai</option>
<option value="Đồng Tháp" <?php echo $city === 'Đồng Tháp' ? 'selected' : ''; ?>>Đồng Tháp</option>
<option value="Gia Lai" <?php echo $city === 'Gia Lai' ? 'selected' : ''; ?>>Gia Lai</option>
<option value="Hà Giang" <?php echo $city === 'Hà Giang' ? 'selected' : ''; ?>>Hà Giang</option>
<option value="Hà Nam" <?php echo $city === 'Hà Nam' ? 'selected' : ''; ?>>Hà Nam</option>
<option value="Hà Nội" <?php echo $city === 'Hà Nội' ? 'selected' : ''; ?>>Hà Nội</option>
<option value="Hà Tĩnh" <?php echo $city === 'Hà Tĩnh' ? 'selected' : ''; ?>>Hà Tĩnh</option>
<option value="Hải Dương" <?php echo $city === 'Hải Dương' ? 'selected' : ''; ?>>Hải Dương</option>
<option value="Hải Phòng" <?php echo $city === 'Hải Phòng' ? 'selected' : ''; ?>>Hải Phòng</option>
<option value="Hậu Giang" <?php echo $city === 'Hậu Giang' ? 'selected' : ''; ?>>Hậu Giang</option>
<option value="Hòa Bình" <?php echo $city === 'Hòa Bình' ? 'selected' : ''; ?>>Hòa Bình</option>
<option value="Hưng Yên" <?php echo $city === 'Hưng Yên' ? 'selected' : ''; ?>>Hưng Yên</option>
<option value="Khánh Hòa" <?php echo $city === 'Khánh Hòa' ? 'selected' : ''; ?>>Khánh Hòa</option>
<option value="Kiên Giang" <?php echo $city === 'Kiên Giang' ? 'selected' : ''; ?>>Kiên Giang</option>
<option value="Kon Tum" <?php echo $city === 'Kon Tum' ? 'selected' : ''; ?>>Kon Tum</option>
<option value="Lai Châu" <?php echo $city === 'Lai Châu' ? 'selected' : ''; ?>>Lai Châu</option>
<option value="Lâm Đồng" <?php echo $city === 'Lâm Đồng' ? 'selected' : ''; ?>>Lâm Đồng</option>
<option value="Lạng Sơn" <?php echo $city === 'Lạng Sơn' ? 'selected' : ''; ?>>Lạng Sơn</option>
<option value="Lào Cai" <?php echo $city === 'Lào Cai' ? 'selected' : ''; ?>>Lào Cai</option>
<option value="Long An" <?php echo $city === 'Long An' ? 'selected' : ''; ?>>Long An</option>
<option value="Nam Định" <?php echo $city === 'Nam Định' ? 'selected' : ''; ?>>Nam Định</option>
<option value="Nghệ An" <?php echo $city === 'Nghệ An' ? 'selected' : ''; ?>>Nghệ An</option>
<option value="Ninh Bình" <?php echo $city === 'Ninh Bình' ? 'selected' : ''; ?>>Ninh Bình</option>
<option value="Ninh Thuận" <?php echo $city === 'Ninh Thuận' ? 'selected' : ''; ?>>Ninh Thuận</option>
<option value="Phú Thọ" <?php echo $city === 'Phú Thọ' ? 'selected' : ''; ?>>Phú Thọ</option>
<option value="Phú Yên" <?php echo $city === 'Phú Yên' ? 'selected' : ''; ?>>Phú Yên</option>
<option value="Quảng Bình" <?php echo $city === 'Quảng Bình' ? 'selected' : ''; ?>>Quảng Bình</option>
<option value="Quảng Nam" <?php echo $city === 'Quảng Nam' ? 'selected' : ''; ?>>Quảng Nam</option>
<option value="Quảng Ngãi" <?php echo $city === 'Quảng Ngãi' ? 'selected' : ''; ?>>Quảng Ngãi</option>
<option value="Quảng Ninh" <?php echo $city === 'Quảng Ninh' ? 'selected' : ''; ?>>Quảng Ninh</option>
<option value="Quảng Trị" <?php echo $city === 'Quảng Trị' ? 'selected' : ''; ?>>Quảng Trị</option>
<option value="Sóc Trăng" <?php echo $city === 'Sóc Trăng' ? 'selected' : ''; ?>>Sóc Trăng</option>
<option value="Sơn La" <?php echo $city === 'Sơn La' ? 'selected' : ''; ?>>Sơn La</option>
<option value="Tây Ninh" <?php echo $city === 'Tây Ninh' ? 'selected' : ''; ?>>Tây Ninh</option>
<option value="Thái Bình" <?php echo $city === 'Thái Bình' ? 'selected' : ''; ?>>Thái Bình</option>
<option value="Thái Nguyên" <?php echo $city === 'Thái Nguyên' ? 'selected' : ''; ?>>Thái Nguyên</option>
<option value="Thanh Hóa" <?php echo $city === 'Thanh Hóa' ? 'selected' : ''; ?>>Thanh Hóa</option>
<option value="Thừa Thiên Huế" <?php echo $city === 'Thừa Thiên Huế' ? 'selected' : ''; ?>>Thừa Thiên Huế</option>
<option value="Tiền Giang" <?php echo $city === 'Tiền Giang' ? 'selected' : ''; ?>>Tiền Giang</option>
<option value="TP Hồ Chí Minh" <?php echo $city === 'TP Hồ Chí Minh' ? 'selected' : ''; ?>>TP Hồ Chí Minh</option>
<option value="Trà Vinh" <?php echo $city === 'Trà Vinh' ? 'selected' : ''; ?>>Trà Vinh</option>
<option value="Tuyên Quang" <?php echo $city === 'Tuyên Quang' ? 'selected' : ''; ?>>Tuyên Quang</option>
<option value="Vĩnh Long" <?php echo $city === 'Vĩnh Long' ? 'selected' : ''; ?>>Vĩnh Long</option>
<option value="Vĩnh Phúc" <?php echo $city === 'Vĩnh Phúc' ? 'selected' : ''; ?>>Vĩnh Phúc</option>
<option value="Yên Bái" <?php echo $city === 'Yên Bái' ? 'selected' : ''; ?>>Yên Bái</option>

            </select>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Lọc
            </button>
        </form>
        
        <!-- Active Filters -->
        <?php if (!empty($filters)): ?>
            <div class="filter-tags">
                <?php if (!empty($search_query)): ?>
                    <span class="filter-tag">
                        Từ khóa: <?php echo htmlspecialchars($search_query); ?>
                        <button onclick="removeFilter('q')"><i class="fas fa-times"></i></button>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($category_name)): ?>
                    <span class="filter-tag">
                        <?php echo htmlspecialchars($category_name); ?>
                        <button onclick="removeFilter('category')"><i class="fas fa-times"></i></button>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($share_type)): ?>
                    <span class="filter-tag">
                        <?php 
                        echo $share_type === 'free' ? 'Miễn phí' : 
                            ($share_type === 'exchange' ? 'Trao đổi' : 'Giá rẻ');
                        ?>
                        <button onclick="removeFilter('share_type')"><i class="fas fa-times"></i></button>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($city)): ?>
                    <span class="filter-tag">
                        <?php echo htmlspecialchars($city); ?>
                        <button onclick="removeFilter('city')"><i class="fas fa-times"></i></button>
                    </span>
                <?php endif; ?>
                
                <a href="<?php echo SITE_URL; ?>/search.php" class="filter-tag" style="background: var(--danger-color); color: white;">
                    <i class="fas fa-redo"></i> Xóa tất cả
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Posts Grid -->
    <?php if (empty($posts)): ?>
        <div class="empty-results">
            <i class="fas fa-search"></i>
            <h3>Không tìm thấy kết quả</h3>
            <p>Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
            <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">
                <i class="fas fa-home"></i> Về trang chủ
            </a>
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
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function removeFilter(param) {
    const url = new URL(window.location.href);
    url.searchParams.delete(param);
    window.location.href = url.toString();
}
</script>

<?php require_once 'includes/footer.php'; ?>
