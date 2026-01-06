<?php
// admin/header.php - هدر پنل مدیریت
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'پنل مدیریت'; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo STATIC_PATH; ?>images/favicon.ico" type="image/x-icon">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/main.css">
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/admin.css">
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/responsive.css">
    
    <!-- Fonts -->
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>fonts/iransans.css">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Additional CSS -->
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css_file): ?>
            <link rel="stylesheet" href="<?php echo STATIC_PATH . 'css/' . $css_file; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <style>
        :root {
            --primary-color: <?php echo $settings['primary_color'] ?? '#2c5f2d'; ?>;
            --secondary-color: <?php echo $settings['secondary_color'] ?? '#97bc62'; ?>;
        }
    </style>
    
    <script>
        window.SITE_URL = '<?php echo SITE_URL; ?>';
        window.ADMIN_URL = '<?php echo SITE_URL . 'admin/'; ?>';
        window.STATIC_URL = '<?php echo SITE_URL . 'static/'; ?>';
        window.CSRF_TOKEN = '<?php echo $auth->getCsrfToken(); ?>';
    </script>
</head>
<body class="admin-body">
    
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner"></div>
    </div>
    
    <!-- Notification Container -->
    <div id="notificationContainer" class="notification-container"></div>
    
    <!-- سایدبار -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <a href="<?php echo SITE_URL; ?>" class="sidebar-brand">
                <i class="fas fa-kaaba"></i> <?php echo SITE_NAME; ?>
            </a>
            <div class="user-info">
                <div class="user-avatar">
                    <?php 
                    $current_user = $auth->getCurrentUser();
                    echo mb_substr($current_user['name'] ?? '?', 0, 1, 'UTF-8');
                    ?>
                </div>
                <div class="user-name">
                    <?php echo $current_user['name'] ?? 'کاربر'; ?>
                </div>
                <small class="user-role">
                    <?php 
                    $roles = [
                        'admin' => 'مدیر سیستم',
                        'manager' => 'مدیر',
                        'operator' => 'اپراتور',
                        'viewer' => 'ناظر'
                    ];
                    echo $roles[$current_user['role'] ?? 'viewer'] ?? 'کاربر';
                    ?>
                </small>
            </div>
        </div>
        
        <nav class="sidebar-menu">
            <div class="sidebar-item">
                <a href="dashboard.php" class="sidebar-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>داشبورد</span>
                </a>
            </div>
            
            <div class="sidebar-item">
                <a href="trips.php" class="sidebar-link <?php echo $current_page === 'trips' ? 'active' : ''; ?>">
                    <i class="fas fa-plane"></i>
                    <span>مدیریت تورها</span>
                </a>
            </div>
            
            <div class="sidebar-item">
                <a href="pilgrims.php" class="sidebar-link <?php echo $current_page === 'pilgrims' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>مدیریت زائران</span>
                </a>
            </div>
            
            <div class="sidebar-item">
                <a href="reservations.php" class="sidebar-link <?php echo $current_page === 'reservations' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>رزرواسیون</span>
                </a>
            </div>
            
            <?php if ($auth->hasPermission('admin')): ?>
            <div class="sidebar-item">
                <a href="users.php" class="sidebar-link <?php echo $current_page === 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-user-cog"></i>
                    <span>مدیریت کاربران</span>
                </a>
            </div>
            <?php endif; ?>
            
            <div class="sidebar-item">
                <a href="reports.php" class="sidebar-link <?php echo $current_page === 'reports' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>گزارشات</span>
                </a>
            </div>
            
            <?php if ($auth->hasPermission('admin')): ?>
            <div class="sidebar-item">
                <a href="settings.php" class="sidebar-link <?php echo $current_page === 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>تنظیمات</span>
                </a>
            </div>
            <?php endif; ?>
            
            <div class="sidebar-item">
                <a href="profile.php" class="sidebar-link <?php echo $current_page === 'profile' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i>
                    <span>پروفایل</span>
                </a>
            </div>
            
            <div class="sidebar-item">
                <a href="logout.php" class="sidebar-link text-warning">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>خروج</span>
                </a>
            </div>
        </nav>
    </aside>
    
    <!-- دکمه باز/بست سایدبار در موبایل -->
    <button class="sidebar-toggle">
        <i class="fas fa-bars"></i>
    </button>
    
    <main class="admin-content">