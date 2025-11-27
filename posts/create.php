<?php
$page_title = "Đăng bài mới";
require_once '../includes/header.php';

// Kiểm tra đăng nhập
if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập để đăng bài');
    redirect(SITE_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$errors = [];
$success = false;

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
    
    // Kiểm tra upload ảnh
    $uploaded_images = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $total_images = count($_FILES['images']['name']);
        
        if ($total_images > MAX_IMAGES_PER_POST) {
            $errors[] = "Chỉ được upload tối đa " . MAX_IMAGES_PER_POST . " ảnh";
        } else {
            for ($i = 0; $i < $total_images; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i]
                    ];
                    
                    $upload_result = upload_image($file, 'posts');
                    
                    if ($upload_result['success']) {
                        $uploaded_images[] = $upload_result['path'];
                    } else {
                        $errors[] = "Lỗi upload ảnh: " . $upload_result['message'];
                    }
                }
            }
        }
    }
    
    // Nếu không có lỗi, tạo bài đăng
    if (empty($errors)) {
        $slug = create_slug($title) . '-' . time();
        
        $sql = "INSERT INTO posts (user_id, category_id, title, slug, description, condition_status, 
                share_type, price, location, city, district, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')";
        
        $stmt = prepare_execute($conn, $sql, 'iisssssdsss', [
            $_SESSION['user_id'], $category_id, $title, $slug, $description,
            $condition_status, $share_type, $price, $location, $city, $district
        ]);
        
        if ($stmt) {
            $post_id = $conn->insert_id;
            
            // Lưu hình ảnh
            if (!empty($uploaded_images)) {
                foreach ($uploaded_images as $index => $image_path) {
                    $is_primary = ($index === 0) ? 1 : 0;
                    $img_sql = "INSERT INTO post_images (post_id, image_path, is_primary, display_order) 
                                VALUES (?, ?, ?, ?)";
                    prepare_execute($conn, $img_sql, 'isii', [$post_id, $image_path, $is_primary, $index]);
                }
            }
            
            $success = true;
            set_message('success', 'Đăng bài thành công!');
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
            <h1>Đăng bài chia sẻ</h1>
            <p>Chia sẻ đồ dùng của bạn với cộng đồng</p>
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
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                       required placeholder="Ví dụ: Bộ sách giáo khoa lớp 10">
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Mô tả chi tiết <span class="required">*</span>
                </label>
                <textarea name="description" class="form-input" required 
                          placeholder="Mô tả chi tiết về đồ dùng: tình trạng, tuổi thọ, lý do chia sẻ..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                <div class="form-hint">Mô tả càng chi tiết càng dễ tìm người nhận</div>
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
                                    <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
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
                        <option value="new">Mới 100%</option>
                        <option value="like_new">Như mới</option>
                        <option value="good" selected>Tốt</option>
                        <option value="fair">Khá</option>
                        <option value="poor">Cũ</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Hình thức <span class="required">*</span>
                    </label>
                    <select name="share_type" class="form-input" id="shareType" required>
                        <option value="free">Cho tặng miễn phí</option>
                        <option value="exchange">Trao đổi</option>
                        <option value="cheap_sale">Bán giá rẻ</option>
                    </select>
                </div>
                
                <div class="form-group" id="priceGroup" style="display: none;">
                    <label class="form-label">
                        Giá bán (VNĐ)
                    </label>
                    <input type="number" name="price" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" 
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
                        <option value="Hà Nội">Hà Nội</option>
                        <option value="Hồ Chí Minh">Hồ Chí Minh</option>
                        <option value="Đà Nẵng">Đà Nẵng</option>
                        <option value="Hải Phòng">Hải Phòng</option>
                        <option value="Cần Thơ">Cần Thơ</option>
                        <option value="An Giang">An Giang</option>
                        <option value="Bà Rịa - Vũng Tàu">Bà Rịa - Vũng Tàu</option>
                        <option value="Bắc Giang">Bắc Giang</option>
                        <option value="Bắc Kạn">Bắc Kạn</option>
                        <option value="Bạc Liêu">Bạc Liêu</option>
                        <option value="Bắc Ninh">Bắc Ninh</option>
                        <option value="Bến Tre">Bến Tre</option>
                        <option value="Bình Định">Bình Định</option>
                        <option value="Bình Dương">Bình Dương</option>
                        <option value="Bình Phước">Bình Phước</option>
                        <option value="Bình Thuận">Bình Thuận</option>
                        <option value="Cà Mau">Cà Mau</option>
                        <option value="Cao Bằng">Cao Bằng</option>
                        <option value="Đắk Lắk">Đắk Lắk</option>
                        <option value="Đắk Nông">Đắk Nông</option>
                        <option value="Điện Biên">Điện Biên</option>
                        <option value="Đồng Nai">Đồng Nai</option>
                        <option value="Đồng Tháp">Đồng Tháp</option>
                        <option value="Gia Lai">Gia Lai</option>
                        <option value="Hà Giang">Hà Giang</option>
                        <option value="Hà Nam">Hà Nam</option>
                        <option value="Hà Tĩnh">Hà Tĩnh</option>
                        <option value="Hải Dương">Hải Dương</option>
                        <option value="Hậu Giang">Hậu Giang</option>
                        <option value="Hòa Bình">Hòa Bình</option>
                        <option value="Hưng Yên">Hưng Yên</option>
                        <option value="Khánh Hòa">Khánh Hòa</option>
                        <option value="Kiên Giang">Kiên Giang</option>
                        <option value="Kon Tum">Kon Tum</option>
                        <option value="Lai Châu">Lai Châu</option>
                        <option value="Lâm Đồng">Lâm Đồng</option>
                        <option value="Lạng Sơn">Lạng Sơn</option>
                        <option value="Lào Cai">Lào Cai</option>
                        <option value="Long An">Long An</option>
                        <option value="Nam Định">Nam Định</option>
                        <option value="Nghệ An">Nghệ An</option>
                        <option value="Ninh Bình">Ninh Bình</option>
                        <option value="Ninh Thuận">Ninh Thuận</option>
                        <option value="Phú Thọ">Phú Thọ</option>
                        <option value="Phú Yên">Phú Yên</option>
                        <option value="Quảng Bình">Quảng Bình</option>
                        <option value="Quảng Nam">Quảng Nam</option>
                        <option value="Quảng Ngãi">Quảng Ngãi</option>
                        <option value="Quảng Ninh">Quảng Ninh</option>
                        <option value="Quảng Trị">Quảng Trị</option>
                        <option value="Sóc Trăng">Sóc Trăng</option>
                        <option value="Sơn La">Sơn La</option>
                        <option value="Tây Ninh">Tây Ninh</option>
                        <option value="Thái Bình">Thái Bình</option>
                        <option value="Thái Nguyên">Thái Nguyên</option>
                        <option value="Thanh Hóa">Thanh Hóa</option>
                        <option value="Thừa Thiên Huế">Thừa Thiên Huế</option>
                        <option value="Tiền Giang">Tiền Giang</option>
                        <option value="Trà Vinh">Trà Vinh</option>
                        <option value="Tuyên Quang">Tuyên Quang</option>
                        <option value="Vĩnh Long">Vĩnh Long</option>
                        <option value="Vĩnh Phúc">Vĩnh Phúc</option>
                        <option value="Yên Bái">Yên Bái</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Quận/Huyện
                    </label>
                    <input type="text" name="district" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" 
                           placeholder="Ví dụ: Quận 1, Huyện Gia Lâm">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Địa chỉ cụ thể
                </label>
                <input type="text" name="location" class="form-input" 
                       value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" 
                       placeholder="Số nhà, tên đường...">
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    Hình ảnh (Tối đa <?php echo MAX_IMAGES_PER_POST; ?> ảnh)
                </label>
                <label for="imageUpload" class="image-upload-area">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click để chọn ảnh hoặc kéo thả vào đây</p>
                    <p style="font-size: 0.875rem; color: var(--text-secondary);">
                        JPG, PNG, GIF, WEBP - Tối đa 5MB/ảnh
                    </p>
                </label>
                <input type="file" id="imageUpload" name="images[]" 
                       accept="image/*" multiple style="display: none;" 
                       data-preview="imagePreview">
                <div id="imagePreview" class="image-preview-container"></div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-paper-plane"></i> Đăng bài
                </button>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-outline">
                    <i class="fas fa-times"></i> Hủy
                </a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
