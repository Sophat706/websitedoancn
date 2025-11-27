<?php
// Start output buffering to prevent header issues
ob_start();

// Start session first before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Then include config files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Lấy thông tin user nếu đã đăng nhập
$current_user = null;
$unread_count = 0;
if (is_logged_in()) {
    $current_user = get_user_by_id($conn, $_SESSION['user_id']);
    $unread_count = count_unread_notifications($conn, $_SESSION['user_id']);
}

// Lấy danh mục
$categories = get_all_categories($conn);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo SITE_DESCRIPTION; ?>">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    
    <!-- Page-specific CSS -->
    <?php
    // Determine page-specific CSS based on current page
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
    
    // Map pages to CSS files
    $page_css_map = [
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
    
        // Map pages to CSS files
        $page_css_map = [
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
    // Check for page-specific CSS
    if (isset($page_css_map[$current_page])) {
        $css_file = $page_css_map[$current_page];
        echo '<link rel="stylesheet" href="' . SITE_URL . '/assets/css/pages/' . $css_file . '.css">';
    }
    
    // Allow custom page CSS via variable
    if (isset($page_css) && is_string($page_css)) {
        echo '<link rel="stylesheet" href="' . SITE_URL . '/assets/css/pages/' . $page_css . '.css">';
    } elseif (isset($page_css) && is_array($page_css)) {
        foreach ($page_css as $css) {
            echo '<link rel="stylesheet" href="' . SITE_URL . '/assets/css/pages/' . $css . '.css">';
        }
    }
    ?>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <!-- Logo -->
                <div class="logo">
                    <a href="<?php echo SITE_URL; ?>">
                        <i class="fas fa-hands-helping"></i>
                        <span><?php echo SITE_NAME; ?></span>
                    </a>
                </div>
                
                <!-- Search Bar -->
                <div class="search-bar">
                    <form action="<?php echo SITE_URL; ?>/search.php" method="GET">
                        <div class="search-input-group">
                            <i class="fas fa-search"></i>
                            <input type="text" name="q" placeholder="Tìm kiếm đồ dùng..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button type="submit">Tìm kiếm</button>
                        </div>
                    </form>
                </div>
                
                <!-- Navigation -->
                <nav class="main-nav">
                    <?php if (is_logged_in()): ?>
                        <!-- Đăng bài -->
                        <a href="<?php echo SITE_URL; ?>/posts/create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Đăng bài
                        </a>
                        
                        <!-- Tin nhắn -->
                        <a href="<?php echo SITE_URL; ?>../mesager/inbox.php" class="nav-icon" title="Tin nhắn">
                            <i class="fas fa-envelope"></i>
                        </a>
                        
                        <!-- Thông báo -->
                        <div class="notification-dropdown">
                            <a href="#" class="nav-icon" id="notificationBtn">
                                <i class="fas fa-bell"></i>
                                <?php if ($unread_count > 0): ?>
                                    <span class="badge"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="dropdown-menu" id="notificationMenu">
                                <div class="dropdown-header">
                                    <h4>Thông báo</h4>
                                </div>
                                <div class="notification-list">
                                    <?php
                                    $notifications = get_unread_notifications($conn, $_SESSION['user_id'], 5);
                                    if (empty($notifications)):
                                    ?>
                                        <div class="empty-state">
                                            <i class="fas fa-bell-slash"></i>
                                            <p>Không có thông báo mới</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($notifications as $notif): ?>
                                            <a href="<?php echo $notif['link'] ?? '#'; ?>" class="notification-item">
                                                <div class="notif-icon <?php echo $notif['type']; ?>">
                                                    <i class="fas fa-<?php 
                                                        echo $notif['type'] === 'message' ? 'envelope' : 
                                                            ($notif['type'] === 'request' ? 'hand-holding-heart' : 
                                                            ($notif['type'] === 'rating' ? 'star' : 'bell')); 
                                                    ?>"></i>
                                                </div>
                                                <div class="notif-content">
                                                    <p class="notif-title"><?php echo htmlspecialchars($notif['title']); ?></p>
                                                    <p class="notif-text"><?php echo htmlspecialchars($notif['content']); ?></p>
                                                    <span class="notif-time"><?php echo time_ago($notif['created_at']); ?></span>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                        <a href="<?php echo SITE_URL; ?>/user/notifications.php" class="view-all">Xem tất cả</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="user-dropdown">
                            <a href="#" class="user-avatar" id="userMenuBtn">
                                <?php 
                                $avatar_path = (!empty($current_user['avatar']) && $current_user['avatar'] !== 'default-avatar.png') 
                                    ? UPLOAD_URL . 'avatars/' . $current_user['avatar'] 
                                    : SITE_URL . '/assets/images/default-avatar.svg';
                                ?>
                                <img src="<?php echo $avatar_path; ?>" alt="Avatar" onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                            </a>
                            <div class="dropdown-menu" id="userMenu">
                                <div class="user-info">
                                    <img src="<?php echo $avatar_path; ?>" alt="Avatar" onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                                    <div>
                                        <p class="user-name"><?php echo htmlspecialchars($current_user ? ($current_user['full_name'] ?? $current_user['username']) : ''); ?></p>
                                        <p class="user-email"><?php echo htmlspecialchars($current_user ? $current_user['email'] : ''); ?></p>
                                    </div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a href="<?php echo SITE_URL; ?>/user/profile.php"><i class="fas fa-user"></i> Hồ sơ của tôi</a>
                                <a href="<?php echo SITE_URL; ?>/user/my-posts.php"><i class="fas fa-box"></i> Bài đăng của tôi</a>
                                <a href="<?php echo SITE_URL; ?>/user/transactions.php"><i class="fas fa-history"></i> Lịch sử giao dịch</a>
                                <a href="<?php echo SITE_URL; ?>/user/favorites.php"><i class="fas fa-heart"></i> Yêu thích</a>
                                <?php if (is_admin()): ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo SITE_URL; ?>/admin/"><i class="fas fa-cog"></i> Quản trị</a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?php echo SITE_URL; ?>/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/auth/login.php" class="btn btn-outline">Đăng nhập</a>
                        <a href="<?php echo SITE_URL; ?>/auth/register.php" class="btn btn-primary">Đăng ký</a>
                    <?php endif; ?>
                </nav>
                
                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>
    
    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-header">
            <h3>Menu</h3>
            <button class="close-btn" id="closeMobileMenu">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mobile-menu-content">
            <?php if (is_logged_in()): ?>
                <div class="mobile-user-info">
                    <?php
                    $avatar_path = ($current_user && !empty($current_user['avatar']) && $current_user['avatar'] !== 'default-avatar.png')
                        ? UPLOAD_URL . 'avatars/' . $current_user['avatar']
                        : SITE_URL . '/assets/images/default-avatar.svg';
                    ?>
                    <img src="<?php echo $avatar_path; ?>" alt="Avatar" onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                    <div>
                        <p class="user-name"><?php echo htmlspecialchars($current_user ? ($current_user['full_name'] ?? $current_user['username']) : ''); ?></p>
                        <p class="user-email"><?php echo htmlspecialchars($current_user ? $current_user['email'] : ''); ?></p>
                    </div>
                </div>
                <a href="<?php echo SITE_URL; ?>/posts/create.php"><i class="fas fa-plus"></i> Đăng bài mới</a>
                <a href="<?php echo SITE_URL; ?>/mesager/inbox.php"><i class="fas fa-envelope"></i> Tin nhắn</a>
                <a href="<?php echo SITE_URL; ?>/user/profile.php"><i class="fas fa-user"></i> Hồ sơ</a>
                <a href="<?php echo SITE_URL; ?>/user/my-posts.php"><i class="fas fa-box"></i> Bài đăng</a>
                <a href="<?php echo SITE_URL; ?>/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/auth/login.php"><i class="fas fa-sign-in-alt"></i> Đăng nhập</a>
                <a href="<?php echo SITE_URL; ?>/auth/register.php"><i class="fas fa-user-plus"></i> Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Category Bar -->
    <div class="category-bar">
        <div class="container">
            <div class="category-list">
                <a href="<?php echo SITE_URL; ?>" class="category-item <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">
                    <i class="fas fa-th"></i> Tất cả
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?php echo SITE_URL; ?>/search.php?category=<?php echo $cat['id']; ?>" 
                       class="category-item <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'active' : ''; ?>">
                        <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Flash Messages -->
    <?php
    $message = get_message();
    if ($message):
    ?>
        <div class="alert alert-<?php echo $message['type']; ?>" id="flashMessage">
            <div class="container">
                <i class="fas fa-<?php 
                    echo $message['type'] === 'success' ? 'check-circle' : 
                        ($message['type'] === 'error' ? 'exclamation-circle' : 
                        ($message['type'] === 'warning' ? 'exclamation-triangle' : 'info-circle')); 
                ?>"></i>
                <span><?php echo htmlspecialchars($message['text']); ?></span>
                <button class="close-alert" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main class="main-content">
