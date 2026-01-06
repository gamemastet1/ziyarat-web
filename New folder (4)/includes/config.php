<?php
// config.php - تنظیمات اصلی سیستم

// تنظیمات جلسه
session_start();

// تعریف ثابت‌ها
define('SITE_NAME', 'دفتر زیارتی نور');
define('SITE_URL', 'http://localhost/ziyarat/');
define('BASE_PATH', __DIR__ . '/../');
define('ADMIN_PATH', BASE_PATH . 'admin/');
define('STATIC_PATH', BASE_PATH . 'static/');
define('TEMPLATES_PATH', BASE_PATH . 'templates/');
define('DATA_PATH', BASE_PATH . 'data/');
define('UPLOADS_PATH', BASE_PATH . 'uploads/');

// تنظیمات دیتابیس فایل‌محور
define('DB_PATH', DATA_PATH);
define('BACKUP_PATH', DATA_PATH . 'backups/');

// تنظیمات ایمیل
define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USER', 'your-email@gmail.com');
define('EMAIL_PASS', 'your-password');
define('EMAIL_FROM', 'noreply@ziyarat-noor.ir');

// حالت توسعه
define('DEBUG_MODE', true);

// تنظیمات تاریخ و زمان
date_default_timezone_set('Asia/Tehran');
setlocale(LC_ALL, 'fa_IR.UTF-8');

// اطمینان از وجود پوشه‌های ضروری
$required_dirs = [
    DATA_PATH,
    BACKUP_PATH,
    UPLOADS_PATH,
    UPLOADS_PATH . 'logos/',
    UPLOADS_PATH . 'trips/',
    UPLOADS_PATH . 'documents/',
    STATIC_PATH . 'images/uploads/'
];

foreach ($required_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// بارگذاری اتوماتیک کلاس‌ها
spl_autoload_register(function ($class_name) {
    $file = BASE_PATH . 'includes/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// بارگذاری توابع کمکی
require_once BASE_PATH . 'includes/functions.php';

// بررسی تعمیرات
if (file_exists(DATA_PATH . 'maintenance.lock')) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: text/html; charset=utf-8');
        echo file_get_contents(BASE_PATH . 'maintenance.html');
        exit;
    }
}

// تنظیمات امنیتی
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// هدرهای امنیتی
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// بررسی HTTPS در تولید
if (!DEBUG_MODE && empty($_SERVER['HTTPS'])) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}
?>