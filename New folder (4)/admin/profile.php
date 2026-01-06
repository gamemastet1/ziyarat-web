<?php
require_once 'config.php';

// بررسی لاگین
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$current_user = $db->get('users', $_SESSION['user_id']);

// ویرایش پروفایل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // به‌روزرسانی اطلاعات پروفایل
        $user_data = [
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $db->save('users', $user_data, $_SESSION['user_id']);
        $_SESSION['user_name'] = $user_data['name'];
        $success_message = "پروفایل با موفقیت به‌روزرسانی شد.";
        
        // بارگذاری مجدد اطلاعات کاربر
        $current_user = $db->get('users', $_SESSION['user_id']);
        
    } elseif (isset($_POST['change_password'])) {
        // تغییر رمز عبور
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // بررسی رمز عبور فعلی
        if (!password_verify($current_password, $current_user['password'])) {
            $error_message = "رمز عبور فعلی اشتباه است.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "رمز عبور جدید و تکرار آن مطابقت ندارند.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "رمز عبور جدید باید حداقل ۶ کاراکتر باشد.";
        } else {
            $user_data = [
                'password' => password_hash($new_password, PASSWORD_DEFAULT),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $db->save('users', $user_data, $_SESSION['user_id']);
            $success_message = "رمز عبور با موفقیت تغییر یافت.";
            
            // بارگذاری مجدد اطلاعات کاربر
            $current_user = $db->get('users', $_SESSION['user_id']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پروفایل کاربر - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        
        .profile-card {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2c5f2d, #97bc62);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
            margin-left: 20px;
        }
        
        .profile-info h4 {
            color: #2c5f2d;
            margin-bottom: 5px;
        }
        
        .profile-info p {
            color: #666;
            margin-bottom: 0;
        }
        
        .nav-tabs .nav-link {
            color: #666;
            font-weight: 500;
            border: none;
            padding: 12px 25px;
        }
        
        .nav-tabs .nav-link.active {
            color: #2c5f2d;
            border-bottom: 3px solid #2c5f2d;
            background-color: transparent;
        }
        
        .form-label {
            font-weight: 500;
            color: #555;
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
        
        .activity-log {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 15px;
            color: #2c5f2d;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-time {
            color: #999;
            font-size: 0.85rem;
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
            <a href="settings.php">
                <i class="fas fa-cog me-2"></i> تنظیمات
            </a>
            <a href="profile.php" class="active">
                <i class="fas fa-user me-2"></i> پروفایل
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
            <h4>پروفایل کاربری</h4>
            <div>
                <span class="badge bg-<?php echo $current_user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                    <?php echo $current_user['status'] === 'active' ? 'فعال' : 'غیرفعال'; ?>
                </span>
                <span class="badge bg-info ms-2">
                    <?php 
                    $roles = [
                        'admin' => 'مدیر سیستم',
                        'manager' => 'مدیر',
                        'operator' => 'اپراتور',
                        'viewer' => 'ناظر'
                    ];
                    echo $roles[$current_user['role']] ?? $current_user['role'];
                    ?>
                </span>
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
        
        <!-- اطلاعات کاربر -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo mb_substr($current_user['name'], 0, 1, 'UTF-8'); ?>
                </div>
                <div class="profile-info">
                    <h4><?php echo $current_user['name']; ?></h4>
                    <p><?php echo $current_user['email']; ?></p>
                    <p class="text-muted small">
                        عضویت از: <?php echo $current_user['created_at']; ?> 
                        <?php if ($current_user['updated_at']): ?>
                            | آخرین ویرایش: <?php echo $current_user['updated_at']; ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <!-- تب‌های پروفایل -->
            <ul class="nav nav-tabs mb-4" id="profileTabs">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#edit-profile">ویرایش پروفایل</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#change-password">تغییر رمز عبور</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#activity">فعالیت‌های اخیر</a>
                </li>
            </ul>
            
            <div class="tab-content" id="profileContent">
                <!-- تب ویرایش پروفایل -->
                <div class="tab-pane fade show active" id="edit-profile">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($current_user['name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">ایمیل *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($current_user['email']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">شماره تماس</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($current_user['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">نام کاربری</label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($current_user['username']); ?>" readonly>
                                <small class="text-muted">نام کاربری قابل تغییر نیست</small>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="update_profile" class="btn btn-save">
                                    <i class="fas fa-save me-2"></i> ذخیره تغییرات
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- تب تغییر رمز عبور -->
                <div class="tab-pane fade" id="change-password">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="current_password" class="form-label">رمز عبور فعلی *</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">رمز عبور جدید *</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <small class="text-muted">حداقل ۶ کاراکتر</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">تکرار رمز عبور جدید *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-2"></i> نکات امنیتی:</h6>
                                    <ul class="mb-0">
                                        <li>از ترکیب حروف، اعداد و نمادها استفاده کنید</li>
                                        <li>رمز عبور را در جایی امن یادداشت کنید</li>
                                        <li>هرگز رمز عبور را با کسی به اشتراک نگذارید</li>
                                        <li>به طور دوره‌ای رمز عبور خود را تغییر دهید</li>
                                    </ul>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-save">
                                    <i class="fas fa-key me-2"></i> تغییر رمز عبور
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- تب فعالیت‌های اخیر -->
                <div class="tab-pane fade" id="activity">
                    <?php
                    // در یک سیستم واقعی، این اطلاعات از دیتابیس خوانده می‌شود
                    $activities = [
                        [
                            'icon' => 'fa-user-check',
                            'title' => 'ورود به سیستم',
                            'description' => 'ورود موفقیت‌آمیز به پنل مدیریت',
                            'time' => 'امروز، ۱۰:۳۰'
                        ],
                        [
                            'icon' => 'fa-calendar-plus',
                            'title' => 'ثبت رزرو جدید',
                            'description' => 'رزرو تور مشهد برای آقای احمدی',
                            'time' => 'دیروز، ۱۴:۴۵'
                        ],
                        [
                            'icon' => 'fa-user-plus',
                            'title' => 'افزودن زائر جدید',
                            'description' => 'ثبت اطلاعات خانم محمدی',
                            'time' => '۲ روز پیش، ۰۹:۲۰'
                        ],
                        [
                            'icon' => 'fa-plane',
                            'title' => 'ایجاد تور جدید',
                            'description' => 'تعریف تور زیارتی کربلا',
                            'time' => '۳ روز پیش، ۱۶:۱۰'
                        ],
                        [
                            'icon' => 'fa-chart-bar',
                            'title' => 'مشاهده گزارش',
                            'description' => 'بررسی آمار ماهانه رزروها',
                            'time' => '۴ روز پیش، ۱۱:۳۰'
                        ]
                    ];
                    ?>
                    
                    <h6 class="mb-3">فعالیت‌های اخیر شما</h6>
                    
                    <?php if (!empty($activities)): ?>
                        <ul class="activity-log">
                            <?php foreach($activities as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas <?php echo $activity['icon']; ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div><strong><?php echo $activity['title']; ?></strong></div>
                                        <div class="text-muted"><?php echo $activity['description']; ?></div>
                                    </div>
                                    <div class="activity-time">
                                        <?php echo $activity['time']; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                            <p class="text-muted">هیچ فعالیتی ثبت نشده است</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="alert alert-secondary mt-4">
                        <h6><i class="fas fa-history me-2"></i> اطلاعات آماری:</h6>
                        <div class="row mt-2">
                            <?php
                            // محاسبه آمار کاربر
                            $reservations = $db->getAll('reservations');
                            $user_reservations = 0;
                            foreach ($reservations as $res) {
                                if (isset($res['created_by']) && $res['created_by'] === $current_user['name']) {
                                    $user_reservations++;
                                }
                            }
                            
                            $pilgrims = $db->getAll('pilgrims');
                            $user_pilgrims = 0;
                            foreach ($pilgrims as $pilgrim) {
                                if (isset($pilgrim['created_by']) && $pilgrim['created_by'] === $current_user['name']) {
                                    $user_pilgrims++;
                                }
                            }
                            ?>
                            <div class="col-md-4 mb-2">
                                <div class="text-center">
                                    <div class="stat-number"><?php echo $user_reservations; ?></div>
                                    <div class="stat-label">رزرو ثبت شده</div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <div class="text-center">
                                    <div class="stat-number"><?php echo $user_pilgrims; ?></div>
                                    <div class="stat-label">زائر ثبت شده</div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-2">
                                <div class="text-center">
                                    <div class="stat-number"><?php echo date('Y/m/d', strtotime($current_user['created_at'])); ?></div>
                                    <div class="stat-label">تاریخ عضویت</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- کارت‌های اطلاعات اضافی -->
        <div class="row">
            <div class="col-md-4">
                <div class="profile-card h-100">
                    <h6><i class="fas fa-shield-alt me-2"></i> امنیت حساب</h6>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="twoFactor" disabled>
                            <label class="form-check-label" for="twoFactor">
                                تأیید دو مرحله‌ای
                            </label>
                        </div>
                        <small class="text-muted">برای افزایش امنیت حساب</small>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="emailNotifications" checked disabled>
                            <label class="form-check-label" for="emailNotifications">
                                اطلاع‌رسانی ایمیلی
                            </label>
                        </div>
                        <small class="text-muted">دریافت ایمیل برای فعالیت‌های مهم</small>
                    </div>
                    <button class="btn btn-outline-secondary w-100" disabled>
                        <i class="fas fa-cog me-2"></i> تنظیمات امنیتی
                    </button>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="profile-card h-100">
                    <h6><i class="fas fa-bell me-2"></i> اطلاع‌رسانی‌ها</h6>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>رزروهای جدید</span>
                            <span class="badge bg-success">فعال</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: 100%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>پیام‌های کاربران</span>
                            <span class="badge bg-warning">نیمه فعال</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-warning" style="width: 60%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>گزارشات روزانه</span>
                            <span class="badge bg-danger">غیرفعال</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-danger" style="width: 30%"></div>
                        </div>
                    </div>
                    <button class="btn btn-outline-secondary w-100" disabled>
                        <i class="fas fa-sliders-h me-2"></i> مدیریت اطلاع‌رسانی
                    </button>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="profile-card h-100">
                    <h6><i class="fas fa-mobile-alt me-2"></i> دسترسی‌ها</h6>
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-desktop me-2 text-primary"></i>
                            <div>
                                <div>کامپیوتر شخصی</div>
                                <small class="text-muted">هم اکنون فعال</small>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-mobile-alt me-2 text-success"></i>
                            <div>
                                <div>موبایل (Android)</div>
                                <small class="text-muted">۲ ساعت پیش</small>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-tablet-alt me-2 text-warning"></i>
                            <div>
                                <div>تبلت</div>
                                <small class="text-muted">۲ روز پیش</small>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-outline-danger w-100" disabled>
                        <i class="fas fa-sign-out-alt me-2"></i> خروج از همه دستگاه‌ها
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS و وابستگی‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // اعتبارسنجی فرم تغییر رمز عبور
        document.querySelector('form[name="change_password"]').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            let isValid = true;
            let errorMessage = '';
            
            // پاک کردن خطاهای قبلی
            document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            if (!currentPassword) {
                showError('current_password', 'رمز عبور فعلی الزامی است');
                isValid = false;
            }
            
            if (!newPassword) {
                showError('new_password', 'رمز عبور جدید الزامی است');
                isValid = false;
            } else if (newPassword.length < 6) {
                showError('new_password', 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد');
                isValid = false;
            }
            
            if (!confirmPassword) {
                showError('confirm_password', 'تکرار رمز عبور جدید الزامی است');
                isValid = false;
            } else if (newPassword !== confirmPassword) {
                showError('confirm_password', 'رمز عبور جدید و تکرار آن مطابقت ندارند');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('لطفاً خطاهای فرم را برطرف کنید.');
            }
            
            function showError(fieldId, message) {
                const field = document.getElementById(fieldId);
                field.classList.add('is-invalid');
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                errorDiv.textContent = message;
                field.parentNode.appendChild(errorDiv);
            }
        });
        
        // اعتبارسنجی فرم ویرایش پروفایل
        document.querySelector('form[name="update_profile"]').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            
            let isValid = true;
            
            // پاک کردن خطاهای قبلی
            document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            if (!name.trim()) {
                showError('name', 'نام کامل الزامی است');
                isValid = false;
            }
            
            if (!email.trim()) {
                showError('email', 'ایمیل الزامی است');
                isValid = false;
            } else if (!isValidEmail(email)) {
                showError('email', 'فرمت ایمیل نامعتبر است');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('لطفاً خطاهای فرم را برطرف کنید.');
            }
            
            function showError(fieldId, message) {
                const field = document.getElementById(fieldId);
                field.classList.add('is-invalid');
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                errorDiv.textContent = message;
                field.parentNode.appendChild(errorDiv);
            }
            
            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
        });
        
        // تأیید قبل از تغییر رمز عبور
        document.querySelector('button[name="change_password"]').addEventListener('click', function(e) {
            if (!confirm('آیا مطمئن هستید که می‌خواهید رمز عبور خود را تغییر دهید؟')) {
                e.preventDefault();
            }
        });
        
        // نمایش پیش‌نمایش آواتار
        const avatar = document.querySelector('.profile-avatar');
        const nameInput = document.getElementById('name');
        
        nameInput.addEventListener('input', function() {
            const firstChar = this.value.charAt(0) || '?';
            avatar.textContent = firstChar;
        });
    </script>
</body>
</html>