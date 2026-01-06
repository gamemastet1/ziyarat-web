<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// فقط ادمین می‌تواند تنظیمات را تغییر دهد
if ($current_user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// بارگذاری تنظیمات
$settings = $db->getAll('settings');
if (empty($settings)) {
    // تنظیمات پیش‌فرض
    $settings = [
        'site_title' => SITE_NAME,
        'site_description' => 'دفتر زیارتی نور - خدمات زیارتی به اماکن مقدس',
        'site_keywords' => 'زیارت, مشهد, کربلا, نجف, شام, تور زیارتی',
        'site_logo' => '',
        'contact_phone' => '021-12345678',
        'contact_email' => 'info@ziyarat-noor.ir',
        'contact_address' => 'تهران، خیابان ولیعصر، پلاک ۱۲۳',
        'facebook_url' => '',
        'instagram_url' => '',
        'telegram_url' => '',
        'whatsapp_number' => '',
        'about_us' => 'دفتر زیارتی نور با سال‌ها تجربه در برگزاری تورهای زیارتی...',
        'terms_conditions' => 'شرایط و ضوابط استفاده از خدمات...',
        'privacy_policy' => 'سیاست حفظ حریم خصوصی...',
        'copyright_text' => 'کلیه حقوق محفوظ است © ' . date('Y'),
        'maintenance_mode' => '0',
        'currency' => 'تومان',
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y/m/d',
        'items_per_page' => '10'
    ];
    
    // ذخیره تنظیمات پیش‌فرض
    foreach ($settings as $key => $value) {
        $db->save('settings', ['key' => $key, 'value' => $value]);
    }
    
    $settings = $db->getAll('settings');
}

// تبدیل به فرمت کلید-مقدار
$settings_array = [];
foreach ($settings as $id => $setting) {
    $settings_array[$setting['key']] = $setting['value'];
}

// ذخیره تنظیمات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_general'])) {
        // ذخیره تنظیمات عمومی
        $general_settings = [
            'site_title' => $_POST['site_title'],
            'site_description' => $_POST['site_description'],
            'site_keywords' => $_POST['site_keywords'],
            'contact_phone' => $_POST['contact_phone'],
            'contact_email' => $_POST['contact_email'],
            'contact_address' => $_POST['contact_address'],
            'currency' => $_POST['currency'],
            'timezone' => $_POST['timezone'],
            'date_format' => $_POST['date_format'],
            'items_per_page' => $_POST['items_per_page']
        ];
        
        foreach ($general_settings as $key => $value) {
            $db->save('settings', ['key' => $key, 'value' => $value]);
        }
        
        $success_message = "تنظیمات عمومی با موفقیت ذخیره شد.";
        
    } elseif (isset($_POST['save_social'])) {
        // ذخیره تنظیمات شبکه‌های اجتماعی
        $social_settings = [
            'facebook_url' => $_POST['facebook_url'],
            'instagram_url' => $_POST['instagram_url'],
            'telegram_url' => $_POST['telegram_url'],
            'whatsapp_number' => $_POST['whatsapp_number']
        ];
        
        foreach ($social_settings as $key => $value) {
            $db->save('settings', ['key' => $key, 'value' => $value]);
        }
        
        $success_message = "تنظیمات شبکه‌های اجتماعی با موفقیت ذخیره شد.";
        
    } elseif (isset($_POST['save_content'])) {
        // ذخیره محتوا
        $content_settings = [
            'about_us' => $_POST['about_us'],
            'terms_conditions' => $_POST['terms_conditions'],
            'privacy_policy' => $_POST['privacy_policy'],
            'copyright_text' => $_POST['copyright_text']
        ];
        
        foreach ($content_settings as $key => $value) {
            $db->save('settings', ['key' => $key, 'value' => $value]);
        }
        
        $success_message = "محتوا با موفقیت ذخیره شد.";
        
    } elseif (isset($_POST['save_system'])) {
        // ذخیره تنظیمات سیستم
        $system_settings = [
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
        ];
        
        foreach ($system_settings as $key => $value) {
            $db->save('settings', ['key' => $key, 'value' => $value]);
        }
        
        $success_message = "تنظیمات سیستم با موفقیت ذخیره شد.";
        
    } elseif (isset($_POST['backup_database'])) {
        // پشتیبان‌گیری از دیتابیس
        backupDatabase();
        $success_message = "پشتیبان‌گیری از دیتابیس با موفقیت انجام شد.";
        
    } elseif (isset($_POST['clear_cache'])) {
        // پاک‌سازی کش
        clearCache();
        $success_message = "کش سیستم با موفقیت پاک شد.";
        
    } elseif (isset($_FILES['site_logo'])) {
        // آپلود لوگو
        $logo = $_FILES['site_logo'];
        if ($logo['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($logo['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $file_name = 'logo_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($logo['tmp_name'], $file_path)) {
                    $db->save('settings', ['key' => 'site_logo', 'value' => $file_path]);
                    $success_message = "لوگو با موفقیت آپلود شد.";
                } else {
                    $error_message = "خطا در آپلود فایل.";
                }
            } else {
                $error_message = "فقط فایل‌های تصویری مجاز هستند.";
            }
        }
    }
}

// توابع کمکی
function backupDatabase() {
    global $db;
    $backup_dir = 'backups/';
    
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $tables = ['pilgrims', 'trips', 'reservations', 'users', 'settings'];
    $backup_data = [];
    
    foreach ($tables as $table) {
        $backup_data[$table] = $db->getAll($table);
    }
    
    $backup_file = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.json';
    file_put_contents($backup_file, json_encode($backup_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    
    return $backup_file;
}

function clearCache() {
    // در سیستم فایل‌محور، کش خاصی نداریم
    // اما می‌توانیم فایل‌های موقت را پاک کنیم
    $temp_dir = 'temp/';
    if (file_exists($temp_dir)) {
        array_map('unlink', glob($temp_dir . '*'));
    }
}

// بارگذاری مجدد تنظیمات
$settings = $db->getAll('settings');
$settings_array = [];
foreach ($settings as $id => $setting) {
    $settings_array[$setting['key']] = $setting['value'];
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تنظیمات سیستم - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Summernote Editor -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            min-height: 100vh;
            background-color: #2c5f2d;
            color: white;
            padding: 0;
            position: fixed;
            right: 0;
            top: 0;
            width: 250px;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: #1e3f1f;
            text-align: center;
        }
        
        .sidebar-menu {
            padding-top: 20px;
        }
        
        .sidebar-menu a {
            color: white;
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            border-right: 4px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: #1e3f1f;
            border-right-color: #f4a261;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 20px;
        }
        
        .settings-card {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .settings-card h5 {
            color: #2c5f2d;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
            margin-bottom: 25px;
            font-weight: 600;
        }
        
        .form-label {
            font-weight: 500;
            color: #555;
        }
        
        .logo-preview {
            width: 150px;
            height: 150px;
            border: 2px dashed #ddd;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
        }
        
        .system-status {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: #28a745;
        }
        
        .status-indicator.offline {
            background-color: #dc3545;
        }
        
        .btn-save {
            background-color: #2c5f2d;
            color: white;
            padding: 10px 30px;
        }
        
        .btn-save:hover {
            background-color: #1e3f1f;
            color: white;
        }
        
        .nav-tabs .nav-link {
            color: #666;
            font-weight: 500;
        }
        
        .nav-tabs .nav-link.active {
            color: #2c5f2d;
            border-color: #2c5f2d;
            font-weight: 600;
        }
        
        .backup-list {
            list-style: none;
            padding: 0;
        }
        
        .backup-item {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #2c5f2d;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>
    <!-- سایدبار -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-kaaba"></i> مدیریت زیارتی</h4>
            <p class="mb-0 small"><?php echo $current_user['name']; ?></p>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt me-2"></i> داشبورد
            </a>
            <a href="trips.php">
                <i class="fas fa-plane me-2"></i> مدیریت تورها
            </a>
            <a href="pilgrims.php">
                <i class="fas fa-users me-2"></i> مدیریت زائران
            </a>
            <a href="reservations.php">
                <i class="fas fa-calendar-check me-2"></i> رزرواسیون
            </a>
            <a href="users.php">
                <i class="fas fa-user-cog me-2"></i> مدیریت کاربران
            </a>
            <a href="reports.php">
                <i class="fas fa-chart-bar me-2"></i> گزارشات
            </a>
            <a href="settings.php" class="active">
                <i class="fas fa-cog me-2"></i> تنظیمات
            </a>
            <a href="logout.php" class="text-warning">
                <i class="fas fa-sign-out-alt me-2"></i> خروج
            </a>
        </div>
    </div>
    
    <!-- محتوای اصلی -->
    <div class="main-content">
        <!-- هدر -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>تنظیمات سیستم</h4>
            <div class="system-status">
                <div class="status-indicator <?php echo ($settings_array['maintenance_mode'] ?? '0') === '1' ? 'offline' : ''; ?>"></div>
                <span><?php echo ($settings_array['maintenance_mode'] ?? '0') === '1' ? 'حالت تعمیرات فعال' : 'سیستم آنلاین'; ?></span>
            </div>
        </div>
        
        <!-- پیام‌های سیستم -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- تب‌های تنظیمات -->
        <ul class="nav nav-tabs mb-4" id="settingsTabs">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#general">تنظیمات عمومی</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#appearance">ظاهر و برندینگ</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#social">شبکه‌های اجتماعی</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#content">محتوا</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#system">تنظیمات سیستم</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#backup">پشتیبان‌گیری</a>
            </li>
        </ul>
        
        <div class="tab-content" id="settingsContent">
            <!-- تب تنظیمات عمومی -->
            <div class="tab-pane fade show active" id="general">
                <div class="settings-card">
                    <h5><i class="fas fa-cog me-2"></i> تنظیمات عمومی سایت</h5>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="site_title" class="form-label">عنوان سایت *</label>
                                <input type="text" class="form-control" id="site_title" name="site_title" 
                                       value="<?php echo htmlspecialchars($settings_array['site_title'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_phone" class="form-label">شماره تماس *</label>
                                <input type="text" class="form-control" id="contact_phone" name="contact_phone" 
                                       value="<?php echo htmlspecialchars($settings_array['contact_phone'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="contact_email" class="form-label">ایمیل تماس *</label>
                                <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                       value="<?php echo htmlspecialchars($settings_array['contact_email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="currency" class="form-label">واحد پول</label>
                                <select class="form-select" id="currency" name="currency">
                                    <option value="تومان" <?php echo ($settings_array['currency'] ?? 'تومان') === 'تومان' ? 'selected' : ''; ?>>تومان</option>
                                    <option value="ریال" <?php echo ($settings_array['currency'] ?? '') === 'ریال' ? 'selected' : ''; ?>>ریال</option>
                                    <option value="دلار" <?php echo ($settings_array['currency'] ?? '') === 'دلار' ? 'selected' : ''; ?>>دلار</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="contact_address" class="form-label">آدرس</label>
                                <textarea class="form-control" id="contact_address" name="contact_address" rows="2"><?php echo htmlspecialchars($settings_array['contact_address'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="site_description" class="form-label">توضیحات سایت (متا)</label>
                                <textarea class="form-control" id="site_description" name="site_description" rows="3"><?php echo htmlspecialchars($settings_array['site_description'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="site_keywords" class="form-label">کلمات کلیدی (متا)</label>
                                <textarea class="form-control" id="site_keywords" name="site_keywords" rows="3"><?php echo htmlspecialchars($settings_array['site_keywords'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="timezone" class="form-label">منطقه زمانی</label>
                                <select class="form-select" id="timezone" name="timezone">
                                    <option value="Asia/Tehran" <?php echo ($settings_array['timezone'] ?? 'Asia/Tehran') === 'Asia/Tehran' ? 'selected' : ''; ?>>تهران (GMT+3:30)</option>
                                    <option value="UTC" <?php echo ($settings_array['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="date_format" class="form-label">فرمت تاریخ</label>
                                <select class="form-select" id="date_format" name="date_format">
                                    <option value="Y/m/d" <?php echo ($settings_array['date_format'] ?? 'Y/m/d') === 'Y/m/d' ? 'selected' : ''; ?>>۱۴۰۲/۰۱/۰۱</option>
                                    <option value="Y-m-d" <?php echo ($settings_array['date_format'] ?? '') === 'Y-m-d' ? 'selected' : ''; ?>>۱۴۰۲-۰۱-۰۱</option>
                                    <option value="d/m/Y" <?php echo ($settings_array['date_format'] ?? '') === 'd/m/Y' ? 'selected' : ''; ?>>۰۱/۰۱/۱۴۰۲</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="items_per_page" class="form-label">تعداد آیتم در صفحه</label>
                                <select class="form-select" id="items_per_page" name="items_per_page">
                                    <option value="5" <?php echo ($settings_array['items_per_page'] ?? '10') === '5' ? 'selected' : ''; ?>>۵</option>
                                    <option value="10" <?php echo ($settings_array['items_per_page'] ?? '10') === '10' ? 'selected' : ''; ?>>۱۰</option>
                                    <option value="25" <?php echo ($settings_array['items_per_page'] ?? '') === '25' ? 'selected' : ''; ?>>۲۵</option>
                                    <option value="50" <?php echo ($settings_array['items_per_page'] ?? '') === '50' ? 'selected' : ''; ?>>۵۰</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="save_general" class="btn btn-save">
                                    <i class="fas fa-save me-2"></i> ذخیره تنظیمات عمومی
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- تب ظاهر و برندینگ -->
            <div class="tab-pane fade" id="appearance">
                <div class="settings-card">
                    <h5><i class="fas fa-palette me-2"></i> ظاهر و برندینگ</h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="mb-4">
                                    <label class="form-label">لوگوی سایت</label>
                                    <div class="logo-preview">
                                        <?php if (!empty($settings_array['site_logo']) && file_exists($settings_array['site_logo'])): ?>
                                            <img src="<?php echo $settings_array['site_logo']; ?>" alt="لوگو">
                                        <?php else: ?>
                                            <i class="fas fa-image fa-3x text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" class="form-control" name="site_logo" accept="image/*">
                                    <small class="text-muted">حداکثر سایز: 2MB | فرمت‌های مجاز: JPG, PNG, GIF</small>
                                </div>
                                
                                <button type="submit" class="btn btn-save">
                                    <i class="fas fa-upload me-2"></i> آپلود لوگو
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i> نکات مهم:</h6>
                                <ul class="mb-0">
                                    <li>لوگو بهتر است در فرمت PNG و با پس‌زمینه شفاف باشد</li>
                                    <li>سایز مناسب لوگو: 200x80 پیکسل</li>
                                    <li>از تصاویر با کیفیت بالا استفاده کنید</li>
                                    <li>لوگو نماینده برند شماست، در انتخاب آن دقت کنید</li>
                                </ul>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i> توجه:</h6>
                                <p class="mb-0">تغییرات ظاهری ممکن است نیاز به رفرش صفحه (Ctrl+F5) داشته باشد تا اثر کند.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="settings-card">
                    <h5><i class="fas fa-paint-brush me-2"></i> رنگ‌های سایت</h5>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">رنگ اصلی</label>
                            <div class="d-flex align-items-center">
                                <div style="width: 40px; height: 40px; background-color: #2c5f2d; border-radius: 5px; margin-left: 10px;"></div>
                                <span>#2c5f2d</span>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">رنگ ثانویه</label>
                            <div class="d-flex align-items-center">
                                <div style="width: 40px; height: 40px; background-color: #97bc62; border-radius: 5px; margin-left: 10px;"></div>
                                <span>#97bc62</span>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">رنگ تأکیدی</label>
                            <div class="d-flex align-items-center">
                                <div style="width: 40px; height: 40px; background-color: #f4a261; border-radius: 5px; margin-left: 10px;"></div>
                                <span>#f4a261</span>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">رنگ پس‌زمینه</label>
                            <div class="d-flex align-items-center">
                                <div style="width: 40px; height: 40px; background-color: #f8f9fa; border-radius: 5px; margin-left: 10px; border: 1px solid #ddd;"></div>
                                <span>#f8f9fa</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-secondary">
                        <p class="mb-0"><i class="fas fa-code me-2"></i> برای تغییر رنگ‌ها باید فایل style.css ویرایش شود.</p>
                    </div>
                </div>
            </div>
            
            <!-- تب شبکه‌های اجتماعی -->
            <div class="tab-pane fade" id="social">
                <div class="settings-card">
                    <h5><i class="fas fa-share-alt me-2"></i> شبکه‌های اجتماعی</h5>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="facebook_url" class="form-label">فیسبوک</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fab fa-facebook text-primary"></i></span>
                                    <input type="url" class="form-control" id="facebook_url" name="facebook_url" 
                                           value="<?php echo htmlspecialchars($settings_array['facebook_url'] ?? ''); ?>"
                                           placeholder="https://facebook.com/username">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="instagram_url" class="form-label">اینستاگرام</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fab fa-instagram text-danger"></i></span>
                                    <input type="url" class="form-control" id="instagram_url" name="instagram_url" 
                                           value="<?php echo htmlspecialchars($settings_array['instagram_url'] ?? ''); ?>"
                                           placeholder="https://instagram.com/username">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="telegram_url" class="form-label">تلگرام</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fab fa-telegram text-info"></i></span>
                                    <input type="url" class="form-control" id="telegram_url" name="telegram_url" 
                                           value="<?php echo htmlspecialchars($settings_array['telegram_url'] ?? ''); ?>"
                                           placeholder="https://t.me/username">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="whatsapp_number" class="form-label">واتساپ</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fab fa-whatsapp text-success"></i></span>
                                    <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number" 
                                           value="<?php echo htmlspecialchars($settings_array['whatsapp_number'] ?? ''); ?>"
                                           placeholder="989121234567">
                                </div>
                                <small class="text-muted">شماره با کد کشور و بدون + و فاصله</small>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="save_social" class="btn btn-save">
                                    <i class="fas fa-save me-2"></i> ذخیره تنظیمات شبکه‌های اجتماعی
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- تب محتوا -->
            <div class="tab-pane fade" id="content">
                <div class="settings-card">
                    <h5><i class="fas fa-file-alt me-2"></i> درباره ما</h5>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <textarea class="form-control summernote" id="about_us" name="about_us" rows="10"><?php echo htmlspecialchars($settings_array['about_us'] ?? ''); ?></textarea>
                        </div>
                        
                        <h5 class="mt-5"><i class="fas fa-gavel me-2"></i> شرایط و ضوابط</h5>
                        <div class="mb-3">
                            <textarea class="form-control summernote" id="terms_conditions" name="terms_conditions" rows="10"><?php echo htmlspecialchars($settings_array['terms_conditions'] ?? ''); ?></textarea>
                        </div>
                        
                        <h5 class="mt-5"><i class="fas fa-user-shield me-2"></i> سیاست حفظ حریم خصوصی</h5>
                        <div class="mb-3">
                            <textarea class="form-control summernote" id="privacy_policy" name="privacy_policy" rows="10"><?php echo htmlspecialchars($settings_array['privacy_policy'] ?? ''); ?></textarea>
                        </div>
                        
                        <h5 class="mt-5"><i class="fas fa-copyright me-2"></i> متن کپی‌رایت</h5>
                        <div class="mb-4">
                            <input type="text" class="form-control" id="copyright_text" name="copyright_text" 
                                   value="<?php echo htmlspecialchars($settings_array['copyright_text'] ?? ''); ?>">
                            <small class="text-muted">متن نمایش داده شده در فوتر سایت</small>
                        </div>
                        
                        <button type="submit" name="save_content" class="btn btn-save">
                            <i class="fas fa-save me-2"></i> ذخیره محتوا
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- تب تنظیمات سیستم -->
            <div class="tab-pane fade" id="system">
                <div class="settings-card">
                    <h5><i class="fas fa-server me-2"></i> تنظیمات سیستم</h5>
                    
                    <form method="POST" action="">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" 
                                           name="maintenance_mode" <?php echo ($settings_array['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="maintenance_mode">
                                        حالت تعمیرات
                                    </label>
                                </div>
                                <small class="text-muted">در حالت تعمیرات، سایت برای کاربران عادی غیرقابل دسترس می‌شود.</small>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-exclamation-triangle me-2"></i> هشدار</h6>
                                    <p class="mb-0">تغییرات این بخش ممکن است بر عملکرد کل سیستم تأثیر بگذارد. با احتیاط اقدام کنید.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6>اطلاعات سیستم</h6>
                                <ul class="list-unstyled">
                                    <li><strong>PHP Version:</strong> <?php echo phpversion(); ?></li>
                                    <li><strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'N/A'; ?></li>
                                    <li><strong>Database Type:</strong> File-based JSON</li>
                                    <li><strong>Data Directory:</strong> <?php echo DATA_DIR; ?></li>
                                    <li><strong>Last Backup:</strong> 
                                        <?php 
                                        $backups = glob('backups/*.json');
                                        if (!empty($backups)) {
                                            echo date('Y/m/d H:i', filemtime(max($backups)));
                                        } else {
                                            echo 'بدون پشتیبان';
                                        }
                                        ?>
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6>آمار سیستم</h6>
                                <ul class="list-unstyled">
                                    <?php
                                    $trips = $db->getAll('trips');
                                    $pilgrims = $db->getAll('pilgrims');
                                    $reservations = $db->getAll('reservations');
                                    $users = $db->getAll('users');
                                    ?>
                                    <li><strong>تعداد تورها:</strong> <?php echo count($trips); ?></li>
                                    <li><strong>تعداد زائران:</strong> <?php echo count($pilgrims); ?></li>
                                    <li><strong>تعداد رزروها:</strong> <?php echo count($reservations); ?></li>
                                    <li><strong>تعداد کاربران:</strong> <?php echo count($users); ?></li>
                                    <li><strong>فضای ذخیره‌سازی:</strong> 
                                        <?php
                                        $total_size = 0;
                                        $files = glob(DATA_DIR . '*.json');
                                        foreach ($files as $file) {
                                            $total_size += filesize($file);
                                        }
                                        echo round($total_size / 1024, 2) . ' KB';
                                        ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <button type="submit" name="save_system" class="btn btn-save">
                            <i class="fas fa-save me-2"></i> ذخیره تنظیمات سیستم
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- تب پشتیبان‌گیری -->
            <div class="tab-pane fade" id="backup">
                <div class="settings-card">
                    <h5><i class="fas fa-database me-2"></i> پشتیبان‌گیری از دیتابیس</h5>
                    
                    <div class="alert alert-info mb-4">
                        <h6><i class="fas fa-info-circle me-2"></i> نکات مهم:</h6>
                        <ul class="mb-0">
                            <li>پشتیبان‌گیری به صورت خودکار انجام نمی‌شود</li>
                            <li>توصیه می‌شود قبل از هر تغییر مهم، پشتیبان تهیه کنید</li>
                            <li>پشتیبان‌ها در پوشه backups/ ذخیره می‌شوند</li>
                            <li>فایل‌های پشتیبان به فرمت JSON ذخیره می‌شوند</li>
                        </ul>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <button type="submit" name="backup_database" class="btn btn-success w-100">
                                        <i class="fas fa-download me-2"></i> ایجاد پشتیبان جدید
                                    </button>
                                </div>
                            </form>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <button type="submit" name="clear_cache" class="btn btn-warning w-100">
                                        <i class="fas fa-broom me-2"></i> پاک‌سازی کش سیستم
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-secondary">
                                <h6>آخرین پشتیبان‌ها:</h6>
                                <?php
                                $backups = glob('backups/*.json');
                                if (!empty($backups)) {
                                    echo '<ul class="backup-list">';
                                    rsort($backups);
                                    $counter = 0;
                                    foreach ($backups as $backup) {
                                        if ($counter >= 5) break;
                                        $filename = basename($backup);
                                        $filesize = round(filesize($backup) / 1024, 2);
                                        $filetime = date('Y/m/d H:i', filemtime($backup));
                                        echo "
                                            <li class='backup-item'>
                                                <div>
                                                    <div><strong>$filename</strong></div>
                                                    <small class='text-muted'>$filetime | $filesize KB</small>
                                                </div>
                                                <a href='$backup' download class='btn btn-sm btn-outline-primary'>
                                                    <i class='fas fa-download'></i>
                                                </a>
                                            </li>
                                        ";
                                        $counter++;
                                    }
                                    echo '</ul>';
                                } else {
                                    echo '<p class="text-muted">هیچ پشتیبانی یافت نشد.</p>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning mt-4">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i> هشدار امنیتی:</h6>
                        <p class="mb-0">فایل‌های پشتیبان حاوی اطلاعات حساس هستند. آنها را در مکانی امن نگهداری کرده و دسترسی به پوشه backups را محدود کنید.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS و وابستگی‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Summernote Editor -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/lang/summernote-fa-IR.min.js"></script>
    
    <script>
        // فعال‌سازی ادیتور Summernote
        $(document).ready(function() {
            $('.summernote').summernote({
                height: 200,
                lang: 'fa-IR',
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ],
                fontNames: ['B Nazanin', 'B Titr', 'B Yekan', 'B Zar', 'Tahoma', 'Arial', 'Helvetica', 'sans-serif'],
                fontNamesIgnoreCheck: ['B Nazanin', 'B Titr', 'B Yekan', 'B Zar']
            });
        });
        
        // پیش‌نمایش لوگو قبل از آپلود
        document.querySelector('input[name="site_logo"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.logo-preview');
                    preview.innerHTML = `<img src="${e.target.result}" alt="لوگو">`;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // تایید قبل از فعال‌سازی حالت تعمیرات
        document.getElementById('maintenance_mode').addEventListener('change', function() {
            if (this.checked) {
                if (!confirm('آیا مطمئن هستید که می‌خواهید حالت تعمیرات را فعال کنید؟\n\nدر این حالت سایت برای کاربران عادی غیرقابل دسترس خواهد شد.')) {
                    this.checked = false;
                }
            }
        });
        
        // تایید قبل از پاک‌سازی کش
        document.querySelector('button[name="clear_cache"]').addEventListener('click', function(e) {
            if (!confirm('آیا مطمئن هستید که می‌خواهید کش سیستم را پاک کنید؟')) {
                e.preventDefault();
            }
        });
        
        // هشدار قبل از پشتیبان‌گیری
        document.querySelector('button[name="backup_database"]').addEventListener('click', function(e) {
            if (!confirm('آیا می‌خواهید از دیتابیس پشتیبان تهیه کنید؟')) {
                e.preventDefault();
            }
        });
        
        // اعتبارسنجی فرم‌ها
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredFields = this.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('is-invalid');
                        
                        // ایجاد پیام خطا
                        let errorDiv = field.nextElementSibling;
                        if (!errorDiv || !errorDiv.classList.contains('invalid-feedback')) {
                            errorDiv = document.createElement('div');
                            errorDiv.className = 'invalid-feedback';
                            errorDiv.textContent = 'این فیلد اجباری است';
                            field.parentNode.appendChild(errorDiv);
                        }
                    } else {
                        field.classList.remove('is-invalid');
                        const errorDiv = field.nextElementSibling;
                        if (errorDiv && errorDiv.classList.contains('invalid-feedback')) {
                            errorDiv.remove();
                        }
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('لطفاً تمام فیلدهای اجباری را پر کنید.');
                }
            });
        });
    </script>
</body>
</html>