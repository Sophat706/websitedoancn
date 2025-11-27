<?php
$page_title = "Chỉnh sửa bài đăng";
require_once '../includes/header.php';

// Kiểm tra đăng nhập
if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập');
    redirect(SITE_URL . '/auth/login.php');
}

$post_id = (int)($_GET['id'] ?? 0);

if ($post_id <= 0) {
    set_message('error', 'Bài đăng không tồn tại');
    redirect(SITE_URL);
}

// Lấy thông tin bài đăng
$post = get_post_detail($conn, $post_id);

if (!$post) {
    set_message('error', 'Bài đăng không tồn tại');
    redirect(SITE_URL);
}

// Kiểm tra quyền sở hữu
if ($post['user_id'] != $_SESSION['user_id'] && !is_admin()) {
    set_message('error', 'Bạn không có quyền chỉnh sửa bài đăng này');
    redirect(SITE_URL);
}

// Lấy hình ảnh hiện tại
$current_images = get_post_images($conn, $post_id);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean_input($_POST['title'] ?? '');
    $description = clean_input($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $condition_status = $_POST['condition_status'] ?? 'good';
    $share_type = $_POST['share_type'] ?? 'free';
    $price = $share_type === 'cheap_sale' ? (float)($_POST['price'] ?? 0) : 0;
    $location = clean_input($_POST['location'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $district = clean_input($_POST['district'] ?? '');
    
    // Validation
    if (empty($title)) {
        $errors[] = "Tiêu đề không được để trống";
    }
    
    if (empty($description)) {
        $errors[] = "Mô tả không được để trống";
    }
    
    if ($category_id <= 0) {
        $errors[] = "Vui lòng chọn danh mục";
    }
    
    if (empty($city)) {
        $errors[] = "Vui lòng chọn thành phố";
    }
    
    // Xử lý xóa ảnh cũ
    if (isset($_POST['delete_images']) && is_array($_POST['delete_images'])) {
        foreach ($_POST['delete_images'] as $image_id) {
            $img_sql = "SELECT image_path FROM post_images WHERE id = ? AND post_id = ?";
            $img_stmt = prepare_execute($conn, $img_sql, 'ii', [$image_id, $post_id]);
            if ($img_stmt) {
                $img_result = $img_stmt->get_result();
                if ($img_row = $img_result->fetch_assoc()) {
                    delete_file($img_row['image_path']);
                    $del_sql = "DELETE FROM post_images WHERE id = ?";
                    prepare_execute($conn, $del_sql, 'i', [$image_id]);
                }
            }
        }
    }
    
    // Upload ảnh mới
    if (isset($_FILES['new_images']) && !empty($_FILES['new_images']['name'][0])) {
        $total_current = count(get_post_images($conn, $post_id));
        $total_new = count($_FILES['new_images']['name']);
        
        if ($total_current + $total_new > MAX_IMAGES_PER_POST) {
            $errors[] = "Tổng số ảnh không được vượt quá " . MAX_IMAGES_PER_POST;
        } else {
            for ($i = 0; $i < $total_new; $i++) {
                if ($_FILES['new_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['new_images']['name'][$i],
                        'type' => $_FILES['new_images']['type'][$i],
                        'tmp_name' => $_FILES['new_images']['tmp_name'][$i],
                        'error' => $_FILES['new_images']['error'][$i],
                        'size' => $_FILES['new_images']['size'][$i]
                    ];
                    
                    $upload_result = upload_image($file, 'posts');
                    
                    if ($upload_result['success']) {
                        $img_sql = "INSERT INTO post_images (post_id, image_path, display_order) VALUES (?, ?, ?)";
                        prepare_execute($conn, $img_sql, 'isi', [$post_id, $upload_result['path'], $total_current + $i]);
                    } else {
                        $errors[] = "Lỗi upload ảnh: " . $upload_result['message'];
                    }
                }
            }
        }
    }
    
    // Nếu không có lỗi, cập nhật bài đăng
    if (empty($errors)) {
        $sql = "UPDATE posts SET 
                title = ?, description = ?, category_id = ?, condition_status = ?,
                share_type = ?, price = ?, location = ?, city = ?, district = ?,
                updated_at = NOW()
                WHERE id = ?";
        
        $stmt = prepare_execute($conn, $sql, 'ssissdsssi', [
            $title, $description, $category_id, $condition_status,
            $share_type, $price, $location, $city, $district, $post_id
        ]);
        
        if ($stmt) {
            set_message('success', 'Cập nhật bài đăng thành công!');
            redirect(SITE_URL . '/posts/detail.php?id=' . $post_id);
        } else {
            $errors[] = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<div class="container create-post-container">
    <div class="create-post-card">
        <div class="auth-header">
            <h1>Chỉnh sửa bài đăng</h1>
            <p>Cập nhật thông tin bài đăng của bạn</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-list">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">
                    Tiêu đề <span class="required">*</span>
                </label>
                <input type="text" name="title" class="form-input" 
                       value="<?php echo htmlspecialchars($post['title']); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Mô tả chi tiết <span class="required">*</span>
                </label>
                <textarea name="description" class="form-input" required><?php echo htmlspecialchars($post['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Danh mục <span class="required">*</span>
                    </label>
                    <select name="category_id" class="form-input" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $post['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['icon'] . ' ' . htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Tình trạng <span class="required">*</span>
                    </label>
                    <select name="condition_status" class="form-input" required>
                        <option value="new" <?php echo $post['condition_status'] == 'new' ? 'selected' : ''; ?>>Mới 100%</option>
                        <option value="like_new" <?php echo $post['condition_status'] == 'like_new' ? 'selected' : ''; ?>>Như mới</option>
                        <option value="good" <?php echo $post['condition_status'] == 'good' ? 'selected' : ''; ?>>Tốt</option>
                        <option value="fair" <?php echo $post['condition_status'] == 'fair' ? 'selected' : ''; ?>>Khá</option>
                        <option value="poor" <?php echo $post['condition_status'] == 'poor' ? 'selected' : ''; ?>>Cũ</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Hình thức <span class="required">*</span>
                    </label>
                    <select name="share_type" class="form-input" id="shareType" required>
                        <option value="free" <?php echo $post['share_type'] == 'free' ? 'selected' : ''; ?>>Cho tặng miễn phí</option>
                        <option value="exchange" <?php echo $post['share_type'] == 'exchange' ? 'selected' : ''; ?>>Trao đổi</option>
                        <option value="cheap_sale" <?php echo $post['share_type'] == 'cheap_sale' ? 'selected' : ''; ?>>Bán giá rẻ</option>
                    </select>
                </div>
                
                <div class="form-group" id="priceGroup" style="display: <?php echo $post['share_type'] == 'cheap_sale' ? 'block' : 'none'; ?>;">
                    <label class="form-label">
                        Giá bán (VNĐ)
                    </label>
                    <input type="number" name="price" class="form-input" 
                           value="<?php echo $post['price']; ?>" 
                           placeholder="0" min="0">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Thành phố <span class="required">*</span>
                    </label>
                    <select name="city" class="form-input" required>
                        <option value="">-- Chọn thành phố --</option>
                        <option value="Hà Nội" <?php echo $post['city'] == 'Hà Nội' ? 'selected' : ''; ?>>Hà Nội</option>
                        <option value="Hồ Chí Minh" <?php echo $post['city'] == 'Hồ Chí Minh' ? 'selected' : ''; ?>>Hồ Chí Minh</option>
                        <option value="Đà Nẵng" <?php echo $post['city'] == 'Đà Nẵng' ? 'selected' : ''; ?>>Đà Nẵng</option>
                        <option value="Hải Phòng" <?php echo $post['city'] == 'Hải Phòng' ? 'selected' : ''; ?>>Hải Phòng</option>
                        <option value="Cần Thơ" <?php echo $post['city'] == 'Cần Thơ' ? 'selected' : ''; ?>>Cần Thơ</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Quận/Huyện
                    </label>
                    <input type="text" name="district" class="form-input" 
                           value="<?php echo htmlspecialchars($post['district']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Địa chỉ cụ thể
                </label>
                <input type="text" name="location" class="form-input" 
                       value="<?php echo htmlspecialchars($post['location']); ?>">
            </div>
            
            <!-- Hình ảnh hiện tại -->
            <?php if (!empty($current_images)): ?>
                <div class="form-group">
                    <label class="form-label">Hình ảnh hiện tại</label>
                    <p class="form-hint">Chọn ảnh để xóa</p>
                    <div class="current-images">
                        <?php foreach ($current_images as $img): ?>
                            <div class="current-image-item" data-image-id="<?php echo $img['id']; ?>">
                                <img src="<?php echo UPLOAD_URL . $img['image_path']; ?>" alt="Image">
                                <input type="checkbox" name="delete_images[]" value="<?php echo $img['id']; ?>" 
                                       class="delete-checkbox" onchange="toggleDeleteMark(this)">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Upload ảnh mới -->
            <div class="form-group">
                <label class="form-label">
                    Thêm ảnh mới (Tối đa <?php echo MAX_IMAGES_PER_POST; ?> ảnh)
                </label>
                <label for="imageUpload" class="image-upload-area">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click để chọn ảnh mới</p>
                </label>
                <input type="file" id="imageUpload" name="new_images[]" 
                       accept="image/*" multiple style="display: none;" 
                       data-preview="imagePreview">
                <div id="imagePreview" class="image-preview-container"></div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Lưu thay đổi
                </button>
                <a href="<?php echo SITE_URL; ?>/posts/detail.php?id=<?php echo $post_id; ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Hủy
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
