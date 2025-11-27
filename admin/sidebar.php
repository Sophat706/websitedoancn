<aside class="admin-sidebar">
    <h3 style="margin-bottom: 1.5rem; color: var(--primary-color);">
        <i class="fas fa-shield-alt"></i> Admin Panel
    </h3>
    <ul class="admin-menu">
        <li><a href="<?php echo SITE_URL; ?>/admin/" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-chart-line"></i> Dashboard
        </a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/users.php" <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-users"></i> Quản lý Users
        </a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/posts.php" <?php echo basename($_SERVER['PHP_SELF']) == 'posts.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-newspaper"></i> Quản lý Bài đăng
        </a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/categories.php" <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-folder"></i> Danh mục
        </a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/reports.php" <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-flag"></i> Báo cáo vi phạm
        </a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/settings.php" <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-cog"></i> Cài đặt
        </a></li>
    </ul>
</aside>
