<?php
// header.php - هدر بخش کاربری
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? SITE_NAME; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo $page_description ?? 'دفتر زیارتی نور - خدمات زیارتی به اماکن مقدس'; ?>">
    <meta name="keywords" content="<?php echo $page_keywords ?? 'زیارت, مشهد, کربلا, نجف, شام, تور زیارتی'; ?>">
    <meta name="author" content="<?php echo SITE_NAME; ?>">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo $page_title ?? SITE_NAME; ?>">
    <meta property="og:description" content="<?php echo $page_description ?? 'دفتر زیارتی نور - خدمات زیارتی به اماکن مقدس'; ?>">
    <meta property="og:image" content="<?php echo SITE_URL . 'static/images/og-image.jpg'; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:type" content="website">
    
    <!-- Favicon -->
    <link rel="icon" href="<?php echo STATIC_PATH; ?>images/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="<?php echo STATIC_PATH; ?>images/apple-touch-icon.png">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/main.css">
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/frontend.css">
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>css/responsive.css">
    
    <!-- Fonts -->
    <link rel="stylesheet" href="<?php echo STATIC_PATH; ?>fonts/iransans.css">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Additional CSS for specific pages -->
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css_file): ?>
            <link rel="stylesheet" href="<?php echo STATIC_PATH . 'css/' . $css_file; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Custom Styles -->
    <style>
        :root {
            --primary-color: <?php echo $settings['primary_color'] ?? '#2c5f2d'; ?>;
            --secondary-color: <?php echo $settings['secondary_color'] ?? '#97bc62'; ?>;
        }
    </style>
    
    <!-- JavaScript -->
    <script>
        // متغیرهای جهانی
        window.SITE_URL = '<?php echo SITE_URL; ?>';
        window.STATIC_URL = '<?php echo SITE_URL . 'static/'; ?>';
        window.CSRF_TOKEN = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
    </script>
</head>
<body class="<?php echo $body_class ?? ''; ?>">
    
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner"></div>
    </div>
    
    <!-- Notification Container -->
    <div id="notificationContainer" class="notification-container"></div>
    
    <?php include TEMPLATES_PATH . 'frontend/navbar.php'; ?>
    
    <main id="main-content">