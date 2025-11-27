    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo SITE_NAME; ?></h3>
                    <p><?php echo SITE_DESCRIPTION; ?></p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Về chúng tôi</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/about.php">Giới thiệu</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/how-it-works.php">Cách hoạt động</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/blog.php">Blog</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php">Liên hệ</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Hỗ trợ</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/faq.php">Câu hỏi thường gặp</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/terms.php">Điều khoản sử dụng</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/privacy.php">Chính sách bảo mật</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/guidelines.php">Quy định cộng đồng</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Danh mục</h4>
                    <ul>
                        <?php
                        $footer_categories = array_slice($categories, 0, 5);
                        foreach ($footer_categories as $cat):
                        ?>
                            <li><a href="<?php echo SITE_URL; ?>/search.php?category=<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                <p>Made with <i class="fas fa-heart"></i> for a sustainable future</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <!-- Page-specific JavaScript -->
    <?php
    // Determine page-specific JS based on current page
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
    
    // Map pages to JS files
    $page_js_map = [
        'login' => 'auth',
        'register' => 'auth',
        'forgot-password' => 'auth',
        'reset-password' => 'auth',
        'create' => 'create-post',
        'edit' => 'create-post',
        'detail' => 'post-detail',
        'profile' => 'profile',
        'edit-profile' => 'profile',
        'my-posts' => 'profile',
        'favorites' => 'profile',
        'search' => 'search',
    ];
    
        // Determine page-specific JS based on current page
        $current_page = basename($_SERVER['PHP_SELF'], '.php');
    
        // Map pages to JS files
        $page_js_map = [
            'index' => 'index',
            'login' => 'auth',
            'register' => 'auth',
            'forgot-password' => 'auth',
            'reset-password' => 'auth',
            'create' => 'create-post',
            'edit' => 'create-post',
            'delete' => 'delete-post',
            'detail' => 'post-detail',
            'profile' => 'profile',
            'edit-profile' => 'profile',
            'my-posts' => 'profile',
            'favorites' => 'profile',
            'notifications' => 'notifications',
            'transactions' => 'transactions',
            'search' => 'search',
            // Admin pages
            'admin' => 'admin',
            'posts' => 'admin-posts',
            'users' => 'admin-users',
            'categories' => 'admin-categories',
            'approve-post' => 'admin',
        ];
    // Check for page-specific JS
    if (isset($page_js_map[$current_page])) {
        $js_file = $page_js_map[$current_page];
        echo '<script src="' . SITE_URL . '/assets/js/pages/' . $js_file . '.js"></script>';
    }
    
    // Allow custom page JS via variable
    if (isset($page_js) && is_string($page_js)) {
        echo '<script src="' . SITE_URL . '/assets/js/pages/' . $page_js . '.js"></script>';
    } elseif (isset($page_js) && is_array($page_js)) {
        foreach ($page_js as $js) {
            echo '<script src="' . SITE_URL . '/assets/js/pages/' . $js . '.js"></script>';
        }
    }
    ?>
    
    <script>
        // Auto hide flash message
        setTimeout(function() {
            const flashMessage = document.getElementById('flashMessage');
            if (flashMessage) {
                flashMessage.style.opacity = '0';
                setTimeout(() => flashMessage.remove(), 300);
            }
        }, 5000);
    </script>
</body>
</html>
<?php
// Flush output buffer
if (ob_get_level()) {
    ob_end_flush();
}
?>
