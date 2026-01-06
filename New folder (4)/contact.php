<?php
require_once 'config.php';

// بارگذاری تنظیمات
$settings = $db->getAll('settings');
$settings_array = [];
foreach ($settings as $setting) {
    $settings_array[$setting['key']] = $setting['value'];
}

// دریافت تورهای فعال
$trips = $db->getAll('trips');
$active_trips = array_filter($trips, function($trip) {
    return ($trip['status'] ?? 'active') === 'active';
});

// پردازش فرم تماس
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $contact_data = [
        'full_name' => $_POST['full_name'],
        'email' => $_POST['email'],
        'phone' => $_POST['phone'],
        'subject' => $_POST['subject'],
        'message' => $_POST['message'],
        'status' => 'new',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // ذخیره در دیتابیس
    $db->save('contacts', $contact_data);
    
    $success_message = "پیام شما با موفقیت ارسال شد. در اسرع وقت با شما تماس خواهیم گرفت.";
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تماس با ما - <?php echo $settings_array['site_title'] ?? SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS برای نقشه -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        :root {
            --primary-color: #2c5f2d;
            --secondary-color: #97bc62;
            --accent-color: #f4a261;
            --light-color: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 76px;
            background-color: #f9f9f9;
        }
        
        .navbar-brand {
            color: var(--primary-color) !important;
            font-weight: bold;
        }
        
        .hero-section {
            background: linear-gradient(rgba(44, 95, 45, 0.9), rgba(44, 95, 45, 0.8)), url('https://images.unsplash.com/photo-1548013146-72479768bada?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            margin-bottom: 50px;
        }
        
        .section-title {
            color: var(--primary-color);
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 80px;
            height: 3px;
            background-color: var(--accent-color);
        }
        
        .contact-info {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: 100%;
        }
        
        .contact-info i {
            width: 50px;
            height: 50px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-left: 15px;
        }
        
        .contact-form {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .map-container {
            height: 400px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        #map {
            height: 100%;
            width: 100%;
        }
        
        .faq-item {
            background-color: white;
            border-radius: 10px;
            margin-bottom: 15px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .faq-question {
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
        }
        
        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .faq-item.active .faq-answer {
            padding: 0 20px 20px;
            max-height: 500px;
        }
        
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-left: 10px;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background-color: var(--secondary-color);
            transform: translateY(-3px);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 12px 30px;
        }
        
        .btn-primary:hover {
            background-color: #1e3f1f;
            border-color: #1e3f1f;
        }
        
        .footer {
            background-color: var(--primary-color);
            color: white;
            margin-top: 50px;
        }
        
        @media (max-width: 768px) {
            .contact-info {
                margin-bottom: 30px;
            }
            
            .hero-section {
                padding: 60px 0;
            }
        }
    </style>
</head>
<body>
    <!-- نوار بالایی -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-kaaba"></i> <?php echo $settings_array['site_title'] ?? SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">صفحه اصلی</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">درباره ما</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="trips.php">تورهای زیارتی</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">تماس با ما</a>
                    </li>
                </ul>
                
                <div class="d-flex">
                    <a href="dashboard.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-user-circle"></i> ورود به پنل
                    </a>
                    <a href="index.php#reservation" class="btn btn-primary">
                        <i class="fas fa-calendar-check"></i> رزرو تور
                    </a>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- بخش اصلی -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-3">تماس با ما</h1>
            <p class="lead mb-0">همکاران ما آماده پاسخگویی به سؤالات شما هستند</p>
        </div>
    </section>
    
    <!-- اطلاعات تماس -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">راه‌های ارتباطی</h2>
            
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <h5>آدرس دفتر مرکزی</h5>
                                <p class="text-muted mb-0"><?php echo $settings_array['contact_address'] ?? 'تهران، خیابان ولیعصر، پلاک ۱۲۳'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-phone"></i>
                            <div>
                                <h5>تلفن تماس</h5>
                                <p class="text-muted mb-0"><?php echo $settings_array['contact_phone'] ?? '۰۲۱-۱۲۳۴۵۶۷۸'; ?></p>
                                <small>شنبه تا چهارشنبه: ۸:۰۰ تا ۱۷:۰۰</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="contact-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <h5>ایمیل</h5>
                                <p class="text-muted mb-0"><?php echo $settings_array['contact_email'] ?? 'info@ziyarat-noor.ir'; ?></p>
                                <small>در کمتر از ۲۴ ساعت پاسخ می‌دهیم</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- فرم تماس و نقشه -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="contact-form">
                        <h3 class="section-title">پیام به ما</h3>
                        
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                                <?php echo $success_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">نام کامل *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">ایمیل *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">شماره تماس *</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="subject" class="form-label">موضوع *</label>
                                <select class="form-select" id="subject" name="subject" required>
                                    <option value="" selected disabled>انتخاب موضوع</option>
                                    <option value="تورهای زیارتی">تورهای زیارتی</option>
                                    <option value="رزرواسیون">رزرواسیون</option>
                                    <option value="پیشنهادات">پیشنهادات</option>
                                    <option value="انتقادات">انتقادات</option>
                                    <option value="سایر">سایر</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">پیام *</label>
                                <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                            </div>
                            
                            <button type="submit" name="send_message" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane me-2"></i> ارسال پیام
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="map-container">
                        <div id="map"></div>
                    </div>
                    
                    <div class="mt-4">
                        <h5>شبکه‌های اجتماعی</h5>
                        <div class="social-links mt-3">
                            <?php if (!empty($settings_array['facebook_url'])): ?>
                                <a href="<?php echo $settings_array['facebook_url']; ?>" target="_blank">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings_array['instagram_url'])): ?>
                                <a href="<?php echo $settings_array['instagram_url']; ?>" target="_blank">
                                    <i class="fab fa-instagram"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings_array['telegram_url'])): ?>
                                <a href="<?php echo $settings_array['telegram_url']; ?>" target="_blank">
                                    <i class="fab fa-telegram"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($settings_array['whatsapp_number'])): ?>
                                <a href="https://wa.me/<?php echo $settings_array['whatsapp_number']; ?>" target="_blank">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- سؤالات متداول -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">سؤالات متداول</h2>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="faq-container">
                        <div class="faq-item active">
                            <div class="faq-question">
                                <span>چگونه می‌توانم تور زیارتی رزرو کنم؟</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>برای رزرو تور می‌توانید از طریق فرم رزرواسیون در صفحه اصلی اقدام کنید یا با شماره تلفن دفتر تماس بگیرید. همچنین امکان رزرو آنلاین از طریق پنل کاربری نیز وجود دارد.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                <span>آیا مدارک خاصی برای سفر نیاز است؟</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>بله، برای سفرهای خارجی نیاز به گذرنامه معتبر، ویزا (در صورت نیاز) و مدارک شناسایی دارید. برای سفرهای داخلی کارت ملی کافی است. همکاران ما شما را برای تهیه مدارک راهنمایی خواهند کرد.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                <span>آیا امکان انصراف و بازگشت هزینه وجود دارد؟</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>بله، بر اساس قوانین داخلی دفتر و مقررات سازمان گردشگری، امکان انصراف با کسر درصدی از مبلغ وجود دارد. جزئیات کامل در قرارداد خدماتی ذکر شده است.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                <span>آیا تورها شامل بیمه مسافرتی هستند؟</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>بله، کلیه تورهای خارجی ما تحت پوشش بیمه مسافرتی قرار دارند. برای تورهای داخلی نیز امکان خرید بیمه اختیاری وجود دارد.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                <span>راهنمایان تور چه ویژگی‌هایی دارند؟</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>راهنمایان ما مجرب، مسلط به زبان عربی (برای تورهای عراق و سوریه) و دارای گواهینامه رسمی از سازمان میراث فرهنگی و گردشگری هستند.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- تورهای ویژه -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">تورهای ویژه این ماه</h2>
            
            <div class="row">
                <?php if (!empty($active_trips)): ?>
                    <?php 
                    $counter = 0;
                    foreach($active_trips as $trip): 
                        if ($counter >= 3) break;
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card h-100 shadow-sm border-0">
                                <img src="<?php echo $trip['image'] ?? 'https://images.unsplash.com/photo-1548013146-72479768bada?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80'; ?>" 
                                     class="card-img-top" alt="<?php echo $trip['title']; ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $trip['title']; ?></h5>
                                    <p class="card-text"><?php echo substr($trip['description'], 0, 80) . '...'; ?></p>
                                    <ul class="list-unstyled">
                                        <li><i class="fas fa-calendar-alt text-primary me-2"></i> تاریخ: <?php echo $trip['date']; ?></li>
                                        <li><i class="fas fa-clock text-primary me-2"></i> مدت: <?php echo $trip['duration']; ?> روز</li>
                                        <li><i class="fas fa-tag text-primary me-2"></i> قیمت: <?php echo number_format($trip['price']); ?> تومان</li>
                                    </ul>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <a href="index.php#reservation" class="btn btn-primary w-100">رزرو تور</a>
                                </div>
                            </div>
                        </div>
                    <?php 
                        $counter++;
                    endforeach; 
                    ?>
                <?php else: ?>
                    <div class="col-12 text-center py-4">
                        <p class="text-muted">هیچ تور فعالی در حال حاضر موجود نیست.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- فوتر -->
    <footer class="footer py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-4">
                        <i class="fas fa-kaaba me-2"></i> <?php echo $settings_array['site_title'] ?? SITE_NAME; ?>
                    </h4>
                    <p>ارائه کننده بهترین خدمات زیارتی به اماکن مقدس با سال‌ها تجربه و تخصص.</p>
                </div>
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-4">لینک‌های سریع</h4>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-light text-decoration-none">صفحه اصلی</a></li>
                        <li class="mb-2"><a href="about.php" class="text-light text-decoration-none">درباره ما</a></li>
                        <li class="mb-2"><a href="trips.php" class="text-light text-decoration-none">تورهای زیارتی</a></li>
                        <li class="mb-2"><a href="contact.php" class="text-light text-decoration-none">تماس با ما</a></li>
                        <li><a href="terms.php" class="text-light text-decoration-none">قوانین و مقررات</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h4 class="mb-4">اطلاعات تماس</h4>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <?php echo $settings_array['contact_address'] ?? 'تهران، خیابان ولیعصر، پلاک ۱۲۳'; ?>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-phone me-2"></i>
                            <?php echo $settings_array['contact_phone'] ?? '۰۲۱-۱۲۳۴۵۶۷۸'; ?>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2"></i>
                            <?php echo $settings_array['contact_email'] ?? 'info@ziyarat-noor.ir'; ?>
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p class="mb-0"><?php echo $settings_array['copyright_text'] ?? 'کلیه حقوق این سایت محفوظ است © ' . date('Y'); ?></p>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS و وابستگی‌ها -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet JS برای نقشه -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        // نقشه
        function initMap() {
            // مختصات تهران
            const tehranCoords = [35.6892, 51.3890];
            
            // ایجاد نقشه
            const map = L.map('map').setView(tehranCoords, 13);
            
            // افزودن لایه OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // افزودن مارکر
            const marker = L.marker(tehranCoords).addTo(map);
            marker.bindPopup("<b>دفتر زیارتی نور</b><br>تهران، خیابان ولیعصر").openPopup();
        }
        
        // فعال‌سازی نقشه پس از لود صفحه
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
        });
        
        // مدیریت FAQ
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', function() {
                const faqItem = this.parentElement;
                
                // بستن سایر آیتم‌ها
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (item !== faqItem) {
                        item.classList.remove('active');
                    }
                });
                
                // باز/بسته کردن آیتم جاری
                faqItem.classList.toggle('active');
            });
        });
        
        // اعتبارسنجی فرم تماس
        document.querySelector('form').addEventListener('submit', function(e) {
            const fullName = document.getElementById('full_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value.trim();
            
            let isValid = true;
            
            // پاک کردن خطاهای قبلی
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            
            document.querySelectorAll('.invalid-feedback').forEach(el => {
                el.remove();
            });
            
            // اعتبارسنجی نام کامل
            if (!fullName) {
                showError('full_name', 'نام کامل الزامی است');
                isValid = false;
            }
            
            // اعتبارسنجی ایمیل
            if (!email) {
                showError('email', 'ایمیل الزامی است');
                isValid = false;
            } else if (!isValidEmail(email)) {
                showError('email', 'فرمت ایمیل نامعتبر است');
                isValid = false;
            }
            
            // اعتبارسنجی شماره تلفن
            if (!phone) {
                showError('phone', 'شماره تماس الزامی است');
                isValid = false;
            } else if (!isValidPhone(phone)) {
                showError('phone', 'فرمت شماره تلفن نامعتبر است');
                isValid = false;
            }
            
            // اعتبارسنجی موضوع
            if (!subject) {
                showError('subject', 'لطفا موضوع را انتخاب کنید');
                isValid = false;
            }
            
            // اعتبارسنجی پیام
            if (!message) {
                showError('message', 'لطفا پیام خود را وارد کنید');
                isValid = false;
            } else if (message.length < 10) {
                showError('message', 'پیام باید حداقل ۱۰ کاراکتر باشد');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('لطفا خطاهای فرم را برطرف کنید.');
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
            
            function isValidPhone(phone) {
                const re = /^(\+98|0)?9\d{9}$/;
                return re.test(phone);
            }
        });
        
        // اسکرول نرم برای لینک‌های داخلی
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href === '#' || href === '#!') return;
                
                e.preventDefault();
                
                if (href.startsWith('#')) {
                    const targetElement = document.querySelector(href);
                    if (targetElement) {
                        const headerOffset = 80;
                        const elementPosition = targetElement.getBoundingClientRect().top;
                        const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                        
                        window.scrollTo({
                            top: offsetPosition,
                            behavior: 'smooth'
                        });
                    }
                }
            });
        });
    </script>
</body>
</html>